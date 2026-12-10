<?php
declare(strict_types=1);
// Only executed inside the disposable CI Shopware container.
if (getenv('BW_EPHEMERAL_BROWSER_CI') !== '1') {
    throw new RuntimeException('Refusing to modify domains outside browser CI');
}
require 'vendor/autoload.php';
(new Symfony\Component\Dotenv\Dotenv())->bootEnv('.env');
$dsn = getenv('DATABASE_URL') ?: ($_SERVER['DATABASE_URL'] ?? $_ENV['DATABASE_URL'] ?? '');
$db = Doctrine\DBAL\DriverManager::getConnection((new Doctrine\DBAL\Tools\DsnParser(['mysql'=>'pdo_mysql','mysql2'=>'pdo_mysql','mariadb'=>'pdo_mysql']))->parse($dsn));
$domains = $db->fetchAllAssociative('SELECT d.id, d.url FROM sales_channel_domain d INNER JOIN sales_channel s ON s.id = d.sales_channel_id WHERE s.active = 1 AND s.type_id = ?', [hex2bin('8a243080f92e4c719546314b577cf82b')]);
foreach ($domains as $domain) {
    echo 'Existing test domain: ', $domain['url'], PHP_EOL;
}
if (!$domains) {
    throw new RuntimeException('No active storefront domain');
}
$target = 'http://127.0.0.1:8080';
foreach ($domains as $domain) {
    if (rtrim($domain['url'], '/') === $target) {
        echo 'Test domain already configured', PHP_EOL;
        exit(0);
    }
}
// Prefer an existing root domain over a language-prefixed domain.
usort($domains, static fn(array $a, array $b): int => strlen(parse_url($a['url'], PHP_URL_PATH) ?? '') <=> strlen(parse_url($b['url'], PHP_URL_PATH) ?? ''));
$db->update('sales_channel_domain', ['url' => $target], ['id' => $domains[0]['id']]);
echo 'Configured disposable storefront domain: ', $target, PHP_EOL;
