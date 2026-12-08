#!/bin/sh
# Buat settings.php dari env Railway setiap start container.
# Alasannya: settings.php tidak ada di volume, jadi hilang tiap redeploy.
set -e

SITE=/opt/drupal/web/sites/default

cp "$SITE/default.settings.php" "$SITE/settings.php"

cat >> "$SITE/settings.php" <<'EOF'

$databases['default']['default'] = [
  'database' => getenv('MYSQLDATABASE'),
  'username' => getenv('MYSQLUSER'),
  'password' => getenv('MYSQLPASSWORD'),
  'host' => getenv('MYSQLHOST'),
  'port' => getenv('MYSQLPORT'),
  'driver' => 'mysql',
  'prefix' => '',
  'namespace' => 'Drupal\\mysql\\Driver\\Database\\mysql',
  'autoload' => 'core/modules/mysql/src/Driver/Database/mysql/',
];

$settings['hash_salt'] = getenv('DRUPAL_HASH_SALT');
$settings['config_sync_directory'] = '/opt/drupal/config';

// Railway menghentikan HTTPS di proxy.
$settings['reverse_proxy'] = TRUE;
$settings['reverse_proxy_addresses'] = [$_SERVER['REMOTE_ADDR'] ?? ''];

// Tambahkan domain custom di sini nanti.
$settings['trusted_host_patterns'] = [
  '^.+\.up\.railway\.app$',
];
EOF

chown www-data:www-data "$SITE/settings.php"
mkdir -p "$SITE/files"
chown -R www-data:www-data "$SITE/files"

# Error "More than one MPM loaded": sisakan hanya mpm_prefork (dipakai mod_php).
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
[ -e /etc/apache2/mods-enabled/mpm_prefork.load ] || a2enmod mpm_prefork

exec docker-php-entrypoint "$@"