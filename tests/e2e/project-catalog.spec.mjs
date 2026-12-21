// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

test('scoped imported project teams and paths render without exposing credentials', async ({ page }) => {
  test.skip(process.env.DEVOPSBRIDGE_PROJECT_CATALOG_QA !== 'YES', 'Explicit sandbox catalog qualification required');
  const connection = process.env.DEVOPSBRIDGE_LAYOUT_CONNECTION;
  if (!/^[1-9][0-9]{0,6}$/.test(connection ?? '')) throw new Error('Verified sandbox connection required');
  const counts = ['TEAMS', 'AREAS', 'ITERATIONS'].map(key => {
    const value = process.env['DEVOPSBRIDGE_CATALOG_' + key];
    if (!/^[1-9][0-9]{0,3}$/.test(value ?? '')) throw new Error('Native readback counts required');
    return Number(value);
  });
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await page.waitForURL('**/front/central.php');
  await page.goto('/plugins/devopsbridge/front/connections.php?id=' + connection);
  if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
    await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
    await page.getByRole('button', { name: 'Verify', exact: true }).click();
  }
  await expect(page.locator('[name="credential"]')).toHaveValue('');
  const catalog = page.locator('section[aria-labelledby="devopsbridge-catalog-title"]');
  await expect(catalog).toBeVisible();
  for (const [index, caption] of ['Team', 'Area Path', 'Iteration Path'].entries()) {
    const table = catalog.locator('table').filter({ has: page.locator('caption').filter({ hasText: new RegExp('^\\s*' + caption + '\\s*$') }) });
    await expect(table.locator('caption')).toBeVisible();
    await expect(table.locator('tbody tr')).toHaveCount(counts[index]);
  }
  await page.setViewportSize({ width: 390, height: 844 });
  await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1);
  console.info(JSON.stringify({ result: 'PASS', connection: Number(connection), teams: counts[0],
    areas: counts[1], iterations: counts[2], remoteWrites: 0 }));
});
