<?php

/**
 * Media: tipe media, field media di konten, dan tampilannya.
 *
 * - Video eksternal (YouTube atau Vimeo lewat oEmbed): field Video di Pembelajaran.
 * - Dokumen (pdf, docx, xlsx, pptx): field Lampiran di Alat Kerja dan Prosedur.
 *
 * Aman diulang. Dipakai untuk membuat konfigurasi yang diekspor ke config/.
 */

use Drupal\Core\Entity\Entity\EntityFormDisplay;
use Drupal\Core\Entity\Entity\EntityViewDisplay;
use Drupal\media\Entity\MediaType;

require_once __DIR__ . '/model.php';

/**
 * Buat tipe media dengan field sumber, form display, dan view display.
 */
function kh_media_type($id, $label, $source, $source_config, $widget, $widget_settings, $formatter, $formatter_settings) {
  $type = MediaType::load($id);
  if (!$type) {
    $type = MediaType::create([
      'id' => $id,
      'label' => $label,
      'source' => $source,
      'source_configuration' => $source_config,
      'new_revision' => TRUE,
    ]);
    $type->save();
    $source_field = $type->getSource()->createSourceField($type);
    $source_field->getFieldStorageDefinition()->save();
    $source_field->save();
    $type->set('source_configuration', ['source_field' => $source_field->getName()] + $source_config);
    $type->save();
  }
  $field_name = $type->getSource()->getSourceFieldDefinition($type)->getName();

  foreach (['form' => EntityFormDisplay::class, 'view' => EntityViewDisplay::class] as $kind => $class) {
    $display = $class::load('media.' . $id . '.default') ?: $class::create([
      'targetEntityType' => 'media', 'bundle' => $id, 'mode' => 'default', 'status' => TRUE,
    ]);
    if ($kind === 'form') {
      $display->setComponent($field_name, ['type' => $widget, 'weight' => 1, 'settings' => $widget_settings]);
    }
    else {
      $display->setComponent($field_name, ['type' => $formatter, 'label' => 'hidden', 'weight' => 1, 'settings' => $formatter_settings]);
    }
    $display->save();
  }
}

kh_media_type('remote_video', 'Video eksternal', 'oembed:video',
  ['thumbnails_directory' => 'public://oembed_thumbnails', 'providers' => ['YouTube', 'Vimeo']],
  'oembed_textfield', [], 'oembed', ['max_width' => 0, 'max_height' => 0]);

kh_media_type('document', 'Dokumen', 'file',
  [],
  'file_generic', [], 'file_default', []);
// Ekstensi dokumen yang boleh diunggah.
$field = \Drupal\field\Entity\FieldConfig::loadByName('media', 'document', 'field_media_document');
$field->setSetting('file_extensions', 'pdf docx xlsx pptx');
$field->setSetting('file_directory', 'dokumen');
$field->save();

/**
 * Tambah field referensi ke media dengan widget Media Library.
 */
function kh_add_media_field($bundle, $name, $label, $media_type, $weight, $cardinality, $description) {
  kh_add_field($bundle, $name, 'entity_reference', $label, [
    'weight' => $weight,
    'cardinality' => $cardinality,
    'description' => $description,
    'storage_settings' => ['target_type' => 'media'],
    'field_settings' => [
      'handler' => 'default:media',
      'handler_settings' => ['target_bundles' => [$media_type => $media_type], 'auto_create' => FALSE],
    ],
    'widget' => 'media_library_widget',
    'widget_settings' => ['media_types' => [$media_type]],
    'formatter' => 'entity_reference_entity_view',
    'formatter_settings' => ['view_mode' => 'default'],
    'label_display' => 'hidden',
  ]);
}

kh_add_media_field('pembelajaran', 'field_video', 'Video', 'remote_video', 8, 1,
  'Tautan YouTube atau Vimeo. Pilih dari pustaka media atau tambah baru.');
kh_add_media_field('alat_kerja', 'field_lampiran', 'Lampiran', 'document', 8, -1,
  'Berkas siap unduh (pdf, docx, xlsx, pptx).');
kh_add_media_field('prosedur', 'field_lampiran', 'Lampiran', 'document', 8, -1,
  'Berkas pendukung (pdf, docx, xlsx, pptx).');

// Cover (gambar sampul): field Media bertipe Image di semua content type, opsional.
// Teks alternatif wajib diisi di tipe media Image.
foreach (['prosedur', 'referensi', 'pembelajaran', 'bantuan', 'alat_kerja'] as $bundle) {
  kh_add_media_field($bundle, 'field_cover', 'Cover', 'image', 6, 1,
    'Gambar sampul untuk kartu daftar dan halaman konten. Rasio 16:9. Teks alternatif wajib diisi.');
}

// Gaya gambar cover: kartu daftar dan halaman konten, rasio 16:9.
foreach (['kh_cover_card' => [480, 270], 'kh_cover_full' => [1200, 675]] as $style_id => [$width, $height]) {
  if (!\Drupal\image\Entity\ImageStyle::load($style_id)) {
    $style = \Drupal\image\Entity\ImageStyle::create(['name' => $style_id, 'label' => 'Cover ' . $width . 'x' . $height]);
    $style->addImageEffect(['id' => 'image_scale_and_crop', 'weight' => 1, 'data' => ['width' => $width, 'height' => $height]]);
    $style->save();
  }
}

drupal_flush_all_caches();
echo "media ok\n";
