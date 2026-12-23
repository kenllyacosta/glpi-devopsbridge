// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';
import { fillNativeText } from '../helpers/work-item-editor.mjs';

test('Entra approved native preview rejects duplicate confirmation and creates one real hierarchy', async ({ page }) => {
  test.setTimeout(180000);
  test.skip(process.env.DEVOPSBRIDGE_ENTRA_WRITE_QA !== 'YES', 'Explicit sandbox write approval required');
  const connection = process.env.DEVOPSBRIDGE_ENTRA_QA_CONNECTION;
  const ticket = process.env.DEVOPSBRIDGE_ENTRA_QA_UI_TICKET;
  const run = process.env.DEVOPSBRIDGE_ENTRA_QA_RUN;
  const rich = process.env.DEVOPSBRIDGE_ENTRA_RICH_TEXT_QA === 'YES';
  const layout = process.env.DEVOPSBRIDGE_ENTRA_LAYOUT_FIXTURE_QA === 'YES';
  const assignee = process.env.DEVOPSBRIDGE_ENTRA_QA_ASSIGNEE ?? '';
  const assigned = process.env.DEVOPSBRIDGE_ENTRA_ASSIGNED_QA === 'YES';
  if (assigned && assignee !== 'kenllyacosta@hotmail.com') throw new Error('Only the owner-approved assignment is allowed');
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
  await page.goto('/front/ticket.form.php?id=' + ticket + '&forcetab=' + encodeURIComponent('Ticket$main'));
  const fixtureTitle = assigned ? '[DevOps Bridge QA] Assigned identity 20261221-01'
    : '[DevOps Bridge QA] ' + (layout ? 'Layout ' : 'Entra ' + (rich ? 'rich UI ' : 'UI ')) + run;
  await expect(page.getByText(fixtureTitle, { exact: true }).first()).toBeVisible();
  await page.goto(url);
  const headers = { Origin: 'http://192.168.160.143:8088', 'Sec-Fetch-Site': 'same-origin' };
  const missingDescription = await page.request.post(route, { headers, form: {
    tickets_id: ticket, connections_id: connection, action: 'preview',
    'draft[0][System.Title]': '[QA Entra UI] Missing description rejection',
  } });
  expect(missingDescription.status()).toBe(400);
  await page.goto(url);
  const parent = page.locator('[name="draft[0][System.Title]"]');
  await expect(parent).toHaveValue('');
  const description = page.locator('[name="draft[0][System.Description]"]');
  await expect(description).toHaveAttribute('data-devopsbridge-richtext', '1');
  await expect.poll(() => description.evaluate(element => Boolean(window.tinymce?.get(element.id)?.initialized))).toBe(true);
  await expect(description).toHaveAttribute('aria-required', 'true');
  const descriptionId = await description.getAttribute('id');
  await expect(page.locator(`label[for="${descriptionId}"] .required`)).toBeVisible();
  await parent.fill('[QA Entra UI] Parent ' + run);
  await page.getByRole('button', { name: 'Add task', exact: true }).click();
  await page.locator('[name="draft[1][System.Title]"]').fill('[QA Entra UI] Initial Task ' + run);
  await page.getByRole('button', { name: 'Add task', exact: true }).click();
  await page.locator('[name="draft[2][System.Title]"]').fill('[QA Entra UI] Removed before approval');
  await page.getByRole('button', { name: 'Remove task', exact: true }).last().click();
  await expect(page.locator('[name="draft[2][System.Title]"]')).toHaveCount(0);
  await page.locator('[name="draft[1][System.Title]"]').fill('[QA Entra UI] Edited Task ' + run);
  const filled = [];
  const skipped = [];
  async function complete(index, reference, value) {
    const control = page.locator(`[name="draft[${index}][${reference}]"]`);
    if (await control.count() === 0) { skipped.push({ index, reference }); return; }
    if (await control.evaluate(element => element.tagName) === 'SELECT') {
      await control.selectOption(value, { force: true });
    } else {
      await fillNativeText(control, value);
    }
    filled.push({ index, reference });
  }
  for (const index of [0, 1]) {
    await complete(index, 'System.Description', index === 0
      ? '<p><strong>Synthetic Entra QA</strong>: approve an editable preview and create one parent with a verified child.</p><ul><li>No customer data.</li><li>Preserve reviewed formatting.</li></ul>'
      : '<p><strong>Synthetic Entra QA Task</strong>: validate the real parent relation and unique correlation.</p><ul><li>Verify concurrent form requests.</li><li>Preserve reviewed formatting.</li></ul>');
    await complete(index, 'System.AreaPath', 'Aslan-Backlog-Central');
    await complete(index, 'System.IterationPath', 'Aslan-Backlog-Central');
    await complete(index, 'System.Tags', 'DevOpsBridge-QA');
    await complete(index, 'Microsoft.VSTS.Common.Priority', '2');
    if (assignee !== '') await complete(index, 'System.AssignedTo', assignee);
  }
  await complete(0, 'Microsoft.VSTS.Common.AcceptanceCriteria', '<ol><li>One approved operation; one User Story and one child Task.</li><li>Each correlation resolves to one item.</li><li>GLPI ticket stays open.</li></ol>');
  await complete(0, 'Microsoft.VSTS.Scheduling.StoryPoints', '1');
  await complete(1, 'Microsoft.VSTS.Common.Activity', 'Testing');
  await complete(1, 'Microsoft.VSTS.Scheduling.OriginalEstimate', '2');
  await complete(1, 'Microsoft.VSTS.Scheduling.RemainingWork', '2');
  await complete(1, 'Microsoft.VSTS.Scheduling.CompletedWork', '0');
  const titleBox = await parent.boundingBox();
  const editorBox = await description.evaluate(element => {
    const rect = window.tinymce.get(element.id).getContainer().getBoundingClientRect();
    return { x: rect.x, width: rect.width };
  });
  expect(Math.abs(titleBox.x - editorBox.x)).toBeLessThanOrEqual(1);
  expect(Math.abs(titleBox.width - editorBox.width)).toBeLessThanOrEqual(1);
  await page.setViewportSize({ width: 390, height: 844 });
  await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1);
  await page.setViewportSize({ width: 1440, height: 1000 });
  await page.getByRole('button', { name: 'Preview', exact: true }).click();
  const preview = page.locator('[data-devopsbridge-preview]');
  await expect(preview).toContainText('System.LinkTypes.Hierarchy-Reverse');
  await expect(preview).toContainText('[QA Entra UI] Edited Task ' + run);
  await expect(preview).not.toContainText('Removed before approval');
  await expect(preview.locator('[data-devopsbridge-preview-field="System.Description"] strong')).toHaveCount(2);
  await expect(preview.locator('[data-devopsbridge-preview-field="System.Description"] ul')).toHaveCount(2);
  await expect(preview.locator('[data-devopsbridge-preview-field="Microsoft.VSTS.Common.AcceptanceCriteria"] ol')).toHaveCount(1);
  await expect(preview.locator('img, iframe, object')).toHaveCount(0);
  await expect(page.locator('[data-devopsbridge-ticket] input[type="file"]')).toHaveCount(0);
  const approval = await preview.locator('[name="approval"]').inputValue();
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
    concurrentAdvanceRequests: advances.length, filledFields: filled, unavailableFields: skipped,
    assignment: assignee === '' ? 'Not set: no explicitly approved assignable identity fixture' : 'Explicit QA identity; value omitted from logs' }));
});

