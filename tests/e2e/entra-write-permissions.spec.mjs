// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

test('Entra QA ticket actions enforce native role, entity and origin boundaries', async ({ browser, request }) => {
  test.skip(process.env.DEVOPSBRIDGE_ENTRA_WRITE_QA !== 'YES', 'Explicit sandbox qualification required');
  const ticket = process.env.DEVOPSBRIDGE_ENTRA_QA_UI_TICKET;
  const connection = process.env.DEVOPSBRIDGE_ENTRA_QA_CONNECTION;
  const operation = process.env.DEVOPSBRIDGE_ENTRA_QA_OPERATION;
  if (![ticket, connection, operation].every(value => /^[1-9][0-9]{0,6}$/.test(value ?? ''))) {
    throw new Error('Verified synthetic fixture identifiers required');
  }
  const route = '/plugins/devopsbridge/front/ticket.php';
  const url = route + '?tickets_id=' + ticket + '&connections_id=' + connection;
  expect([302, 401, 403]).toContain((await request.get(url, { maxRedirects: 0 })).status());
  const headers = { Origin: 'http://192.168.160.143:8088', 'Sec-Fetch-Site': 'same-origin' };
  async function login(page, user, password) {
    if (!user || !password) throw new Error('Environment-supplied QA identity required');
    await page.goto('/');
    await page.locator('#login_name').fill(user);
    await page.locator('#login_password').fill(password);
    await page.locator('#login_remember').uncheck();
    await page.locator('button[name="submit"]').click();
    await page.waitForURL('**/front/central.php');
  }
  for (const kind of ['DENIED', 'SCOPED']) {
    const context = await browser.newContext({ baseURL: 'http://192.168.160.143:8088' });
    try {
      const page = await context.newPage();
      await login(page, process.env[`GLPI_QA_${kind}_USER`], process.env[`GLPI_QA_${kind}_PASSWORD`]);
      expect((await page.request.get(url, { maxRedirects: 0 })).status()).toBe(403);
      expect((await page.request.post(route, { headers, maxRedirects: 0, form: {
        tickets_id: ticket, connections_id: connection, action: 'advance', operations_id: operation,
      } })).status()).toBe(403);
      expect((await page.request.post(route, { headers, maxRedirects: 0, form: {
        tickets_id: ticket, connections_id: connection, action: 'preview',
        'draft[0][System.Title]': 'Synthetic denied preview',
        'draft[0][System.Description]': '<p>Synthetic denied preview: no customer data.</p>',
      } })).status()).toBe(403);
    } finally {
      await context.close();
    }
  }
  const context = await browser.newContext({ baseURL: 'http://192.168.160.143:8088' });
  try {
    const page = await context.newPage();
    await login(page, process.env.GLPI_QA_ADMIN_USER, process.env.GLPI_QA_ADMIN_PASSWORD);
    expect((await page.request.post(route, { maxRedirects: 0,
      headers: { Origin: 'https://attacker.invalid', 'Sec-Fetch-Site': 'cross-site' },
      form: { tickets_id: ticket, connections_id: connection, action: 'advance', operations_id: operation },
    })).status()).toBe(403);
  } finally {
    await context.close();
  }
});
