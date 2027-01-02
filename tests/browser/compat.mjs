/**
 * Browser checks for a throwaway site running Walkridge with the demo pages published.
 *
 *   npm i --no-save playwright axe-core
 *   npx playwright install chromium
 *   BASE_URL=http://localhost:8080 node tests/browser/compat.mjs
 *
 * Needs WooCommerce, the demo content, "Hello world!" and "Sample Page", and admin/admin123
 * (ADMIN_USER / ADMIN_PASS). If Walkridge Bookings is active, set TOUR to a tour slug with an
 * open departure. Without one, the calendar check is reported as skipped. It creates two draft pages. Never point it at a live site.
 */
import { createRequire } from 'node:module';
import { readFileSync } from 'node:fs';

const require = createRequire(import.meta.url);
const { chromium } = require('playwright');
const axe = readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');

const base = process.env.BASE_URL || 'http://localhost:8080';
const tour = process.env.TOUR || 'battlefield-highlights-walking-tour';
const host = new URL(base).hostname;
if (!['localhost', '127.0.0.1'].includes(host)) throw new Error(`Refusing to run against ${host}`);

const failures = [];
let passed = 0;
function check(name, ok, detail = '') {
  if (ok) passed++;
  else {
    failures.push(name);
    console.log(`FAIL  ${name}  ${typeof detail === 'string' ? detail : JSON.stringify(detail)}`);
  }
}

// WooCommerce's and the browser's own messages. Everything else must be silent.
const ignore = /ERR_TUNNEL|ERR_INTERNET|ERR_NAME|sandbox attribute|\[WooCommerce\]|unload is not allowed|added to the iframe incorrectly/;

const browser = await chromium.launch();

async function open(context) {
  const page = await context.newPage();
  page.problems = [];
  page.on('console', (m) => {
    if (['error', 'warning'].includes(m.type()) && !ignore.test(m.text()) && !/status of 404/.test(m.text())) page.problems.push(m.text().slice(0, 200));
  });
  page.on('pageerror', (e) => page.problems.push(`uncaught: ${e.message.slice(0, 200)}`));
  page.on('response', (r) => {
    if (r.status() >= 400 && r.url().startsWith(base) && r.request().resourceType() !== 'document') page.problems.push(`${r.status()} ${r.url()}`);
  });
  return page;
}

/* ── Front end: every template, phone and desktop, light and dark ─────────── */
const paths = ['/', '/tours/', '/guides/', '/area/', '/contact/', '/refund-policy/', '/shop/', `/product/${tour}/`,
  '/cart/', '/checkout/', '/my-account/', '/sample-page/', '/hello-world/', '/?s=tour', '/?s=zzzz', '/category/uncategorized/', '/not-a-page/'];

