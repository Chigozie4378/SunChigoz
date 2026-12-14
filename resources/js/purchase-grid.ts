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

type ProductMatch = { sku: string; name: string; model: string; brand: string; unit: string };
type Lookup = {
  matches?: ProductMatch[];
  generation: number;
  timer?: ReturnType<typeof setTimeout>;
  controller?: AbortController;
};

export function mountPurchaseGrid(form: HTMLFormElement, send: typeof fetch = fetch): void {
  const status = form.querySelector<HTMLElement>('[data-scz-purchase-status]');
  if (!status) return;
  const lookup = new WeakMap<HTMLInputElement, Lookup>();
  const identityHints = form.querySelector<HTMLInputElement>('[data-scz-identity-hints]');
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
  const save = form.querySelector<HTMLButtonElement>('[data-scz-save-purchase]');
  if (save && identityHints) save.disabled = false;
  const addOne = form.querySelector<HTMLButtonElement>('[data-scz-add-row]');
  const addTen = form.querySelector<HTMLButtonElement>('[data-scz-add-ten]');
  const rows = (): HTMLTableRowElement[] =>
    Array.from(body?.querySelectorAll<HTMLTableRowElement>('[data-scz-purchase-row]') ?? []);
  const cells = (row: HTMLTableRowElement): HTMLInputElement[] =>
    Array.from(row.querySelectorAll<HTMLInputElement>('[data-scz-purchase-field]'));
  const modelInput = (row: HTMLTableRowElement) => row.querySelector<HTMLInputElement>('[data-scz-model]');
  const brandInput = (row: HTMLTableRowElement) => row.querySelector<HTMLInputElement>('[data-scz-brand]');
  const nameMode = (row: HTMLTableRowElement) => row.querySelector<HTMLInputElement>('[data-scz-by-name]');
  const navCells = (row: HTMLTableRowElement): HTMLInputElement[] =>
    Array.from(
      row.querySelectorAll<HTMLInputElement>('[data-scz-purchase-field], [data-scz-model], [data-scz-brand]'),
    ).filter((input) => !input.disabled);
  const normalize = (value: string) => value.trim().replace(/\s+/g, ' ').toLocaleLowerCase();

  const popup = document.createElement('div');
  popup.className = 'scz-purchase-suggestions';
  popup.id = `scz-purchase-suggestions-${Math.random().toString(36).slice(2)}`;
  popup.setAttribute('role', 'listbox');
  popup.setAttribute('aria-label', 'Purchase suggestions');
  popup.setAttribute('popover', 'manual');
  popup.hidden = true;
  form.append(popup);
  let activeInput: HTMLInputElement | undefined;
  let choices: { title: string; detail: string; choose: () => void }[] = [];
  let activeIndex = -1;

  function listFor(input: HTMLInputElement | null | undefined): HTMLDataListElement | null {
    if (!input) return null;
    const id = input.dataset.sczList ?? input.getAttribute('list');
    const list = id ? form.ownerDocument.getElementById(id) : null;
    return list instanceof HTMLDataListElement ? list : null;
  }

  function prepareSuggestions(input: HTMLInputElement): void {
    const id = input.getAttribute('list');
    if (!id) return;
    input.dataset.sczList = id;
    input.removeAttribute('list');
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', popup.id);
    input.setAttribute('aria-expanded', 'false');
  }

  function closeSuggestions(): void {
    activeInput?.setAttribute('aria-expanded', 'false');
    activeInput?.removeAttribute('aria-activedescendant');
    if (!popup.hidden && typeof popup.hidePopover === 'function') popup.hidePopover();
    popup.hidden = true;
    activeInput = undefined;
    choices = [];
    activeIndex = -1;
  }

  function positionSuggestions(): void {
    if (!activeInput || !form.contains(activeInput)) {
      closeSuggestions();
      return;
    }
    const rect = activeInput.getBoundingClientRect();
    if (rect.bottom < 0 || rect.top > window.innerHeight || rect.right < 0 || rect.left > window.innerWidth) {
      closeSuggestions();
      return;
    }
    const width = Math.min(Math.max(rect.width, 320), window.innerWidth - 16);
    const below = window.innerHeight - rect.bottom - 8;
    const above = rect.top - 8;
    const upwards = below < 220 && above > below;
    popup.style.width = `${width}px`;
    popup.style.left = `${Math.max(8, Math.min(rect.left, window.innerWidth - width - 8))}px`;
    popup.style.maxHeight = `${Math.max(60, Math.min(340, upwards ? above : below))}px`;
    popup.style.top = upwards ? 'auto' : `${rect.bottom + 5}px`;
    popup.style.bottom = upwards ? `${window.innerHeight - rect.top + 5}px` : 'auto';
  }

  function highlight(index: number): void {
    activeIndex = index;
    Array.from(popup.children).forEach((item, i) => item.setAttribute('aria-selected', String(i === index)));
    const item = popup.children[index];
    if (item) {
      activeInput?.setAttribute('aria-activedescendant', item.id);
      item.scrollIntoView?.({ block: 'nearest' });
    }
  }

  function openSuggestions(input: HTMLInputElement, options: typeof choices): void {
    if (form.ownerDocument.activeElement !== input) return;
    if (!options.length) {
      closeSuggestions();
      return;
    }
    closeSuggestions();
    activeInput = input;
    choices = options;
    popup.replaceChildren();
    choices.forEach((choice, index) => {
      const item = document.createElement('div');
      item.id = `${popup.id}-${index}`;
      item.setAttribute('role', 'option');
      item.setAttribute('aria-selected', 'false');
      const title = document.createElement('strong');
      title.textContent = choice.title;
      const detail = document.createElement('small');
      detail.textContent = choice.detail;
      item.append(title, detail);
      item.addEventListener('pointerdown', (event) => event.preventDefault());
      item.addEventListener('click', () => {
        closeSuggestions();
        choice.choose();
      });
      popup.append(item);
    });
    popup.hidden = false;
    if (typeof popup.showPopover === 'function') popup.showPopover();
    positionSuggestions();
    if (!popup.hidden) input.setAttribute('aria-expanded', 'true');
  }

  function offer(input: HTMLInputElement, matches: ProductMatch[]): void {
    const row = input.closest<HTMLTableRowElement>('[data-scz-purchase-row]');
    if (!row) return;
    openSuggestions(
      input,
      matches.map((match) => ({
        title: match.name,
        detail: [match.model, match.brand, match.unit, match.sku].filter(Boolean).join(' · '),
        choose: () => selectProduct(row, match),
      })),
    );
  }

  function offerHints(input: HTMLInputElement): void {
    const values = Array.from(listFor(input)?.options ?? []).map((option) => option.value);
    openSuggestions(
      input,
      values
        .filter((value) => normalize(value).includes(normalize(input.value)))
        .map((value) => ({
          title: value,
          detail: '',
          choose: () => {
            input.value = value;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            closeSuggestions();
          },
        })),
    );
  }

  form.addEventListener('focusout', (event) => {
    if (event.target === activeInput) closeSuggestions();
  });
  form.addEventListener('focusin', (event) => {
    const input = event.target;
    if (input instanceof HTMLInputElement && input.matches('[data-scz-model], [data-scz-brand]'))
      offerHints(input);
  });
  form.addEventListener('click', (event) => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement)) return;
    if (input.matches('[data-scz-model], [data-scz-brand]')) offerHints(input);
    else if (input.matches('[data-scz-product-lookup]')) {
      const matches = lookup.get(input)?.matches;
      if (matches && input.value.trim().length >= 2) offer(input, matches);
    }
  });
  // The popup lives in the top layer, outside the scrolling table's clipping area.
  form.ownerDocument.addEventListener(
    'scroll',
    (event) => {
      if (activeInput && event.target !== popup) positionSuggestions();
    },
    true,
  );
  window.addEventListener('resize', () => {
    if (activeInput) positionSuggestions();
  });

  function updateHints(): void {
    if (!identityHints) return;
    identityHints.value = JSON.stringify(
      rows().map((row) => ({
        model: modelInput(row)?.value ?? '',
        brand: brandInput(row)?.value ?? '',
        by_name: nameMode(row)?.checked ?? false,
        selected_sku: cells(row)[0]?.dataset.selectedSku ?? '',
      })),
    );
  }

  function selectProduct(row: HTMLTableRowElement, match: ProductMatch): void {
    const product = cells(row)[0];
    if (!product) return;
    const state = lookup.get(product);
    if (state) {
      state.generation++;
      if (state.timer !== undefined) clearTimeout(state.timer);
      state.controller?.abort();
    }
    product.value = match.name;
    product.dataset.selectedSku = match.sku;
    const mode = nameMode(row);
    const model = modelInput(row);
    const brand = brandInput(row);
    if (mode) mode.checked = false;
    if (model) model.value = match.model;
    if (brand) brand.value = match.brand;
    hintLists(row, state?.matches ?? [match]);
    closeSuggestions();
    update();
  }

  function hintLists(row: HTMLTableRowElement, matches: ProductMatch[]): void {
    const product = cells(row)[0];
    if (!product) return;
    const candidates = matches.filter((item) => normalize(item.name) === normalize(product.value));
    const model = modelInput(row);
    const modelValue = normalize(model?.value ?? '');
    const selected = modelValue
      ? candidates.filter((item) => normalize(item.model) === modelValue)
      : candidates;
    for (const [list, values] of [
      [listFor(model), candidates.map((item) => item.model)],
      [listFor(brandInput(row)), selected.map((item) => item.brand)],
    ] as const) {
      if (!list) continue;
      list.replaceChildren();
      for (const value of new Set(values.filter(Boolean))) {
        const option = document.createElement('option');
        option.value = value;
        list.append(option);
      }
    }
  }

  function showAttributes(): void {
    const category = productForm?.querySelector<HTMLSelectElement>('[name=category]');
    const kind = category?.selectedOptions[0]?.dataset.categoryKind;
    productForm
      ?.querySelectorAll<HTMLFieldSetElement>('[data-scz-purchase-attributes]')
      .forEach((fieldset) => {
        const active = fieldset.dataset.sczPurchaseAttributes === kind;
        fieldset.hidden = !active;
        fieldset.disabled = !active;
      });
  }
  productForm?.querySelector('[name=category]')?.addEventListener('change', showAttributes);
  form.addEventListener('submit', () => {
    closeSuggestions();
    updateHints();
  });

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
    updateHints();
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
      for (const input of [cells(row)[0], modelInput(row), brandInput(row)])
        if (input) prepareSuggestions(input);
      // Keep datalist identity stable while other rows are removed/reordered.
      for (const input of [modelInput(row), brandInput(row), nameMode(row)])
        if (input) input.disabled = false;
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
      const id = nextId++;
      list.id = `purchase-products-added-${id}`;
      input.setAttribute('list', list.id);
      for (const [field, selector, prefix] of [
        [modelInput(row), '[data-scz-model-list]', 'models'],
        [brandInput(row), '[data-scz-brand-list]', 'brands'],
      ] as const) {
        const hints = row.querySelector<HTMLDataListElement>(selector);
        if (field && hints) {
          hints.id = `purchase-${prefix}-added-${id}`;
          field.setAttribute('list', hints.id);
        }
      }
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
      const name = productForm.querySelector<HTMLInputElement>('[name=name]');
      const model = productForm.querySelector<HTMLInputElement>('[name=model]');
      const brand = productForm.querySelector<HTMLSelectElement>('[name=brand]');
      const mode = nameMode(row);
      const typedBrand = brandInput(row)?.value.trim() ?? '';
      if (name && mode?.checked) name.value = productTarget?.value ?? '';
      if (model && mode?.checked) model.value = modelInput(row)?.value ?? '';
      if (brand) brand.required = typedBrand !== '';
      if (productStatus) productStatus.textContent = '';
      if (brand && typedBrand) {
        const matches = Array.from(brand.options).filter(
          (option) => normalize(option.textContent ?? '') === normalize(typedBrand),
        );
        if (matches.length === 1 && matches[0]) brand.value = matches[0].value;
        else if (productStatus)
          productStatus.textContent =
            'Manufacturer not uniquely registered. Select the correct brand or register it in Catalogue before creating.';
      }
      showAttributes();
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
    closeSuggestions();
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
    let column = navCells(row).indexOf(input);
    if (rowIndex < 0 || column < 0) return;
    if (event.ctrlKey || event.metaKey || (event.shiftKey && event.key.startsWith('Arrow'))) return;
    if (activeInput === input && !popup.hidden) {
      if (event.key === 'Escape') {
        event.preventDefault();
        closeSuggestions();
        return;
      }
      if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
        event.preventDefault();
        highlight(
          activeIndex < 0
            ? event.key === 'ArrowDown'
              ? 0
              : choices.length - 1
            : (activeIndex + (event.key === 'ArrowDown' ? 1 : -1) + choices.length) % choices.length,
        );
        return;
      }
      if (event.key === 'Enter') {
        event.preventDefault();
        const choice = choices[activeIndex];
        closeSuggestions();
        choice?.choose();
        return;
      }
      if (event.key === 'ArrowLeft' || event.key === 'ArrowRight' || event.key === 'Tab') closeSuggestions();
    }
    if (
      event.key === 'Enter' &&
      input.matches('[data-scz-purchase-field="quantity"], [data-scz-purchase-field="cost"]')
    )
      rowIndex += event.shiftKey ? -1 : 1;
    else if (event.key === 'ArrowDown') rowIndex++;
    else if (event.key === 'ArrowUp') rowIndex--;
    else if (event.key === 'ArrowRight') column++;
    else if (event.key === 'ArrowLeft') column--;
    else return;
    event.preventDefault();
    if (rowIndex === current.length && column >= 0 && column < navCells(row).length) append(1);
    const next = rows()[rowIndex];
    if (next) navCells(next)[column]?.focus();
  });

  form.addEventListener('input', (event) => {
    update();
    const input = event.target;
    if (!(input instanceof HTMLInputElement)) return;
    const row = input.closest<HTMLTableRowElement>('[data-scz-purchase-row]');
    if (!row) return;
    if (input.matches('[data-scz-model], [data-scz-brand]')) {
      const mode = nameMode(row);
      if (mode) mode.checked = true;
      const product = cells(row)[0];
      if (product) {
        delete product.dataset.selectedSku;
        hintLists(row, lookup.get(product)?.matches ?? []);
      }
      updateHints();
      offerHints(input);
      return;
    }
    if (!input.matches('[data-scz-product-lookup]')) {
      if (input.matches('[data-scz-by-name]')) {
        const product = cells(row)[0];
        if (product) delete product.dataset.selectedSku;
        updateHints();
      }
      return;
    }
    const list = listFor(input);
    if (!list) return;
    const state = lookup.get(input) ?? { generation: 0 };
    lookup.set(input, state);
    closeSuggestions();
    const generation = ++state.generation;
    if (state.timer !== undefined) clearTimeout(state.timer);
    state.controller?.abort();
    const query = input.value.trim();
    if (input.dataset.selectedSku) {
      const model = modelInput(row);
      const brand = brandInput(row);
      if (model) model.value = '';
      if (brand) brand.value = '';
    }
    delete input.dataset.selectedSku;
    const exactSku = state.matches?.find((match) => match.sku === query);
    if (exactSku) {
      selectProduct(row, exactSku);
      list.replaceChildren();
      return;
    }
    const mode = nameMode(row);
    if (mode) mode.checked = true;
    updateHints();
    state.matches = [];
    list.replaceChildren();
    hintLists(row, []);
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
      const matches: ProductMatch[] = [];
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
        matches.push({
          sku: item.sku,
          name: item.name,
          model: 'model' in item && typeof item.model === 'string' ? item.model : '',
          brand: 'brand' in item && typeof item.brand === 'string' ? item.brand : '',
          unit: 'unit' in item && typeof item.unit === 'string' ? item.unit : '',
        });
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
      state.matches = matches;
      const row = input.closest<HTMLTableRowElement>('[data-scz-purchase-row]');
      const exact = matches.find((match) => match.sku === query);
      if (row && exact) {
        selectProduct(row, exact);
        list.replaceChildren();
        return;
      }
      if (row && nameMode(row)) {
        for (const name of new Set(matches.map((match) => match.name))) {
          const option = document.createElement('option');
          option.value = name;
          option.label = 'Match by name (model/manufacturer optional)';
          list.append(option);
        }
        hintLists(row, matches);
      }
      offer(input, matches);
      status!.textContent = list.children.length
        ? 'Choose a matching product, or type a new name and confirm creation in Details / new.'
        : 'No matching active stock products. Use Details / new to create one.';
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
        const row = target.closest<HTMLTableRowElement>('[data-scz-purchase-row]');
        if (row && 'name' in result && typeof result.name === 'string') {
          selectProduct(row, {
            sku: result.sku,
            name: result.name,
            model: 'model' in result && typeof result.model === 'string' ? result.model : '',
            brand: 'brand' in result && typeof result.brand === 'string' ? result.brand : '',
            unit: '',
          });
        } else {
          throw new Error('Product identity not confirmed');
        }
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
