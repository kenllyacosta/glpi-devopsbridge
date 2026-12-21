// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';
import { fillNativeText } from '../helpers/work-item-editor.mjs';
import fs from 'node:fs';

const origin = 'http://192.168.160.143:8088';
const ticket = '/plugins/devopsbridge/front/ticket.php';
const authorization = '/plugins/devopsbridge/front/authorization.php';
const headers = { Origin: origin, 'Sec-Fetch-Site': 'same-origin' };
const marker = '../qa-renewal-approved.json';
const result = '../qa-renewal-results.json';
async function login(page, user, password) {
  if (!user || !password) throw new Error('Dedicated QA credentials required');
  await page.goto('/');
  await page.locator('#login_name').fill(user);
  await page.locator('#login_password').fill(password);
  await page.locator('#login_remember').uncheck();
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await expect(page.locator('#login_name')).toHaveCount(0);
}
async function openConnection(page) {
  await page.goto('/plugins/devopsbridge/front/connections.php?id=8');
  if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
    await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
    await page.getByRole('button', { name: 'Verify', exact: true }).click();
  }
}
async function enabledConnection(page, action) {
  await login(page, process.env.GLPI_QA_ADMIN_USER, process.env.GLPI_QA_ADMIN_PASSWORD);
  await openConnection(page);
  const original = await page.locator('[name="allow_ticket_transfer"]').inputValue();
  try {
    await page.locator('[name="allow_ticket_transfer"]').selectOption('1');
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await page.getByRole('button', { name: 'Import from Azure DevOps', exact: true }).click();
    await expect(page.getByText('Project metadata imported.', { exact: true })).toBeVisible();
    await action();
  } finally {
    await openConnection(page);
    await page.locator('[name="allow_ticket_transfer"]').selectOption(original);
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await expect(page.locator('[name="allow_ticket_transfer"]')).toHaveValue(original);
  }
}

test('stage a child-only approval before credential envelope change', async ({ page, browser }) => {
  test.skip(process.env.DEVOPSBRIDGE_RENEWAL_LIVE_WRITES !== 'YES', 'Explicit disposable live renewal authorization required');
  if (fs.existsSync(marker) || fs.existsSync(result)) throw new Error('Prior renewal work requires review; do not repeat approval');
  await enabledConnection(page, async () => {
    const context = await browser.newContext({ baseURL: origin });
    try {
      const creator = await context.newPage();
      await login(creator, process.env.GLPI_QA_CREATOR_USER, process.env.GLPI_QA_CREATOR_PASSWORD);
      await creator.goto(ticket + '?tickets_id=6&connections_id=8&batch_mode=append');
      await creator.locator('[name="draft[0][System.Title]"]').fill('[QA] Explicit authorization renewal child');
      for (const description of await creator.locator('[name$="[System.Description]"]').all()) {
        await fillNativeText(description, 'Synthetic QA: verify the approved Work Item operation and its parent-child relationship.');
      }
      await creator.getByRole('button', { name: 'Preview', exact: true }).click();
      const preview = creator.locator('[data-devopsbridge-preview]');
      await expect(preview).toContainText('Existing parent: User Story #2338');
      await preview.locator('[name="approved_transfer"]').check();
      await preview.getByRole('button', { name: 'Save approved operation', exact: true }).click();
      const batch = creator.locator('[data-devopsbridge-operation]').first();
      await expect(batch.locator('tbody tr')).toHaveCount(2);
      await expect(batch.locator('tbody tr').first()).toContainText('2338');
      await expect(batch.locator('tbody tr').nth(1)).toContainText('Ready');
      const operation = Number(await batch.getAttribute('data-devopsbridge-operation'));
      fs.writeFileSync(marker, JSON.stringify({ operation, ticket: 6, parent: 2338 }) + '\n', { flag: 'wx', mode: 0o600 });
      await creator.reload();
      await expect(batch.locator('tbody tr').nth(1)).toContainText('Ready');
    } finally {
      await context.close();
    }
  });
});

