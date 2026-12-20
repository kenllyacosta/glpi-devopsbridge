// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

const configPath = '/front/config.form.php?forcetab=' + encodeURIComponent('GlpiPlugin\\Devopsbridge\\ConfigTab$1');
const pluginConfig = '/plugins/devopsbridge/front/config.php';
const admin = () => ({ username: process.env.GLPI_QA_ADMIN_USER, password: process.env.GLPI_QA_ADMIN_PASSWORD });
const denied = () => ({ username: process.env.GLPI_QA_DENIED_USER, password: process.env.GLPI_QA_DENIED_PASSWORD });

async function login(page, credentials) {
  if (!credentials.username || !credentials.password) throw new Error('Missing environment-supplied QA credentials');
  await page.goto('/');
  await page.locator('#login_name').fill(credentials.username);
  await page.locator('#login_password').fill(credentials.password);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await expect(page.locator('#login_name')).toHaveCount(0);
}

async function openConfig(page) {
  await page.goto(configPath);
  await confirmSensitiveArea(page, admin());
  await expect(page.getByRole('heading', { name: 'DevOps Bridge', exact: true })).toBeVisible();
  await expect(page.locator('input[name="connect_timeout"]')).toBeVisible();
}

async function confirmSensitiveArea(page, credentials) {
  if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
    await page.locator('input[type="password"]').fill(credentials.password);
    await page.getByRole('button', { name: 'Verify', exact: true }).click();
    await expect(page.getByRole('heading', { name: 'Sensitive area', exact: true })).toHaveCount(0);
  }
}

test('anonymous access does not expose plugin configuration', async ({ request }) => {
  const response = await request.get(pluginConfig, { maxRedirects: 0 });
  expect([302, 401, 403]).toContain(response.status());
});

test('native configuration renders aligned controls, stores valid settings and rejects forged writes', async ({ page }) => {
  await login(page, admin());
  await page.goto(pluginConfig);
  await confirmSensitiveArea(page, admin());
  await expect(page.getByRole('heading', { name: 'DevOps Bridge', exact: true })).toBeVisible();
  const names = ['connect_timeout', 'request_timeout', 'response_limit_kib'];
  const boxes = await Promise.all(names.map(name => page.locator(`input[name="${name}"]`).boundingBox()));
  for (const box of boxes) expect(box).not.toBeNull();
  expect(Math.max(...boxes.map(box => box.x)) - Math.min(...boxes.map(box => box.x))).toBeLessThanOrEqual(1);
  expect(Math.max(...boxes.map(box => box.width)) - Math.min(...boxes.map(box => box.width))).toBeLessThanOrEqual(1);
  await expect(page.locator('img[src$="/pics/devopsbridge.svg"]')).toBeVisible();
  await expect.poll(() => page.locator('img[src$="/pics/devopsbridge.svg"]')
    .evaluate(image => image.complete && image.naturalWidth > 0)).toBe(true);
  const logo = await page.request.get('/plugins/devopsbridge/pics/devopsbridge.svg');
  expect(logo.status()).toBe(200);
  expect(logo.headers()['content-type']).toContain('image/svg+xml');
  await page.locator('input[name="connect_timeout"]').fill('12');
  await page.locator('input[name="request_timeout"]').fill('45');
  await page.getByRole('button', { name: 'Save', exact: true }).click();
  await openConfig(page);
  await expect(page.locator('input[name="connect_timeout"]')).toHaveValue('12');
  await expect(page.locator('input[name="request_timeout"]')).toHaveValue('45');
  const form = { config_context: 'plugin:devopsbridge', config_class: 'GlpiPlugin\\Devopsbridge\\ConfigTab',
    update: '1', connect_timeout: '-1', request_timeout: '45', response_limit_kib: '1024' };
  await page.request.post('/front/config.form.php', { form, headers: { Origin: 'http://192.168.160.143:8088', 'Sec-Fetch-Site': 'same-origin' } });
  await openConfig(page);
  await expect(page.locator('input[name="connect_timeout"]')).toHaveValue('12');
  const forged = await page.request.post('/front/config.form.php', {
    form: { ...form, connect_timeout: '7' },
    headers: { Origin: 'https://attacker.invalid', 'Sec-Fetch-Site': 'cross-site' }, maxRedirects: 0,
  });
  expect(forged.status()).toBe(403);
  await openConfig(page);
  await expect(page.locator('input[name="connect_timeout"]')).toHaveValue('12');
  await page.locator('input[name="connect_timeout"]').focus();
  await page.keyboard.press('Tab');
  await expect(page.locator('input[name="request_timeout"]')).toBeFocused();
  await page.keyboard.press('Tab');
  await expect(page.locator('input[name="response_limit_kib"]')).toBeFocused();
  await page.screenshot({ path: 'test-results/configuration-desktop.png', fullPage: true });
});

