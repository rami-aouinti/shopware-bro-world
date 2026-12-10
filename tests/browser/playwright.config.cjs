const { defineConfig } = require('@playwright/test');
module.exports = defineConfig({
  testDir: '.',
  testMatch: '**/*.spec.cjs',
  outputDir: '../../.production/browser-results',
  workers: 1,
  timeout: 90000,
  retries: 0,
  reporter: [['list'], ['html', { outputFolder: '../../.production/browser-report', open: 'never' }]],
  use: { browserName: 'chromium', trace: 'retain-on-failure', screenshot: 'only-on-failure' }
});
