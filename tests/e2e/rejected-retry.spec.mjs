// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';
import { fillNativeText } from '../helpers/work-item-editor.mjs';
import fs from 'node:fs';

const baseURL = 'http://192.168.160.143:8088';
const route = '/plugins/devopsbridge/front/ticket.php';
async function login(page, user, password) {
  await page.goto('/');
  await page.locator('#login_name').fill(user);
  await page.locator('#login_password').fill(password);
  await page.locator('#login_remember').uncheck();
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await expect(page.locator('#login_name')).toHaveCount(0);
}

test('rejected child is explicitly retried under the same verified parent', async ({ page, browser }) => {
  test.setTimeout(180000);
  test.skip(process.env.DEVOPSBRIDGE_LIVE_WRITES !== 'YES' || process.env.DEVOPSBRIDGE_RECOVERY_FAULT !== 'YES',
    'Requires the controlled native pre-send fault orchestrator and disposable sandbox');
  if (process.env.DEVOPSBRIDGE_RECOVERY_TICKET_ID !== '8') throw new Error('Unexpected synthetic ticket');
  await login(page, process.env.GLPI_QA_ADMIN_USER, process.env.GLPI_QA_ADMIN_PASSWORD);
  async function connection() {
    await page.goto('/plugins/devopsbridge/front/connections.php?id=8');
    if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
      await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
      await page.getByRole('button', { name: 'Verify', exact: true }).click();
    }
  }
  await connection();
  const original = await page.locator('[name="allow_ticket_transfer"]').inputValue();
  let context;
  try {
    await page.locator('[name="allow_ticket_transfer"]').selectOption('1');
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await page.getByRole('button', { name: 'Import from Azure DevOps', exact: true }).click();
    await expect(page.getByText('Project metadata imported.', { exact: true })).toBeVisible();
    context = await browser.newContext({ baseURL });
    const technician = await context.newPage();
    await login(technician, process.env.GLPI_QA_CREATOR_USER, process.env.GLPI_QA_CREATOR_PASSWORD);
    await technician.goto(route + '?tickets_id=8&connections_id=8');
    await technician.locator('[name="draft[0][System.Title]"]').fill('[GLPI QA #8] Preserve parent during rejected-child retry');
    await technician.getByRole('button', { name: 'Add task', exact: true }).click();
    await technician.locator('[name="draft[1][System.Title]"]').fill('[QA] Retry same approved child');
    for (const description of await technician.locator('[name$="[System.Description]"]').all()) {
      await fillNativeText(description, 'Synthetic QA: verify the approved Work Item operation and its parent-child relationship.');
    }
    await technician.getByRole('button', { name: 'Preview', exact: true }).click();
    await technician.locator('[name="approved_transfer"]').check();
    await technician.getByRole('button', { name: 'Save approved operation', exact: true }).click();
    await technician.getByRole('button', { name: 'Process next item', exact: true }).click();
    const rows = technician.locator('[data-devopsbridge-operation] tbody tr');
    await expect(rows.first()).toContainText('Completed');
    // The successful mutation must finish on GET, so reload cannot send the next child.
    await expect(technician).toHaveURL(/ticket\.php\?tickets_id=8&connections_id=8$/);
    await technician.reload();
    await expect(rows.nth(1)).toContainText('Ready');
    const parent = await rows.first().getByRole('link').textContent();
    const cookies = (await context.cookies()).filter(cookie => cookie.httpOnly && cookie.expires === -1
      && /^glpi_[a-f0-9]{128}$/.test(cookie.name));
    expect(cookies).toHaveLength(1);
    fs.writeFileSync('../recovery-creator-session.json', JSON.stringify({ name: cookies[0].name, value: cookies[0].value }), { mode: 0o600 });
    fs.writeFileSync('../recovery-parent-ready', 'ready', { mode: 0o600 });
    // The lab orchestrator runs native-recovery-fault.php using this actual tracked session.
    await expect.poll(async () => {
      await technician.reload();
      return rows.nth(1).textContent();
    }, { timeout: 60000, intervals: [500, 1000] }).toContain('Blocked');
    const retry = technician.locator('form').filter({ has: technician.locator('button[value="retry_rejected"]') });
    const operation = await retry.locator('[name="operations_id"]').inputValue();
    const node = await retry.locator('[name="nodes_id"]').inputValue();
    const body = { tickets_id: '8', connections_id: '8', operations_id: operation, nodes_id: node, action: 'retry_rejected' };
    expect((await technician.request.post(route, { form: body, headers: { Origin: baseURL, 'Sec-Fetch-Site': 'same-origin' } })).status()).toBe(400);
    expect((await technician.request.post(route, { form: { ...body, confirmed_retry: '1' },
      headers: { Origin: 'https://attacker.invalid', 'Sec-Fetch-Site': 'cross-site' }, maxRedirects: 0 })).status()).toBe(403);
    await retry.locator('[name="confirmed_retry"]').check();
    await retry.getByRole('button', { name: 'Retry rejected item', exact: true }).click();
    await expect(rows.nth(1)).toContainText('Ready');
    await expect(rows.first().getByRole('link')).toHaveText(parent);
    expect((await technician.request.post(route, { form: { ...body, confirmed_retry: '1' },
      headers: { Origin: baseURL, 'Sec-Fetch-Site': 'same-origin' } })).status()).toBe(400);
    await technician.getByRole('button', { name: 'Process next item', exact: true }).click();
    await expect(rows.filter({ hasText: 'Completed' })).toHaveCount(2);
    await expect(rows.first().getByRole('link')).toHaveText(parent);
    await expect(rows.getByRole('link')).toHaveCount(2);
    await technician.screenshot({ path: 'test-results/rejected-child-recovered.png', fullPage: true });
  } finally {
    if (context) await context.close();
    await connection();
    await page.locator('[name="allow_ticket_transfer"]').selectOption(original);
    await page.getByRole('button', { name: 'Save', exact: true }).click();
  }
});
