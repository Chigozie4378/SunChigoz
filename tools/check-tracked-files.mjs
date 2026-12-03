import { execFileSync } from 'node:child_process';
const git = (...args) => execFileSync('git', args, { maxBuffer: 32 * 1024 * 1024 });
let failures = 0;
for (const path of git('ls-files', '-z').toString('utf8').split('\0').filter(Boolean)) {
  const parts = path.toLowerCase().split('/');
  const name = parts.at(-1);
  if (parts.some((part) => ['vendor', 'node_modules', '.git'].includes(part)) ||
      (name.startsWith('.env') && path !== '.env.example') ||
      ['auth.json', 'credentials.json'].includes(name) ||
      /\.(?:pem|key|pfx|p12|sqlite|sql|log|dump)$/.test(name) ||
      path.toLowerCase().startsWith('public/build/') || path.toLowerCase() === 'public/hot') {
    console.error('STOP: prohibited tracked file category:', path);
    failures++;
    continue;
  }
  const data = git('show', ':' + path);
  if (/-----BEGIN (?:[A-Z0-9]+ )?PRIVATE KEY-----/.test(data.toString('utf8'))) {
    console.error('STOP: private key marker in tracked file:', path);
    failures++;
  }
}
if (failures) process.exit(1);
console.log('PASS: tracked-path and private-key-marker checks (limited scan)');
