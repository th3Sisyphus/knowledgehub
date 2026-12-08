<?php

/**
 * Cek media: tipe media dan field ada, lalu lampiran dokumen tampil di halaman
 * konten Alat Kerja (file uji dan node uji dihapus). Mencetak OK bila lulus,
 * selain itu daftar masalah.
 */

require_once __DIR__ . '/helpers.php';

use Drupal\field\Entity\FieldConfig;
use Drupal\media\Entity\Media;
use Drupal\media\Entity\MediaType;
use Drupal\node\Entity\Node;

$bad = [];

foreach (['remote_video' => 'oembed:video', 'document' => 'file'] as $id => $source) {
  $type = MediaType::load($id);
  if (!$type) {
    $bad[] = 'tipe media ' . $id . ' tidak ada';
  }
  elseif ($type->getSource()->getPluginId() !== $source) {
    $bad[] = 'tipe media ' . $id . ' bukan sumber ' . $source;
  }
}

$expected = ['pembelajaran' => ['field_video'], 'alat_kerja' => ['field_lampiran'], 'prosedur' => ['field_lampiran']];
foreach (['prosedur', 'referensi', 'pembelajaran', 'bantuan', 'alat_kerja'] as $bundle) {
  foreach (['field_video', 'field_lampiran'] as $name) {
    $has = (bool) FieldConfig::loadByName('node', $bundle, $name);
    $should = in_array($name, $expected[$bundle] ?? [], TRUE);
    if ($has !== $should) {
      $bad[] = $bundle . '.' . $name . ($should ? ' tidak ada' : ' seharusnya tidak ada');
    }
  }
}

if (empty($bad)) {
  $dir = 'public://uji-media';
  $term = function ($vocabulary) {
    return reset(\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => $vocabulary]))->id();
  };
  // Folder uji sendiri, dihapus di akhir (drush berjalan sebagai root, jangan tinggalkan folder milik root di files/).
  \Drupal::service('file_system')->prepareDirectory($dir, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY);
  $file = \Drupal::service('file.repository')->writeData('uji lampiran', $dir . '/uji-lampiran.pdf', \Drupal\Core\File\FileExists::Replace);
  $media = Media::create(['bundle' => 'document', 'name' => 'Uji lampiran', 'field_media_document' => $file->id(), 'status' => 1]);
  $media->save();
  $node = Node::create([
    'type' => 'alat_kerja', 'title' => 'Uji lampiran', 'uid' => 1,
    'field_jenis' => $term('jenis_alat_kerja'), 'field_departemen' => $term('departemen'),
    'field_topik' => $term('topik'), 'field_ringkasan' => 'Node uji, dihapus otomatis.',
    'field_lampiran' => [$media->id()], 'moderation_state' => 'published',
  ]);
  $node->save();

  $html = kh_check_page($node->toUrl()->toString(), $bad);
  if ($html !== '' && strpos($html, 'uji-lampiran.pdf') === FALSE) {
    $bad[] = 'lampiran tidak tampil di halaman konten';
  }

  $node->delete();
  $media->delete();
  $file->delete();
  \Drupal::service('file_system')->deleteRecursive($dir);
}

\Drupal::messenger()->deleteAll();
kh_check_report($bad);
