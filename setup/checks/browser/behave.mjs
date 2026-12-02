/**
 * Uji perilaku frontend di browser sungguhan: panel filter (drawer) di layar
 * kecil, menu mobile, reflow di 320px dan zoom 400%, skip link, pencarian lewat
 * keyboard, command palette, bookmark, umpan balik, fokus terlihat, dan
 * prefers-reduced-motion. Keluar dengan kode 1 bila ada FAIL.
 *
 * Jalankan: CHROME="C:/Path/ke/chrome.exe" BASE=http://127.0.0.1:8081 node behave.mjs
 */
import { chromium } from 'playwright-core';
const BASE = process.env.BASE || 'http://127.0.0.1:8081';
const b = await chromium.launch({ executablePath: process.env.CHROME || undefined });
const out = [];
const ok = (n, v, extra = '') => out.push(`${v ? 'PASS' : 'FAIL'} ${n}${extra ? '  ' + extra : ''}`);

// Mobile
let ctx = await b.newContext({ viewport: { width: 375, height: 812 }, hasTouch: true });
let p = await ctx.newPage();
await p.goto(BASE + '/prosedur');
const drawerOpen = () => p.evaluate(() => document.documentElement.classList.contains('facets-open'));
ok('mobile: panel filter tertutup bawaan', !(await drawerOpen()));
ok('mobile: tombol Filter ada di atas hasil', await p.isVisible('.facets-toggle'));
const hBefore = await p.evaluate(() => document.querySelector('main .main-col').getBoundingClientRect().top);
ok('mobile: hasil terlihat di layar pertama (top < 700px)', hBefore < 700, `top=${Math.round(hBefore)}`);
await p.click('.facets-toggle');
ok('mobile: ketuk Filter membuka panel', await drawerOpen());
ok('mobile: aria-expanded tombol Filter ikut berubah', (await p.getAttribute('.facets-toggle', 'aria-expanded')) === 'true');
ok('mobile: fokus pindah ke dalam panel', await p.evaluate(() => !!document.activeElement.closest('.sidebar.facets')));
await p.keyboard.press('Escape');
ok('mobile: Esc menutup panel', !(await drawerOpen()));
ok('mobile: fokus kembali ke tombol Filter', await p.evaluate(() => document.activeElement.classList.contains('facets-toggle')));
// Memilih facet memuat ulang halaman, panel terbuka lagi, dan filter aktif tampil sebagai chip.
await p.click('.facets-toggle');
const first = await p.$('.sidebar.facets .facet-item input[type=checkbox], .sidebar.facets .facet-item a');
await first.click();
await p.waitForLoadState('load'); await p.waitForTimeout(600);
ok('mobile: panel terbuka lagi setelah memilih filter', await drawerOpen(), p.url().replace(BASE, ''));
ok('mobile: filter aktif tampil sebagai chip', (await p.locator('.active-filters .chip').count()) > 0);
ok('mobile: lencana jumlah filter aktif terisi', (await p.textContent('.facets-count')) === '1');
// menu
await p.goto(BASE + '/');
const navVisibleBefore = await p.$eval('#primary-nav', e => getComputedStyle(e).display !== 'none');
await p.click('.menu-toggle');
const navVisibleAfter = await p.$eval('#primary-nav', e => getComputedStyle(e).display !== 'none');
ok('mobile: menu tertutup lalu terbuka', !navVisibleBefore && navVisibleAfter);
ok('mobile: aria-expanded ikut berubah', (await p.getAttribute('.menu-toggle', 'aria-expanded')) === 'true');
await ctx.close();

// 320px (layar terkecil WCAG reflow)
ctx = await b.newContext({ viewport: { width: 320, height: 640 } });
p = await ctx.newPage();
for (const u of ['/', '/prosedur', '/prosedur/sop-perjalanan-dinas', '/cari?search_api_fulltext=cuti', '/user/login']) {
  await p.goto(BASE + u);
  const o = await p.evaluate(() => [document.documentElement.scrollWidth, innerWidth]);
  ok(`320px tanpa scroll horizontal ${u}`, o[0] <= o[1], `${o[0]}/${o[1]}`);
}
await ctx.close();

