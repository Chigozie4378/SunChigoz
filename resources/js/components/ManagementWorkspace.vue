<script setup lang="ts">
import { computed, ref, watch } from 'vue';
import WorkspaceIcon from './WorkspaceIcon.vue';
import {
  initialSidebar,
  initialTheme,
  savePreference,
  searchPages,
  themes,
  type Page,
  type Sidebar,
} from '../workspace';

const props = defineProps<{
  name: string;
  role: string;
  branch: string;
  pages: Page[];
  csrf: string;
  currentPath?: string;
  hasPageContent?: boolean;
  pricingNotices?: number;
}>();
const noticeCount = computed(() => {
  const count = props.pricingNotices ?? 0;
  return props.pages.some((page) => page.id === 'pricing') && Number.isSafeInteger(count) && count > 0
    ? count
    : 0;
});
const noticeLabel = computed(() => (noticeCount.value > 99 ? '99+' : String(noticeCount.value)));
const activePage = computed(() => props.pages.find((page) => page.href === props.currentPath));
const administration = computed(() => props.hasPageContent === true);
const activeId = computed(() => (administration.value ? activePage.value?.id : 'overview'));
const activeMarker = (page: Page): 'page' | undefined => (page.id === activeId.value ? 'page' : undefined);
const pageTitle = computed(
  () => activePage.value?.label ?? (administration.value ? 'Management' : 'Overview'),
);
const theme = ref(initialTheme());
const sidebar = ref(initialSidebar());
const mobileOpen = ref(false);
const sidebarQuery = ref('');
const globalQuery = ref('');
const groups = computed(() => [...new Set(props.pages.map((page) => page.group))]);
const filtered = computed(() => searchPages(props.pages, sidebarQuery.value));
const results = computed(() => searchPages(props.pages, globalQuery.value));
const initials = computed(
  () =>
    props.name
      .trim()
      .split(/\s+/)
      .slice(0, 2)
      .map((part) => part.charAt(0).toUpperCase())
      .join('') || 'S',
);
watch(theme, (value) => savePreference('theme', value), { immediate: true });
watch(sidebar, (value) => savePreference('sidebar', value), { immediate: true });

function cycleSidebar() {
  const next: Record<Sidebar, Sidebar> = { expanded: 'compact', compact: 'hidden', hidden: 'expanded' };
  sidebar.value = next[sidebar.value];
  sidebarQuery.value = '';
}
</script>

