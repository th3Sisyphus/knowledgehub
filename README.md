# Project Akhir MKW: Knowledge Hub Organisasi (Drupal)

Implementasi IA Knowledge Hub ke CMS Drupal 11. Prototipe acuan ada di `../Mock_Web_Knowledge_Hub/`.

Folder ini hanya untuk Drupal. Laporan dan presentasi menyusul nanti.

## Arahan dosen (review Milestone 3)

- Tanpa login. Semua konten terbuka dan gratis.
- Tanpa penyimpanan progres belajar. Pembelajaran dipelajari sekali jalan.
- Navigasi global dipikirkan ulang. Prototipe memakai departemen (HR, Finance, IT, Operations) dan memindahkan lima area ke sub-bar Jenis konten.
- Tujuan: konten terbaca manusia dan dipahami mesin.

## Tiga kriteria nilai presentasi akhir

- [ ] **Mudah ditemukan.** Setiap konten dan kategori punya permanent link (alias URL via Pathauto) yang bisa di-bookmark.
- [ ] **Metadata terbaca mesin.** Schema.org JSON-LD di setiap konten (Schema.org Metatag) dan meta description.
- [ ] **Entri admin tidak salah kategori.** Taxonomy terkontrol, field wajib, dan area terisi otomatis dari jenis konten.

## Pemetaan prototipe ke Drupal

| Prototipe | Drupal |
|-----------|--------|
| 13 jenis konten (SOP, FAQ, Template, dan lainnya) | Content type atau satu content type dengan field Jenis |
| Departemen, Audience, Topik, Difficulty | Vocabulary taxonomy |
| Facet filter di kolom kiri | Views dengan exposed filter (Facets) |
| Konten terkait di kolom kanan | Views blok berdasarkan term Topik |
| Status Published / Draft | Content moderation |
| `#admin` Tambah Konten | Form tambah konten Drupal |

## Docker lokal

Drupal 11 dan MariaDB 11. Image resmi mendukung arm64, jadi jalan di Mac M3 maupun Windows.

### Cara cepat (Windows)

