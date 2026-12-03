import { createApp } from 'vue';
import FoundationStatus from './components/FoundationStatus.vue';
import { parseEntry } from './entry';

const target = document.querySelector<HTMLElement>('#scz-foundation-status');
if (target) {
  const entry = parseEntry(target.dataset.entry);
  if (entry) createApp(FoundationStatus, { entry }).mount(target);
}
