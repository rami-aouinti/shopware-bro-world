<?php
declare(strict_types=1);
require __DIR__ . '/../src/Cms/CampaignVisibility.php';
use BroWorldTheme\Cms\CampaignVisibility;
$start = new DateTimeImmutable('2026-12-20T08:00:00+01:00');
$end = new DateTimeImmutable('2026-12-27T23:59:00+01:00');
foreach ([
    [true, $start, $end, true, $start->modify('-1 second'), false],
    [true, $start, $end, true, $start, true],
    [true, $start, $end, true, $end->modify('-1 second'), true],
    [true, $start, $end, true, $end, false],
    [false, null, null, true, $start, false],
    [true, null, null, false, $start, false],
    [true, null, null, true, $start, true],
] as [$active, $from, $until, $assigned, $now, $expected]) {
    if (CampaignVisibility::allows($active, $from, $until, $assigned, $now) !== $expected) {
        throw new RuntimeException('Unexpected visibility');
    }
}
echo "7 campaign visibility cases passed\n";
