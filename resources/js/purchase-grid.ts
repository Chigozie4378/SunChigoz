const MAX_ROWS = 250;
const MAX_CENTS = 9999999999999999999n;
const FIELDS = ['identifier', 'quantity', 'cost'] as const;

function micros(value: string): bigint | null {
  if (!/^(0|[1-9][0-9]{0,12})(?:\.[0-9]{1,6})?$/.test(value)) return null;
  const [whole = '', fraction = ''] = value.split('.');
  return BigInt(whole) * 1000000n + BigInt(fraction.padEnd(6, '0'));
}

export function purchaseLineCents(quantity: string, cost: string): bigint | null {
  const q = micros(quantity);
  const c = micros(cost);
  if (q === null || q === 0n || c === null) return null;
  const amount = (q * c + 5000000000n) / 10000000000n;
  return amount <= MAX_CENTS ? amount : null;
}

export function purchaseGrandCents(subtotal: bigint, discount: string, tax: string): bigint | null {
  function parse(value: string): bigint | null {
    if (value === '') return 0n;
    if (!/^(0|[1-9][0-9]{0,16})(?:\.[0-9]{1,2})?$/.test(value)) return null;
    const [whole = '', fraction = ''] = value.split('.');
    return BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0'));
  }
  const d = parse(discount);
  const t = parse(tax);
  if (d === null || t === null || d > subtotal || subtotal > MAX_CENTS) return null;
  const total = subtotal - d + t;
  return total <= MAX_CENTS ? total : null;
}

function money(cents: bigint): string {
  return `${(cents / 100n).toLocaleString('en-NG')}.${String(cents % 100n).padStart(2, '0')}`;
}

type Lookup = { generation: number; timer?: ReturnType<typeof setTimeout>; controller?: AbortController };

