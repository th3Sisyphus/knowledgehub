<?php

/**
 * Cover contoh: satu gambar sampul per grup konten, dipasang di konten yang
 * belum punya cover. Gambar dibuat dengan GD (gradasi warna grup, tanpa teks).
 * Ini PENGISI sementara. Editor menggantinya lewat field Cover di form konten.
 *
 * Aman diulang: hanya konten dengan field Cover kosong yang diisi.
 */

use Drupal\media\Entity\Media;

$groups = [
  'prosedur' => ['Prosedur', [58, 116, 196]],
  'referensi' => ['Referensi', [63, 158, 92]],
  'pembelajaran' => ['Pembelajaran', [217, 165, 20]],
  'bantuan' => ['Bantuan', [224, 123, 43]],
  'alat_kerja' => ['Alat Kerja', [138, 92, 194]],
];

$file_system = \Drupal::service('file_system');
$dir = 'public://cover';
$file_system->prepareDirectory($dir, \Drupal\Core\File\FileSystemInterface::CREATE_DIRECTORY);

/**
 * Gambar 1200x675: gradasi diagonal dari warna grup ke versi gelapnya, dengan
 * dua lingkaran lembut sebagai motif.
 */
function kh_cover_png(array $rgb) {
  $w = 1200;
  $h = 675;
  $img = imagecreatetruecolor($w, $h);
  for ($y = 0; $y < $h; $y++) {
    $t = $y / $h;
    $row = imagecolorallocate($img, (int) ($rgb[0] * (1 - 0.45 * $t)), (int) ($rgb[1] * (1 - 0.45 * $t)), (int) ($rgb[2] * (1 - 0.45 * $t)));
    imageline($img, 0, $y, $w, $y, $row);
  }
  imagealphablending($img, TRUE);
  $light = imagecolorallocatealpha($img, 255, 255, 255, 108);
  imagefilledellipse($img, 980, 140, 520, 520, $light);
  imagefilledellipse($img, 1100, 560, 360, 360, $light);
  imagefilledellipse($img, 140, 600, 260, 260, $light);
  ob_start();
  imagepng($img);
  $data = ob_get_clean();
  imagedestroy($img);
  return $data;
}

$storage = \Drupal::entityTypeManager()->getStorage('node');
$filled = 0;
foreach ($groups as $bundle => [$label, $rgb]) {
  $nodes = array_filter($storage->loadByProperties(['type' => $bundle]), fn($n) => $n->get('field_cover')->isEmpty());
  if (empty($nodes)) {
    continue;
  }

  $media = reset(\Drupal::entityTypeManager()->getStorage('media')->loadByProperties(['bundle' => 'image', 'name' => 'Cover ' . $label]));
  if (!$media) {
    $file = \Drupal::service('file.repository')->writeData(kh_cover_png($rgb), $dir . '/cover-' . $bundle . '.png', \Drupal\Core\File\FileExists::Replace);
    $media = Media::create([
      'bundle' => 'image',
      'name' => 'Cover ' . $label,
      'field_media_image' => ['target_id' => $file->id(), 'alt' => 'Sampul grup ' . $label . ' berupa gradasi warna dengan lingkaran lembut'],
      'status' => 1,
    ]);
    $media->save();
  }

  foreach ($nodes as $node) {
    $node->set('field_cover', $media->id());
    $node->setNewRevision(FALSE);
    $node->save();
    $filled++;
  }
}

\Drupal::messenger()->deleteAll();
echo "cover ok: $filled node diisi\n";
