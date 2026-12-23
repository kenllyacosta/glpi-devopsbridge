#!/usr/bin/env bash
# SPDX-License-Identifier: GPL-3.0-or-later
# Disposable synthetic containers only. No VM database, GLPI key or Azure credential import.
set -euo pipefail
if [[ "${DEVOPSBRIDGE_QA_SUDO_DOCKER:-}" == YES ]]; then
  docker() {
    sudo env DEVOPSBRIDGE_DB_IMAGE="${DEVOPSBRIDGE_DB_IMAGE:-}" \
      DEVOPSBRIDGE_DB_HEALTHCHECK="${DEVOPSBRIDGE_DB_HEALTHCHECK:-}" docker "$@"
  }
fi
if [[ "${DEVOPSBRIDGE_DISPOSABLE_LAB:-}" != YES ]]; then
  echo 'Explicit disposable-lab opt-in required' >&2
  exit 2
fi
engine="${DEVOPSBRIDGE_CONTAINER_ENGINE:-}"
location="${DEVOPSBRIDGE_PLUGIN_LOCATION:-}"
case "$engine" in
  mysql)
    export DEVOPSBRIDGE_DB_IMAGE='mysql@sha256:2eefa37102820b382a2655dd5f0d3c237dc9e7101881cf8606f0552b134676ac'
    export DEVOPSBRIDGE_DB_HEALTHCHECK='mysqladmin ping -h127.0.0.1 -udevopsbridge_container -pdisposable-container-only --silent'
    ;;
  mariadb)
    export DEVOPSBRIDGE_DB_IMAGE='mariadb@sha256:c337adf7a93246ddfda55015e45c8c7a0c7cb04674e4fcde7f8c471dd4f1cf71'
    export DEVOPSBRIDGE_DB_HEALTHCHECK='healthcheck.sh --connect --innodb_initialized'
    ;;
  *) echo 'Expected mysql or mariadb QA engine' >&2; exit 2 ;;
esac
case "$location" in
  plugins) plugin_target='/var/www/glpi/plugins/devopsbridge' ;;
  marketplace) plugin_target='/var/glpi/marketplace/devopsbridge' ;;
  *) echo 'Expected plugins or marketplace QA location' >&2; exit 2 ;;
esac
script_root="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.." && pwd -P)"
cd "$script_root"
archive="$(realpath -- "${DEVOPSBRIDGE_QA_ARCHIVE:?Explicit reviewed candidate archive required}")"
[[ -f "$archive" ]] || exit 2
project="devopsbridge-qa-$engine-$location"
compose=(docker compose -p "$project" -f tools/lab/compose.qa.yml)
docker compose version
if [[ -n "$(docker ps -aq --filter "label=com.docker.compose.project=$project")" ]]; then
  echo 'Refusing to replace existing containers with this QA project label' >&2
  exit 2
fi
mkdir -p .qa-tmp
work="$(mktemp -d "$script_root/.qa-tmp/container-$engine-$location-XXXXXXXX")"
mkdir "$work/extracted" "$work/evidence"
python3 - "$archive" "$work/extracted" <<'PY'
from pathlib import PurePosixPath
import sys, tarfile
if sys.version_info < (3, 12):
    raise SystemExit('Container QA extraction requires Python 3.12+')
with tarfile.open(sys.argv[1], 'r:gz') as candidate:
    seen = set()
    total = 0
    for member in candidate.getmembers():
        path = PurePosixPath(member.name)
        total += member.size
        if (not member.isfile() or path.is_absolute() or len(path.parts) < 2 or path.parts[0] != 'devopsbridge'
            or '..' in path.parts or member.name != path.as_posix() or '\\' in member.name
            or member.name in seen or len(seen) >= 10000 or member.size > 10 * 1024 * 1024 or total > 50 * 1024 * 1024):
            raise SystemExit('Unsafe candidate archive')
        seen.add(member.name)
    candidate.extractall(sys.argv[2], filter='data')
