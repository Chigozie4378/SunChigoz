import { describe, expect, it, vi } from 'vitest';
import { mountPurchaseGrid } from '../../resources/js/purchase-grid';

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
      input.dispatchEvent(new Event('input'));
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