async function front([path, width, theme]) {
  const context = await browser.newContext({ viewport: { width, height: 900 } });
  await context.addInitScript((t) => localStorage.setItem('wr-theme-pref', t), theme);
  const page = await open(context);
  const name = `${path} ${width}px ${theme}`;
  // WooCommerce sends an empty checkout to the cart page, so put something in the cart first.
  if (path === '/checkout/') {
    await page.goto(`${base}/shop/`);
    await page.waitForLoadState('networkidle'); // The mini cart sets the session cookie.
    const added = await page.evaluate(async () => {
      const api = (p, o) => fetch(`/?rest_route=/wc/store/v1/${p}`, o);
      const nonce = (await api('cart')).headers.get('Nonce');
      for (const product of await (await api('products&type=simple')).json()) {
        const r = await api('cart/add-item', { method: 'POST', headers: { 'Content-Type': 'application/json', Nonce: nonce }, body: JSON.stringify({ id: product.id, quantity: 1 }) });
        if (r.ok) return true;
      }
      return false;
    });
    check(`${name}: cart filled for the checkout`, added);
    page.problems = [];
  }
  const response = await page.goto(base + path);
  await page.waitForTimeout(500);
  // WooCommerce shows grey placeholders until its cart request returns.
  if (path === '/checkout/') await page.waitForFunction(() => document.querySelector('.wc-block-checkout__form') && !document.querySelector('[class*="wc-block-components-skeleton"]'), null, { timeout: 30000 }).catch(() => {});
  // Sections fade in as they scroll into view. axe skips them until they have.
  await page.evaluate(async () => {
    for (let y = 0; y < document.body.scrollHeight; y += 600) {
      scrollTo({ top: y, behavior: 'instant' });
      await new Promise((r) => setTimeout(r, 60));
    }
    scrollTo({ top: 0, behavior: 'instant' });
  });
  await page.waitForTimeout(900);

  check(`${name}: status`, response.status() === (path === '/not-a-page/' ? 404 : 200), String(response.status()));
  check(`${name}: no redirect`, new URL(page.url()).pathname === new URL(base + path).pathname, page.url());
  const seen = await page.evaluate(() => {
    const gutter = [...document.querySelectorAll('main, aside.sidebar')].flatMap((root) => {
      const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
      const out = [];
      next: while (walker.nextNode()) {
        const el = walker.currentNode.parentElement;
        if (!walker.currentNode.data.trim() || el.closest('.marquee, script, style, .screen-reader-text, .visually-hidden') || !el.checkVisibility()) continue;
        // A wide table scrolls inside its own box.
        for (let p = el; p !== root; p = p.parentElement) if (/auto|scroll/.test(getComputedStyle(p).overflowX)) continue next;
        const range = document.createRange();
        range.selectNodeContents(walker.currentNode);
        const box = range.getBoundingClientRect();
        if (box.width && (box.left < 12 || box.right > innerWidth - 12)) out.push(`${el.tagName}.${el.className}: ${walker.currentNode.data.trim().slice(0, 40)}`);
      }
      return out;
    });
    const bare = [...document.querySelectorAll('main :is(input:not([type=hidden],[type=checkbox],[type=radio],[type=submit]),textarea)')]
      .filter((f) => f.checkVisibility() && getComputedStyle(f).borderTopWidth === '0px' && !f.closest('[class*="wc-block"]')).map((f) => f.name);
    return {
      theme: document.documentElement.dataset.theme,
      h1: document.querySelectorAll('h1').length,
      overflow: document.documentElement.scrollWidth - innerWidth,
      leaked: document.body.innerText.match(/<!-- wp:|\\n|Hook this into|(Warning|Notice|Deprecated|Fatal error): .*/)?.[0] ?? '',
      gutter: gutter.slice(0, 3),
      bare,
      // A paragraph's own text box, without its padding.
      narrow: [...document.querySelectorAll('main > p')].filter((p) => p.textContent.length > 80)
        .map((p) => p.clientWidth - parseFloat(getComputedStyle(p).paddingLeft) - parseFloat(getComputedStyle(p).paddingRight))
        .filter((w) => w < Math.min(innerWidth * 0.8, 500)),
    };
  });
  check(`${name}: colour theme applied`, (seen.theme || 'dark') === theme, seen.theme);
  check(`${name}: one h1`, seen.h1 === 1, String(seen.h1));
  check(`${name}: no sideways scroll`, seen.overflow <= 0, `${seen.overflow}px`);
  check(`${name}: no code or notices in the text`, seen.leaked === '', seen.leaked);
  check(`${name}: text keeps a side margin`, seen.gutter.length === 0, seen.gutter);
  check(`${name}: paragraphs have a readable width`, seen.narrow.length === 0, seen.narrow);
  check(`${name}: form fields have a visible edge`, seen.bare.length === 0, seen.bare);
  check(`${name}: console is clean`, page.problems.length === 0, page.problems.slice(0, 3));

  if (path.startsWith('/product/')) {
    const wide = await page.evaluate(() => {
      const w = (s) => document.querySelector(s)?.getBoundingClientRect().width ?? 0;
      const grid = document.querySelector('.hgb-cal-grid');
      return { page: w('div.product'), summary: w('div.summary'), clipped: grid ? grid.scrollWidth - grid.clientWidth : null };
    });
    check(`${name}: booking column uses its space`, wide.summary >= wide.page * (width >= 900 ? 0.45 : 0.95), wide);
    if (wide.clipped === null) console.log(`SKIP  ${name}: calendar shows all seven days (no open departure)`);
    else check(`${name}: calendar shows all seven days`, wide.clipped <= 1, wide);
  }

  await page.evaluate(axe);
  const violations = await page.evaluate(async () => (await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'] }))
    .violations.flatMap((v) => v.nodes.map((n) => `${v.id}: ${n.target.join(' ')} ${n.any[0]?.message ?? ''}`)));
  check(`${name}: axe`, violations.length === 0, violations.slice(0, 3));
  await context.close();
}

const queue = paths.flatMap((p) => [[p, 320, 'light'], [p, 390, 'dark'], [p, 1280, 'light'], [p, 1280, 'dark'], ...(p === '/sample-page/' ? [[p, 1920, 'light']] : [])]);
const fronts = Promise.all(Array.from({ length: 6 }, async () => {
  while (queue.length) await front(queue.shift());
}));

/* ── Editor: every block and pattern inserts, previews, saves and reopens ─── */
const admin = await browser.newContext({ viewport: { width: 1400, height: 1000 } });
const login = await open(admin);
await login.goto(`${base}/wp-login.php`);
await login.fill('#user_login', process.env.ADMIN_USER || 'admin');
await login.fill('#user_pass', process.env.ADMIN_PASS || 'admin123');
await login.click('#wp-submit');
await login.waitForURL(/wp-admin/);

const editorState = (page) => page.evaluate(() => {
  const invalid = [];
  const walk = (blocks) => blocks.forEach((b) => {
    if (!b.isValid) invalid.push(b.name);
    walk(b.innerBlocks);
  });
  walk(wp.data.select('core/block-editor').getBlocks());
  const canvas = document.querySelector('iframe[name="editor-canvas"]')?.contentDocument ?? document;
  return {
    count: wp.data.select('core/block-editor').getBlocks().length,
    invalid,
    broken: [...canvas.querySelectorAll('.block-editor-warning, .components-placeholder.is-error, .components-notice.is-error')].map((e) => e.innerText.slice(0, 120)),
    loose: wp.data.select('core/block-editor').getBlocks().filter((b) => b.name === 'core/freeform').length,
  };
});
const editorReady = async (page) => {
  await page.waitForFunction(() => window.wp?.data?.select('core/editor')?.getCurrentPostId?.() && wp.blocks.getBlockTypes().some((t) => t.name.startsWith('walkridge/')));
  await page.waitForTimeout(1500);
};

async function editor(kind) {
  const page = await open(admin);
  await page.goto(`${base}/wp-admin/post-new.php?post_type=page`);
  await editorReady(page);
  const expected = await page.evaluate(async (k) => {
    const { createBlock, getBlockTypes, parse } = wp.blocks;
    const patterns = k === 'patterns' ? (await wp.apiFetch({ path: '/wp/v2/block-patterns/patterns' })).filter((p) => p.name.startsWith('walkridge/')) : [];
    const blocks = k === 'patterns' ? patterns.flatMap((p) => parse(p.content)) : getBlockTypes().filter((t) => t.name.startsWith('walkridge/')).map((t) => createBlock(t.name));
    wp.data.dispatch('core/editor').editPost({ title: `Compat ${k}` });
    wp.data.dispatch('core/block-editor').resetBlocks(blocks);
    return blocks.length;
  }, kind);
  await page.waitForTimeout(6000);
  const inserted = await editorState(page);
  check(`editor ${kind}: found some`, expected > 0, String(expected));
  // Every home page pattern starts with the one Home Hero a page may have, and here they all share a page.
  const broken = inserted.broken.filter((text) => !/can only be used once/.test(text));
  check(`editor ${kind}: all ${expected} valid, previews render`, !inserted.invalid.length && !broken.length, inserted);
  check(`editor ${kind}: no stray text between blocks`, inserted.loose === 0, String(inserted.loose));
  const id = await page.evaluate(async () => {
    await wp.data.dispatch('core/editor').savePost();
    return wp.data.select('core/editor').didPostSaveRequestSucceed() ? wp.data.select('core/editor').getCurrentPostId() : 0;
  });
  check(`editor ${kind}: saves`, id > 0);
  await page.goto(`${base}/wp-admin/post.php?post=${id}&action=edit`);
  await editorReady(page);
  const reopened = await editorState(page);
  check(`editor ${kind}: reopens valid`, reopened.count === expected && !reopened.invalid.length, reopened);
  check(`editor ${kind}: console is clean`, page.problems.length === 0, page.problems.slice(0, 3));
  await page.goto(`${base}/?page_id=${id}&preview=true`);
  check(`editor ${kind}: front end has no code in the text`, !/<!-- wp:|\\n/.test(await page.innerText('main')));
  await page.close();
}
await Promise.all([fronts, editor('blocks'), editor('patterns')]);

/* ── One h1, whatever the first block prints ───────────────────────────────── */
const titles = await open(admin);
await titles.goto(`${base}/wp-admin/post-new.php?post_type=page`);
await editorReady(titles);
const intro = '<!-- wp:walkridge/page-intro {"heading":"Meet the guides"} /-->';
for (const [kind, data] of Object.entries({
  'intro with a heading': { content: intro },
  'uppercase tag in Custom HTML': { content: '<!-- wp:html --><H1>About</H1><!-- /wp:html -->' },
  'h1 only in a comment': { content: '<!-- wp:html --><!-- <h1>Old</h1> --><p>Text</p><!-- /wp:html -->' },
  'blank intro': { content: '<!-- wp:walkridge/page-intro /-->' },
  'password form': { content: intro, password: 'x' },
  'page two of a split page': { content: `${intro}\n\n<!-- wp:nextpage --><!--nextpage--><!-- /wp:nextpage -->\n\n<!-- wp:paragraph --><p>Two</p><!-- /wp:paragraph -->` },
})) {
  const id = await titles.evaluate((d) => wp.apiFetch({ path: '/wp/v2/pages', method: 'POST', data: { title: 'Compat h1', status: 'publish', ...d } }).then((p) => p.id), data);
  await login.goto(`${base}/?page_id=${id}${kind.startsWith('page two') ? '&page=2' : ''}`);
  const h1 = await login.locator('h1').allInnerTexts();
  check(`one h1: ${kind}`, h1.length === 1 && h1[0].trim() !== '', h1);
  await titles.evaluate((n) => wp.apiFetch({ path: `/wp/v2/pages/${n}?force=true`, method: 'DELETE' }), id);
}

/* ── Tour details: shown by default, and never from a password-protected tour ── */
{
  const page = await open(admin);
  // A demo tour with every field filled in. TOUR can be any tour.
  await page.goto(`${base}/product/battlefield-highlights-walking-tour/`);
  check('tour page lists the facts', await page.locator('.wr-facts-list dt').count() >= 3);
  check('tour page lists the stops', await page.locator('.wr-tour-stops li').count() >= 2);
  const data = (await page.locator('script[type="application/ld+json"]').allTextContents()).map((text) => JSON.parse(text));
  await page.goto(`${base}/wp-admin/post-new.php?post_type=page`);
  await editorReady(page);
  const starters = await page.evaluate(async () => {
    const all = await wp.apiFetch({ path: '/wp/v2/block-patterns/patterns' });
    const kinds = all.filter((p) => /^walkridge\/(ghost-tours|food-tours|city-walks)$/.test(p.name));
    return Promise.all(kinds.map((p) => wp.apiFetch({ path: '/wp/v2/pages', method: 'POST', data: { title: 'Compat starter', status: 'publish', content: p.content } }).then((made) => made.id)));
  });
  check('three home page starters', starters.length === 3, String(starters.length));
  for (const id of starters) {
    await page.goto(`${base}/?page_id=${id}`);
    const hero = `${await page.locator('.hero').innerText()} ${await page.locator('.marquee').count()}`;
    check('a starter hero has no battlefield text or numbers', !/ridge|lantern|guests|shortest|years/i.test(hero.replace(/walkridge/gi, '')) && hero.endsWith(' 0'), hero);
  }
  await page.goto(`${base}/wp-admin/post-new.php?post_type=page`);
  await editorReady(page);
  await page.evaluate((ids) => Promise.all(ids.map((n) => wp.apiFetch({ path: `/wp/v2/pages/${n}?force=true`, method: 'DELETE' }))), starters);
  check('tour page has trip and question data', /TouristTrip/.test(JSON.stringify(data)) && /FAQPage/.test(JSON.stringify(data)));
  await page.close();

  const context = await browser.newContext({ javaScriptEnabled: false });
  const plain = await context.newPage();
  await plain.goto(`${base}/`);
  check('sections show without JavaScript', await plain.locator('.reveal').evaluateAll((all) => all.every((el) => getComputedStyle(el).opacity === '1')));
  await context.close();
}

/* ── Appearance keeps its own screens, before and after the Freemius opt-in ── */
{
  const page = await open(admin);
  await page.goto(`${base}/wp-admin/themes.php`);
  const links = await page.evaluate(() => [...document.querySelectorAll('#menu-appearance .wp-submenu a')].map((a) => a.getAttribute('href')));
  check('admin: Appearance lists its screens', ['themes.php', 'nav-menus.php', 'themes.php?page=wr-theme-settings'].every((h) => links.some((l) => l.startsWith(h))), links);
  await page.close();
}

/* ── Admin screens ─────────────────────────────────────────────────────────── */
for (const screen of ['themes.php?page=wr-theme-settings', 'themes.php?page=wr-setup', 'tools.php?page=wr-blocks', 'edit.php?post_type=page', 'customize.php']) {
  const page = await open(admin);
  const response = await page.goto(`${base}/wp-admin/${screen}`);
  await page.waitForTimeout(500);
  check(`admin ${screen}`, response.status() === 200 && !page.problems.length && !/(Warning|Fatal error): /.test(await page.innerText('body')), page.problems);
  await page.close();
}

await browser.close();
console.log(`\n${passed} passed, ${failures.length} failed`);
process.exit(failures.length ? 1 : 0);
