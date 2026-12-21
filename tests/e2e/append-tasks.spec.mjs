// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';
import { fillNativeText } from '../helpers/work-item-editor.mjs';
import fs from 'node:fs';

const origin = 'http://192.168.160.143:8088';
const catalog = '/plugins/devopsbridge/front/templates.php';
const target = '/plugins/devopsbridge/front/ticket.php';
const headers = { Origin: origin, 'Sec-Fetch-Site': 'same-origin' };
async function login(page, user, password) {
  if (!user || !password) throw new Error('Dedicated QA credentials required');
  await page.goto('/');
  await page.locator('#login_name').fill(user);
  await page.locator('#login_password').fill(password);
  await page.locator('#login_remember').uncheck();
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await expect(page.locator('#login_name')).toHaveCount(0);
}

test('authorized creator appends reviewed template Tasks without recreating the linked story', async ({ page, browser }) => {
  test.setTimeout(180000);
  test.skip(process.env.DEVOPSBRIDGE_APPEND_LIVE_WRITES !== 'YES' || !process.env.GLPI_QA_CREATOR_PASSWORD,
    'Explicitly authorized disposable Azure child creation is required');
  if (process.env.DEVOPSBRIDGE_APPEND_TICKET_ID !== '6' || process.env.DEVOPSBRIDGE_APPEND_PARENT_ID !== '2338') {
    throw new Error('Unexpected sandbox parent fixture');
  }
  if (fs.existsSync('../qa-append-approved.json') || fs.existsSync('../qa-append-results.json')) {
    throw new Error('A prior approved append requires review; do not rerun a stateful live creation');
  }
  await login(page, process.env.GLPI_QA_ADMIN_USER, process.env.GLPI_QA_ADMIN_PASSWORD);
  async function connection() {
    await page.goto('/plugins/devopsbridge/front/connections.php?id=8');
    if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
      await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
      await page.getByRole('button', { name: 'Verify', exact: true }).click();
    }
  }
  await connection();
  const originalTransfer = await page.locator('[name="allow_ticket_transfer"]').inputValue();
  let templateId;
  let creatorContext;
  try {
    await page.locator('[name="allow_ticket_transfer"]').selectOption('1');
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await page.getByRole('button', { name: 'Import from Azure DevOps', exact: true }).click();
    await expect(page.getByText('Project metadata imported.', { exact: true })).toBeVisible();
    await page.goto(catalog + '?connections_id=8');
    await page.locator('[name="name"]').fill('QA append reviewed template 20261220');
    await page.locator('[name="request_type"]').selectOption('2');
    await page.locator('[name="is_active"]').selectOption('1');
    await page.locator('[name="draft[0][System.Title]"]').fill('[QA] Existing-parent template Task');
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await expect(page.getByText('Task template saved.', { exact: true })).toBeVisible();
    templateId = await page.locator('form').filter({ has: page.locator('[name="name"]') }).locator('[name="id"]').inputValue();
    expect(Number(templateId)).toBeGreaterThan(0);
    creatorContext = await browser.newContext({ baseURL: origin });
    const creator = await creatorContext.newPage();
    await login(creator, process.env.GLPI_QA_CREATOR_USER, process.env.GLPI_QA_CREATOR_PASSWORD);
    expect((await creator.request.get(catalog + '?id=' + templateId)).status()).toBe(403);
    await creator.goto(target + '?tickets_id=6&connections_id=8');
    await creator.getByRole('link', { name: 'Add Tasks to linked Work Item', exact: true }).click();
    await expect(creator.locator('[data-devopsbridge-ticket]')).toContainText('Existing parent: User Story #2338');
    await creator.locator('[name="draft[0][System.Title]"]').fill('[QA] Manually reviewed appended Task');
    await creator.locator('[name="template_id"]').selectOption(templateId);
    await creator.getByRole('button', { name: 'Append template Tasks', exact: true }).click();
    await expect(creator.locator('[name="draft[0][System.Title]"]')).toHaveValue('[QA] Manually reviewed appended Task');
    await creator.locator('[name="draft[1][System.Title]"]').fill('[QA] Edited appended template Task');
    await creator.getByRole('button', { name: 'Add task', exact: true }).click();
    await creator.locator('[name="draft[2][System.Title]"]').fill('[QA] Removed before approval');
    await creator.locator('button[name="remove_task"][value="2"]').click();
    await expect(creator.locator('[name="draft[2][System.Title]"]')).toHaveCount(0);
    const boxes = await Promise.all([0, 1].map(index => creator.locator(`[name="draft[${index}][System.Title]"]`).boundingBox()));
    expect(Math.abs(boxes[0].x - boxes[1].x)).toBeLessThanOrEqual(1);
    expect(Math.abs(boxes[0].width - boxes[1].width)).toBeLessThanOrEqual(1);
    for (const description of await creator.locator('[name$="[System.Description]"]').all()) {
      await fillNativeText(description, 'Synthetic QA: verify the approved Work Item operation and its parent-child relationship.');
    }
    await creator.getByRole('button', { name: 'Preview', exact: true }).click();
    const preview = creator.locator('[data-devopsbridge-preview]');
    await expect(preview).toContainText('Existing parent: User Story #2338');
    await expect(preview.locator('h4')).toHaveText(['Task', 'Task']);
    await expect(preview).not.toContainText('SYNTHETIC TICKET BODY MUST NOT BE COPIED');
    const confirmation = await preview.locator('form').evaluate(form => Object.fromEntries(new FormData(form)));
    const crossedMode = await creator.request.post(target, { headers,
      form: { ...confirmation, action: 'confirm', batch_mode: 'create', approved_transfer: '1' }, maxRedirects: 0 });
    expect(crossedMode.status()).toBe(400);
    const forged = await creator.request.post(target, { headers: { Origin: 'https://attacker.invalid', 'Sec-Fetch-Site': 'cross-site' },
      form: { ...confirmation, action: 'confirm', approved_transfer: '1' }, maxRedirects: 0 });
    expect(forged.status()).toBe(403);
    await preview.locator('[name="approved_transfer"]').check();
    await preview.getByRole('button', { name: 'Save approved operation', exact: true }).click();
    expect(new URL(creator.url()).searchParams.get('batch_mode')).toBe('append');
    const batch = creator.locator('[data-devopsbridge-operation]').first();
    await expect(batch.locator('tbody tr')).toHaveCount(3);
    await expect(batch.locator('tbody tr').first()).toContainText('Existing parent');
    const operation = Number(await batch.getAttribute('data-devopsbridge-operation'));
    fs.writeFileSync('../qa-append-approved.json', JSON.stringify({ operation, ticket: 6, parent: 2338 }) + '\n', { flag: 'wx', mode: 0o600 });
    const repeated = await creator.request.post(target, { headers,
      form: { ...confirmation, action: 'confirm', approved_transfer: '1' }, maxRedirects: 0 });
    expect(repeated.status()).toBe(400);
    await creator.reload();
    await expect(creator.locator('[name="draft[0][System.Title]"]')).toHaveCount(0);
    for (let index = 0; index < 2; ++index) {
      await batch.getByRole('button', { name: 'Process next item', exact: true }).click();
      await expect(batch.locator('tbody tr').filter({ hasText: 'Completed' })).toHaveCount(index + 2);
      await creator.reload();
      await expect(batch.locator('tbody tr').filter({ hasText: 'Completed' })).toHaveCount(index + 2);
    }
    await expect(batch.getByRole('button', { name: 'Process next item', exact: true })).toHaveCount(0);
    const ids = await batch.locator('tbody tr a').allTextContents();
    expect(ids).toHaveLength(3);
    expect(ids[0]).toBe('2338');
    expect(new Set(ids).size).toBe(3);
    fs.writeFileSync('../qa-append-results.json', JSON.stringify({ operation, ticket: 6, parent: 2338, children: ids.slice(1).map(Number) }) + '\n',
      { flag: 'wx', mode: 0o600 });
    await creator.screenshot({ path: 'test-results/appended-real-child-hierarchy.png', fullPage: true });
    await creator.setViewportSize({ width: 390, height: 844 });
    await expect.poll(() => creator.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)).toBeLessThanOrEqual(1);
    await creator.screenshot({ path: 'test-results/appended-real-child-mobile.png', fullPage: true });
  } finally {
    try {
      if (creatorContext) await creatorContext.close();
      if (templateId) {
        await page.goto(catalog + '?id=' + templateId);
        const deactivate = page.getByRole('button', { name: 'Deactivate', exact: true });
        if (await deactivate.isVisible()) await deactivate.click();
      }
    } finally {
      await connection();
      await page.locator('[name="allow_ticket_transfer"]').selectOption(originalTransfer);
      await page.getByRole('button', { name: 'Save', exact: true }).click();
      await expect(page.locator('[name="allow_ticket_transfer"]')).toHaveValue(originalTransfer);
    }
  }
});
