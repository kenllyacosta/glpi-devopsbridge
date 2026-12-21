// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

test('authorized sandbox process discovery imports actual User Story and Task metadata', async ({ page }) => {
  test.skip(process.env.DEVOPSBRIDGE_LIVE_METADATA !== 'YES', 'Explicit live metadata opt-in is required');
  const connection = process.env.DEVOPSBRIDGE_LIVE_CONNECTION_ID;
  if (!['8', '15'].includes(connection)) throw new Error('Unexpected sandbox connection');
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await page.goto('/plugins/devopsbridge/front/connections.php?id=' + connection);
  if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
    await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
    await page.getByRole('button', { name: 'Verify', exact: true }).click();
  }
  await expect(page.locator('input[name="organization"]')).toHaveValue('kacosta');
  await expect(page.locator('input[name="project"]')).toHaveValue('Aslan-Backlog-Central');
  await expect(page.locator('select[name="is_active"]')).toHaveValue('1');
  await expect(page.locator('select[name="auth_type"]')).toHaveValue(connection === '15' ? 'entra' : 'pat');
  await page.getByRole('button', { name: 'Import from Azure DevOps', exact: true }).click();
  await expect(page.getByText('Project metadata imported.', { exact: true })).toBeVisible();
  const catalog = page.locator('section[aria-labelledby="devopsbridge-catalog-title"]');
  await expect(catalog.getByRole('heading', { name: 'User Story', exact: true })).toBeVisible();
  await expect(catalog.getByRole('heading', { name: 'Task', exact: true })).toBeVisible();
  await expect(catalog.getByText('System.Title', { exact: true })).toHaveCount(2);
  await expect(page.locator('input[name="credential"]')).toHaveValue('');
  await expect(page.locator('select[name="allow_ticket_transfer"]')).toHaveValue('0');
});
