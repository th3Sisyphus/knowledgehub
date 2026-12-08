<?php

/**
 * Preview saat tautan dibagikan: Open Graph dan Twitter Card.
 *
 * Gambar preview memakai cover konten. Konten tanpa cover jatuh ke gambar situs.
 * Aman diulang.
 */

use Drupal\metatag\Entity\MetatagDefaults;

\Drupal::service('module_installer')->install(['metatag_twitter_cards']);

$default_image = '[site:url]themes/custom/kh_theme/branding/og-image.png';
$tags_by_id = [
  'global' => ['twitter_cards_type' => 'summary_large_image'],
  // Metatag memisah nilai dengan koma. Platform memakai gambar pertama yang terisi.
  'node' => ['og_image' => '[node:field_cover:entity:field_media_image:entity:url], ' . $default_image],
];
foreach (['prosedur', 'referensi', 'pembelajaran', 'bantuan', 'alat_kerja'] as $bundle) {
  $tags_by_id['node__' . $bundle] = ['og_description' => '[node:field_ringkasan]'];
}

foreach ($tags_by_id as $id => $tags) {
  $defaults = MetatagDefaults::load($id);
  $defaults->set('tags', $tags + $defaults->get('tags'));
  $defaults->save();
}

drupal_flush_all_caches();
echo "social ok\n";
