<?php
declare(strict_types=1);
require __DIR__ . '/../src/Cms/ProductSelection.php';
use BroWorldTheme\Cms\ProductSelection;
$a = str_repeat('a', 32);
$b = str_repeat('b', 32);
$cases = [
    [null, []],
    [[], []],
    [[strtoupper($a), $a, 'invalid', 123, $b], [$a, $b]],
    [array_map(fn ($i) => sprintf('%032x', $i), range(1, 20)), array_map(fn ($i) => sprintf('%032x', $i), range(1, 12))],
];
foreach ($cases as [$input, $expected]) {
    if (ProductSelection::normalize($input) !== $expected) {
        throw new RuntimeException('Unexpected selection normalization');
    }
}
echo "4 selection cases passed\n";
