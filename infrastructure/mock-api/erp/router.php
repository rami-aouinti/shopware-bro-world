<?php
declare(strict_types=1);
header('Content-Type: application/json');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/health') { echo '{"status":"ok"}'; return; }
$secret = getenv('ERP_MOCK_TOKEN') ?: 'local-demo-only';
if (!hash_equals('Bearer '.$secret, $_SERVER['HTTP_AUTHORIZATION'] ?? '')) { http_response_code(401); echo '{}'; return; }
if ($path === '/stocks' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    if (getenv('ERP_MOCK_FAIL_STOCKS') === '1') { http_response_code(503); echo '{}'; return; }
    $file = '/data/stocks.json';
    if (!is_file($file)) { echo '{"items":[]}'; return; }
    $data = file_get_contents($file);
    if ($data === false) { http_response_code(503); echo '{}'; return; }
    echo $data;
    return;
}
if ($path === '/orders' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $payload=json_decode(file_get_contents('php://input'),true);
    $id=$payload['orderId']??null; $key=$_SERVER['HTTP_IDEMPOTENCY_KEY']??'';
    if (!is_string($id) || !preg_match('/^[a-f0-9]{32}$/D',$id) || $key!=='shopware-order-'.$id || !is_array($payload['items']??null)) { http_response_code(400); echo '{}'; return; }
    if (getenv('ERP_MOCK_FAIL_ORDERS')==='1') { http_response_code(503); echo '{}'; return; }
    $file=fopen('/data/orders.json','c+');
    if (!$file || !flock($file,LOCK_EX)) { http_response_code(503); echo '{}'; return; }
    try {
        $raw=stream_get_contents($file); $orders=$raw===''?[]:json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        $hash=hash('sha256',json_encode($payload,JSON_THROW_ON_ERROR));
        if (isset($orders[$key]) && $orders[$key]!==$hash) { http_response_code(409); echo '{}'; return; }
        if (!isset($orders[$key])) {
            $orders[$key]=$hash; $encoded=json_encode($orders,JSON_THROW_ON_ERROR);
            rewind($file);
            if (!ftruncate($file,0) || fwrite($file,$encoded)!==strlen($encoded) || !fflush($file)) { http_response_code(503); echo '{}'; return; }
            http_response_code(201);
        }
        echo json_encode(['orderId'=>$id]);
    } finally { flock($file,LOCK_UN); fclose($file); }
    return;
}
if ($path !== '/stock' || $_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(404); echo '{}'; return; }
$sku = $_GET['sku'] ?? '';
if (!is_string($sku) || !preg_match('/^[A-Za-z0-9._-]{1,64}$/D', $sku)) { http_response_code(400); echo '{}'; return; }
$quantity = filter_var($_GET['quantity'] ?? '42', FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>1000000]]);
$version = filter_var($_GET['version'] ?? '1', FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>2147483647]]);
if ($quantity === false || $version === false) { http_response_code(400); echo '{}'; return; }
echo json_encode(['sku'=>$sku,'quantity'=>$quantity,'version'=>$version], JSON_THROW_ON_ERROR);