Pasang dulu [Docker Desktop](https://www.docker.com/products/docker-desktop/) dan [Git for Windows](https://git-scm.com/download/win). Lalu klik dua kali `setup.bat`. Skrip itu menyalakan Docker bila belum jalan, memasang semuanya, dan mencetak alamat serta akun di akhir. Pertama kali butuh 5 sampai 10 menit. Aman dijalankan ulang.

### Mulai (instalasi bersih, manual)

```bash
docker compose up -d
bash setup/restore.sh
```

`restore.sh` memasang Drupal dari `config/`, mengisi term, role, 33 konten, alias, metadata, dan indeks pencarian. Tanpa langkah manual. Buka http://127.0.0.1:8080.

Periksa kapan saja: `bash setup/verify.sh` (32 pemeriksaan, 35 bila `CHROME` diisi untuk uji browser).

Login lokal (jangan dipakai di server publik):

| Akun | Sandi | Role |
|------|-------|------|
| `admin` | `admin` | Administrator (pembuat situs) |
| `rahma` | `demo` | Administrator |
| `maya` | `demo` | Admin (kelola dan hapus semua konten) |
| `rina`, `dimas` | `demo` | Author |
| `budi`, `sari` | `demo` | Reviewer |
| `dewi` | `demo` | Publisher |
| `anton` | `demo` | Auditor |

Panduan admin panel (alamat, hak tiap role, cara menambah konten): `docs/admin-panel.md`. Model konten, field, vocabulary, role, dan workflow: `docs/content-model.md`.

Frontend (responsif, aksesibilitas, SEO, cara uji di browser): `docs/frontend.md`.

Tampilan: tema `themes/kh_theme`. Gaya minimalis dan padat: satu aksen ungu, radius kecil, garis tipis, tanpa gradasi dekoratif, mode terang dan gelap. Font Inter dipasang lokal (woff2 di `themes/kh_theme/fonts/`, lisensi OFL), tanpa permintaan ke Google Fonts. Teks antarmuka 16px, isi artikel 16,5px dengan lebar baris maksimal 70 karakter. Jarak memakai deret Fibonacci `--s1` sampai `--s7`. `css/style.css` satu berkas berurut, tanpa blok penimpa. Beranda dari modul `modules/kh_home` (markup di `templates/kh-home.html.twig`), bentuk isi per jenis dari `setup/body.php`.

### Fitur antarmuka

| Fitur | Cara pakai | Berkas |
|-------|------------|--------|
| Command palette | Tekan Ctrl+K (Cmd+K di Mac) atau `/`, atau klik kolom cari di header. Mengetik dua huruf memunculkan hasil langsung. | `themes/kh_theme/js/palette.js`, `modules/kh_search` |
| Filter di mobile | Di layar 860px ke bawah muncul tombol Filter dengan jumlah filter aktif. Panel terbuka dari bawah. Filter aktif tampil sebagai chip. | `themes/kh_theme/js/facets.js` |
| Tersimpan (bookmark) | Ikon penanda di kartu dan tombol Simpan di halaman konten. Daftar disimpan di browser, tanpa login, maksimal 100 konten. Halaman `/tersimpan`. | `themes/kh_theme/js/bookmarks.js`, `modules/kh_bookmark` |
| Bagikan ke sosmed | Tombol WhatsApp, Facebook, X, LinkedIn, dan Salin tautan di konten Published. Preview tautan memakai Open Graph dan Twitter Card: judul, ringkasan, cover. Preview hanya muncul bila situs bisa diakses publik, bukan dari localhost. | `setup/social.php`, `js/share.js` |
| Umpan balik | "Apakah halaman ini membantu?" di bawah isi konten Published. Laporan di `/admin/reports/kh-feedback`. | `modules/kh_feedback` |
| Banner kesegaran | Perlu review, Segera direview, Diarsipkan, Pratinjau. Memakai field Review Date. | `kh_theme_freshness()` di `kh_theme.theme` |
| Mode gelap | Tombol di header, pilihan disimpan di browser. | `js/theme.js`, `templates/html.html.twig` |
| Remah roti | Jalur penuh di semua halaman selain beranda, plus JSON-LD BreadcrumbList. | `modules/kh_home/src/KhBreadcrumbBuilder.php`, `templates/breadcrumb.html.twig` |
| Menu akun | Hanya setelah masuk: nama, role, dan pintasan sesuai izin. Belum masuk hanya tautan "Masuk". | `js/account.js`, `kh_theme_account_menu()` |
| Bilah pengelola | Di halaman konten: status, Sunting, Riwayat revisi, Hapus, dan langkah workflow berikutnya. | `kh_theme_editor_bar()` |
| Halaman 403 dan 404 | Kode, penjelasan, kotak cari, dan tautan lima area. | `modules/kh_home/src/Controller/ErrorController.php` |

Situs yang sudah berjalan perlu mengaktifkan modul baru:

```bash
docker compose exec drupal vendor/bin/drush en kh_search kh_bookmark kh_feedback -y
docker compose exec drupal vendor/bin/drush cr
```

### Cek tiga kriteria nilai

| Kriteria | Cara memeriksa |
|----------|----------------|
| Mudah ditemukan | Buka `/prosedur/sop-perjalanan-dinas` dan `/topik/cuti`. Alamat tetap dan bisa di-bookmark. |
| Metadata terbaca mesin | Lihat sumber halaman konten: `<meta name="description">` dan `<script type="application/ld+json">`. |
| Entri admin tidak salah kategori | Masuk sebagai `rina` (Author), tambah Bantuan: pilihan Jenis hanya FAQ dan Troubleshooting. Kosongkan Departemen, Topik, atau Ringkasan: form menolak. |

### Ekspor konfigurasi ke repo

```bash
docker compose exec drupal vendor/bin/drush config:export -y
```

Hasilnya masuk ke `config/` dan bisa di-commit.

### Perintah harian

```bash
docker compose stop            # berhenti, data aman
docker compose down            # hapus container, data tetap di volume
docker compose down -v         # hapus semua data (instalasi mulai dari nol)
```

### Catatan

- Kode Drupal ada di volume `drupal-code`, bukan di folder ini. Hanya `config/` yang masuk repo.
- Kata sandi di file ini hanya untuk lokal. Jangan dipakai di server publik.
- Port 8080 dipakai aplikasi lain? Set `DRUPAL_PORT=8081` (dan `BASE_URL=http://127.0.0.1:8081` untuk `verify.sh`) sebelum `docker compose up -d`.
- Drupal core diperbarui dengan `docker compose exec drupal composer update "drupal/core-*" -W`, lalu `drush updatedb -y` dan `drush cr`.
