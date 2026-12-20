// SPDX-License-Identifier: GPL-3.0-or-later
import { defineConfig } from '@playwright/test';

if (process.env.DEVOPSBRIDGE_DISPOSABLE_LAB !== 'YES' || process.env.DEVOPSBRIDGE_CONTAINER_QA !== 'YES') {
  throw new Error('Explicit disposable container opt-in required');
}
export default defineConfig({
  testDir: './tests/container', workers: 1, retries: 0, timeout: 45000,
  reporter: [['list'], ['json', { outputFile: 'test-results/container-results.json' }]],
  use: { baseURL: 'http://127.0.0.1:18088', headless: true, trace: 'off', screenshot: 'only-on-failure',
    viewport: { width: 1440, height: 1000 } },
});
