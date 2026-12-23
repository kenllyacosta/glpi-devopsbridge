// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

test('ticket connection guidance preserves entity isolation and reports transfer prerequisites', async ({ page }) => {
  test.setTimeout(90000);
  await page.goto('/');
  await page.locator('#login_name').fill('glpi');
  await page.locator('#login_password').fill('glpi');
  await page.locator('#login_remember').uncheck();
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await expect(page.locator('#login_name')).toHaveCount(0);
  const scope = await page.request.post('/Session/ChangeEntity', {
    headers: { Origin: 'http://127.0.0.1:18088', 'Sec-Fetch-Site': 'same-origin', 'X-Requested-With': 'XMLHttpRequest' },
    form: { full_structure: '1', is_recursive: '1' },
  });
  expect(scope.status()).toBe(200);
  const empty = await page.goto('/plugins/devopsbridge/front/ticket.php?tickets_id=900302');
  expect(empty.status()).toBe(200);
  await expect(page.locator('[data-devopsbridge-no-connections]')).toContainText('not inherited');
  await expect(page.locator('[data-devopsbridge-ticket]')).toContainText('Synthetic transfer entity');
  await expect(page.locator('[name="connections_id"] option')).toHaveCount(1);
  await page.goto('/plugins/devopsbridge/front/ticket.php?tickets_id=900302&connections_id=900100');
  await expect(page.locator('[data-devopsbridge-readiness]')).toHaveCount(0);
  await expect(page.locator('[data-flow-draft]')).toHaveCount(0);
  await page.goto('/plugins/devopsbridge/front/ticket.php?tickets_id=900098&connections_id=900100');
  const readiness = page.locator('[data-devopsbridge-readiness]');
  await expect(readiness.locator('[data-readiness-check]')).toHaveCount(5);
  await expect(readiness).toContainText('do not send data');
  await expect(page.locator('[data-devopsbridge-ticket]')).toContainText('Saving a draft does not create Work Items');
  await page.setViewportSize({ width: 390, height: 844 });
  await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1);
  await page.goto('/plugins/devopsbridge/front/config.php');
  if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
    await page.locator('input[type="password"]').fill('glpi');
    await page.getByRole('button', { name: 'Verify', exact: true }).click();
  }
  await expect(page.getByRole('heading', { name: 'DevOps Bridge', exact: true })).toBeVisible();
  await expect(page.getByText('Development version. Use only authorized test environments until stable qualification is complete.')).toHaveCount(0);
  const preferences = async (language, palette) => {
    await page.goto('/front/preference.php?forcetab=' + encodeURIComponent('Config$1'));
    const form = page.locator('form').filter({ has: page.locator('select[name="palette"]') });
    await form.locator('select[name="language"]').selectOption(language, { force: true });
    await form.locator('select[name="palette"]').selectOption(palette, { force: true });
    await form.locator('button[name="update"]').click();
  };
  try {
    for (const [language, palette, heading] of [
      ['es_ES', 'auror_dark', 'Preparación del envío'], ['fr_FR', 'auror', 'Préparation du transfert'],
    ]) {
      await preferences(language, palette);
      await page.goto('/plugins/devopsbridge/front/ticket.php?tickets_id=900098&connections_id=900100');
      await expect(page.locator('[data-devopsbridge-readiness]').getByRole('heading', { name: heading })).toBeVisible();
      await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1);
    }
  } finally {
    await preferences('en_GB', 'auror');
  }
});
