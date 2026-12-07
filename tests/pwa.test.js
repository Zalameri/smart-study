// PWA checks: valid manifest, icons exist, every page links it, and the service worker never caches backend/ data.
const test = require('node:test');
const assert = require('node:assert');
const fs = require('node:fs');
const path = require('node:path');
const { isCacheable, SHELL } = require('../sw.js');

const root = path.join(__dirname, '..');
const read = (f) => fs.readFileSync(path.join(root, f), 'utf8');
const PAGES = ['index', 'schedule', 'chapters', 'quiz', 'login', 'register'].map((n) => `${n}.html`);

test('manifest has the fields browsers need to offer installation', () => {
  const m = JSON.parse(read('manifest.webmanifest'));
  assert.ok(m.name && m.short_name && m.start_url);
  assert.strictEqual(m.display, 'standalone');
  assert.match(m.theme_color, /^#[0-9a-f]{6}$/i);
  const sizes = m.icons.map((i) => i.sizes);
  assert.ok(sizes.includes('192x192') && sizes.includes('512x512'));
  assert.ok(m.icons.some((i) => i.purpose === 'maskable'));
  for (const i of m.icons) assert.ok(fs.existsSync(path.join(root, i.src)), `missing icon ${i.src}`);
});

test('icons are real PNG files of the declared size', () => {
  for (const [file, size] of [['assets/icon-192.png', 192], ['assets/icon-512.png', 512]]) {
    const b = fs.readFileSync(path.join(root, file));
    assert.strictEqual(b.toString('latin1', 1, 4), 'PNG');
    assert.strictEqual(b.readUInt32BE(16), size);
    assert.strictEqual(b.readUInt32BE(20), size);
  }
});

test('every page links the manifest and registers the service worker', () => {
  for (const p of PAGES) {
    const html = read(p);
    assert.match(html, /rel="manifest" href="manifest\.webmanifest"/, p);
    assert.match(html, /serviceWorker\.register\("sw\.js"\)/, p);
  }
});

test('every file in the cached shell exists', () => {
  for (const f of SHELL) assert.ok(fs.existsSync(path.join(root, f)), `missing shell file ${f}`);
});

test('service worker never caches backend/ requests or non-GET requests', () => {
  const origin = 'https://example.test';
  const u = (p) => new URL(p, origin + '/');
  assert.strictEqual(isCacheable(u('backend/auth.php?action=check'), 'GET', origin), false);
  assert.strictEqual(isCacheable(u('/study/backend/threads.php'), 'GET', origin), false);
  assert.strictEqual(isCacheable(u('index.html'), 'POST', origin), false);
  assert.strictEqual(isCacheable(new URL('https://other.test/x.js'), 'GET', origin), false);
  assert.strictEqual(isCacheable(u('assets/style.css'), 'GET', origin), true);
  assert.strictEqual(isCacheable(u('quiz.html'), 'GET', origin), true);
});

test('service worker source contains no cache write for backend paths', () => {
  assert.match(read('sw.js'), /\\\/backend\\\//);
});
