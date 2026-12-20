// SPDX-License-Identifier: GPL-3.0-or-later
import { defineConfig } from '@playwright/test';

if (process.env.DEVOPSBRIDGE_DISPOSABLE_LAB !== 'YES') throw new Error('Explicit disposable-lab opt-in required');
const baseURL = process.env.DEVOPSBRIDGE_LAB_URL ?? 'http://192.168.160.143:8088';
if (baseURL !== 'http://192.168.160.143:8088') throw new Error('This QA profile is restricted to the authorized VM');
export default defineConfig({
  testDir: './tests/e2e',
  workers: 1,
  fullyParallel: false,
  timeout: 45000,
  retries: 0,
  reporter: [['list'], ['json', { outputFile: 'test-results/native-results.json' }]],
  use: { baseURL, headless: true, viewport: { width: 1440, height: 1000 }, screenshot: 'only-on-failure', trace: 'off' },
});
