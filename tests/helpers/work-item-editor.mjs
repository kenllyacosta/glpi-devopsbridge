// SPDX-License-Identifier: GPL-3.0-or-later
import { expect } from '@playwright/test';

/** Use GLPI's bundled editor; no alternate editor or runtime script is introduced. */
export async function fillNativeText(control, value) {
  if (await control.getAttribute('data-devopsbridge-richtext') === '1') {
    await expect.poll(() => control.evaluate(element => Boolean(window.tinymce?.get(element.id)?.initialized))).toBe(true);
    await control.evaluate((element, content) => {
      const editor = window.tinymce.get(element.id);
      editor.setContent(content);
      editor.save();
      editor.dispatch('change');
    }, value);
  } else {
    await control.fill(value);
  }
}
