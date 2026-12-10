# Logo palette advisor

Run `php custom/plugins/BroWorldTheme/tools/logo-palette.php /path/to/logo.png` locally with PHP GD. PNG/JPEG/WebP only; SVG must be rasterized first. The tool samples pixels, ignores transparent and near-white/black backgrounds, quantizes colors, selects a distinct accent where possible and darkens button colors for white-text contrast of at least 4.5:1. Copy the proposed settings into the assigned Shopware theme, choose preset 0 and compile. No API, upload endpoint, database write or automatic application is involved. Admin media picker integration is a future task. Inspect the result visually; the algorithm is heuristic and may misinterpret complex logos.

Test: `php custom/plugins/BroWorldTheme/tests/logo-palette.php`.
