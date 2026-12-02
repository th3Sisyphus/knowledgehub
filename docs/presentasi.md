# Panduan presentasi ke dosen

Susunan ini mengikuti rubrik Milestone 5 (CMS Implementation) di RPS dan tiga kriteria nilai dosen. Kerangka waktunya 10 sampai 12 menit ditambah tanya jawab. Sesuaikan dengan waktu yang diberikan.

## Prinsip

- Tunjukkan, jangan jelaskan. Setiap klaim punya satu layar yang bisa dibuka.
- Urutkan menurut rubrik. Dosen menilai per kriteria, jadi beri tanda kriteria apa yang sedang kamu bahas.
- Sebut batasan sendiri sebelum ditanya. Itu menambah kepercayaan.

## Alur (dengan bobot rubrik)

| Menit | Bagian | Rubrik | Yang dibuka |
|-------|--------|--------|-------------|
| 0:00 | Masalah dan tujuan | | Satu slide: pegawai baru sulit tahu "bagaimana cara melakukan sesuatu". Tiga kriteria dosen. |
| 0:45 | Mengapa Drupal | Kesesuaian CMS 10% | Satu slide perbandingan Drupal, WordPress, Strapi terhadap kebutuhan (lihat bagian bawah). |
| 1:45 | Content type dan field | Content type 20%, Field dan metadata 15% | `/admin/structure/types`, lalu form tambah Bantuan: field wajib, Jenis hanya milik grup. |
| 4:00 | Taksonomi dan relasi | Taxonomy 15% | `/admin/structure/taxonomy`, lalu `/topik/cuti` dan blok Konten terkait. |
| 5:00 | Navigasi, pencarian, filter | Navigasi dan search 15% | Cari "perdin", pakai facet, buka di layar HP (F12, mode perangkat). |
| 7:00 | Role dan workflow | Role dan workflow 15% | Alur Author, Reviewer, Publisher (skrip demo di bawah) dan halaman Audit akses. |
| 9:30 | Kualitas teknis | Kualitas teknis 10% | `bash setup/verify.sh`, hasil axe, JSON:API. |
| 10:30 | Batasan dan langkah berikut | | Satu slide jujur. |

## Satu slide pemetaan (sangat disarankan)

Dosen menggaris bawahi beberapa hal di slide kuliah. Tunjukkan bahwa semuanya ada:

| Slide dosen | Di proyek | Bukti |
|-------------|-----------|-------|
| Backend: content type, field, relasi, taksonomi, metadata | 5 content type, 9 vocabulary | `/admin/structure/types` |
| User, role, permission, resource | 7 akun, 5 role, izin spesifik per tipe dan per kepemilikan (own atau any) | `/admin/reports/audit-akses` |
| Role dalam organisasi: Author, Reviewer, Publisher, Administrator | Author, Reviewer, Publisher, Administrator, ditambah Admin (konten) dan Auditor | demo role di bawah |
| Prinsip keamanan akses: **Audit** (digaris bawahi) | halaman Audit akses, akun tidak aktif ditandai | `/admin/reports/audit-akses` |
| Editorial workflow | Draft, In Review, Approved, Published, Archived, 9 transisi | demo role di bawah |
| Validasi, versioning, penjadwalan, publikasi | field wajib, 171 revisi, Scheduler, moderasi | form konten, tab revisi, kolom Publish on |
| **Indeks pencarian** (digaris bawahi) | Search API, 33 dari 33 konten terindeks | `/admin/config/search/search-api` |
| Media dan API | Media Library (video dan lampiran), JSON:API | `/jsonapi/node/prosedur` |
| **Navigasi dan pencarian** (digaris bawahi) | menu per grup, breadcrumb, sinonim, facet | `/cari?search_api_fulltext=perdin` |
| Responsif, aksesibilitas, SEO | 0 pelanggaran axe WCAG 2.2 AA, sitemap, JSON-LD | `docs/frontend.md` |
| Contoh Artikel: title, **summary, body, cover** | `title`, `field_ringkasan`, `body`, `field_cover` | `docs/content-model.md` bagian 10 |

## Tiga kriteria nilai dosen (tunjukkan eksplisit)

1. **Mudah ditemukan.** Buka `/prosedur/sop-perjalanan-dinas` dan `/topik/cuti`. Alamat tetap, bisa di-bookmark. Buka `/sitemap.xml`.
2. **Metadata terbaca mesin.** Di halaman konten, klik kanan, View Page Source. Tunjukkan `<meta name="description">` dan blok `application/ld+json`.
3. **Entri admin tidak salah kategori.** Masuk sebagai `rina` (Author), tambah Bantuan. Pilihan Jenis hanya FAQ dan Troubleshooting. Kosongkan Departemen atau Ringkasan, form menolak.

