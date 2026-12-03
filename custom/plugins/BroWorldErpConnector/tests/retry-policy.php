<?php declare(strict_types=1);
require __DIR__.'/../src/Export/RetryPolicy.php';
$p=new BroWorldErpConnector\Export\RetryPolicy();
foreach ([1=>30,2=>60,3=>120,4=>240,5=>480] as $n=>$delay) { if ($p->delay($n)!==$delay) throw new RuntimeException('delay'); }
foreach ([0=>true,408=>true,429=>true,503=>true,400=>false,401=>false,409=>false] as $code=>$expected) { if ($p->retryable($code)!==$expected) throw new RuntimeException('status'); }
echo "12 retry cases passed\n";