test('native configuration remains usable on a narrow viewport', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await login(page, admin());
  await openConfig(page);
  for (const name of ['connect_timeout', 'request_timeout', 'response_limit_kib']) {
    const box = await page.locator(`input[name="${name}"]`).boundingBox();
    expect(box).not.toBeNull();
    expect(box.x).toBeGreaterThanOrEqual(0);
    expect(box.x + box.width).toBeLessThanOrEqual(390);
  }
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(390);
  await page.screenshot({ path: 'test-results/configuration-mobile.png', fullPage: true });
  await page.setViewportSize({ width: 844, height: 390 });
  await openConfig(page);
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(844);
  await page.screenshot({ path: 'test-results/configuration-landscape.png', fullPage: true });
});

test('an unprivileged native GLPI profile cannot read or update plugin configuration', async ({ page }) => {
  await login(page, denied());
  const read = await page.request.get(pluginConfig, { maxRedirects: 0 });
  expect(read.status()).toBe(403);
  const write = await page.request.post('/front/config.form.php', {
    form: { update: '1', config_context: 'plugin:devopsbridge', config_class: 'GlpiPlugin\\Devopsbridge\\ConfigTab',
      connect_timeout: '9', request_timeout: '45', response_limit_kib: '1024' },
    headers: { Origin: 'http://192.168.160.143:8088', 'Sec-Fetch-Site': 'same-origin' }, maxRedirects: 0,
  });
  expect(write.status()).toBe(403);
});

test('native dark/light themes and Spanish/French catalogs render without misaligned controls', async ({ page }) => {
  await login(page, admin());
  await openConfig(page);
  async function preferences(language, palette) {
    await page.goto('/front/preference.php?forcetab=' + encodeURIComponent('Config$1'));
    const form = page.locator('form').filter({ has: page.locator('select[name="palette"]') });
    await form.locator('select[name="language"]').selectOption(language, { force: true });
    await form.locator('select[name="palette"]').selectOption(palette, { force: true });
    await form.locator('button[name="update"]').click();
  }
  try {
    await preferences('es_ES', 'auror_dark');
    await page.goto(configPath);
    await expect(page.getByText('Configuración de conectividad', { exact: true })).toBeVisible();
    expect(await page.locator('[data-glpi-theme-dark="1"]').count()).toBeGreaterThan(0);
    await expect(page.getByLabel('Tiempo de conexión (segundos)')).toBeVisible();
    await page.screenshot({ path: 'test-results/configuration-spanish-dark.png', fullPage: true });
    await preferences('fr_FR', 'auror');
    await page.goto(configPath);
    await expect(page.getByText('Paramètres de connectivité', { exact: true })).toBeVisible();
    await expect(page.getByLabel('Délai de connexion (secondes)')).toBeVisible();
    const boxes = await Promise.all(['connect_timeout', 'request_timeout', 'response_limit_kib']
      .map(name => page.locator(`input[name="${name}"]`).boundingBox()));
    expect(Math.max(...boxes.map(box => box.x)) - Math.min(...boxes.map(box => box.x))).toBeLessThanOrEqual(1);
    await page.screenshot({ path: 'test-results/configuration-french-light.png', fullPage: true });
  } finally {
    await preferences('en_GB', 'auror');
  }
});
