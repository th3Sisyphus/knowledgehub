<?php

/**
 * Cek penjadwalan: field Scheduler ada di semua content type, hanya Publisher
 * boleh menjadwalkan, dan konten terjadwal benar-benar pindah state
 * (Approved ke Published, lalu Published ke Archived). Node uji dihapus.
 * Mencetak OK bila lulus, selain itu daftar masalah.
 */

require_once __DIR__ . '/helpers.php';

use Drupal\node\Entity\Node;
use Drupal\user\Entity\Role;

$bad = [];
$bundles = ['prosedur', 'referensi', 'pembelajaran', 'bantuan', 'alat_kerja'];

foreach ($bundles as $bundle) {
  $fields = \Drupal::service('entity_field.manager')->getFieldDefinitions('node', $bundle);
  foreach (['publish_on', 'unpublish_on', 'publish_state', 'unpublish_state'] as $name) {
    if (!isset($fields[$name])) {
      $bad[] = $bundle . ' tanpa field ' . $name;
    }
  }
}

if (!Role::load('publisher')->hasPermission('schedule publishing of nodes')) {
  $bad[] = 'Publisher tidak boleh menjadwalkan';
}
foreach (['author', 'reviewer', 'auditor'] as $role_id) {
  if (Role::load($role_id)->hasPermission('schedule publishing of nodes')) {
    $bad[] = $role_id . ' tidak boleh menjadwalkan (hanya Publisher yang berwenang menerbitkan)';
  }
}

// Form edit Publisher memuat kolom jadwal dan kolom itu tidak terkunci oleh kh_workflow.
$publisher_ids = \Drupal::entityQuery('user')->accessCheck(FALSE)->condition('roles', 'publisher')->range(0, 1)->execute();
if (empty($publisher_ids)) {
  $bad[] = 'tidak ada akun Publisher';
}
else {
  \Drupal::service('account_switcher')->switchTo(\Drupal\user\Entity\User::load(reset($publisher_ids)));
  $sample = reset(\Drupal::entityTypeManager()->getStorage('node')->loadByProperties(['type' => 'prosedur', 'status' => 1]));
  $form = \Drupal::service('entity.form_builder')->getForm($sample, 'default');
  \Drupal::service('account_switcher')->switchBack();
  if (!isset($form['unpublish_on'])) {
    $bad[] = 'form Publisher tanpa kolom Unpublish on';
  }
  elseif (!empty($form['unpublish_on']['#disabled']) || !empty($form['scheduler_settings']['#disabled'])) {
    $bad[] = 'kolom jadwal terkunci di form Publisher';
  }
}

$term = function ($vocabulary) {
  return reset(\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => $vocabulary]))->id();
};
$node = Node::create([
  'type' => 'prosedur',
  'title' => 'Uji penjadwalan',
  'uid' => 1,
  'field_jenis' => $term('jenis_prosedur'),
  'field_departemen' => $term('departemen'),
  'field_topik' => $term('topik'),
  'field_ringkasan' => 'Node uji, dihapus otomatis.',
  'moderation_state' => 'approved',
]);
$node->save();

$state_of = function ($id) {
  \Drupal::entityTypeManager()->getStorage('node')->resetCache([$id]);
  $reloaded = Node::load($id);
  return $reloaded->get('moderation_state')->value . '/' . (int) $reloaded->isPublished();
};

// Terbit terjadwal. Tanggal di masa lalu diisi lewat kode (form menolaknya).
$node->set('publish_on', \Drupal::time()->getRequestTime() - 60);
$node->set('publish_state', 'published');
$node->save();
\Drupal::service('scheduler.manager')->publish();
if ($state_of($node->id()) !== 'published/1') {
  $bad[] = 'terbit terjadwal gagal: ' . $state_of($node->id());
}

// Arsip terjadwal.
$node = Node::load($node->id());
$node->set('unpublish_on', \Drupal::time()->getRequestTime() - 60);
$node->set('unpublish_state', 'archived');
$node->save();
\Drupal::service('scheduler.manager')->unpublish();
if ($state_of($node->id()) !== 'archived/0') {
  $bad[] = 'arsip terjadwal gagal: ' . $state_of($node->id());
}

Node::load($node->id())->delete();
// Scheduler mengirim pesan UI saat simpan. Buang supaya baris terakhir keluaran tetap OK.
\Drupal::messenger()->deleteAll();
kh_check_report($bad);
