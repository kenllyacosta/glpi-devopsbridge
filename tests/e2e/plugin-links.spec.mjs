// SPDX-License-Identifier: GPL-3.0-or-later
import { test, expect } from '@playwright/test';

const repository = 'https://github.com/kenllyacosta/glpi-devopsbridge';
const destinations = [repository, repository + '/issues', repository + '/blob/main/README.md', repository + '/blob/main/CHANGELOG.md'];

test('installed plugin listings expose four localized project links without changing other cards', async ({ page }) => {
  test.setTimeout(120000);
  await page.goto('/');
  await page.locator('#login_name').fill(process.env.GLPI_QA_ADMIN_USER);
  await page.locator('#login_password').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
  await page.locator('#login_remember').uncheck();
  await page.locator('button[name="submit"]').click();
  await page.waitForURL('**/front/central.php');
  // Complete GLPI's native sensitive-area reauthentication before changing language.
  await page.goto('/front/plugin.php');
  if (await page.locator('input[type="password"]').isVisible()) {
    await page.locator('input[type="password"]').fill(process.env.GLPI_QA_ADMIN_PASSWORD);
    await page.locator('button[type="submit"]').click();
  }
  async function preferences(language, palette) {
    await page.goto('/front/preference.php?forcetab=' + encodeURIComponent('Config$1'));
    const form = page.locator('form').filter({ has: page.locator('[name="palette"]') });
    const previous = { language: await form.locator('[name="language"]').inputValue(), palette: await form.locator('[name="palette"]').inputValue() };
    if (language !== undefined) {
      await form.locator('[name="language"]').selectOption(language, { force: true });
      await form.locator('[name="palette"]').selectOption(palette, { force: true });
      await form.locator('button[name="update"]').click();
    }
    return previous;
  }
  const previous = await preferences();
  try {
    for (const [language, palette] of [['en_GB', 'auror'], ['es_ES', 'auror_dark'], ['fr_FR', 'auror']]) {
      await preferences(language, palette);
      await page.goto('/front/plugin.php');
      const home = page.locator(`td a[href="${repository}"]`).first();
      await expect(home).toBeVisible();
      const cell = home.locator('xpath=ancestor::td[1]');
      for (const url of destinations) await expect(cell.locator(`a[href="${url}"]`)).toHaveCount(1);
      const labels = await page.evaluate(() => ['Homepage', 'Get help', 'Readme', 'Changelog'].map(label => __(label)));
      for (const [index, url] of destinations.entries()) {
        const anchor = cell.locator(`a[href="${url}"]`);
        await expect(anchor).toHaveAttribute('title', labels[index]);
        await expect(anchor).toHaveAttribute('aria-label', labels[index]);
        await expect(anchor).toHaveAttribute('rel', /noopener/);
      }
      await page.goto('/front/marketplace.php?forcetab=' + encodeURIComponent('Glpi\\Marketplace\\View$0'));
      const card = page.locator('.marketplace.installed li.plugin[data-key="devopsbridge"]');
      await expect(card).toBeVisible();
      for (const url of destinations) await expect(card.locator(`.links a[href="${url}"]`)).toHaveCount(1);
      for (const [index, url] of destinations.entries()) {
        await expect(card.locator(`a[href="${url}"]`)).toHaveAttribute('aria-label', labels[index]);
      }
      // Re-evaluate the exact installed script; initialization and observers must remain idempotent.
      await page.addScriptTag({ url: '/plugins/devopsbridge/js/plugin-links.js' });
      await expect(card.locator('.links a')).toHaveCount(4);
      // Synthetic DOM fixture only: verify Ajax replacement and preserve future catalog destinations.
      await page.evaluate(() => {
        const card = document.querySelector('.marketplace.installed li.plugin[data-key="devopsbridge"]');
        const replacement = card.cloneNode(true);
        replacement.querySelector('.links').replaceChildren();
        const official = document.createElement('a');
        official.href = 'https://example.invalid/official-help';
        const icon = document.createElement('i'); icon.className = 'ti ti-bug'; official.append(icon);
        replacement.querySelector('.links').append(official);
        card.replaceWith(replacement);
        const other = replacement.cloneNode(true); other.dataset.key = 'synthetic-other-plugin';
        other.querySelector('.links').replaceChildren(); replacement.after(other);
      });
      await expect(card.locator('.links a')).toHaveCount(4);
      await expect(card.locator('.links a[href="https://example.invalid/official-help"]')).toHaveCount(1);
      await expect(page.locator('[data-key="synthetic-other-plugin"] .links a')).toHaveCount(0);
      await page.setViewportSize({ width: 390, height: 844 });
      const links = card.locator('.links');
      const box = await links.boundingBox();
      expect(box.x).toBeGreaterThanOrEqual(0);
      expect(box.x + box.width).toBeLessThanOrEqual(391);
      await page.setViewportSize({ width: 1440, height: 1000 });
    }
  } finally {
    await preferences(previous.language, previous.palette);
  }
});
