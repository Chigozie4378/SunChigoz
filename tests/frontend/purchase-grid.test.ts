import { describe, expect, it, vi } from 'vitest';
import { mountPurchaseGrid, purchaseGrandCents, purchaseLineCents } from '../../resources/js/purchase-grid';

describe('purchase product lookup', () => {
  it('suggests the exact SKU, renders text safely and does not write a purchase', async () => {
    const form = document.createElement('form');
    form.innerHTML =
      '<table><tbody data-scz-purchase-rows><tr data-scz-purchase-row><th></th><td><input data-scz-product-lookup data-scz-purchase-field="identifier" list="purchase-fixture-list"><datalist id="purchase-fixture-list"></datalist><input type="checkbox" data-scz-by-name checked></td><td><input data-scz-model list="fixture-models"><datalist id="fixture-models"></datalist></td><td><input data-scz-brand list="fixture-brands"><datalist id="fixture-brands"></datalist></td><td><input data-scz-purchase-field="quantity"></td><td><input data-scz-purchase-field="cost"></td><td data-scz-line-amount></td></tr></tbody></table><p data-scz-purchase-status></p>';
    document.body.append(form);
    const send = vi
      .fn<typeof fetch>()
      .mockResolvedValue(
        new Response(
          JSON.stringify([
            { sku: 'PANEL-550', name: '<b>Panel</b>', model: '550', brand: 'Fixture', unit: 'PCS' },
          ]),
          { headers: { 'content-type': 'application/json' } },
        ),
      );
    try {
      mountPurchaseGrid(form, send);
      const input = form.querySelector<HTMLInputElement>('input');
      if (!input) throw new Error('Missing product input');
      input.focus();
      input.value = 'panel';
      input.dispatchEvent(new Event('input', { bubbles: true }));
      await vi.waitFor(() => expect(form.querySelector('option')?.value).toBe('PANEL-550'));
      expect(form.querySelector('option')?.label).toContain('<b>Panel</b>');
      expect(form.querySelector('b')).toBeNull();
      expect(input.getAttribute('list')).toBeNull();
      expect(form.querySelector('[role=option] strong')?.textContent).toBe('<b>Panel</b>');
      expect(form.querySelector('[role=option] small')?.textContent).toContain('PANEL-550');
      expect(send.mock.calls[0]?.[0]).toBe('/management/purchases/products?q=panel');
      expect(send.mock.calls[0]?.[1]?.method).toBeUndefined();
      input.dispatchEvent(
        new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true, cancelable: true }),
      );
      input.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true, cancelable: true }));
      expect(input.value).toBe('<b>Panel</b>');
      expect(input.dataset.selectedSku).toBe('PANEL-550');
      input.value = 'Different product';
      input.dispatchEvent(new Event('input', { bubbles: true }));
      expect(input.dataset.selectedSku).toBeUndefined();
    } finally {
      form.remove();
    }
  });
});

