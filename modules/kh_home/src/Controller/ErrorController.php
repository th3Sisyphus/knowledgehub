<?php

namespace Drupal\kh_home\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Url;

/**
 * Halaman 404 dan 403 Knowledge Hub.
 *
 * Bawaan Drupal hanya satu kalimat. Di sini pengunjung langsung diberi jalan
 * keluar: kotak cari, tautan lima area, dan untuk 403 juga tautan masuk.
 */
class ErrorController extends ControllerBase {

  /**
   * Lima area konten: label dan alamatnya.
   */
  const AREAS = [
    'Prosedur' => '/prosedur',
    'Referensi' => '/referensi',
    'Pembelajaran' => '/pembelajaran',
    'Bantuan' => '/bantuan',
    'Alat Kerja' => '/alat-kerja',
  ];

  /**
   * Halaman 404.
   */
  public function notFound() {
    return $this->build('404', 'Halaman tidak ditemukan', 'Alamatnya mungkin berubah atau kontennya sudah diarsipkan. Coba cari dengan kata kunci lain.');
  }

  /**
   * Halaman 403.
   */
  public function accessDenied() {
    $build = $this->build('403', 'Akses ditolak', 'Halaman ini hanya untuk akun dengan izin tertentu. Masuk dengan akun yang berhak, atau kembali ke konten yang terbuka untuk semua.');
    $build['#login'] = !$this->currentUser()->isAuthenticated();
    // Tautan masuk hanya untuk yang belum masuk, jadi cache dipisah per peran.
    $build['#cache']['contexts'][] = 'user.roles:anonymous';
    return $build;
  }

  /**
   * Render array halaman error.
   */
  protected function build($code, $title, $text) {
    $areas = [];
    foreach (self::AREAS as $label => $path) {
      $areas[] = ['label' => $label, 'url' => $path];
    }

    return [
      '#theme' => 'kh_error',
      '#code' => $code,
      '#title_text' => $title,
      '#text' => $text,
      '#search_url' => Url::fromRoute('view.kh_katalog.page_cari')->toString(),
      '#areas' => $areas,
      '#login' => FALSE,
      '#cache' => ['contexts' => ['url.path']],
    ];
  }

}
