<?php

/**
 * Buat Draft uji dan cetak nid-nya. Dipakai anon.sh. Penghapusan: drush entity:delete node NID.
 */

require_once __DIR__ . '/helpers.php';

echo kh_check_temp_node('Uji Draft Anonim', 'draft')->id() . "\n";
