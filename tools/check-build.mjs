import { readFileSync, existsSync, statSync } from 'node:fs';
import { resolve } from 'node:path';
const root = resolve('public/build');
const manifest = JSON.parse(readFileSync(resolve(root, 'manifest.json'), 'utf8'));
for (const key of ['resources/css/app.css', 'resources/js/app.ts']) {
  const entry = manifest[key];
  if (!entry || typeof entry.file !== 'string') throw new Error(`Missing build entry: ${key}`);
}
for (const entry of Object.values(manifest)) {
  for (const file of [entry.file, ...(entry.css ?? []), ...(entry.assets ?? [])]) {
    if (typeof file !== 'string' || !/^assets\/[a-zA-Z0-9_.-]+$/.test(file)) throw new Error('Unexpected asset path');
    const path = resolve(root, file);
    if (!existsSync(path) || !statSync(path).isFile() || statSync(path).size === 0) throw new Error('Missing build asset');
  }
}
console.log('PASS: compiled CSS and JS manifest and asset files');