// Zoom 200% (viewport 640 -> setara 320 CSS px pada zoom 200%) dan 400%
ctx = await b.newContext({ viewport: { width: 1280, height: 800 }, deviceScaleFactor: 1 });
p = await ctx.newPage();
await p.setViewportSize({ width: 320, height: 256 }); // 400% dari 1280x1024
await p.goto(BASE + '/prosedur/sop-perjalanan-dinas');
const o4 = await p.evaluate(() => [document.documentElement.scrollWidth, innerWidth]);
ok('zoom 400% (320 CSS px) tanpa scroll horizontal', o4[0] <= o4[1], `${o4[0]}/${o4[1]}`);
await ctx.close();

// Desktop
ctx = await b.newContext({ viewport: { width: 1280, height: 800 } });
p = await ctx.newPage();
await p.goto(BASE + '/prosedur');
ok('desktop: daftar filter langsung terlihat', await p.isVisible('.sidebar.facets .facet-item'));
ok('desktop: tombol Filter disembunyikan', !(await p.isVisible('.facets-toggle')));
// cover: gambar kartu dan halaman konten benar-benar termuat (bukan ikon rusak)
await p.goto(BASE + '/prosedur');
await p.evaluate(() => window.scrollTo(0, document.body.scrollHeight));
// Gambar dimuat malas: tunggu sampai semuanya selesai (batas 10 detik).
await p.waitForFunction(() => [...document.querySelectorAll('.teaser-cover img')].every((i) => i.complete && i.naturalWidth > 0), null, { timeout: 10000 }).catch(() => {});
const cards = await p.$$eval('.teaser-cover img', (imgs) => imgs.map((i) => i.naturalWidth));
ok('cover: semua gambar kartu daftar termuat', cards.length > 0 && cards.every((w) => w > 0), `${cards.length} gambar`);
await p.goto(BASE + '/prosedur/sop-perjalanan-dinas');
await p.waitForTimeout(500);
const full = await p.$eval('.node-cover img', (i) => [i.naturalWidth, i.alt.length]);
ok('cover: gambar halaman konten termuat dan beralt', full[0] > 0 && full[1] > 0, `lebar ${full[0]}`);
// keyboard: Tab pertama = skip link, lalu menuju konten utama
await p.goto(BASE + '/prosedur/sop-perjalanan-dinas');
await p.keyboard.press('Tab');
ok('keyboard: Tab pertama ke "Langsung ke konten utama"', (await p.evaluate(() => document.activeElement.textContent.trim())) === 'Langsung ke konten utama');
await p.keyboard.press('Enter');
ok('keyboard: skip link memindahkan fokus ke main', await p.evaluate(() => document.activeElement.id === 'main-content'));
// pencarian lewat keyboard: kolom cari di header membuka palette, mengetik memberi hasil.
await p.goto(BASE + '/');
await p.focus('#q-header');
await p.keyboard.press('Enter');
ok('pencarian: Enter di kolom cari header membuka palette', await p.evaluate(() => !!document.querySelector('dialog.palette')?.open));
await p.keyboard.type('perdin');
// Hasil datang lewat fetch setelah jeda ketik, jadi tunggu grup "Konten" muncul.
await p.waitForFunction(() => /Perjalanan Dinas/i.test(document.querySelector('.palette-list')?.textContent || ''), null, { timeout: 8000 }).catch(() => {});
// Sinonim "perdin" harus tetap menemukan konten perjalanan dinas.
ok('pencarian: sinonim perdin memberi hasil di palette', await p.evaluate(() => /Perjalanan Dinas/i.test(document.querySelector('.palette-list')?.textContent || '')));
// Pilihan terakhir "Cari ... di semua konten" harus membuka halaman hasil penuh.
const last = p.locator('.palette-option').last();
await Promise.all([p.waitForURL(/cari/, { timeout: 8000 }).catch(() => {}), last.click()]);
ok('pencarian: pilihan "semua konten" membuka halaman hasil', p.url().includes('/cari') && (await p.locator('article.teaser').count()) > 0, p.url().replace(BASE, ''));
// command palette: Ctrl+K membuka dialog, mengetik memunculkan hasil, Esc menutup
await p.goto(BASE + '/');
await p.keyboard.press('Control+k');
ok('palette: Ctrl+K membuka dialog', await p.evaluate(() => !!document.querySelector('dialog.palette')?.open));
await p.keyboard.type('perjalanan');
await p.waitForFunction(() => /Perjalanan Dinas/i.test(document.querySelector('.palette-list')?.textContent || ''), null, { timeout: 8000 }).catch(() => {});
ok('palette: mengetik memunculkan hasil konten', await p.evaluate(() => /Perjalanan Dinas/i.test(document.querySelector('.palette-list')?.textContent || '')));
await p.keyboard.press('Escape');
ok('palette: Esc menutup dialog', await p.evaluate(() => !document.querySelector('dialog.palette')?.open));

