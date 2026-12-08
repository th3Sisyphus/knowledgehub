# Model Konten Knowledge Hub

Dokumen ini menjelaskan content type, field, vocabulary, relasi, metadata, dan role di Drupal. Isinya dibaca dari konfigurasi yang berjalan (`config/`), bukan dari rancangan awal. Sumber kebenaran tetap `config/` dan skrip di `setup/`.

## 1. Content type

Lima content type, satu per grup di IA Milestone 3. Field Jenis memisahkan jenis di dalam grup.

| Content type | Nama mesin | Jenis (vocabulary) | Jumlah node |
|--------------|------------|--------------------|-------------|
| Prosedur | `prosedur` | SOP, Panduan Kerja, Checklist (`jenis_prosedur`) | 8 |
| Referensi | `referensi` | Knowledge Article, Kebijakan, Glossary, Studi Kasus (`jenis_referensi`) | 7 |
| Pembelajaran | `pembelajaran` | Tutorial, Video Tutorial (`jenis_pembelajaran`) | 7 |
| Bantuan | `bantuan` | FAQ, Troubleshooting (`jenis_bantuan`) | 6 |
| Alat Kerja | `alat_kerja` | Template (`jenis_alat_kerja`) | 5 |

Alasan memilih lima tipe, bukan 13 atau satu: field tiap grup berbeda (Difficulty hanya di Pembelajaran, Nomor dokumen hanya di Referensi), sehingga satu tipe generik akan menyimpan banyak field kosong. Tiga belas tipe menggandakan form dan tampilan yang hampir sama. Jenis baru cukup menambah term di vocabulary grupnya.

Dua entri Kontak di prototipe (Bagian Administrasi, Helpdesk IT) bukan konten. Prototipe memakainya sebagai widget kontak. Keduanya tidak diimpor.

## 2. Field

Field dibagi menurut tujuan (lihat bagian 6). Kolom Tipe memakai nama tipe Drupal.

| Field | Nama mesin | Tipe | Wajib | Banyak nilai | Ada di |
|-------|------------|------|-------|--------------|--------|
| Judul | `title` | teks | ya | tidak | semua |
| Jenis | `field_jenis` | referensi term | ya | tidak | semua |
| Departemen | `field_departemen` | referensi term | ya | tidak | semua |
| Topik | `field_topik` | referensi term | ya | tidak | semua |
| Ringkasan | `field_ringkasan` | teks, maks 160 karakter | ya | tidak | semua |
| Isi | `body` | teks panjang | tidak | tidak | semua |
| Tanggal | `field_tanggal` | tanggal | tidak | tidak | semua |
| ID asal (prototipe) | `field_slug_asal` | teks | tidak | tidak | semua |
| Audience | `field_audience` | referensi term | tidak | ya | Prosedur, Referensi, Pembelajaran |
| Difficulty | `field_difficulty` | referensi term | tidak | tidak | Pembelajaran |
| Versi | `field_versi` | teks, maks 20 | tidak | tidak | semua |
| Nomor dokumen | `field_nomor` | teks, maks 64 | tidak | tidak | Referensi |
| Wajib dipatuhi | `field_wajib` | boolean | tidak | tidak | Prosedur, Referensi |
| Callout | `field_callout` | teks panjang | tidak | tidak | Referensi, Bantuan |
| Kode sumber (inventaris) | `field_sumber` | teks, maks 32 | tidak | tidak | Prosedur, Referensi, Pembelajaran |
| Durasi (detik) | `field_durasi` | bilangan bulat, minimum 1 | tidak | tidak | Pembelajaran |
| Owner | `field_owner` | referensi akun (role Author, Admin, atau Administrator) | ya | tidak | semua |
| Reviewer | `field_reviewer` | referensi akun (role Reviewer) | ya | tidak | semua |
| Tanggal review | `field_tanggal_review` | tanggal | ya | tidak | semua |
| Review frequency | `field_frekuensi_review` | daftar: Bulanan, Triwulanan, Semester, Tahunan | ya | tidak | semua |
| Cover | `field_cover` | referensi media (tipe Image) | tidak | tidak | semua |

