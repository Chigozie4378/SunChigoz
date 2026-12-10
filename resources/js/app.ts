import { createApp } from 'vue';
import FoundationStatus from './components/FoundationStatus.vue';
import { parseEntry } from './entry';
import ManagementWorkspace from './components/ManagementWorkspace.vue';
import { readPages } from './workspace';

const target = document.querySelector<HTMLElement>('#scz-foundation-status');
if (target) {
  const entry = parseEntry(target.dataset.entry);
  if (entry) createApp(FoundationStatus, { entry }).mount(target);
}

const workspace = document.querySelector<HTMLElement>('#scz-workspace');
if (workspace) {
  const csrf = workspace.querySelector<HTMLInputElement>('input[name="_token"]')?.value;
  const pages = readPages(workspace);
  if (csrf && pages.length) {
    createApp(ManagementWorkspace, {
      name: workspace.dataset.name ?? '',
      role: workspace.dataset.role ?? '',
      branch: workspace.dataset.branch ?? '',
      pages,
      csrf,
    }).mount(workspace);
  }
}
