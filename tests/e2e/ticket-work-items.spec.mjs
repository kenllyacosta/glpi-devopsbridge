// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';
import { fillNativeText } from '../helpers/work-item-editor.mjs';

const route = '/plugins/devopsbridge/front/ticket.php';
const headers = { Origin: 'http://192.168.160.143:8088', 'Sec-Fetch-Site': 'same-origin' };
async function login(page, user, password) {
  if (!user || !password) throw new Error('Environment-supplied QA credentials are required');
  await page.goto('/');
  await page.locator('#login_name').fill(user);
  await page.locator('#login_password').fill(password);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await expect(page.locator('#login_name')).toHaveCount(0);
}
const admin = page => login(page, process.env.GLPI_QA_ADMIN_USER, process.env.GLPI_QA_ADMIN_PASSWORD);

test('anonymous and unauthorized roles cannot access or mutate ticket integration', async ({ page, request }) => {
  expect([302, 401, 403]).toContain((await request.get(route + '?tickets_id=2', { maxRedirects: 0 })).status());
  for (const kind of ['DENIED', 'SCOPED']) {
    const context = await page.context().browser().newContext({ baseURL: 'http://192.168.160.143:8088' });
    const restricted = await context.newPage();
    await login(restricted, process.env[`GLPI_QA_${kind}_USER`], process.env[`GLPI_QA_${kind}_PASSWORD`]);
    expect((await restricted.request.get(route + '?tickets_id=2')).status()).toBe(403);
    expect((await restricted.request.post(route, { headers, form: { tickets_id: '2', connections_id: '8',
      action: 'advance', operations_id: '1' } })).status()).toBe(403);
    await context.close();
  }
});

test('ticket tab shows verified hierarchy without allowing a duplicate parent', async ({ page }) => {
  await admin(page);
  await page.goto('/front/ticket.form.php?id=2&forcetab=' + encodeURIComponent('GlpiPlugin\\Devopsbridge\\TicketTab$1'));
  await expect(page.locator('[data-devopsbridge-ticket]')).toBeVisible();
  await expect(page.locator('[data-devopsbridge-operation="1"]')).toContainText('2329');
  await expect(page.locator('[data-devopsbridge-operation="1"]')).toContainText('2330');
  const workLink = page.locator('[data-devopsbridge-operation="1"] tbody tr').first().getByRole('link');
  await expect(workLink).toHaveAttribute('href', /^https:\/\/dev\.azure\.com\/kacosta\/[0-9a-f-]{36}\/_workitems\/edit\/2329$/);
  await expect(workLink).toHaveAttribute('rel', 'noopener noreferrer');
  await page.goto(route + '?tickets_id=2&connections_id=8');
  await expect(page.getByRole('button', { name: 'Preview', exact: true })).toHaveCount(0);
  await expect(page.getByRole('button', { name: 'Process next item', exact: true })).toHaveCount(0);
  const forged = await page.request.post(route, { headers: { Origin: 'https://attacker.invalid', 'Sec-Fetch-Site': 'cross-site' },
    form: { tickets_id: '2', connections_id: '8', action: 'advance', operations_id: '1' } });
  expect(forged.status()).toBe(403);
  expect((await page.request.get(route + '?tickets_id=2147483647')).status()).toBe(403);
  await page.screenshot({ path: 'test-results/ticket-existing-hierarchy.png', fullPage: true });
});

