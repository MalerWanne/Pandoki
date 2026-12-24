#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd -P)"
app="$(realpath "${1:-$HOME/Projekte/Pandoki/PandokiLive-beta26.6}")"
web="$(realpath "$HOME/public_html/pandoki.de")"
public="$(realpath "$HOME/public_html")"
[[ -d "$web" && "$web" == "$public/pandoki.de" && -f "$app/artisan" && -f "$app/.env" ]] || { echo "Ungültiger App- oder Webpfad"; exit 1; }
case "$app/" in "$public/"*) echo "Private App liegt im Webroot!"; exit 1;; esac
dump="$(command -v mariadb-dump || command -v mysqldump || true)"
[[ -n "$dump" ]] || { echo 'MariaDB-Backup-Client fehlt. Kein Live-Wechsel ohne Backup.'; exit 1; }
curl -fsS -o /dev/null --max-time 20 https://pandoki.de/ || { echo 'HTTPS / Domain derzeit nicht erreichbar. Kein Live-Wechsel.'; exit 1; }
cd "$app"
php artisan config:clear
backup="$HOME/Projekte/Pandoki/backups"
mkdir -p "$backup"
backup="$(mktemp -d "$backup/beta26-tutorial-$(date +%Y%m%d-%H%M%S)-XXXXXX")"
cred="$backup/.credentials.cnf"
cleanup(){ rm -f -- "$cred" "$backup/db-name"; }
trap cleanup EXIT
php "$here/preflight-live.php" "$cred"
db="$(cat "$backup/db-name")"
[[ "$db" =~ ^[a-zA-Z0-9_]+$ ]] || { echo 'Datenbankname nicht unterstützt'; exit 1; }
echo "Anwendung: $app"
echo "Öffentlicher Ordner: $web"
echo "Datenbank: $db"
echo "Backups: $backup"
read -r -p 'Pandoki.de mit der neuen Version verbinden? Tippe LIVE: ' confirm
[[ "$confirm" == LIVE ]] || { echo 'Abgebrochen.'; exit 1; }
# No destructive migrations, and never migrate:fresh on the live database.
echo '[1/4] Datenbank und Website sichern'
"$dump" --defaults-extra-file="$cred" --single-transaction --quick --skip-lock-tables --hex-blob "$db" | gzip > "$backup/database.sql.gz"
gzip -t "$backup/database.sql.gz"
[[ -s "$backup/database.sql.gz" ]] || exit 1
tar -C "$web" -czf "$backup/webroot.tar.gz" .
chmod 600 "$backup/"*.gz
cleanup
echo '[2/4] MariaDB-Migrationen ausführen'
php artisan migrate --force
php artisan view:cache
# Stage assets privately, and only publish static assets plus a boot wrapper.
echo '[3/4] Öffentliche Dateien bereitstellen'
stage="$(mktemp -d "$web/.pandoki-stage.XXXXXX")"
old="$(mktemp -d "$backup/old-public.XXXXXX")"
# No secrets in stage, only static files and generated wrapper.
cp -R "$app/public/pandoki" "$stage/pandoki"
cp "$app/public/.htaccess" "$stage/.htaccess"
php -r 'echo "<?php\nrequire ".var_export($argv[1]."/public/index.php",true).";\n";' "$app" > "$stage/index.php"
find "$stage/pandoki" -type d -exec chmod 755 {} +
find "$stage/pandoki" -type f -exec chmod 644 {} +
chmod 644 "$stage/index.php" "$stage/.htaccess"
for name in index.php .htaccess pandoki; do
    if [[ -e "$web/$name" || -L "$web/$name" ]]; then cp -a "$web/$name" "$old/$name"; fi
done
rollback(){
    trap - ERR
    echo "Live-Prüfung fehlgeschlagen. Öffentliche Dateien werden zurückgesetzt." >&2
    for name in index.php .htaccess pandoki; do
        rm -rf -- "$web/$name"
        if [[ -e "$old/$name" || -L "$old/$name" ]]; then cp -a "$old/$name" "$web/$name"; fi
    done
    rm -rf -- "$stage"
    echo "Datenbankmigrationen wurden nicht automatisch rückgängig gemacht. Backup: $backup" >&2
}
trap 'rollback; cleanup' ERR
if [[ -e "$web/pandoki" || -L "$web/pandoki" ]]; then rm -rf -- "$web/pandoki"; fi
mv "$stage/pandoki" "$web/pandoki"
mv -f "$stage/.htaccess" "$web/.htaccess"
mv -f "$stage/index.php" "$web/index.php"
rmdir "$stage"
echo '[4/4] HTTPS-Liveprüfung'
curl -fsS --max-time 20 "https://pandoki.de/?deploy=$(date +%s)" -o "$backup/home-check.html"
grep -q 'Island Life 1.0.0-beta.26.6' "$backup/home-check.html"
curl -fsS --max-time 20 "https://pandoki.de/pandoki/adventure.js?v=1.0.0-beta.26.6" -o "$backup/script-check.js"
grep -q 'submitTutorial' "$backup/script-check.js"
for rel in icons.css inventory-icons.js wardrobe.js art/wardrobe-{hats-{1,2,3,4},scarves-{1,2,3,4,5,6,7},clothes-1,gear-1,shoes-1}.webp art/inventory-{hats,scarves1,scarves2,furniture,materials,clothes,doki1,doki2}.webp; do
    curl -fsS --max-time 25 "https://pandoki.de/pandoki/$rel?v=26.6-$(date +%s)" -o "$backup/icon-check"
    cmp "$backup/icon-check" "$app/public/pandoki/$rel"
done
rm -f "$backup/icon-check"
rm -f "$backup/home-check.html" "$backup/script-check.js"
trap - ERR
echo "Pandoki ist online: https://pandoki.de/"
echo "Backup liegt privat: $backup"
echo "Registrierung ist zunächst geschlossen; siehe INSTALLATION.md."
