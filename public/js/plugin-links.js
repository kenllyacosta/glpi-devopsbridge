// SPDX-License-Identifier: GPL-3.0-or-later
// Installed local development plugins have no official Marketplace link metadata yet.
(() => {
  const marketplace = location.pathname.endsWith('/front/marketplace.php');
  const classic = location.pathname.endsWith('/front/plugin.php');
  if (!marketplace && !classic) return;
  const initialize = () => {
    if (document.documentElement.dataset.devopsbridgePluginLinks) return;
    document.documentElement.dataset.devopsbridgePluginLinks = '1';
    const repository = 'https://github.com/kenllyacosta/glpi-devopsbridge';
    const links = [
      ['homepage', 'Homepage', 'ti-home-2', repository],
      ['help', 'Get help', 'ti-bug', repository + '/issues'],
      ['readme', 'Readme', 'ti-book', repository + '/blob/main/README.md'],
      ['changelog', 'Changelog', 'ti-news', repository + '/blob/main/CHANGELOG.md'],
    ];
    const append = (container, definition) => {
      const [key, message, icon, url] = definition;
      const label = __(message);
      const existing = container.querySelector(`[data-devopsbridge-link="${key}"]`);
      if (existing) {
        existing.title = label;
        existing.setAttribute('aria-label', label);
        return;
      }
      // Keep links supplied by the official catalog, even when their destinations differ.
      if (container.querySelector(`[data-devopsbridge-link="${key}"], .${icon}`)) return;
      const anchor = document.createElement('a');
      anchor.href = url;
      anchor.target = '_blank';
      anchor.rel = 'noopener noreferrer';
      anchor.className = 'add_tooltip';
      anchor.title = label;
      anchor.setAttribute('aria-label', label);
      anchor.dataset.devopsbridgeLink = key;
      const symbol = document.createElement('i');
      symbol.className = 'ti ' + icon;
      symbol.setAttribute('aria-hidden', 'true');
      anchor.append(symbol);
      container.append(document.createTextNode(' '), anchor);
    };
    const refresh = () => {
      if (marketplace) {
        for (const container of document.querySelectorAll('.marketplace.installed li.plugin[data-key="devopsbridge"] .links')) {
          for (const definition of links) append(container, definition);
        }
      } else {
        for (const home of document.querySelectorAll(`a[href="${repository}"]`)) {
          const cell = home.closest('td');
          if (!cell || !home.closest('tr')?.textContent.includes('DevOps Bridge')) continue;
          home.dataset.devopsbridgeLink = 'homepage';
          home.title = __(links[0][1]);
          home.setAttribute('aria-label', __(links[0][1]));
          home.rel = 'noopener noreferrer';
          for (const definition of links.slice(1)) append(cell, definition);
        }
      }
    };
    refresh();
    // GLPI loads its gettext catalogs asynchronously after DOM readiness.
    $(document).on('ajaxSuccess.devopsbridgePluginLinks', (_event, _xhr, settings) => {
      if (new URL(settings.url, location.href).pathname.endsWith('/front/locale.php')) refresh();
    });
    new MutationObserver(refresh).observe(document.body, { childList: true, subtree: true });
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize, { once: true });
  else initialize();
})();
