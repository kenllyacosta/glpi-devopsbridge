// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

test('retained observations use native aligned fields in Spanish dark and French light themes', async ({ page }) => {
  test.setTimeout(120000);
  test.skip(!process.env.GLPI_QA_ADMIN_PASSWORD || !process.env.DEVOPSBRIDGE_SYNC_TICKET_ID,
    'Previously qualified disposable observation fixture required');
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  await expect(page.locator('#login_name')).toHaveCount(0);
  async function preferences(language, palette) {
    await page.goto('/front/preference.php?forcetab=' + encodeURIComponent('Config$1'));
    const form = page.locator('form').filter({ has: page.locator('select[name="palette"]') });
    await form.locator('select[name="language"]').selectOption(language, { force: true });
    await form.locator('select[name="palette"]').selectOption(palette, { force: true });
    await form.locator('button[name="update"]').click();
  }
  try {
    for (const [language, palette, heading] of [
      ['es_ES', 'auror_dark', 'Estado de Work Items en Azure'],
      ['fr_FR', 'auror', 'État des Work Items Azure'],
    ]) {
      await preferences(language, palette);
      await page.goto('/plugins/devopsbridge/front/observe.php?tickets_id='
        + process.env.DEVOPSBRIDGE_SYNC_TICKET_ID + '&connections_id=8');
      await expect(page.getByRole('heading', { name: heading, exact: true })).toBeVisible();
      const snapshot = page.locator('[data-devopsbridge-observation-snapshot]');
      await expect(snapshot.locator('[data-observed-child]')).toHaveCount(5);
      const values = await snapshot.locator('dl > dd').all();
      const boxes = await Promise.all(values.map(value => value.boundingBox()));
      for (const box of boxes) expect(box).not.toBeNull();
      expect(Math.max(...boxes.map(box => box.x)) - Math.min(...boxes.map(box => box.x))).toBeLessThanOrEqual(1);
      expect(Math.max(...boxes.map(box => box.width)) - Math.min(...boxes.map(box => box.width))).toBeLessThanOrEqual(1);
      await page.screenshot({ path: `test-results/observation-${language}-${palette}.png`, fullPage: true });
      await page.setViewportSize({ width: 390, height: 844 });
      await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth))
        .toBeLessThanOrEqual(1);
      const dropdown = page.locator('select[name="connections_id"] + .select2');
      await expect.poll(async () => (await dropdown.boundingBox())?.width ?? 0).toBeGreaterThan(200);
      const box = await dropdown.boundingBox();
      expect(box.x).toBeGreaterThanOrEqual(0);
      expect(box.x + box.width).toBeLessThanOrEqual(390);
      const table = snapshot.locator('.table-responsive');
      expect(await table.evaluate(element => element.scrollWidth > element.clientWidth)).toBe(true);
      const titleCell = snapshot.locator('[data-observed-child="2339"] td').nth(1);
      expect(await titleCell.evaluate(element => getComputedStyle(element).whiteSpace)).toBe('nowrap');
      expect((await titleCell.boundingBox()).height).toBeLessThan(70);
      await expect(snapshot.locator('caption')).toHaveClass('text-body');
      const contrasts = await page.locator('[data-devopsbridge-observations] caption').evaluateAll(elements => elements.map(element => {
        const rgba = value => {
          if (!/^rgba?\(/.test(value)) throw new Error('Unsupported native CSS color');
          return value.match(/[\d.]+/g).map(Number);
        };
        const mix = (foreground, background) => foreground.slice(0, 3)
          .map((value, index) => value * (foreground[3] ?? 1) + background[index] * (1 - (foreground[3] ?? 1)));
        const ancestry = [];
        for (let node = element; node; node = node.parentElement) ancestry.push(node);
        let background = [255, 255, 255];
        for (const node of ancestry.reverse()) background = mix(rgba(getComputedStyle(node).backgroundColor), background);
        const foreground = mix(rgba(getComputedStyle(element).color), background);
        const luminance = color => color.map(value => {
          value /= 255;
          return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
        }).reduce((sum, value, index) => sum + value * [0.2126, 0.7152, 0.0722][index], 0);
        const first = luminance(foreground);
        const second = luminance(background);
        return (Math.max(first, second) + 0.05) / (Math.min(first, second) + 0.05);
      }));
      expect(contrasts).toHaveLength(2);
      for (const ratio of contrasts) expect(ratio).toBeGreaterThanOrEqual(4.5);
      console.info(JSON.stringify({ palette, captionContrast: contrasts }));
      await page.screenshot({ path: `test-results/observation-${language}-mobile.png`, fullPage: true });
      await page.setViewportSize({ width: 1440, height: 1000 });
    }
  } finally {
    await preferences('en_GB', 'auror');
  }
});
