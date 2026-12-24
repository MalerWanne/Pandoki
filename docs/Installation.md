# Pandoki – Island Life 1.0.0-beta.26.4
## Hetzner-Webspace / https://pandoki.de

Dieses **kumulative Installationspaket** enthält den eigenen Pandoki-Spielcode, alle bisherigen
Beta-16-Inhalte sowie die neuen Island-Life-Systeme für die gewünschten Beta-17–22- und Beta-24–26-Themen. Es ist kein Panfu-Client und enthält keine Panfu-Level oder Assets.
Laravel und Fortify werden bei der Installation per Composer installiert; keine Node- oder WebSocket-Dauerprozesse notwendig.

### 1. Hochladen und entpacken (SSH)
Klone das Repository per SSH-Verbindung auf den Webspace, außerhalb des öffentlichen Ordners.
```bash
cd ~/Projekte/Pandoki
git clone https://github.com/MalerWanne/Pandoki.git
cd Pandoki
bash install-live.sh
```
Der Installer legt `~/Projekte/Pandoki/PandokiLive-beta26.4` neu an. Er ersetzt keine frühere
Anwendung, verlangt PHP 8.3+ (dein PHP 8.4.29 ist passend) mit PDO MySQL und SQLite, Composer und Internetzugang für Composer.
Er führt eine getrennte SQLite-Testmigration, PHP-Feature-Tests und Blade-Compile aus.
Er bricht bei Fehlern ab. Wenn ein Pfad bereits existiert, bitte nicht löschen – optional als
erstes Argument ein anderes privates, noch nicht existierendes Verzeichnis wählen.

### 2. Live-Zugangsdaten setzen
```bash
nano ~/Projekte/Pandoki/PandokiLive-beta26.4/.env
```
Platzhalter durch die eigenen privaten Datenbankwerte ersetzen:
```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://pandoki.de
DB_CONNECTION=mysql
DB_HOST=DEIN-DB-SERVER
DB_PORT=3306
DB_DATABASE=DEINE-DATENBANK
DB_USERNAME=DEIN-DB-BENUTZER
DB_PASSWORD=
SESSION_SECURE_COOKIE=true
PANDOKI_REGISTRATION_OPEN=false
PANDOKI_CHAT_FREE_TEXT=false
PANDOKI_CLUB_TEST_CHECKOUT=false
```
Server, Datenbankname, Benutzer und Kennwort eintragen (bei Sonderzeichen korrekt als dotenv-Wert quotieren),
niemals an Chat oder Dritte senden. Bei einer anderen Datenbank auch Host, Name, Login anpassen.

### 3. Website online verbinden
```bash
cd ~/Projekte/Pandoki/Pandoki
bash publish-live.sh
```
Der Publisher verlangt erreichbares HTTPS, prüft das Live-Schema und fragt mit `LIVE` eine Bestätigung ab.
Er sichert die DB mittels mariadb-dump/mysqldump und den bisherigen Webroot als privates Archiv,
führt ausschließlich normale additive Migrationen aus und kopiert öffentliche Assets nach
`~/public_html/pandoki.de`. Ein kleiner index.php-Bootstrap bindet die private Laravel-App ein.
Die .env, das ZIP und der Anwendungsquellcode bleiben privat.

Die Versionskennung der HTTPS-Seite und die neue JavaScript-Datei werden nach dem Wechsel abgefragt.
Bei einem fehlerhaften Live-Check werden die vorherigen öffentlichen Dateien wiederhergestellt.
Die bereits gelaufenen DB-Migrationen bleiben unverändert; eine automatische DB-Rücksicherung
wäre wegen möglicher neuer Daten nicht sicher. Backup-Pfad wird ausgegeben.

**Datenbank:** Eine leere MariaDB oder eine kompatible Laravel-/Pandoki-Datenbank mit passender
Migrationshistorie wird akzeptiert. Bei inkompatiblen Tabellen, alter Account-Migration oder
unbekannten Bestandskonten wird vor einer Veränderung abgebrochen. In diesem Fall eine separate
leere MySQL-Datenbank in Hetzner konsoleH anlegen, .env anpassen und Schritt 3 neu starten.
Vorhandene kompatible MariaDB-Accounts werden nicht gelöscht. Private lokale SQLite-Spielstände
werden jedoch nicht automatisch importiert. Durch den neuen APP_KEY können alte Sessions enden.

