// SPDX-License-Identifier: GPL-3.0-or-later
import fs from 'node:fs';
import { test, expect } from '@playwright/test';

test('release readback obtains one genuine session for the independent CLI check', async ({ page, context }) => {
  test.skip(process.env.DEVOPSBRIDGE_RELEASE_READBACK !== 'YES', 'Explicit lab release readback required');
  const target = '/var/tmp/devopsbridge-qa-session.json';
  if (fs.existsSync(target)) throw new Error('Prior QA session requires cleanup before another readback');
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await page.waitForURL('**/front/central.php');
  const cookies = (await context.cookies()).filter(cookie => cookie.httpOnly && cookie.expires === -1
    && /^glpi_[a-f0-9]{128}$/.test(cookie.name));
  expect(cookies).toHaveLength(1);
  fs.writeFileSync(target, JSON.stringify({name: cookies[0].name, value: cookies[0].value}), {mode: 0o600, flag: 'wx'});
});
