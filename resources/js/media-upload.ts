const imageTypes = new Set(['image/jpeg', 'image/png', 'image/webp']);
const imageExtension = /\.(?:jpe?g|png|webp)$/i;
const maxFiles = 30;
const maxBytes = 12 * 1024 * 1024;

type Entry = {
  file: File;
  name: string;
  status: string;
  saved: boolean;
  attempted: boolean;
  preview: string;
};

type PreviewUrls = { create: (file: File) => string; release: (url: string) => void };
const browserPreviews: PreviewUrls = {
  create: (file) => (typeof URL.createObjectURL === 'function' ? URL.createObjectURL(file) : ''),
  release: (url) => URL.revokeObjectURL(url),
};

export function imageName(filename: string): string {
  return Array.from(
    Array.from(filename.replace(imageExtension, ''))
      .map((char) => (char.charCodeAt(0) < 32 || char.charCodeAt(0) === 127 ? ' ' : char))
      .join('')
      .trim() || 'Image',
  )
    .slice(0, 160)
    .join('');
}

export function mountBulkUpload(
  root: HTMLElement,
  single: HTMLFormElement,
  send: typeof fetch = fetch,
  previews: PreviewUrls = browserPreviews,
): void {
  const input = root.querySelector<HTMLInputElement>('[data-scz-bulk-files]');
  const drop = root.querySelector<HTMLElement>('[data-scz-drop-zone]');
  const list = root.querySelector<HTMLElement>('[data-scz-bulk-list]');
  const summary = root.querySelector<HTMLElement>('[data-scz-bulk-summary]');
  const start = root.querySelector<HTMLButtonElement>('[data-scz-bulk-start]');
  const clear = root.querySelector<HTMLButtonElement>('[data-scz-bulk-clear]');
  const refresh = root.querySelector<HTMLButtonElement>('[data-scz-bulk-refresh]');
  const token = single.querySelector<HTMLInputElement>('input[name="_token"]');
  const product = single.querySelector<HTMLInputElement>('input[name="product"]');
  if (!input || !drop || !list || !summary || !start || !clear || !refresh || !token || !product) return;
  if (root.dataset.sczMounted) return;
  root.dataset.sczMounted = 'true';
  const entries: Entry[] = [];
  let busy = false;
  let needsRefresh = false;
  const release = (entry: Entry) => {
    if (entry.preview) previews.release(entry.preview);
  };
  // The document owns these local URLs; no preview bytes are transmitted until upload.
  const singleFile = single.querySelector<HTMLInputElement>('input[name="asset"]');
  const singlePreview = single.querySelector<HTMLImageElement>('[data-scz-single-preview]');
  let singleUrl = '';
  if (singleFile && singlePreview) {
    singleFile.addEventListener('change', () => {
      if (singleUrl) previews.release(singleUrl);
      const file = singleFile.files?.[0];
      singleUrl =
        file &&
        (imageTypes.has(file.type) || (file.type === '' && imageExtension.test(file.name))) &&
        file.size <= maxBytes
          ? previews.create(file)
          : '';
      singlePreview.hidden = !singleUrl;
      if (singleUrl) singlePreview.src = singleUrl;
      else singlePreview.removeAttribute('src');
    });
  }
  window.addEventListener('pagehide', (event) => {
    if (event.persisted) return;
    entries.forEach(release);
    if (singleUrl) previews.release(singleUrl);
  });
  single.addEventListener('submit', (event) => {
    if (busy) event.preventDefault();
  });
  const pending = () => entries.filter((entry) => !entry.attempted);
  const validName = (name: string) => name.trim().length > 0 && Array.from(name.trim()).length <= 160;
  function render(): void {
    list!.replaceChildren();
    for (const entry of entries) {
      const row = document.createElement('li');
      if (entry.preview) {
        const image = document.createElement('img');
        image.className = 'scz-bulk-preview';
        image.src = entry.preview;
        image.alt = `Preview of ${entry.file.name}`;
        image.decoding = 'async';
        row.append(image);
      }
      const label = document.createElement('label');
      label.textContent = `${entry.file.name} — ${(entry.file.size / 1024).toFixed(1)} KB `;
      const name = document.createElement('input');
      name.value = entry.name;
      name.maxLength = 160;
      name.disabled = busy || entry.attempted;
      name.addEventListener('input', () => {
        entry.name = name.value;
        start!.disabled = busy || pending().length === 0 || pending().some((item) => !validName(item.name));
      });
      label.append(name);
      const status = document.createElement('span');
      status.textContent = entry.status;
      const remove = document.createElement('button');
      remove.type = 'button';
      remove.textContent = 'Remove';
      remove.disabled = busy;
      remove.addEventListener('click', () => {
        if (busy) return;
        release(entry);
        entries.splice(entries.indexOf(entry), 1);
        render();
      });
      row.append(label, status, remove);
      list!.append(row);
    }
    input!.disabled = busy;
    start!.disabled = busy || pending().length === 0 || pending().some((entry) => !validName(entry.name));
    clear!.disabled = busy || entries.length === 0;
    refresh!.hidden = !needsRefresh;
    refresh!.disabled = busy;
  }
  function add(files: FileList | File[]): void {
    if (busy) return;
    let rejected = 0;
    for (const file of Array.from(files)) {
      if (
        entries.length >= maxFiles ||
        file.size === 0 ||
        file.size > maxBytes ||
        !(imageTypes.has(file.type) || (file.type === '' && imageExtension.test(file.name))) ||
        entries.some(
          (entry) =>
            entry.file.name === file.name &&
            entry.file.size === file.size &&
            entry.file.lastModified === file.lastModified,
        )
      ) {
        rejected++;
        continue;
      }
      entries.push({
        file,
        name: imageName(file.name),
        status: 'Ready',
        saved: false,
        attempted: false,
        preview: previews.create(file),
      });
    }
    summary!.textContent = `${entries.length} in queue.${rejected ? ` ${rejected} skipped (duplicate, unsupported, empty, too large or queue full).` : ''}`;
    render();
  }
  input.addEventListener('change', () => {
    if (input.files) add(input.files);
    input.value = '';
  });
  for (const event of ['dragenter', 'dragover']) {
    drop.addEventListener(event, (e) => {
      e.preventDefault();
      if (!busy) drop.setAttribute('data-dragging', '');
    });
  }
  drop.addEventListener('dragleave', () => drop.removeAttribute('data-dragging'));
  drop.addEventListener('drop', (event) => {
    event.preventDefault();
    drop.removeAttribute('data-dragging');
    if (event.dataTransfer) add(event.dataTransfer.files);
  });
  clear.addEventListener('click', () => {
    if (busy) return;
    entries.forEach(release);
    entries.length = 0;
    summary.textContent = needsRefresh
      ? 'Selection cleared. Refresh the gallery to check uploaded images.'
      : 'Selection cleared.';
    render();
  });
  refresh.addEventListener('click', () => {
    if (!busy && (pending().length === 0 || window.confirm('Refresh and discard images not yet uploaded?')))
      window.location.reload();
  });
  start.addEventListener('click', () => {
    if (busy || pending().length === 0 || pending().some((entry) => !validName(entry.name))) return;
    void upload();
  });
  async function upload(): Promise<void> {
    busy = true;
    const queue = pending();
    let stopped = false;
    for (const [index, entry] of queue.entries()) {
      entry.attempted = true;
      entry.status = 'Uploading…';
      summary!.textContent = `Uploading ${index + 1} of ${queue.length}…`;
      render();
      const body = new FormData();
      body.set('_token', token!.value);
      body.set('product', product!.value);
      body.set('name', entry.name.trim());
      body.set('asset', entry.file);
      try {
        const response = await send(single.action, {
          method: 'POST',
          body,
          credentials: 'same-origin',
          redirect: 'error',
          headers: { Accept: 'application/json' },
        });
        if (response.status === 413) {
          entry.status = 'Rejected: server upload limit exceeded.';
          continue;
        }
        if (
          ![200, 422].includes(response.status) ||
          !response.headers.get('content-type')?.includes('application/json')
        )
          throw new Error('Unexpected response');
        const data: unknown = await response.json();
        if (
          !data ||
          typeof data !== 'object' ||
          !('saved' in data) ||
          !('message' in data) ||
          typeof data.message !== 'string' ||
          data.saved !== (response.status === 200)
        )
          throw new Error('Invalid upload response');
        entry.saved = data.saved;
        entry.status = entry.saved ? 'Saved' : `Rejected: ${data.message}`;
        if (entry.saved) needsRefresh = true;
      } catch {
        entry.status = 'Not confirmed. Refresh and check the gallery before retrying.';
        needsRefresh = true;
        stopped = true;
        break;
      }
    }
    busy = false;
    const saved = entries.filter((entry) => entry.saved).length;
    const failed = entries.filter((entry) => entry.attempted && !entry.saved).length;
    summary!.textContent = `${saved} saved · ${failed} rejected or unconfirmed · ${pending().length} not sent.${stopped ? ' Queue stopped: check your connection or session before continuing.' : ''} ${needsRefresh ? 'Refresh gallery to view saved images.' : ''}`;
    render();
  }
  root.hidden = false;
  render();
}

function initialize(): void {
  const root = document.querySelector<HTMLElement>('[data-scz-bulk-upload]');
  const single = document.querySelector<HTMLFormElement>('[data-scz-single-upload]');
  if (root && single) mountBulkUpload(root, single);
}
if (document.readyState === 'loading')
  document.addEventListener('DOMContentLoaded', initialize, { once: true });
else initialize();
