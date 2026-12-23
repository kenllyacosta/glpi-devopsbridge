// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';
import { fillNativeText } from '../helpers/work-item-editor.mjs';

test('synthetic linked-parent Task can be saved and previewed without remote creation', async ({ page }) => {
  test.skip(process.env.DEVOPSBRIDGE_APPEND_PREVIEW !== 'YES', 'Explicit lab-only read/preview opt-in required');
  page.on('dialog', dialog => dialog.accept());
  let writes = 0;
  page.on('request', request => {
    if (request.method() === 'POST' && ['step', 'confirm', 'advance'].includes(new URLSearchParams(request.postData()).get('action'))) ++writes;
  });
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  const url = '/plugins/devopsbridge/front/ticket.php?tickets_id=17&connections_id=15&batch_mode=append';
  await page.goto(url);
  await expect(page.locator('[name="draft_revision"]')).toHaveValue('0');
  await page.locator('[name="draft[0][System.Title]"]').fill('[DevOps Bridge QA] Append draft preview only');
  await fillNativeText(page.locator('[name="draft[0][System.Description]"]'), '<p>Synthetic append draft. Do not create remotely.</p>');
  await page.locator('[data-flow-save]').click();
  await expect(page.locator('[data-flow-draft-status]')).toContainText('saved privately');
  await page.locator('button[value="preview"]').click();
  await expect(page.locator('[data-devopsbridge-preview]')).toBeVisible();
  expect(writes).toBe(0);
  const revision = await page.locator('[name="draft_revision"]').inputValue();
  const response = await page.request.post('/plugins/devopsbridge/front/ticket-flow.php', {
    headers: {Origin: 'http://192.168.160.143:8088', 'Sec-Fetch-Site': 'same-origin'},
    form: {action:'discard_draft', tickets_id:'17', connections_id:'15', batch_mode:'append', revision},
  });
  expect(response.ok()).toBe(true);
  await page.goto('/front/logout.php');
});
