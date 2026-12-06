#!/bin/sh
# Starts Circlo in the container: Apache on Railway's port, writable upload
# folders, and the database tables on the first start.
set -e

# Railway sometimes loads a second Apache MPM, which stops Apache with
# "More than one MPM loaded". mod_php needs prefork only.
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
a2enmod -q mpm_prefork >/dev/null 2>&1 || true

PORT="${PORT:-8080}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

cd /var/www/html
mkdir -p uploads/items uploads/incidents uploads/donations logs
chown -R www-data:www-data uploads logs

# Creates the tables if the database is empty, and makes CIRCLO_ADMIN_EMAIL
# an admin. A failure here is logged but does not stop the site.
php database/install.php || echo "Database setup did not finish. See the message above."

exec apache2-foreground