### 4. Owner anmelden und Beta-Zugang öffnen
```bash
cd ~/Projekte/Pandoki/PandokiLive-beta26.4
php artisan pandoki:create-founder DEIN-SPIELERNAME DEINE-ECHTE-MAILADRESSE
```
Eigene E-Mail einsetzen; das Passwort wird interaktiv ohne Anzeige abgefragt. Falls der Account
schon in dieser DB existiert, `php artisan pandoki:founder DEINE-ECHTE-MAILADRESSE` verwenden,
sofern du tatsächlich diesen Account besitzt. Als Founder auf https://pandoki.de/login anmelden.
Im Teammenü /admin/settings vor öffentlicher Beta-Registrierung optional Beta-Code festlegen.
Dann in der privaten .env `PANDOKI_REGISTRATION_OPEN=true` setzen und:
```bash
php artisan config:clear
php artisan route:clear
```
Der BETA-Code und ein BETA-Tag werden von der Serverlogik überwacht. Free-Text-Chat ist in
Produktion vorsorglich deaktiviert; Schnellnachrichten und Emojis sind verfügbar.
Club-Preise und Zugangsprüfung bleiben enthalten; ein echtes Zahlungs-Abo ist noch nicht
freigeschaltet (Test-Checkout deaktiviert; Provider-/Webhook-Test und rechtliche Prüfung
vor Bezahlbetrieb erforderlich).

### Neue Tutorial-Welt: Laternenakademie
Neue Charaktere erscheinen nicht direkt in der Hauptwelt. Sie beginnen in einer privaten
Akademie mit eigenem Hintergrund und Inselbegleiter Lumo. Sechs Schritte: Gehen, Lumo
ansprechen, Laterne entzünden, Bambusmarke sammeln, Winken und durch das Ausgangstor
reisen. Erst nach Abschluss stehen Karte, Hauptwelt und normale Inselmenüs zur Verfügung.
25 Credits und 10 XP werden einmalig serverseitig vergeben. Die sechs Schritte bleiben
bei Abmeldung gespeichert. Andere Spieler haben keinen Zutritt. Die Hauptgeschichte
beginnt weiterhin bei Miko auf der Bambuslichtung; Beta 23 bleibt unberührt.
Bestehende Charaktere werden durch die Migration nicht automatisch zurückgesetzt.
Um die Akademie mit einem vorhandenen eigenen Account gezielt zu testen:
```bash
cd ~/Projekte/Pandoki/PandokiLive-beta26.4
php artisan pandoki:tutorial DEIN-SPIELERNAME
```
Den Spielernamen anpassen und die Bestätigung lesen. Der Befehl startet nur das
Tutorial für diesen Spieler neu, ohne Inventar, Rang, Club, Credits oder
Storyfortschritt zu löschen. Bereits erhaltene Tutorialbelohnungen werden nicht erneut vergeben.

### Neue Spielmechaniken – Island Life
- 31 Gebiete (mit der privaten Tutorial-Welt), 154 konfigurierte Weltinteraktionen, 25 NPCs, 34 Story- und Nebenquests,
  24 Fundorte und 8 Minispiele. Vorhandene freie und Club-Quests bleiben bestehen.
  **Beta 23:** Keine Fortsetzung der Hauptgeschichte und keine neuen Handlungskapitel.
- 3 zusätzliche Gebiete: Festwiese, Nachtwald und Doki-Schule; 29 zusätzliche Interaktionen,
  u. a. Transport, Musik, Fahrgeschäfte, zeitlich begrenzte Lieferaufträge, Festfunde,
  Modeschau und Haustierschau. Viele dieser Interaktionen sind kurze Aktivitäten,
  keine vollständigen neuen Minispiele. Der Nachtwald ist abends/nachts zugänglich,
  der Händlerankauf von 06–23 Uhr (Zeitzone Europe/Berlin).
- 265 Katalogartikel insgesamt. Neue Accessoires mit 8 Ausrüstungsslots, Shop-Kategorien,
  Freischaltungsfiltern, Seiten, 3 freien bzw. 8 Club-Outfitplätzen. Neue Grafiken werden
  als überlagerte, teils farbvariierte 2D-Sprites gerendert, noch ohne vollständig eigene
  directional Animations-Sets. Die Vorschau zeigt Ausrüstung und separate Gegenstandsicons.
