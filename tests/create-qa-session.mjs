// SPDX-License-Identifier: GPL-3.0-or-later
// Disposable VM only. Store a real web session privately; never log its value.
import { chromium } from '@playwright/test';
import fs from 'node:fs';

if (process.env.DEVOPSBRIDGE_DISPOSABLE_LAB !== 'YES' || process.env.GLPI_QA_BASE_URL !== 'http://192.168.160.143:8088') {
  throw new Error('Explicit disposable VM binding is required');
}
const browser = await chromium.launch({ headless: true });
try {
  const context = await browser.newContext({ baseURL: process.env.GLPI_QA_BASE_URL });
  const page = await context.newPage();
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await page.waitForURL('**/front/central.php');
  const cookies = await context.cookies();
  const sessions = cookies.filter(cookie => cookie.httpOnly && cookie.expires === -1
    && /^glpi_[a-f0-9]{128}$/.test(cookie.name));
  if (sessions.length !== 1) throw new Error('Exactly one native GLPI session cookie is required');
  fs.writeFileSync('../qa-session.json', JSON.stringify({ name: sessions[0].name, value: sessions[0].value }), { mode: 0o600 });
  console.log('PASS: authenticated QA browser session stored privately.');
  await context.close();
} finally {
  await browser.close();
}
