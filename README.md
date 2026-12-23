# Pandoki – Island Life

Eigenständiges Multiplayer-Browsergame für PHP/Laravel und MariaDB. Stand: **1.0.0-beta.26.2** (Entwicklungsvorschau).

Das Repository enthält den kumulierten projektspezifischen Quellcode, eigene Spielgrafiken, Migrationen, Feature-Tests sowie Installations- und Update-Skripte. Laravel 13 und Fortify werden bei der Installation per Composer bereitgestellt; deren Framework-Abhängigkeiten sind nicht eingecheckt.

## Repository-Struktur

- `overlay/app/` – Spiel- und Accountlogik, Moderation, Verwaltung
- `overlay/config/` – Gebiete, Shop, Quests, Club, Tutorial
- `overlay/database/migrations/` – Datenbankschema
- `overlay/resources/views/` – Portal, Spiel und Teamoberflächen
- `overlay/public/pandoki/` – Browserclient, CSS, sämtliche 33 Spielgrafiken
- `overlay/tests/Feature/` – Laravel-Feature-Tests
- `install-live.sh` – neue private Laravel-App installieren
- `publish-live.sh` – gesicherter Live-Wechsel für pandoki.de
- `update.sh` – gezieltes Update von Beta 26.1 auf Beta 26.2

## Installation

```bash
cd ~/Projekte/Pandoki
git clone https://github.com/MalerWanne/Pandoki.git
cd Pandoki
```

- **Bestehende Beta 26.1**: [Update-Anleitung](docs/Beta-26.2.md), `bash update.sh`.
- **Neuinstallation**: [Installationsanleitung](docs/Installation.md), `bash install-live.sh`.
- Das öffentliche Verzeichnis darf nur statische Assets sowie den Einstiegspunkt enthalten. Die Laravel-App, Zugangsdaten, Datenbank und Backups müssen privat außerhalb des Webroots liegen.

Der Import ist der zuletzt in ChatGPT erstellte Stand, kein Zugriff oder Abzug der laufenden Hetzner-Installation. Individuelle spätere Änderungen auf dem Webspace können abweichen. Die Feature-Tests müssen mit einer isolierten SQLite-Testdatenbank auf einem PHP-fähigen System ausgeführt werden. Kein automatischer Live-Deploy durch einen GitHub-Commit.

## Änderungen Beta 26.2

- NPC-Sprechblasen, sichtbare Questziele und sechs zusätzliche Nebenquests
- Bereinigte UI und Zubehör-Freistellung, Garteninteraktionen nur im Garten
- Owner-Spielerverwaltung einschließlich eigenem Account
- Spielername-Login, Passwortanzeige, Passwort-Reset via SMTP

Produktive Reset-Mails und Echtgeldzahlungen bleiben einzurichten und zu testen. Beta 23 bleibt ausgespart.
