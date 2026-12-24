#!/usr/bin/env bash
set -Eeuo pipefail
umask 077
here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd -P)"
target="${1:-$HOME/Projekte/Pandoki/PandokiLive-beta26.3}"
[[ ! -e "$target" && ! -L "$target" ]] || { echo "Ziel existiert bereits: $target" >&2; exit 1; }
for tool in php composer tar curl; do command -v "$tool" >/dev/null || { echo "$tool fehlt"; exit 1; }; done
php -r 'if(version_compare(PHP_VERSION,"8.3","<") || !extension_loaded("pdo_sqlite") || !extension_loaded("pdo_mysql")) {fwrite(STDERR,"PHP >=8.3, PDO-SQLite und PDO-MySQL erforderlich.\n"); exit(1);}'
mkdir -p "$(dirname "$target")"
parent="$(cd "$(dirname "$target")" && pwd -P)"
target="$parent/$(basename "$target")"
public="$(realpath "$HOME/public_html")"
case "$target/" in "$public/"*|*/public_html/*|*/public_www/*|*/htdocs/*) echo "Abbruch: App muss privat liegen." >&2; exit 1;; esac
stage="$(mktemp -d "$parent/.pandoki-build.XXXXXX")"
trap 'rm -rf -- "$stage"' EXIT
echo "[1/4] Laravel und Fortify installieren"
composer create-project laravel/laravel "$stage/app" '^13.0' --no-interaction --prefer-dist
cd "$stage/app"
composer require 'laravel/fortify:^1.45' --no-interaction --prefer-dist
cp -R "$here/overlay/." .
# Test DB strictly local and separate.
sed -i 's/^APP_NAME=.*/APP_NAME=Pandoki/;s/^APP_ENV=.*/APP_ENV=local/;s/^APP_DEBUG=.*/APP_DEBUG=false/;s|^APP_URL=.*|APP_URL=http://127.0.0.1:8088|;s/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/;s/^MAIL_MAILER=.*/MAIL_MAILER=log/' .env
sed -i '/^PANDOKI_REGISTRATION_OPEN=/d; /^SESSION_SECURE_COOKIE=/d' .env
printf '\nPANDOKI_REGISTRATION_OPEN=true\nSESSION_SECURE_COOKIE=false\n' >> .env
chmod 600 .env
touch database/database.sqlite
echo "[2/4] Lokale Testmigrationen und automatische Tests"
php artisan config:clear
DB_CONNECTION=sqlite DB_DATABASE="$stage/app/database/database.sqlite" php artisan migrate --force
DB_CONNECTION=sqlite DB_DATABASE=:memory: PANDOKI_REGISTRATION_OPEN=true php artisan test --filter='Pandoki(Field|Next|Tutorial|WorldDialogue|PasswordHelp)Test'
php artisan view:cache
php artisan view:clear
composer check-platform-reqs
echo "[3/4] Live-Konfiguration vorbelegen (ohne Kennwort)"
# Clear both commented and active DB keys. Do not copy any existing secrets.
sed -i -E '/^#? ?(DB_CONNECTION|DB_HOST|DB_PORT|DB_DATABASE|DB_USERNAME|DB_PASSWORD|DB_URL|PANDOKI_REGISTRATION_OPEN|PANDOKI_CHAT_FREE_TEXT|PANDOKI_CLUB_TEST_CHECKOUT|SESSION_SECURE_COOKIE|SESSION_DOMAIN)=/d' .env
sed -i 's/^APP_ENV=.*/APP_ENV=production/;s|^APP_URL=.*|APP_URL=https://pandoki.de|;s/^APP_DEBUG=.*/APP_DEBUG=false/' .env
cat >> .env <<'ENV'

DB_CONNECTION=mysql
DB_HOST=DEIN-DB-SERVER
DB_PORT=3306
DB_DATABASE=DEINE-DATENBANK
DB_USERNAME=DEIN-DB-BENUTZER
DB_PASSWORD=
SESSION_SECURE_COOKIE=true
SESSION_DOMAIN=null
PANDOKI_REGISTRATION_OPEN=false
PANDOKI_CHAT_FREE_TEXT=false
PANDOKI_CLUB_TEST_CHECKOUT=false
PANDOKI_PASSWORD_RESET_ENABLED=false
ENV
php artisan config:clear
# Do not ship test-player state or the local test database to production.
rm -f database/database.sqlite
cd "$parent"
[[ ! -e "$target" && ! -L "$target" ]] || exit 1
mv -T -- "$stage/app" "$target"
# The webspace's PHP CGI runs as the hosting account; keep private files and .env private.
chmod 700 "$target"
chmod 600 "$target/.env"
echo "[4/4] Private Live-Anwendung fertig: $target"
echo "Öffne: nano '$target/.env' (DB_PASSWORD setzen)."
echo "Danach: bash '$here/publish-live.sh' '$target'"
echo "Die aktuelle Website wurde noch NICHT verändert."
