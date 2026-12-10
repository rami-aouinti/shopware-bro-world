<?php

declare(strict_types=1);

require '/var/www/html/vendor/autoload.php';

(new Symfony\Component\Dotenv\Dotenv())->bootEnv('/var/www/html/.env');
$dsn = $_SERVER['DATABASE_URL'] ?? $_ENV['DATABASE_URL'] ?? '';
$parser = new Doctrine\DBAL\Tools\DsnParser(['mysql' => 'pdo_mysql', 'mysql2' => 'pdo_mysql', 'mariadb' => 'pdo_mysql']);
$config = $parser->parse($dsn);
if (empty($config['dbname']) || !isset($config['user'])) {
    fwrite(STDERR, "Missing database configuration\n");
    exit(1);
}
$args = ['mysqldump', '--single-transaction', '--quick', '--no-tablespaces', '--hex-blob', '--triggers', '--set-gtid-purged=OFF', '--host=' . ($config['host'] ?? 'localhost'), '--port=' . ($config['port'] ?? 3306), '--user=' . $config['user']];
if (!empty($config['unix_socket'])) {
    $args[] = '--socket=' . $config['unix_socket'];
}
$args[] = '--';
$args[] = $config['dbname'];
$env = getenv();
$env['MYSQL_PWD'] = $config['password'] ?? '';
$process = proc_open($args, [0 => ['file', '/dev/null', 'r'], 1 => STDOUT, 2 => STDERR], $pipes, null, $env);
exit(is_resource($process) ? proc_close($process) : 1);
