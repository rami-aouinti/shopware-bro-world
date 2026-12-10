#!/usr/bin/env bash
set -Eeuo pipefail
# Run inside the target container, as www-data, after database recovery if applicable.
cd /var/www/html
php bin/console plugin:refresh --no-interaction
plan=$(php <<'PHP'
<?php
require 'vendor/autoload.php';
(new Symfony\Component\Dotenv\Dotenv())->bootEnv('.env');
$dsn = getenv('DATABASE_URL') ?: ($_SERVER['DATABASE_URL'] ?? $_ENV['DATABASE_URL'] ?? '');
$db = Doctrine\DBAL\DriverManager::getConnection((new Doctrine\DBAL\Tools\DsnParser(['mysql'=>'pdo_mysql','mysql2'=>'pdo_mysql','mariadb'=>'pdo_mysql']))->parse($dsn));
foreach ($db->fetchAllAssociative("SELECT name, version, active FROM plugin WHERE installed_at IS NOT NULL AND name LIKE 'BroWorld%' ORDER BY name") as $row) {
    $name = $row['name'];
    if (!preg_match('/^BroWorld[A-Za-z0-9]+$/D', $name)) { throw new RuntimeException('Invalid plugin name'); }
    $file = "custom/plugins/$name/composer.json";
    $meta = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
    $version = $meta['version'] ?? null;
    if (!is_string($version) || !is_string($row['version']) || version_compare($version, $row['version'], '<')) {
        throw new RuntimeException("Missing version or unsupported downgrade: $name");
    }
    if (version_compare($version, $row['version'], '>')) { echo $name, PHP_EOL; }
}
PHP
)
if [[ -n "$plan" ]]; then
  help=$(php bin/console plugin:update --help)
  grep -Fq -- '--skip-asset-build' <<< "$help" || { echo "Safe update flag unavailable" >&2; exit 1; }
  while IFS= read -r plugin; do
    echo "Updating $plugin"
    php bin/console plugin:update "$plugin" --skip-asset-build --no-interaction </dev/null
  done <<< "$plan"
fi
php bin/console cache:clear --no-interaction
php bin/console theme:refresh --no-interaction
php bin/console theme:compile --active-only --no-interaction
php bin/console cache:clear --no-interaction
php bin/console plugin:list
