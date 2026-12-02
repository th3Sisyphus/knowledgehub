/**
 * Audit axe untuk halaman yang hanya ada setelah masuk: halaman konten dengan
 * bilah pengelola, panel menu akun yang terbuka, profil, dan halaman daftar.
 * Diperiksa di 375, 768, dan 1280 piksel, plus mode gelap di 375.
 *
 * Jalankan: CHROME="C:/Path/ke/chrome.exe" BASE=http://127.0.0.1:8081 node a11y-masuk.mjs
 * Keluar dengan kode 1 bila ada pelanggaran atau scroll horizontal.
 */
import { chromium } from 'playwright-core';
import fs from 'node:fs';
const B = process.env.BASE || 'http://127.0.0.1:8081';
const axeSrc = fs.readFileSync('node_modules/axe-core/axe.min.js','utf8');
const b = await chromium.launch({ executablePath: process.env.CHROME });
let bad=0;
for (const [w,h,name] of [[375,812,'mobile'],[768,1024,'tablet'],[1280,800,'desktop']]) {
  for (const scheme of (name==='mobile'?['light','dark']:['light'])) {
    const ctx = await b.newContext({viewport:{width:w,height:h}, colorScheme:scheme});
    const p = await ctx.newPage();
    await p.goto(B+'/user/login');
    await p.fill('#edit-name','maya'); await p.fill('#edit-pass','demo');
    await Promise.all([p.waitForLoadState('load'), p.click('#edit-submit')]);
    for (const u of ['/prosedur/sop-perjalanan-dinas','/user','/prosedur']) {
      await p.goto(B+u,{waitUntil:'load'});
      const ov = await p.evaluate(()=>({sw:document.documentElement.scrollWidth,iw:innerWidth}));
      // Panel menu akun harus ikut diperiksa saat terbuka.
      if (u==='/prosedur/sop-perjalanan-dinas') await p.click('.account-toggle');
      await p.addScriptTag({content:axeSrc});
      const v = await p.evaluate(async()=> (await axe.run(document,{runOnly:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa','best-practice']})).violations.map(x=>({id:x.id,n:x.nodes.length,s:x.nodes.slice(0,4).map(y=>y.target.join(' ')+' => '+((y.any[0]&&y.any[0].message)||'').slice(0,90)).join(' | ')})));
      await p.screenshot({path:`hasil/sesudah2-masuk-${name}-${scheme}-${u.replace(/\W+/g,'_')||'home'}.png`, fullPage:true});
      const over = ov.sw>ov.iw ? `OVERFLOW ${ov.sw}>${ov.iw}` : '';
      if (v.length||over) { bad++; console.log(`${name}/${scheme} ${u} ${over}`); v.forEach(x=>console.log('   ',x.id,'x'+x.n,x.s)); }
    }
    await ctx.close();
  }
}
await b.close();
console.log(bad? `MASALAH: ${bad}` : 'OK: nol pelanggaran pada halaman setelah masuk');
process.exit(bad?1:0);
