// SPDX-License-Identifier: GPL-3.0-or-later
import fs from 'node:fs';
import { test, expect } from '@playwright/test';
import { fillNativeText } from '../helpers/work-item-editor.mjs';

const endpoint = '/plugins/devopsbridge/front/ticket-flow.php';
const route = ticket => `/plugins/devopsbridge/front/ticket.php?tickets_id=${ticket}&connections_id=900100`;
const headers = { Origin: 'http://127.0.0.1:18088', 'Sec-Fetch-Site': 'same-origin' };
const login = async (page, user = 'glpi', password = 'glpi') => {
  await page.goto('/');
  await page.locator('#login_name').fill(user); await page.locator('#login_password').fill(password);
  await page.locator('#login_remember').uncheck();
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await expect(page.locator('#login_name')).toHaveCount(0);
};
const call = (page, form) => page.request.post(endpoint, { headers,
  form: { tickets_id: '900098', connections_id: '900100', batch_mode: 'create', ...form } });

test('private drafts survive reload, detect tab conflicts and allow explicit discard', async ({ page, context }) => {
  page.on('dialog', dialog => dialog.accept());
  await login(page); await page.goto(route(900098));
  const title = page.locator('[name="draft[0][System.Title]"]');
  await title.fill('First tab private draft');
  await expect(page.locator('[data-flow-draft-status]')).toContainText('saved privately');
  await page.reload(); await expect(title).toHaveValue('First tab private draft');
  await title.fill('Connection switch preserved');
  await page.locator('[data-flow-connection-form] select').selectOption('1', {force:true});
  await page.getByRole('button', {name:'Open connection',exact:true}).click();
  await page.waitForURL(url => url.searchParams.get('connections_id') === '1');
  await page.locator('[data-flow-connection-form] select').selectOption('900100', {force:true});
  await page.getByRole('button', {name:'Open connection',exact:true}).click();
  await page.waitForURL(url => url.searchParams.get('connections_id') === '900100');
  await expect(title).toHaveValue('Connection switch preserved');
  const second = await context.newPage(); await second.goto(route(900098));
  await second.locator('[name="draft[0][System.Title]"]').fill('UX_PRIVATE_DRAFT_FIXTURE_20261222');
  await expect(second.locator('[data-flow-draft-status]')).toContainText('saved privately');
  const oldRevision = await second.locator('[name="draft_revision"]').inputValue();
  await title.fill('This stale tab must not overwrite the saved draft');
  await expect(page.locator('[data-flow-draft-status]')).toContainText('another tab');
  await page.reload(); await expect(title).toHaveValue('UX_PRIVATE_DRAFT_FIXTURE_20261222');
  const boxes = await Promise.all(['System.Title', 'System.AreaPath', 'System.IterationPath']
    .map(reference => page.locator(`[name="draft[0][${reference}]"]`).boundingBox()));
  expect(Math.max(...boxes.map(box => box.x)) - Math.min(...boxes.map(box => box.x))).toBeLessThanOrEqual(1);
  await page.screenshot({ path: 'test-results/ticket-flow-synthetic-desktop.png', fullPage: true });
  await page.getByRole('button', { name: 'Discard draft', exact: true }).click();
  await expect(title).toHaveValue('Synthetic private draft fixture');
  await title.fill('UX_PRIVATE_DRAFT_FIXTURE_20261222');
  await expect(page.locator('[data-flow-draft-status]')).toContainText('saved privately');
  expect((await call(page, { action: 'save_draft', revision: oldRevision,
    rows: '[{"System.Title":"Stale generation must not overwrite","System.Description":"Synthetic"}]' })).status()).toBe(409);
  await page.reload(); await expect(title).toHaveValue('UX_PRIVATE_DRAFT_FIXTURE_20261222');
  await second.close();
});

test('flow endpoint enforces method, CSRF, native rights, scope and explicit processing enrollment', async ({ page, request, browser }) => {
  expect([302, 401, 403]).toContain((await request.get(endpoint, { maxRedirects: 0 })).status());
  await login(page);
  expect((await page.request.get(endpoint)).status()).toBe(405);
  expect((await page.request.post(endpoint, { headers: { Origin: 'https://attacker.invalid', 'Sec-Fetch-Site': 'cross-site' },
    form: { action: 'save_draft', tickets_id: '900098', connections_id: '900100', rows: '[{}]', revision: '0' } })).status()).toBe(403);
  expect((await call(page, { action: 'status', operations_id: '9999999' })).status()).toBe(403);
  expect((await call(page, { action: 'save_draft', connections_id: '9999999', rows: '[{}]', revision: '0' })).status()).toBe(403);
  const reader = JSON.parse(fs.readFileSync(process.env.DEVOPSBRIDGE_DASHBOARD_QA_READER_FILE, 'utf8'));
  const restricted = await browser.newContext({ baseURL: 'http://127.0.0.1:18088' }); const limited = await restricted.newPage();
  await login(limited, reader.name, reader.password);
  expect((await call(limited, { action: 'save_draft', rows: '[{}]', revision: '0' })).status()).toBe(403);
  await restricted.close();
});

