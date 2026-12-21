// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

test('container native configuration, plugin assets and PAT controls work in the selected layout', async ({ page, request }) => {
  expect([302, 401, 403]).toContain((await request.get('/plugins/devopsbridge/front/config.php', { maxRedirects: 0 })).status());
  expect([302, 401, 403]).toContain((await request.get('/plugins/devopsbridge/front/delivery.php?tickets_id=900099', { maxRedirects: 0 })).status());
  await page.goto('/');
  await page.locator('#login_name').fill('glpi');
  await page.locator('#login_password').fill('glpi');
  await page.locator('#login_remember').uncheck();
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await expect(page.locator('#login_name')).toHaveCount(0);
  await page.goto('/plugins/devopsbridge/front/config.php');
  if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
    await page.locator('input[type="password"]').fill('glpi');
    await page.getByRole('button', { name: 'Verify', exact: true }).click();
  }
  await expect(page.getByRole('heading', { name: 'DevOps Bridge', exact: true })).toBeVisible();
  const boxes = await Promise.all(['connect_timeout', 'request_timeout', 'response_limit_kib']
    .map(name => page.locator(`[name="${name}"]`).boundingBox()));
  for (const box of boxes) expect(box).not.toBeNull();
  expect(Math.max(...boxes.map(b => b.x)) - Math.min(...boxes.map(b => b.x))).toBeLessThanOrEqual(1);
  expect((await page.request.get('/plugins/devopsbridge/pics/devopsbridge.svg')).status()).toBe(200);
  const logo = await page.request.get('/Plugin/devopsbridge/Logo');
  expect(logo.status()).toBe(200);
  expect(logo.headers()['content-type']).toContain('image/png');
  const image = await logo.body();
  expect(image.subarray(0, 8).toString('hex')).toBe('89504e470d0a1a0a');
  expect(image.readUInt32BE(16)).toBe(512);
  expect(image.readUInt32BE(20)).toBe(512);
  const forged = await page.request.post('/front/config.form.php', { maxRedirects: 0,
    headers: { Origin: 'https://attacker.invalid', 'Sec-Fetch-Site': 'cross-site' },
    form: { update: '1', config_context: 'plugin:devopsbridge', config_class: 'GlpiPlugin\\Devopsbridge\\ConfigTab', connect_timeout: '1' } });
  expect(forged.status()).toBe(403);
  await page.goto('/plugins/devopsbridge/front/connections.php');
  const auth = page.locator('[name="auth_type"]');
  await auth.selectOption('pat', { force: true });
  await expect(page.getByLabel('Personal access token (PAT)', { exact: true })).toBeEditable();
  await expect(page.locator('[name="tenant_id"]')).toBeDisabled();
  await page.goto('/plugins/devopsbridge/front/templates.php');
  await expect(page.getByRole('heading', { name: 'Task templates', exact: true })).toBeVisible();
  await page.screenshot({ path: 'test-results/container-native-catalog.png', fullPage: true });
  await page.goto('/plugins/devopsbridge/front/delivery.php?tickets_id=900099');
  const delivery = page.locator('[data-devopsbridge-delivery]');
  await expect(delivery.getByRole('heading', { name: 'Linked Pull Requests', exact: true })).toBeVisible();
  await expect(delivery.locator('button[name="action"][value="refresh"]')).toHaveCount(0);
  await page.setViewportSize({ width: 390, height: 844 });
  await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1);
  await page.setViewportSize({ width: 1440, height: 1000 });
  await page.goto('/front/plugin.php');
  const repository = 'https://github.com/kenllyacosta/glpi-devopsbridge';
  const cell = page.locator(`td a[href="${repository}"]`).first().locator('xpath=ancestor::td[1]');
  for (const url of [repository, repository + '/issues', repository + '/blob/main/README.md', repository + '/blob/main/CHANGELOG.md']) {
    await expect(cell.locator(`a[href="${url}"]`)).toHaveCount(1);
  }
});
