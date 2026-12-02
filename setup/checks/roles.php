<?php

/**
 * Cek role, workflow, izin, akses node, dan pengunci form. Spesifikasinya
 * dibaca dari setup/roles_spec.php (sumber yang sama dengan roles.php).
 *
 * Pemisahan tugas yang diperiksa:
 * - Admin mengelola semua konten dan term, termasuk menghapus, tanpa menyetujui atau menerbitkan.
 * - Author menulis dan mengirim ke review, tidak menyetujui atau menerbitkan.
 * - Reviewer hanya mengerjakan konten In Review.
 * - Publisher hanya mengerjakan konten Approved, Published, dan Archived.
 * - Auditor hanya membaca. Administrator memegang semuanya.
 *
 * Mencetak OK bila lulus, selain itu daftar masalah.
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../roles_spec.php';

use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use Drupal\workflows\Entity\Workflow;

const KH_ROLES_BUNDLES = ['prosedur', 'referensi', 'pembelajaran', 'bantuan', 'alat_kerja'];
const KH_ROLES_CHECKED = ['content_admin', 'author', 'reviewer', 'publisher', 'auditor'];

$bad = [];

/**
 * Id state asal sebuah transisi, contoh ['draft'].
 */
function kh_roles_from_states($transition) {
  $ids = [];
  foreach ($transition->from() as $state) {
    $ids[] = $state->id();
  }
  return $ids;
}

/**
 * Workflow ada, aktif di lima content type, dan state serta transisinya sesuai
 * spec. Hanya role pemegang yang boleh memakai tiap transisi.
 * Mengembalikan FALSE bila workflow tidak ada (cek lain tidak berarti lagi).
 */
function kh_roles_check_workflow(&$bad) {
  $workflow = Workflow::load('kh_editorial');
  if (!$workflow) {
    $bad[] = 'workflow kh_editorial tidak ada';
    return FALSE;
  }
  $plugin = $workflow->getTypePlugin();

  foreach (KH_ROLES_BUNDLES as $bundle) {
    if (!in_array($bundle, $plugin->getBundlesForEntityType('node'))) {
      $bad[] = 'moderasi tidak aktif di ' . $bundle;
    }
  }
  foreach (array_keys(KH_STATES) as $state) {
    if (!$plugin->hasState($state)) {
      $bad[] = 'state ' . $state . ' tidak ada';
    }
  }
  foreach (array_keys($plugin->getTransitions()) as $id) {
    if (!isset(KH_TRANSITIONS[$id])) {
      $bad[] = 'transisi tak dikenal: ' . $id;
    }
  }

  $roles = Role::loadMultiple();
  foreach (KH_TRANSITIONS as $id => $definition) {
    list(, $from, $to, $holder) = $definition;

    if (!$plugin->hasTransition($id)) {
      $bad[] = 'transisi ' . $id . ' tidak ada';
      continue;
    }

    $transition = $plugin->getTransition($id);
    if ($transition->to()->id() !== $to) {
      $bad[] = 'transisi ' . $id . ' menuju ' . $transition->to()->id();
    }
    if (kh_roles_from_states($transition) !== $from) {
      $bad[] = 'transisi ' . $id . ' asal salah';
    }

    foreach (KH_ROLES_CHECKED as $role_id) {
      $has = isset($roles[$role_id]) && $roles[$role_id]->hasPermission('use kh_editorial transition ' . $id);
      if ($has !== in_array($role_id, $holder, TRUE)) {
        $bad[] = 'izin transisi ' . $id . ' salah di role ' . $role_id;
      }
    }
  }

  return TRUE;
}

/**
 * Izin tiap role sesuai tugasnya dan tanpa hak berlebih.
 */
