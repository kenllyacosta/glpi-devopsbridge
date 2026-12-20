// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

const origin = 'http://192.168.160.143:8088';
async function login(page, user, password) {
  if (!user || !password) throw new Error('Dedicated QA credentials required');
  await page.goto('/');
  await page.locator('#login_name').fill(user);
  await page.locator('#login_password').fill(password);
  await page.locator('#login_remember').uncheck();
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await expect(page.locator('#login_name')).toHaveCount(0);
}

test('existing-parent Task drafts preserve native alignment and deny link-only creation', async ({ page, browser }) => {
  test.setTimeout(120000);
  test.skip(!process.env.GLPI_QA_ADMIN_PASSWORD || !process.env.GLPI_QA_LINKER_PASSWORD,
    'Dedicated disposable administrator/link-only roles required');
  await login(page, process.env.GLPI_QA_ADMIN_USER, process.env.GLPI_QA_ADMIN_PASSWORD);
  async function connection() {
    await page.goto('/plugins/devopsbridge/front/connections.php?id=8');
    if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
      await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
      await page.getByRole('button', { name: 'Verify', exact: true }).click();
    }
  }
  async function preferences(language, palette) {
    await page.goto('/front/preference.php?forcetab=' + encodeURIComponent('Config$1'));
    const form = page.locator('form').filter({ has: page.locator('select[name="palette"]') });
    await form.locator('select[name="language"]').selectOption(language, { force: true });
    await form.locator('select[name="palette"]').selectOption(palette, { force: true });
    await form.locator('button[name="update"]').click();
  }
  await connection();
  const transfer = await page.locator('[name="allow_ticket_transfer"]').inputValue();
  let linkerContext;
  try {
    await page.locator('[name="allow_ticket_transfer"]').selectOption('1');
    await page.getByRole('button', { name: 'Save', exact: true }).click();
    await page.getByRole('button', { name: 'Import from Azure DevOps', exact: true }).click();
    await expect(page.getByText('Project metadata imported.', { exact: true })).toBeVisible();
    linkerContext = await browser.newContext({ baseURL: origin });
    const linker = await linkerContext.newPage();
    await login(linker, 'devopsbridge-qa-link-20261220', process.env.GLPI_QA_LINKER_PASSWORD);
    await linker.goto('/plugins/devopsbridge/front/ticket.php?tickets_id=9&connections_id=8&batch_mode=append');
    await expect(linker.locator('[name="draft[0][System.Title]"]')).toHaveCount(0);
    const denied = await linker.request.post('/plugins/devopsbridge/front/ticket.php', {
      headers: { Origin: origin, 'Sec-Fetch-Site': 'same-origin' }, maxRedirects: 0,
      form: { tickets_id: '9', connections_id: '8', batch_mode: 'append', action: 'preview', 'draft[0][System.Title]': 'Forbidden Task' },
    });
    expect(denied.status()).toBe(400);
    // Configuration is enabled; lack of CREATE must independently prevent the write.
    for (const [language, palette, add] of [
      ['es_ES', 'auror_dark', 'Agregar Task'], ['fr_FR', 'auror', 'Ajouter une Task'],
    ]) {
      await preferences(language, palette);
      await page.goto('/plugins/devopsbridge/front/ticket.php?tickets_id=6&connections_id=8&batch_mode=append');
      await page.getByRole('button', { name: add, exact: true }).click();
      const boxes = await Promise.all([0, 1].map(index => page.locator(`[name="draft[${index}][System.Title]"]`).boundingBox()));
      for (const box of boxes) expect(box).not.toBeNull();
      expect(Math.abs(boxes[0].x - boxes[1].x)).toBeLessThanOrEqual(1);
      expect(Math.abs(boxes[0].width - boxes[1].width)).toBeLessThanOrEqual(1);
      await page.screenshot({ path: `test-results/append-draft-${language}-${palette}.png`, fullPage: true });
      await page.setViewportSize({ width: 390, height: 844 });
      await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)).toBeLessThanOrEqual(1);
      for (const index of [0, 1]) {
        const input = page.locator(`[name="draft[${index}][System.Title]"]`);
        await expect.poll(async () => (await input.boundingBox())?.width ?? 0).toBeGreaterThan(200);
        await expect.poll(async () => {
          const bounds = await input.boundingBox();
          return bounds ? bounds.x + bounds.width : Infinity;
        }).toBeLessThanOrEqual(390);
        const box = await input.boundingBox();
        expect(box.width).toBeGreaterThan(200);
        expect(box.x + box.width).toBeLessThanOrEqual(390);
        console.info(JSON.stringify({ layout: 'append-mobile', language, index, x: box.x, width: box.width, right: box.x + box.width }));
      }
      await page.screenshot({ path: `test-results/append-draft-${language}-mobile.png`, fullPage: true });
      await page.setViewportSize({ width: 1440, height: 1000 });
    }
  } finally {
    try {
      if (linkerContext) await linkerContext.close();
      await preferences('en_GB', 'auror');
    } finally {
      await connection();
      await page.locator('[name="allow_ticket_transfer"]').selectOption(transfer);
      await page.getByRole('button', { name: 'Save', exact: true }).click();
      await expect(page.locator('[name="allow_ticket_transfer"]')).toHaveValue(transfer);
    }
  }
});
