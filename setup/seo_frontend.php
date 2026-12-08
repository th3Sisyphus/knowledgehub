<?php

/**
 * SEO halaman non-konten dan pencarian:
 * - deskripsi bawaan situs, beranda, halaman term, dan tiap halaman daftar (meta description unik),
 * - JSON-LD WebSite dengan SearchAction di beranda,
 * - jumlah hasil di atas daftar.
 *
 * Aman diulang. Hasilnya diekspor ke config/.
 */

use Drupal\metatag\Entity\MetatagDefaults;
use Drupal\schema_metatag\SchemaMetatagManager;
use Drupal\views\Entity\View;

function kh_seo_metatag($id, array $tags) {
  $defaults = MetatagDefaults::load($id);
  $current = $defaults->get('tags');
  $defaults->set('tags', $tags + $current);
  $defaults->save();
}

kh_seo_metatag('global', [
  'description' => 'Pusat pengetahuan internal organisasi: SOP, panduan kerja, FAQ, tutorial, dan template untuk pegawai.',
]);

kh_seo_metatag('front', [
  'title' => '[site:name] | Pusat Pengetahuan Internal',
  'description' => 'Temukan SOP, panduan kerja, FAQ, tutorial, dan template untuk satu proses kerja di satu tempat.',
  'schema_web_site_type' => 'WebSite',
  'schema_web_site_name' => '[site:name]',
  'schema_web_site_url' => '[site:url]',
  'schema_web_site_potential_action' => SchemaMetatagManager::serialize([
    '@type' => 'SearchAction',
    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => '[site:url]cari?search_api_fulltext={search_term_string}'],
    'query-input' => 'required name=search_term_string',
  ]),
]);

// Term di Knowledge Hub tidak punya deskripsi sendiri, jadi deskripsinya disusun dari vocabulary dan nama term.
kh_seo_metatag('taxonomy_term', [
  'description' => 'Daftar konten Knowledge Hub dengan [term:vocabulary:name] [term:name].',
]);

// Deskripsi unik per halaman daftar, dicocokkan lewat alamat halaman.
$descriptions = [
  'prosedur' => 'Prosedur kerja baku: SOP, panduan kerja, dan checklist. Saring menurut departemen, audience, topik, dan jenis.',
  'referensi' => 'Referensi organisasi: knowledge article, kebijakan, glossary, dan studi kasus. Saring menurut departemen, audience, dan topik.',
  'pembelajaran' => 'Materi belajar untuk pegawai: tutorial dan video tutorial, dari tingkat dasar sampai lanjutan.',
  'bantuan' => 'Jawaban cepat untuk kendala kerja sehari-hari: FAQ dan troubleshooting.',
  'alat-kerja' => 'Template dan formulir siap isi untuk pekerjaan sehari-hari.',
  'cari' => 'Cari SOP, panduan kerja, FAQ, tutorial, dan template di Knowledge Hub.',
];

$view = View::load('kh_katalog');
$displays = $view->get('display');
foreach ($displays as $id => &$display) {
  $path = $display['display_options']['path'] ?? NULL;
  if ($path !== NULL && isset($descriptions[$path])) {
    $display['display_options']['display_extenders']['metatag_display_extender']['metatags'] = ['description' => $descriptions[$path]];
  }
}
unset($display);

// Jumlah hasil di atas daftar (semua halaman daftar memakai tampilan default).
$displays['default']['display_options']['header']['result'] = [
  'id' => 'result',
  'table' => 'views',
  'field' => 'result',
  'relationship' => 'none',
  'group_type' => 'group',
  'admin_label' => '',
  'plugin_id' => 'result',
  'empty' => FALSE,
  'content' => '@total konten ditemukan',
];
$view->set('display', $displays);
$view->save();

drupal_flush_all_caches();
echo "seo frontend ok\n";
