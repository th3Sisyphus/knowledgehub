<?php

/**
 * Workflow moderasi, role, izin, dan akun demo. Aman diulang.
 *
 * Spesifikasinya ada di roles_spec.php. Skrip ini juga memigrasi pemasangan
 * lama (role kh_admin, Auditor yang merangkap penerbit, akun demo_*).
 */

use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use Drupal\workflows\Entity\Workflow;

require_once __DIR__ . '/roles_spec.php';

const KH_BUNDLES = ['prosedur', 'referensi', 'pembelajaran', 'bantuan', 'alat_kerja'];

const KH_VOCABULARIES = [
  'departemen',
  'audience',
  'topik',
  'difficulty',
  'jenis_prosedur',
  'jenis_referensi',
  'jenis_pembelajaran',
  'jenis_bantuan',
  'jenis_alat_kerja',
];

/**
 * Buat workflow kh_editorial bila belum ada, sesuaikan state dan transisinya
 * dengan KH_STATES dan KH_TRANSITIONS, lalu pasang ke lima content type.
 *
 * State draft dan published dibuat otomatis oleh Content Moderation. Semua
 * transisi dipasang ulang, jadi transisi lama (bawaan atau versi sebelumnya)
 * tidak tersisa.
 */
function kh_setup_workflow() {
  $workflow = Workflow::load('kh_editorial');

  if (!$workflow) {
    $workflow = Workflow::create([
      'id' => 'kh_editorial',
      'label' => 'Editorial Knowledge Hub',
      'type' => 'content_moderation',
    ]);
  }

  $plugin = $workflow->getTypePlugin();
  foreach (KH_STATES as $id => $label) {
    if (!$plugin->hasState($id)) {
      $plugin->addState($id, $label);
    }
  }

  foreach (array_keys($plugin->getTransitions()) as $id) {
    $plugin->deleteTransition($id);
  }
  foreach (KH_TRANSITIONS as $id => $transition) {
    list($label, $from, $to) = $transition;
    $plugin->addTransition($id, $label, $from, $to);
  }

  foreach (KH_BUNDLES as $bundle) {
    $plugin->addEntityTypeAndBundle('node', $bundle);
  }
  $workflow->save();
}

/**
 * Buat role bila belum ada dan pasang labelnya. Administrator mendapat semua akses.
 */
function kh_setup_roles() {
  foreach (KH_ROLE_LABELS as $id => $label) {
    $role = Role::load($id);
    if (!$role) {
      $role = Role::create(['id' => $id, 'label' => $label]);
    }
    $role->set('label', $label);
    $role->save();
  }

  $super_admin = Role::load('super_admin');
  $super_admin->setIsAdmin(TRUE);
  $super_admin->save();
}

/**
 * Daftar nama izin transisi workflow yang dipegang sebuah role.
 */
function kh_transitions_of($role_id) {
  $permissions = [];
  foreach (KH_TRANSITIONS as $id => $transition) {
    if (in_array($role_id, $transition[3], TRUE)) {
      $permissions[] = 'use kh_editorial transition ' . $id;
    }
  }
  return $permissions;
}

/**
 * Izin baca bersama untuk semua yang meninjau, menerbitkan, atau mengaudit.
 */
function kh_view_permissions() {
  return [
    'access content',
    'access content overview',
    'access navigation',
    'view the administration theme',
    'view latest version',
    'view any unpublished content',
    'view all revisions',
  ];
}

/**
 * Izin edit konten milik siapa pun. Perlu supaya transisi moderasi bisa dipakai.
 * Isi konten tetap terkunci di form untuk role ini (modul kh_workflow).
 */
function kh_edit_any_permissions() {
  $permissions = [];
  foreach (KH_BUNDLES as $bundle) {
    $permissions[] = "edit any $bundle content";
  }
  return $permissions;
}

/**
 * Author: buat dan sunting konten sendiri, kelola term, kirim ke review.
 */
function kh_author_permissions() {
  $permissions = [
    'access content',
    'access content overview',
    'access navigation',
    'view the administration theme',
    'view latest version',
    'view own unpublished content',
    'access taxonomy overview',
    'view vocabulary labels',
  ];

  foreach (KH_BUNDLES as $bundle) {
    $permissions[] = "create $bundle content";
    $permissions[] = "edit own $bundle content";
    $permissions[] = "view $bundle revisions";
  }

  foreach (KH_VOCABULARIES as $vocabulary) {
    $permissions[] = "create terms in $vocabulary";
    $permissions[] = "edit terms in $vocabulary";
  }

  return array_merge($permissions, kh_transitions_of('author'));
}