- 42 Dokis insgesamt, darunter 20 individuell illustrierte ausbrütbare Arten
  (10 Standard, 5 Club, 5 Beta). Brutzeit, Pflegewerte, Training, Zubehör,
  Stufen bei 30/80 XP (Größen- und Effektvarianten desselben Sprites).
  Tiere gehen bei Nichtnutzung nicht verloren. Der Brutstatus ist auf dem Account gespeichert.
- Vier zusätzliche Hausräume mit eigenen Hintergründen und getrennt gespeicherten
  Möbelpositionen, fünf Farbpaletten, Besuchseinstellungen und 30-Minuten-Partymodus
  mit bestätigten Freunden. Club-Sternenzimmer auf Hausstufe 3. Neue Möbelvarianten
  verwenden die vorhandenen Möbel-Sprites mit anderen Farben.
- Lieferaufträge, Verkäufer, acht Berufskategorien, 16 Materialarten und 13 Rezepte,
  wechselnde Jahresfeste inklusive fünf Sammelfunden und saisonalem Schal,
  Geschenke zwischen bestätigten Freunden und wöchentliche Spieler-/Doki-Schau mit Stimmen.
- Club-Funktionen: exklusive Kleidung, Dokis, Räume, Outfitplätze, Monatsgeschenk und
  bestehende Club-Abenteuer. Beta-Funktionen: exklusive Kleidung, Dokis, BETA-Tag und Beta-Code.
- Team-Leitstelle unter /admin/team/tools: protokollierte Verwarnungen, zeitlich begrenzte
  Weltsperre, Teleport zu Spielern in öffentlichen freien Bereichen, Beobachtungsmodus,
  globale vorbereitete Ansagen und manuelle Clubvergabe durch Founder/Admin.
  Vorhandene GM-Creditvergabe, Moderation, Player-Editor und Beta-Code bleiben erhalten.
- Responsive Oberfläche mit Touch-Steuerung, größeren Schaltflächen, neu angeordnetem
  Dock und Dialogen, mobiler Rotation und Abbruch der Möbelplatzierung.
- Kostenloses Spielen bleibt möglich. Echte Bezahlung ist weiterhin deaktiviert.
  Die Club-Pläne (5,99; 15,99; 33,99; 50,99; 69,99; 99,99 EUR) sind vorhanden.
  Manuelle Club-Freischaltung zum Testen auf dem Liveserver: /admin/team/tools. Der bisherige CLI-Testbefehl ist ausschließlich für private lokale Vorschauen vorgesehen.

### Installation: hilfreiche Details
- Kein Update durch bloßes Überschreiben des Alt-Webroots! Nutze die beiden Skripte.
- Das ZIP enthält Quellcode, eigene Grafiken, Migrationen, vorkonfiguriertes Installationsskript
  und Testcode; PHP-Abhängigkeiten werden bei der Installation per Composer geladen.
- Bei bestehendem passendem MariaDB-Schema werden gespeicherte Spielstände übernommen.
  Das Skript stoppt bei inkompatiblen Tabellen. Niemals migrate:fresh auf der Live-DB ausführen.
- Der Publisher erhält die frühere private App. Zur Wiederherstellung sind die privaten
  Backups im ausgegebenen Verzeichnis verfügbar. Vor DB-Restore Support hinzuziehen,
  weil zwischenzeitlich entstandene Daten verloren gehen können.
- Wenn das Skript beim SQLite-Test, Composer oder PHP scheitert, bitte die Ausgabe schicken.
  Nicht einfach die Tests überspringen.

### Prüfung / Grenzen
Siehe verify/RESULTS.txt. Das Paket ist ein **Beta-26.1-Preview**, kein vollständig
abgenommener Produktionsrelease. JS-Syntax, Katalog, Shell-Syntax und alte/neue
simulierte DOM/Canvas/API-Szenarien wurden lokal geprüft. PHP/Composer und ein
echter Hetzner-Webspace standen hier nicht zur Verfügung. Die neuen PHP-Feature-Tests
müssen bei der Installation erfolgreich sein, bevor das Paket live geschaltet wird.
Echte iOS-Safari-, Android-, Tablet- und Desktop-Browsertests sowie Mehrspieler-Lasttests
stehen noch aus. Responsive CSS und Touch-Steuerung wurden implementiert, aber
vollständige Gerätekompatibilität kann noch nicht zugesichert werden.
Nicht enthalten: neue Beta-23-Story, vollständige neue 3D-Animations-Sets,
vollständige Zahlungsabwicklung mit echten Beträgen und native Apps.
