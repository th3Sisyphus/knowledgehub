<?php

/**
 * Atur settings.php: config_sync_directory ke /opt/drupal/config (folder itu
 * di-mount dari repo) dan trusted_host_patterns hanya untuk localhost.
 *
 * Aman diulang: baris lama dibuang dulu.
 */

$settings_file = '/opt/drupal/web/sites/default/settings.php';
$new_lines = [
  'config_sync_directory' => "\$settings['config_sync_directory'] = '/opt/drupal/config';\n",
  'trusted_host_patterns' => "\$settings['trusted_host_patterns'] = ['^127\\.0\\.0\\.1\$', '^localhost\$'];\n",
];

// settings.php dan foldernya dikunci saat instalasi. Buka dulu supaya bisa ditulis.
@chmod(dirname($settings_file), 0755);
@chmod($settings_file, 0644);

$kept = [];
foreach (file($settings_file) as $line) {
  $is_old_setting = FALSE;
  foreach (array_keys($new_lines) as $key) {
    if (strpos(ltrim($line), "\$settings['$key']") === 0) {
      $is_old_setting = TRUE;
    }
  }
  if (!$is_old_setting) {
    $kept[] = $line;
  }
}
$kept = array_merge($kept, array_values($new_lines));

file_put_contents($settings_file, implode('', $kept));
echo "settings ok\n";
