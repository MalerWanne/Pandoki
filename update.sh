#!/usr/bin/env bash
# Pandoki Beta 32 incremental update for Beta 26.1 to 26.4 and 27 to 31. All DB data stays in place.
set -Eeuo pipefail
umask 077
here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd -P)"
app="$(realpath "${1:-$HOME/Projekte/Pandoki/PandokiLive-beta26-tutorial}")"
web="$(realpath "${2:-$HOME/public_html/pandoki.de}")"
[[ -f "$app/artisan" && -f "$app/.env" && -f "$app/vendor/autoload.php" && -f "$web/index.php" && -d "$web/pandoki" ]] || { echo 'App oder Domain-Verzeichnis nicht gefunden.' >&2; exit 1; }
[[ "$app" != "$web" && "$app/" != "$web/"* && "$web/" != "$app/"* ]] || { echo 'App muss privat außerhalb des Webroots liegen.' >&2; exit 1; }
grep -Fq "$app/public/index.php" "$web/index.php" || { echo 'Der Webroot verweist nicht auf diese Pandoki-App. Abbruch ohne Änderung.' >&2; exit 1; }
cd "$here"
sha256sum -c package.sha256
# Check the precise source versions first. Local customizations are never overwritten.
hashfile(){ sha256sum "$1" | cut -d' ' -f1; }
declare -a srcs=() dests=()
while IFS='|' read -r rel old new; do
  [[ -n "$rel" ]] || continue
  source="$here/overlay/$rel"
  target="$app/$rel"
  if [[ -f "$target" ]]; then
    actual="$(hashfile "$target")"
    [[ ",$old,$new," == *",$actual,"* ]] || { echo "Abbruch: Eigene Änderungen an $rel erkannt. Keine Datei überschrieben." >&2; exit 1; }
  elif [[ ",$old," != *",-,"* ]]; then echo "Abbruch: $rel fehlt." >&2; exit 1; fi
  srcs+=("$source"); dests+=("$target")
  if [[ "$rel" == public/pandoki/* ]]; then
    target="$web/${rel#public/}"
    if [[ -f "$target" ]]; then
      actual="$(hashfile "$target")"
      [[ ",$old,$new," == *",$actual,"* ]] || { echo "Abbruch: Öffentliche Datei wurde individuell geändert: $rel" >&2; exit 1; }
    elif [[ ",$old," != *",-,"* ]]; then echo "Veröffentlichte Datei fehlt: $rel" >&2; exit 1; fi
    srcs+=("$source"); dests+=("$target")
  fi
  if [[ "$rel" == *.php && "$rel" != *.blade.php ]]; then
    php -r 'token_get_all(file_get_contents($argv[1]), TOKEN_PARSE);' "$source"
  fi
done < "$here/manifest.txt"
# Backup all touched files before changing anything. No .env access beyond existence.
mkdir -p "$app/../backups"
backup="$(mktemp -d "$app/../backups/beta32-XXXXXXXX")"
for i in "${!dests[@]}"; do
  if [[ -e "${dests[i]}" ]]; then cp -p "${dests[i]}" "$backup/$i"; fi
  printf '%s\t%s\n' "$i" "${dests[i]}" >> "$backup/files.tsv"
done
changed=0
rollback(){
  code=$?
  trap - EXIT
  if (( code != 0 && changed == 1 )); then
    echo "Fehler – ursprüngliche Dateien werden wiederhergestellt." >&2
    for i in "${!dests[@]}"; do
      if [[ -f "$backup/$i" ]]; then cp -p "$backup/$i" "${dests[i]}"; else rm -f -- "${dests[i]}"; fi
    done
    (cd "$app"; php artisan config:clear || true; php artisan view:clear || true; php artisan route:clear || true)
  fi
  echo "Privates Backup: $backup"
  exit "$code"
}
trap rollback EXIT
changed=1
for i in "${!dests[@]}"; do
  target="${dests[i]}"
  dir="$(dirname "$target")"
  # New public folders (fonts) must stay readable for the web server despite umask 077.
  if [[ ! -d "$dir" ]]; then mkdir -p "$dir"; chmod 755 "$dir"; fi
  stage="$(mktemp "$(dirname "$target")/.pandoki-32-XXXXXX")"
  if [[ -f "$target" ]]; then cp -p "$target" "$stage"; else chmod 644 "$stage"; fi
  cat "${srcs[i]}" > "$stage"
  mv -f "$stage" "$target"
done
cd "$app"
php artisan config:clear
php artisan view:clear
php artisan view:cache
php artisan route:clear
php artisan route:list --path=forgot-password
php artisan route:list --path=admin/players
# Verify actual HTTPS public assets against the packaged hashes.
site="${PANDOKI_URL:-https://pandoki.de}"
for file in adventure.js pandoki.css game.css icons.js icons.css inventory-icons.js effects.js objects.js auth-password.js art/frame.webp art/objects.webp art/ui-icons.webp art/world-icons.webp art/inventory-{hats,scarves1,scarves2,furniture,materials,clothes,doki1,doki2}.webp fonts/fredoka.woff2; do
  curl -fsS --max-time 25 "$site/pandoki/$file?v=32-$(date +%s)" -o "$backup/check.bin"
  cmp "$backup/check.bin" "$here/overlay/public/pandoki/$file"
done
curl -fsS --max-time 25 "$site/?build=32-$(date +%s)" -o "$backup/check.html"
grep -q 'Island Life 1.0.0-beta.32' "$backup/check.html"
rm -f "$backup/check.bin" "$backup/check.html"
changed=0
echo 'Beta 32 aktualisiert. Anmeldung, Accounts, Datenbank und Einstellungen bleiben erhalten.'
