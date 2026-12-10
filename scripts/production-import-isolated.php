<?php
declare(strict_types=1);

require '/var/www/html/vendor/autoload.php';
(new Symfony\Component\Dotenv\Dotenv())->bootEnv('/var/www/html/.env');
$parser = new Doctrine\DBAL\Tools\DsnParser(['mysql'=>'pdo_mysql','mysql2'=>'pdo_mysql','mariadb'=>'pdo_mysql']);
$config = $parser->parse($_SERVER['DATABASE_URL'] ?? $_ENV['DATABASE_URL'] ?? '');
if (!in_array($config['host'] ?? 'localhost', ['localhost', '127.0.0.1', '::1'], true)
    || empty($config['dbname']) || !isset($config['user'])) {
    throw new RuntimeException('Restore requires a local database in the isolated container.');
}
$args = ['mysql', '--host=' . ($config['host'] ?? 'localhost'), '--port=' . ($config['port'] ?? 3306), '--user=' . $config['user']];
if (!empty($config['unix_socket'])) {
    $args[] = '--socket=' . $config['unix_socket'];
}
$args[] = '--';
$args[] = $config['dbname'];
$env = getenv();
$env['MYSQL_PWD'] = $config['password'] ?? '';
$process = proc_open($args, [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes, null, $env);
if (!is_resource($process) || proc_close($process) !== 0) {
    exit(1);
}
$db = Doctrine\DBAL\DriverManager::getConnection($config);
foreach (['product', 'customer', 'order'] as $table) {
    printf("%s: %s\n", $table, $db->fetchOne('SELECT COUNT(*) FROM ' . $db->quoteIdentifier($table)));
}
if (!$db->fetchOne('SELECT COUNT(*) FROM sales_channel_domain WHERE url = ?', ['https://bro-world.shop'])) {
    throw new RuntimeException('Expected storefront domain missing.');
}
