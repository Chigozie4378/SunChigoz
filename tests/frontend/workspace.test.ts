import { createApp, nextTick } from 'vue';
import { describe, expect, it } from 'vitest';
import { mountManagementWorkspace } from '../../resources/js/app';
import ManagementWorkspace from '../../resources/js/components/ManagementWorkspace.vue';
import { filterAdminRows, readPages, searchPages, themes, type Page } from '../../resources/js/workspace';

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

  it('retains pricing navigation and shows only authorized pricing notices', () => {
    const host = document.createElement('div');
    host.innerHTML =
      '<a data-page="pricing" data-group="Business" href="/management/purchases/pricing">Purchase account &amp; pricing</a>';
    const pricing = readPages(host);
    expect(pricing.map((page) => page.id)).toEqual(['pricing']);
    for (const authorized of [true, false]) {
      const app = createApp(ManagementWorkspace, {
        name: 'PricingFixture',
        role: 'manager',
        branch: 'Fixture',
        pages: authorized ? pricing : pages,
        csrf: 'fixture',
        pricingNotices: 4,
      });
      app.mount(host);
      try {
        expect(host.querySelector('.scz-price-notice')?.getAttribute('href') ?? null).toBe(
          authorized ? '/management/purchases/pricing#cost-reviews' : null,
        );
        expect(host.querySelectorAll('.scz-price-counter').length).toBe(authorized ? 2 : 0);
      } finally {
        app.unmount();
      }
    }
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

  it('renders active administration navigation, a content outlet and CSRF sign-out', () => {
    const host = document.createElement('div');
    const app = createApp(ManagementWorkspace, {
      name: 'ExampleEmployee',
      role: 'staff',
      branch: 'Example Branch',
      pages,
      csrf: 'fixture',
      currentPath: '/management/account',
      hasPageContent: true,
    });
    app.mount(host);
    try {
      expect(host.querySelector('[aria-current="page"]')?.getAttribute('href')).toBe('/management/account');
      expect(host.querySelector('#scz-content-outlet')).not.toBeNull();
      expect(host.querySelector('.scz-summary-grid')).toBeNull();
      expect(
        host.querySelector<HTMLInputElement>('form[action="/management/logout"] input[name="_token"]')?.value,
      ).toBe('fixture');
    } finally {
      app.unmount();
      localStorage.clear();
    }
  });

  it('filters only existing rows without changing the original forms or input values', () => {
    const host = document.createElement('div');
    host.innerHTML =
      '<section data-scz-row="First employee"><form method="post" action="/management/staff/1/suspend"><input name="_token" value="fixture"></form></section><section data-scz-row="Second employee"></section>';
    const first = host.querySelector('form');
    expect(filterAdminRows(host, 'second')).toBe(1);
    expect(host.querySelector<HTMLElement>('[data-scz-row]')?.hidden).toBe(true);
    expect(filterAdminRows(host, '')).toBe(2);
    expect(host.querySelector('form')).toBe(first);
    expect(first?.querySelector('input')?.value).toBe('fixture');
  });

  it('mounts the actual server form inside the shared shell for every administration page', async () => {
    const routes = [
      ['catalogue', 'Product catalogue'],
      ['gallery', 'Media gallery'],
      ['purchases', 'Purchases & suppliers'],
      ['staff', 'Employees'],
      ['access', 'Roles and permissions'],
      ['branches', 'Branches and terminals'],
      ['devices', 'Authorized computers'],
      ['account', 'Account security'],
      ['sessions', 'My sessions'],
    ];
    for (const [id, title] of routes) {
      const host = document.createElement('div');
      const content = document.createElement('div');
      host.dataset.currentPath = `/management/${id}`;
      host.innerHTML = `<nav><a data-page="overview" data-group="Workspace" href="/management/workspace">Overview</a><a data-page="${id}" data-group="Administration" href="/management/${id}">${title}</a><form><input type="hidden" name="_token" value="fixture"></form></nav>`;
      content.id = 'scz-page-content';
      content.innerHTML =
        '<h1>Actual page</h1><form method="post" action="/management/fixture"><input name="_token" value="fixture"><input name="code" value="123456"></form>';
      document.body.append(host, content);
      const form = content.querySelector('form');
      let cleanup: ReturnType<typeof mountManagementWorkspace> = undefined;
      try {
        cleanup = mountManagementWorkspace(host);
        expect(cleanup).toBeTypeOf('function');
        expect(host.querySelector('#scz-content-outlet #scz-page-content')).toBe(content);
        expect(host.querySelector('#scz-content-outlet form')).toBe(form);
        expect(host.querySelector('.scz-summary-grid')).toBeNull();
        expect(host.querySelector('.scz-content-grid')).toBeNull();
        expect(host.querySelector('[aria-current="page"]')?.getAttribute('href')).toBe(`/management/${id}`);
        expect(host.querySelector('.scz-top-title strong')?.textContent).toBe(title);
        const theme = host.querySelector<HTMLSelectElement>('.scz-theme select');
        if (!theme) throw new Error('Missing theme selector');
        theme.value = 'dark';
        theme.dispatchEvent(new Event('change'));
        await nextTick();
        expect(host.querySelector('.scz-shell')?.getAttribute('data-theme')).toBe('dark');
        expect(host.querySelector('#scz-content-outlet form')).toBe(form);
        expect(form?.querySelector<HTMLInputElement>('input[name="code"]')?.value).toBe('123456');
        expect(form?.getAttribute('action')).toBe('/management/fixture');
      } finally {
        cleanup?.();
        host.remove();
        content.remove();
        localStorage.clear();
      }
    }
  });
});
