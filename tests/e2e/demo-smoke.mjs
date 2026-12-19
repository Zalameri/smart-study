// Browser smoke test for demo mode (?demo=1): no PHP or MySQL needed.
// Also checks that no page scrolls horizontally at phone width (360 px).
// Not part of CI (CI cannot be changed by the automation); run it by hand:
//   npm i --no-save playwright   (or use a global Playwright)  then  node tests/e2e/demo-smoke.mjs
import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { createRequire } from 'node:module';

const root = path.join(path.dirname(fileURLToPath(import.meta.url)), '..', '..');
const require = createRequire(import.meta.url);
let chromium;
try { ({ chromium } = require('playwright')); }
catch { ({ chromium } = require(path.join(process.env.PLAYWRIGHT_DIR || '/opt/node22/lib/node_modules', 'playwright'))); }

const types = { '.html': 'text/html', '.js': 'text/javascript', '.css': 'text/css', '.json': 'application/json', '.png': 'image/png', '.svg': 'image/svg+xml' };
const server = http.createServer((req, res) => {
  const file = path.join(root, decodeURIComponent(new URL(req.url, 'http://x').pathname).replace(/^\/$/, '/index.html'));
  if (!file.startsWith(root) || !fs.existsSync(file) || fs.statSync(file).isDirectory()) { res.writeHead(404); return res.end(); }
  res.writeHead(200, { 'content-type': types[path.extname(file)] || 'application/octet-stream' });
  fs.createReadStream(file).pipe(res);
});
await new Promise((r) => server.listen(0, '127.0.0.1', r));
const base = `http://127.0.0.1:${server.address().port}`;

// page -> text that must appear once the demo data has loaded
const CHECKS = [
  ['index.html', 'Data Structures'],
  ['schedule.html', 'Room 204'],
  ['chapters.html', 'Binary trees'],
  ['quiz.html', 'Q1.'],
];

const browser = await chromium.launch();
let failed = 0;
for (const [page, text] of CHECKS) {
  const ctx = await browser.newContext({ viewport: { width: 360, height: 800 } });
  const p = await ctx.newPage();
  const errors = [];
  p.on('pageerror', (e) => errors.push(e.message));
  await p.goto(`${base}/${page}?demo=1`);
  let ok = true, why = '';
  try { await p.getByText(text).first().waitFor({ timeout: 5000 }); }
  catch { ok = false; why = `text "${text}" not found`; }
  // Phone-width check: the page must not scroll sideways at 360 px.
  if (ok) {
    const { scroll, client } = await p.evaluate(() => ({
      scroll: document.documentElement.scrollWidth, client: document.documentElement.clientWidth }));
    if (scroll > client) { ok = false; why = `horizontal overflow at 360px (scrollWidth ${scroll} > ${client})`; }
  }
  if (errors.length) { ok = false; why += ` JS errors: ${errors.join('; ')}`; }
  console.log(`${ok ? 'PASS' : 'FAIL'} ${page}${why ? ' - ' + why : ''}`);
  if (!ok) failed++;
  await ctx.close();
}
await browser.close();
server.close();
process.exit(failed ? 1 : 0);
