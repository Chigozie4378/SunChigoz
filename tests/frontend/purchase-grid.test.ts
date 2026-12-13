import { describe, expect, it, vi } from 'vitest';
import { mountPurchaseGrid, purchaseLineCents } from '../../resources/js/purchase-grid';

describe('purchase product lookup', () => {
  it('suggests the exact SKU, renders text safely and does not write a purchase', async () => {
    const form = document.createElement('form');
    form.innerHTML =
      '<input data-scz-product-lookup list="purchase-fixture-list"><datalist id="purchase-fixture-list"></datalist><p data-scz-purchase-status></p>';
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
      input.value = 'panel';
      input.dispatchEvent(new Event('input', { bubbles: true }));
      await vi.waitFor(() => expect(form.querySelector('option')?.value).toBe('PANEL-550'));
      expect(form.querySelector('option')?.label).toContain('<b>Panel</b>');
      expect(form.querySelector('b')).toBeNull();
      expect(send.mock.calls[0]?.[0]).toBe('/management/purchases/products?q=panel');
      expect(send.mock.calls[0]?.[1]?.method).toBeUndefined();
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
  it('adds, removes, renumbers and navigates rows with exact subtotal', () => {
    const form = document.createElement('form');
    const row = `<tr data-scz-purchase-row><th></th><td><input data-scz-product-lookup data-scz-purchase-field="identifier"><datalist></datalist></td><td><input data-scz-purchase-field="quantity"></td><td><input data-scz-purchase-field="cost"></td><td data-scz-line-amount></td><td><button type="button" data-scz-remove-row>Remove</button></td></tr>`;
    form.innerHTML = `<table><tbody data-scz-purchase-rows>${row}</tbody></table><template data-scz-row-template>${row}</template><button type="button" data-scz-add-row>Add</button><button type="button" data-scz-add-ten>Add 10</button><input data-scz-row-count><span data-scz-purchase-subtotal></span><p data-scz-purchase-status></p>`;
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
      cost.dispatchEvent(new KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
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
