import { describe, expect, it, vi } from 'vitest';
import { imageName, mountBulkUpload } from '../../resources/js/media-upload';

function fixture(send: typeof fetch, previews?: Parameters<typeof mountBulkUpload>[3]) {
  const form = document.createElement('form');
  form.action = '/management/gallery/upload';
  form.innerHTML = '<input name="_token" value="csrf"><input name="product" value="product">';
  const root = document.createElement('section');
  root.hidden = true;
  root.innerHTML =
    '<div data-scz-drop-zone><input type="file" multiple data-scz-bulk-files></div><ul data-scz-bulk-list></ul><p data-scz-bulk-summary></p><button data-scz-bulk-start></button><button data-scz-bulk-clear></button><button data-scz-bulk-refresh></button>';
  mountBulkUpload(root, form, send, previews);
  const drop = (files: File[]) => {
    const event = new Event('drop', { cancelable: true });
    Object.defineProperty(event, 'dataTransfer', { value: { files } });
    root.querySelector('[data-scz-drop-zone]')?.dispatchEvent(event);
  };
  return { root, drop, start: () => root.querySelector<HTMLButtonElement>('[data-scz-bulk-start]')?.click() };
}
const file = (name: string, type = 'image/png') => new File(['image'], name, { type });
const result = (saved: boolean) =>
  new Response(JSON.stringify({ saved, message: saved ? 'Saved' : 'Duplicate' }), {
    status: saved ? 200 : 422,
    headers: { 'content-type': 'application/json' },
  });

describe('gallery multiple image upload', () => {
  it('derives a safe editable name', () => {
    expect(imageName('Panel 1.JPG')).toBe('Panel 1');
    expect(imageName('.png')).toBe('Image');
  });
  it('queues selected and dropped files, excludes duplicates and unsupported types, allows removal', () => {
    const send = vi.fn<typeof fetch>();
    const { root, drop } = fixture(send);
    const first = file('panel.png');
    const input = root.querySelector<HTMLInputElement>('[data-scz-bulk-files]')!;
    Object.defineProperty(input, 'files', { value: [first] });
    input.dispatchEvent(new Event('change'));
    drop([first, file('bad.svg', 'image/svg+xml'), file('battery.png')]);
    expect(root.querySelectorAll('li')).toHaveLength(2);
    root.querySelector<HTMLButtonElement>('li button')?.click();
    expect(root.querySelectorAll('li')).toHaveLength(1);
    expect(send).not.toHaveBeenCalled();
  });
  it('shows local previews and releases their URLs on removal and clear without uploading', () => {
    const send = vi.fn<typeof fetch>();
    const create = vi.fn((asset: File) => `blob:fixture/${asset.name}`);
    const release = vi.fn<(url: string) => void>();
    const { root, drop } = fixture(send, { create, release });
    drop([file('one.png'), file('two.png')]);
    expect(root.querySelectorAll('li img')).toHaveLength(2);
    expect(root.querySelector('li img')?.getAttribute('src')).toBe('blob:fixture/one.png');
    root.querySelector<HTMLButtonElement>('li button')?.click();
    expect(release).toHaveBeenCalledWith('blob:fixture/one.png');
    root.querySelector<HTMLButtonElement>('[data-scz-bulk-clear]')?.click();
    expect(release).toHaveBeenCalledWith('blob:fixture/two.png');
    expect(root.querySelectorAll('li img')).toHaveLength(0);
    expect(send).not.toHaveBeenCalled();
  });
  it('sends one file per request with existing token and edited name; continues after a validation error', async () => {
    const send = vi
      .fn<typeof fetch>()
      .mockResolvedValueOnce(result(false))
      .mockResolvedValueOnce(result(true));
    const { root, drop, start } = fixture(send);
    drop([file('one.png'), file('two.png')]);
    const name = root.querySelector<HTMLInputElement>('li input')!;
    name.value = 'Edited';
    name.dispatchEvent(new Event('input'));
    start();
    await vi.waitFor(() => expect(root.textContent).toContain('1 saved · 1 rejected'));
    expect(send).toHaveBeenCalledTimes(2);
    const body = send.mock.calls[0]?.[1]?.body;
    if (!(body instanceof FormData)) {
      throw new Error('Expected upload FormData');
    }
    expect(body.get('_token')).toBe('csrf');
    expect(body.get('product')).toBe('product');
    expect(body.get('name')).toBe('Edited');
    expect(body.getAll('asset')).toHaveLength(1);
  });
  it('stops on unexpected authorization or network response without automatically retrying', async () => {
    const send = vi.fn<typeof fetch>().mockResolvedValueOnce(new Response('', { status: 403 }));
    const { root, drop, start } = fixture(send);
    drop([file('one.png'), file('two.png')]);
    start();
    await vi.waitFor(() => expect(root.textContent).toContain('Queue stopped'));
    expect(send).toHaveBeenCalledTimes(1);
    expect(root.textContent).toContain('1 not sent');
  });
});
