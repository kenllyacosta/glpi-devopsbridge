// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

const route = '/plugins/devopsbridge/front/delivery.php';
const origin = 'http://192.168.160.143:8088';
const headers = { Origin: origin, 'Sec-Fetch-Site': 'same-origin' };
function fixture() {
  if (process.env.DEVOPSBRIDGE_DELIVERY_QA !== 'YES') throw new Error('Explicit disposable delivery QA required');
  const ticket = process.env.DEVOPSBRIDGE_DELIVERY_TICKET;
  const connection = process.env.DEVOPSBRIDGE_DELIVERY_CONNECTION;
  if (![ticket, connection].every(value => /^[1-9][0-9]{0,6}$/.test(value ?? ''))) throw new Error('Synthetic fixture IDs required');
  return { tickets_id: ticket, connections_id: connection };
}
async function login(page, kind = 'ADMIN') {
  const user = process.env[`GLPI_QA_${kind}_USER`];
  const password = process.env[`GLPI_QA_${kind}_PASSWORD`];
  if (!user || !password) throw new Error('Authorized QA identity required');
  await page.goto('/');
  await page.locator('#login_name').fill(user);
  await page.locator('#login_password').fill(password);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await page.waitForURL('**/front/central.php');
}
test('delivery view rejects anonymous, missing-right and foreign-entity access', async ({ browser, request }) => {
  const form = fixture();
  const url = route + '?' + new URLSearchParams(form);
  expect([302, 401, 403]).toContain((await request.get(url, { maxRedirects: 0 })).status());
  for (const kind of ['DENIED', 'SCOPED']) {
    const context = await browser.newContext({ baseURL: origin });
    try {
      const page = await context.newPage(); await login(page, kind);
      expect((await page.request.get(url, { maxRedirects: 0 })).status()).toBe(403);
      expect((await page.request.post(route, { headers, form: { ...form, action: 'refresh' }, maxRedirects: 0 })).status()).toBe(403);
      expect((await page.request.post(route, { headers, form: { ...form, action: 'pipeline', pipeline_id: '112', run_id: '3014' }, maxRedirects: 0 })).status()).toBe(403);
    } finally { await context.close(); }
  }
});
test('delivery controls render translated, aligned and responsive without remote reads', async ({ page }) => {
  test.setTimeout(180000);
  const form = fixture(); await login(page);
  async function preferences(language, palette) {
    await page.goto('/front/preference.php?forcetab=' + encodeURIComponent('Config$1'));
    const fields = page.locator('form').filter({ has: page.locator('select[name="palette"]') });
    const previous = { language: await fields.locator('[name="language"]').inputValue(), palette: await fields.locator('[name="palette"]').inputValue() };
    if (language !== undefined) {
      await fields.locator('[name="language"]').selectOption(language, { force: true });
      await fields.locator('[name="palette"]').selectOption(palette, { force: true });
      await fields.locator('button[name="update"]').click();
    }
    return previous;
  }
  const original = await preferences();
  try {
    for (const [language, caption] of [['en_GB', 'Linked Pull Requests'], ['es_ES', 'Pull Requests vinculadas'], ['fr_FR', 'Demandes de tirage liées']]) {
      for (const palette of ['auror', 'auror_dark']) {
        await preferences(language, palette);
        await page.goto(route + '?' + new URLSearchParams(form));
        const content = page.locator('[data-devopsbridge-delivery]');
        await expect(content).toBeVisible();
        await expect(content.getByRole('heading', { name: caption, exact: true })).toBeVisible();
        for (const label of await content.locator('.form-field > label').all()) {
          const id = await label.getAttribute('for');
          expect(await content.locator('[id]').evaluateAll((elements, expected) => elements.some(element => element.id === expected), id)).toBe(true);
        }
        await expect(content.locator('[data-devopsbridge-delivery-report]')).toHaveCount(0);
        for (const width of [1440, 844, 390]) {
          await page.setViewportSize({ width, height: 900 });
          await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1);
          const box = await content.locator('.select2-container').boundingBox();
          expect(box.x).toBeGreaterThanOrEqual(0); expect(box.x + box.width).toBeLessThanOrEqual(width + 1);
          for (const control of await content.locator('[data-devopsbridge-pipeline-form] input[type="number"]').all()) {
            const position = await control.boundingBox();
            expect(position.x).toBeGreaterThanOrEqual(0); expect(position.x + position.width).toBeLessThanOrEqual(width + 1);
          }
        }
      }
    }
    console.info('PASS: 18 delivery language/theme/viewport combinations; GET view only.');
  } finally { await page.setViewportSize({ width: 1440, height: 1000 }); await preferences(original.language, original.palette); }
});
test('delivery input, origin and rate limits fail before provider access', async ({ page }) => {
  const form = fixture(); await login(page);
  expect((await page.request.post(route, { headers: { Origin: 'https://attacker.invalid', 'Sec-Fetch-Site': 'cross-site' },
    form: { ...form, action: 'refresh' }, maxRedirects: 0 })).status()).toBe(403);
  expect((await page.request.get(route + '?tickets_id[]=14&connections_id=16', { maxRedirects: 0 })).status()).toBe(400);
  expect((await page.request.post(route, { headers, form: { ...form, action: 'refresh', padding: 'x'.repeat(17000) }, maxRedirects: 0 })).status()).toBe(413);
  expect((await page.request.put(route, { headers, form, maxRedirects: 0 })).status()).toBe(405);
  for (let index = 0; index < 11; ++index) {
    const response = await page.request.post(route, { headers, form: { ...form, action: 'invalid-action' }, maxRedirects: 0 });
    expect(response.status()).toBe(index < 10 ? 400 : 429);
    if (index === 10) expect(Number(response.headers()['retry-after'])).toBeGreaterThan(0);
  }
});
