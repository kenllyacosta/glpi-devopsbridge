// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';
import { fillNativeText } from '../helpers/work-item-editor.mjs';

const baseURL = 'http://192.168.160.143:8088';
const catalog = '/plugins/devopsbridge/front/templates.php';
async function login(page, user, password) {
  if (!user || !password) throw new Error('Missing disposable QA credentials');
  await page.goto('/');
  await page.locator('#login_name').fill(user);
  await page.locator('#login_password').fill(password);
  await page.locator('#login_remember').uncheck();
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await expect(page.locator('#login_name')).toHaveCount(0);
}

test('literal template editor rejects stale and foreign writes; technician reviews and creates children', async ({ page, browser }) => {
  test.setTimeout(180000);
  test.skip(process.env.DEVOPSBRIDGE_LIVE_WRITES !== 'YES' || !process.env.GLPI_QA_CREATOR_PASSWORD,
    'Explicit disposable sandbox writes required');
  if (process.env.DEVOPSBRIDGE_TEMPLATE_TICKET_ID !== '6') throw new Error('Unexpected synthetic ticket fixture');
  await login(page, process.env.GLPI_QA_ADMIN_USER, process.env.GLPI_QA_ADMIN_PASSWORD);
  async function connection() {
    await page.goto('/plugins/devopsbridge/front/connections.php?id=8');
    if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
      await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
      await page.getByRole('button', { name: 'Verify', exact: true }).click();
    }
  }
  await connection();
  const originalTransfer = await page.locator('[name="allow_ticket_transfer"]').inputValue();
  let templateId;
  let technicianContext;
  let scopedContext;
  try {
    await page.locator('[name="allow_ticket_transfer"]').selectOption('1');
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await page.getByRole('button', { name: 'Import from Azure DevOps', exact: true }).click();
    await expect(page.getByText('Project metadata imported.', { exact: true })).toBeVisible();
    await page.goto(catalog + '?connections_id=8');
    await page.locator('[name="name"]').fill('QA editable template 20261220');
    await page.locator('[name="request_type"]').selectOption('2');
    await page.locator('[name="is_active"]').selectOption('1');
    await page.locator('[name="draft[0][System.Title]"]').fill('[QA] Template analysis');
    await page.getByRole('button', { name: 'Add task', exact: true }).click();
    await page.locator('[name="draft[1][System.Title]"]').fill('[QA] Template verification');
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await expect(page.getByText('Task template saved.', { exact: true })).toBeVisible();
    // Native GLPI forms can replace the content through AJAX without changing the address bar.
    templateId = await page.locator('form').filter({ has: page.locator('[name="name"]') }).locator('[name="id"]').inputValue();
    expect(Number(templateId)).toBeGreaterThan(0);
    const edit = page.locator('form').filter({ has: page.locator('[name="name"]') });
    const stale = await edit.evaluate(form => Object.fromEntries(new FormData(form)));
    await page.locator('[name="name"]').fill('QA revised template 20261220');
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    const staleResponse = await page.request.post(catalog, { headers: { Origin: baseURL, 'Sec-Fetch-Site': 'same-origin' },
      form: { ...stale, action: 'save' }, maxRedirects: 0 });
    expect(staleResponse.status()).toBe(400);
    const forged = await page.request.post(catalog, { headers: { Origin: 'https://attacker.invalid', 'Sec-Fetch-Site': 'cross-site' },
      form: { id: templateId, version: '2', action: 'deactivate' }, maxRedirects: 0 });
    expect(forged.status()).toBe(403);
    await page.goto(catalog + '?id=' + templateId);
    await expect(page.locator('[name="name"]')).toHaveValue('QA revised template 20261220');
    await expect(page.locator('[name="version"]').first()).toHaveValue('2');
    const boxes = await Promise.all(['name', 'draft[0][System.Title]', 'draft[1][System.Title]']
      .map(name => page.locator(`[name="${name}"]`).boundingBox()));
    for (const box of boxes) expect(box).not.toBeNull();
    // Task fieldsets introduce native padding; controls within the same group must align.
    expect(Math.abs(boxes[1].x - boxes[2].x)).toBeLessThanOrEqual(1);
    expect(Math.abs(boxes[1].width - boxes[2].width)).toBeLessThanOrEqual(1);
    await page.screenshot({ path: 'test-results/task-template-editor-desktop.png', fullPage: true });
    await page.setViewportSize({ width: 390, height: 844 });
    for (const name of ['name', 'draft[0][System.Title]', 'draft[1][System.Title]']) {
      // Wait for the native responsive sidebar transition before measuring controls.
      await expect.poll(() => page.locator(`[name="${name}"]`).evaluate(element => element.getBoundingClientRect().width))
        .toBeGreaterThan(150);
      const box = await page.locator(`[name="${name}"]`).boundingBox();
      expect(box.x).toBeGreaterThanOrEqual(0);
      expect(box.x + box.width).toBeLessThanOrEqual(390);
      expect(box.width).toBeGreaterThan(150);
    }
    await page.screenshot({ path: 'test-results/task-template-editor-mobile.png', fullPage: true });
    scopedContext = await browser.newContext({ baseURL });
    const scoped = await scopedContext.newPage();
    await login(scoped, process.env.GLPI_QA_SCOPED_USER, process.env.GLPI_QA_SCOPED_PASSWORD);
    expect((await scoped.request.get(catalog + '?id=' + templateId)).status()).toBe(403);
    expect((await scoped.request.post(catalog, { headers: { Origin: baseURL, 'Sec-Fetch-Site': 'same-origin' },
      form: { id: templateId, version: '2', action: 'deactivate' }, maxRedirects: 0 })).status()).toBe(403);
    technicianContext = await browser.newContext({ baseURL });
    const technician = await technicianContext.newPage();
    await login(technician, process.env.GLPI_QA_CREATOR_USER, process.env.GLPI_QA_CREATOR_PASSWORD);
    expect((await technician.request.get(catalog + '?id=' + templateId)).status()).toBe(403);
    expect((await technician.request.post(catalog, { headers: { Origin: baseURL, 'Sec-Fetch-Site': 'same-origin' },
      form: { id: templateId, action: 'deactivate', version: '2' }, maxRedirects: 0 })).status()).toBe(403);
    await technician.goto('/plugins/devopsbridge/front/ticket.php?tickets_id=6&connections_id=8');
    await expect(technician.locator('[name="draft[0][System.Title]"]')).toHaveValue('');
    await expect(technician.locator('[data-devopsbridge-ticket]')).not.toContainText('SYNTHETIC TICKET BODY MUST NOT BE COPIED');
    await technician.locator('[name="draft[0][System.Title]"]').fill('[GLPI QA #6] Reviewed template hierarchy');
    await technician.getByRole('button', { name: 'Add task', exact: true }).click();
    await technician.locator('[name="draft[1][System.Title]"]').fill('[QA] Manually authored task');
    await technician.locator('[name="template_id"]').selectOption(templateId);
    await technician.getByRole('button', { name: 'Append template Tasks', exact: true }).click();
    await expect(technician.locator('[name="draft[0][System.Title]"]')).toHaveValue('[GLPI QA #6] Reviewed template hierarchy');
    await expect(technician.locator('[name="draft[1][System.Title]"]')).toHaveValue('[QA] Manually authored task');
    await expect(technician.locator('[name="draft[2][System.Title]"]')).toHaveValue('[QA] Template analysis');
    await expect(technician.locator('[name="draft[3][System.Title]"]')).toHaveValue('[QA] Template verification');
    await technician.locator('[name="draft[2][System.Title]"]').fill('[QA] Technician edited template task');
    await technician.locator('button[name="remove_task"][value="3"]').click();
    await expect(technician.locator('[name="draft[3][System.Title]"]')).toHaveCount(0);
    for (const description of await technician.locator('[name$="[System.Description]"]').all()) {
      await fillNativeText(description, 'Synthetic QA: verify the approved Work Item operation and its parent-child relationship.');
    }
    await technician.getByRole('button', { name: 'Preview', exact: true }).click();
    await expect(technician.locator('[data-devopsbridge-preview]')).toContainText('[QA] Technician edited template task');
    await expect(technician.locator('[data-devopsbridge-preview]')).not.toContainText('SYNTHETIC TICKET BODY MUST NOT BE COPIED');
    await technician.locator('[name="approved_transfer"]').check();
    await technician.getByRole('button', { name: 'Save approved operation', exact: true }).click();
    for (let index = 0; index < 3; index++) {
      await technician.getByRole('button', { name: 'Process next item', exact: true }).click();
      await expect(technician.locator('[data-devopsbridge-operation] tbody tr').filter({ hasText: 'Completed' })).toHaveCount(index + 1);
    }
    await expect(technician.locator('[data-devopsbridge-operation] tbody tr a')).toHaveCount(3);
    await technician.screenshot({ path: 'test-results/task-template-created-hierarchy.png', fullPage: true });
  } finally {
    if (technicianContext) await technicianContext.close();
    if (scopedContext) await scopedContext.close();
    if (templateId) {
      await page.goto(catalog + '?id=' + templateId);
      if (await page.getByRole('button', { name: 'Deactivate template', exact: true }).isVisible()) {
        await page.getByRole('button', { name: 'Deactivate template', exact: true }).click();
      }
    }
    await connection();
    await page.locator('[name="allow_ticket_transfer"]').selectOption(originalTransfer);
    await page.getByRole('button', { name: 'Save', exact: true }).click();
  }
});

