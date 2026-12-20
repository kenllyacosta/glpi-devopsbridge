// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

const baseURL = 'http://192.168.160.143:8088';
const target = '/plugins/devopsbridge/front/templates.php';
const headers = { Origin: baseURL, 'Sec-Fetch-Site': 'same-origin' };
test('PHP input truncation cannot save a partial Task template', async ({ page }) => {
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await page.goto('/plugins/devopsbridge/front/connections.php?id=8');
  if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
    await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
    await page.getByRole('button', { name: 'Verify', exact: true }).click();
  }
  await page.getByRole('button', { name: 'Import from Azure DevOps', exact: true }).click();
  await expect(page.getByText('Project metadata imported.', { exact: true })).toBeVisible();
  await page.goto(target + '?connections_id=8');
  const name = 'QA complete form ' + Date.now();
  await page.locator('[name="name"]').fill(name);
  await page.locator('[name="draft[0][System.Title]"]').fill('Synthetic form integrity Task');
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page.getByText('Task template saved.', { exact: true })).toBeVisible();
  const editor = page.locator('form').filter({ has: page.locator('[name="name"]') });
  const values = await editor.evaluate(form => Object.fromEntries(new FormData(form)));
  const id = values.id;
  expect(Number(id)).toBeGreaterThan(0);
  expect(values._devopsbridge_end).toBe('1');
  const tail = await editor.evaluate(form => Array.from(new FormData(form).keys()).at(-1));
  expect(tail).toBe('_devopsbridge_end');
  const { _devopsbridge_end, ...missing } = values;
  const incomplete = await page.request.post(target, { headers, form: { ...missing, name: 'MUST NOT SAVE missing tail', action: 'save' } });
  expect(incomplete.status()).toBe(400);
  expect(await incomplete.text()).toContain('Submission incomplete.');
  const truncated = { ...missing, name: 'MUST NOT SAVE truncated fields', action: 'save' };
  for (let index = 0; index < 1100; index++) truncated['qa_padding_' + index] = 'x';
  truncated._devopsbridge_end = '1';
  const response = await page.request.post(target, { headers, form: truncated });
  expect(response.status()).toBe(400);
  expect(await response.text()).toContain('Submission incomplete.');
  await page.goto(target + '?id=' + id);
  await expect(page.locator('[name="name"]')).toHaveValue(name);
  await expect(page.locator('[name="version"]').first()).toHaveValue('1');
  // A complete legitimate update still works and advances the persisted version once.
  await page.locator('[name="name"]').fill(name + ' revised');
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page.locator('[name="version"]').first()).toHaveValue('2');
  await expect(page.locator('[name="name"]')).toHaveValue(name + ' revised');
});
