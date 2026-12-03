<?php declare(strict_types=1);
require __DIR__.'/../src/Export/FailureClassifier.php';
$p=new BroWorldErpConnector\Export\FailureClassifier();
foreach ([0=>true,408=>true,429=>true,500=>true,503=>true,599=>true,400=>false,401=>false,409=>false,600=>false] as $code=>$expected) {
    if ($p->retryable($code)!==$expected) throw new RuntimeException('Unexpected classification');
}
echo "10 failure classification cases passed\n";
