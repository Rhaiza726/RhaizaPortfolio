import { mkdir, writeFile } from 'node:fs/promises';

const value = process.env.PORTFOLIO_ORIGIN;
let origin;
try {
  origin = new URL(value);
} catch {
  throw new Error('Set PORTFOLIO_ORIGIN to the public HTTPS origin of the PHP portfolio.');
}

if (origin.protocol !== 'https:' || origin.username || origin.password ||
    origin.pathname !== '/' || origin.search || origin.hash) {
  throw new Error('PORTFOLIO_ORIGIN must be a bare HTTPS origin such as https://portfolio.example.com.');
}

await mkdir('dist', { recursive: true });
await writeFile('dist/_redirects', [
  `/ ${origin.origin}/ 200!`,
  `/* ${origin.origin}/:splat 200!`,
  '',
].join('\n'));