Aturan validasi:
- Judul, Jenis, Departemen, Topik, Ringkasan, Owner, Reviewer, Tanggal review, dan Review frequency wajib. Drupal menolak simpan bila ada yang kosong.
- Owner hanya menampilkan akun role Author, Admin, atau Administrator. Reviewer hanya menampilkan akun role Reviewer.
- Ringkasan maksimal 160 karakter, satu kalimat.
- Jenis, Departemen, Topik, Audience, dan Difficulty berupa pilihan terkontrol. Form tidak membuat term baru (`auto_create` mati).
- Jenis hanya menerima term dari vocabulary milik grup content type itu. Memilih SOP di content type Bantuan ditolak validasi.
- Audience opsional karena kebijakan dan referensi tertentu berlaku untuk semua audience. Semua 33 node yang diimpor memiliki Departemen dan Topik.
- `field_sumber` menyimpan kode inventaris Milestone 2 (contoh C03), bukan URL.

## 3. Vocabulary terkontrol

Hanya Administrator, Admin, dan Author yang boleh menambah atau mengubah term. Admin dan Administrator boleh menghapus term.

| Vocabulary | Nama mesin | Term | Aturan pakai |
|------------|------------|------|--------------|
| Departemen | `departemen` | HR, Finance, IT, Operations | Satu nilai per konten. Departemen pemilik isi. |
| Audience | `audience` | Pegawai Baru, Pegawai Lama, Supervisor, SME | Boleh lebih dari satu. Siapa yang perlu membaca. |
| Topik | `topik` | Cuti, Keselamatan Kerja, Kinerja, Komunikasi, Pelaporan, Penggunaan Sistem, Perjalanan Dinas, Rekrutmen | Satu nilai per konten. Dasar konten terkait. |
| Difficulty | `difficulty` | Dasar, Menengah, Lanjutan | Hanya konten Pembelajaran. |
| Jenis Prosedur | `jenis_prosedur` | SOP, Panduan Kerja, Checklist | Hanya content type Prosedur. |
| Jenis Referensi | `jenis_referensi` | Knowledge Article, Kebijakan, Glossary, Studi Kasus | Hanya content type Referensi. |
| Jenis Pembelajaran | `jenis_pembelajaran` | Tutorial, Video Tutorial | Hanya content type Pembelajaran. |
| Jenis Bantuan | `jenis_bantuan` | FAQ, Troubleshooting | Hanya content type Bantuan. |
| Jenis Alat Kerja | `jenis_alat_kerja` | Template | Hanya content type Alat Kerja. |

Sinonim pencarian dari prototipe (`SYNONYMS` di `data.js`, contoh "perdin" ke "perjalanan dinas") ada di `modules/kh_home/kh_home.module`. Kata kunci yang cocok diganti grup OR: kata asli atau istilah konten, jadi hasil asli tidak hilang.

## 4. Relasi

| Dari | Ke | Cara | Dipakai untuk |
|------|----|------|---------------|
| Konten | Jenis, Departemen, Topik, Audience, Difficulty | referensi term | facet, filter, label di daftar |
| Konten | Konten lain | Topik yang sama | blok Konten terkait di halaman konten (maks 5, hanya yang terbit) |

Facet per grup mengikuti IA Milestone 3.

| Grup | Facet |
|------|-------|
| Prosedur, Referensi | Departemen, Audience, Topik, Jenis |
| Pembelajaran | Audience, Difficulty, Topik, Jenis |
| Bantuan | Departemen, Topik, Jenis |
| Alat Kerja | Departemen |

## 5. Tata kelola konten

Tiap konten membawa delapan atribut tata kelola dari kasus Knowledge Hub. Empat punya field baru. Empat memakai fitur Drupal yang sudah ada.

| Atribut | Sumber di Drupal |
|---------|------------------|
| Owner | `field_owner` |
| Author | pembuat node (Authored by) |
| Reviewer | `field_reviewer` |
| Tanggal review | `field_tanggal_review` |
| Review frequency | `field_frekuensi_review` |
| Status | status moderasi (Draft, In Review, Approved, Published, Archived) |
| Versi | `field_versi` dan riwayat revisi |
| Related content | blok Konten terkait (Topik yang sama) |

Halaman konten menampilkan Owner, Reviewer, Review Date, Review frequency, dan Versi di blok bawah isi. `setup/governance.php` mengisi konten lama: Owner `rina`, Reviewer `budi`, frekuensi Tahunan, tanggal review satu tahun setelah Tanggal konten, Versi 1.0. Skrip ini hanya mengisi field kosong.

Belum ada: pengingat atau daftar konten yang lewat jatuh tempo review, dan status Periodic Review di workflow.

## 6. Metadata

| Jenis metadata | Isi | Field atau mekanisme |
|----------------|-----|----------------------|
| Deskriptif | apa isi konten | Judul, Ringkasan (jadi `meta description`), Jenis, Topik, Departemen, Audience, Difficulty |
| Struktural | bagaimana konten terhubung dan ditampilkan | Content type, Jenis per grup, alias URL, menu utama, konten terkait |
| Administratif | siapa, kapan, status | Tanggal, Versi, Nomor dokumen, Wajib dipatuhi, status moderasi, revisi, kode sumber, ID asal |

