// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

test('Entra approved native preview rejects duplicate confirmation and creates one real hierarchy', async ({ page }) => {
  test.setTimeout(180000);
  test.skip(process.env.DEVOPSBRIDGE_ENTRA_WRITE_QA !== 'YES', 'Explicit sandbox write approval required');
  const connection = process.env.DEVOPSBRIDGE_ENTRA_QA_CONNECTION;
  const ticket = process.env.DEVOPSBRIDGE_ENTRA_QA_UI_TICKET;
  const run = process.env.DEVOPSBRIDGE_ENTRA_QA_RUN;
  if (!/^[1-9][0-9]{0,6}$/.test(connection ?? '') || !/^[1-9][0-9]{0,6}$/.test(ticket ?? '')
      || !/^qa-[0-9]{8}-[a-z0-9]{1,16}$/.test(run ?? '')) throw new Error('Bound synthetic fixtures required');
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
  await expect(page.locator('input[name="name"]')).toHaveValue('QA Entra writes ' + run);
  await expect(page.locator('select[name="auth_type"]')).toHaveValue('entra');
  await expect(page.locator('input[name="organization"]')).toHaveValue('kacosta');
  await expect(page.locator('input[name="project"]')).toHaveValue('Aslan-Backlog-Central');
  await expect(page.locator('select[name="is_active"]')).toHaveValue('1');
  await expect(page.locator('select[name="allow_ticket_transfer"]')).toHaveValue('1');
  await expect(page.locator('input[name="credential"]')).toHaveValue('');
  const route = '/plugins/devopsbridge/front/ticket.php';
  const url = route + '?tickets_id=' + ticket + '&connections_id=' + connection;
  await page.goto('/front/ticket.form.php?id=' + ticket);
  await expect(page.locator('input[name="name"]')).toHaveValue('[DevOps Bridge QA] Entra UI ' + run);
  await page.goto(url);
  const parent = page.locator('[name="draft[0][System.Title]"]');
  await expect(parent).toHaveValue('');
  await parent.fill('[QA Entra UI] Parent ' + run);
  await page.getByRole('button', { name: 'Add task', exact: true }).click();
  await page.locator('[name="draft[1][System.Title]"]').fill('[QA Entra UI] Initial Task ' + run);
  await page.getByRole('button', { name: 'Add task', exact: true }).click();
  await page.locator('[name="draft[2][System.Title]"]').fill('[QA Entra UI] Removed before approval');
  await page.getByRole('button', { name: 'Remove task', exact: true }).last().click();
  await expect(page.locator('[name="draft[2][System.Title]"]')).toHaveCount(0);
  await page.locator('[name="draft[1][System.Title]"]').fill('[QA Entra UI] Edited Task ' + run);
  await page.getByRole('button', { name: 'Preview', exact: true }).click();
  const preview = page.locator('[data-devopsbridge-preview]');
  await expect(preview).toContainText('System.LinkTypes.Hierarchy-Reverse');
  await expect(preview).toContainText('[QA Entra UI] Edited Task ' + run);
  await expect(preview).not.toContainText('Removed before approval');
  const approval = await preview.locator('[name="approval"]').inputValue();
  const headers = { Origin: 'http://192.168.160.143:8088', 'Sec-Fetch-Site': 'same-origin' };
  const form = { tickets_id: ticket, connections_id: connection, action: 'confirm', approval, approved_transfer: '1' };
  const confirmations = await Promise.all([
    page.request.post(route, { headers, form, maxRedirects: 0 }),
    page.request.post(route, { headers, form, maxRedirects: 0 }),
  ]);
  expect(confirmations.map(response => response.status()).sort()).toEqual([302, 400]);
  await page.goto(url);
  await expect(page.locator('[data-devopsbridge-operation]')).toHaveCount(1);
  await expect(page.locator('[data-devopsbridge-operation] tbody tr')).toHaveCount(2);
  const operation = await page.locator('[data-devopsbridge-operation]').getAttribute('data-devopsbridge-operation');
  if (!/^[1-9][0-9]*$/.test(operation)) throw new Error('Persisted approved operation required');
  const advance = { tickets_id: ticket, connections_id: connection, action: 'advance', operations_id: operation };
  const advances = await Promise.all([
    page.request.post(route, { headers, form: advance, maxRedirects: 0 }),
    page.request.post(route, { headers, form: advance, maxRedirects: 0 }),
  ]);
  expect(advances.every(response => response.status() === 302)).toBe(true);
  await page.goto(url);
  for (let step = 0; step < 2; step++) {
    const button = page.getByRole('button', { name: 'Process next item', exact: true });
    if (await button.count() === 0) break;
    await button.click();
    await expect(page.getByText('Operation result: Completed', { exact: true })).toBeVisible();
  }
  await expect(page.locator('[data-devopsbridge-operation] tbody tr').filter({ hasText: 'Completed' })).toHaveCount(2);
  await expect(page.getByRole('button', { name: 'Preview', exact: true })).toHaveCount(0);
  await expect(page.getByRole('button', { name: 'Process next item', exact: true })).toHaveCount(0);
  console.info(JSON.stringify({ result: 'PASS', ticket: Number(ticket), connection: Number(connection),
    operation: Number(operation), duplicateConfirmations: confirmations.map(response => response.status()),
    concurrentAdvanceRequests: advances.length }));
});