PY
# Parent directories are implicit in the deterministic archive. A private host umask
# must not leave copied plugin code unreadable to the image's www-data account.
find "$work/extracted/devopsbridge" -type d -exec chmod 755 {} +
find "$work/extracted/devopsbridge" -type f -exec chmod 644 {} +
python3 tools/verify-installed.py "$work/extracted/devopsbridge" "$archive"
started=0
browser_started=0
cleanup() {
  status=$?
  trap - EXIT
  if [[ "$browser_started" == 1 && -d test-results && ! -d "$work/evidence/browser-results" ]]; then
    cp -a test-results "$work/evidence/browser-results"
  fi
  if [[ "$started" == 1 ]]; then
    if [[ "$status" != 0 ]]; then
      "${compose[@]}" ps > "$work/evidence/container-state.txt" 2>&1 || true
      "${compose[@]}" logs --no-color --tail=80 glpi > "$work/evidence/glpi-synthetic-log.txt" 2>&1 || true
    fi
    if ! "${compose[@]}" down --volumes; then status=1; fi
  fi
  printf 'Container QA evidence: %s\n' "$work/evidence"
  exit "$status"
}
trap cleanup EXIT
"${compose[@]}" config --quiet
started=1
"${compose[@]}" up --detach --wait --wait-timeout 240
glpi_container="$("${compose[@]}" ps -q glpi)"
[[ -n "$glpi_container" ]] || exit 1
"${compose[@]}" exec -T glpi php -v | tee "$work/evidence/php-version.txt"
cli() { "${compose[@]}" exec -T glpi php /var/www/glpi/bin/console "$@" --no-interaction; }
probe() {
  "${compose[@]}" exec -T glpi env DEVOPSBRIDGE_DISPOSABLE_LAB=YES GLPI_ROOT=/var/www/glpi \
    DEVOPSBRIDGE_TEST_DATABASE=devopsbridge_container php /tmp/devopsbridge-native-lifecycle.php "$@"
}
cli database:install --db-host=db --db-name=devopsbridge_container --db-user=devopsbridge_container \
  --db-password=disposable-container-only --no-telemetry
