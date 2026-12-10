<?php
declare(strict_types=1);

use BroWorldTheme\Brand\LogoPalette;

require __DIR__ . '/../src/Brand/LogoPalette.php';

try {
    if ($argc !== 2 || !is_file($argv[1]) || !is_readable($argv[1])) {
        throw new RuntimeException('Usage: php tools/logo-palette.php /path/to/logo.png');
    }
    if (!extension_loaded('gd')) {
        throw new RuntimeException('PHP GD is required.');
    }
    $size = filesize($argv[1]);
    if ($size === false || $size > 8 * 1024 * 1024) {
        throw new RuntimeException('Image exceeds 8 MiB limit.');
    }
    $info = @getimagesize($argv[1]);
    if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)
        || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 4_000_000) {
        throw new RuntimeException('Use a PNG, JPEG or WebP of at most 4 megapixels.');
    }
    $image = @imagecreatefromstring((string) file_get_contents($argv[1]));
    if (!$image) {
        throw new RuntimeException('Cannot decode image.');
    }
    $pixels = (static function () use ($image): Generator {
        $w = imagesx($image);
        $h = imagesy($image);
        $stepX = max(1, (int) ceil($w / 96));
        $stepY = max(1, (int) ceil($h / 96));
        for ($y = 0; $y < $h; $y += $stepY) {
            for ($x = 0; $x < $w; $x += $stepX) {
                $c = imagecolorsforindex($image, imagecolorat($image, $x, $y));
                yield [$c['red'], $c['green'], $c['blue'], $c['alpha']];
            }
        }
    })();
    echo json_encode(LogoPalette::suggest($pixels), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR), PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