describe('expandable purchase grid', () => {
  it('rounds exact line amounts with no float arithmetic', () => {
    expect(purchaseLineCents('1', '100.125')).toBe(10013n);
    expect(purchaseLineCents('0.000001', '0.000001')).toBe(0n);
    expect(purchaseLineCents('1', '9.999999')).toBe(1000n);
    expect(purchaseLineCents('0', '1')).toBeNull();
    expect(purchaseLineCents('1', '-1')).toBeNull();
    expect(purchaseLineCents('9999999999999.999999', '9999999999999.999999')).toBeNull();
  });
  it('calculates invoice adjustments without floating point', () => {
    expect(purchaseGrandCents(10013n, '5.01', '10.13')).toBe(10525n);
    expect(purchaseGrandCents(1000n, '10.01', '1')).toBeNull();
    expect(purchaseGrandCents(9999999999999999999n, '0', '0.01')).toBeNull();
    expect(purchaseGrandCents(1000n, '', '')).toBe(1000n);
  });
  it('adds, removes, renumbers and navigates rows with exact subtotal', () => {
    const form = document.createElement('form');
    const row = `<tr data-scz-purchase-row><th></th><td><input data-scz-product-lookup data-scz-purchase-field="identifier"><datalist></datalist></td><td><input data-scz-purchase-field="quantity"></td><td><input data-scz-purchase-field="cost"></td><td data-scz-line-amount></td><td><button type="button" data-scz-remove-row>Remove</button></td></tr>`;
    form.innerHTML = `<table><tbody data-scz-purchase-rows>${row}</tbody></table><template data-scz-row-template>${row}</template><button type="button" data-scz-add-row>Add</button><button type="button" data-scz-add-ten>Add 10</button><input data-scz-row-count><span data-scz-purchase-subtotal></span><input data-scz-discount><input data-scz-tax><span data-scz-purchase-grand></span><p data-scz-purchase-status></p>`;
    document.body.append(form);
    try {
      mountPurchaseGrid(form);
      const count = form.querySelector<HTMLInputElement>('[data-scz-row-count]');
      const add = form.querySelector<HTMLButtonElement>('[data-scz-add-ten]');
      if (!add || !count) throw new Error('Missing controls');
      add.click();
      expect(count.value).toBe('11');
      const first = form.querySelector<HTMLTableRowElement>('[data-scz-purchase-row]');
      const fields = first?.querySelectorAll<HTMLInputElement>('input');
      const identifier = fields?.[0];
      const quantity = fields?.[1];
      const cost = fields?.[2];
      if (!identifier || !quantity || !cost) throw new Error('Missing row');
      identifier.value = 'PANEL-550';
      quantity.value = '2';
      cost.value = '100.125';
      cost.dispatchEvent(new Event('input', { bubbles: true }));
      expect(form.querySelector('[data-scz-purchase-subtotal]')?.textContent).toBe('200.25');
      const discount = form.querySelector<HTMLInputElement>('[data-scz-discount]');
      const tax = form.querySelector<HTMLInputElement>('[data-scz-tax]');
      if (!discount || !tax) throw new Error('Missing adjustments');
      discount.value = '10.25';
      tax.value = '5';
      tax.dispatchEvent(new Event('input', { bubbles: true }));
      expect(form.querySelector('[data-scz-purchase-grand]')?.textContent).toBe('195.00');
      cost.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
      expect((document.activeElement as HTMLInputElement).name).toBe('rows[1][cost]');
      document.activeElement?.dispatchEvent(
        new KeyboardEvent('keydown', { key: 'ArrowLeft', bubbles: true }),
      );
      expect((document.activeElement as HTMLInputElement).name).toBe('rows[1][quantity]');
      document.activeElement?.dispatchEvent(new KeyboardEvent('keydown', { key: 'ArrowUp', bubbles: true }));
      expect((document.activeElement as HTMLInputElement).name).toBe('rows[0][quantity]');
      document.activeElement?.dispatchEvent(
        new KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true }),
      );
      expect((document.activeElement as HTMLInputElement).name).toBe('rows[0][cost]');
      document.activeElement?.dispatchEvent(
        new KeyboardEvent('keydown', { key: 'ArrowDown', bubbles: true }),
      );
      expect((document.activeElement as HTMLInputElement).name).toBe('rows[1][cost]');
      first?.querySelector<HTMLButtonElement>('[data-scz-remove-row]')?.click();
      expect(count.value).toBe('10');
      expect(form.querySelector<HTMLInputElement>('[data-scz-purchase-field]')?.name).toBe(
        'rows[0][identifier]',
      );
      expect(form.querySelector('[data-scz-purchase-subtotal]')?.textContent).toBe('0.00');
    } finally {
      form.remove();
    }
  });
});

describe('inline purchase product creation', () => {
  it('selects the created SKU without losing the quantity or saving the draft', async () => {
    const form = document.createElement('form');
    form.innerHTML =
      '<table><tbody data-scz-purchase-rows><tr data-scz-purchase-row><th></th><td><input data-scz-purchase-field="identifier"></td><td><input data-scz-purchase-field="quantity" value="2"></td><td><input data-scz-purchase-field="cost" value="10"></td><td data-scz-line-amount></td><td><button type="button" data-scz-create-product>New product</button></td></tr></tbody></table><p data-scz-purchase-status></p>';
    const dialog = document.createElement('dialog');
    dialog.setAttribute('data-scz-product-dialog', '');
    dialog.innerHTML =
      '<form data-scz-inline-product><input name="name" value="Fixture"><button type="submit">Create</button><p data-scz-inline-status></p></form>';
    dialog.showModal = vi.fn();
    dialog.close = vi.fn();
    document.body.append(form, dialog);
    const send = vi.fn<typeof fetch>().mockResolvedValue(
      new Response(
        JSON.stringify({ message: '', sku: 'SCZ-00000001', name: 'Fixture', model: '', brand: '' }),
        {
          status: 201,
          headers: { 'content-type': 'application/json' },
        },
      ),
    );
    try {
      mountPurchaseGrid(form, send);
      const open = form.querySelector<HTMLButtonElement>('[data-scz-create-product]');
      const inline = dialog.querySelector('form');
      if (!open || !inline) throw new Error('Missing inline controls');
      open.click();
      inline.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
      await vi.waitFor(() =>
        expect(form.querySelector<HTMLInputElement>('[data-scz-purchase-field="identifier"]')?.value).toBe(
          'Fixture',
        ),
      );
      expect(form.querySelector<HTMLInputElement>('[data-scz-purchase-field="quantity"]')?.value).toBe('2');
      expect(send).toHaveBeenCalledTimes(1);
      expect(send.mock.calls[0]?.[0]).toBe('/management/purchases/products');
      expect(send.mock.calls[0]?.[1]?.method).toBe('POST');
    } finally {
      form.remove();
      dialog.remove();
    }
  });
});
