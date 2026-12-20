// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

const route = '/plugins/devopsbridge/front/connections.php';
const synthetic = 'synthetic-qa-not-an-azure-credential';

async function authenticate(page, username, password) {
  if (!username || !password) throw new Error('QA credentials must be supplied through the environment');
  await page.goto('/');
  await page.locator('#login_name').fill(username);
  await page.locator('#login_password').fill(password);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await expect(page.locator('#login_name')).toHaveCount(0);
}

async function open(page) {
  await page.goto(route);
  if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
    await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
    await page.getByRole('button', { name: 'Verify', exact: true }).click();
  }
  await expect(page.getByRole('heading', { name: 'Azure DevOps connections', exact: true })).toBeVisible();
}

test('anonymous users cannot access connection administration', async ({ request }) => {
  const response = await request.get(route, { maxRedirects: 0 });
  expect([302, 401, 403]).toContain(response.status());
});

test('switching authentication with the visible dropdown enables PAT entry and isolates credential types', async ({ page }) => {
  await authenticate(page, process.env.GLPI_QA_ADMIN_USER, process.env.GLPI_QA_ADMIN_PASSWORD);
  await open(page);
  const method = page.locator('select[name="auth_type"]');
  await expect(page.getByLabel('Client secret', { exact: true })).toBeEditable();
  await page.locator('select[name="auth_type"] + .select2').click();
  await page.getByRole('option', { name: 'PAT', exact: true }).click();
  await expect(method).toHaveValue('pat');
  const pat = page.getByLabel('Personal access token (PAT)', { exact: true });
  await expect(pat).toBeVisible();
  await expect(pat).toBeEditable();
  await expect(page.locator('input[name="tenant_id"]')).toBeDisabled();
  await expect(page.locator('input[name="client_id"]')).toBeDisabled();
  await pat.fill(synthetic);
  await method.selectOption('entra', { force: true });
  await expect(page.getByLabel('Client secret', { exact: true })).toHaveValue('');
  await expect(page.locator('input[name="tenant_id"]')).toBeEnabled();
  await expect(page.locator('input[name="client_id"]')).toBeEnabled();
  await method.selectOption('pat', { force: true });
  await expect(page.getByLabel('Personal access token (PAT)', { exact: true })).toBeEditable();
  await expect(page.locator('input[name="_blank_credential"]')).toHaveCount(0);
});

test('admin saves a scoped connection without exposing its secret and rejects forged changes', async ({ page }) => {
  await authenticate(page, process.env.GLPI_QA_ADMIN_USER, process.env.GLPI_QA_ADMIN_PASSWORD);
  await open(page);
  const name = `QA connection ${Date.now()}`;
  await page.locator('input[name="name"]').fill(name);
  await page.locator('input[name="organization"]').fill('kacosta');
  await page.locator('input[name="project"]').fill('Aslan-Backlog-Central');
  await page.locator('select[name="auth_type"]').selectOption('pat', { force: true });
  await page.locator('input[name="credential"]').fill(synthetic);
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await page.getByRole('link', { name, exact: true }).click();
  await expect(page.locator('input[name="credential"]')).toHaveValue('');
  expect(await page.content()).not.toContain(synthetic);
  const id = await page.locator('form[action$="/front/connections.php"] input[name="id"]').inputValue();
  expect(Number(id)).toBeGreaterThan(0);
  await page.locator('input[name="name"]').fill(name + ' edited');
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page.locator('input[name="name"]')).toHaveValue(name + ' edited');
  await page.locator('input[name="project"]').fill('Different-project');
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await expect(page.locator('input[name="project"]')).toHaveValue('Aslan-Backlog-Central');
  await expect(page.getByText('Check connection settings, entity access and credentials.', { exact: true })).toBeVisible();
  const boxes = await Promise.all(['name', 'organization', 'project', 'team', 'area_path', 'iteration_path', 'tenant_id', 'client_id']
    .map(key => page.locator(`input[name="${key}"]`).boundingBox()));
  for (const box of boxes) expect(box).not.toBeNull();
  expect(Math.max(...boxes.map(box => box.x)) - Math.min(...boxes.map(box => box.x))).toBeLessThanOrEqual(1);
  expect(Math.max(...boxes.map(box => box.width)) - Math.min(...boxes.map(box => box.width))).toBeLessThanOrEqual(1);
  // Inactive test is rejected locally; no synthetic credential is sent to Azure.
  await page.getByRole('button', { name: 'Test connection', exact: true }).click();
  await expect(page.getByText('This connection is inactive. Activate it and save before testing.', { exact: true })).toBeVisible();
  await page.locator('input[name="credential"]').fill('synthetic-unsaved-credential');
  await page.getByRole('button', { name: 'Test connection', exact: true }).click();
  await expect(page.getByText('Save your changes, including any new credential, before testing the connection.', { exact: true })).toBeVisible();
  await expect(page.locator('input[name="credential"]')).toHaveValue('');
  const forged = await page.request.post(route, {
    form: { id, action: 'save', name: 'forged' },
    headers: { Origin: 'https://attacker.invalid', 'Sec-Fetch-Site': 'cross-site' }, maxRedirects: 0,
  });
  expect(forged.status()).toBe(403);
  await page.goto(route + '?id=' + id);
  await expect(page.locator('input[name="name"]')).toHaveValue(name + ' edited');
  await page.screenshot({ path: 'test-results/connections-desktop.png', fullPage: true });
  await page.setViewportSize({ width: 390, height: 844 });
  await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
  await page.screenshot({ path: 'test-results/connections-mobile.png', fullPage: true });
  const inaccessible = await page.request.get(route + '?id=2147483647', { maxRedirects: 0 });
  expect(inaccessible.status()).toBe(403);
});

