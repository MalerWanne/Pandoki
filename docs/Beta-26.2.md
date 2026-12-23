# Pandoki – Island Life 1.0.0-beta.26.2

Inkrementelles Update für die veröffentlichte Beta 26.1 (Tutorial-Welt).
Kein Neuinstallieren, keine Migrationen, keine Änderung an .env, bestehenden Spielständen oder dem Passwort eines Accounts. Der optionale bisherige Benutzername-Login-Patch ist bereits enthalten.

## Installation auf Hetzner

1. ZIP nach ~/Projekte/Pandoki hochladen (nicht in den Webroot).
2. Entpacken:
   ```bash
   cd ~/Projekte/Pandoki
   unzip Pandoki-Island-Life-1.0.0-beta.26.2.zip
   cd Pandoki-Island-Life-1.0.0-beta.26.2
   bash update.sh
   ```
3. https://pandoki.de öffnen, im Browser gegebenenfalls Strg+F5 drücken.

Das Skript prüft Version und Dateiprüfsummen, erstellt ein privates Backup, prüft PHP-Syntax,
aktualisiert App-Dateien und die drei öffentlichen Assets, leert die Laravel-Caches und
prüft die ausgelieferten HTTPS-Dateien. Bei einem Fehler wird auf die vorherigen Dateien zurückgestellt.
Bei individuell geänderten Dateien bricht es vor dem Überschreiben ab.

## Änderungen

- NPCs sprechen in einer an den Panda gebundenen Sprechblase mit Questnamen, Zielen, Belohnung und Auswahl weiterer Angebote.
- Questziele leuchten, Weltobjekte sind über klarere Aktionen statt eines anonymen Klicks bedienbar.
- Fünf neue normale und ein Club-Nebenabenteuer verwenden tatsächliche Weg-, Gedächtnis- und Schalterrätsel, gemeinsame Signale und den bestehenden Quest-Fortschritt.
- Lösungsschritte, räumliche Nähe und einmalige Questbelohnungen werden serverseitig kontrolliert.
- Pflanzbeete erscheinen nur im Garten. Der Garten ist für Hausstufe 1 zugänglich, damit die vorherige Gartenfunktion nicht verloren geht.
- Zubehör-Atlas wird beim Rendern vom hellen Hintergrund befreit. Farbstile werden korrekt auf die Accessoires angewendet.
- Zurückhaltende dunkle Spiel-UI, aufgeräumte Weltmarkierungen, responsive Sprechblasen und kompakte Werkzeugleiste.
- Owner können in /admin/players alle Accounts einschließlich des eigenen bearbeiten: Name, Credits, XP, Look, Beta-/Premium-Tag; normale Ränge. Owner-Rang bleibt nur per SSH änderbar. Club-Zahlungsdaten und Passwörter werden nicht verändert.
- Login per Spielername oder E-Mail, Passwort sichtbar/unsichtbar schalten, Registrierung und Passwort-Reset ab 8 Zeichen. SMTP-Reset ist zunächst deaktiviert.
- Beta 23 bleibt ausgespart.

## SMTP-Passwort-Reset aktivieren

In konsoleH ein eigenes Postfach anlegen, z. B. noreply@pandoki.de. SMTP-Hostname
aus den Postfach-Verbindungsdaten übernehmen. Die private Datei
~/Projekte/Pandoki/PandokiLive-beta26-tutorial/.env bearbeiten (vorhandene
Schlüssel ändern, nicht doppelt eintragen). Datenbankdaten und APP_KEY unverändert lassen.

```dotenv
APP_URL=https://pandoki.de
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=DEIN-SMTP-SERVER
MAIL_PORT=465
MAIL_USERNAME=noreply@pandoki.de
MAIL_PASSWORD="DEIN-POSTFACH-PASSWORT"
MAIL_FROM_ADDRESS=noreply@pandoki.de
MAIL_FROM_NAME="Pandoki"
PANDOKI_PASSWORD_RESET_ENABLED=false
```

MAIL_URL muss leer oder nicht gesetzt sein. Nutze das Postfach-Passwort, nicht
das Datenbankpasswort. HTTPS ist für den Passwort-Reset zwingend.
Port 465 nutzt direkt TLS; alternativ Port 587 mit MAIL_SCHEME=smtp, sofern
die installierte Symfony-Mailer-Version STARTTLS sicher erzwingt.
Siehe https://docs.hetzner.com/de/managed/email/set-up-email-account/setting-up-an-email-account/

```bash
cd ~/Projekte/Pandoki/PandokiLive-beta26-tutorial
chmod 600 .env
php artisan config:clear
php artisan pandoki:mail-test DEINE-E-MAIL-ADRESSE
```

Wenn die Testmail angekommen ist, PANDOKI_PASSWORD_RESET_ENABLED=true setzen
und erneut php artisan config:clear ausführen. Erst dann erscheint der Link
„Passwort vergessen?“ auf der Loginseite. Bestehende Passwörter werden nicht geändert.
Reset-Links sind zeitlich begrenzt und nur einmal benutzbar. Die Antwort verrät
nicht, ob ein Account existiert.

## Nach dem Update testen

1. In die Bambuslichtung gehen, Miko anklicken und eine Quest annehmen.
2. Quellstein bzw. Wasserstelle anklicken, zum Objekt gehen, Aktion im Dialog ausführen.
3. Sobald die Hauptquest „Ein winziger Bambusspross“ beendet ist, bei Miko „Die Weglichter der Lichtung“ annehmen und an der Bambuspfad-Station lösen.
4. Baumhaus → Zimmer → Garten: Beete nur im Garten.
5. Goldene oder violette Flügel anziehen und die transparenten Ränder prüfen.
6. Als Owner im Menü Verwaltung → Spielerverwaltung → Mein Account die eigenen Credits oder XP bearbeiten.
7. Mobile Ansicht testen.

## Geprüft

JS-Syntax, simulierte Client-API mit echtem Canvas, komplette Tutorial-Abfolge, NPC-Questannahme und Objektaktion, Alpha-Maskierung der goldenen Flügel, Konfigurationsreferenzen und Installationsskript.
Die Laravel-Tests im Paket sind auf dem Zielserver ausführbar, aber hier war keine PHP-Laufzeit vorhanden. Ein echter Chromium-/Mobilgeräte-Test war hier nicht möglich (Chromium-Binärdatei fehlt); kein Live-Deployment durch ChatGPT.

Gezielter Test auf dem Server **nur mit isolierter SQLite-Speicher-Datenbank**:
```bash
cd ~/Projekte/Pandoki/PandokiLive-beta26-tutorial
DB_URL= DB_CONNECTION=sqlite DB_DATABASE=:memory: APP_ENV=testing php artisan test --filter='Pandoki(WorldDialogue|PasswordHelp)Test'
```

Die Installation wurde außerdem in einer isolierten Teststruktur mit simuliertem
PHP und HTTPS geprüft: altes Login-Hotfix akzeptiert, neue Dateien veröffentlicht,
Wiederholung möglich, individuelle Änderungen erkannt, Rollback bei HTTP-Fehler.
Der Passwort-Schalter wurde in einer isolierten JavaScript-Prüfung in beide
Richtungen getestet. Live-SMTP und Laravel-Integration müssen auf Hetzner geprüft werden.
