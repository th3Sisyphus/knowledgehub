<?php

/**
 * Spesifikasi tunggal role, workflow, dan akun demo. Dibaca oleh roles.php
 * (yang memasangnya) dan setup/checks/roles.php (yang memeriksanya), supaya
 * keduanya tidak berselisih.
 *
 * Pemisahan tugas: penulis tidak menerbitkan, peninjau tidak menerbitkan,
 * penerbit tidak mengubah isi, auditor hanya membaca dan tidak mengubah apa pun.
 * Admin mengelola semua konten dan term, termasuk menghapus, tetapi tidak
 * menyetujui atau menerbitkan dan tidak memegang konfigurasi sistem.
 */

// id role => label.
const KH_ROLE_LABELS = [
  'content_admin' => 'Admin',
  'author' => 'Author',
  'reviewer' => 'Reviewer',
  'publisher' => 'Publisher',
  'auditor' => 'Auditor',
  'super_admin' => 'Administrator',
];

// State tambahan di atas Draft dan Published bawaan: id => label.
const KH_STATES = [
  'in_review' => 'In Review',
  'approved' => 'Approved',
  'archived' => 'Archived',
];

// id transisi => [label, state asal, state tujuan, daftar role pemegang].
const KH_TRANSITIONS = [
  'save_draft' => ['Simpan Draft', ['draft'], 'draft', ['author', 'content_admin']],
  'submit_review' => ['Kirim ke Review', ['draft'], 'in_review', ['author', 'content_admin']],
  'revise' => ['Revisi konten terbit', ['published'], 'draft', ['author', 'content_admin']],
  'approve' => ['Setujui (siap terbit)', ['in_review'], 'approved', ['reviewer']],
  'reject' => ['Kembalikan ke Draft', ['in_review'], 'draft', ['reviewer']],
  'publish' => ['Terbitkan', ['approved'], 'published', ['publisher']],
  'send_back' => ['Kembalikan ke Draft', ['approved'], 'draft', ['publisher']],
  'archive' => ['Tarik (Arsipkan)', ['published'], 'archived', ['publisher']],
  'restore' => ['Pulihkan ke Draft', ['archived'], 'draft', ['publisher']],
];

// Akun demo (hanya lokal, sandi "demo"): nama => role.
const KH_ACCOUNTS = [
  'maya' => 'content_admin',
  'rina' => 'author',
  'dimas' => 'author',
  'budi' => 'reviewer',
  'sari' => 'reviewer',
  'dewi' => 'publisher',
  'anton' => 'auditor',
  'rahma' => 'super_admin',
];

// Akun versi lama diganti namanya (konten dan relasinya tetap).
const KH_LEGACY_ACCOUNTS = [
  'demo_admin' => 'rina',
  'demo_auditor' => 'budi',
  'demo_superadmin' => 'rahma',
];

// Role lama yang dibuang. Akun di dalamnya dipindah lewat KH_ACCOUNTS.
const KH_LEGACY_ROLES = ['kh_admin', 'administrator'];
