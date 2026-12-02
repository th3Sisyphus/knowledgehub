<?php

namespace Drupal\kh_workflow\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\user\Entity\Role;
use Drupal\user\Entity\User;
use Drupal\workflows\Entity\Workflow;

/**
 * Laporan audit akses: siapa memegang role apa, kapan terakhir masuk, dan
 * akun mana yang perlu ditinjau atau dicabut. Hanya baca (izin "access site reports").
 */
class AuditController extends ControllerBase {

  /**
   * Akun yang tidak masuk selama jumlah hari ini dianggap tidak aktif.
   */
  const INACTIVE_DAYS = 90;

  /**
   * Halaman laporan.
   */
  public function page(): array {
    return [
      '#cache' => ['max-age' => 0],
      'intro' => [
        '#markup' => '<p>Tinjau tiap triwulan. Akun yang ditandai bisa diblokir atau dicabut role-nya oleh Administrator di <code>/admin/people</code>. Auditor hanya membaca laporan ini.</p>',
      ],
      'akun' => [
        '#type' => 'table',
        '#caption' => $this->t('Akun'),
        '#header' => ['Nama', 'Role', 'Status', 'Dibuat', 'Masuk terakhir', 'Penanda'],
        '#rows' => $this->accountRows(),
        '#empty' => 'Belum ada akun.',
      ],
      'role' => [
        '#type' => 'table',
        '#caption' => $this->t('Role dan hak'),
        '#header' => ['Role', 'Akun', 'Jumlah izin', 'Transisi workflow yang dipegang'],
        '#rows' => $this->roleRows(),
      ],
    ];
  }

  /**
   * Satu baris per akun (tanpa anonim), akun yang perlu ditinjau di atas.
   */
  protected function accountRows(): array {
    $formatter = \Drupal::service('date.formatter');
    $now = \Drupal::time()->getRequestTime();
    $rows = [];

    foreach (User::loadMultiple() as $user) {
      if ($user->isAnonymous()) {
        continue;
      }
      $last = (int) $user->getLastLoginTime();
      $flag = 'Aktif';
      $priority = 2;
      if (!$user->isActive()) {
        $flag = 'Diblokir';
        $priority = 3;
      }
      elseif ($last === 0) {
        $flag = 'Belum pernah masuk. Tinjau.';
        $priority = 0;
      }
      elseif ($now - $last > self::INACTIVE_DAYS * 86400) {
        $flag = 'Tidak aktif lebih dari ' . self::INACTIVE_DAYS . ' hari. Tinjau.';
        $priority = 1;
      }

      $role_labels = [];
      foreach ($user->getRoles(TRUE) as $role_id) {
        $role_labels[] = Role::load($role_id)->label();
      }

      $rows[] = [
        'priority' => $priority,
        'name' => $user->getAccountName(),
        'cells' => [
          $user->getAccountName(),
          implode(', ', $role_labels) ?: '(tanpa role)',
          $user->isActive() ? 'Aktif' : 'Diblokir',
          $formatter->format($user->getCreatedTime(), 'custom', 'd M Y'),
          $last ? $formatter->format($last, 'custom', 'd M Y H:i') : 'belum pernah',
          $flag,
        ],
      ];
    }

    usort($rows, fn($a, $b) => [$a['priority'], $a['name']] <=> [$b['priority'], $b['name']]);
    return array_map(fn($row) => $row['cells'], $rows);
  }

  /**
   * Satu baris per role: jumlah akun, jumlah izin, dan transisi workflow.
   */
  protected function roleRows(): array {
    $workflow = Workflow::load('kh_editorial');
    $transition_labels = [];
    if ($workflow) {
      foreach ($workflow->getTypePlugin()->getTransitions() as $id => $transition) {
        $transition_labels[$id] = $transition->label();
      }
    }

    $rows = [];
    foreach (Role::loadMultiple() as $role) {
      if (in_array($role->id(), ['anonymous', 'authenticated'], TRUE)) {
        continue;
      }
      $accounts = \Drupal::entityQuery('user')->accessCheck(FALSE)->condition('roles', $role->id())->count()->execute();

      $held = [];
      foreach ($transition_labels as $id => $label) {
        if ($role->isAdmin() || $role->hasPermission('use kh_editorial transition ' . $id)) {
          $held[] = $label;
        }
      }

      $rows[] = [
        $role->label(),
        $accounts,
        $role->isAdmin() ? 'semua' : count($role->getPermissions()),
        $held ? implode(', ', $held) : '(tidak ada)',
      ];
    }
    return $rows;
  }

}