function kh_roles_check_permissions(&$bad) {
  $roles = Role::loadMultiple();

  if (!isset($roles['super_admin']) || !$roles['super_admin']->isAdmin()) {
    $bad[] = 'super_admin harus is_admin';
  }
  foreach (array_merge(KH_ROLES_CHECKED, ['super_admin']) as $id) {
    if (!isset($roles[$id])) {
      $bad[] = 'role ' . $id . ' tidak ada';
    }
  }
  foreach (KH_LEGACY_ROLES as $id) {
    if (isset($roles[$id])) {
      $bad[] = 'role lama masih ada: ' . $id;
    }
  }
  if (count(array_intersect_key($roles, KH_ROLE_LABELS)) !== count(KH_ROLE_LABELS)) {
    return;
  }

  $can = fn($role, $permission) => $roles[$role]->hasPermission($permission);

  foreach (KH_ROLES_BUNDLES as $bundle) {
    // Author: buat dan edit milik sendiri saja.
    foreach (['create ' . $bundle . ' content', 'edit own ' . $bundle . ' content'] as $p) {
      if (!$can('author', $p)) {
        $bad[] = 'author tanpa ' . $p;
      }
    }
    if ($can('author', 'edit any ' . $bundle . ' content')) {
      $bad[] = 'author punya edit any ' . $bundle;
    }
    // Reviewer dan Publisher: edit konten siapa pun (untuk transisi), tanpa membuat.
    foreach (['reviewer', 'publisher'] as $role) {
      if (!$can($role, 'edit any ' . $bundle . ' content')) {
        $bad[] = $role . ' tanpa edit any ' . $bundle;
      }
      if ($can($role, 'create ' . $bundle . ' content')) {
        $bad[] = $role . ' punya create ' . $bundle;
      }
    }
    // Auditor hanya membaca.
    foreach (['create ', 'edit any ', 'edit own ', 'delete any ', 'delete own '] as $prefix) {
      if ($can('auditor', $prefix . $bundle . ' content')) {
        $bad[] = 'auditor punya ' . $prefix . $bundle;
      }
    }
  }

  // Admin: kelola semua konten, termasuk hapus. Hanya Admin dan Administrator yang menghapus.
  foreach (KH_ROLES_BUNDLES as $bundle) {
    foreach (['create ', 'edit any ', 'delete any '] as $prefix) {
      if (!$can('content_admin', $prefix . $bundle . ' content')) {
        $bad[] = 'content_admin tanpa ' . $prefix . $bundle;
      }
    }
    foreach (['author', 'reviewer', 'publisher'] as $role) {
      foreach (['delete any ', 'delete own '] as $prefix) {
        if ($can($role, $prefix . $bundle . ' content')) {
          $bad[] = $role . ' punya ' . $prefix . $bundle . ' (hanya Admin dan Administrator yang menghapus)';
        }
      }
    }
  }
  if (!$can('content_admin', 'delete terms in topik')) {
    $bad[] = 'content_admin tanpa delete terms in topik';
  }

  if ($can('author', 'view any unpublished content')) {
    $bad[] = 'author melihat draft orang lain';
  }
  foreach (['reviewer', 'publisher', 'auditor'] as $role) {
    if (!$can($role, 'view any unpublished content')) {
      $bad[] = $role . ' tidak bisa lihat semua status';
    }
  }
  if (!$can('author', 'create terms in topik')) {
    $bad[] = 'author tanpa create terms in topik';
  }
  foreach (['reviewer', 'publisher', 'auditor'] as $role) {
    if ($can($role, 'create terms in topik')) {
      $bad[] = $role . ' boleh kelola term';
    }
  }

  // Penjadwalan terbit hanya di Publisher.
  foreach (['content_admin', 'author', 'reviewer', 'auditor'] as $role) {
    if ($can($role, 'schedule publishing of nodes')) {
      $bad[] = $role . ' boleh menjadwalkan (hanya Publisher)';
    }
  }
  if (!$can('publisher', 'schedule publishing of nodes')) {
    $bad[] = 'publisher tidak boleh menjadwalkan';
  }

  // Audit: laporan hanya untuk Auditor (Administrator lewat is_admin).
  if (!$can('auditor', 'access site reports')) {
    $bad[] = 'auditor tanpa access site reports';
  }
  foreach (['content_admin', 'author', 'reviewer', 'publisher'] as $role) {
    if ($can($role, 'access site reports')) {
      $bad[] = $role . ' membuka laporan audit';
    }
  }

  // Tidak ada yang memegang hak konfigurasi, kecuali Administrator.
  $forbidden = ['administer modules', 'administer site configuration', 'administer permissions', 'administer nodes', 'administer users', 'bypass node access'];
  foreach (KH_ROLES_CHECKED as $role) {
    foreach ($forbidden as $permission) {
      if ($can($role, $permission)) {
        $bad[] = $role . ' punya ' . $permission;
      }
    }
  }

  $anonymous = Role::load('anonymous');
  if ($anonymous->hasPermission('view any unpublished content') || $anonymous->hasPermission('view latest version')) {
    $bad[] = 'anonim melihat non-terbit';
  }
}

