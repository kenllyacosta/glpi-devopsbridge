// SPDX-License-Identifier: GPL-3.0-or-later
import fs from 'node:fs';
import { test, expect } from '@playwright/test';

test('native ticket draft starts with its own title and description, both editable', async ({ page }) => {
  test.skip(!process.env.DEVOPSBRIDGE_STORY_EXPECTED, 'Private authorized lab expectations required');
  const expected = JSON.parse(fs.readFileSync(process.env.DEVOPSBRIDGE_STORY_EXPECTED, 'utf8'));
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await page.waitForURL('**/front/central.php');
  await page.goto('/plugins/devopsbridge/front/ticket.php?tickets_id=2&connections_id=15');
  const title = page.locator('[name="draft[0][System.Title]"]');
  const description = page.locator('[name="draft[0][System.Description]"]');
  await expect(title).toHaveValue(expected.title);
  await expect(title).toBeEditable();
  await expect.poll(() => description.evaluate(element => Boolean(window.tinymce?.get(element.id)?.initialized))).toBe(true);
  const matches = await description.evaluate((element, html) => {
    const normalize = value => value.replace(/\s+/g, ' ').trim();
    const source = document.createElement('div');
    source.innerHTML = html;
    const editor = window.tinymce.get(element.id);
    return !editor.mode.isReadOnly() && normalize(editor.getBody().textContent) === normalize(source.textContent);
  }, expected.description);
  expect(matches).toBe(true);
});