docker cp "$work/extracted/devopsbridge" "$glpi_container:$plugin_target"
docker cp tests/native-vm-lifecycle.php "$glpi_container:/tmp/devopsbridge-native-lifecycle.php"
docker cp tests/native-interrupted-upgrade.php "$glpi_container:/tmp/devopsbridge-native-interrupted-upgrade.php"
docker cp tests/native-recovery-keys.php "$glpi_container:/tmp/devopsbridge-native-recovery-keys.php"
docker cp tests/native-work-store.php "$glpi_container:/tmp/devopsbridge-native-work-store.php"
docker cp tests/native-observations.php "$glpi_container:/tmp/devopsbridge-native-observations.php"
docker cp tests/native-key-rotation.php "$glpi_container:/tmp/devopsbridge-native-key-rotation.php"
docker cp tests/native-ticket-locking.php "$glpi_container:/tmp/devopsbridge-native-ticket-locking.php"
docker cp tests/native-ticket-mutex.php "$glpi_container:/tmp/devopsbridge-native-ticket-mutex.php"
docker cp tests/native-rich-text.php "$glpi_container:/tmp/devopsbridge-native-rich-text.php"
docker cp tests/native-metadata-refresh.php "$glpi_container:/tmp/devopsbridge-native-metadata-refresh.php"
docker cp tests/native-flow-evidence.php "$glpi_container:/tmp/devopsbridge-native-flow-evidence.php"
"${compose[@]}" exec -T --user root glpi chmod 644 /tmp/devopsbridge-native-interrupted-upgrade.php /tmp/devopsbridge-native-recovery-keys.php /tmp/devopsbridge-native-lifecycle.php /tmp/devopsbridge-native-work-store.php /tmp/devopsbridge-native-observations.php /tmp/devopsbridge-native-key-rotation.php
"${compose[@]}" exec -T --user root glpi chmod 644 /tmp/devopsbridge-native-ticket-locking.php
"${compose[@]}" exec -T --user root glpi chmod 644 /tmp/devopsbridge-native-ticket-mutex.php
"${compose[@]}" exec -T --user root glpi chmod 644 /tmp/devopsbridge-native-rich-text.php
"${compose[@]}" exec -T --user root glpi chmod 644 /tmp/devopsbridge-native-metadata-refresh.php
"${compose[@]}" exec -T --user root glpi chmod 644 /tmp/devopsbridge-native-flow-evidence.php
{
  cli plugin:install devopsbridge --username=glpi
  cli plugin:activate devopsbridge
  probe fresh active
  probe seed active
  "${compose[@]}" exec -T glpi env DEVOPSBRIDGE_DISPOSABLE_LAB=YES GLPI_ROOT=/var/www/glpi DEVOPSBRIDGE_TEST_DATABASE=devopsbridge_container php /tmp/devopsbridge-native-interrupted-upgrade.php
  cli plugin:deactivate devopsbridge
  probe preserved inactive
  cli plugin:activate devopsbridge
  probe preserved active
  cli plugin:install devopsbridge --force --username=glpi
  probe preserved inactive
  cli plugin:activate devopsbridge
  cli plugin:uninstall devopsbridge
  probe removed uninstalled
  cli plugin:install devopsbridge --username=glpi
  cli plugin:activate devopsbridge
  probe fresh active
} | tee "$work/evidence/lifecycle.txt"
"${compose[@]}" exec -T glpi env DEVOPSBRIDGE_DISPOSABLE_LAB=YES GLPI_ROOT=/var/www/glpi DEVOPSBRIDGE_TEST_DATABASE=devopsbridge_container php /tmp/devopsbridge-native-metadata-refresh.php | tee "$work/evidence/metadata-refresh.txt"
"${compose[@]}" exec -T glpi sh -c 'set -e; mkdir -p /var/glpi/devopsbridge-qa/config /var/glpi/devopsbridge-qa/files; for configuration_file in config_db.php glpicrypt.key oauth.pem oauth.pub; do cp "/var/glpi/config/$configuration_file" "/var/glpi/devopsbridge-qa/config/$configuration_file"; done; chmod 700 /var/glpi/devopsbridge-qa/config /var/glpi/devopsbridge-qa/files; chmod 600 /var/glpi/devopsbridge-qa/config/*'
"${compose[@]}" exec -T glpi env DEVOPSBRIDGE_DISPOSABLE_LAB=YES GLPI_ROOT=/var/www/glpi \
  GLPI_CONFIG_DIR=/var/glpi/devopsbridge-qa/config GLPI_VAR_DIR=/var/glpi/devopsbridge-qa/files \
  DEVOPSBRIDGE_TEST_DATABASE=devopsbridge_container php /tmp/devopsbridge-native-work-store.php \
  | tee "$work/evidence/outbox.txt"
"${compose[@]}" exec -T glpi env DEVOPSBRIDGE_DISPOSABLE_LAB=YES GLPI_ROOT=/var/www/glpi \
  GLPI_CONFIG_DIR=/var/glpi/devopsbridge-qa/config GLPI_VAR_DIR=/var/glpi/devopsbridge-qa/files \
  DEVOPSBRIDGE_TEST_DATABASE=devopsbridge_container php /tmp/devopsbridge-native-observations.php \
  | tee "$work/evidence/observations.txt"
"${compose[@]}" exec -T glpi env DEVOPSBRIDGE_DISPOSABLE_LAB=YES GLPI_ROOT=/var/www/glpi \
  GLPI_CONFIG_DIR=/var/glpi/devopsbridge-qa/config GLPI_VAR_DIR=/var/glpi/devopsbridge-qa/files \
  DEVOPSBRIDGE_TEST_DATABASE=devopsbridge_container php /tmp/devopsbridge-native-ticket-locking.php \
  | tee "$work/evidence/ticket-locking.txt"
"${compose[@]}" exec -T glpi env DEVOPSBRIDGE_DISPOSABLE_LAB=YES GLPI_ROOT=/var/www/glpi \
  GLPI_CONFIG_DIR=/var/glpi/devopsbridge-qa/config GLPI_VAR_DIR=/var/glpi/devopsbridge-qa/files \
  DEVOPSBRIDGE_TEST_DATABASE=devopsbridge_container php /tmp/devopsbridge-native-ticket-mutex.php \
  | tee "$work/evidence/ticket-mutex.txt"
