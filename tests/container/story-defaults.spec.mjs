// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';
import { fillNativeText } from '../helpers/work-item-editor.mjs';

test('ticket title and rich description initialize the parent and preserve edits when adding Tasks', async ({ page }) => {
  await page.goto('/');
  await page.locator('#login_name').fill('glpi');
  await page.locator('#login_password').fill('glpi');
  await page.locator('#login_remember').uncheck();
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await page.goto('/plugins/devopsbridge/front/ticket.php?tickets_id=900099&connections_id=900100');
  const title = page.locator('[name="draft[0][System.Title]"]');
  const description = page.locator('[name="draft[0][System.Description]"]');
  await expect(title).toHaveValue('DevOps Bridge synthetic delivery view');
  const html = control => control.evaluate(element => window.tinymce?.get(element.id)?.getContent() ?? '');
  await expect.poll(() => html(description)).toContain('<strong>authored description</strong>');
  await title.fill('Technician edited title');
  await fillNativeText(description, '<p>Technician edited description.</p>');
  await page.getByRole('button', { name: 'Add task', exact: true }).click();
  await expect(title).toHaveValue('Technician edited title');
  await expect.poll(() => html(description)).toContain('Technician edited description.');
  await expect(page.locator('[name="draft[1][System.Title]"]')).toHaveValue('');
  const task = page.locator('[name="draft[1][System.Description]"]');
  await expect(task).toBeAttached();
  await expect.poll(() => task.evaluate(element => Boolean(window.tinymce?.get(element.id)?.initialized))).toBe(true);
  await expect.poll(() => html(task)).toBe('');
});