<template>
  <div
    class="scz-shell"
    :data-theme="theme"
    :data-sidebar="sidebar"
    :data-mobile-open="mobileOpen"
    @keydown.esc="
      mobileOpen = false;
      globalQuery = '';
    "
  >
    <a class="scz-skip" href="#workspace-main">Skip to content</a>
    <button
      v-if="mobileOpen"
      class="scz-backdrop"
      aria-label="Close navigation"
      type="button"
      @click="mobileOpen = false"
    ></button>
    <aside id="workspace-sidebar" class="scz-sidebar" aria-label="Sidebar">
      <div class="scz-brand">
        <span class="scz-logo"><WorkspaceIcon name="sun" /></span>
        <div class="scz-nav-label"><strong>SunChigoz</strong><small>Enterprise</small></div>
        <button
          class="scz-mobile-close"
          type="button"
          aria-label="Close navigation"
          @click="mobileOpen = false"
        >
          ×
        </button>
      </div>
      <label class="scz-side-search scz-nav-label"
        ><WorkspaceIcon name="search" /><input
          v-model="sidebarQuery"
          type="search"
          placeholder="Find a menu..."
          aria-label="Filter sidebar links"
      /></label>
      <nav aria-label="Main navigation" class="scz-nav">
        <template v-for="group in groups" :key="group">
          <section v-if="filtered.some((page) => page.group === group)">
            <p class="scz-nav-group scz-nav-label">{{ group }}</p>
            <a
              v-for="page in filtered.filter((item) => item.group === group)"
              :key="page.id"
              :href="page.href"
              :aria-current="activeMarker(page)"
              :title="page.label"
              :aria-label="page.label"
              class="scz-nav-link"
              @click="mobileOpen = false"
              ><WorkspaceIcon :name="page.id" /><span class="scz-nav-label">{{ page.label }}</span
              ><span
                v-if="page.id === 'pricing' && noticeCount"
                class="scz-price-counter"
                :aria-label="`${noticeCount} pending price reviews`"
                >{{ noticeLabel }}</span
              ></a
            >
          </section>
        </template>
        <p v-if="!filtered.length" class="scz-nav-label scz-side-empty">No matching links.</p>
      </nav>
      <div class="scz-side-footer">
        <WorkspaceIcon name="account" />
        <div class="scz-nav-label">
          <strong>Secure management</strong><small>Development environment</small>
        </div>
      </div>
    </aside>
    <div class="scz-main-column">
      <header class="scz-topbar">
        <div class="scz-top-title">
          <button
            class="scz-icon-button scz-desktop-toggle"
            type="button"
            :aria-label="`Change sidebar layout (currently ${sidebar})`"
            aria-controls="workspace-sidebar"
            @click="cycleSidebar"
          >
            <WorkspaceIcon name="menu" />
          </button>
          <button
            class="scz-icon-button scz-mobile-toggle"
            type="button"
            aria-label="Toggle navigation"
            :aria-expanded="mobileOpen"
            aria-controls="workspace-sidebar"
            @click="mobileOpen = !mobileOpen"
          >
            <WorkspaceIcon name="menu" />
          </button>
          <div>
            <strong>{{ pageTitle }}</strong><small>Management workspace</small>
          </div>
        </div>
        <div class="scz-top-actions">
          <div class="scz-global-search">
            <label class="scz-search-field"
              ><WorkspaceIcon name="search" /><input
                v-model="globalQuery"
                type="search"
                placeholder="Search available pages..."
                aria-label="Search available pages"
            /></label>
            <div v-if="globalQuery.trim()" class="scz-search-results" aria-label="Search results">
              <p class="scz-search-caption">Available pages</p>
              <a v-for="page in results" :key="page.id" :href="page.href"
                ><WorkspaceIcon :name="page.id" />{{ page.label }}</a
              >
              <p v-if="!results.length" class="scz-search-caption">No matching pages.</p>
            </div>
          </div>
          <a
            v-if="noticeCount"
            class="scz-icon-button scz-price-notice"
            href="/management/purchases/pricing#cost-reviews"
            :aria-label="`${noticeCount} pending purchase price reviews`"
            :title="`${noticeCount} pending purchase price reviews`"
          >
            <WorkspaceIcon name="bell" /><span class="scz-price-counter">{{ noticeLabel }}</span>
          </a>
          <label class="scz-theme"
            ><span class="scz-visually-hidden">Theme</span
            ><select v-model="theme">
              <option v-for="choice in themes" :key="choice.id" :value="choice.id">{{ choice.label }}</option>
            </select></label
          >
          <div class="scz-profile">
            <span class="scz-avatar">{{ initials }}</span>
            <div>
              <strong>{{ name }}</strong><small class="capitalize">{{ role }}</small>
            </div>
          </div>
          <form method="post" action="/management/logout">
            <input type="hidden" name="_token" :value="csrf" /><button
              class="scz-icon-button"
              title="Sign out"
              aria-label="Sign out"
              type="submit"
            >
              <WorkspaceIcon name="logout" />
            </button>
          </form>
        </div>
      </header>
      <main id="workspace-main" class="scz-workspace-main" tabindex="-1">
        <div v-if="administration" class="scz-operational-page">
          <p class="scz-eyebrow">Management / {{ pageTitle }}</p>
          <div id="scz-content-outlet" v-once></div>
        </div>
        <div v-if="!administration" class="scz-page-heading">
          <div>
            <p class="scz-eyebrow">Management / Overview</p>
            <h1>Welcome, {{ name }}</h1>
            <p>Your company workspace and security controls.</p>
          </div>
          <span class="scz-status"><span></span>Local development</span>
        </div>
        <div v-if="!administration" class="scz-summary-grid">
          <article class="scz-card scz-summary">
            <span class="scz-summary-icon"><WorkspaceIcon name="branches" /></span>
            <div>
              <small>Current branch</small><strong>{{ branch }}</strong>
              <p>Assigned workspace</p>
            </div>
          </article>
          <article class="scz-card scz-summary">
            <span class="scz-summary-icon"><WorkspaceIcon name="devices" /></span>
            <div>
              <small>Computer</small><strong>Authorized</strong>
              <p>Verified on this request</p>
            </div>
          </article>
          <article class="scz-card scz-summary">
            <span class="scz-summary-icon"><WorkspaceIcon name="account" /></span>
            <div>
              <small>Employee access</small><strong class="capitalize">{{ role }}</strong>
              <p>Authenticated session</p>
            </div>
          </article>
          <article class="scz-card scz-summary">
            <span class="scz-summary-icon"><WorkspaceIcon name="overview" /></span>
            <div>
              <small>Available pages</small><strong>{{ pages.length }}</strong>
              <p>Current navigation</p>
            </div>
          </article>
        </div>
        <div v-if="!administration" class="scz-content-grid">
          <section class="scz-card scz-page-panel">
            <div class="scz-panel-heading">
              <div>
                <h2>Management workspaces</h2>
                <p>Open an available module or account setting.</p>
              </div>
              <span class="scz-count">{{ pages.length }} pages</span>
            </div>
            <div class="scz-table-scroll">
              <table>
                <thead>
                  <tr>
                    <th scope="col">Workspace</th>
                    <th scope="col">Category</th>
                    <th scope="col">Status</th>
                    <th scope="col">Action</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="page in pages" :key="page.id">
                    <td>
                      <span class="scz-table-name"><WorkspaceIcon :name="page.id" />{{ page.label }}</span>
                    </td>
                    <td>{{ page.group }}</td>
                    <td><span class="scz-pill">Available</span></td>
                    <td>
                      <a class="scz-open" :href="page.href">Open <WorkspaceIcon name="chevron" /></a>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>
          <aside class="scz-right-panel" aria-label="Workspace information">
            <section class="scz-card scz-insight">
              <h2>Security overview</h2>
              <p class="scz-muted">Current request</p>
              <div class="scz-security-row">
                <WorkspaceIcon name="devices" />
                <div><strong>Device verified</strong><small>Company certificate required</small></div>
              </div>
              <div class="scz-security-row">
                <WorkspaceIcon name="account" />
                <div><strong>Session authenticated</strong><small>Server-side authorization</small></div>
              </div>
              <a
                v-if="pages.some((page) => page.id === 'account')"
                class="scz-open"
                href="/management/account"
                >Account security <WorkspaceIcon name="chevron"
              /></a>
            </section>
            <section class="scz-card scz-insight">
              <h2>Business modules</h2>
              <p>
                Product master data is being introduced. Inventory, sales and accounting metrics will appear
                after their modules are implemented.
              </p>
              <span class="scz-count">Development preview</span>
            </section>
            <section class="scz-card scz-insight">
              <h2>Appearance</h2>
              <p>
                Choose any of the six approved themes using the top navigation. Appearance preferences are
                saved in this browser.
              </p>
            </section>
          </aside>
        </div>
        <footer class="scz-workspace-footer">
          SunChigoz Enterprise · Local development · No live trading authorized
        </footer>
      </main>
    </div>
  </div>
</template>
