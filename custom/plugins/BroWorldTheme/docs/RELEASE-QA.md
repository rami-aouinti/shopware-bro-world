# Release acceptance

Static checks: php lint, campaign visibility, product selection, logo palette, theme configuration references, JSON and preset parity. This patch fixes malformed social URL regexes and prevents compact-header corrections overriding stacked/classic variants. No visual or performance certification is implied.

Before release: confirm Validate and Shopware frontend build workflows pass for the same SHA, stage the immutable GHCR release using the production runbook, compile the assigned theme, then verify home/category/search/product/cart/checkout/account at 390, 768 and 1440 px in light and dark modes. Test keyboard navigation, filters, quantity changes, promotions, guest checkout, test payment and translations. Check console errors, layout overflow, Lighthouse metrics and real screenshots. Roll back using existing release procedures if any critical test fails. Do not execute real orders as a smoke test.
