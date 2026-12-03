export type Entry = 'storefront' | 'management';

export function parseEntry(value: unknown): Entry | null {
  return value === 'storefront' || value === 'management' ? value : null;
}
