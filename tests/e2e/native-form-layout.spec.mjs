// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';
import { textContrasts } from '../helpers/text-contrast.mjs';

test('native form sections, labels, gutters and actions stay usable across themes and translations', async ({ page }) => {
  test.setTimeout(180000);
  test.skip(!process.env.GLPI_QA_ADMIN_PASSWORD, 'Authorized disposable administrator required');
  const ticket = process.env.DEVOPSBRIDGE_LAYOUT_TICKET;
  const connection = process.env.DEVOPSBRIDGE_LAYOUT_CONNECTION;
  if (![ticket, connection].every(value => /^[1-9][0-9]{0,6}$/.test(value ?? ''))) {
    throw new Error('Explicit authorized synthetic ticket and connection required');
  }
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await page.waitForURL('**/front/central.php');
  async function preferences(language, palette) {
    await page.goto('/front/preference.php?forcetab=' + encodeURIComponent('Config$1'));
    const form = page.locator('form').filter({ has: page.locator('select[name="palette"]') });
    const before = { language: await form.locator('[name="language"]').inputValue(),
      palette: await form.locator('[name="palette"]').inputValue() };
    if (language !== undefined) {
      await form.locator('[name="language"]').selectOption(language, { force: true });
      await form.locator('[name="palette"]').selectOption(palette, { force: true });
      await form.locator('button[name="update"]').click();
    }
    return before;
  }
  await page.goto('/plugins/devopsbridge/front/connections.php');
  if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
    await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
    await page.getByRole('button', { name: 'Verify', exact: true }).click();
  }
  const original = await preferences();
  let pagesChecked = 0;
  try {
    for (const language of ['en_GB', 'es_ES', 'fr_FR']) {
      for (const palette of ['auror', 'auror_dark']) {
        await preferences(language, palette);
        for (const [route, marker] of [
          ['/config.php', '[data-devopsbridge-config]'],
          ['/connections.php', '[data-devopsbridge-connections]'],
          ['/templates.php?connections_id=' + connection, '[data-devopsbridge-templates]'],
          ['/ticket.php?tickets_id=' + ticket + '&connections_id=' + connection, '[data-devopsbridge-ticket]'],
          ['/links.php?tickets_id=' + ticket + '&connections_id=' + connection, '[data-devopsbridge-links]'],
          ['/observe.php?tickets_id=' + ticket + '&connections_id=' + connection, '[data-devopsbridge-observations]'],
        ]) {
          await page.setViewportSize({ width: 1440, height: 1000 });
          await page.goto('/plugins/devopsbridge/front' + route);
          const heading = page.locator(marker);
          await expect(heading).toBeVisible();
          const content = marker === '[data-devopsbridge-config]'
            ? page.locator('form').filter({ has: page.locator('[name="connect_timeout"]') }) : heading;
          if (marker === '[data-devopsbridge-config]') await expect(content.locator('[name="connect_timeout"]')).toBeVisible();
          if (marker === '[data-devopsbridge-ticket]' || marker === '[data-devopsbridge-templates]') {
            await expect(content.locator('[data-devopsbridge-fields]').first()).toBeVisible();
            expect(await content.locator('[data-devopsbridge-fields] .form-field').count()).toBeGreaterThan(1);
          }
          const icon = content.locator('img[src$="/pics/devopsbridge.svg"]');
          await expect(icon).toBeVisible();
          await expect.poll(() => icon.evaluate(image => image.complete && image.naturalWidth > 0)).toBe(true);
          await expect(icon).toHaveAttribute('alt', '');
          const groups = content.locator('fieldset > .row, .card-body > .row');
          for (const group of await groups.all()) {
            const boxes = [];
            for (const field of await group.locator(':scope > .form-field').all()) {
              const label = field.locator(':scope > label');
              const container = field.locator(':scope > .field-container');
              if (await label.count()) {
                const id = await label.getAttribute('for');
                expect(id).toBeTruthy();
                const associated = await field.locator('[id]').evaluateAll((elements, expected) =>
                  elements.some(element => element.id === expected), id);
                if (!associated) console.info(JSON.stringify({ language, palette, route,
                  field: await field.getAttribute('data-testid'), labelTarget: id,
                  targetIds: await field.locator('[id]').evaluateAll(elements => elements.map(element => element.id)) }));
                expect(associated).toBe(true);
              }
              if (await container.isVisible()) boxes.push(await container.boundingBox());
            }
            if (boxes.length > 1) {
              expect(Math.max(...boxes.map(box => box.x)) - Math.min(...boxes.map(box => box.x))).toBeLessThanOrEqual(1);
              expect(Math.max(...boxes.map(box => box.width)) - Math.min(...boxes.map(box => box.width))).toBeLessThanOrEqual(1);
            }
          }
          for (const ratio of await textContrasts(content.locator('legend'))) expect(ratio).toBeGreaterThanOrEqual(4.5);
          for (const width of [390, 844]) {
            await page.setViewportSize({ width, height: width === 390 ? 844 : 390 });
            await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - innerWidth)).toBeLessThanOrEqual(1);
            for (const control of await content.locator('input:not([type="hidden"]), .select2-container, .tox-tinymce').all()) {
              if (!await control.isVisible()) continue;
              const box = await control.boundingBox();
              expect(box.x).toBeGreaterThanOrEqual(0);
              expect(box.x + box.width).toBeLessThanOrEqual(width + 1);
            }
          }
          ++pagesChecked;
        }
      }
    }
    console.info(JSON.stringify({ result: 'PASS', pagesChecked, languages: 3, themes: 2, viewports: 3,
      remoteWrites: 0, preferencesRestoredInFinally: true }));
  } finally {
    await page.setViewportSize({ width: 1440, height: 1000 });
    await preferences(original.language, original.palette);
  }
});
