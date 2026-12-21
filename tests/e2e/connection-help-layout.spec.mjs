// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';
import { textContrasts } from '../helpers/text-contrast.mjs';

test('connection routing help is translated, aligned, keyboard accessible and readable in native themes', async ({ page }) => {
  test.setTimeout(120000);
  test.skip(!process.env.GLPI_QA_ADMIN_PASSWORD, 'Authorized disposable administrator required');
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await page.waitForURL('**/front/central.php');
  await page.goto('/plugins/devopsbridge/front/connections.php?id=8');
  if (await page.getByRole('heading', { name: 'Sensitive area', exact: true }).isVisible()) {
    await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
    await page.getByRole('button', { name: 'Verify', exact: true }).click();
  }
  async function preferences(language, palette) {
    await page.goto('/front/preference.php?forcetab=' + encodeURIComponent('Config$1'));
    const form = page.locator('form').filter({ has: page.locator('select[name="palette"]') });
    await form.locator('select[name="language"]').selectOption(language, { force: true });
    await form.locator('select[name="palette"]').selectOption(palette, { force: true });
    await form.locator('button[name="update"]').click();
  }
  try {
    for (const [language, palette, organizationLabel, projectLabel] of [
      ['es_ES', 'auror_dark', 'Organización de Azure DevOps', 'Proyecto de Azure DevOps'],
      ['fr_FR', 'auror', 'Organisation Azure DevOps', 'Projet Azure DevOps'],
    ]) {
      await preferences(language, palette);
      await page.goto('/plugins/devopsbridge/front/connections.php?id=8');
      const form = page.locator('form[data-devopsbridge-connection]');
      await expect(form).toBeVisible();
      const contrasts = await textContrasts(form.locator('p'));
      expect(contrasts.length).toBeGreaterThanOrEqual(4);
      console.info(JSON.stringify({ language, palette, helperContrasts: contrasts }));
      for (const ratio of contrasts) expect(ratio).toBeGreaterThanOrEqual(4.5);
      for (const [name, label] of [['organization', organizationLabel], ['project', projectLabel]]) {
        const input = form.locator(`input[name="${name}"]`);
        const id = await input.getAttribute('id');
        await expect(form.locator('label').filter({ hasText: label })).toHaveCount(1);
        const nativeLabel = form.locator('label').filter({ hasText: label });
        await expect(nativeLabel).toHaveAttribute('for', id);
      }
      const boxes = await Promise.all(['name', 'organization', 'project', 'team'].map(name => form.locator(`[name="${name}"]`).boundingBox()));
      expect(boxes.every(Boolean)).toBe(true);
      expect(Math.max(...boxes.map(box => box.x)) - Math.min(...boxes.map(box => box.x))).toBeLessThanOrEqual(1);
      expect(Math.max(...boxes.map(box => box.width)) - Math.min(...boxes.map(box => box.width))).toBeLessThanOrEqual(1);
      const helpers = form.locator('.form-help');
      expect(await helpers.count()).toBeGreaterThanOrEqual(2);
      await helpers.first().focus();
      await expect(helpers.first()).toBeFocused();
      await expect(helpers.first()).toHaveAttribute('aria-label', /https:\/\/dev\.azure\.com/);
      await expect(page.getByRole('tooltip')).toBeVisible();
      await page.setViewportSize({ width: 390, height: 844 });
      await form.locator('input[name="organization"]').focus();
      await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)).toBeLessThanOrEqual(1);
      for (const name of ['organization', 'project']) {
        const box = await form.locator(`input[name="${name}"]`).boundingBox();
        expect(box.x).toBeGreaterThanOrEqual(0);
        expect(box.x + box.width).toBeLessThanOrEqual(390);
      }
      await page.setViewportSize({ width: 1440, height: 1000 });
      await page.goto('/plugins/devopsbridge/front/config.php');
      const configForm = page.locator('form').filter({ has: page.locator('input[name="connect_timeout"]') });
      const configContrasts = await textContrasts(configForm.locator('p'));
      expect(configContrasts.length).toBeGreaterThanOrEqual(2);
      console.info(JSON.stringify({ language, palette, configContrasts }));
      for (const ratio of configContrasts) expect(ratio).toBeGreaterThanOrEqual(4.5);
    }
  } finally {
    await page.setViewportSize({ width: 1440, height: 1000 });
    await preferences('en_GB', 'auror');
  }
});
