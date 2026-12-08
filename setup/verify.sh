#!/usr/bin/env bash
# Pemeriksaan keseluruhan Project Akhir. Jalankan dari folder Project_Akhir: bash setup/verify.sh
cd "$(dirname "$0")/.." || exit 1
export PATH="$PATH:/c/Program Files/Docker/Docker/resources/bin"
FAIL=0
BASE=${BASE_URL:-http://127.0.0.1:8080}
export MSYS_NO_PATHCONV=1
drush() { docker compose exec -T drupal vendor/bin/drush "$@"; }
check() { # check <nama> <perintah...>
  local name=$1; shift
  if out=$("$@" 2>&1); then echo "PASS $name"; else echo "FAIL $name"; echo "$out" | tail -n 3 | sed 's/^/     /'; FAIL=1; fi
}
http_is() { [ "$(curl -s -o /dev/null -w '%{http_code}' "$BASE$1")" = "$2" ]; }
modules_enabled() { local l; l=$(drush pm:list --status=enabled --field=name) || return 1; for m in "$@"; do echo "$l" | grep -qx "$m" || { echo "modul mati: $m"; return 1; }; done; }

# ---- Task 1
check "situs menjawab 200" http_is / 200
check "modul aktif" modules_enabled pathauto token schema_metatag facets search_api search_api_db content_moderation workflows

# ---- Task 2
# Skrip checks mencetak OK saat lulus. Kode exit drush tidak dipakai (drush menandai exit non-nol sebagai error).
php_check() { local o; o=$(drush php:script "/opt/drupal/setup/checks/$1.php" 2>&1); echo "$o"; [ "$(echo "$o" | tail -n 1)" = OK ]; }
check "jumlah term per vocabulary" php_check terms

# ---- Task 3
check "content type, field wajib, Jenis per grup" php_check model
check "Jenis dari grup lain ditolak" php_check jenis_salah

# ---- Task 4
check "impor: jumlah node per tipe cocok catalog.json" php_check import

# ---- Task 5
check "role, workflow, izin, akses, form (Author, Reviewer, Publisher, Auditor)" php_check roles
check "anonim: Draft 403, Published 200" bash setup/checks/anon.sh

# ---- Task 6
check "alias, meta description, JSON-LD, alias kembar" php_check seo

# ---- Task 7
check "pencarian, facet, menu, konten terkait" php_check discovery

# ---- Review akhir
check "review akhir: impor ulang, alias, akses Admin, kueri pendek, navigasi" php_check final
check "tema: beranda, daftar, halaman konten mirip prototipe" php_check theme
check "deteksi instalasi tidak menghapus DB yang rusak" bash setup/checks/installed.sh
check "port hanya localhost" bash setup/checks/ports.sh
host_rejected() { [ "$(curl -s -o /dev/null -w '%{http_code}' -H 'Host: evil.test' "$BASE/")" = 400 ]; }
check "host asing ditolak (trusted_host_patterns)" host_rejected
sitemap_ok() { curl -s "$BASE/sitemap.xml" | grep -q '/prosedur/sop-perjalanan-dinas'; }
og_ok() { curl -s "$BASE/prosedur/sop-perjalanan-dinas" | grep -q 'property="og:title"'; }
synonym_ok() { curl -s -G "$BASE/cari" --data-urlencode 'search_api_fulltext=perdin' | grep -q 'class="teaser'; }
check "sitemap.xml memuat konten Published" sitemap_ok
check "meta Open Graph di halaman konten" og_ok
share_ok() {
  local art; art=$(curl -s "$BASE/prosedur/sop-perjalanan-dinas")
  echo "$art" | grep -q 'property="og:description"' || { echo "tanpa og:description"; return 1; }
  echo "$art" | grep -q 'property="og:image" content="[^"]*/cover' || { echo "og:image bukan cover konten"; return 1; }
  echo "$art" | grep -q 'name="twitter:card" content="summary_large_image"' || { echo "tanpa twitter:card"; return 1; }
  echo "$art" | grep -q 'https://wa.me/?text=' || { echo "tanpa tombol bagikan"; return 1; }
}
check "bagikan: preview per konten dan tombol sosmed" share_ok
check "sinonim: perdin menemukan konten" synonym_ok
jsonapi_ok() {
  local body; body=$(curl -s -H 'Accept: application/vnd.api+json' "$BASE/jsonapi/node/prosedur?page%5Blimit%5D=50") || return 1
  echo "$body" | grep -q 'SOP Perjalanan Dinas' || return 1
  # Draft uji tidak boleh bocor (konten seed bisa sudah terbit saat didemokan, jadi pakai Draft sendiri).
  local nid; nid=$(drush php:script /opt/drupal/setup/checks/temp_draft.php 2>/dev/null | tail -n 1)
  body=$(curl -s -H 'Accept: application/vnd.api+json' "$BASE/jsonapi/node/prosedur?page%5Blimit%5D=50")
  drush entity:delete node "$nid" >/dev/null 2>&1
  echo "$body" | grep -q 'Uji Draft Anonim' && return 1
  [ "$(curl -s -o /dev/null -w '%{http_code}' -X POST -H 'Content-Type: application/vnd.api+json' -d '{}' "$BASE/jsonapi/node/prosedur")" = 405 ]
}
check "penjadwalan: terbit dan arsip terjadwal, izin Publisher" php_check scheduler
check "media: tipe, field, lampiran tampil di halaman" php_check media
check "antrean moderasi: In Review untuk Reviewer, Approved untuk Publisher" php_check queue
check "JSON:API: hanya Published, hanya baca" jsonapi_ok
cover_api_ok() {
  curl -s -H 'Accept: application/vnd.api+json' "$BASE/jsonapi/node/prosedur?filter%5Bfield_slug_asal%5D=sop-perjalanan-dinas&include=field_cover.field_media_image" | grep -q '"type":"file--file"'
}
check "JSON:API: cover ikut lewat include (media dan berkas)" cover_api_ok
check "folder files bisa ditulis www-data" docker compose exec -T -u www-data drupal test -w web/sites/default/files

# ---- Frontend: SEO, landmark, filter. Uji axe dan perilaku di browser: lihat blok CHROME di bawah.
frontend_ok() {
  local home list d
  home=$(curl -s "$BASE/"); list=$(curl -s "$BASE/prosedur")
  d=$(for p in / /prosedur /cari /topik/cuti; do curl -s "$BASE$p" | grep -o '<meta name="description" content="[^"]*"'; done)
  [ "$(echo "$d" | wc -l)" -eq 4 ] || { echo "ada halaman tanpa meta description"; return 1; }
  [ "$(echo "$d" | sort -u | wc -l)" -eq 4 ] || { echo "meta description kembar antar halaman"; return 1; }
  echo "$home" | grep -q '"SearchAction"' || { echo "beranda tanpa JSON-LD SearchAction"; return 1; }
  echo "$home" | grep -q 'rel="sitemap"' || { echo "tanpa link rel=sitemap"; return 1; }
  echo "$home$list" | grep -o '<form[^>]*role="search"[^>]*>' | grep -vq 'aria-label' && { echo "form pencarian tanpa aria-label"; return 1; }
  echo "$list" | grep -q 'class="sidebar facets"' || { echo "daftar tanpa panel filter"; return 1; }
  echo "$list" | grep -q 'konten ditemukan' || { echo "daftar tanpa jumlah hasil"; return 1; }
  echo "$list" | grep -q 'class="teaser-cover"' || { echo "kartu daftar tanpa cover"; return 1; }
  curl -s "$BASE/prosedur/sop-perjalanan-dinas" | grep -q '<figure class="node-cover"><img [^>]*alt="[^"]\+"' || { echo "halaman konten tanpa cover bergambar beralt"; return 1; }
  return 0
}
check "frontend: meta description unik, JSON-LD pencarian, landmark berlabel, panel filter" frontend_ok

# Fitur baru: pencarian cepat (command palette), bookmark, dan umpan balik.
quick_search_ok() {
  curl -s -G "$BASE/kh/cari-cepat" --data-urlencode 'q=perjalanan' | grep -q '"url":"\\/prosedur\\/sop-perjalanan-dinas"'
}
bookmark_ok() {
  curl -s "$BASE/tersimpan" | grep -q 'data-kh-bookmarks-page' || { echo "halaman /tersimpan tanpa wadah daftar"; return 1; }
  curl -s "$BASE/prosedur" | grep -q 'data-kh-bookmark' || { echo "kartu daftar tanpa tombol simpan"; return 1; }
  # Draft tidak boleh bocor lewat endpoint penyegar bookmark.
  local nid body
  nid=$(drush php:script /opt/drupal/setup/checks/temp_draft.php 2>/dev/null | tail -n 1)
  body=$(curl -s "$BASE/kh/tersimpan-data?ids=$nid")
  drush entity:delete node "$nid" >/dev/null 2>&1
  echo "$body" | grep -q 'Uji Draft Anonim' && { echo "Draft bocor lewat /kh/tersimpan-data"; return 1; }
  return 0
}
feedback_ok() {
  curl -s "$BASE/prosedur/sop-perjalanan-dinas" | grep -q 'data-kh-feedback' || { echo "halaman konten tanpa kotak umpan balik"; return 1; }
  # Laporan hanya untuk pengelola konten.
  [ "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/admin/reports/kh-feedback")" = 403 ] || { echo "laporan umpan balik terbuka untuk anonim"; return 1; }
  return 0
}
check "pencarian cepat: endpoint Ctrl+K menemukan konten" quick_search_ok
check "bookmark: halaman Tersimpan, tombol simpan, Draft tidak bocor" bookmark_ok
check "umpan balik: kotak di konten, laporan tertutup untuk anonim" feedback_ok

# ---- Pengalaman setelah masuk: menu akun, bilah pengelola, dan kebocoran cache.
# Satu sesi per akun. drush uli mencetak tautan sekali pakai di baris terakhir.
# Folder relatif, bukan mktemp: MSYS_NO_PATHCONV=1 membuat curl Windows tidak
# bisa menulis ke alamat gaya /tmp. Dihapus lagi di akhir berkas ini.
KH_JARS=.sesi-uji
rm -rf "$KH_JARS"; mkdir -p "$KH_JARS"
kh_login() { # kh_login <nama>
  local link
  link=$(drush uli --name="$1" --uri="$BASE" 2>/dev/null | tr -d '
' | tail -n 1) || return 1
  # Keluaran dibuang ke berkas, bukan /dev/null: curl Windows gagal menulis ke
  # alamat gaya Unix saat MSYS_NO_PATHCONV=1 dan mengembalikan kode 23.
  curl -s -c "$KH_JARS/$1" -b "$KH_JARS/$1" -L -o "$KH_JARS/.sink" "$link"
}
kh_page() { # kh_page <nama|anon> <alamat>
  if [ "$1" = anon ]; then curl -s "$BASE$2"; else curl -s -c "$KH_JARS/$1" -b "$KH_JARS/$1" "$BASE$2"; fi
}
kh_has() { echo "$2" | grep -q "$1"; }

account_menu_ok() {
  local art
  # Anonim: hanya tautan Masuk, tanpa menu akun.
  art=$(kh_page anon /prosedur/sop-perjalanan-dinas)
  kh_has 'class="login-link"' "$art" || { echo "anonim tanpa tautan Masuk"; return 1; }
  kh_has 'data-kh-account' "$art" && { echo "anonim mendapat menu akun"; return 1; }

  # Tiap role melihat namanya dan hanya pintasan yang diizinkan.
  for u in maya rina budi dewi anton; do kh_login "$u" || { echo "gagal masuk sebagai $u"; return 1; }; done

  art=$(kh_page maya /prosedur/sop-perjalanan-dinas)
  kh_has '<span class="account-name">maya</span>' "$art" || { echo "menu akun maya tanpa nama"; return 1; }
  kh_has '>Tambah konten<' "$art" || { echo "maya tanpa pintasan Tambah konten"; return 1; }
  kh_has 'Audit akses' "$art" && { echo "maya tidak boleh melihat Audit akses"; return 1; }

  art=$(kh_page rina /prosedur/sop-perjalanan-dinas)
  kh_has '>Tambah konten<' "$art" || { echo "rina tanpa pintasan Tambah konten"; return 1; }
  kh_has '>Antrean review<' "$art" && { echo "rina tidak boleh melihat Antrean review"; return 1; }

  art=$(kh_page budi /prosedur/sop-perjalanan-dinas)
  kh_has '>Antrean review<' "$art" || { echo "budi tanpa pintasan Antrean review"; return 1; }
  kh_has '>Tambah konten<' "$art" && { echo "budi tidak boleh melihat Tambah konten"; return 1; }

  art=$(kh_page anton /prosedur/sop-perjalanan-dinas)
  kh_has 'Audit akses' "$art" || { echo "anton tanpa pintasan Audit akses"; return 1; }
  return 0
}

editor_bar_ok() {
  local art
  # Pengelola yang berhak melihat tombol sunting dan hapus sesuai aksesnya.
  art=$(kh_page maya /prosedur/sop-perjalanan-dinas)
  kh_has 'class="editor-bar"' "$art" || { echo "maya tanpa bilah pengelola"; return 1; }
  kh_has '>Sunting<' "$art" || { echo "maya tanpa tombol Sunting"; return 1; }
  kh_has '>Hapus<' "$art" || { echo "maya tanpa tombol Hapus"; return 1; }

  # Reviewer tidak boleh menyunting konten terbit milik orang lain.
  art=$(kh_page budi /prosedur/sop-perjalanan-dinas)
  kh_has '>Sunting<' "$art" && { echo "budi mendapat tombol Sunting tanpa izin"; return 1; }

  # Anonim tidak pernah melihat alat pengelola.
  art=$(kh_page anon /prosedur/sop-perjalanan-dinas)
  kh_has 'class="editor-bar"' "$art" && { echo "anonim melihat bilah pengelola"; return 1; }
  kh_has '>Sunting<' "$art" && { echo "anonim melihat tombol Sunting"; return 1; }
  return 0
}

# Urutan ini yang membocorkan cache kalau konteksnya salah: akun berizin dulu,
# lalu anonim, lalu akun lain. Tiap langkah harus melihat miliknya sendiri saja.
cache_leak_ok() {
  local art
  art=$(kh_page maya /prosedur/sop-perjalanan-dinas)
  kh_has '>Hapus<' "$art" || { echo "maya kehilangan tombol Hapus"; return 1; }
  art=$(kh_page anon /prosedur/sop-perjalanan-dinas)
  kh_has 'editor-bar' "$art" && { echo "anonim mewarisi bilah pengelola maya"; return 1; }
  kh_has 'account-name' "$art" && { echo "anonim mewarisi menu akun maya"; return 1; }
  art=$(kh_page rina /prosedur/sop-perjalanan-dinas)
  kh_has '<span class="account-name">rina</span>' "$art" || { echo "rina melihat nama akun lain"; return 1; }
  kh_has '>Hapus<' "$art" && { echo "rina mewarisi tombol Hapus milik maya"; return 1; }
  art=$(kh_page budi /prosedur/sop-perjalanan-dinas)
  kh_has '<span class="account-name">budi</span>' "$art" || { echo "budi melihat nama akun lain"; return 1; }
  kh_has '>Sunting<' "$art" && { echo "budi mewarisi tombol Sunting milik rina"; return 1; }
  art=$(kh_page anon /prosedur/sop-perjalanan-dinas)
  kh_has 'account-name' "$art" && { echo "anonim mewarisi menu akun setelah beberapa login"; return 1; }
  return 0
}

breadcrumb_ok() {
  local art
  art=$(kh_page anon /prosedur/sop-perjalanan-dinas)
  kh_has '<a href="/prosedur">Prosedur</a>' "$art" || { echo "remah roti konten tanpa area"; return 1; }
  kh_has 'breadcrumb-current" aria-current="page">SOP Perjalanan Dinas' "$art" || { echo "butir terakhir harus teks, bukan tautan"; return 1; }
  kh_has '"@type":"BreadcrumbList"' "$art" || { echo "tanpa JSON-LD BreadcrumbList"; return 1; }
  kh_has '<nav class="breadcrumb"' "$(kh_page anon /)" && { echo "beranda tidak boleh punya remah roti"; return 1; }
  for p in /cari /tersimpan /user/login /topik/cuti /tidak-ada; do
    kh_has '<nav class="breadcrumb"' "$(kh_page anon $p)" || { echo "tanpa remah roti: $p"; return 1; }
  done
  return 0
}

check "remah roti: jalur penuh, butir terakhir teks, JSON-LD" breadcrumb_ok
check "menu akun: per role, anonim hanya tautan Masuk" account_menu_ok
check "bilah pengelola: sesuai akses, anonim tidak melihatnya" editor_bar_ok
check "cache: kontrol satu akun tidak bocor ke akun lain atau anonim" cache_leak_ok

# Uji di browser sungguhan (axe WCAG 2.2 AA, responsif 320 sampai 1280px, keyboard). Butuh Node dan Chromium:
#   cd setup/checks/browser && npm install, lalu: CHROME="C:/Path/ke/chrome.exe" bash setup/verify.sh
if [ -n "${CHROME:-}" ] && [ -d setup/checks/browser/node_modules ]; then
  export CHROME BASE_URL="$BASE" BASE="$BASE"
  check "browser: axe WCAG 2.2 AA dan tanpa scroll horizontal (375, 768, 1280px)" bash -c 'cd setup/checks/browser && node a11y-audit.mjs >/dev/null'
  check "browser: filter lipat, menu, keyboard, zoom 400%, gerak dikurangi" bash -c 'cd setup/checks/browser && node behave.mjs | grep -v "^PASS"; [ "${PIPESTATUS[0]}" -eq 0 ]'
  check "browser: axe WCAG 2.2 AA pada halaman setelah masuk" bash -c 'cd setup/checks/browser && node a11y-masuk.mjs >/dev/null'
fi

rm -rf "$KH_JARS"

exit $FAIL
