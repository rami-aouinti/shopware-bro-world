<?php declare(strict_types=1);
require __DIR__.'/../src/Stock/StockSnapshot.php';
require __DIR__.'/../src/Stock/SyncOutcome.php';
require __DIR__.'/../src/Stock/RevisionPolicy.php';
use BroWorldErpConnector\Stock\{RevisionPolicy, StockSnapshot, SyncOutcome};

$policy = new RevisionPolicy();
$cases = [
    [1,42,0,0,SyncOutcome::Applied],
    [2,75,1,42,SyncOutcome::Applied],
    [1,42,1,42,SyncOutcome::Duplicate],
    [1,43,1,42,SyncOutcome::Conflict],
    [1,42,2,75,SyncOutcome::Stale],
    [3,0,2,75,SyncOutcome::Applied],
];
foreach ($cases as [$revision,$quantity,$current,$stock,$expected]) {
    if ($policy->decide(new StockSnapshot('DEMO.1',$quantity,$revision),$current,$stock) !== $expected) {
        throw new RuntimeException('Unexpected decision');
    }
}
foreach (SyncOutcome::cases() as $outcome) {
    if ($outcome->isSuccessful() !== in_array($outcome,[SyncOutcome::Applied,SyncOutcome::Duplicate,SyncOutcome::Stale],true)) {
        throw new RuntimeException('Unexpected exit classification');
    }
}
echo "6 revision cases and 5 outcome cases passed\n";
