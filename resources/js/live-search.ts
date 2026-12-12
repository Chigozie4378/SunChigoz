/** Debounced full-catalogue search. Keep input/focus and replace only the authorized results. */
export function searchUrl(form: HTMLFormElement): URL {
  const url = new URL(form.action, form.ownerDocument.location.href);
  url.search = '';
  for (const [key, value] of new FormData(form)) {
    if (typeof value === 'string' && value.trim() !== '' && key !== 'page') {
      url.searchParams.append(key, value);
    }
  }
  return url;
}

export function mountLiveSearch(form: HTMLFormElement) {
  const doc = form.ownerDocument;
  const targetId = form.dataset.sczLiveSearch ?? '';
  const target = doc.getElementById(targetId);
  const status = form.querySelector<HTMLElement>('[data-scz-search-status]');
  if (!target || !status) return;
  let timer: ReturnType<typeof setTimeout> | undefined;
  let pending: AbortController | undefined;
  let revision = 0;
  const schedule = (delay: number) => {
    const version = ++revision;
    clearTimeout(timer);
    pending?.abort();
    status.textContent = 'Searching…';
    target.setAttribute('aria-busy', 'true');
    timer = setTimeout(async () => {
      const controller = new AbortController();
      pending = controller;
      const url = searchUrl(form);
      try {
        if (url.origin !== doc.location.origin) throw new Error('Invalid search destination');
        const response = await fetch(url, {
          credentials: 'same-origin',
          redirect: 'error',
          cache: 'no-store',
          signal: controller.signal,
          headers: { Accept: 'text/html' },
        });
        if (!response.ok) throw new Error('Search unavailable');
        const next = new DOMParser().parseFromString(await response.text(), 'text/html');
        const result = next.getElementById(targetId);
        if (version !== revision) return;
        if (!result) throw new Error('Invalid search response');
        target.replaceChildren(...Array.from(result.childNodes));
        doc.defaultView?.history.replaceState(null, '', url);
        status.textContent = '';
      } catch {
        if (version === revision) status.textContent = 'Search unavailable. Reload or sign in again.';
      } finally {
        if (version === revision) target.removeAttribute('aria-busy');
      }
    }, delay);
  };
  form.addEventListener('input', () => schedule(350));
  form.addEventListener('change', (event) => {
    if (event.target instanceof HTMLSelectElement) schedule(0);
  });
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    schedule(0);
  });
}

/** Hidden panels stay enabled: all values submit together and invalid fields reveal their section. */
export function mountProductSections(form: HTMLFormElement) {
  const nav = form.querySelector<HTMLElement>('[data-scz-form-nav]');
  const panels = Array.from(form.querySelectorAll<HTMLElement>('[data-scz-step]'));
  const buttons = Array.from(form.querySelectorAll<HTMLButtonElement>('[data-scz-show-step]'));
  if (!nav || !panels.length) return;
  const show = (step: string) => {
    if (!panels.some((panel) => panel.dataset.sczStep === step)) return;
    for (const panel of panels) panel.hidden = panel.dataset.sczStep !== step;
    for (const button of buttons) {
      button.setAttribute('aria-pressed', String(button.dataset.sczShowStep === step));
    }
  };
  for (const button of buttons) {
    button.addEventListener('click', () => show(button.dataset.sczShowStep ?? ''));
  }
  let invalidPanel = false;
  form.addEventListener(
    'invalid',
    (event) => {
      if (invalidPanel || !(event.target instanceof HTMLElement)) return;
      const panel = event.target.closest<HTMLElement>('[data-scz-step]');
      if (panel) {
        invalidPanel = true;
        show(panel.dataset.sczStep ?? '');
        queueMicrotask(() => {
          invalidPanel = false;
        });
      }
    },
    true,
  );
  const category = form.querySelector<HTMLSelectElement>('select[name="category"]');
  const groups = Array.from(form.querySelectorAll<HTMLElement>('[data-scz-attribute-kind]'));
  const refreshAttributes = () => {
    const kind = category?.selectedOptions[0]?.dataset.categoryKind ?? '';
    for (const group of groups) {
      group.hidden = group.dataset.sczAttributeKind !== kind;
      // Exclude hidden unrelated technical attributes. Do not alter values if the user switches back.
      for (const field of group.querySelectorAll<HTMLInputElement>('input')) field.disabled = group.hidden;
    }
  };
  category?.addEventListener('change', refreshAttributes);
  refreshAttributes();
  nav.hidden = false;
  show('basic');
}
