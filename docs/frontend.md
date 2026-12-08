# Frontend: pengalaman pengguna

Dokumen ini menjelaskan bagaimana tema `kh_theme` memenuhi poin frontend: menyajikan halaman, navigasi, pencarian, filter, responsivitas, aksesibilitas, dan SEO. Konten yang tampil hanya konten Published.

## Setelah masuk

Situs ini tidak memakai login pembaca. Semua konten terbuka tanpa akun. Yang berubah setelah masuk hanya alat pengelola.

| Bagian | Isi |
|--------|-----|
| Menu akun di header | Nama, label role, lalu pintasan: Tambah konten, Kelola konten, Antrean review (dengan jumlah yang menunggu), Umpan balik, Audit akses, Kelola term, Kelola akun, Profil saya, Keluar. Tiap pintasan disaring `hasPermission()`. Tombolnya bisa dipakai keyboard: Enter membuka, Esc menutup dan mengembalikan fokus. |
| Bilah pengelola di halaman konten | Status moderasi sekarang, tombol Sunting, Riwayat revisi, Hapus, dan kalimat "Langkah Anda" berisi transisi workflow yang boleh dipakai akun itu. |
| Halaman profil | Kartu pintasan yang sama dengan menu akun, dari satu fungsi `kh_theme_admin_shortcuts()`. |

Aturan aksesnya memakai hasil `access()` entitas, bukan tebakan nama role. Metadata cache tiap hasil access ditempel ke render array lewat `CacheableMetadata`, dan menu akun menambah konteks `user` serta `user.permissions`. Karena itu halaman yang tersimpan di cache untuk satu akun tidak pernah muncul untuk akun lain atau untuk pengunjung anonim. `setup/verify.sh` menguji urutan maya, anonim, rina, budi untuk memastikan itu.

Halaman admin tetap memakai tema Claro. Menu akun hanya menautkan ke sana.

## Tipografi

Situs ini dibaca, bukan dilihat sepintas. Ukuran dan jarak teks diatur untuk teks panjang.

| Hal | Nilai |
|-----|-------|
| Font | Inter, berkas woff2 di `themes/kh_theme/fonts/` (SIL Open Font License 1.1, lihat `fonts/LICENSE.txt`). Tidak ada permintaan ke Google Fonts saat halaman dibuka. |
| Teks antarmuka | 16px, tinggi baris 1,6. |
| Isi artikel | 16,5px, tinggi baris 1,65, lebar baris maksimal 70 karakter (`--measure`). |
| Ringkasan konten | 17px, warna lebih lembut, tepat di bawah judul. |
| Angka | Lebar tetap (`tabular-nums`) pada tanggal, jumlah hasil, dan tabel data supaya kolom sejajar. |
| Judul | Satu skala naik: kartu 1,125rem, h3 isi 1,15rem, h2 isi 1,4rem, judul halaman sampai 2,4rem. |

Semua ukuran memakai token di awal `css/style.css` (`--text`, `--body`, `--lead`, `--measure`). Ubah di sana, bukan di tiap komponen.

Jarak memakai deret Fibonacci `--s1` sampai `--s7` (5, 8, 13, 21, 34, 55, 89 piksel), tiap langkah kira-kira 1,618 kali langkah sebelumnya. Tata letak padat memakai langkah bawah. Radius kecil: `--r-sm` 6px, `--r-md` 10px, `--r-lg` 14px.

`css/style.css` adalah satu berkas berurut dari token ke komponen ke responsif ke cetak. Tidak ada blok penimpa di bagian bawah. Kalau sebuah aturan perlu diubah, ubah di tempatnya.

## Informasi yang tampil

