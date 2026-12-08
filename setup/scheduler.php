<?php

/**
 * Penjadwalan terbit dan arsip (modul Scheduler + integrasi Content Moderation).
 *
 * Aktif di semua content type. Konten dengan tanggal terbit pindah ke state
 * Published, dan konten dengan tanggal turun pindah ke Archived, saat cron
 * berjalan. Hak menjadwalkan ada di role Publisher (lihat roles.php).
 * Aman diulang.
 */

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\node\Entity\NodeType;

foreach (['prosedur', 'referensi', 'pembelajaran', 'bantuan', 'alat_kerja'] as $bundle) {
  $type = NodeType::load($bundle);
  $type->setThirdPartySetting('scheduler', 'publish_enable', TRUE);
  $type->setThirdPartySetting('scheduler', 'unpublish_enable', TRUE);
  // Tanggal terbit yang sudah lewat ditolak. Tanggal tidak wajib diisi.
  $type->setThirdPartySetting('scheduler', 'publish_past_date', 'error');
  $type->setThirdPartySetting('scheduler', 'publish_required', FALSE);
  $type->setThirdPartySetting('scheduler', 'unpublish_required', FALSE);
  $type->save();

  // Tanpa komponen di form display, kolom jadwal tersembunyi untuk semua role.
  $form_display = EntityFormDisplay::load('node.' . $bundle . '.default');
  $form_display->setComponent('publish_on', ['type' => 'datetime_timestamp_no_default', 'weight' => 50]);
  $form_display->setComponent('publish_state', ['type' => 'scheduler_moderation', 'weight' => 51]);
  $form_display->setComponent('unpublish_on', ['type' => 'datetime_timestamp_no_default', 'weight' => 52]);
  $form_display->setComponent('unpublish_state', ['type' => 'scheduler_moderation', 'weight' => 53]);
  $form_display->save();
}

echo "scheduler ok\n";
