<?php

namespace Drupal\kh_home;

use Drupal\Core\Breadcrumb\Breadcrumb;
use Drupal\Core\Breadcrumb\BreadcrumbBuilderInterface;
use Drupal\Core\Link;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;

/**
 * Remah roti Knowledge Hub.
 *
 * Bawaan Drupal hanya memakai potongan alamat, jadi halaman konten berhenti di
 * "Beranda" saja. Pembangun ini memberi jalur penuh: Beranda, area, lalu judul
 * halaman sekarang. Butir terakhir tanpa tautan (Url rute '<none>' menghasilkan
 * alamat kosong) supaya template mencetaknya sebagai teks dengan aria-current.
 */
class KhBreadcrumbBuilder implements BreadcrumbBuilderInterface {

  use StringTranslationTrait;

  /**
   * Area konten: bundle node dan alamat halaman daftarnya.
   */
  const AREAS = [
    'prosedur' => ['Prosedur', '/prosedur'],
    'referensi' => ['Referensi', '/referensi'],
    'pembelajaran' => ['Pembelajaran', '/pembelajaran'],
    'bantuan' => ['Bantuan', '/bantuan'],
    'alat_kerja' => ['Alat Kerja', '/alat-kerja'],
  ];

  /**
   * Halaman tanpa node: rute dan label butir terakhir.
   */
  const SIMPLE = [
    'view.kh_katalog.page_cari' => 'Pencarian',
    'kh_bookmark.page' => 'Tersimpan',
    'user.login' => 'Masuk',
    'user.pass' => 'Lupa kata sandi',
    'user.register' => 'Daftar akun',
    'system.403' => 'Akses ditolak',
    'system.404' => 'Halaman tidak ditemukan',
  ];

  /**
   * {@inheritdoc}
   *
   * Beranda tidak memakai remah roti.
   */
  public function applies(RouteMatchInterface $route_match) {
    return $route_match->getRouteName() !== 'view.frontpage'
      && $route_match->getRouteName() !== 'kh_home.page';
  }

  /**
   * {@inheritdoc}
   */
  public function build(RouteMatchInterface $route_match) {
    $crumb = new Breadcrumb();
    // Jalur berubah menurut alamat, dan judul node ikut di dalamnya.
    $crumb->addCacheContexts(['url.path', 'user.node_grants:view']);

    $links = [Link::createFromRoute($this->t('Beranda'), '<front>')];
    $route = $route_match->getRouteName();

    $node = $route_match->getParameter('node');
    $term = $this->term($route_match);

    if ($node && is_object($node) && isset(self::AREAS[$node->bundle()])) {
      [$label, $path] = self::AREAS[$node->bundle()];
      $links[] = Link::fromTextAndUrl($label, Url::fromUserInput($path));
      $links[] = $this->current($node->label());
      $crumb->addCacheableDependency($node);
    }
    elseif ($term && is_object($term)) {
      $links[] = $this->plain($this->vocabularyLabel($term));
      $links[] = $this->current($term->label());
      $crumb->addCacheableDependency($term);
    }
    elseif ($route === 'entity.user.canonical' || $route === 'entity.user.edit_form') {
      $account = $route_match->getParameter('user');
      $links[] = $this->plain($this->t('Akun'));
      $name = is_object($account) ? $account->getDisplayName() : $this->t('Profil');
      $links[] = $route === 'entity.user.edit_form'
        ? Link::fromTextAndUrl($name, Url::fromRoute('entity.user.canonical', ['user' => $account->id()]))
        : $this->current($name);
      if ($route === 'entity.user.edit_form') {
        $links[] = $this->current($this->t('Sunting profil'));
      }
      $crumb->addCacheContexts(['user']);
    }
    elseif (isset(self::SIMPLE[$route])) {
      $links[] = $this->current(self::SIMPLE[$route]);
    }
    else {
      // Halaman daftar area dan sisanya: pakai judul halaman yang sedang aktif.
      $area = $this->areaFromPath();
      if ($area !== NULL) {
        $links[] = $this->current($area);
      }
      else {
        $title = \Drupal::service('title_resolver')
          ->getTitle(\Drupal::request(), $route_match->getRouteObject());
        if ($title) {
          $links[] = $this->current(is_array($title) ? ($title['#markup'] ?? '') : $title);
        }
      }
    }

    $crumb->setLinks($links);
    return $crumb;
  }

  /**
   * Term halaman sekarang, atau NULL.
   *
   * Halaman term disajikan oleh view, jadi parameter rute tidak selalu sudah
   * berupa entitas. Kalau begitu term dicari lewat alamat internal
   * (/taxonomy/term/N) supaya remah roti tetap lengkap.
   */
  protected function term(RouteMatchInterface $route_match) {
    $term = $route_match->getParameter('taxonomy_term');
    if (is_object($term)) {
      return $term;
    }

    $storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
    if (is_numeric($term)) {
      return $storage->load($term);
    }

    $path = \Drupal::service('path.current')->getPath();
    $internal = \Drupal::service('path_alias.manager')->getPathByAlias($path);
    if (preg_match('#^/taxonomy/term/(\d+)$#', $internal, $m)) {
      return $storage->load($m[1]);
    }
    return NULL;
  }

  /**
   * Label area bila alamat sekarang persis halaman daftar area.
   */
  protected function areaFromPath() {
    $path = \Drupal::service('path.current')->getPath();
    $alias = \Drupal::service('path_alias.manager')->getAliasByPath($path);
    foreach (self::AREAS as [$label, $area_path]) {
      if ($alias === $area_path) {
        return $label;
      }
    }
    return NULL;
  }

  /**
   * Nama vocabulary sebuah term, untuk butir tengah remah roti.
   */
  protected function vocabularyLabel($term) {
    $vocabulary = \Drupal::entityTypeManager()
      ->getStorage('taxonomy_vocabulary')
      ->load($term->bundle());
    return $vocabulary ? $vocabulary->label() : ucfirst($term->bundle());
  }

  /**
   * Butir terakhir: teks tanpa tautan.
   */
  protected function current($text) {
    return Link::fromTextAndUrl($text, Url::fromRoute('<none>'));
  }

  /**
   * Butir tengah yang tidak punya halaman sendiri, misalnya "Akun".
   */
  protected function plain($text) {
    return Link::fromTextAndUrl($text, Url::fromRoute('<none>'));
  }

}
