import { createApp, nextTick } from 'vue';
import { describe, expect, it } from 'vitest';
import ManagementWorkspace from '../../resources/js/components/ManagementWorkspace.vue';
import { readPages, searchPages, themes, type Page } from '../../resources/js/workspace';

const pages: Page[] = [
  { id: 'overview', label: 'Overview', href: '/management/workspace', group: 'Workspace' },
  { id: 'account', label: 'Account security', href: '/management/account', group: 'Personal' },
];

describe('management workspace', () => {
  it('retains only provided known routes and filters pages without expanding access', () => {
    const host = document.createElement('div');
    host.innerHTML =
      '<a data-page="account" data-group="Personal" href="/management/account">Account security</a><a data-page="staff" data-group="Administration" href="https://example.invalid">Employees</a>';
    expect(readPages(host)).toEqual([pages[1]]);
    expect(searchPages(pages, 'ACCOUNT')).toEqual([pages[1]]);
    expect(searchPages(pages, 'Employees')).toEqual([]);
  });

  it('supports six themes and all three desktop sidebar states, without storing credentials', async () => {
    localStorage.clear();
    const host = document.createElement('div');
    document.body.appendChild(host);
    const app = createApp(ManagementWorkspace, {
      name: 'ExampleEmployee',
      role: 'staff',
      branch: 'Example Branch',
      pages,
      csrf: 'fixture',
    });
    app.mount(host);
    try {
      const shell = host.querySelector('.scz-shell');
      const select = host.querySelector('select');
      const toggle = host.querySelector<HTMLButtonElement>('.scz-desktop-toggle');
      const search = host.querySelector<HTMLInputElement>('input[aria-label="Search available pages"]');
      if (!shell || !select || !toggle || !search) throw new Error('Missing workspace controls');
      expect(select.options.length).toBe(6);
      expect(themes.length).toBe(6);
      expect(shell.getAttribute('data-theme')).toBe('white-blue');
      for (const theme of themes) {
        select.value = theme.id;
        select.dispatchEvent(new Event('change'));
        await nextTick();
        expect(shell.getAttribute('data-theme')).toBe(theme.id);
        expect(localStorage.getItem('scz.ui.theme')).toBe(theme.id);
      }
      for (const state of ['compact', 'hidden', 'expanded']) {
        toggle.click();
        await nextTick();
        expect(shell.getAttribute('data-sidebar')).toBe(state);
      }
      search.value = 'account';
      search.dispatchEvent(new Event('input'));
      await nextTick();
      expect(host.querySelector('.scz-search-results')?.textContent).toContain('Account security');
      expect(host.querySelector('a[href="/management/staff"]')).toBeNull();
      expect(Object.keys(localStorage).sort()).toEqual(['scz.ui.sidebar', 'scz.ui.theme']);
    } finally {
      app.unmount();
      host.remove();
      localStorage.clear();
    }
  });
});