Metadata mesin:
- Meta description memakai `[node:field_ringkasan]` di semua content type.
- JSON-LD schema.org lewat Schema.org Metatag.

| Content type | `@type` | Alasan |
|--------------|---------|--------|
| Prosedur | WebPage | HowTo butuh data langkah terstruktur yang belum ada di konten |
| Referensi | Article | judul, ringkasan, tanggal terbit dan ubah |
| Pembelajaran | Course | nama dan deskripsi |
| Bantuan | WebPage | FAQPage atau QAPage butuh pasangan tanya-jawab terstruktur yang belum ada |
| Alat Kerja | WebPage | dokumen siap isi |

## 7. Alias URL (Pathauto)

| Objek | Pola | Contoh |
|-------|------|--------|
| Prosedur | `/prosedur/[judul]` | `/prosedur/sop-perjalanan-dinas` |
| Referensi | `/referensi/[judul]` | `/referensi/kebijakan-cuti-tahunan-pegawai-kontrak` |
| Pembelajaran | `/pembelajaran/[judul]` | `/pembelajaran/cascading-kinerja` |
| Bantuan | `/bantuan/[judul]` | |
| Alat Kerja | `/alat-kerja/[judul]` | |
| Term | `/[vocabulary]/[nama]` | `/topik/cuti` |

Dua judul sama tidak bentrok: Pathauto menambah akhiran angka.

## 8. Role, workflow, dan akses

Enam role kerja, masing-masing satu tugas (spesifikasi tunggal di `setup/roles_spec.php`, diperiksa oleh `setup/checks/roles.php`):

| Role | Nama mesin | Hak |
|------|------------|-----|
| Admin | `content_admin` | kelola semua konten dan term, termasuk **hapus**. Boleh simpan draf dan kirim ke review. Tidak menyetujui, menerbitkan, atau memegang konfigurasi |
| Author | `author` | buat dan edit konten milik sendiri, kelola term, kirim ke review. Tidak menyetujui atau menerbitkan |
| Reviewer | `reviewer` | periksa konten In Review, setujui atau kembalikan. Isi terkunci di form. Tidak menerbitkan |
| Publisher | `publisher` | terbitkan konten Approved, tarik konten terbit, pulihkan arsip, jadwalkan terbit. Isi terkunci di form |
| Auditor | `auditor` | hanya baca: semua status, revisi, log, laporan Audit akses. Tanpa izin ubah |
| Administrator | `super_admin` | semua akses, termasuk konfigurasi, akun, dan role |
| Pembaca | anonim | hanya konten Published |

Prinsip keamanan akses: least privilege (tiap role hanya izin tugasnya), separation of duties (penulis, peninjau, dan penerbit dipisah), default deny (role baru tanpa izin, daftar izin eksplisit), dan audit (halaman Audit akses).

Workflow `kh_editorial` pada semua content type:

| Transisi | Dari | Ke | Pemegang |
|----------|------|----|----------|
| Simpan Draft | Draft | Draft | Author, Admin |
| Kirim ke Review | Draft | In Review | Author, Admin |
| Revisi konten terbit | Published | Draft | Author, Admin |
| Setujui (siap terbit) | In Review | Approved | Reviewer |
| Kembalikan ke Draft | In Review | Draft | Reviewer |
| Terbitkan | Approved | Published | Publisher |
| Kembalikan ke Draft | Approved | Draft | Publisher |
| Tarik (Arsipkan) | Published | Archived | Publisher |
| Pulihkan ke Draft | Archived | Draft | Publisher |

Catatan perilaku:
- Konten hanya bisa diedit oleh role yang punya transisi dari state-nya. Menghapus tidak terikat transisi: Admin dan Administrator menghapus di state mana pun. Aksi massal "Terbitkan konten" bawaan Drupal ditolak untuk konten bermoderasi, jadi tidak bisa dipakai melewati workflow. Reviewer hanya mengerjakan In Review. Publisher hanya mengerjakan Approved, Published, dan Archived. Tidak ada yang bisa membuka form edit Draft selain pemilik (Author) dan Administrator.
- Reviewer dan Publisher membutuhkan izin edit supaya bisa memakai transisi. Modul `kh_workflow` mengunci semua field isi di form mereka. Hanya status moderasi, catatan revisi, dan jadwal terbit (Publisher) yang terbuka.
- Author hanya melihat dan mengedit konten miliknya sendiri yang berstatus Draft, ditambah semua konten Published.
- Anonim tidak melihat Draft, In Review, Approved, dan Archived.
- Respons 403 tidak disimpan browser (`cache.page.max_age` 0), supaya konten yang baru terbit langsung terlihat oleh pengunjung.

