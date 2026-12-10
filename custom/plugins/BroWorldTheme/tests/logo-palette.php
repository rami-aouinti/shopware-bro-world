<?php
declare(strict_types=1);
use BroWorldTheme\Brand\LogoPalette;
require __DIR__ . '/../src/Brand/LogoPalette.php';
function check(bool $ok, string $message): void {
    if (!$ok) { throw new RuntimeException($message); }
}
$p = LogoPalette::suggest(array_merge(array_fill(0, 20, [23,74,133,0]), array_fill(0, 10, [230,125,30,0]), array_fill(0, 100, [255,255,255,0]), array_fill(0, 100, [255,0,0,127])));
check($p['sw-color-brand-primary'] === '#174a85', 'Dominant blue');
check($p['bw-accent-color'] !== $p['sw-color-brand-primary'], 'Distinct accent');
foreach (['sw-color-brand-primary','bw-accent-color','bw-hero-color'] as $key) {
    $rgb = sscanf($p[$key], '#%02x%02x%02x');
    check(LogoPalette::contrastWithWhite($rgb) >= 4.5, 'White contrast: ' . $key);
}
check(LogoPalette::suggest([])['sw-color-brand-primary'] === '#34483f', 'Empty fallback');
check($p['bw-color-preset'] === 0, 'Custom mode');
echo "Logo palette tests passed\n";