/**
 * Admin: mengelola semua konten dan term, termasuk menghapus. Boleh mengedit,
 * menyimpan draf, dan mengirim ke review, tetapi tidak menyetujui atau
 * menerbitkan, dan tidak memegang konfigurasi sistem, akun, atau role.
 */
function kh_content_admin_permissions() {
  $permissions = array_merge(kh_view_permissions(), [
    'access taxonomy overview',
    'view vocabulary labels',
    'revert all revisions',
    'delete all revisions',
    'view media',
    'create media',
    'update any media',
    'delete any media',
    'access media overview',
  ]);

  foreach (KH_BUNDLES as $bundle) {
    $permissions[] = "create $bundle content";
    $permissions[] = "edit any $bundle content";
    $permissions[] = "delete any $bundle content";
    $permissions[] = "view $bundle revisions";
  }

  foreach (KH_VOCABULARIES as $vocabulary) {
    $permissions[] = "create terms in $vocabulary";
    $permissions[] = "edit terms in $vocabulary";
    $permissions[] = "delete terms in $vocabulary";
  }

  return array_merge($permissions, kh_transitions_of('content_admin'));
}

/**
 * Reviewer: memeriksa konten, lalu menyetujui atau mengembalikannya. Tidak menerbitkan.
 */
function kh_reviewer_permissions() {
  return array_merge(kh_view_permissions(), kh_edit_any_permissions(), kh_transitions_of('reviewer'));
}

/**
 * Publisher: menerbitkan, menarik, dan menjadwalkan konten yang sudah disetujui.
 */
function kh_publisher_permissions() {
  return array_merge(
    kh_view_permissions(),
    kh_edit_any_permissions(),
    kh_transitions_of('publisher'),
    ['schedule publishing of nodes', 'view scheduled content']
  );
}

/**
 * Auditor: hanya membaca. Melihat semua status, riwayat revisi, jadwal, log
 * sistem, dan laporan audit akses. Tanpa izin buat, ubah, atau transisi.
 */
function kh_auditor_permissions() {
  return array_merge(kh_view_permissions(), ['view scheduled content', 'access site reports']);
}

/**
 * Ganti semua izin sebuah role dengan daftar yang diberikan.
 */
function kh_set_permissions($role_id, $permissions) {
  $role = Role::load($role_id);
  foreach ($role->getPermissions() as $old_permission) {
    $role->revokePermission($old_permission);
  }
  foreach ($permissions as $permission) {
    $role->grantPermission($permission);
  }
  $role->save();
}

/**
 * Akun demo: ganti nama akun lama, lalu pastikan tiap akun hanya memegang
 * satu role sesuai KH_ACCOUNTS. Akun admin (uid 1) memegang Administrator.
 */
function kh_setup_demo_users() {
  foreach (KH_LEGACY_ACCOUNTS as $old => $new) {
    $user = user_load_by_name($old);
    if ($user && !user_load_by_name($new)) {
      $user->setUsername($new);
      $user->setEmail($new . '@example.invalid');
      $user->save();
    }
  }

  $managed_roles = array_merge(array_keys(KH_ROLE_LABELS), KH_LEGACY_ROLES);
  $assign = function ($user, $role_id) use ($managed_roles) {
    foreach ($managed_roles as $other) {
      if ($other !== $role_id && $user->hasRole($other)) {
        $user->removeRole($other);
      }
    }
    if (!$user->hasRole($role_id)) {
      $user->addRole($role_id);
    }
    $user->save();
  };

  foreach (KH_ACCOUNTS as $name => $role_id) {
    $user = user_load_by_name($name);
    if (!$user) {
      $user = User::create([
        'name' => $name,
        'mail' => $name . '@example.invalid',
        'pass' => 'demo',
        'status' => 1,
      ]);
    }
    $assign($user, $role_id);
  }

  $admin = User::load(1);
  if ($admin) {
    $assign($admin, 'super_admin');
  }
}

/**
 * Hapus role lama yang digantikan (akunnya sudah dipindah di kh_setup_demo_users).
 */
function kh_remove_legacy_roles() {
  foreach (KH_LEGACY_ROLES as $id) {
    $role = Role::load($id);
    if ($role) {
      $role->delete();
    }
  }
}

kh_setup_roles();
kh_setup_workflow();
kh_set_permissions('content_admin', kh_content_admin_permissions());
kh_set_permissions('author', kh_author_permissions());
kh_set_permissions('reviewer', kh_reviewer_permissions());
kh_set_permissions('publisher', kh_publisher_permissions());
kh_set_permissions('auditor', kh_auditor_permissions());
kh_setup_demo_users();
kh_remove_legacy_roles();

drupal_flush_all_caches();
echo "roles ok\n";
