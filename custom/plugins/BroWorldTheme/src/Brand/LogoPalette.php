<?php
declare(strict_types=1);

namespace BroWorldTheme\Brand;

final class LogoPalette
{
    /** @param iterable<array{0:int,1:int,2:int,3:int}> $pixels */
    public static function suggest(iterable $pixels): array
    {
        $bins = [];
        foreach ($pixels as [$r, $g, $b, $alpha]) {
            if ($alpha > 63 || min($r, $g, $b) > 238 || max($r, $g, $b) < 20) {
                continue;
            }
            $key = sprintf('%d:%d:%d', $r >> 5, $g >> 5, $b >> 5);
            $bins[$key] ??= [0, 0, 0, 0];
            $bins[$key][0]++;
            $bins[$key][1] += $r;
            $bins[$key][2] += $g;
            $bins[$key][3] += $b;
        }
        uasort($bins, static fn(array $a, array $b): int => $b[0] <=> $a[0]);
        $colors = [];
        foreach (array_slice($bins, 0, 24) as [$count, $r, $g, $b]) {
            $colors[] = [(int) round($r / $count), (int) round($g / $count), (int) round($b / $count)];
        }
        $primary = $colors[0] ?? [52, 72, 63];
        $accent = null;
        foreach ($colors as $color) {
            $distance = sqrt(array_sum(array_map(static fn(int $a, int $b): int => ($a - $b) ** 2, $primary, $color)));
            if ($distance >= 90) {
                $accent = $color;
                break;
            }
        }
        $accent ??= $primary;
        $primary = self::darken($primary);
        $accent = self::darken($accent);
        $tint = static fn(array $rgb, float $weight): string => self::hex(array_map(static fn(int $v): int => (int) round(255 * (1 - $weight) + $v * $weight), $rgb));
        return [
            'bw-color-preset' => 0,
            'sw-color-brand-primary' => self::hex($primary),
            'bw-accent-color' => self::hex($accent),
            'bw-ink-color' => '#17212b',
            'bw-paper-color' => $tint($primary, .04),
            'bw-hero-color' => self::hex($primary),
            'bw-header-color' => '#ffffff',
            'bw-usp-background' => $tint($primary, .12),
            'bw-usp-text-color' => '#17212b',
            'bw-footer-background' => $tint($primary, .07),
            'bw-footer-text' => '#17212b',
        ];
    }

    private static function darken(array $rgb): array
    {
        while (self::contrastWithWhite($rgb) < 4.5) {
            $rgb = array_map(static fn(int $v): int => (int) floor($v * .9), $rgb);
        }
        return $rgb;
    }

    public static function contrastWithWhite(array $rgb): float
    {
        $linear = array_map(static function (int $v): float {
            $s = $v / 255;
            return $s <= .04045 ? $s / 12.92 : (($s + .055) / 1.055) ** 2.4;
        }, $rgb);
        return 1.05 / (.05 + .2126 * $linear[0] + .7152 * $linear[1] + .0722 * $linear[2]);
    }

    private static function hex(array $rgb): string
    {
        return sprintf('#%02x%02x%02x', ...$rgb);
    }
}
