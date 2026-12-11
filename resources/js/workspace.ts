export const themes = [
  { id: 'white-blue', label: 'White & Blue' },
  { id: 'blue-white', label: 'Blue & White' },
  { id: 'green-white', label: 'Green & White' },
  { id: 'white-green', label: 'White & Green' },
  { id: 'dark-blue-white', label: 'Dark Blue & White' },
  { id: 'dark', label: 'Dark Mode' },
] as const;

export type Theme = (typeof themes)[number]['id'];
export type Sidebar = 'expanded' | 'compact' | 'hidden';
export type Page = { id: string; label: string; href: string; group: string };

const destinations: Record<string, string> = {
  overview: '/management/workspace',
  staff: '/management/staff',
  access: '/management/access',
  branches: '/management/branches',
  devices: '/management/devices',
  account: '/management/account',
  sessions: '/management/sessions',
};

export function readPages(host: HTMLElement): Page[] {
  return Array.from(host.querySelectorAll<HTMLAnchorElement>('a[data-page]')).flatMap((a) => {
    const id = a.dataset.page ?? '';
    const href = a.getAttribute('href') ?? '';
    const label = a.textContent?.trim() ?? '';
    const group = a.dataset.group ?? '';
    return destinations[id] === href && label && group ? [{ id, label, href, group }] : [];
  });
}

export function searchPages(pages: readonly Page[], query: string): Page[] {
  const term = query.trim().toLowerCase();
  return pages.filter((page) => `${page.label} ${page.group}`.toLowerCase().includes(term));
}

export function readPreference(key: string): string | null {
  try {
    return localStorage.getItem(`scz.ui.${key}`);
  } catch {
    return null;
  }
}

export function savePreference(key: string, value: string): void {
  try {
    localStorage.setItem(`scz.ui.${key}`, value);
  } catch {
    // The interface remains usable when browser storage is unavailable.
  }
}

export function initialTheme(): Theme {
  return themes.find((theme) => theme.id === readPreference('theme'))?.id ?? 'white-blue';
}

export function initialSidebar(): Sidebar {
  const value = readPreference('sidebar');
  return value === 'compact' || value === 'hidden' ? value : 'expanded';
}

// Filter only the already authorized server-rendered rows; never fetch or persist employee data.
export function filterAdminRows(host: HTMLElement, query: string): number {
  const term = query.trim().toLowerCase();
  let visible = 0;
  for (const row of host.querySelectorAll<HTMLElement>('[data-scz-row]')) {
    row.hidden = !(row.dataset.sczRow ?? '').toLowerCase().includes(term);
    if (!row.hidden) visible += 1;
  }
  return visible;
}
