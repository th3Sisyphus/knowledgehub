<?php

/**
 * Konten contoh untuk demo workflow, dari /admin/content/moderated:
 * - tiga konten In Review: Reviewer menyetujui atau mengembalikannya,
 * - satu konten Approved: Publisher menerbitkan atau mengembalikannya.
 *
 * Dibuat atas nama Author (rina, dimas), lengkap dengan field tata kelola.
 * Isinya contoh buatan untuk demo, bukan kebijakan organisasi sungguhan.
 * Tanpa field_slug_asal, jadi tidak dihitung sebagai konten impor.
 *
 * Aman diulang: konten dengan judul sama dilewati.
 */

use Drupal\node\Entity\Node;

function kh_demo_term($vocabulary, $name) {
  $found = \Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => $vocabulary, 'name' => $name]);
  if (empty($found)) {
    throw new \RuntimeException("Term tidak ada: $vocabulary / $name");
  }
  return (int) reset($found)->id();
}

$rina = user_load_by_name('rina');
$dimas = user_load_by_name('dimas');
$budi = user_load_by_name('budi');
$sari = user_load_by_name('sari');
if (!$rina || !$dimas || !$budi || !$sari) {
  throw new \RuntimeException('Akun rina, dimas, budi, atau sari tidak ada. Jalankan roles.php dulu.');
}

$today = '2026-11-24';
$review_date = '2027-11-24';

$items = [
  [
    'type' => 'prosedur',
    'author' => $rina, 'reviewer' => $budi, 'state' => 'in_review',
    'title' => 'SOP Pelaporan Insiden Keselamatan Kerja',
    'jenis' => ['jenis_prosedur', 'SOP'],
    'dept' => 'Operations',
    'topik' => 'Keselamatan Kerja',
    'audience' => ['Pegawai Baru', 'Pegawai Lama', 'Supervisor'],
    'ringkasan' => 'Langkah melaporkan insiden dan nyaris celaka di tempat kerja sampai tindak lanjutnya selesai.',
    'body' => '<ol><li>Amankan area dan pastikan semua orang yang terdampak mendapat pertolongan.</li><li>Beri tahu supervisor langsung secepatnya.</li><li>Isi formulir laporan insiden pada hari yang sama.</li><li>Supervisor memeriksa laporan dan menentukan tindak lanjut dalam tiga hari kerja.</li><li>Bagian Operations mencatat insiden dan memantau tindak lanjut sampai selesai.</li></ol>',
    'extra' => ['field_versi' => '1.0', 'field_wajib' => TRUE],
  ],
  [
    'type' => 'bantuan',
    'author' => $rina, 'reviewer' => $budi, 'state' => 'in_review',
    'title' => 'FAQ Reset Kata Sandi Akun Kantor',
    'jenis' => ['jenis_bantuan', 'FAQ'],
    'dept' => 'IT',
    'topik' => 'Penggunaan Sistem',
    'ringkasan' => 'Cara mengatur ulang kata sandi akun kantor yang lupa atau sudah kedaluwarsa.',
    'body' => '<h2>Apa yang saya lakukan bila lupa kata sandi?</h2><p>Buka halaman masuk, pilih "Lupa kata sandi", lalu ikuti tautan yang dikirim ke email kantor Anda.</p><h2>Tautan reset tidak sampai. Bagaimana?</h2><p>Periksa folder spam. Bila tetap tidak ada, hubungi Helpdesk IT ext. 300.</p>',
    'extra' => ['field_versi' => '1.0', 'field_callout' => 'Jangan membagikan kata sandi kepada siapa pun, termasuk staf IT.'],
  ],
  [
    'type' => 'pembelajaran',
    'author' => $rina, 'reviewer' => $budi, 'state' => 'in_review',
    'title' => 'Tutorial Menyusun Laporan Bulanan Departemen',
    'jenis' => ['jenis_pembelajaran', 'Tutorial'],
    'dept' => 'Finance',
    'topik' => 'Pelaporan',
    'audience' => ['Pegawai Lama', 'Supervisor'],
    'ringkasan' => 'Tutorial menyusun laporan bulanan departemen dari pengumpulan data sampai pengiriman.',
    'body' => '<p>Tutorial ini menuntun Anda menyusun laporan bulanan departemen.</p><ol><li>Kumpulkan data realisasi dari sistem sebelum tanggal lima.</li><li>Isi templat laporan bulanan dari Alat Kerja.</li><li>Minta persetujuan supervisor.</li><li>Kirim laporan ke Finance paling lambat tanggal sepuluh.</li></ol>',
    'extra' => ['field_versi' => '1.0', 'field_durasi' => 420],
    'difficulty' => 'Dasar',
  ],
  [
    'type' => 'referensi',
    'author' => $dimas, 'reviewer' => $sari, 'state' => 'approved',
    'title' => 'Glossary Istilah Keselamatan Kerja',
    'jenis' => ['jenis_referensi', 'Glossary'],
    'dept' => 'Operations',
    'topik' => 'Keselamatan Kerja',
    'audience' => ['Pegawai Baru', 'Pegawai Lama'],
    'ringkasan' => 'Daftar istilah keselamatan kerja yang sering dipakai beserta artinya.',
    'body' => '<dl><dt>Insiden</dt><dd>Kejadian tak terduga yang menyebabkan atau berpotensi menyebabkan cedera atau kerusakan.</dd><dt>Nyaris celaka</dt><dd>Kejadian yang hampir menimbulkan cedera tetapi tidak terjadi.</dd><dt>APD</dt><dd>Alat pelindung diri, seperti helm, sarung tangan, dan sepatu pengaman.</dd></dl>',
    'extra' => ['field_versi' => '1.0'],
  ],
];

$storage = \Drupal::entityTypeManager()->getStorage('node');
$created = 0;
foreach ($items as $item) {
  if (!empty($storage->loadByProperties(['type' => $item['type'], 'title' => $item['title']]))) {
    continue;
  }

  $values = [
    'type' => $item['type'],
    'title' => $item['title'],
    'uid' => $item['author']->id(),
    'status' => 0,
    'field_jenis' => kh_demo_term($item['jenis'][0], $item['jenis'][1]),
    'field_departemen' => kh_demo_term('departemen', $item['dept']),
    'field_topik' => kh_demo_term('topik', $item['topik']),
    'field_ringkasan' => $item['ringkasan'],
    'field_tanggal' => $today,
    'body' => ['value' => $item['body'], 'format' => 'basic_html'],
    'field_owner' => $item['author']->id(),
    'field_reviewer' => $item['reviewer']->id(),
    'field_tanggal_review' => $review_date,
    'field_frekuensi_review' => 'tahunan',
    'moderation_state' => $item['state'],
  ] + $item['extra'];

  if (!empty($item['audience'])) {
    $values['field_audience'] = array_map(fn($name) => kh_demo_term('audience', $name), $item['audience']);
  }
  if (!empty($item['difficulty'])) {
    $values['field_difficulty'] = kh_demo_term('difficulty', $item['difficulty']);
  }

  $node = Node::create($values);
  $node->setRevisionUserId($item['author']->id());
  $node->setRevisionLogMessage($item['state'] === 'approved'
    ? 'Disetujui Reviewer, menunggu penerbitan (konten contoh untuk demo workflow).'
    : 'Dikirim ke review oleh Author (konten contoh untuk demo workflow).');
  $node->save();
  $created++;
}

\Drupal::messenger()->deleteAll();
echo "demo in review ok: $created node baru\n";