test('editable preview, explicit approval and real parent/child creation from native forms', async ({ page }) => {
  test.setTimeout(180000);
  test.skip(process.env.DEVOPSBRIDGE_LIVE_WRITES !== 'YES', 'Explicit sandbox write qualification only');
  const ticket = process.env.DEVOPSBRIDGE_UI_TICKET_ID;
  if (!ticket || !/^\d+$/.test(ticket) || ticket === '2') throw new Error('A fresh synthetic UI ticket is required');
  await admin(page);
  async function connection() {
    await page.goto('/plugins/devopsbridge/front/connections.php?id=8');
    if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
      await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
      await page.getByRole('button', { name: 'Verify', exact: true }).click();
    }
  }
  await connection();
  const original = await page.locator('select[name="allow_ticket_transfer"]').inputValue();
  try {
    await page.locator('select[name="allow_ticket_transfer"]').selectOption('1');
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await page.getByRole('button', { name: 'Import from Azure DevOps', exact: true }).click();
    await expect(page.getByText('Project metadata imported.', { exact: true })).toBeVisible();
    await page.goto(route + `?tickets_id=${ticket}&connections_id=8`);
    const parent = page.locator('[name="draft[0][System.Title]"]');
    await expect(parent).toHaveValue('');
    await parent.fill(`[GLPI QA #${ticket}] UI hierarchy qualification`);
    await page.getByRole('button', { name: 'Add task', exact: true }).click();
    await page.locator('[name="draft[1][System.Title]"]').fill('[QA] Editable task');
    await page.getByRole('button', { name: 'Add task', exact: true }).click();
    await page.locator('[name="draft[2][System.Title]"]').fill('[QA] Removed before transfer');
    await page.getByRole('button', { name: 'Remove task', exact: true }).last().click();
    await expect(page.locator('[name="draft[2][System.Title]"]')).toHaveCount(0);
    await page.locator('[name="draft[1][System.Title]"]').fill('[QA] Edited and approved child');
    for (const description of await page.locator('[name$="[System.Description]"]').all()) {
      await fillNativeText(description, 'Synthetic QA: verify the approved Work Item operation and its parent-child relationship.');
    }
    await page.getByRole('button', { name: 'Preview', exact: true }).click();
    const preview = page.locator('[data-devopsbridge-preview]');
    await expect(preview).toContainText('[QA] Edited and approved child');
    await expect(preview).not.toContainText('Removed before transfer');
    await expect(preview).toContainText('System.LinkTypes.Hierarchy-Reverse');
    await expect(preview).toContainText('DBRIDGE-');
    await page.screenshot({ path: 'test-results/ticket-preview-desktop.png', fullPage: true });
    const geometry = await parent.boundingBox();
    expect(geometry.width).toBeGreaterThan(250);
    await page.setViewportSize({ width: 390, height: 844 });
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    const label = page.locator('[data-devopsbridge-ticket] > form').first().getByText('Connection', { exact: true });
    await expect(label).toBeVisible({ timeout: 5000 });
    const connectionLabel = await label.evaluate(element => {
      const style = getComputedStyle(element);
      return { width: element.getBoundingClientRect().width, lineHeight: parseFloat(style.lineHeight),
        textHeight: element.getBoundingClientRect().height - parseFloat(style.paddingTop) - parseFloat(style.paddingBottom)
          - parseFloat(style.borderTopWidth) - parseFloat(style.borderBottomWidth) };
    });
    expect(connectionLabel.width).toBeGreaterThan(200);
    expect(connectionLabel.textHeight).toBeLessThanOrEqual(connectionLabel.lineHeight + 1);
    await page.screenshot({ path: 'test-results/ticket-preview-mobile.png', fullPage: true });
    await page.setViewportSize({ width: 1440, height: 1000 });
    const invalid = await page.request.post(route, { headers, form: { tickets_id: ticket, connections_id: '8', action: 'confirm',
      approval: '00000000000000000000000000000000', approved_transfer: '1' } });
    expect(invalid.status()).toBe(400);
    await preview.locator('[name="approved_transfer"]').check();
    await preview.getByRole('button', { name: 'Save approved operation', exact: true }).click();
    await expect(page.locator('[data-devopsbridge-operation]')).toHaveCount(1);
    for (let i = 0; i < 2; ++i) {
      await page.getByRole('button', { name: 'Process next item', exact: true }).click();
      await expect(page.getByText('Operation result: Completed', { exact: true })).toBeVisible();
    }
    await expect(page.locator('[data-devopsbridge-operation] tbody tr')).toHaveCount(2);
    await expect(page.locator('[data-devopsbridge-operation] tbody tr').filter({ hasText: 'Completed' })).toHaveCount(2);
    await expect(page.getByRole('button', { name: 'Process next item', exact: true })).toHaveCount(0);
    await expect(page.getByRole('button', { name: 'Preview', exact: true })).toHaveCount(0);
    await page.screenshot({ path: 'test-results/ticket-ui-completed.png', fullPage: true });
  } finally {
    await connection();
    await page.locator('select[name="allow_ticket_transfer"]').selectOption(original);
    await page.getByRole('button', { name: 'Save', exact: true }).click();
  }
});
