<?php
declare(strict_types=1);
require __DIR__.'/../src/Stock/StockSnapshot.php';
use BroWorldErpConnector\Stock\StockSnapshot;
$s = StockSnapshot::fromArray(['sku'=>'SW10001','quantity'=>0,'version'=>1]);
if ($s->quantity !== 0) { throw new RuntimeException('Zero stock must be valid'); }
foreach ([['sku'=>'SW10001','quantity'=>-1,'version'=>1],['sku'=>'SW10001','quantity'=>'42','version'=>1],['sku'=>'bad sku','quantity'=>1,'version'=>1],['sku'=>'SW10001','quantity'=>1,'version'=>0]] as $bad) {
    try { StockSnapshot::fromArray($bad); } catch (InvalidArgumentException) { continue; }
    throw new RuntimeException('Invalid payload accepted');
}
echo "5 snapshot cases passed\n";
