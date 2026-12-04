<?php declare(strict_types=1);
require __DIR__.'/../src/Stock/StockSnapshot.php';
require __DIR__.'/../src/Stock/StockFeedDecoder.php';
$d=new BroWorldErpConnector\Stock\StockFeedDecoder();
$a=['sku'=>'DEMO.1','quantity'=>0,'version'=>1];
if ($d->decode(['items'=>[]])!==[] || $d->decode(['items'=>[$a]])[0]->quantity!==0) throw new RuntimeException('valid feed');
foreach ([[],['items'=>[$a,$a]],['items'=>[null]],['items'=>[['sku'=>'X','quantity'=>-1,'version'=>1]]],['items'=>array_fill(0,101,$a)]] as $bad) {
    try { $d->decode($bad); } catch (InvalidArgumentException $e) { continue; }
    throw new RuntimeException('invalid feed accepted');
}
echo "7 stock feed cases passed\n";