Akun demo (lokal saja, sandi `demo`): `maya` (Admin), `rina` dan `dimas` (Author), `budi` dan `sari` (Reviewer), `dewi` (Publisher), `anton` (Auditor), `rahma` (Administrator). Akun `admin` / `admin` dibuat oleh installer.

## 9. Penjadwalan, media, dan API

Penjadwalan (modul Scheduler dan Scheduler Content Moderation Integration):
- Field Publish on dan Unpublish on, beserta state tujuan, ada di semua content type. Konten Approved dengan Publish on pindah ke Published. Konten Published dengan Unpublish on pindah ke Archived. Keduanya berjalan lewat cron.
- Hanya Publisher dan Administrator yang boleh menjadwalkan, sejalan dengan hak menerbitkan. Tanggal terbit di masa lalu ditolak. `setup/scheduler.php` mengaktifkannya per content type.

Media (modul Media dan Media Library, `setup/media.php`):

| Tipe media | Sumber | Field | Content type |
|------------|--------|-------|--------------|
| Video eksternal | YouTube atau Vimeo (oEmbed) | `field_video`, satu nilai | Pembelajaran |
| Dokumen | berkas pdf, docx, xlsx, pptx | `field_lampiran`, banyak nilai | Alat Kerja, Prosedur |

Video tampil di atas isi halaman. Lampiran tampil di bawah isi. Tipe audio, image, dan video bawaan modul Media tidak dipakai.

API (JSON:API bawaan Drupal):
- Hanya baca. POST, PATCH, dan DELETE ditolak (405).
- Pengunjung anonim hanya melihat konten Published. Draft, In Review, Approved, dan Archived tidak muncul. Konfigurasi sistem (field, role) tidak terbuka.
- Contoh: `/jsonapi/node/prosedur` dan `/jsonapi/taxonomy_term/topik`. Nama tampilan akun Owner dan Reviewer ikut terlihat, sama seperti di halaman konten.

## 10. Pemetaan ke contoh content type Artikel

Slide perkuliahan memberi contoh content type Artikel. Tiap bagiannya ada di Knowledge Hub:

| Contoh pada slide | Di Knowledge Hub |
|-------------------|------------------|
| title (text) | `title` |
| summary (text) | `field_ringkasan`, maksimal 160 karakter, wajib |
| body (rich text) | `body`, format teks Basic HTML dengan CKEditor 5 |
| cover (media) | `field_cover`, media tipe Image. Teks alternatif wajib. Gaya gambar `kh_cover_card` (480x270) dan `kh_cover_full` (1200x675) |
| author | pembuat node (Authored by), ditampilkan sebagai Penulis. Owner dan Reviewer berupa field akun tersendiri |
| published_at | tanggal konten (`field_tanggal`) dan tanggal dibuat (`created`, ikut di API). Terbit terjadwal lewat Scheduler |
| status | status moderasi (Draft, In Review, Approved, Published, Archived) |
| language | `langcode` (Indonesia), `lang="id"` di semua halaman |
| SEO description | meta description dari Ringkasan, plus JSON-LD dan Open Graph |
| relasi artikel ke penulis | referensi akun (`uid`, `field_owner`, `field_reviewer`) |
| relasi artikel ke kategori | referensi term: Jenis, Departemen, Topik, Audience, Difficulty |
| output kartu daftar | tampilan teaser dengan cover, tag, dan ringkasan |
| output halaman detail | `node--kh--full` dengan cover, metadata, isi, dan blok review |
| output respons API | JSON:API, cover lewat `include=field_cover.field_media_image` |

Cover bawaan 33 konten awal adalah gambar pengisi per grup (gradasi warna, dibuat oleh `setup/cover.php`). Editor menggantinya lewat field Cover.

## 11. Yang belum ada

- Halaman beranda khusus. Beranda memakai halaman Cari (semua konten dan pencarian).
- Konten Kontak dari prototipe.
- Video dan lampiran belum terisi di 33 konten awal. Strukturnya siap, isinya menunggu tautan dan berkas nyata.
- Cover 33 konten awal masih gambar pengisi per grup, bukan gambar khas tiap konten.
- Facet untuk Departemen di Pembelajaran. Mengikuti IA Milestone 3, grup ini tidak memakainya.
