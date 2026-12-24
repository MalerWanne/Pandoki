# Pandoki – Island Life

Eigenständiges Multiplayer-Browsergame für PHP/Laravel und MariaDB. Stand: **1.0.0-beta.32** (Entwicklungsvorschau).

Das Repository enthält den kumulierten projektspezifischen Quellcode, eigene Spielgrafiken, Migrationen, Feature-Tests sowie Installations- und Update-Skripte. Laravel 13 und Fortify werden bei der Installation per Composer bereitgestellt; deren Framework-Abhängigkeiten sind nicht eingecheckt.

## Repository-Struktur

- `overlay/app/` – Spiel- und Accountlogik, Moderation, Verwaltung
- `overlay/config/` – Gebiete, Shop, Quests, Club, Tutorial
- `overlay/database/migrations/` – Datenbankschema
- `overlay/resources/views/` – Portal, Spiel und Teamoberflächen
- `overlay/public/pandoki/` – Browserclient, CSS, sämtliche 45 Spielgrafiken und Schrift
- `overlay/tests/Feature/` – Laravel-Feature-Tests
- `install-live.sh` – neue private Laravel-App installieren
- `publish-live.sh` – gesicherter Live-Wechsel für pandoki.de
- `update.sh` – gezieltes Update von Beta 26.1 bis 31 auf Beta 32

## Installation

```bash
cd ~/Projekte/Pandoki
git clone https://github.com/MalerWanne/Pandoki.git
cd Pandoki
```

- **Bestehende Beta 26.1 bis 31**: [Update-Anleitung](docs/Beta-32.md), `bash update.sh`.
- **Neuinstallation**: [Installationsanleitung](docs/Installation.md), `bash install-live.sh`.
- Das öffentliche Verzeichnis darf nur statische Assets sowie den Einstiegspunkt enthalten. Die Laravel-App, Zugangsdaten, Datenbank und Backups müssen privat außerhalb des Webroots liegen.

Der Import ist der zuletzt in ChatGPT erstellte Stand, kein Zugriff oder Abzug der laufenden Hetzner-Installation. Individuelle spätere Änderungen auf dem Webspace können abweichen. Die Feature-Tests müssen mit einer isolierten SQLite-Testdatenbank auf einem PHP-fähigen System ausgeführt werden. Kein automatischer Live-Deploy durch einen GitHub-Commit.

## Änderungen Beta 32

- Inventar-Illustrationen aus Beta 26.4 eingebaut: 323 Einträge in Shop, Garderobe, Baumhaus, Doki-Sammlung, Werkstatt und Handel
- Die 16 Materialien stehen mit denselben Motiven auch in der Welt; abgeschnittene Randstücke in den Grafiken wieder angesetzt

## Änderungen Beta 31

- Die 50 handgemalten Insel-Icons aus Beta 26.3 sind in Welt, Karte, Menüs und Portal eingebaut
- Neue Quest-Zeichen, Knöpfe und Rang-Symbole; Branch `development` zusammengeführt

## Änderungen Beta 30

- Icons und Gegenstände flächig und handgemalt statt plastisch, passend zu den Hintergründen

## Änderungen Beta 29

- Einheitlicher, neu gemalter Icon-Satz mit 98 Motiven für Welt, Leiste, Karte, Menüs und Minispiele
- System-Emojis in der Oberfläche durch eigene Bilder ersetzt

## Änderungen Beta 28

- Über 150 Aktionen in der Welt haben einen eigenen, gemalten Gegenstand statt eines Symbols
- Wasser, Laternen, Pflanzen, Kristalle und Tiere reagieren auf Berührung
- Lichtstimmung für Tag und Nacht, eigene Atmosphäre je Gebiet
- Kino-Einblendung beim Reisen, fliegende Münzen und Level-up-Feier

## Änderungen Beta 27

- Spiel füllt das ganze Browserfenster, die Kamera folgt dem Panda
- Chat, Menüs, Aufträge und Meldungen liegen im Spielfenster, Bambus-Design
- Interaktive Inselkarte mit Zoom, Aufträgen, Freunden, Minispielen und Sperrhinweisen
- Handy-Ansicht im Hoch- und Querformat

## Änderungen Beta 26.2

- NPC-Sprechblasen, sichtbare Questziele und sechs zusätzliche Nebenquests
- Bereinigte UI und Zubehör-Freistellung, Garteninteraktionen nur im Garten
- Owner-Spielerverwaltung einschließlich eigenem Account
- Spielername-Login, Passwortanzeige, Passwort-Reset via SMTP

Produktive Reset-Mails und Echtgeldzahlungen bleiben einzurichten und zu testen. Beta 23 bleibt ausgespart.
