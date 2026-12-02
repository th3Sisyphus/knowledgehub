<?php

/**
 * Isi field tata kelola pada konten yang masih kosong: Owner, Reviewer,
 * Tanggal review, Review frequency, Versi.
 *
 * Aman diulang: hanya field kosong yang diisi. Node disimpan tanpa revisi baru
 * supaya status moderasi dan riwayat revisi tidak berubah.
 */

$bundles = ['prosedur', 'referensi', 'pembelajaran', 'bantuan', 'alat_kerja'];

// Akun demo bila ada (rina = Author, budi = Reviewer). Bila tidak, akun pertama (admin).
$owner = user_load_by_name('rina');
$reviewer = user_load_by_name('budi');
$owner_id = $owner ? (int) $owner->id() : 1;
$reviewer_id = $reviewer ? (int) $reviewer->id() : 1;

$storage = \Drupal::entityTypeManager()->getStorage('node');
$filled = 0;
foreach ($storage->loadByProperties(['type' => $bundles]) as $node) {
  $changed = FALSE;

  if ($node->get('field_owner')->isEmpty()) {
    $node->set('field_owner', $owner_id);
    $changed = TRUE;
  }
  if ($node->get('field_reviewer')->isEmpty()) {
    $node->set('field_reviewer', $reviewer_id);
    $changed = TRUE;
  }
  if ($node->get('field_frekuensi_review')->isEmpty()) {
    $node->set('field_frekuensi_review', 'tahunan');
    $changed = TRUE;
  }
  if ($node->get('field_tanggal_review')->isEmpty()) {
    // Satu frekuensi tahunan setelah tanggal konten (hari ini bila tanpa tanggal).
    $base = $node->get('field_tanggal')->value ?: 'today';
    $node->set('field_tanggal_review', (new DateTimeImmutable($base))->modify('+1 year')->format('Y-m-d'));
    $changed = TRUE;
  }
  if ($node->get('field_versi')->isEmpty()) {
    $node->set('field_versi', '1.0');
    $changed = TRUE;
  }

  if ($changed) {
    $node->setNewRevision(FALSE);
    $node->save();
    $filled++;
  }
}

echo "governance ok: $filled node diisi\n";
