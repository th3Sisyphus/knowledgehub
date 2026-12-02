/**
 * Audit aksesibilitas dan responsif di browser sungguhan (Chromium + axe-core).
 * Aturan axe: WCAG 2.0/2.1/2.2 level A dan AA, plus best-practice.
 * Tiap halaman diperiksa di 375px, 768px, 1280px (dan mode gelap di 375px):
 * pelanggaran axe, scroll horizontal, dan tangkapan layar penuh di folder hasil/.
 *
 * Jalankan dari folder ini:
 *   npm install            (sekali)
 *   CHROME="C:/Path/ke/chrome.exe" BASE=http://127.0.0.1:8081 node a11y-audit.mjs
 * CHROME kosong = memakai Chromium bawaan Playwright (`npx playwright-core install chromium`).
 * Keluar dengan kode 1 bila ada pelanggaran atau scroll horizontal.
 */
import { chromium } from 'playwright-core';
import fs from 'node:fs';
import path from 'node:path';

const BASE = process.env.BASE || 'http://127.0.0.1:8081';
const OUT = process.env.OUT || 'hasil';
const TAG = process.env.TAG || 'audit';
const pages = (process.env.PAGES || '/,/cari,/prosedur,/prosedur/sop-perjalanan-dinas,/pembelajaran/cascading-kinerja,/topik/cuti,/user/login,/tidak-ada').split(',');
const sizes = { mobile: [375, 812], tablet: [768, 1024], desktop: [1280, 800] };
const axeSrc = fs.readFileSync('node_modules/axe-core/axe.min.js', 'utf8');
fs.mkdirSync(OUT, { recursive: true });

const browser = await chromium.launch({
  executablePath: process.env.CHROME || undefined,
});
const report = [];
for (const [name, [w, h]] of Object.entries(sizes)) {
  for (const scheme of ['light', 'dark']) {
    if (scheme === 'dark' && name !== 'mobile') continue;
    const ctx = await browser.newContext({ viewport: { width: w, height: h }, colorScheme: scheme });
    const page = await ctx.newPage();
    for (const p of pages) {
      const res = await page.goto(BASE + p, { waitUntil: 'load' });
      const overflow = await page.evaluate(() => ({ sw: document.documentElement.scrollWidth, iw: window.innerWidth }));
      await page.addScriptTag({ content: axeSrc });
      const axe = await page.evaluate(async () => {
        const r = await axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'] });
        return r.violations.map(v => ({ id: v.id, impact: v.impact, n: v.nodes.length, sample: v.nodes.slice(0, 12).map(x => x.target.join(' ') + ' => ' + ((x.any[0] && x.any[0].message) || '').replace('Element has insufficient color contrast of ', '').slice(0, 95)).join('\n        ') }));
      });
      const file = `${TAG}-${name}-${scheme}-${p.replace(/\W+/g, '_') || 'home'}.png`;
      await page.screenshot({ path: path.join(OUT, file), fullPage: true });
      report.push({ size: name, scheme, page: p, status: res.status(), overflowX: overflow.sw > overflow.iw ? `${overflow.sw}>${overflow.iw}` : '', axe });
    }
    await ctx.close();
  }
}
await browser.close();
fs.writeFileSync(path.join(OUT, `${TAG}-report.json`), JSON.stringify(report, null, 1));
for (const r of report) {
  console.log(`${r.size}/${r.scheme} ${r.page} [${r.status}] ${r.overflowX ? 'OVERFLOW ' + r.overflowX : ''}`);
  for (const v of r.axe) console.log(`   ${v.impact.padEnd(8)} ${v.id} x${v.n}  ${v.sample}`);
}

process.exit(report.some(r => r.axe.length || r.overflowX || (r.status >= 500)) ? 1 : 0);
