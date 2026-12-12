export function mountPurchaseGrid(form: HTMLFormElement, send: typeof fetch = fetch): void {
  const status = form.querySelector<HTMLElement>('[data-scz-purchase-status]');
  if (!status) return;
  for (const input of form.querySelectorAll<HTMLInputElement>('[data-scz-product-lookup]')) {
    const list = input.list;
    if (!list) continue;
    let generation = 0;
    let timer: ReturnType<typeof setTimeout> | undefined;
    let controller: AbortController | undefined;
    input.addEventListener('input', () => {
      generation++;
      const current = generation;
      if (timer !== undefined) clearTimeout(timer);
      controller?.abort();
      list.replaceChildren();
      const query = input.value.trim();
      if (query.length < 2) return;
      timer = setTimeout(() => {
        controller = new AbortController();
        void search(query, current, controller.signal);
      }, 250);
    });
    async function search(query: string, current: number, signal: AbortSignal): Promise<void> {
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
        if (generation !== current || signal.aborted) return;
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
          list!.append(option);
        }
        status!.textContent = list!.children.length
          ? 'Choose the exact product SKU from the suggestions.'
          : 'No matching active stock products. Create new products in Catalogue first.';
      } catch {
        if (!signal.aborted && generation === current)
          status!.textContent = 'Search unavailable. Check your session or enter the exact SKU.';
      }
    }
  }
}