test('field errors, selectable/free paths, New state and one confirmation drive asynchronous progress', async ({ page }) => {
  await login(page); await page.goto(route(900099));
  page.once('dialog', dialog => dialog.accept());
  await page.getByRole('button', { name: 'Discard draft', exact: true }).click();
  await expect(page.locator('[name="draft[1][System.Title]"]')).toHaveCount(0);
  await expect(page.locator('[name="draft[0][System.State]"]')).toHaveValue('New');
  const area = page.locator('[name="draft[0][System.AreaPath]"]');
  const list = await area.getAttribute('list');
  await expect(page.locator(`datalist[id="${list}"] option`)).toHaveCount(2);
  await area.fill('Synthetic story defaults\\Squad'); await expect(area).toHaveValue('Synthetic story defaults\\Squad');
  await area.fill('Synthetic story defaults\\Manual entry');
  await expect(area).toBeEditable();
  await page.getByRole('button', { name: 'Preview', exact: true }).click();
  await expect(page.locator('[name="draft[0][Custom.Required]"]')).toHaveAttribute('aria-invalid', 'true');
  await page.locator('[name="draft[0][Custom.Required]"]').fill('Synthetic reviewed requirement');
  await page.locator('[name="draft[0][Custom.Estimate]"]').fill('not-a-number');
  await page.getByRole('button', { name: 'Preview', exact: true }).click();
  await expect(page.locator('[data-flow-field="draft[0][Custom.Estimate]"] [data-flow-field-error]')).toContainText('matching the field type');
  await page.locator('[name="draft[0][Custom.Estimate]"]').fill('1');
  await page.getByRole('button', { name: 'Add task', exact: true }).click();
  await expect(page.locator('[name="draft[1][System.State]"]')).toHaveValue('New');
  await page.locator('[name="draft[1][System.Title]"]').fill('Synthetic approved child');
  await fillNativeText(page.locator('[name="draft[1][System.Description]"]'), '<p>Synthetic approved child description.</p>');
  await page.locator('[name="draft[1][Custom.Required]"]').fill('Synthetic reviewed child requirement');
  await page.getByRole('button', { name: 'Preview', exact: true }).click();
  await expect(page.locator('[data-devopsbridge-preview]')).toBeVisible();
  await page.locator('[name="draft[0][System.Title]"]').fill('Updated reviewed synthetic title');
  await expect(page.getByRole('button', {name:'Create approved Work Items',exact:true})).toBeDisabled();
  const oldApproval = await page.locator('[name="approval"]').inputValue();
  await page.getByRole('button', {name:'Preview',exact:true}).click();
  await expect(page.locator('[name="approval"]')).not.toHaveValue(oldApproval);
  let steps = 0, operation;
  await page.route('**/front/ticket-flow.php', async intercepted => {
    const form = new URLSearchParams(intercepted.request().postData());
    if (form.get('action') !== 'step') { await intercepted.continue(); return; }
    if (steps >= 2) { ++steps; await intercepted.abort('failed'); return; }
    operation = form.get('operations_id');
    // Browser sequencing only. The real native enqueue/enrollment remains on the server;
    // fake provider outcomes prevent any synthetic fixture from calling Azure.
    const response = await call(page, { action: 'status', tickets_id: '900099', operations_id: form.get('operations_id') });
    const result = await response.json();
    expect(result.ok).toBe(true);
    ++steps;
    result.nodes.forEach((node, index) => {
      if (index < steps) { node.state = 'completed'; node.state_label = 'Completed'; node.remote_id = 700000 + Number(node.id);
        node.url = `https://dev.azure.com/sandbox/project/_workitems/edit/${node.remote_id}`; }
    });
    result.progress = { total: 2, completed: steps, percent: steps * 50, finished: steps === 2, blocked: false, uncertain: false };
    result.step = 'completed';
    await intercepted.fulfill({ status: 200, contentType: 'application/json', body: JSON.stringify(result) });
  });
  await page.locator('[name="approved_transfer"]').check();
  await page.getByRole('button', { name: 'Create approved Work Items', exact: true }).click();
  await expect(page.locator('[data-flow-operation-status]')).toContainText('Creation completed');
  expect(steps).toBe(2);
  await expect(page.locator('[role="progressbar"]')).toHaveAttribute('aria-valuenow', '100');
  await expect(page.locator('[data-flow-remote] a')).toHaveCount(2);
  await expect(page.locator('[data-flow-completed-link]')).toBeVisible();
  await page.reload();
  await expect(page.locator('[data-devopsbridge-operation]')).toHaveAttribute('data-flow-autorun', '0');
  await expect(page.getByRole('button', { name: 'Continue creation', exact: true })).toBeVisible();
  expect(steps).toBe(2);
  expect((await call(page, { action: 'pause', tickets_id: '900099', operations_id: operation })).status()).toBe(200);
  expect((await call(page, { action: 'step', tickets_id: '900099', operations_id: operation })).status()).toBe(403);
});