test('a technician cannot read or write connection administration', async ({ page }) => {
  await authenticate(page, process.env.GLPI_QA_DENIED_USER, process.env.GLPI_QA_DENIED_PASSWORD);
  for (const method of ['get', 'post']) {
    const response = await page.request[method](route, method === 'post' ? {
      form: { action: 'save', name: 'unauthorized' },
      headers: { Origin: 'http://192.168.160.143:8088', 'Sec-Fetch-Site': 'same-origin' },
    } : {});
    expect(response.status()).toBe(403);
  }
});

test('an administrator limited to a sibling entity cannot access a root-entity connection', async ({ page }) => {
  await authenticate(page, process.env.GLPI_QA_SCOPED_USER, process.env.GLPI_QA_SCOPED_PASSWORD);
  await page.goto(route);
  if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
    await page.locator('input[type="password"]').fill(process.env.GLPI_QA_SCOPED_PASSWORD);
    await page.getByRole('button', { name: 'Verify', exact: true }).click();
  }
  await expect(page.getByRole('heading', { name: 'Azure DevOps connections', exact: true })).toBeVisible();
  await expect(page.getByRole('link', { name: /^QA connection / })).toHaveCount(0);
  const id = process.env.GLPI_QA_ROOT_CONNECTION_ID;
  if (!id || !/^\d+$/.test(id)) throw new Error('Verified root-entity fixture ID is required');
  const read = await page.request.get(route + '?id=' + id, { maxRedirects: 0 });
  expect(read.status()).toBe(403);
  const write = await page.request.post(route, {
    form: { id, action: 'save', name: 'cross-entity attempt' },
    headers: { Origin: 'http://192.168.160.143:8088', 'Sec-Fetch-Site': 'same-origin' }, maxRedirects: 0,
  });
  expect(write.status()).toBe(403);
});

test('native profiles expose separate plugin action rights', async ({ page }) => {
  await authenticate(page, process.env.GLPI_QA_ADMIN_USER, process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.goto('/front/profile.form.php?id=6&forcetab=' + encodeURIComponent('GlpiPlugin\\Devopsbridge\\ProfileTab$1'));
  if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
    await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
    await page.getByRole('button', { name: 'Verify', exact: true }).click();
  }
  for (const action of ['View ticket integration', 'Create work items', 'Link existing work items', 'Unlink work items',
    'Synchronize work items', 'Configure connections', 'Manage provider catalogs', 'View integration history']) {
    await expect(page.getByText(action, { exact: true })).toBeVisible();
  }
});
