import { createApp, nextTick } from 'vue';
import { describe, expect, it } from 'vitest';
import StorefrontTheme from '../../resources/js/components/StorefrontTheme.vue';
import { createAdminTableView, themes } from '../../resources/js/workspace';

describe('storefront and table foundation', () => {
  it('uses the independent storefront preference and supports all six themes', async () => {
    localStorage.clear();
    const root = document.createElement('div');
    const host = document.createElement('div');
    root.id = 'scz-storefront';
    root.append(host);
    document.body.append(root);
    localStorage.setItem('scz.ui.theme', 'dark');
    const app = createApp(StorefrontTheme);
    try {
      app.mount(host);
      expect(root.dataset.theme).toBe('green-white');
      const select = host.querySelector('select');
      if (!select) throw new Error('Missing theme selector');
      for (const theme of themes) {
        select.value = theme.id;
        select.dispatchEvent(new Event('change'));
        await nextTick();
        expect(root.dataset.theme).toBe(theme.id);
        expect(localStorage.getItem('scz.ui.storefront-theme')).toBe(theme.id);
        expect(localStorage.getItem('scz.ui.theme')).toBe('dark');
      }
    } finally {
      app.unmount();
      root.remove();
      localStorage.clear();
    }
  });

  it('sorts and paginates authorized rows without replacing the existing forms', () => {
    const host = document.createElement('div');
    const table = document.createElement('table');
    const body = table.createTBody();
    host.append(table);
    for (let i = 15; i > 0; i--) {
      const row = body.insertRow();
      row.dataset.sczRow = `Employee ${String(i).padStart(2, '0')}`;
      row.insertCell().textContent = row.dataset.sczRow;
      const form = document.createElement('form');
      const input = document.createElement('input');
      input.value = 'fixture';
      form.append(input);
      row.insertCell().append(form);
    }
    const form = body.querySelector('form');
    const apply = createAdminTableView(host);
    expect(apply({ query: '', sort: 'name-asc', page: 2, size: 10 })).toEqual({
      count: 15,
      pages: 2,
      page: 2,
    });
    expect(body.querySelectorAll('tr:not([hidden])')).toHaveLength(5);
    expect(body.rows[0]?.cells[0]?.textContent).toBe('Employee 01');
    expect(form?.querySelector('input')?.value).toBe('fixture');
    expect(body.contains(form)).toBe(true);
    expect(apply({ query: 'Employee 01', sort: 'original', page: 99, size: 10 })).toEqual({
      count: 1,
      pages: 1,
      page: 1,
    });
    expect(body.querySelectorAll('tr:not([hidden])')).toHaveLength(1);
  });
});
