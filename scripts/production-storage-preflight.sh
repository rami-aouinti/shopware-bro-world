#!/usr/bin/env bash
set -Eeuo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."
for p in .env.local config/packages/bro_world_proxy.yaml; do
  [[ -s ".production/storage/$p" && ! -L ".production/storage/$p" ]] || { echo "Invalid staged file: $p" >&2; exit 1; }
done
for p in config/jwt public/media public/thumbnail public/theme public/bundles public/sitemap files; do
  [[ -d ".production/storage/$p" && ! -L ".production/storage/$p" ]] || { echo "Invalid staged directory: $p" >&2; exit 1; }
done
backup="$(cat .production/storage/.source-backup)"
bash scripts/production-verify-backup.sh "$backup"
docker compose -f compose.yaml -f compose.persistence.yaml config --quiet
echo "Candidate compose overlay validated. No mounts activated."
echo "Source snapshot: $backup"
echo "Database server version:"
docker compose exec -T shopware php <<'PHP'
<?php
require '/var/www/html/vendor/autoload.php';
(new Symfony\Component\Dotenv\Dotenv())->bootEnv('/var/www/html/.env');
$parser = new Doctrine\DBAL\Tools\DsnParser(['mysql'=>'pdo_mysql','mysql2'=>'pdo_mysql','mariadb'=>'pdo_mysql']);
$db = Doctrine\DBAL\DriverManager::getConnection($parser->parse($_SERVER['DATABASE_URL'] ?? $_ENV['DATABASE_URL']));
echo $db->fetchOne('SELECT VERSION()'), PHP_EOL;
PHP
