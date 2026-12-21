// SPDX-License-Identifier: GPL-3.0-or-later
// Numeric-only checks for plain native backgrounds; never return page text or form values.
export async function textContrasts(locator) {
  return locator.evaluateAll(elements => elements.map(element => {
    const rgba = value => {
      if (!/^rgba?\(/.test(value)) throw new Error('Unsupported native CSS color');
      return value.match(/[\d.]+/g).map(Number);
    };
    const mix = (foreground, background) => foreground.slice(0, 3)
      .map((value, index) => value * (foreground[3] ?? 1) + background[index] * (1 - (foreground[3] ?? 1)));
    const ancestry = [];
    for (let node = element; node; node = node.parentElement) {
      const style = getComputedStyle(node);
      if (Number(style.opacity) !== 1 || style.backgroundImage !== 'none') {
        throw new Error('Nonplain contrast requires a separate visual assessment');
      }
      ancestry.push(node);
    }
    let background = [255, 255, 255];
    for (const node of ancestry.reverse()) background = mix(rgba(getComputedStyle(node).backgroundColor), background);
    const foreground = mix(rgba(getComputedStyle(element).color), background);
    const luminance = color => color.map(value => {
      const channel = value / 255;
      return channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4;
    }).reduce((sum, value, index) => sum + value * [0.2126, 0.7152, 0.0722][index], 0);
    const fg = luminance(foreground), bg = luminance(background);
    return (Math.max(fg, bg) + 0.05) / (Math.min(fg, bg) + 0.05);
  }));
}
