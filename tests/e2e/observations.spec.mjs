// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

const origin = 'http://192.168.160.143:8088';
const target = '/plugins/devopsbridge/front/observe.php';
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

test('sync-only technician observes a shared hierarchy without creation or configuration rights', async ({ page, browser }) => {
  test.setTimeout(120000);
  test.skip(!process.env.GLPI_QA_SYNC_PASSWORD || !process.env.DEVOPSBRIDGE_SYNC_TICKET_ID,
    'An explicitly provisioned sync-only disposable fixture is required');
  const ticket = process.env.DEVOPSBRIDGE_SYNC_TICKET_ID;
  if (!/^[1-9]\d*$/.test(ticket)) throw new Error('Invalid synthetic ticket');
  const adminContext = await browser.newContext({ baseURL: origin });
  const admin = await adminContext.newPage();
  await login(admin, process.env.GLPI_QA_ADMIN_USER, process.env.GLPI_QA_ADMIN_PASSWORD);
  await admin.goto('/plugins/devopsbridge/front/connections.php?id=8');
  if (await admin.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
    await admin.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
    await admin.getByRole('button', { name: 'Verify', exact: true }).click();
  }
  const originalSync = await admin.locator('[name="sync_enabled"]').inputValue();
  await expect(admin.locator('[name="allow_ticket_transfer"]')).toHaveValue('0');
  try {
  await admin.locator('[name="sync_enabled"]').selectOption('1');
  await admin.getByRole('button', { name: 'Save', exact: true }).click();
  await admin.getByRole('button', { name: 'Import from Azure DevOps', exact: true }).click();
  await expect(admin.getByText('Project metadata imported.', { exact: true })).toBeVisible();
  await admin.goto(`/plugins/devopsbridge/front/links.php?tickets_id=${ticket}&connections_id=8`);
  const remoteId = admin.locator('[name="remote_id"]');
  if (await remoteId.count()) {
    await remoteId.fill('2338');
    await admin.getByRole('button', { name: 'Preview existing Work Item', exact: true }).click();
    const preview = admin.locator('[data-devopsbridge-link-preview]');
    await expect(preview).toContainText('2338');
    await preview.locator('[name="confirmed_link"]').check();
    await preview.getByRole('button', { name: 'Link existing Work Item', exact: true }).click();
  }
  await expect(admin.getByRole('link', { name: 'User Story #2338', exact: true })).toBeVisible();
  await login(page, 'devopsbridge-qa-sync-20261220', process.env.GLPI_QA_SYNC_PASSWORD);
  const configuration = await page.goto('/plugins/devopsbridge/front/connections.php?id=8');
  expect(configuration.status()).toBe(403);
  await page.goto(`${target}?tickets_id=${ticket}&connections_id=8`);
  const refresh = page.getByRole('button', { name: 'Refresh Work Item status', exact: true });
  await expect(refresh).toBeVisible();
  const form = await refresh.locator('..').evaluate(element => Object.fromEntries(new FormData(element)));
  const crossSite = await page.request.post(target, { headers: { Origin: 'https://attacker.invalid',
    'Sec-Fetch-Site': 'cross-site' }, form: { ...form, action: 'refresh' }, maxRedirects: 0 });
  expect(crossSite.status()).toBe(403);
  const missingToken = { ...form, action: 'refresh' };
  delete missingToken._glpi_csrf_token;
  const noCsrf = await page.request.post(target, { headers: sameOrigin, form: missingToken, maxRedirects: 0 });
  expect(noCsrf.status()).toBe(403);
  await refresh.click();
  expect(new URL(page.url()).pathname).toBe(target);
  const snapshot = page.locator('[data-devopsbridge-observation-snapshot]');
  await expect(snapshot.getByRole('link', { name: 'User Story #2338', exact: true })).toHaveAttribute('href',
    'https://dev.azure.com/kacosta/f38077f7-8b38-456c-b3f2-1c2fded79c65/_workitems/edit/2338');
  await expect(snapshot.locator('[data-observed-child]')).toHaveCount(5);
  for (const id of [2339, 2340, 2345, 2346, 2347]) {
    await expect(snapshot.locator(`[data-observed-child="${id}"]`)).toHaveCount(1);
  }
  await expect(snapshot.locator('[data-observed-progress]')).toContainText('0 / 5');
  await expect(page.getByRole('caption', { name: 'Observation history', exact: true })).toHaveCount(0);
  const beforeReload = await snapshot.innerText();
  await page.reload();
  expect(await snapshot.innerText()).toBe(beforeReload);
  await page.screenshot({ path: 'test-results/observations-sync-only-desktop.png', fullPage: true });
  await page.setViewportSize({ width: 390, height: 844 });
  await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth))
    .toBeLessThanOrEqual(1);
  await page.screenshot({ path: 'test-results/observations-sync-only-mobile.png', fullPage: true });
  const scopedContext = await browser.newContext({ baseURL: origin });
  const viewerContext = await browser.newContext({ baseURL: origin });
  try {
    const scoped = await scopedContext.newPage();
    await login(scoped, process.env.GLPI_QA_SCOPED_USER, process.env.GLPI_QA_SCOPED_PASSWORD);
    const denied = await scoped.goto(`${target}?tickets_id=${ticket}&connections_id=8`);
    expect(denied.status()).toBe(403);
    const foreign = await scoped.request.post(target, { headers: sameOrigin,
      form: { tickets_id: ticket, connections_id: '8', action: 'refresh' }, maxRedirects: 0 });
    expect(foreign.status()).toBe(403);
    const viewer = await viewerContext.newPage();
    await login(viewer, process.env.GLPI_QA_CREATOR_USER, process.env.GLPI_QA_CREATOR_PASSWORD);
    await viewer.goto(`${target}?tickets_id=6&connections_id=8`);
    await expect(viewer.locator('[data-devopsbridge-observation-snapshot]')).toBeVisible();
    await expect(viewer.getByRole('button', { name: 'Refresh Work Item status', exact: true })).toHaveCount(0);
    // A native preference form supplies a valid session CSRF token without enabling ticket transfer.
    await viewer.goto('/front/preference.php');
    const csrf = await viewer.locator('form[method="post"] input[name="_glpi_csrf_token"]').first().inputValue();
    const unauthorizedRefresh = await viewer.request.post(target, { headers: sameOrigin,
      form: { _glpi_csrf_token: csrf, tickets_id: '6', connections_id: '8', action: 'refresh' }, maxRedirects: 0 });
    expect(unauthorizedRefresh.status()).toBe(400);
  } finally {
    await scopedContext.close();
    await viewerContext.close();
  }
  } finally {
    await admin.goto('/plugins/devopsbridge/front/connections.php?id=8');
    await admin.locator('[name="sync_enabled"]').selectOption(originalSync);
    await admin.getByRole('button', { name: 'Save', exact: true }).click();
    await expect(admin.locator('[name="sync_enabled"]')).toHaveValue(originalSync);
    await expect(admin.locator('[name="allow_ticket_transfer"]')).toHaveValue('0');
    await adminContext.close();
  }
});