test('catalog translations and native themes remain usable on mobile', async ({ page }) => {
  await login(page, process.env.GLPI_QA_ADMIN_USER, process.env.GLPI_QA_ADMIN_PASSWORD);
  async function preferences(language, palette) {
    await page.goto('/front/preference.php?forcetab=' + encodeURIComponent('Config$1'));
    const form = page.locator('form').filter({ has: page.locator('select[name="palette"]') });
    await form.locator('select[name="language"]').selectOption(language, { force: true });
    await form.locator('select[name="palette"]').selectOption(palette, { force: true });
    await form.locator('button[name="update"]').click();
  }
  try {
    await preferences('es_ES', 'auror_dark');
    await page.goto(catalog + '?connections_id=8');
    await expect(page.getByRole('heading', { name: 'Plantillas de Tasks', exact: true })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Agregar plantillas de ejemplo opcionales', exact: true })).toBeVisible();
    expect(await page.locator('[data-glpi-theme-dark="1"]').count()).toBeGreaterThan(0);
    await page.screenshot({ path: 'test-results/task-template-spanish-dark.png', fullPage: true });
    await preferences('fr_FR', 'auror');
    await page.goto(catalog + '?connections_id=8');
    await expect(page.getByRole('heading', { name: 'Modèles de Tasks', exact: true })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Ajouter des modèles facultatifs', exact: true })).toBeVisible();
    await page.setViewportSize({ width: 390, height: 844 });
    await expect.poll(() => page.locator('[name="draft[0][System.Title]"]')
      .evaluate(element => element.getBoundingClientRect().width)).toBeGreaterThan(150);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);
    await page.screenshot({ path: 'test-results/task-template-french-mobile.png', fullPage: true });
  } finally {
    await preferences('en_GB', 'auror');
  }
});
