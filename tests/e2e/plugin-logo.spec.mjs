// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

test('native GLPI plugin logo route serves the packaged original artwork to administrators', async ({ page, request }) => {
  const route = '/Plugin/devopsbridge/Logo';
  expect([302, 401, 403]).toContain((await request.get(route, { maxRedirects: 0 })).status());
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await page.waitForURL('**/front/central.php');
  const response = await page.request.get(route);
  expect(response.status()).toBe(200);
  expect(response.headers()['content-type']).toContain('image/png');
  const bytes = await response.body();
  expect(bytes.subarray(0, 8).toString('hex')).toBe('89504e470d0a1a0a');
  expect(bytes.readUInt32BE(16)).toBe(512);
  expect(bytes.readUInt32BE(20)).toBe(512);
});
