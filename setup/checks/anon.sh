#!/usr/bin/env bash
# Anonim: Draft 403, Published 200. Dipanggil dari verify.sh dengan BASE_URL.
# Memakai Draft uji (bukan konten seed), karena state konten seed berubah saat didemokan.
set -u
export MSYS_NO_PATHCONV=1
BASE=${BASE_URL:-http://127.0.0.1:8080}
drush() { docker compose exec -T drupal vendor/bin/drush "$@"; }
code() { curl -s -o /dev/null -w '%{http_code}' "$BASE$1"; }

draft=$(drush php:script /opt/drupal/setup/checks/temp_draft.php 2>/dev/null | tail -n 1)
published=$(drush php:eval 'echo reset(\Drupal::entityTypeManager()->getStorage("node")->loadByProperties(["field_slug_asal" => "sop-perjalanan-dinas"]))->id();')
d=$(code "/node/$draft")
# Respons 403 tidak boleh disimpan browser. Bila disimpan, pengunjung tetap melihat 403 setelah konten terbit.
cache_header=$(curl -s -o /dev/null -D - "$BASE/node/$draft" | grep -i '^cache-control')
p=$(code "/node/$published")
drush entity:delete node "$draft" >/dev/null 2>&1

[ "$d" = 403 ] || { echo "Draft anonim: $d (harus 403)"; exit 1; }
echo "$cache_header" | grep -qi 'max-age=[1-9]' && { echo "403 Draft bisa di-cache browser: $cache_header"; exit 1; }
[ "$p" = 200 ] || { echo "Published anonim: $p (harus 200)"; exit 1; }
echo "draft=403 published=200"