export function mountPurchaseGrid(form: HTMLFormElement, send: typeof fetch = fetch): void {
  const status = form.querySelector<HTMLElement>('[data-scz-purchase-status]');
  if (!status) return;
  const lookup = new WeakMap<HTMLInputElement, Lookup>();
  const body = form.querySelector<HTMLTableSectionElement>('[data-scz-purchase-rows]');
  const template = form.querySelector<HTMLTemplateElement>('[data-scz-row-template]');
  const rowCount = form.querySelector<HTMLInputElement>('[data-scz-row-count]');
  const rowDisplay = form.querySelector<HTMLElement>('[data-scz-row-display]');
  const subtotal = form.querySelector<HTMLElement>('[data-scz-purchase-subtotal]');
  const warning = form.querySelector<HTMLElement>('[data-scz-subtotal-warning]');
  const discount = form.querySelector<HTMLInputElement>('[data-scz-discount]');
  const tax = form.querySelector<HTMLInputElement>('[data-scz-tax]');
  const grand = form.querySelector<HTMLElement>('[data-scz-purchase-grand]');
  const grandWarning = form.querySelector<HTMLElement>('[data-scz-grand-warning]');
  const dialog = form.ownerDocument.querySelector<HTMLDialogElement>('[data-scz-product-dialog]');
  const productForm = dialog?.querySelector<HTMLFormElement>('[data-scz-inline-product]');
  const productStatus = dialog?.querySelector<HTMLElement>('[data-scz-inline-status]');
  const productSubmit = productForm?.querySelector<HTMLButtonElement>('button[type=submit]');
  const productClose = dialog?.querySelector<HTMLButtonElement>('[data-scz-close-product]');
  let productTarget: HTMLInputElement | undefined;
  let creating = false;
  const addOne = form.querySelector<HTMLButtonElement>('[data-scz-add-row]');
  const addTen = form.querySelector<HTMLButtonElement>('[data-scz-add-ten]');
  const rows = (): HTMLTableRowElement[] =>
    Array.from(body?.querySelectorAll<HTMLTableRowElement>('[data-scz-purchase-row]') ?? []);
  const cells = (row: HTMLTableRowElement): HTMLInputElement[] =>
    Array.from(row.querySelectorAll<HTMLInputElement>('[data-scz-purchase-field]'));

  function update(): void {
    let sum = 0n;
    let incomplete = false;
    for (const row of rows()) {
      const [identifier, quantity, cost] = cells(row);
      const display = row.querySelector<HTMLElement>('[data-scz-line-amount]');
      if (!identifier || !quantity || !cost || !display) continue;
      const values = [identifier.value.trim(), quantity.value, cost.value];
      const blank = values.every((value) => value === '');
      const cents = identifier.value.trim() ? purchaseLineCents(quantity.value, cost.value) : null;
      display.textContent = blank ? '—' : cents === null ? 'Check row' : money(cents);
      if (!blank && cents === null) incomplete = true;
      if (cents !== null) sum += cents;
    }
    const overflow = sum > MAX_CENTS;
    if (subtotal) subtotal.textContent = incomplete || overflow ? '—' : money(sum);
    const total =
      incomplete || overflow ? null : purchaseGrandCents(sum, discount?.value ?? '', tax?.value ?? '');
    if (grand) grand.textContent = total === null ? '—' : money(total);
    if (grandWarning)
      grandWarning.textContent =
        !incomplete && !overflow && total === null ? 'Check invoice discount and tax.' : '';
    if (warning)
      warning.textContent = overflow
        ? 'Subtotal is too large.'
        : incomplete
          ? 'Complete or clear invalid rows.'
          : '';
  }

  function renumber(): void {
    const current = rows();
    current.forEach((row, index) => {
      const heading = row.querySelector('th');
      if (heading) heading.textContent = String(index + 1);
      cells(row).forEach((input, column) => {
        const field = FIELDS[column];
        if (!field) return;
        input.name = `rows[${index}][${field}]`;
        input.setAttribute(
          'aria-label',
          `${field === 'identifier' ? 'Product' : field === 'quantity' ? 'Billed quantity' : 'Unit cost'} row ${index + 1}`,
        );
      });
      // Keep datalist identity stable while other rows are removed/reordered.
      const create = row.querySelector<HTMLButtonElement>('[data-scz-create-product]');
      if (create && dialog && productForm && typeof dialog.showModal === 'function') create.hidden = false;
      const remove = row.querySelector<HTMLButtonElement>('[data-scz-remove-row]');
      if (remove) {
        remove.hidden = false;
        remove.disabled = current.length === 1;
      }
    });
    if (rowCount) rowCount.value = String(current.length);
    if (rowDisplay) rowDisplay.textContent = `${current.length} of ${MAX_ROWS} available rows`;
    if (addOne) {
      addOne.hidden = false;
      addOne.disabled = current.length >= MAX_ROWS;
    }
    if (addTen) {
      addTen.hidden = false;
      addTen.disabled = current.length >= MAX_ROWS;
    }
    update();
  }

  let nextId = rows().length;
  function append(count: number): HTMLTableRowElement | undefined {
    if (!body || !template) return undefined;
    let first: HTMLTableRowElement | undefined;
    const allowed = Math.min(count, MAX_ROWS - rows().length);
    for (let i = 0; i < allowed; i++) {
      const row = template.content.firstElementChild?.cloneNode(true);
      if (!(row instanceof HTMLTableRowElement)) break;
      const input = row.querySelector<HTMLInputElement>('[data-scz-product-lookup]');
      const list = row.querySelector('datalist');
      if (!input || !list) break;
      list.id = `purchase-products-added-${nextId++}`;
      input.setAttribute('list', list.id);
      body.append(row);
      first ??= row;
    }
    renumber();
    return first;
  }

  form.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;
    if (target.closest('[data-scz-add-row], [data-scz-add-ten]')) {
      const added = append(target.closest('[data-scz-add-ten]') ? 10 : 1);
      if (added) cells(added)[0]?.focus();
      return;
    }
    if (target.closest('[data-scz-create-product]')) {
      const row = target.closest<HTMLTableRowElement>('[data-scz-purchase-row]');
      if (!row || !dialog || !productForm || creating) return;
      productTarget = cells(row)[0];
      productForm.reset();
      if (productStatus) productStatus.textContent = '';
      dialog.showModal();
      return;
    }
    if (!target.closest('[data-scz-remove-row]')) return;
    const row = target.closest<HTMLTableRowElement>('[data-scz-purchase-row]');
    if (!row || rows().length <= 1) return;
    const input = row.querySelector<HTMLInputElement>('[data-scz-product-lookup]');
    if (input) {
      const state = lookup.get(input);
      if (state?.timer !== undefined) clearTimeout(state.timer);
      state?.controller?.abort();
    }
    const index = rows().indexOf(row);
    row.remove();
    renumber();
    const remaining = rows();
    const next = remaining[Math.min(index, remaining.length - 1)];
    if (next) cells(next)[0]?.focus();
  });

  form.addEventListener('keydown', (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || event.isComposing) return;
    const row = input.closest<HTMLTableRowElement>('[data-scz-purchase-row]');
    if (!row) return;
    const current = rows();
    let rowIndex = current.indexOf(row);
    let column = cells(row).indexOf(input);
    if (rowIndex < 0 || column < 0) return;
    if (event.key === 'Enter' && column > 0) rowIndex += event.shiftKey ? -1 : 1;
    else if (event.altKey && event.key === 'ArrowDown') rowIndex++;
    else if (event.altKey && event.key === 'ArrowUp') rowIndex--;
    else if (event.altKey && event.key === 'ArrowRight') column++;
    else if (event.altKey && event.key === 'ArrowLeft') column--;
    else return;
    event.preventDefault();
    if (rowIndex === current.length && column >= 0 && column < FIELDS.length) append(1);
    const next = rows()[rowIndex];
    if (next) cells(next)[column]?.focus();
  });

  form.addEventListener('input', (event) => {
    update();
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || !input.matches('[data-scz-product-lookup]')) return;
    const list = input.list;
    if (!list) return;
    const state = lookup.get(input) ?? { generation: 0 };
    lookup.set(input, state);
    const generation = ++state.generation;
    if (state.timer !== undefined) clearTimeout(state.timer);
    state.controller?.abort();
    list.replaceChildren();
    const query = input.value.trim();
    if (query.length < 2) return;
    state.timer = setTimeout(() => {
      state.controller = new AbortController();
      void search(input, list, query, state, generation, state.controller.signal);
    }, 250);
  });

  async function search(
    input: HTMLInputElement,
    list: HTMLDataListElement,
    query: string,
    state: Lookup,
    generation: number,
    signal: AbortSignal,
  ): Promise<void> {
    try {
      const response = await send(`/management/purchases/products?q=${encodeURIComponent(query)}`, {
        credentials: 'same-origin',
        redirect: 'error',
        headers: { Accept: 'application/json' },
        signal,
      });
      if (!response.ok || !response.headers.get('content-type')?.includes('application/json'))
        throw new Error('Search unavailable');
      const items: unknown = await response.json();
      if (state.generation !== generation || signal.aborted || !form.contains(input)) return;
      if (!Array.isArray(items)) throw new Error('Invalid product search');
      for (const item of items.slice(0, 15) as unknown[]) {
        if (
          !item ||
          typeof item !== 'object' ||
          !('sku' in item) ||
          typeof item.sku !== 'string' ||
          !('name' in item) ||
          typeof item.name !== 'string'
        )
          continue;
        const option = document.createElement('option');
        option.value = item.sku;
        option.label = [
          item.name,
          'model' in item && item.model,
          'brand' in item && item.brand,
          'unit' in item && item.unit,
        ]
          .filter((part): part is string => typeof part === 'string' && part !== '')
          .join(' · ');
        list.append(option);
      }
      status!.textContent = list.children.length
        ? 'Choose the exact product SKU from the suggestions.'
        : 'No matching active stock products. Create new products in Catalogue first.';
    } catch {
      if (!signal.aborted && state.generation === generation && form.contains(input))
        status!.textContent = 'Search unavailable. Check your session or enter the exact SKU.';
    }
  }

  productClose?.addEventListener('click', () => {
    if (!creating) dialog?.close();
  });
  dialog?.addEventListener('cancel', (event) => {
    if (creating) event.preventDefault();
  });
  productForm?.addEventListener('submit', (event) => {
    event.preventDefault();
    if (creating || !productTarget || !form.contains(productTarget)) return;
    void createProduct(productTarget);
  });
  async function createProduct(target: HTMLInputElement): Promise<void> {
    if (!productForm || !dialog) return;
    creating = true;
    if (productSubmit) productSubmit.disabled = true;
    if (productClose) productClose.disabled = true;
    if (productStatus) productStatus.textContent = 'Creating Catalogue product…';
    try {
      const response = await send('/management/purchases/products', {
        method: 'POST',
        credentials: 'same-origin',
        redirect: 'error',
        headers: { Accept: 'application/json' },
        body: new FormData(productForm),
      });
      if (!response.headers.get('content-type')?.includes('application/json')) throw new Error('Unavailable');
      const result: unknown = await response.json();
      if (
        !result ||
        typeof result !== 'object' ||
        !('message' in result) ||
        typeof result.message !== 'string'
      )
        throw new Error('Invalid result');
      if (response.status === 422) {
        if (productStatus) productStatus.textContent = result.message;
        return;
      }
      if (response.status !== 201 || !('sku' in result) || typeof result.sku !== 'string' || !result.sku)
        throw new Error('Product not confirmed');
      if (form.contains(target)) {
        target.value = result.sku;
        target.dispatchEvent(new Event('input', { bubbles: true }));
        if (status) status.textContent = `Catalogue product ${result.sku} created and selected.`;
      }
      dialog.close();
      target.focus();
    } catch {
      if (productStatus)
        productStatus.textContent = 'Creation not confirmed. Search the catalogue before retrying.';
    } finally {
      creating = false;
      if (productSubmit) productSubmit.disabled = false;
      if (productClose) productClose.disabled = false;
    }
  }
  discount?.addEventListener('input', update);
  tax?.addEventListener('input', update);
  renumber();
}