- Baris daftar: thumbnail kecil, jenis konten, judul, ringkasan satu baris, tag (departemen, audience, topik), dan tanggal pembaruan. Barisnya mendatar di semua ukuran layar supaya daftar tetap pendek.
- Kartu grid di beranda dan halaman Tersimpan: cover di atas, lalu jenis, judul, ringkasan dua baris, tag, dan tanggal.
- Halaman konten, urut dari atas: bilah pengelola (hanya yang berhak), jenis dan status, judul, tanggal, ringkasan, banner kesegaran, cover, catatan penting, fakta kunci, video, isi, lampiran, umpan balik, lalu blok tata kelola. Blok tata kelola terlipat di dalam `details` supaya halaman padat, tetapi tetap ada di HTML dan ikut tercetak.
- Daftar isi dan konten terkait ada di panel samping kanan. Daftar isi muncul bila isi punya lebih dari satu judul h2.
- Banner kesegaran memakai tanggal dari field Review Date. Levelnya: Perlu review, Segera direview (30 hari lagi), Diarsipkan, dan Pratinjau untuk konten belum terbit.
- Kotak fakta kunci dan blok tata kelola memakai satu panel tenang, bukan deretan kotak abu-abu, supaya isi tetap jadi pusat perhatian.

## Navigasi

| Elemen | Perilaku |
|--------|----------|
| Menu utama (lima grup konten) | Menandai halaman aktif (`aria-current="page"`). Di layar sempit menjadi tombol Menu dengan `aria-expanded`. |
| Breadcrumb | Ada di semua halaman selain beranda. Jalur penuh: Beranda, area, judul halaman. Butir terakhir berupa teks dengan `aria-current="page"`, bukan tautan. Pemisah chevron. Judul panjang dipotong di ponsel. JSON-LD `BreadcrumbList` ikut dicetak dari daftar yang sama. Dibangun `Drupal\kh_home\KhBreadcrumbBuilder` dengan prioritas 1100, di atas pembangun bawaan taxonomy. |
| Menu akun | Hanya saat sudah masuk. Nama, label role, dan pintasan yang disaring izin sungguhan. Saat belum masuk hanya ada tautan kecil "Masuk". |
| Footer | Tautan ke lima area, beranda, pencarian, dan login admin. |
| Skip link | Tab pertama menuju "Langsung ke konten utama". |

## Cover

- Kartu daftar menampilkan cover kecil (10rem) di kiri pada layar lebar dan di atas judul pada layar sempit. Cover di daftar hanya penanda, bukan isi, jadi ukurannya ditahan supaya judul dan ringkasan tetap yang pertama terbaca. Gambar kartu dekoratif (alt kosong), karena judul di bawahnya sudah menjadi tautan.
- Halaman konten menampilkan cover dengan teks alternatif dari media, tinggi maksimal 15rem. Teks alternatif wajib saat media Image dibuat.
- `width`, `height`, dan `aspect-ratio` diisi supaya halaman tidak bergeser saat gambar dimuat. Gambar kartu dimuat malas (`loading="lazy"`), gambar halaman konten diprioritaskan.

## Pencarian dan filter

- Kolom cari ada di header setiap halaman dan di hero beranda. Keduanya berlabel (`aria-label`), jadi pembaca layar membedakan dua landmark pencarian.
- Hasil menampilkan jumlah ("7 konten ditemukan"). Sinonim istilah pegawai (perdin, libur, formulir) ikut dicari.
- Command palette: tekan Ctrl+K (Cmd+K di Mac) atau `/`, atau klik kolom cari di header. Kolom kosong menampilkan pintasan menu, daftar Tersimpan, dan pencarian terakhir. Dua huruf atau lebih memanggil `/kh/cari-cepat` dan menampilkan hasil langsung. Panah memilih, Enter membuka, Esc menutup. Tanpa JavaScript form header tetap mengirim ke halaman Cari.
- Halaman masuk hanya untuk pengelola. Catatan di atas form menjelaskan bahwa seluruh isi bisa dibaca tanpa akun.
- Filter (facet): di layar lebar tampil sebagai panel kiri. Di 860px ke bawah muncul tombol Filter dengan jumlah filter aktif, dan panel terbuka dari bawah layar. Esc, tombol Tutup, atau ketuk di luar panel menutupnya. Fokus terkurung selama panel terbuka dan kembali ke tombol Filter saat ditutup. Filter aktif tampil sebagai chip yang bisa dihapus satu per satu.
- Bookmark: ikon penanda di tiap kartu dan tombol Simpan di halaman konten. Daftar disimpan di browser (localStorage, maksimal 100), tanpa login, sesuai arahan dosen. Halaman `/tersimpan` menampilkan daftar lalu memanggil `/kh/tersimpan-data` untuk menyegarkan judul dan membuang konten yang sudah tidak Published.
- Umpan balik "Apakah halaman ini membantu?" ada di bawah isi konten Published. Laporan ada di `/admin/reports/kh-feedback` untuk pemilik izin *access content overview*.

