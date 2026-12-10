const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const fs = require('node:fs/promises');

const base = 'http://127.0.0.1:8080';
const widths = [320, 375, 768, 1024, 1440, 1920];

for (const width of widths) {
  test('homepage and appearance ' + width, async ({ page }, testInfo) => {
    await page.setViewportSize({ width, height: 900 });
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    const response = await page.goto(base, { waitUntil: 'domcontentloaded' });
    expect(response.status()).toBe(200);
    expect(new URL(page.url()).origin).toBe(base);
    // Prove the custom theme is actually assigned, not the stock theme.
    await expect(page.locator('.bw-header-grid')).toBeVisible();
    await expect(page.locator('main#content-main')).toBeVisible();
    for (const mode of ['light', 'dark']) {
      await page.evaluate(value => {
        localStorage.setItem('broworld-appearance-v1', value);
      }, mode);
      await page.reload({ waitUntil: 'load' });
      await expect(page.locator('html')).toHaveAttribute('data-bw-appearance', mode);
      const overflow = await page.evaluate(() => ({
        document: document.documentElement.scrollWidth,
        viewport: document.documentElement.clientWidth
      }));
      const imageFailures = await page.locator('.bw-commerce-hero-image').evaluateAll(images =>
        images.filter(image => image.complete && image.naturalWidth === 0).map(image => image.currentSrc || image.src));
      expect.soft(imageFailures, 'Broken hero images').toEqual([]);
      await page.screenshot({ path: testInfo.outputPath(mode + '.png'), fullPage: true, animations: 'disabled' });
      expect.soft(overflow.document, 'Horizontal overflow: ' + mode).toBeLessThanOrEqual(overflow.viewport + 1);
    }
    expect.soft(errors, 'Uncaught JavaScript errors').toEqual([]);
    if (width === 1440) {
      const result = await new AxeBuilder({ page }).withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa']).analyze();
      await fs.writeFile(testInfo.outputPath('axe-dark.json'), JSON.stringify(result.violations, null, 2));
      await testInfo.attach('Accessibility findings (advisory)', { body: JSON.stringify(result.violations), contentType: 'application/json' });
    }
  });
}

test('search and account login', async ({ page }, testInfo) => {
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  for (const path of ['/search?search=demo', '/account/login']) {
    const response = await page.goto(base + path, { waitUntil: 'load' });
    expect(response.status()).toBe(200);
    await expect(page.locator('.bw-header-grid')).toBeVisible();
    await page.screenshot({ path: testInfo.outputPath(path.startsWith('/search') ? 'search.png' : 'login.png'), fullPage: true });
  }
  const input = page.locator('#loginPassword');
  await expect(input).toHaveAttribute('type', 'password');
  const button = page.locator('[data-bw-password-toggle][aria-controls="loginPassword"]');
  await expect(button).toBeVisible();
  await input.fill('Test-only-password');
  await button.click();
  await expect(input).toHaveAttribute('type', 'text');
  await expect(button).toHaveAttribute('aria-pressed', 'true');
  await button.click();
  await expect(input).toHaveAttribute('type', 'password');
  await input.clear();
  expect(errors).toEqual([]);
});


test('checkout cart layout keeps summary alongside products on desktop', async ({ page }) => {
  await page.setViewportSize({ width: 1440, height: 900 });
  await page.goto(base, { waitUntil: 'load' });
  const product = page.locator('a.bw-commerce-hero-product').first();
  // Demo data is available in the disposable Dockware storefront.
  await expect(product).toBeVisible();
  await product.click();
  const buy = page.locator('form[data-add-to-cart] button[type="submit"]').first();
  await expect(buy).toBeVisible();
  await buy.click();
  await expect(page.locator('.offcanvas-cart')).toBeVisible();
  await page.goto(base + '/checkout/cart', { waitUntil: 'load' });
  const main = page.locator('.checkout > .checkout-container > .checkout-main');
  const aside = page.locator('.checkout > .checkout-container > .checkout-aside');
  await expect(main).toBeVisible();
  await expect(aside).toBeVisible();
  const m = await main.boundingBox();
  const a = await aside.boundingBox();
  expect(a.x).toBeGreaterThanOrEqual(m.x + m.width - 1);
  expect(Math.abs(a.y - m.y)).toBeLessThan(12);
  await page.setViewportSize({ width: 375, height: 900 });
  const mobileMain = await main.boundingBox();
  const mobileAside = await aside.boundingBox();
  expect(mobileAside.y).toBeGreaterThanOrEqual(mobileMain.y + mobileMain.height - 1);
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth + 1)).toBe(true);
});
