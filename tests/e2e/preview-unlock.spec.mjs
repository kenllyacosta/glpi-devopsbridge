// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';
import { fillNativeText } from '../helpers/work-item-editor.mjs';
import { createHash } from 'node:crypto';

test('missing required fields do not lock the form and optional fields may stay empty', async ({ page }) => {
  test.skip(!/^\d+$/.test(process.env.DEVOPSBRIDGE_PREVIEW_TICKET ?? ''), 'Explicit synthetic lab ticket required');
  page.on('dialog', dialog => dialog.accept());
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  const url = `/plugins/devopsbridge/front/ticket.php?tickets_id=${process.env.DEVOPSBRIDGE_PREVIEW_TICKET}&connections_id=15`;
  await page.goto(url);
  const script = await page.locator('script[src*="/js/ticket-flow.js"]').getAttribute('src');
  const revision = new URL(script, page.url()).searchParams.get('revision');
  expect(revision).toMatch(/^[a-f0-9]{64}$/);
  const response = await page.request.get(script);
  expect(response.ok()).toBe(true);
  expect(createHash('sha256').update(await response.body()).digest('hex')).toBe(revision);
  const title = page.locator('[name="draft[0][System.Title]"]');
  const description = page.locator('[name="draft[0][System.Description]"]');
  await title.fill('');
  await fillNativeText(description, '');
  await page.locator('button[value="preview"]').click();
  await expect(title).toHaveAttribute('aria-invalid', 'true');
  await expect(page.locator('[data-devopsbridge-ticket]')).toHaveJSProperty('inert', false);
  await expect(title).toBeEditable();
  await title.fill('[DevOps Bridge Preview QA] Cancellation regression v8');
  await page.locator('button[value="preview"]').click();
  await expect(description).toHaveAttribute('aria-invalid', 'true');
  await expect(page.locator('[data-devopsbridge-ticket]')).toHaveJSProperty('inert', false);
  await fillNativeText(description, '<p>Synthetic required description only.</p>');
  await page.locator('button[value="preview"]').click();
  await expect(page.locator('[data-devopsbridge-preview]')).toBeVisible();
  await page.getByRole('button', { name: 'Add task', exact: true }).click();
  const taskTitle = page.locator('[name="draft[1][System.Title]"]');
  const taskDescription = page.locator('[name="draft[1][System.Description]"]');
  await expect(taskTitle).toHaveValue('');
  await fillNativeText(taskDescription, '');
  await page.locator('button[value="preview"]').click();
  await expect(taskTitle).toHaveAttribute('aria-invalid', 'true');
  await expect(page.locator('[data-devopsbridge-ticket]')).toHaveJSProperty('inert', false);
  await taskTitle.fill('Synthetic required Task fields only');
  await page.locator('button[value="preview"]').click();
  await expect(taskDescription).toHaveAttribute('aria-invalid', 'true');
  await expect(taskTitle).toBeEditable();
  await fillNativeText(taskDescription, '<p>Synthetic Task description. Preview only.</p>');
  await page.locator('button[value="preview"]').click();
  await expect(page.locator('[data-devopsbridge-preview]')).toBeVisible();
  expect(errors).toEqual([]);
  await Promise.all([page.waitForNavigation({waitUntil: 'domcontentloaded'}), page.locator('[data-flow-discard]').click()]);
  await page.goto(url);
  await page.goto('/front/logout.php');
});

test('lab Preview remains editable after cancellation and generates a review without Azure writes', async ({ page }) => {
  test.skip(!/^\d+$/.test(process.env.DEVOPSBRIDGE_PREVIEW_TICKET ?? ''), 'Explicit synthetic lab ticket required');
  page.on('dialog', dialog => dialog.accept());
  let steps = 0;
  page.on('request', request => {
    if (request.url().includes('/front/ticket-flow.php') && new URLSearchParams(request.postData()).get('action') === 'step') ++steps;
  });
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await page.goto(`/plugins/devopsbridge/front/ticket.php?tickets_id=${process.env.DEVOPSBRIDGE_PREVIEW_TICKET}&connections_id=15`);
  const title = page.locator('[name="draft[0][System.Title]"]');
  await expect(title).toHaveValue('[DevOps Bridge Preview QA] Cancellation regression v8');
  await page.evaluate(() => {
    window.cancelPreview = event => { if (!event.defaultPrevented) event.preventDefault(); };
    document.querySelector('[data-flow-draft]').addEventListener('submit', window.cancelPreview);
  });
  await page.locator('button[value="preview"]').click();
  await expect(page.locator('[data-devopsbridge-ticket]')).toHaveJSProperty('inert', false);
  await title.fill('[DevOps Bridge Preview QA] Editable after cancellation v8');
  await page.locator('[data-flow-save]').click();
  await expect(page.locator('[data-flow-draft-status]')).toContainText('saved privately');
  await page.evaluate(() => document.querySelector('[data-flow-draft]').removeEventListener('submit', window.cancelPreview));
  await page.locator('button[value="preview"]').click();
  await expect(page.locator('[data-devopsbridge-preview]')).toBeVisible();
  expect(steps).toBe(0);
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
    page.locator('[data-flow-discard]').click(),
  ]);
  // The review is a POST response; inspect a fresh GET after clearing this synthetic draft.
  await page.goto(`/plugins/devopsbridge/front/ticket.php?tickets_id=${process.env.DEVOPSBRIDGE_PREVIEW_TICKET}&connections_id=15`);
  await expect(title).toHaveValue('[DevOps Bridge Preview QA] Cancellation regression v8');
  await page.goto('/front/logout.php');
});
