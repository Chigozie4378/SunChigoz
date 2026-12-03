import { mount } from '@vue/test-utils';
import { describe, expect, it } from 'vitest';
import FoundationStatus from '../../resources/js/components/FoundationStatus.vue';
import { parseEntry } from '../../resources/js/entry';

describe('foundation component', () => {
  it('accepts only the two server-rendered entries', () => {
    expect(parseEntry('storefront')).toBe('storefront');
    expect(parseEntry('management')).toBe('management');
    expect(parseEntry('unknown')).toBeNull();
    expect(parseEntry(undefined)).toBeNull();
  });

  it('provides an accessible expandable status', async () => {
    const wrapper = mount(FoundationStatus, { props: { entry: 'management' } });
    expect(wrapper.text()).toContain('Management entry');
    const button = wrapper.get('button');
    expect(button.attributes('aria-expanded')).toBe('false');
    await button.trigger('click');
    expect(button.attributes('aria-expanded')).toBe('true');
    expect(wrapper.get('#scz-foundation-details').isVisible()).toBe(true);
    await button.trigger('click');
    expect(wrapper.get('#scz-foundation-details').isVisible()).toBe(false);
    wrapper.unmount();
  });

  it('renders the public entry independently', () => {
    const wrapper = mount(FoundationStatus, { props: { entry: 'storefront' } });
    expect(wrapper.text()).toContain('Public entry');
    expect(wrapper.text()).not.toContain('Management entry');
    wrapper.unmount();
  });
});
