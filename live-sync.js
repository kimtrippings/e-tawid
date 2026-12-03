(() => {
  if (window.__etawidLiveSyncRunning) return;
  window.__etawidLiveSyncRunning = true;
  const endpoint = new URL('sync-state.php', window.location.href);
  endpoint.search = '';
  let knownRevision = '';
  let requestActive = false;
  let refreshPending = false;
  const initialValues = new WeakMap();
  const editableSelector = 'input:not([type="hidden"]):not([type="submit"]):not([type="button"]):not([type="reset"]), select, textarea';

  function controlValue(control) {
    if (control instanceof HTMLInputElement && ['checkbox', 'radio'].includes(control.type)) return `${control.checked}:${control.value}`;
    return control.value;
  }

  function rememberControls(root = document) {
    root.querySelectorAll?.(editableSelector).forEach(control => {
      if (!initialValues.has(control)) initialValues.set(control, controlValue(control));
    });
  }

  function hasUnsavedEdits() {
    let changed = false;
    document.querySelectorAll(editableSelector).forEach(control => {
      if (!initialValues.has(control)) initialValues.set(control, controlValue(control));
      if (initialValues.get(control) !== controlValue(control)) changed = true;
    });
    return changed;
  }

  function canRefreshSafely() {
    const active = document.activeElement;
    const editing = active?.matches?.(editableSelector) || active?.isContentEditable;
    const openDialog = [...document.querySelectorAll('dialog')].some(dialog => dialog.open);
    return !editing && !openDialog && !hasUnsavedEdits();
  }

  function refreshIfSafe() {
    if (refreshPending && canRefreshSafely()) window.location.reload();
  }

  async function pollRevision() {
    if (requestActive || document.visibilityState !== 'visible') return;
    requestActive = true;
    try {
      const response = await fetch(endpoint, { cache: 'no-store', credentials: 'same-origin', headers: { Accept: 'application/json' } });
      if (!response.ok) return;
      const data = await response.json();
      if (typeof data.revision !== 'string') return;
      if (!knownRevision) knownRevision = data.revision;
      else if (data.revision !== knownRevision) {
        knownRevision = data.revision;
        refreshPending = true;
        refreshIfSafe();
      }
    } catch (_) {
      // Retry on the next poll without interrupting the current page.
    } finally {
      requestActive = false;
    }
  }

  rememberControls();
  document.addEventListener('focusout', () => window.setTimeout(refreshIfSafe, 0));
  document.addEventListener('input', refreshIfSafe);
  document.addEventListener('change', refreshIfSafe);
  document.addEventListener('visibilitychange', () => {
    if (document.visibilityState === 'visible') {
      pollRevision();
      refreshIfSafe();
    }
  });
  pollRevision();
  window.setInterval(pollRevision, 8000);
})();
