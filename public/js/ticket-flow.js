// SPDX-License-Identifier: GPL-3.0-or-later
(() => {
  const initialized = new WeakSet();
  const controllers = new Set();
  const initialize = root => {
    if (initialized.has(root) || !root.dataset.flowEndpoint) return;
    initialized.add(root);
    const labels = JSON.parse(root.dataset.flowLabels);
    const endpoint = new URL(root.dataset.flowEndpoint, location.origin);
    if (endpoint.origin !== location.origin) return;
    const draft = root.querySelector('[data-flow-draft]');
    const status = root.querySelector('[data-flow-draft-status]');
    let dirty = false, saving = null, timer, editorTimer, leaving = false, lastSaved, revision = draft?.dataset.draftRevision ?? '0';
    const controller = { root, unsaved: () => !leaving && (dirty || Boolean(saving)),
      cleanup: () => { clearTimeout(timer); clearTimeout(editorTimer); } };
    controllers.add(controller);
    const message = value => { if (status) status.textContent = value; };
    const request = async (action, values = {}, connection = root.dataset.flowConnection) => {
      const body = new URLSearchParams({ action, tickets_id: root.dataset.flowTicket, connections_id: connection,
        batch_mode: root.dataset.flowMode, ...values });
      const draftRequest = ['save_draft', 'discard_draft'].includes(action);
      const abort = draftRequest ? new AbortController() : null;
      const deadline = abort ? setTimeout(() => abort.abort(), 20000) : null;
      try {
        const response = await fetch(endpoint, { method: 'POST', credentials: 'same-origin', cache: 'no-store',
          headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
          body, ...(abort ? { signal: abort.signal } : {}) });
        if (response.status === 429) throw new Error(labels.rate);
        if (response.status === 413) throw new Error(labels.large);
        if (response.redirected || !response.headers.get('content-type')?.includes('application/json')) throw new Error(labels.network);
        let result;
        try { result = await response.json(); } catch { throw new Error(labels.network); }
        if (!response.ok || result.ok !== true) throw new Error(result.message || labels.network);
        return result;
      } catch (error) {
        if (abort?.signal.aborted) throw new Error(labels.save_failed);
        throw error;
      } finally { if (deadline !== null) clearTimeout(deadline); }
    };
    const serialize = () => {
      draft.querySelectorAll('textarea[data-devopsbridge-richtext]').forEach(element => window.tinymce?.get(element.id)?.save());
      const rows = [];
      for (const [name, value] of new FormData(draft)) {
        const match = /^draft\[(\d+)\]\[([A-Za-z][A-Za-z0-9_.]*)\]$/.exec(name);
        if (!match || typeof value !== 'string') continue;
        const index = Number(match[1]);
        if (index > 50) throw new Error(labels.save_failed);
        rows[index] ??= {};
        rows[index][match[2]] = value;
      }
      return JSON.stringify(rows);
    };
    const flush = async () => {
      if (!draft) return true;
      clearTimeout(timer);
      if (saving && !await saving) return false;
      for (let attempt = 0; dirty && attempt < 3; attempt++) {
        const snapshot = serialize();
        if (snapshot === lastSaved) { dirty = false; break; }
        message(labels.saving);
        saving = (async () => {
          try {
            const result = await request('save_draft', { rows: snapshot, revision });
            revision = result.revision;
            draft.querySelector('[name="draft_revision"]').value = String(revision);
            lastSaved = snapshot;
            dirty = serialize() !== lastSaved;
            message(dirty ? labels.saving : labels.saved);
            return true;
          } catch (error) {
            dirty = true;
            message(error.message || labels.save_failed);
            return false;
          }
        })();
        const success = await saving;
        saving = null;
        if (!success) return false;
      }
      if (dirty && root.isConnected) timer = setTimeout(flush, 1500);
      return !dirty;
    };
    const mark = () => {
      if (leaving || !root.isConnected || serialize() === lastSaved) return;
      dirty = true;
      clearTimeout(timer);
      timer = setTimeout(flush, 1500);
      const confirm = root.querySelector('[data-flow-confirm] button[type="submit"]');
      if (confirm) {
        confirm.disabled = true;
        root.querySelector('[data-flow-preview-status]').textContent = labels.changed;
      }
    };
    const setError = (wrapper, value) => {
      const error = wrapper.querySelector('[data-flow-field-error]');
      if (!error) return;
      error.textContent = value;
      error.hidden = !value;
      const input = draft.elements.namedItem(wrapper.dataset.flowField);
      if (input instanceof HTMLElement) {
        input.setAttribute('aria-invalid', value ? 'true' : 'false');
        input.classList.toggle('is-invalid', Boolean(value));
      }
    };
    const validate = () => {
      let first = null;
      for (const wrapper of draft.querySelectorAll('[data-flow-field]')) {
        const input = draft.elements.namedItem(wrapper.dataset.flowField);
        if (!input || wrapper.dataset.flowRequired !== '1') continue;
        const editor = window.tinymce?.get(input.id);
        const value = editor ? editor.getContent({ format: 'text' }) : input.value;
        const empty = !value.replace(/[\s\u00a0\u200b]/gu, '');
        setError(wrapper, empty ? labels.required : '');
        if (empty && !first) first = { input, editor };
      }
      if (first) { first.editor ? first.editor.focus() : first.input.focus(); return false; }
      return true;
    };
    if (draft) {
      lastSaved = serialize();
      const edit = event => {
        mark();
        const wrapper = event.target.closest?.('[data-flow-field]');
        if (wrapper) setError(wrapper, '');
      };
      draft.addEventListener('input', edit);
      draft.addEventListener('change', edit);
      draft.addEventListener('invalid', event => {
        const wrapper = event.target.closest('[data-flow-field]');
        if (wrapper) setError(wrapper, event.target.validationMessage || labels.required);
      }, true);
      const bindEditor = editor => {
        const element = document.getElementById(editor.id);
        if (element && draft.contains(element) && !element.dataset.flowEditorBound) {
          element.dataset.flowEditorBound = '1';
          editor.on('input change undo redo', mark);
        }
      };
      let editorAttempts = 0;
      const attachEditors = () => {
        const elements = [...draft.querySelectorAll('textarea[data-devopsbridge-richtext]')];
        elements.forEach(element => { const editor = window.tinymce?.get(element.id); if (editor) bindEditor(editor); });
        if (root.isConnected && elements.some(element => !element.dataset.flowEditorBound) && ++editorAttempts < 80) {
          editorTimer = setTimeout(attachEditors, 250);
        }
      };
      attachEditors();
      root.querySelector('[data-flow-save]')?.addEventListener('click', () => {
        if (revision !== '0' && !dirty && serialize() === lastSaved) { message(labels.saved); return; }
        mark(); dirty = true; lastSaved = null; flush();
      });
      root.querySelector('[data-flow-discard]')?.addEventListener('click', async () => {
        if (!window.confirm(labels.discard)) return;
        clearTimeout(timer);
        if (saving) await saving;
        try {
          await request('discard_draft', { revision });
          dirty = false; leaving = true; location.reload();
        } catch (error) { message(error.message || labels.save_failed); }
      });
      let submitting = false, pendingSubmit = false;
      draft.addEventListener('submit', async event => {
        if (submitting) return;
        event.preventDefault();
        // Native validators and submit-once handlers must see only the final submission.
        event.stopImmediatePropagation();
        if (pendingSubmit) return;
        if (event.submitter?.value === 'preview' && !validate()) return;
        pendingSubmit = true;
        root.inert = true; root.setAttribute('aria-busy', 'true');
        root.querySelectorAll('[data-flow-confirm] input, [data-flow-confirm] button').forEach(element => { element.disabled = true; });
        try {
          if (!await flush()) return;
          // Even an already-saved draft must leave the cancelled submit dispatch before resubmitting.
          await new Promise(resolve => setTimeout(resolve, 0));
          root.inert = false;
          submitting = true; leaving = true;
          draft.requestSubmit(event.submitter);
        } catch {
          message(labels.save_failed);
        } finally {
          // requestSubmit may be cancelled by native validation or the user staying on the page.
          submitting = false; pendingSubmit = false; leaving = false;
          root.inert = false; root.removeAttribute('aria-busy');
        }
      });
      const connectionForm = root.querySelector('[data-flow-connection-form]');
      let switching = false;
      connectionForm?.addEventListener('submit', async event => {
        if (switching) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        root.inert = true; root.setAttribute('aria-busy', 'true');
        try {
          if (!await flush()) return;
          await new Promise(resolve => setTimeout(resolve, 0));
          switching = true; leaving = true;
          root.inert = false;
          connectionForm.requestSubmit(event.submitter);
        } catch {
          message(labels.save_failed);
        } finally {
          switching = false; leaving = false;
          root.inert = false; root.removeAttribute('aria-busy');
        }
      });
      root.querySelector('[data-flow-edit]')?.addEventListener('click', () => {
        draft.scrollIntoView({ behavior: 'smooth', block: 'start' });
        draft.querySelector('input:not([type="hidden"]), textarea, select')?.focus();
      });
    }
    for (const panel of root.querySelectorAll('[data-devopsbridge-operation]')) {
      const id = panel.dataset.devopsbridgeOperation;
      const connection = panel.dataset.flowOperationConnection;
      const start = panel.querySelector('[data-flow-start]'), pause = panel.querySelector('[data-flow-pause]');
      const notice = panel.querySelector('[data-flow-operation-status]');
      let active = false;
      const paint = result => {
        const progress = result.progress;
        panel.querySelector('[data-flow-progress-text]').textContent = `${progress.completed} / ${progress.total}`;
        const bar = panel.querySelector('[role="progressbar"]');
        bar.style.width = `${progress.percent}%`;
        bar.setAttribute('aria-valuenow', String(progress.percent));
        for (const node of result.nodes) {
          const row = panel.querySelector(`[data-flow-node="${Number(node.id)}"]`);
          if (!row) continue;
          row.querySelector('[data-flow-state]').textContent = node.state_label;
          row.querySelector('[data-flow-error]').textContent = node.last_code || '';
          const cell = row.querySelector('[data-flow-remote]');
          cell.textContent = node.remote_id > 0 ? String(node.remote_id) : '—';
          if (node.url) {
            const url = new URL(node.url);
            if (url.protocol === 'https:' && url.hostname === 'dev.azure.com') {
              const link = document.createElement('a');
              link.href = url.href; link.target = '_blank'; link.rel = 'noopener noreferrer';
              link.textContent = String(node.remote_id); cell.replaceChildren(link);
            }
          }
        }
        if (progress.finished) {
          notice.textContent = labels.finished;
          if (start) start.hidden = true;
          panel.querySelector('[data-flow-completed-link]')?.removeAttribute('hidden');
        } else if (progress.uncertain) notice.textContent = labels.uncertain;
        else if (progress.blocked) notice.textContent = labels.blocked;
        return progress;
      };
      const run = async enroll => {
        if (active) return;
        active = true;
        if (start) start.disabled = true;
        if (pause) pause.hidden = false;
        notice.textContent = labels.running;
        try {
          if (enroll) paint(await request('start', { operations_id: id }, connection));
          while (active && root.isConnected && panel.isConnected) {
            const result = await request('step', { operations_id: id }, connection);
            const progress = paint(result);
            if (progress.finished || progress.uncertain || progress.blocked) break;
            if (result.step !== 'completed') { notice.textContent = labels.paused; break; }
          }
        } catch (error) { notice.textContent = error.message || labels.network; }
        finally {
          active = false;
          if (start) start.disabled = false;
          if (pause) pause.hidden = true;
        }
      };
      start?.addEventListener('click', () => run(true));
      pause?.addEventListener('click', async () => {
        active = false;
        notice.textContent = labels.paused;
        try { await request('pause', { operations_id: id }, connection); }
        catch (error) { notice.textContent = error.message || labels.network; }
      });
      panel.querySelectorAll('button[value="advance"]').forEach(button => { button.hidden = true; });
      if (panel.dataset.flowAutorun === '1') run(false);
    }
  };
  const scan = () => {
    for (const controller of controllers) {
      if (!controller.root.isConnected) { controller.cleanup(); controllers.delete(controller); }
    }
    document.querySelectorAll('[data-devopsbridge-ticket]').forEach(initialize);
  };
  window.addEventListener('beforeunload', event => {
    if ([...controllers].some(controller => controller.root.isConnected && controller.unsaved())) {
      event.preventDefault(); event.returnValue = '';
    }
  });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', scan, { once: true });
  else scan();
  new MutationObserver(scan).observe(document.documentElement, { childList: true, subtree: true });
})();
