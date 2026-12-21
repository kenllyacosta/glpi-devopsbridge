// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

test('dedicated Entra QA connection observes existing story PR links and restores flags', async ({ page }) => {
  test.skip(process.env.DEVOPSBRIDGE_DELIVERY_LIVE_QA !== 'YES', 'Explicit read-only Azure sandbox qualification required');
  test.setTimeout(240000);
  if (process.env.DEVOPSBRIDGE_DELIVERY_CONNECTION !== '16' || process.env.DEVOPSBRIDGE_DELIVERY_TICKET !== '14') {
    throw new Error('Only the existing dedicated synthetic QA fixture is authorized');
  }
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await page.waitForURL('**/front/central.php');
  const config = '/plugins/devopsbridge/front/connections.php?id=16';
  async function open() {
    await page.goto(config);
    if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
      await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
      await page.getByRole('button', { name: 'Verify', exact: true }).click();
    }
    const form = page.locator('[data-devopsbridge-connection]');
    await expect(form.locator('[name="id"]')).toHaveValue('16');
    await expect(form.locator('[name="name"]')).toHaveValue(/^QA Entra writes /);
    await expect(form.locator('[name="organization"]')).toHaveValue('kacosta');
    await expect(form.locator('[name="project"]')).toHaveValue(/^(Aslan-Backlog-Central|f38077f7-8b38-456c-b3f2-1c2fded79c65)$/);
    await expect(form.locator('[name="auth_type"]')).toHaveValue('entra');
    await expect(form.locator('[name="credential"]')).toHaveValue('');
    return form;
  }
  let form = await open();
  const original = {};
  for (const name of ['is_active', 'allow_ticket_transfer', 'sync_enabled']) original[name] = await form.locator(`[name="${name}"]`).inputValue();
  expect(original).toEqual({ is_active: '0', allow_ticket_transfer: '0', sync_enabled: '0' });
  try {
    await form.locator('[name="is_active"]').selectOption('1', { force: true });
    await form.locator('[name="sync_enabled"]').selectOption('1', { force: true });
    await form.locator('button[name="action"][value="save"]').click();
    form = await open();
    await expect(form.locator('[name="allow_ticket_transfer"]')).toHaveValue('0');
    await form.locator('button[name="action"][value="discover"]').click({ timeout: 180000 });
    await expect(page.locator('#devopsbridge-catalog-title')).toBeVisible({ timeout: 180000 });
    await page.goto('/plugins/devopsbridge/front/delivery.php?tickets_id=14&connections_id=16');
    const refresh = page.locator('button[name="action"][value="refresh"]');
    await expect(refresh).toBeVisible();
    const pipelineForm = page.locator('[data-devopsbridge-pipeline-form]');
    await expect(pipelineForm).toBeVisible();
    const pipeline = pipelineForm.locator('[name="pipeline_id"]');
    const run = pipelineForm.locator('[name="run_id"]');
    await expect(pipeline).toHaveAttribute('min', '1');
    await expect(run).toHaveAttribute('max', '2147483647');
    for (const width of [1440, 844, 390]) {
      await page.setViewportSize({ width, height: 1000 });
      await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1);
      await expect.poll(() => pipelineForm.evaluate(element => {
        const first = element.querySelector('[name="pipeline_id"]').getBoundingClientRect();
        const second = element.querySelector('[name="run_id"]').getBoundingClientRect();
        return Math.max(Math.abs(first.x - second.x), Math.abs(first.width - second.width));
      })).toBeLessThanOrEqual(1);
      const first = await pipeline.boundingBox();
      expect(first.x + first.width).toBeLessThanOrEqual(width + 1);
    }
    await page.setViewportSize({ width: 1440, height: 1000 });
    await pipeline.fill('112'); await run.fill('3014');
    const deniedRun = page.waitForResponse(item => item.url().includes('/front/delivery.php') && item.request().method() === 'POST');
    await pipelineForm.locator('button[name="action"][value="pipeline"]').click({ timeout: 180000 });
    expect((await deniedRun).status()).toBe(400); // The synthetic run has no associated story.
    await expect(page.locator('[data-devopsbridge-pipeline-report]')).toHaveCount(0);
    await page.goto('/plugins/devopsbridge/front/delivery.php?tickets_id=14&connections_id=16');
    const response = page.waitForResponse(item => item.url().includes('/front/delivery.php') && item.request().method() === 'POST');
    await refresh.click({ timeout: 180000 });
    expect((await response).status()).toBe(200);
    const report = page.locator('[data-devopsbridge-delivery-report]');
    await expect(report).toBeVisible();
    await expect(report.getByRole('heading')).toContainText('#2355');
    console.info(JSON.stringify({ result: 'PASS', story: 2355, linkedPullRequests: await report.locator('[data-delivery-pr]').count(), remoteWrites: 0 }));
  } finally {
    form = await open();
    for (const [name, value] of Object.entries(original)) await form.locator(`[name="${name}"]`).selectOption(value, { force: true });
    await form.locator('button[name="action"][value="save"]').click();
    form = await open();
    for (const [name, value] of Object.entries(original)) await expect(form.locator(`[name="${name}"]`)).toHaveValue(value);
    console.info('Dedicated QA connection flags restored; original connection 15 untouched.');
  }
});
