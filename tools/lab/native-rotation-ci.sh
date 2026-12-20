#!/usr/bin/env bash
# SPDX-License-Identifier: GPL-3.0-or-later
# GitHub-hosted disposable CI only; never a maintenance command for the shared VM.
set -euo pipefail
[[ "${GITHUB_ACTIONS:-}" == true && "${DEVOPSBRIDGE_DISPOSABLE_LAB:-}" == YES ]] || exit 2
[[ "${DEVOPSBRIDGE_CI_DB_CONTAINER:-}" =~ ^[a-f0-9]{12,64}$ && -d "${RUNNER_TEMP:-}" ]] || exit 2
core=/var/www/devopsbridge-lab/glpi
configuration="$core/tests/config"
for rotation_oauth_file in oauth.pem oauth.pub; do
  sudo install -o root -g www-data -m 640 "$core/config/$rotation_oauth_file" "$configuration/$rotation_oauth_file"
done
private="$(mktemp -d "$RUNNER_TEMP/devopsbridge-rotation-private-XXXXXXXX")"
chmod 700 "$private"
umask 077
db() { docker exec -i -e MYSQL_PWD=disposable-ci-root "$DEVOPSBRIDGE_CI_DB_CONTAINER" "$@" --user=root devopsbridge_ci; }
dump() { db mariadb-dump --no-tablespaces --single-transaction --routines --triggers --skip-comments --skip-dump-date --order-by-primary; }
isolated() {
  sudo -u www-data env DEVOPSBRIDGE_DISPOSABLE_LAB=YES GLPI_ROOT="$core" GLPI_CONFIG_DIR="$configuration" \
    GLPI_VAR_DIR="$core/tests/files" DEVOPSBRIDGE_TEST_DATABASE=devopsbridge_ci "$@"
}
proof() { isolated php /var/tmp/devopsbridge-native-key-rotation.php "$@"; }
restore() {
  db mariadb < "$private/$1.sql"
  sudo install -o root -g www-data -m 640 "$private/original.key" "$configuration/glpicrypt.key"
}
sudo test -f "$configuration/glpicrypt.key"
sudo test ! -L "$configuration/glpicrypt.key"
[[ "$(sudo stat -c '%d:%i' "$configuration/glpicrypt.key")" != "$(sudo stat -c '%d:%i' "$core/config/glpicrypt.key")" ]] || exit 2
sudo install -o root -g www-data -m 640 tests/native-key-rotation.php /var/tmp/devopsbridge-native-key-rotation.php
sudo sha256sum "$core/config/glpicrypt.key" > "$private/main-key-before.sha256"
sudo cat "$configuration/glpicrypt.key" > "$private/original.key"
dump > "$private/original.sql"
[[ -s "$private/original.sql" && -s "$private/original.key" ]] || exit 2
proof before
dump > "$private/seeded.sql"
trap 'sudo chown root:www-data /var/www/devopsbridge-lab/glpi/tests/config/glpicrypt.key; sudo chmod 640 /var/www/devopsbridge-lab/glpi/tests/config/glpicrypt.key' EXIT
sudo chown www-data:www-data "$configuration/glpicrypt.key"
isolated php "$core/bin/console" security:change_key --no-interaction
sudo chown root:www-data "$configuration/glpicrypt.key"
sudo chmod 640 "$configuration/glpicrypt.key"
proof after
restore seeded
proof restored
restore original
dump > "$private/restored.sql"
python3 tools/canonicalize_sql.py "$private/original.sql" "$private/original.canonical.sql"
python3 tools/canonicalize_sql.py "$private/restored.sql" "$private/restored.canonical.sql"
cmp --silent "$private/original.canonical.sql" "$private/restored.canonical.sql"
sudo cat "$configuration/glpicrypt.key" > "$private/restored.key"
cmp --silent "$private/original.key" "$private/restored.key"
sudo sha256sum "$core/config/glpicrypt.key" > "$private/main-key-after.sha256"
cmp --silent "$private/main-key-before.sha256" "$private/main-key-after.sha256"
echo 'PASS: native isolated rotation, exact seeded and original recovery; primary key unchanged; no remote calls.'
