<?php

/**
 * Peta situs XML (/sitemap.xml): semua content type, plus halaman term Topik
 * dan Departemen. Hanya konten Published yang masuk (akses anonim).
 *
 * Aman diulang. Jalankan dengan `drush --uri=http://127.0.0.1:PORT` supaya
 * alamat di dalam peta memakai host yang benar.
 */

$entity_manager = \Drupal::service('simple_sitemap.entity_manager');
$entity_manager->enableEntityType('node')->enableEntityType('taxonomy_term');

$settings = ['index' => TRUE, 'priority' => 0.5, 'changefreq' => 'weekly'];
foreach (['prosedur', 'referensi', 'pembelajaran', 'bantuan', 'alat_kerja'] as $bundle) {
  $entity_manager->setBundleSettings('node', $bundle, $settings);
}
foreach (['topik', 'departemen'] as $vocabulary) {
  $entity_manager->setBundleSettings('taxonomy_term', $vocabulary, $settings);
}

\Drupal::service('simple_sitemap.generator')->generate('backend');
echo "sitemap ok\n";
