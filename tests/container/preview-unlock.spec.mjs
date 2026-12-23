// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';
import { createHash } from 'node:crypto';
import { fillNativeText } from '../helpers/work-item-editor.mjs';

const open = async page => {
  page.on('dialog', dialog => dialog.accept());
  await page.goto('/');
  await page.locator('#login_name').fill('glpi');
  await page.locator('#login_password').fill('glpi');
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await page.goto('/plugins/devopsbridge/front/ticket.php?tickets_id=900098&connections_id=900100');
  await page.locator('[name="draft[0][Custom.Required]"]').fill('Synthetic required value');
};
const saveTitle = async (page, value) => {
  const revision = page.locator('[name="draft_revision"]');
  const before = await revision.inputValue();
  await page.locator('[name="draft[0][System.Title]"]').fill(value);
  await page.locator('[data-flow-save]').click();
  await expect(revision).not.toHaveValue(before);
};

test('required-field validation leaves controls editable and optional fields may stay empty', async ({ page }) => {
  await open(page);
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
  await page.locator('[name="draft[0][Custom.Required]"]').fill('');
  await page.locator('button[value="preview"]').click();
  await expect(title).toHaveAttribute('aria-invalid', 'true');
  await expect(page.locator('[data-devopsbridge-ticket]')).toHaveJSProperty('inert', false);
  await expect(title).toBeEditable();
  await title.fill('Synthetic private draft fixture');
  await page.locator('[name="draft[0][Custom.Required]"]').fill('Synthetic required value');
  await page.locator('button[value="preview"]').click();
  await expect(description).toHaveAttribute('aria-invalid', 'true');
  await expect(page.locator('[data-devopsbridge-ticket]')).toHaveJSProperty('inert', false);
  await fillNativeText(description, '<p>Synthetic required description only.</p>');
  await page.locator('[name="draft[0][Custom.Estimate]"]').fill('');
  await page.locator('[name="draft[0][System.Tags]"]').fill('');
  await page.locator('button[value="preview"]').click();
  await expect(page.locator('[data-devopsbridge-preview]')).toBeVisible();
});

test('cancelled native Preview unlocks controls and allows editing, saving and another Preview', async ({ page }) => {
  await open(page);
  await page.evaluate(() => {
    window.cancelNativePreview = event => { if (!event.defaultPrevented) event.preventDefault(); };
    document.querySelector('[data-flow-draft]').addEventListener('submit', window.cancelNativePreview);
  });
  await page.locator('button[value="preview"]').click();
  const root = page.locator('[data-devopsbridge-ticket]');
  await expect(root).toHaveJSProperty('inert', false);
  await expect(root).not.toHaveAttribute('aria-busy', 'true');
  await expect(page.locator('[data-devopsbridge-preview]')).toHaveCount(0);
  await saveTitle(page, 'Synthetic edit after cancelled Preview');
  await page.evaluate(() => document.querySelector('[data-flow-draft]').removeEventListener('submit', window.cancelNativePreview));
  await saveTitle(page, 'Synthetic private draft fixture');
  await page.evaluate(() => document.querySelector('[data-flow-draft]').setAttribute('data-submit-once', 'true'));
  console.log('Preview native validation', await page.evaluate(() => { const form = document.querySelector('[data-flow-draft]'); return { valid: form.checkValidity(), submitted: form.dataset.submitted, invalid: [...form.querySelectorAll(':invalid')].map(input => ({name: input.name, message: input.validationMessage})) }; }));
  await page.locator('button[value="preview"]').click();
  await expect(page.locator('[data-devopsbridge-preview]')).toBeVisible();
});

test('stalled draft save times out without freezing Preview or losing authored text', async ({ page }) => {
  await open(page);
  const description = page.locator('[name="draft[0][System.Description]"]');
  await expect.poll(() => description.evaluate(element => Boolean(window.tinymce?.get(element.id)?.initialized))).toBe(true);
  await page.clock.install();
  let release;
  const held = new Promise(resolve => { release = resolve; });
  const handler = async route => {
    if (new URLSearchParams(route.request().postData()).get('action') !== 'save_draft') {
      await route.continue(); return;
    }
    await held;
    await route.abort().catch(() => {});
  };
  await page.route('**/front/ticket-flow.php', handler);
  const title = page.locator('[name="draft[0][System.Title]"]');
  await title.fill('Synthetic text preserved after timeout');
  await page.locator('button[value="preview"]').click();
  const root = page.locator('[data-devopsbridge-ticket]');
  await expect(root).toHaveJSProperty('inert', true);
  await page.clock.fastForward(21000);
  await expect(root).toHaveJSProperty('inert', false);
  await expect(title).toBeEditable();
  await expect(title).toHaveValue('Synthetic text preserved after timeout');
  await expect(page.locator('[data-flow-draft-status]')).toContainText('could not be saved');
  release();
  await page.unroute('**/front/ticket-flow.php', handler);
  await page.clock.resume();
  await saveTitle(page, 'Synthetic private draft fixture');
});
