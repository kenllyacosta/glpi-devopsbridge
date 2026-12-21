// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';
import { fillNativeText } from '../helpers/work-item-editor.mjs';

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

test('authorized technician creates without configuration rights and revocation blocks a pending child', async ({ page, browser }) => {
  test.setTimeout(120000);
  test.skip(process.env.DEVOPSBRIDGE_LIVE_WRITES !== 'YES' || !process.env.GLPI_QA_CREATOR_PASSWORD,
    'Explicit sandbox credentials and write qualification required');
  const ticket = process.env.DEVOPSBRIDGE_CREATOR_TICKET_ID;
  const profile = process.env.DEVOPSBRIDGE_CREATOR_PROFILE_ID;
  if (ticket !== '5' || profile !== '9') throw new Error('Unexpected disposable minimum-privilege fixtures');
  await login(page, process.env.GLPI_QA_ADMIN_USER, process.env.GLPI_QA_ADMIN_PASSWORD);
  async function connection() {
    await page.goto('/plugins/devopsbridge/front/connections.php?id=8');
    if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
      await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
      await page.getByRole('button', { name: 'Verify', exact: true }).click();
    }
  }
  async function creationRight(enabled) {
    await page.goto(`/front/profile.form.php?id=${profile}&forcetab=` + encodeURIComponent('GlpiPlugin\\Devopsbridge\\ProfileTab$1'));
    if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
      await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
      await page.getByRole('button', { name: 'Verify', exact: true }).click();
    }
    const row = page.getByRole('row').filter({ has: page.getByText('Create work items', { exact: true }) });
    await expect(row).toHaveCount(1);
    await row.locator('input[type="checkbox"]').first().setChecked(enabled);
    await page.getByRole('button', { name: 'Save', exact: true }).click();
  }
  await connection();
  const original = await page.locator('select[name="allow_ticket_transfer"]').inputValue();
  let context;
  try {
    await page.locator('select[name="allow_ticket_transfer"]').selectOption('1');
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await page.getByRole('button', { name: 'Import from Azure DevOps', exact: true }).click();
    await expect(page.getByText('Project metadata imported.', { exact: true })).toBeVisible();
    context = await browser.newContext({ baseURL });
    let technician = await context.newPage();
    await login(technician, process.env.GLPI_QA_CREATOR_USER, process.env.GLPI_QA_CREATOR_PASSWORD);
    expect((await technician.request.get('/plugins/devopsbridge/front/connections.php?id=8')).status()).toBe(403);
    await technician.goto(route + `?tickets_id=${ticket}&connections_id=8`);
    await technician.locator('[name="draft[0][System.Title]"]').fill('[GLPI QA #5] Minimum privilege parent');
    await technician.getByRole('button', { name: 'Add task', exact: true }).click();
    await technician.locator('[name="draft[1][System.Title]"]').fill('[QA] Child after explicit permission restoration');
    for (const description of await technician.locator('[name$="[System.Description]"]').all()) {
      await fillNativeText(description, 'Synthetic QA: verify the approved Work Item operation and its parent-child relationship.');
    }
    await technician.getByRole('button', { name: 'Preview', exact: true }).click();
    await technician.locator('[name="approved_transfer"]').check();
    await technician.getByRole('button', { name: 'Save approved operation', exact: true }).click();
    const operation = await technician.locator('[data-devopsbridge-operation]').getAttribute('data-devopsbridge-operation');
    await technician.getByRole('button', { name: 'Process next item', exact: true }).click();
    await expect(technician.getByText('Operation result: Completed', { exact: true })).toBeVisible();
    const parent = await technician.locator('[data-devopsbridge-operation] tbody tr').first().getByRole('link').textContent();
    await creationRight(false);
    const rejected = await technician.request.post(route, { maxRedirects: 0, headers: { Origin: baseURL, 'Sec-Fetch-Site': 'same-origin' },
      form: { tickets_id: ticket, connections_id: '8', action: 'advance', operations_id: operation } });
    expect([400, 403, 302]).toContain(rejected.status());
    await creationRight(true);
    await context.close();
    context = await browser.newContext({ baseURL });
    technician = await context.newPage();
    await login(technician, process.env.GLPI_QA_CREATOR_USER, process.env.GLPI_QA_CREATOR_PASSWORD);
    await technician.goto(route + `?tickets_id=${ticket}&connections_id=8`);
    const rows = technician.locator('[data-devopsbridge-operation] tbody tr');
    await expect(rows.first().getByRole('link')).toHaveText(parent);
    await expect(rows.nth(1)).toContainText('Ready');
    await technician.getByRole('button', { name: 'Process next item', exact: true }).click();
    await expect(rows.filter({ hasText: 'Completed' })).toHaveCount(2);
    await expect(rows.first().getByRole('link')).toHaveText(parent);
    expect((await technician.request.get('/plugins/devopsbridge/front/connections.php?id=8')).status()).toBe(403);
    await technician.screenshot({ path: 'test-results/technician-created-hierarchy.png', fullPage: true });
  } finally {
    if (context) await context.close();
    await creationRight(true);
    await connection();
    await page.locator('select[name="allow_ticket_transfer"]').selectOption(original);
    await page.getByRole('button', { name: 'Save', exact: true }).click();
  }
});