/**
 * Salin SOP Perjalanan Dinas dengan judul, id asal, status, dan pemilik tertentu.
 * Salinan ini harus dihapus oleh pemanggil.
 */
function kh_roles_make_test_node($source, $slug, $state, $owner_id) {
  $copy = $source->createDuplicate();
  $copy->set('title', 'Uji ' . $slug);
  $copy->set('field_slug_asal', $slug);
  $copy->set('moderation_state', $state);
  $copy->setOwnerId($owner_id);
  $copy->save();
  return $copy;
}

/**
 * Bangun form edit sebagai pengguna tertentu.
 */
function kh_roles_build_form($node, $account) {
  $switcher = \Drupal::service('account_switcher');
  $switcher->switchTo($account);
  $form = \Drupal::service('entity.form_builder')->getForm($node, 'default');
  $switcher->switchBack();
  return $form;
}

/**
 * Akses lihat dan edit tiap role pada tiap state konten, dan form yang terkunci.
 * Semua node uji dihapus di akhir.
 */
function kh_roles_check_access($accounts, $published, &$bad) {
  $anonymous = User::getAnonymousUser();
  $author = $accounts['rina'];
  $other_author = $accounts['dimas'];

  // Node uji milik Author (rina), satu per state, plus Draft milik orang lain (uid 1).
  $nodes = [];
  foreach (['draft', 'in_review', 'approved', 'published', 'archived'] as $state) {
    $nodes[$state] = kh_roles_make_test_node($published, 'uji-' . $state, $state, $author->id());
  }
  $others_draft = kh_roles_make_test_node($published, 'uji-milik-lain', 'draft', 1);

  // [akun] => [state => boleh edit?]
  $update = [
    'maya' => ['draft' => TRUE, 'in_review' => FALSE, 'approved' => FALSE, 'published' => TRUE, 'archived' => FALSE],
    'rina' => ['draft' => TRUE, 'in_review' => FALSE, 'approved' => FALSE, 'published' => TRUE, 'archived' => FALSE],
    'budi' => ['draft' => FALSE, 'in_review' => TRUE, 'approved' => FALSE, 'published' => FALSE, 'archived' => FALSE],
    'dewi' => ['draft' => FALSE, 'in_review' => FALSE, 'approved' => TRUE, 'published' => TRUE, 'archived' => TRUE],
    'anton' => ['draft' => FALSE, 'in_review' => FALSE, 'approved' => FALSE, 'published' => FALSE, 'archived' => FALSE],
    'rahma' => ['draft' => TRUE, 'in_review' => TRUE, 'approved' => TRUE, 'published' => TRUE, 'archived' => TRUE],
  ];
  foreach ($update as $name => $states) {
    foreach ($states as $state => $expected) {
      if ((bool) $nodes[$state]->access('update', $accounts[$name]) !== $expected) {
        $bad[] = $name . ($expected ? ' tidak bisa' : ' bisa') . ' mengedit konten ' . $state;
      }
    }
  }

  // Hapus: hanya Admin dan Administrator, di semua state. Author, Reviewer, Publisher, Auditor tidak.
  foreach (['maya' => TRUE, 'rahma' => TRUE, 'rina' => FALSE, 'budi' => FALSE, 'dewi' => FALSE, 'anton' => FALSE] as $name => $expected) {
    foreach ($nodes as $state => $node) {
      if ((bool) $node->access('delete', $accounts[$name]) !== $expected) {
        $bad[] = $name . ($expected ? ' tidak bisa' : ' bisa') . ' menghapus konten ' . $state;
      }
    }
  }

  // Lihat: anonim hanya Published. Peninjau, penerbit, auditor melihat semua status.
  foreach ($nodes as $state => $node) {
    if ((bool) $node->access('view', $anonymous) !== ($state === 'published')) {
      $bad[] = 'anonim ' . ($state === 'published' ? 'tidak bisa lihat Published' : 'bisa lihat ' . $state);
    }
    foreach (['budi', 'dewi', 'anton', 'rahma', 'maya'] as $name) {
      if (!$node->access('view', $accounts[$name])) {
        $bad[] = $name . ' tidak bisa lihat ' . $state;
      }
    }
  }

  // Author hanya melihat dan mengedit konten miliknya sendiri.
  if (!$nodes['draft']->access('view', $author)) {
    $bad[] = 'author tidak bisa lihat Draft miliknya';
  }
  foreach (['view', 'update'] as $operation) {
    if ($others_draft->access($operation, $author)) {
      $bad[] = 'author bisa ' . $operation . ' Draft milik orang lain';
    }
  }
  if ($nodes['draft']->access('update', $other_author)) {
    $bad[] = 'dimas (Author) bisa mengedit Draft milik rina';
  }

  // Form: Reviewer dan Publisher terkunci kecuali status, Author dan Administrator tidak.
  $forms = [
    ['budi', $nodes['in_review'], TRUE],
    ['dewi', $nodes['approved'], TRUE],
    ['rina', $nodes['draft'], FALSE],
    ['maya', $nodes['draft'], FALSE],
    ['rahma', $nodes['in_review'], FALSE],
  ];
  foreach ($forms as list($name, $node, $should_lock)) {
    $form = kh_roles_build_form($node, $accounts[$name]);
    foreach (['title', 'field_ringkasan', 'field_jenis', 'body'] as $element) {
      if (!empty($form[$element]['#disabled']) !== $should_lock) {
        $bad[] = 'form ' . $name . ': ' . $element . ($should_lock ? ' tidak terkunci' : ' terkunci');
      }
    }
    if (!$should_lock) {
      continue;
    }
    if (!isset($form['moderation_state']) || !empty($form['moderation_state']['#disabled'])) {
      $bad[] = 'form ' . $name . ': moderation_state terkunci atau hilang';
    }
  }

  foreach ($nodes as $node) {
    $node->delete();
  }
  $others_draft->delete();
}

