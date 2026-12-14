import { createApp } from 'vue';
import FoundationStatus from './components/FoundationStatus.vue';
import { parseEntry } from './entry';
import ManagementWorkspace from './components/ManagementWorkspace.vue';
import StorefrontTheme from './components/StorefrontTheme.vue';
import WebAuthnReadiness from './components/WebAuthnReadiness.vue';
import AdminTableFilter from './components/AdminTableFilter.vue';
import { createAdminTableView, readPages } from './workspace';
import './media-upload';
import { mountPurchaseGrid } from './purchase-grid';
import { mountLiveSearch, mountProductSections } from './live-search';

export function mountManagementWorkspace(workspace: HTMLElement) {
  const csrf = workspace.querySelector<HTMLInputElement>('input[name="_token"]')?.value;
  const pages = readPages(workspace);
  if (!csrf || !pages.length) return;
  const pageContent = workspace.ownerDocument.querySelector<HTMLElement>('#scz-page-content');
  const currentPath = workspace.dataset.currentPath ?? workspace.ownerDocument.location.pathname;
  const fallback = Array.from(workspace.childNodes);
  const app = createApp(ManagementWorkspace, {
    name: workspace.dataset.name ?? '',
    role: workspace.dataset.role ?? '',
    branch: workspace.dataset.branch ?? '',
    pages,
    csrf,
    currentPath,
    hasPageContent: pageContent !== null,
    pricingNotices: Number(workspace.dataset.pricingNotices ?? 0),
  });
  let filterApp: ReturnType<typeof createApp> | undefined;
  try {
    app.mount(workspace);
    if (pageContent) {
      const outlet = workspace.querySelector<HTMLElement>('#scz-content-outlet');
      if (!outlet) throw new Error('Missing management content outlet');
      outlet.append(pageContent);
      const filterHost = pageContent.querySelector<HTMLElement>('[data-scz-table-filter]');
      const table = filterHost?.closest<HTMLElement>('.scz-admin-table');
      if (filterHost && table) {
        filterApp = createApp(AdminTableFilter, {
          label: 'Search employees',
          applyView: createAdminTableView(table),
        });
        filterApp.mount(filterHost);
      }
    }
  } catch {
    filterApp?.unmount();
    app.unmount();
    workspace.replaceChildren(...fallback);
    if (pageContent) workspace.after(pageContent);
    return;
  }
  return () => {
    filterApp?.unmount();
    if (pageContent) workspace.after(pageContent);
    app.unmount();
    workspace.replaceChildren(...fallback);
  };
}

const target = document.querySelector<HTMLElement>('#scz-foundation-status');
if (target) {
  const entry = parseEntry(target.dataset.entry);
  if (entry) createApp(FoundationStatus, { entry }).mount(target);
}

const workspace = document.querySelector<HTMLElement>('#scz-workspace');
if (workspace) mountManagementWorkspace(workspace);

const storefrontTheme = document.querySelector<HTMLElement>('#scz-storefront-theme');
if (storefrontTheme) createApp(StorefrontTheme).mount(storefrontTheme);

const webAuthnReadiness = document.querySelector<HTMLElement>('[data-scz-webauthn-readiness]');
if (webAuthnReadiness) createApp(WebAuthnReadiness).mount(webAuthnReadiness);

for (const form of document.querySelectorAll<HTMLFormElement>('form[data-scz-live-search]'))
  mountLiveSearch(form);
for (const form of document.querySelectorAll<HTMLFormElement>('form[data-scz-product-form]'))
  mountProductSections(form);

for (const form of document.querySelectorAll<HTMLFormElement>('form[data-scz-purchase-grid]'))
  mountPurchaseGrid(form);
