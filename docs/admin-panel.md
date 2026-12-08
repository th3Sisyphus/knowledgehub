# Panduan Admin Panel

Panduan ini untuk akun lokal Knowledge Hub. Akun dan sandi di bawah hanya untuk pengembangan di komputer sendiri. Jangan dipakai di server publik.

## Masuk

Buka http://127.0.0.1:8080/user/login

Pakai `127.0.0.1`, bukan `localhost`. Di beberapa mesin `localhost` mengarah ke IPv6 dan port 8080 bisa dipegang program lain, sehingga halaman memberi 404. Docker hanya mendengar di `127.0.0.1`. Bila port 8080 dipakai aplikasi lain, pakai `DRUPAL_PORT` (lihat README).

Semua akun demo memakai sandi `demo`. Satu orang memegang satu role.

| Akun | Role | Tugas |
|------|------|-------|
| `maya` | Admin | Mengelola semua konten dan term, termasuk menghapus |
| `rina`, `dimas` | Author | Menulis dan memperbaiki draf, mengirim ke review |
| `budi`, `sari` | Reviewer | Memeriksa konten, menyetujui atau mengembalikan |
| `dewi` | Publisher | Menerbitkan, menarik, dan menjadwalkan konten yang sudah disetujui |
| `anton` | Auditor | Hanya membaca dan meninjau hak akses |
| `rahma` | Administrator | Konfigurasi, akun, role, dan sistem |
| `admin` (sandi `admin`) | Administrator | Akun pembuat situs |

Tampilan admin memakai tema Claro bawaan Drupal. Tampilan publik memakai tema `kh_theme`.

## Alamat penting

Kode HTTP hasil login otomatis ke tiap alamat. "ya" berarti 200, "tidak" berarti 403.

| Alamat | Fungsi | Administrator | Admin | Author | Reviewer | Publisher | Auditor |
|--------|--------|:-------------:|:-----:|:------:|:--------:|:---------:|:-------:|
| `/admin/content` | daftar semua konten | ya | ya | ya | ya | ya | ya |
| `/node/add` | tambah konten | ya | ya | ya | tidak | tidak | tidak |
| `/admin/content/moderated` | antrean moderasi (In Review dan Approved) | ya | ya | tidak | ya | ya | ya |
| `/admin/structure/taxonomy` | kelola term | ya | ya | ya | tidak | tidak | tidak |
| `/admin/reports/audit-akses` | audit akses (akun, role, akun tidak aktif) | ya | tidak | tidak | tidak | tidak | ya |
| `/admin/reports/dblog` | log sistem | ya | tidak | tidak | tidak | tidak | ya |
| `/admin/people` | kelola akun dan role | ya | tidak | tidak | tidak | tidak | tidak |
| `/admin/modules` | modul | ya | tidak | tidak | tidak | tidak | tidak |

## Halaman profil

Setelah masuk, Drupal membuka halaman profil akun (`/user/ID`). Halamannya berisi inisial, role, tanggal bergabung, dan kartu pintasan. Kartu hanya muncul bila akun itu punya izinnya. Pintasan hanya tampil di profil milik sendiri.

## Hak tiap role

Prinsipnya least privilege dan pemisahan tugas: penulis tidak menerbitkan, peninjau tidak menerbitkan, penerbit tidak mengubah isi, auditor tidak mengubah apa pun.

**Admin.**
- Mengelola semua konten di lima content type: membuat, mengedit, dan **menghapus** konten siapa pun, serta mengelola media.
- Mengelola term taxonomy, termasuk menghapus.
- Boleh menyimpan draf dan mengirim ke review. Konten yang sudah In Review atau Approved tidak bisa diedit, hanya dihapus.
- Tidak menyetujui atau menerbitkan, tidak menjadwalkan, dan tidak membuka log, akun, role, atau modul.

**Author.**
- Membuat konten di lima content type dan menyunting konten miliknya sendiri. Draf orang lain tidak terlihat.
- Menambah dan mengubah term taxonomy.
- Mengirim konten ke review, dan menarik konten terbit kembali ke Draft untuk direvisi.
- Tidak bisa menyetujui atau menerbitkan.

**Reviewer.**
- Melihat semua konten di semua status. Mengerjakan konten In Review: menyetujui (menjadi Approved) atau mengembalikan ke Draft.
- Form edit mengunci semua field isi. Hanya status moderasi dan catatan revisi yang bisa diubah.
- Tidak bisa membuat konten, mengelola term, atau menerbitkan.

