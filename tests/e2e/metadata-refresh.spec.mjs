// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

test('fresh metadata keeps explicit transfer consent separate and explains the actual block', async ({ page }) => {
  test.skip(!process.env.GLPI_QA_ADMIN_PASSWORD, 'Authorized lab administrator required');
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await page.waitForURL('**/front/central.php');
  await page.goto('/plugins/devopsbridge/front/connections.php?id=15');
  if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
    await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
    await page.getByRole('button', { name: 'Verify', exact: true }).click();
  }
  await expect(page.locator('select[name="allow_ticket_transfer"]')).toHaveValue('0');
  await expect(page.locator('body')).toContainText('RefreshMetadata');
  await page.goto('/plugins/devopsbridge/front/ticket.php?tickets_id=2&connections_id=15');
  const panel = page.locator('[data-devopsbridge-ticket]');
  await expect(panel).toBeVisible();
  await expect(panel.locator('[role="status"]')).toContainText(
    /Ticket transfer is not authorized|La transferencia de tickets no está autorizada|Le transfert des tickets est désactivé/
  );
  await expect(panel.locator('[role="status"]')).not.toContainText(/metadata has expired|metadatos.*caducado/);
  await expect(panel.locator('[name="draft[0][System.Title]"]')).toHaveCount(0);
});
