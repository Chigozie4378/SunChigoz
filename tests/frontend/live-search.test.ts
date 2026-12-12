import { describe, expect, it } from 'vitest';
import { mountProductSections, searchUrl } from '../../resources/js/live-search';

describe('catalogue navigation', () => {
  it('preserves filters and resets pagination for a new search', () => {
    const form = document.createElement('form');
    form.action = '/management/gallery?page=3';
    form.innerHTML =
      '<input name="q" value="solar panel"><input name="usage" value="used"><input name="page" value="3">';
    const url = searchUrl(form);
    expect(url.pathname).toBe('/management/gallery');
    expect(url.searchParams.get('q')).toBe('solar panel');
    expect(url.searchParams.get('usage')).toBe('used');
    expect(url.searchParams.has('page')).toBe(false);
  });

  it('changes panels without losing or disabling their input values', () => {
    const form = document.createElement('form');
    form.innerHTML =
      '<nav data-scz-form-nav hidden><button type="button" data-scz-show-step="basic">Basic</button><button type="button" data-scz-show-step="units">Units</button></nav><fieldset data-scz-step="basic"><input name="name" value="Panel"></fieldset><fieldset data-scz-step="units"><input name="unit" value="PCS" required></fieldset>';
    mountProductSections(form);
    const units = form.querySelector<HTMLElement>('[data-scz-step="units"]');
    expect(units?.hidden).toBe(true);
    form.querySelector<HTMLButtonElement>('[data-scz-show-step="units"]')?.click();
    expect(units?.hidden).toBe(false);
    expect(new FormData(form).get('name')).toBe('Panel');
    expect(new FormData(form).get('unit')).toBe('PCS');
    form.querySelector<HTMLInputElement>('[name="name"]')?.dispatchEvent(new Event('invalid'));
    expect(units?.hidden).toBe(true);
  });
});
