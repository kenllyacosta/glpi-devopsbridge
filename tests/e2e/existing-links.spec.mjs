// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

const target = '/plugins/devopsbridge/front/links.php';
const origin = 'http://192.168.160.143:8088';
const sameOrigin = { Origin: origin, 'Sec-Fetch-Site': 'same-origin' };
async function login(page, user, password) {
  if (!user || !password) throw new Error('Dedicated QA credentials required');
  await page.goto('/');
  await page.locator('#login_name').fill(user);
  await page.locator('#login_password').fill(password);
  await page.locator('#login_remember').uncheck();
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await expect(page.locator('#login_name')).toHaveCount(0);
}

test('link-only technician previews, shares and locally unlinks an existing parent', async ({ page, browser }) => {
  test.setTimeout(120000);
  test.skip(!process.env.GLPI_QA_LINKER_PASSWORD || !process.env.DEVOPSBRIDGE_LINK_TICKET_ID,
    'An explicitly provisioned link-only disposable fixture is required');
  const ticket = process.env.DEVOPSBRIDGE_LINK_TICKET_ID;
  if (!/^\d+$/.test(ticket) || process.env.DEVOPSBRIDGE_LINK_REMOTE_ID !== '2338') {
    throw new Error('Unexpected authorized sandbox fixture');
  }
  await login(page, process.env.GLPI_QA_ADMIN_USER, process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.goto('/plugins/devopsbridge/front/connections.php?id=8');
  if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
    await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
    await page.getByRole('button', { name: 'Verify', exact: true }).click();
  }
  await expect(page.locator('[name="allow_ticket_transfer"]')).toHaveValue('0');
  await page.getByRole('button', { name: 'Import from Azure DevOps', exact: true }).click();
  await expect(page.getByText('Project metadata imported.', { exact: true })).toBeVisible();
  const context = await browser.newContext({ baseURL: origin });
  const scopedContext = await browser.newContext({ baseURL: origin });
  try {
    const technician = await context.newPage();
    await login(technician, 'devopsbridge-qa-link-20261220', process.env.GLPI_QA_LINKER_PASSWORD);
    const configuration = await technician.goto('/plugins/devopsbridge/front/connections.php?id=8');
    expect(configuration.status()).toBe(403);
    const deniedCreate = await technician.request.post('/plugins/devopsbridge/front/ticket.php', {
      headers: sameOrigin, form: { tickets_id: ticket, connections_id: '8', action: 'add_task' }, maxRedirects: 0,
    });
    expect(deniedCreate.status()).toBe(400);
    await technician.goto(target + '?tickets_id=' + ticket + '&connections_id=8');
    await technician.locator('[name="remote_id"]').fill('2338');
    await technician.getByRole('button', { name: 'Preview existing Work Item', exact: true }).click();
    const preview = technician.locator('[data-devopsbridge-link-preview]');
    await expect(preview).toContainText('2338');
    await expect(preview).toContainText('User Story');
    await expect(preview).not.toContainText('SYNTHETIC TICKET BODY');
    const confirmation = await preview.locator('form').evaluate(form => Object.fromEntries(new FormData(form)));
    const forged = await technician.request.post(target, {
      headers: { Origin: 'https://attacker.invalid', 'Sec-Fetch-Site': 'cross-site' },
      form: { ...confirmation, action: 'confirm_link', confirmed_link: '1' }, maxRedirects: 0,
    });
    expect(forged.status()).toBe(403);
    const beforeApproval = await technician.request.post(target, {
      headers: sameOrigin, form: { ...confirmation, action: 'confirm_link' }, maxRedirects: 0,
    });
    expect(beforeApproval.status()).toBe(400);
    await preview.locator('[name="confirmed_link"]').check();
    await preview.getByRole('button', { name: 'Link existing Work Item', exact: true }).click();
    expect(new URL(technician.url()).searchParams.get('tickets_id')).toBe(ticket);
    const association = technician.locator('[data-devopsbridge-association="8"]');
    await expect(association.getByRole('link', { name: 'User Story #2338', exact: true })).toHaveAttribute('href',
      'https://dev.azure.com/kacosta/f38077f7-8b38-456c-b3f2-1c2fded79c65/_workitems/edit/2338');
    const repeated = await technician.request.post(target, {
      headers: sameOrigin, form: { ...confirmation, action: 'confirm_link', confirmed_link: '1' }, maxRedirects: 0,
    });
    expect(repeated.status()).toBe(400);
    await technician.reload();
    await expect(technician.locator('[name="remote_id"]')).toHaveCount(0);
    await technician.screenshot({ path: 'test-results/existing-story-linked-desktop.png', fullPage: true });
    const unlink = await association.locator('form').evaluate(form => Object.fromEntries(new FormData(form)));
    const stale = await technician.request.post(target, { headers: sameOrigin,
      form: { ...unlink, version: '0', confirmed_unlink: '1', action: 'unlink' }, maxRedirects: 0 });
    expect(stale.status()).toBe(400);
    const scoped = await scopedContext.newPage();
    await login(scoped, process.env.GLPI_QA_SCOPED_USER, process.env.GLPI_QA_SCOPED_PASSWORD);
    const foreignRead = await scoped.goto(target + '?tickets_id=' + ticket + '&connections_id=8');
    expect(foreignRead.status()).toBe(403);
    const foreignWrite = await scoped.request.post(target, { headers: sameOrigin,
      form: { ...unlink, confirmed_unlink: '1', action: 'unlink' }, maxRedirects: 0 });
    expect(foreignWrite.status()).toBe(403);
    await technician.setViewportSize({ width: 390, height: 844 });
    await expect.poll(() => technician.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)).toBeLessThanOrEqual(1);
    await technician.screenshot({ path: 'test-results/existing-story-linked-mobile.png', fullPage: true });
    await association.locator('[name="confirmed_unlink"]').check();
    await association.getByRole('button', { name: 'Unlink Work Item', exact: true }).click();
    await expect(technician.locator('[data-devopsbridge-association="8"]')).toContainText('This association is detached');
    await technician.reload();
    await expect(technician.locator('[name="remote_id"]')).toBeVisible();
    await page.goto('/plugins/devopsbridge/front/connections.php?id=8');
    await expect(page.locator('[name="allow_ticket_transfer"]')).toHaveValue('0');
  } finally {
    await context.close();
    await scopedContext.close();
  }
});

