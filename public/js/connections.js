// SPDX-License-Identifier: GPL-3.0-or-later
(() => {
  const initialize = () => {
    const form = document.querySelector('form[data-devopsbridge-connection]');
    if (!form) return;
    const method = form.querySelector('[name="auth_type"]');
    const credential = form.querySelector('input[name="credential"]');
    const label = form.querySelector(`label[for="${credential.id}"]`);
    let previousMethod = method.value;
    const refresh = () => {
      const pat = method.value === 'pat';
      // A credential entered for one identity must not be reused for another method.
      if (method.value !== previousMethod) credential.value = '';
      previousMethod = method.value;
      credential.disabled = false;
      credential.readOnly = false;
      if (label) label.textContent = pat ? form.dataset.patLabel : form.dataset.entraLabel;
      for (const name of ['tenant_id', 'client_id']) {
        const field = form.querySelector(`input[name="${name}"]`);
        field.disabled = pat;
        field.required = !pat;
      }
    };
    // GLPI Select2 emits jQuery changes; also support a plain native select.
    method.addEventListener('change', refresh);
    if (window.jQuery) window.jQuery(method).on('change.devopsbridge', refresh);
    refresh();
  };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize, { once: true });
  else initialize();
})();