test('renew changed authorization explicitly then process the original child intent', async ({ page, browser }) => {
  test.skip(process.env.DEVOPSBRIDGE_RENEWAL_LIVE_WRITES !== 'YES', 'Explicit disposable live renewal authorization required');
  if (!fs.existsSync(marker) || fs.existsSync(result)) throw new Error('One pending rewrapped approval required; do not repeat creation');
  const saved = JSON.parse(fs.readFileSync(marker, 'utf8'));
  expect(saved.ticket).toBe(6);
  expect(saved.parent).toBe(2338);
  const query = `?tickets_id=6&connections_id=8&operations_id=${saved.operation}`;
  await enabledConnection(page, async () => {
    const context = await browser.newContext({ baseURL: origin });
    const linkerContext = await browser.newContext({ baseURL: origin });
    try {
      const linker = await linkerContext.newPage();
      await login(linker, 'devopsbridge-qa-link-20261220', process.env.GLPI_QA_LINKER_PASSWORD);
      expect((await linker.request.get(authorization + query)).status()).toBe(403);
      const creator = await context.newPage();
      await login(creator, process.env.GLPI_QA_CREATOR_USER, process.env.GLPI_QA_CREATOR_PASSWORD);
      const blocked = await creator.request.post(ticket, { headers, maxRedirects: 0,
        form: { tickets_id: '6', connections_id: '8', operations_id: String(saved.operation), batch_mode: 'append', action: 'advance' } });
      expect(blocked.status()).toBe(400);
      await creator.goto(ticket + '?tickets_id=6&connections_id=8');
      const batch = creator.locator(`[data-devopsbridge-operation="${saved.operation}"]`);
      await expect(batch.locator('tbody tr').nth(1)).toContainText('Ready');
      await batch.getByRole('link', { name: 'Review pending authorization', exact: true }).click();
      await creator.getByRole('button', { name: 'Review pending authorization', exact: true }).click();
      const preview = creator.locator('[data-devopsbridge-authorization-preview]');
      await expect(preview).toContainText('User Story #2338');
      await expect(preview).toContainText('[QA] Explicit authorization renewal child');
      await expect(preview).not.toContainText('SYNTHETIC TICKET BODY MUST NOT BE COPIED');
      const confirmation = await preview.locator('form').evaluate(form => Object.fromEntries(new FormData(form)));
      const unchecked = await creator.request.post(authorization, { headers, maxRedirects: 0,
        form: { ...confirmation, action: 'confirm' } });
      expect(unchecked.status()).toBe(400);
      const crossSite = await creator.request.post(authorization, { maxRedirects: 0,
        headers: { Origin: 'https://attacker.invalid', 'Sec-Fetch-Site': 'cross-site' },
        form: { ...confirmation, action: 'confirm', confirmed_authorization: '1' } });
      expect(crossSite.status()).toBe(403);
      await creator.goto(authorization + query);
      await creator.getByRole('button', { name: 'Review pending authorization', exact: true }).click();
      const renewedPreview = creator.locator('[data-devopsbridge-authorization-preview]');
      const valid = await renewedPreview.locator('form').evaluate(form => Object.fromEntries(new FormData(form)));
      await renewedPreview.locator('[name="confirmed_authorization"]').check();
      await renewedPreview.getByRole('button', { name: 'Renew authorization', exact: true }).click();
      expect(new URL(creator.url()).pathname).toBe(ticket);
      const repeated = await creator.request.post(authorization, { headers, maxRedirects: 0,
        form: { ...valid, action: 'confirm', confirmed_authorization: '1' } });
      expect(repeated.status()).toBe(400);
      await creator.reload();
      await expect(batch.locator('tbody tr').nth(1)).toContainText('Ready');
      await batch.getByRole('button', { name: 'Process next item', exact: true }).click();
      await expect(batch.locator('tbody tr').filter({ hasText: 'Completed' })).toHaveCount(2);
      await creator.reload();
      const ids = await batch.locator('tbody tr a').allTextContents();
      expect(ids).toHaveLength(2);
      expect(ids[0]).toBe('2338');
      expect(Number(ids[1])).toBeGreaterThan(2346);
      fs.writeFileSync(result, JSON.stringify({ ...saved, child: Number(ids[1]) }) + '\n', { flag: 'wx', mode: 0o600 });
      await creator.screenshot({ path: 'test-results/renewed-original-child.png', fullPage: true });
    } finally {
      await context.close();
      await linkerContext.close();
    }
  });
});
