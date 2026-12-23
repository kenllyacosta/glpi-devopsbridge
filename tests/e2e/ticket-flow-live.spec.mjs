// SPDX-License-Identifier: GPL-3.0-or-later
import fs from 'node:fs';
import { test, expect } from '@playwright/test';
import { fillNativeText } from '../helpers/work-item-editor.mjs';

test('authorized synthetic Entra batch creates one story and child after one confirmation', async ({ page, context }) => {
  test.setTimeout(360000);
  test.skip(process.env.DEVOPSBRIDGE_LIVE_WRITES !== 'YES' || !process.env.DEVOPSBRIDGE_UX_FIXTURE,
    'Explicit sandbox write authorization and private fixture required');
  const fixture = JSON.parse(fs.readFileSync(process.env.DEVOPSBRIDGE_UX_FIXTURE, 'utf8'));
  if (!Number.isInteger(fixture.ticket) || fixture.connection !== 15 || !fixture.title.startsWith('[DevOps Bridge UX QA]')) {
    throw new Error('Explicit synthetic lab fixture required');
  }
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await page.waitForURL('**/front/central.php');
  const cookies = (await context.cookies()).filter(cookie => cookie.httpOnly && cookie.expires === -1
    && /^glpi_[a-f0-9]{128}$/.test(cookie.name));
  if (cookies.length !== 1) throw new Error('One genuine tracked native session required');
  fs.writeFileSync('../qa-session.json', JSON.stringify({ name: cookies[0].name, value: cookies[0].value }), { mode: 0o600 });
  let steps = 0;
  page.on('request', request => {
    if (request.url().includes('/front/ticket-flow.php') && request.method() === 'POST'
      && new URLSearchParams(request.postData()).get('action') === 'step') ++steps;
  });
  await page.goto(`/plugins/devopsbridge/front/ticket.php?tickets_id=${fixture.ticket}&connections_id=${fixture.connection}`);
  const operations = page.locator('[data-devopsbridge-operation]');
  const field = (index, reference) => page.locator(`[name="draft[${index}][${reference}]"]`);
  const fill = async (index, reference, value) => {
    const control = field(index, reference);
    if (!await control.count()) return;
    if (await control.evaluate(element => element.tagName === 'SELECT')) {
      if (await control.locator('option').evaluateAll((options, choice) => options.some(option => option.value === choice), value)) {
        await control.selectOption(value, { force: true });
      }
    } else await fillNativeText(control, value);
  };
  if (!await operations.count()) {
    await expect(field(0, 'System.Title')).toHaveValue(fixture.title);
    await expect(field(0, 'System.State')).toHaveValue('New');
    await fill(0, 'Microsoft.VSTS.Common.AcceptanceCriteria', '<p>Verify one approved synthetic parent and child with exact hierarchy and descriptions.</p>');
    await fill(0, 'Microsoft.VSTS.Scheduling.StoryPoints', '1');
    await page.locator('button[name="action"][value="add_task"]').click();
    await expect(field(1, 'System.Title')).toBeVisible();
    await fill(1, 'System.Title', fixture.child_title);
    await fill(1, 'System.Description', '<p><strong>Synthetic child QA</strong>: verify the single-confirmation flow; no customer information.</p>');
    for (const index of [0, 1]) {
      await expect(field(index, 'System.State')).toHaveValue('New');
      await fill(index, 'System.AssignedTo', fixture.assignee);
      await fill(index, 'Microsoft.VSTS.Common.Priority', '2');
      await fill(index, 'Microsoft.VSTS.Common.Activity', 'Development');
      await fill(index, 'Microsoft.VSTS.Scheduling.OriginalEstimate', '1');
      await fill(index, 'Microsoft.VSTS.Scheduling.RemainingWork', '1');
      await fill(index, 'Microsoft.VSTS.Scheduling.CompletedWork', '0');
      await fill(index, 'System.Tags', 'DevOpsBridge-UX-QA; Synthetic');
      for (const reference of ['System.AreaPath', 'System.IterationPath']) {
        const control = field(index, reference);
        if (await control.count()) {
          const path = await control.evaluate(element => element.list?.options[0]?.value ?? '');
          if (path) await fill(index, reference, path);
        }
      }
    }
    await page.locator('button[name="action"][value="preview"]').click();
    await expect(page.locator('[data-devopsbridge-preview]')).toBeVisible();
    await page.locator('[name="approved_transfer"]').check();
    await page.locator('button[name="action"][value="confirm"]').click();
  }
  await expect(operations).toHaveCount(1);
  await expect(operations.locator('[role="progressbar"]')).toHaveAttribute('aria-valuenow', '100', { timeout: 240000 });
  await expect(operations.locator('[data-flow-remote] a')).toHaveCount(2);
  const ids = await operations.locator('[data-flow-remote] a').allTextContents();
  expect(ids.every(value => /^[1-9][0-9]+$/.test(value))).toBe(true);
  if (steps) expect(steps).toBe(2);
  await page.reload();
  await expect(operations.locator('[role="progressbar"]')).toHaveAttribute('aria-valuenow', '100');
  await expect(operations).toHaveAttribute('data-flow-autorun', '0');
  expect(await operations.locator('[data-flow-remote] a').allTextContents()).toEqual(ids);
  console.log(`PASS: live native asynchronous UX, two verified Work Items, IDs=${ids.join(',')}; no replay after reload.`);
});
