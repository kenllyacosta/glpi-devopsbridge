#!/usr/bin/env bash
# SPDX-License-Identifier: GPL-3.0-or-later
# Run as root only on the explicitly authorized disposable VM.
set -euo pipefail
test "$(id -u)" = 0
lab=/home/ubuntu/devopsbridge-lab
site=/var/www/devopsbridge-lab
test -d "$lab"
test ! -e "$site"
test ! -e /etc/apache2/sites-available/devopsbridge-lab.conf
test ! -e /etc/apache2/conf-available/devopsbridge-lab-port.conf
existing_database=$(mariadb -N -e "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME='devopsbridge_lab'")
test -z "$existing_database"
php -r 'exit(PHP_VERSION_ID >= 80300 && PHP_VERSION_ID < 80600 && PHP_INT_SIZE === 8 ? 0 : 1);'
printf '%s\n' '7be43a9b472db86506975ccef278e8f1f8164c556b399e057184dae9fdedce02  /home/ubuntu/devopsbridge-lab/glpi-12.0.3.tgz' | sha256sum --check --strict
apt-get install -y gettext
mariadb-tzinfo-to-sql /usr/share/zoneinfo | mariadb mysql
install -d -m 755 "$site"
tar -xzf "$lab/glpi-12.0.3.tgz" -C "$site"
test -f "$site/glpi/vendor/autoload.php"
chown -R root:www-data "$site/glpi"
chmod -R g-w "$site/glpi"
chown -R www-data:www-data "$site/glpi/config" "$site/glpi/files" "$site/glpi/marketplace"
umask 077
LAB_DB_PASSWORD=$(openssl rand -hex 24)
printf 'LAB_DB_PASSWORD=%s\n' "$LAB_DB_PASSWORD" > "$lab/database.env"
chown ubuntu:ubuntu "$lab/database.env"
chmod 600 "$lab/database.env"
mariadb <<SQL
CREATE DATABASE devopsbridge_lab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'devopsbridge_lab'@'localhost' IDENTIFIED BY '${LAB_DB_PASSWORD}';
GRANT ALL PRIVILEGES ON devopsbridge_lab.* TO 'devopsbridge_lab'@'localhost';
GRANT SELECT ON mysql.time_zone_name TO 'devopsbridge_lab'@'localhost';
SQL
runuser -u www-data -- php "$site/glpi/bin/console" database:install \
  --db-host=localhost --db-name=devopsbridge_lab --db-user=devopsbridge_lab \
  --db-password="$LAB_DB_PASSWORD" --no-telemetry --no-interaction
unset LAB_DB_PASSWORD
cat > /etc/apache2/conf-available/devopsbridge-lab-port.conf <<'APACHE'
Listen 192.168.160.143:8088
APACHE
cat > /etc/apache2/sites-available/devopsbridge-lab.conf <<'APACHE'
<VirtualHost 192.168.160.143:8088>
    ServerName 192.168.160.143
    DocumentRoot /var/www/devopsbridge-lab/glpi/public
    <Directory /var/www/devopsbridge-lab/glpi/public>
        Require ip 127.0.0.1 ::1 192.168.160.0/24
        AllowOverride None
        Options -Indexes
        RewriteEngine On
        RewriteCond %{REQUEST_FILENAME} !-f
        RewriteRule ^(.*)$ index.php [QSA,L]
    </Directory>
    ErrorLog ${APACHE_LOG_DIR}/devopsbridge-lab-error.log
    CustomLog ${APACHE_LOG_DIR}/devopsbridge-lab-access.log combined
</VirtualHost>
APACHE
a2enmod rewrite
a2enconf devopsbridge-lab-port
a2ensite devopsbridge-lab
apache2ctl configtest
systemctl reload apache2
printf 'Lab installed at http://192.168.160.143:8088 (default GLPI accounts still require rotation).\n'