## Role dan permission (slide "Role dalam organisasi", "Permission harus spesifik", "Prinsip keamanan akses")

| Peran di slide | Role di proyek | Akun demo | Tugas |
|----------------|----------------|-----------|-------|
| (admin konten) | Admin | `maya` | Mengelola semua konten dan term, termasuk menghapus |
| Author | Author | `rina`, `dimas` | Menulis dan memperbaiki draf, mengirim ke review |
| Reviewer | Reviewer | `budi`, `sari` | Memeriksa fakta, kelengkapan, kualitas. Menyetujui atau mengembalikan |
| Publisher | Publisher | `dewi` | Memutuskan terbit atau penarikan, menjadwalkan |
| Administrator | Administrator | `rahma`, `admin` | Konfigurasi, akun, role, sistem |
| (audit, dari prinsip keamanan) | Auditor | `anton` | Hanya baca dan meninjau hak akses |

| Permission di slide | Implementasi |
|---------------------|--------------|
| Create (per tipe) | `create <tipe> content`, Author dan Admin |
| Edit own atau any | Author: `edit own`. Reviewer dan Publisher: `edit any`, tapi isi terkunci di form, hanya status yang terbuka |
| View | Author melihat Draft miliknya. Reviewer, Publisher, Auditor melihat semua status. Pengunjung hanya Published |
| Delete | Admin (`delete any <tipe> content`) dan Administrator. Penarikan dari publik memakai transisi Archive (Publisher) supaya riwayat revisi tetap ada |
| Transition | Author: Simpan Draft, Kirim ke Review, Revisi. Reviewer: Setujui, Kembalikan. Publisher: Terbitkan, Kembalikan, Tarik, Pulihkan |

| Prinsip keamanan | Bukti |
|------------------|-------|
| Least privilege | Admin 66 izin, Author 44, Reviewer 14, Publisher 18, Auditor 9. Izin sensitif (konfigurasi, akun, role, modul) hanya Administrator |
| Separation of duties | Penulis tidak menyetujui, peninjau tidak menerbitkan, penerbit tidak mengubah isi, auditor tidak mengubah apa pun |
| Default deny | Daftar izin eksplisit per role. Pendaftaran akun `admin_only`. Draft memberi 403 ke pengunjung |
| **Audit** | `/admin/reports/audit-akses`: akun, role, login terakhir, penanda akun tidak aktif lebih dari 90 hari atau belum pernah masuk |

Bukti "milik sendiri" (resource): Author tidak bisa melihat atau mengedit Draft milik Author lain. Diuji otomatis di `setup/checks/roles.php`.

## Skrip demo role dan workflow (jendela terpisah per akun)

Siapkan jendela yang sudah login lebih dulu: jendela biasa untuk `rina` (Author), jendela samaran untuk `budi` (Reviewer), profil browser lain untuk `dewi` (Publisher) dan `anton` (Auditor), dan satu jendela tanpa login untuk pengunjung. Sandi semua akun `demo`.

1. Author (`rina`): `/node/add/bantuan`, isi semua field wajib, "Simpan sebagai" In Review, simpan. Atau pakai konten contoh yang sudah ada.
2. Pengunjung: buka alamat konten itu, hasilnya **403**.
3. Reviewer (`budi`): `/admin/content/moderated`, klik Sunting. Tunjukkan isi terkunci dan pilihan status hanya Approved atau Draft. Pilih Approved, simpan.
4. Pengunjung: muat ulang, masih **403** (disetujui belum berarti terbit).
5. Publisher (`dewi`): `/admin/content/moderated`, konten berstatus Approved. Klik Sunting, pilih Published, simpan.
6. Pengunjung: muat ulang, kini **200**.
7. Auditor (`anton`): buka `/admin/reports/audit-akses`. Tunjukkan bahwa Auditor tidak punya tombol Sunting dan form edit memberi 403.
8. Penjadwalan: sebagai Publisher pada konten Approved, isi "Publish on" beberapa menit ke depan. Saat demo, jalankan `docker compose exec drupal vendor/bin/drush scheduler:cron` setelah waktunya lewat.

Alasan desain yang bisa kamu sebut: penulis menulis tetapi tidak menyetujui atau menerbitkan. Peninjau menilai mutu tetapi tidak menerbitkan. Penerbit memutuskan tampil atau tidak tetapi tidak mengubah isi. Auditor hanya mengawasi. Pemisahan ini menjaga mutu konten dan akuntabilitas.

## Perbandingan CMS (bahan slide Kesesuaian CMS)

RPS menyebut Drupal, Strapi, dan WordPress. Dasar pemilihan harus berasal dari kebutuhan proyek, bukan kemudahan. Kebutuhan dan jawaban Drupal:

