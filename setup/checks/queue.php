<?php

/**
 * Cek antrean moderasi: konten In Review dan Approved tampil untuk Reviewer dan
 * Publisher di /admin/content/moderated, dan Draft tidak. Node uji dihapus.
 * Mencetak OK bila lulus, selain itu daftar masalah.
 */

require_once __DIR__ . '/helpers.php';

use Drupal\node\Entity\Node;
use Drupal\views\Views;

$bad = [];
$term = function ($vocabulary) {
  return reset(\Drupal::entityTypeManager()->getStorage('taxonomy_term')->loadByProperties(['vid' => $vocabulary]))->id();
};
$make = function ($title, $state) use ($term) {
  $node = Node::create([
    'type' => 'bantuan', 'title' => $title, 'uid' => 1,
    'field_jenis' => $term('jenis_bantuan'), 'field_departemen' => $term('departemen'),
    'field_topik' => $term('topik'), 'field_ringkasan' => 'Node uji, dihapus otomatis.',
    'moderation_state' => $state,
  ]);
  $node->save();
  return $node;
};
$review = $make('Uji antrean In Review', 'in_review');
$approved = $make('Uji antrean Approved', 'approved');
$draft = $make('Uji antrean Draft', 'draft');

// Antrean sama untuk Reviewer (menunggu persetujuan) dan Publisher (menunggu terbit).
foreach (['reviewer', 'publisher'] as $role_id) {
  $ids = \Drupal::entityQuery('user')->accessCheck(FALSE)->condition('roles', $role_id)->range(0, 1)->execute();
  \Drupal::service('account_switcher')->switchTo(\Drupal\user\Entity\User::load(reset($ids)));
  $view = Views::getView('moderated_content');
  $view->setDisplay('moderated_content');
  $view->setExposedInput([]);
  $view->execute();
  $titles = array_map(fn($row) => $row->_entity->label(), $view->result);
  \Drupal::service('account_switcher')->switchBack();

  foreach (['Uji antrean In Review', 'Uji antrean Approved'] as $title) {
    if (!in_array($title, $titles, TRUE)) {
      $bad[] = $title . ' tidak tampil di antrean ' . $role_id;
    }
  }
  if (in_array('Uji antrean Draft', $titles, TRUE)) {
    $bad[] = 'Draft ikut tampil di antrean ' . $role_id . ' (seharusnya hanya In Review dan Approved)';
  }
}

$review->delete();
$approved->delete();
$draft->delete();
\Drupal::messenger()->deleteAll();
kh_check_report($bad);