// bookmark: tombol di kartu menyimpan ke localStorage dan lencana header ikut naik
await p.goto(BASE + '/prosedur');
await p.click('.teaser [data-kh-bookmark]');
ok('bookmark: tombol menandai tersimpan', (await p.getAttribute('.teaser [data-kh-bookmark]', 'aria-pressed')) === 'true');
ok('bookmark: lencana header menghitung satu konten', (await p.textContent('[data-kh-bookmarks-count]')) === '1');
await p.goto(BASE + '/tersimpan');
ok('bookmark: halaman Tersimpan menampilkan konten itu', (await p.locator('.saved-list .saved-item').count()) === 1);
await p.evaluate(() => localStorage.removeItem('kh-bookmarks'));

// umpan balik: klik "Ya" mengirim dan menampilkan ucapan terima kasih
await p.goto(BASE + '/prosedur/sop-perjalanan-dinas');
await p.click('[data-kh-feedback] [data-helpful="1"]');
await p.waitForSelector('.feedback-thanks:not([hidden])', { timeout: 8000 }).catch(() => {});
ok('umpan balik: kiriman tercatat dan ucapan terima kasih tampil', await p.isVisible('.feedback-thanks'));

// ikon di dalam tombol bundar harus benar di tengah, bukan turun ke garis dasar teks
await p.goto(BASE + '/prosedur');
const icons = await p.$$eval('.icon-btn', (btns) => btns.map((b) => {
  const r = b.getBoundingClientRect();
  const s = b.querySelector('svg').getBoundingClientRect();
  return [Math.abs((r.top + r.height / 2) - (s.top + s.height / 2)), Math.abs((r.left + r.width / 2) - (s.left + s.width / 2))];
}));
ok('ikon tombol bundar berada di tengah (selisih < 1px)', icons.length > 0 && icons.every(([dy, dx]) => dy < 1 && dx < 1), JSON.stringify(icons));

// remah roti: jalur penuh, butir terakhir bukan tautan, tanpa geser ke samping
await p.goto(BASE + '/prosedur/sop-perjalanan-dinas');
ok('remah roti: tiga butir dengan area di tengah', (await p.locator('.breadcrumb li').count()) === 3);
ok('remah roti: butir terakhir teks dengan aria-current', await p.evaluate(() => {
  const last = document.querySelector('.breadcrumb li:last-child');
  return !last.querySelector('a') && last.querySelector('[aria-current="page"]') !== null;
}));