| Kebutuhan proyek | Drupal |
|------------------|--------|
| Content type dengan field berbeda per grup | bawaan inti (Field UI) |
| Taksonomi terkontrol dan relasi | bawaan inti |
| Role, permission, workflow editorial dengan peninjau | bawaan inti (Content Moderation, Workflows) |
| Revisi dan versi | bawaan inti |
| API untuk keluaran mesin | JSON:API bawaan inti |
| Metadata SEO dan JSON-LD | modul Metatag dan Schema.org Metatag |

Cek ulang pernyataan tentang pesaing sebelum mengucapkannya, dan sebut sumbernya. Gambaran umum yang bisa kamu verifikasi: WordPress umumnya membutuhkan plugin tambahan untuk content type kustom, role terperinci, dan workflow. Strapi berfokus pada backend tanpa antarmuka publik, jadi frontend harus dibangun terpisah.

## Persiapan sebelum hari H

- [ ] Jalankan Docker Desktop. `docker compose up -d`. Bila port 8080 dipakai aplikasi lain, set `DRUPAL_PORT=8081`.
- [ ] `bash setup/verify.sh`. Semua harus PASS.
- [ ] Bila port berbeda dari saat peta situs dibuat: `docker compose exec drupal vendor/bin/drush --uri=http://127.0.0.1:PORT simple-sitemap:generate`.
- [ ] Login di jendela terpisah per akun (lihat skrip demo). Zoom browser 125 persen.
- [ ] Cadangan: rekam layar satu kali demo penuh dan simpan tangkapan layar tiap bagian. Bila Docker bermasalah, tunjukkan rekaman.
- [ ] Commit dan push repo supaya ada salinan di GitHub.
- [ ] Pastikan internet hidup (font Google). Tanpa internet tampilan memakai font cadangan.

## Perilaku yang perlu kamu tahu

- Halaman publik tidak punya tab "Sunting" (tema publik memang disembunyikan dari menu admin). Masuk ke konten lewat `/admin/content` atau antrean moderasi.
- Halaman depan tidak ada login pembaca. Itu arahan dosen pada review Milestone 3.
- Akun demo hanya untuk lokal: `maya`, `rina`, `dimas`, `budi`, `sari`, `dewi`, `anton`, `rahma` (sandi `demo`).

## Batasan yang jujur (sebut sendiri)

- Workflow memisahkan Reviewer dan Publisher (Draft, In Review, Approved, Published, Archived). Soal kasus meminta dua tahap review (SME Review lalu Knowledge Manager Review) dan Periodic Review otomatis. Tahap review kedua dan Periodic Review itu langkah berikut.
- Belum ada daftar konten yang lewat jatuh tempo review, padahal field Tanggal review dan Review frequency sudah ada.
- Konten Kontak dari prototipe belum diimpor, jadi hasil pencarian belum memuat "kontak bagian terkait".
- Cover 33 konten awal adalah gambar pengisi per grup. Video dan lampiran belum terisi. Strukturnya siap.
- Aksesibilitas diuji dengan axe dan skrip keyboard. Pembaca layar sungguhan (NVDA, VoiceOver) belum dicoba.

## Pertanyaan yang mungkin muncul

| Pertanyaan | Jawaban singkat |
|------------|-----------------|
| Mengapa 5 content type, bukan 13 jenis? | Field tiap grup berbeda. Satu tipe generik menyimpan banyak field kosong. 13 tipe menggandakan form. Jenis dipisah lewat vocabulary per grup. Alasannya ada di `docs/content-model.md` bagian 1. |
| Bagaimana mencegah salah kategori? | Term terkontrol (admin tidak bisa membuat term dari form), Jenis dibatasi ke vocabulary grupnya, field wajib, validasi saat simpan. Ada pemeriksaan otomatis. |
| Siapa yang boleh mem-publish? | Hanya Publisher dan Administrator. Author menulis dan mengirim ke review, Reviewer menyetujui. |
| Bagaimana versioning? | Revisi aktif di semua content type dan field Versi. Tiap simpan membuat revisi baru dengan catatan. |
| Apakah konten bisa dipakai aplikasi lain? | Ya, lewat JSON:API hanya baca. Pengunjung anonim hanya melihat konten Published. |
| Bagaimana mengulang instalasi? | `setup.bat` atau `docker compose up -d` lalu `bash setup/restore.sh`. Konfigurasi ada di repo (`config/`). |
| Apa yang paling berisiko secara keamanan? | Sandi demo hanya untuk lokal. API tidak membuka konfigurasi. `trusted_host_patterns` diset. Core diperbarui ke 11.4.13. |
| Mengapa tanpa login pembaca dan tanpa progres belajar? | Arahan dosen pada review Milestone 3. |