/**
 * Halaman Audit akses: hanya Auditor dan Administrator yang boleh membuka, dan
 * memuat semua akun serta semua role kerja.
 */
function kh_roles_check_audit_page($accounts, &$bad) {
  $access = \Drupal::accessManager();
  $expected = ['anton' => TRUE, 'rahma' => TRUE, 'maya' => FALSE, 'rina' => FALSE, 'budi' => FALSE, 'dewi' => FALSE];
  foreach ($expected as $name => $allowed) {
    $result = $access->checkNamedRoute('kh_workflow.audit_akses', [], $accounts[$name]);
    if ($result !== $allowed) {
      $bad[] = 'audit akses: ' . $name . ($allowed ? ' tidak boleh membuka' : ' boleh membuka');
    }
  }
  if ($access->checkNamedRoute('kh_workflow.audit_akses', [], User::getAnonymousUser())) {
    $bad[] = 'audit akses: anonim boleh membuka';
  }

  $page = \Drupal::classResolver(\Drupal\kh_workflow\Controller\AuditController::class)->page();
  if (count($page['akun']['#rows']) < count(KH_ACCOUNTS)) {
    $bad[] = 'audit akses: daftar akun kurang dari ' . count(KH_ACCOUNTS);
  }
  $role_rows = array_map(fn($row) => $row[0], $page['role']['#rows']);
  foreach (KH_ROLE_LABELS as $label) {
    if (!in_array($label, $role_rows, TRUE)) {
      $bad[] = 'audit akses: role ' . $label . ' tidak tampil';
    }
  }
}

if (kh_roles_check_workflow($bad)) {
  kh_roles_check_permissions($bad);

  $accounts = [];
  foreach (KH_ACCOUNTS as $name => $role_id) {
    $account = user_load_by_name($name);
    if (!$account) {
      $bad[] = 'akun ' . $name . ' tidak ada';
    }
    elseif (!$account->hasRole($role_id) || count($account->getRoles(TRUE)) !== 1) {
      $bad[] = 'akun ' . $name . ' harus memegang tepat satu role: ' . $role_id;
    }
    $accounts[$name] = $account;
  }

  $published = kh_check_node('sop-perjalanan-dinas');
  if (!$published || $published->get('moderation_state')->value !== 'published') {
    $bad[] = 'sop-perjalanan-dinas bukan published';
  }

  if (!in_array(NULL, $accounts, TRUE) && $published) {
    kh_roles_check_access($accounts, $published, $bad);
    kh_roles_check_audit_page($accounts, $bad);
  }
}

\Drupal::messenger()->deleteAll();
kh_check_report($bad);
