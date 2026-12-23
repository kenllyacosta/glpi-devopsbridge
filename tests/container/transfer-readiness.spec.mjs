// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

test('ticket connection guidance preserves entity isolation and reports transfer prerequisites', async ({ page }) => {
  await page.goto('/');
  await page.locator('#login_name').fill('glpi');
  await page.locator('#login_password').fill('glpi');
  await page.locator('#login_remember').uncheck();
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await expect(page.locator('#login_name')).toHaveCount(0);
  await page.goto('/front/central.php?active_entity=all');
  await page.goto('/plugins/devopsbridge/front/ticket.php?tickets_id=900302');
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
  await expect(page.getByText('Development version. Use only authorized test environments until stable qualification is complete.')).toHaveCount(0);
});
