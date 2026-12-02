<?php

/**
 * Antrean moderasi (/admin/content/moderated).
 *
 * View bawaan Content Moderation menyaring state workflow standar "editorial"
 * dan editorial-published. Workflow Knowledge Hub bernama kh_editorial, jadi
 * tanpa penyesuaian ini antrean selalu kosong (kondisi SQL 1 = 0). Antrean kini
 * menampilkan konten yang menunggu keputusan: In Review (untuk Reviewer) dan
 * Approved (untuk Publisher). Filter Status moderasi bisa diganti untuk
 * melihat satu state saja, juga Draft atau Archived.
 *
 * Aman diulang. Hasilnya diekspor ke config/.
 */

use Drupal\views\Entity\View;

$view = View::load('moderated_content');
$displays = $view->get('display');

$filters = &$displays['default']['display_options']['filters'];
// Filter yang tampil di halaman: bawaan In Review dan Approved, tetapi semua state boleh dipilih (reduce mati).
$filters['moderation_state']['value'] = [
  'kh_editorial-in_review' => 'kh_editorial-in_review',
  'kh_editorial-approved' => 'kh_editorial-approved',
];
$filters['moderation_state']['expose']['reduce'] = FALSE;
// Pilihan ganda: bawaan In Review dan Approved terpilih sekaligus, dan bisa dipersempit ke satu state.
$filters['moderation_state']['expose']['multiple'] = TRUE;
// Filter tersembunyi "bukan Published". Bawaannya menyebut editorial-published (workflow lain), sehingga
// view menambah kondisi 1 = 0 dan hasilnya selalu kosong.
$filters['moderation_state_1']['value'] = ['kh_editorial-published' => 'kh_editorial-published'];
unset($filters);

$empty = &$displays['default']['display_options']['empty']['area_text_custom'];
$empty['content'] = 'Tidak ada konten yang menunggu review atau terbit. Ubah filter Status moderasi untuk melihat Draft atau Archived.';
unset($empty);

$view->set('display', $displays);
$view->save();
echo "moderated view ok\n";
