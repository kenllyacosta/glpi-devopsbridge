#!/usr/bin/env bash
# SPDX-License-Identifier: GPL-3.0-or-later
# Sourced only by container-qa.sh, before any browser starts. Backups never enter evidence/.
set -euo pipefail
[[ "${DEVOPSBRIDGE_DISPOSABLE_LAB:-}" == YES && "${browser_started:-1}" == 0 ]] || exit 2
[[ "${project:-}" == "devopsbridge-qa-${engine:-}-${location:-}" && -d "$work/evidence" ]] || exit 2
[[ "${compose[0]:-}" == docker && "${compose[1]:-}" == compose ]] || exit 2
rotation_private="$work/rotation-private"
[[ ! -e "$rotation_private" ]] || exit 2
mkdir -m 700 "$rotation_private"
rotation_umask="$(umask)"
umask 077
case "$engine" in
  mysql) rotation_dump=(mysqldump --no-tablespaces --set-gtid-purged=OFF --column-statistics=0); rotation_client=mysql ;;
  mariadb) rotation_dump=(mariadb-dump --no-tablespaces); rotation_client=mariadb ;;
  *) exit 2 ;;
esac
rotation_database() {
  "${compose[@]}" exec -T -e MYSQL_PWD=disposable-container-root db "$@" --user=root devopsbridge_container
}
rotation_dump_database() {
  rotation_database "${rotation_dump[@]}" --single-transaction --routines --triggers \
    --skip-comments --skip-dump-date --order-by-primary
}
rotation_glpi() {
  "${compose[@]}" exec -T glpi env DEVOPSBRIDGE_DISPOSABLE_LAB=YES GLPI_ROOT=/var/www/glpi \
    GLPI_CONFIG_DIR=/var/glpi/devopsbridge-qa/config GLPI_VAR_DIR=/var/glpi/devopsbridge-qa/files \
    DEVOPSBRIDGE_TEST_DATABASE=devopsbridge_container "$@"
}
rotation_proof() { rotation_glpi php /tmp/devopsbridge-native-key-rotation.php "$@"; }
rotation_restore() {
  rotation_database "$rotation_client" < "$rotation_private/$1.sql"
  "${compose[@]}" exec -T glpi sh -c 'cat > /var/glpi/devopsbridge-qa/config/glpicrypt.key; chmod 600 /var/glpi/devopsbridge-qa/config/glpicrypt.key' \
    < "$rotation_private/original.key"
}
"${compose[@]}" exec -T glpi sh -c \
  'test -f /var/glpi/devopsbridge-qa/config/glpicrypt.key && test ! -L /var/glpi/devopsbridge-qa/config/glpicrypt.key && test "$(stat -c "%d:%i" /var/glpi/devopsbridge-qa/config/glpicrypt.key)" != "$(stat -c "%d:%i" /var/glpi/config/glpicrypt.key)"'
"${compose[@]}" exec -T glpi sha256sum /var/glpi/config/glpicrypt.key > "$rotation_private/main-key-before.sha256"
"${compose[@]}" exec -T glpi cat /var/glpi/devopsbridge-qa/config/glpicrypt.key > "$rotation_private/original.key"
rotation_dump_database > "$rotation_private/original.sql"
[[ -s "$rotation_private/original.sql" && -s "$rotation_private/original.key" ]] || exit 2
rotation_proof before
rotation_dump_database > "$rotation_private/seeded.sql"
rotation_glpi php /var/www/glpi/bin/console security:change_key --no-interaction
rotation_proof after
rotation_restore seeded
rotation_proof restored
rotation_restore original
rotation_dump_database > "$rotation_private/restored.sql"
python3 tools/canonicalize_sql.py "$rotation_private/original.sql" "$rotation_private/original.canonical.sql"
python3 tools/canonicalize_sql.py "$rotation_private/restored.sql" "$rotation_private/restored.canonical.sql"
cmp --silent "$rotation_private/original.canonical.sql" "$rotation_private/restored.canonical.sql"
"${compose[@]}" exec -T glpi cat /var/glpi/devopsbridge-qa/config/glpicrypt.key > "$rotation_private/restored.key"
cmp --silent "$rotation_private/original.key" "$rotation_private/restored.key"
"${compose[@]}" exec -T glpi sha256sum /var/glpi/config/glpicrypt.key > "$rotation_private/main-key-after.sha256"
cmp --silent "$rotation_private/main-key-before.sha256" "$rotation_private/main-key-after.sha256"
umask "$rotation_umask"
echo 'PASS: isolated native rotation, seeded proof restoration and exact original database/key cleanup; primary key unchanged.'
