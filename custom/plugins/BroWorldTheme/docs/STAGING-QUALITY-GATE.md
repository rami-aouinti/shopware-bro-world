# Staging acceptance gate

1. Static contracts and native Symfony Twig lint pass.
2. Full administration/storefront build passes on the exact staging SHA. Do not merge based on cancelled runs.
3. Provision a separate test environment with synthetic data, its own database and mail catcher; never reuse production volumes or credentials.
4. Check screenshots at 390, 768, 1440 px, light and dark. Review header, mega menu, home, listing, PDP, search, wishlist, cart, checkout, login and account subpages.
5. Exercise navigation, sorting, filters, pagination, variant selection, guest/customer wishlist, cart quantity/removal, coupons, test checkout, login, registration and account forms. Check browser console/network errors.
6. Record screenshots and results, obtain visual approval before merging into main.

Static checks are not rendering tests. No staging host is provisioned yet. Production is unchanged. Existing saved merchant color settings require review independently of source defaults.
