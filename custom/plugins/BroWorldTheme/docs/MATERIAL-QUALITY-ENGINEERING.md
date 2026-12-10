# Phase III — Performance & quality engineering

## Automated evidence
The frontend workflow emits a separate JSON quality artifact containing compressed archive size, asset counts and uncompressed bytes by extension and archive location, and the 20 largest assets. It does not change the deployment artifact contract. Duplicate packaged assets may appear in multiple roots; this report is not network transfer or compiled sales-channel CSS size. Compare reports for identical Shopware versions and build scopes.

Static regression checks protect native CMS gallery columns, known zero-height regression, checkout ESI header/footer, and native password recovery form composition. They do not execute Twig or JS.

## Browser acceptance matrix
Run on an isolated storefront with test products/customer/orders. Use 320, 375, 768, 1024, 1440 and 1920 CSS px, light/dark, keyboard navigation, single and multi-image products, filters, sorting, wishlist, checkout registration/confirmation/finish, account and password flows. Check focus, labels, horizontal overflow, image visibility and native form errors.

Measure real page requests and compiled theme CSS in browser DevTools. Collect LCP, INP and CLS via appropriate browser tooling and real-user data; no scores are claimed by the asset report. Avoid changing native image loading behavior without inspecting actual rendered markup and measuring LCP. No browser or WCAG compliance claim is made by static tests. Production unchanged.