// menu akun lewat keyboard: Enter membuka, Esc menutup dan fokus kembali
await p.goto(BASE + '/user/login');
await p.fill('#edit-name', 'maya');
await p.fill('#edit-pass', 'demo');
await Promise.all([p.waitForLoadState('load'), p.click('#edit-submit')]);
await p.goto(BASE + '/prosedur/sop-perjalanan-dinas');
ok('masuk: menu akun muncul di header', await p.isVisible('.account-toggle'));
ok('masuk: bilah pengelola muncul di halaman konten', await p.isVisible('.editor-bar'));
await p.focus('.account-toggle');
await p.keyboard.press('Enter');
ok('menu akun: Enter membuka panel', await p.evaluate(() => document.querySelector('.account-toggle').getAttribute('aria-expanded') === 'true'));
ok('menu akun: fokus pindah ke item pertama', await p.evaluate(() => document.activeElement.closest('.account-menu') !== null));
await p.keyboard.press('Escape');
ok('menu akun: Esc menutup panel', await p.evaluate(() => document.querySelector('.account-toggle').getAttribute('aria-expanded') === 'false'));
ok('menu akun: fokus kembali ke tombol', await p.evaluate(() => document.activeElement.classList.contains('account-toggle')));
await p.goto(BASE + '/user/logout');
await ctx.close();

// Ponsel setelah masuk: panel menu akun utuh di layar, tanggal di daftar tidak terpotong.
ctx = await b.newContext({ viewport: { width: 375, height: 812 }, hasTouch: true });
p = await ctx.newPage();
await p.goto(BASE + '/user/login');
await p.fill('#edit-name', 'maya');
await p.fill('#edit-pass', 'demo');
await Promise.all([p.waitForLoadState('load'), p.click('#edit-submit')]);
await p.goto(BASE + '/prosedur');
const cut = await p.$$eval('.teaser-date', (els) => els.filter((d) => {
  const r = d.getBoundingClientRect();
  const c = d.closest('article').getBoundingClientRect();
  return !r.width || r.right > c.right + 0.5 || r.bottom > c.bottom + 0.5;
}).length);
ok('mobile: tanggal pembaruan di daftar tidak terpotong', cut === 0, `${cut} terpotong`);
await p.click('.account-toggle');
const menuBox = await p.$eval('.account-menu', (e) => { const r = e.getBoundingClientRect(); return [r.left, r.right]; });
ok('mobile: panel menu akun utuh di dalam layar', menuBox[0] >= 0 && menuBox[1] <= 375, menuBox.map(Math.round).join('..'));
await p.goto(BASE + '/user/logout');
await ctx.close();

// Setelah keluar: tidak ada sisa kontrol pengelola
ctx = await b.newContext({ viewport: { width: 1280, height: 800 } });
p = await ctx.newPage();
await p.goto(BASE + '/prosedur/sop-perjalanan-dinas');
ok('anonim: tanpa bilah pengelola dan tanpa menu akun', (await p.locator('.editor-bar').count()) === 0 && (await p.locator('.account-toggle').count()) === 0);
ok('anonim: tautan Masuk terlihat', await p.isVisible('.login-link'));

// fokus terlihat
await p.goto(BASE + '/');
await p.keyboard.press('Tab'); await p.keyboard.press('Tab');
const outline = await p.evaluate(() => { const s = getComputedStyle(document.activeElement); return s.outlineStyle + ' ' + s.outlineWidth; });
ok('fokus: outline terlihat pada kontrol', !/none|0px/.test(outline), outline);
await ctx.close();

// Gerak dikurangi
ctx = await b.newContext({ viewport: { width: 1280, height: 800 }, reducedMotion: 'reduce' });
p = await ctx.newPage(); await p.goto(BASE + '/');
const dur = await p.$eval('.area-card', e => getComputedStyle(e).transitionDuration);
ok('prefers-reduced-motion mematikan transisi kartu', parseFloat(dur) < 0.01, dur);
await ctx.close();
await b.close();
console.log(out.join('\n'));

process.exit(out.some(l => l.startsWith('FAIL')) ? 1 : 0);