source tools/lab/container-rotation.sh | tee "$work/evidence/rotation.txt"
"${compose[@]}" exec -T glpi env DEVOPSBRIDGE_DISPOSABLE_LAB=YES GLPI_ROOT=/var/www/glpi GLPI_CONFIG_DIR=/var/glpi/devopsbridge-qa/config GLPI_VAR_DIR=/var/glpi/devopsbridge-qa/files DEVOPSBRIDGE_TEST_DATABASE=devopsbridge_container php /tmp/devopsbridge-native-recovery-keys.php | tee "$work/evidence/recovery-keys.txt"
"${compose[@]}" exec -T glpi env DEVOPSBRIDGE_DISPOSABLE_LAB=YES GLPI_ROOT=/var/www/glpi \
  GLPI_CONFIG_DIR=/var/glpi/devopsbridge-qa/config GLPI_VAR_DIR=/var/glpi/devopsbridge-qa/files \
  DEVOPSBRIDGE_TEST_DATABASE=devopsbridge_container php /tmp/devopsbridge-native-rich-text.php \
  | tee "$work/evidence/rich-text.txt"
mkdir -p "$work/delivery-qa/tests" "$work/delivery-qa/tools"
cp tests/linked-delivery.php tests/linked-pipeline.php tests/delivery-readers.php tests/native-delivery-render.php \
  tests/native-linked-delivery.php tests/native-execution-state.php \
  tests/native-container-delivery-fixture.php tests/native-container-dashboard-fixture.php tests/native-container-readiness-fixture.php "$work/delivery-qa/tests/"
cp tools/bootstrap.php "$work/delivery-qa/tools/"
find "$work/delivery-qa" -type d -exec chmod 755 {} +
find "$work/delivery-qa" -type f -exec chmod 644 {} +
docker cp "$work/delivery-qa" "$glpi_container:/tmp/devopsbridge-delivery-qa"
for delivery_probe in native-linked-delivery native-delivery-render native-execution-state native-container-delivery-fixture native-container-dashboard-fixture native-container-readiness-fixture; do
  "${compose[@]}" exec -T glpi env DEVOPSBRIDGE_DISPOSABLE_LAB=YES GLPI_ROOT=/var/www/glpi \
    GLPI_CONFIG_DIR=/var/glpi/devopsbridge-qa/config GLPI_VAR_DIR=/var/glpi/devopsbridge-qa/files \
    DEVOPSBRIDGE_TEST_DATABASE=devopsbridge_container php \
    "/tmp/devopsbridge-delivery-qa/tests/$delivery_probe.php" | tee "$work/evidence/$delivery_probe.txt"
done
"${compose[@]}" exec -T glpi cat /tmp/devopsbridge-dashboard-reader.json > "$work/dashboard-reader.json"
chmod 600 "$work/dashboard-reader.json"
if [[ -d test-results ]]; then mv -- test-results "$work/evidence/prior-browser-results"; fi
browser_started=1
DEVOPSBRIDGE_CONTAINER_QA=YES DEVOPSBRIDGE_DASHBOARD_QA_READER_FILE="$work/dashboard-reader.json" npx playwright test --config=playwright.container.config.mjs \
  | tee "$work/evidence/e2e.txt"
cp -a test-results "$work/evidence/browser-results"
"${compose[@]}" exec -T glpi env DEVOPSBRIDGE_DISPOSABLE_LAB=YES GLPI_ROOT=/var/www/glpi DEVOPSBRIDGE_TEST_DATABASE=devopsbridge_container php /tmp/devopsbridge-native-flow-evidence.php | tee "$work/evidence/private-drafts.txt"
mkdir "$work/installed"
docker cp "$glpi_container:$plugin_target" "$work/installed/"
python3 tools/verify-installed.py "$work/installed/devopsbridge" "$archive" | tee "$work/evidence/installed-exact.txt"
echo "PASS: disposable container $engine/$location lifecycle, outbox, native UI and exact installed bytes."
