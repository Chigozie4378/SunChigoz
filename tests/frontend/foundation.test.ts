import { createApp, nextTick } from 'vue';
import { describe, expect, it } from 'vitest';
import FoundationStatus from '../../resources/js/components/FoundationStatus.vue';
import { parseEntry, type Entry } from '../../resources/js/entry';

function mountEntry(entry: Entry) {
  const host = document.createElement('div');
  document.body.appendChild(host);
  const app = createApp(FoundationStatus, { entry });
  app.mount(host);
  return {
    host,
    unmount() {
      try {
        app.unmount();
      } finally {
        host.remove();
      }
    },
  };
}

describe('foundation component', () => {
  it('accepts only the two server-rendered entries', () => {
    expect(parseEntry('storefront')).toBe('storefront');
    expect(parseEntry('management')).toBe('management');
    expect(parseEntry('unknown')).toBeNull();
    expect(parseEntry(undefined)).toBeNull();
  });

  it('provides an accessible expandable status', async () => {
    const { host, unmount } = mountEntry('management');
    try {
      expect(host.textContent).toContain('Management entry');
      const button = host.querySelector<HTMLButtonElement>('button');
      const details = host.querySelector<HTMLElement>('#scz-foundation-details');
      if (!button || !details) throw new Error('Missing foundation disclosure elements');
      expect(document.body.contains(details)).toBe(true);
      expect(button.getAttribute('aria-controls')).toBe(details.id);
      expect(button.getAttribute('aria-expanded')).toBe('false');
      expect(details.style.display).toBe('none');
      expect(button.textContent?.trim()).toBe('View foundation details');
      await nextTick();
      button.click();
      await nextTick();
      expect(button.getAttribute('aria-expanded')).toBe('true');
      expect(button.textContent?.trim()).toBe('Hide details');
      expect(details.style.display).not.toBe('none');
      expect(details.textContent).toContain('Vue is active.');
      button.click();
      await nextTick();
      expect(button.getAttribute('aria-expanded')).toBe('false');
      expect(button.textContent?.trim()).toBe('View foundation details');
      expect(details.style.display).toBe('none');
    } finally {
      unmount();
    }
  });

  it('renders the public entry independently', () => {
    const { host, unmount } = mountEntry('storefront');
    try {
      expect(host.textContent).toContain('Public entry');
      expect(host.textContent).not.toContain('Management entry');
    } finally {
      unmount();
    }
  });
});