**Publisher.**
- Melihat semua konten di semua status. Mengerjakan konten Approved (terbitkan atau kembalikan ke Draft), konten Published (tarik ke Archived), dan konten Archived (pulihkan ke Draft).
- Satu-satunya role yang menjadwalkan terbit dan arsip.
- Form edit mengunci semua field isi, kecuali status moderasi, catatan revisi, dan jadwal.
- Tidak bisa membuat konten atau mengubah isinya.

**Auditor.**
- Hanya membaca: semua konten di semua status, riwayat revisi, jadwal, log sistem, dan halaman Audit akses.
- Tanpa izin buat, ubah, atau transisi apa pun. Temuan audit (misalnya akun yang tidak aktif) diteruskan ke Administrator.

**Administrator.** Semua akses, termasuk modul, konfigurasi, akun, role, dan workflow. Menghapus konten secara permanen, seperti Admin. Untuk menarik konten dari publik tanpa kehilangan riwayat revisi, Publisher memakai transisi Archive.

## Workflow konten

Status: Draft, In Review, Approved, Published, Archived.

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

Pembaca tanpa login hanya melihat konten Published. Draft, In Review, Approved, dan Archived memberi 403.

## Menambah konten (alur lengkap)

1. **Author** (`rina`): buka `/node/add` dan pilih content type sesuai grup (Prosedur, Referensi, Pembelajaran, Bantuan, atau Alat Kerja).
2. Isi Judul, Jenis, Departemen, Topik, dan Ringkasan. Ringkasan maksimal 160 karakter dan dipakai sebagai meta description. Isi juga empat field tata kelola: Owner (pilihan Author), Reviewer (pilihan Reviewer), Tanggal review, dan Review frequency. Kesembilan field ini wajib.
3. Pilihan Jenis hanya menampilkan jenis milik content type itu. Contoh: di Bantuan hanya FAQ dan Troubleshooting.
4. Pada "Simpan sebagai" pilih **In Review**, lalu simpan.
5. **Reviewer** (`budi`): buka `/admin/content/moderated`, klik Sunting pada konten itu, pilih **Approved**, simpan.
6. **Publisher** (`dewi`): buka `/admin/content/moderated` (konten kini berstatus Approved), klik Sunting, pilih **Published**, simpan.
7. Pengunjung tanpa login kini bisa membuka konten itu. Sebelum langkah 6 hasilnya 403.

Konten contoh untuk mencoba: `setup/demo_inreview.php` membuat tiga konten In Review (untuk Reviewer) dan satu konten Approved (untuk Publisher).

Cover: pilih atau unggah gambar di field Cover (rasio 16:9). Teks alternatif wajib diisi supaya pembaca layar bisa membacanya.

Jadwal terbit (hanya Publisher dan Administrator): buka konten yang berstatus Approved, isi "Publish on" dan state tujuan Published. Konten pindah ke Published saat cron berjalan pada tanggal itu. "Unpublish on" dengan state Archived mengarsipkan konten terbit pada tanggalnya. Tanggal di masa lalu ditolak.

Video dan lampiran: di Pembelajaran isi field Video (tautan YouTube atau Vimeo). Di Alat Kerja dan Prosedur isi Lampiran (pdf, docx, xlsx, pptx). Keduanya lewat pustaka media: pilih berkas yang ada atau tambah baru.

Alamat konten dibuat otomatis dari judul, contoh `/prosedur/sop-perjalanan-dinas`. Bila judul diganti, alamat lama tetap hidup.

## Audit akses

Halaman `/admin/reports/audit-akses` (Auditor dan Administrator) menampilkan semua akun dengan role, status, dan waktu masuk terakhir. Akun yang belum pernah masuk atau tidak masuk lebih dari 90 hari ditandai "Tinjau" dan diurutkan paling atas. Tabel kedua menampilkan tiap role dengan jumlah akun, jumlah izin, dan transisi workflow yang dipegang.

Prosedur tinjau: tiap triwulan Auditor membuka halaman ini dan mencatat akun yang ditandai. Administrator memblokir atau mencabut role akun itu di `/admin/people`.

## Yang belum dibuat

- Link ke admin di header situs publik. Footer punya "Masuk Admin" ke `/user/login`.
- Form "Tambah Konten" khusus seperti di prototipe HTML. Drupal memakai form bawaannya.
- Pemblokiran akun otomatis. Audit akses menandai, Administrator yang bertindak.