test('existing-story form stays aligned in native themes and translated mobile layouts', async ({ page }) => {
  test.setTimeout(90000);
  test.skip(!process.env.GLPI_QA_ADMIN_PASSWORD || process.env.DEVOPSBRIDGE_LINK_TICKET_ID !== '9',
    'Dedicated disposable ticket and administrator required');
  // GLPI 12 Config::showFormUserPrefs hides Language without native config UPDATE.
  // The separate link-only flow retains its original permissions; do not elevate that profile for visual QA.
  await login(page, process.env.GLPI_QA_ADMIN_USER, process.env.GLPI_QA_ADMIN_PASSWORD);
  async function preferences(language, palette) {
    await page.goto('/front/preference.php?forcetab=' + encodeURIComponent('Config$1'));
    const form = page.locator('form').filter({ has: page.locator('select[name="palette"]') });
    await form.locator('select[name="language"]').selectOption(language, { force: true });
    await form.locator('select[name="palette"]').selectOption(palette, { force: true });
    await form.locator('button[name="update"]').click();
  }
  try {
    for (const [language, palette, heading, button] of [
      ['es_ES', 'auror_dark', 'Asociaciones de Work Items', 'Vista previa del Work Item existente'],
      ['fr_FR', 'auror', 'Associations des Work Items', 'Aperçu du Work Item existant'],
    ]) {
      await preferences(language, palette);
      await page.goto(target + '?tickets_id=9&connections_id=8');
      await expect(page.getByRole('heading', { name: heading, exact: true })).toBeVisible();
      await expect(page.getByRole('button', { name: button, exact: true })).toBeVisible();
      const box = await page.locator('[name="remote_id"]').boundingBox();
      const selection = await page.locator('[data-devopsbridge-links] .select2-selection').first().boundingBox();
      expect(box).not.toBeNull();
      expect(selection).not.toBeNull();
      expect(Math.abs(box.x - selection.x)).toBeLessThanOrEqual(1);
      expect(Math.abs(box.width - selection.width)).toBeLessThanOrEqual(1);
      await page.screenshot({ path: `test-results/existing-story-${language}-${palette}.png`, fullPage: true });
      await page.setViewportSize({ width: 390, height: 844 });
      await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)).toBeLessThanOrEqual(1);
      await expect(page.locator('[name="remote_id"]')).toBeVisible();
      const mobile = await page.locator('[name="remote_id"]').boundingBox();
      expect(mobile.width).toBeGreaterThan(200);
      expect(mobile.x + mobile.width).toBeLessThanOrEqual(390);
      await page.screenshot({ path: `test-results/existing-story-${language}-mobile.png`, fullPage: true });
      await page.setViewportSize({ width: 1440, height: 1000 });
    }
  } finally {
    await preferences('en_GB', 'auror');
  }
});
