<?php
declare(strict_types=1);
header('Content-Type: application/json');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/health') { echo '{"status":"ok"}'; return; }
if ($path !== '/stock' || $_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(404); echo '{}'; return; }
$secret = getenv('ERP_MOCK_TOKEN') ?: 'local-demo-only';
if (!hash_equals('Bearer '.$secret, $_SERVER['HTTP_AUTHORIZATION'] ?? '')) { http_response_code(401); echo '{}'; return; }
$sku = $_GET['sku'] ?? '';
if (!is_string($sku) || !preg_match('/^[A-Za-z0-9._-]{1,64}$/D', $sku)) { http_response_code(400); echo '{}'; return; }
$quantity = filter_var($_GET['quantity'] ?? '42', FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>1000000]]);
$version = filter_var($_GET['version'] ?? '1', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>2147483647]]);
if ($quantity === false || $version === false) { http_response_code(400); echo '{}'; return; }
echo json_encode(['sku'=>$sku,'quantity'=>$quantity,'version'=>$version], JSON_THROW_ON_ERROR);