## Responsivitas

- Satu kolom di layar sempit. Titik patah CSS: 1100px, 860px, dan 560px.
- Tanpa scroll horizontal dari 320px sampai 1280px dan pada zoom 400% (reflow WCAG 1.4.10).
- Video tersemat mengikuti lebar (rasio 16:9). Gambar dan iframe tidak melebihi lebar kolom.
- Target sentuh minimal 44px di perangkat layar sentuh.

## Aksesibilitas (WCAG 2.2 AA)

- Kontras teks minimal 4,5:1 di mode terang dan gelap. Warna teks status dan teks redup diperdalam dari desain awal: `--mute`, `--ok`, `--warn`, dan `--danger` dihitung ulang agar lolos di atas latar lembutnya masing-masing.
- Fokus keyboard terlihat di semua kontrol (garis 3px).
- Urutan judul benar: satu `h1`, judul daftar `h2`, judul tersembunyi pagination `h2`.
- Tautan beranda di header tetap bernama walau teksnya disembunyikan di layar sempit: teks dibuat `visually-hidden`, bukan `display: none`.
- Tautan footer tingginya minimal 24px (WCAG 2.2 target size).
- Mendukung `prefers-color-scheme` (mode gelap, bisa diganti manual), `prefers-reduced-motion`, dan `prefers-contrast`.
- `lang="id"` di semua halaman.

## SEO dan mudah ditemukan

| Hal | Implementasi |
|-----|--------------|
| Alamat tetap | Pathauto, contoh `/prosedur/sop-perjalanan-dinas`. |
| Judul halaman | `Judul | Knowledge Hub`. Beranda memakai `Knowledge Hub | Pusat Pengetahuan Internal`. |
| Meta description | Konten: dari Ringkasan. Beranda, lima halaman daftar, dan Cari: kalimat unik masing-masing. Halaman term: dari vocabulary dan nama term. |
| Canonical dan Open Graph | Semua halaman. |
| JSON-LD | Konten: WebPage, Article, atau Course. Beranda: WebSite dengan SearchAction (kotak cari di hasil Google). |
| Peta situs | `/sitemap.xml` (konten Published dan term), ditautkan lewat `rel="sitemap"`. |

Pengaturan metadata halaman non-konten ada di `setup/seo_frontend.php`.

## Cara menguji

Tanpa browser, `bash setup/verify.sh` memeriksa meta description unik, JSON-LD, landmark berlabel, panel filter, endpoint pencarian cepat, halaman Tersimpan, kotak umpan balik, remah roti, menu akun per role, bilah pengelola, dan kebocoran cache antar akun.

Dengan browser sungguhan (Chromium dan axe-core):

```bash
cd setup/checks/browser
npm install
CHROME="C:/Path/ke/chrome.exe" BASE=http://127.0.0.1:8081 node a11y-audit.mjs   # axe + scroll horizontal, 375/768/1280px
CHROME="C:/Path/ke/chrome.exe" BASE=http://127.0.0.1:8081 node behave.mjs       # filter, menu, keyboard, palette, bookmark, umpan balik, menu akun
CHROME="C:/Path/ke/chrome.exe" BASE=http://127.0.0.1:8081 node a11y-masuk.mjs   # axe pada halaman setelah masuk
```

Atau jalankan `verify.sh` dengan variabel `CHROME` diisi agar kedua uji ikut. Tangkapan layar tersimpan di `setup/checks/browser/hasil/` (diabaikan git).

Hasil terakhir: nol pelanggaran axe pada 10 halaman publik di 4 kondisi tampilan (375px terang dan gelap, 768px, 1280px), nol pelanggaran pada halaman setelah masuk termasuk panel menu akun yang terbuka, dan 48 pemeriksaan perilaku lulus.

## Belum diuji

- Pembaca layar sungguhan (NVDA, VoiceOver). axe hanya menangkap sebagian masalah aksesibilitas.
- Browser selain Chromium.
- Mesin render selain Blink (Gecko, WebKit).
- Menu akun saat JavaScript mati. Panelnya tidak terbuka, tetapi tautan Profil saya dan Keluar tetap terjangkau lewat halaman profil.
