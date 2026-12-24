# Pandoki – Island Life

Eigenständiges Multiplayer-Browsergame für PHP/Laravel und MariaDB. Stand: **1.0.0-beta.26.6** (Entwicklungsvorschau).

Das Repository enthält den kumulierten projektspezifischen Quellcode, eigene Spielgrafiken, Migrationen, Feature-Tests sowie Installations- und Update-Skripte. Laravel 13 und Fortify werden bei der Installation per Composer bereitgestellt; deren Framework-Abhängigkeiten sind nicht eingecheckt.

## Repository-Struktur

- `overlay/app/` – Spiel- und Accountlogik, Moderation, Verwaltung
- `overlay/config/` – Gebiete, Shop, Quests, Club, Tutorial
- `overlay/database/migrations/` – Datenbankschema
- `overlay/resources/views/` – Portal, Spiel und Teamoberflächen
- `overlay/public/pandoki/` – Browserclient, CSS, Spielgrafiken und Icon-Atlanten
- `overlay/tests/Feature/` – Laravel-Feature-Tests
- `install-live.sh` – neue private Laravel-App installieren
- `publish-live.sh` – gesicherter Live-Wechsel für pandoki.de
- `update.sh` – gezieltes Update von Beta 26.1 bis 26.5 auf Beta 26.6

## Installation

```bash
cd ~/Projekte/Pandoki
git clone https://github.com/MalerWanne/Pandoki.git
cd Pandoki
```

- **Bestehende Beta 26.1 bis 26.5**: [Update-Anleitung](docs/Beta-26.6.md), `bash update.sh`.
- **Neuinstallation**: [Installationsanleitung](docs/Installation.md), `bash install-live.sh`.
- Das öffentliche Verzeichnis darf nur statische Assets sowie den Einstiegspunkt enthalten. Die Laravel-App, Zugangsdaten, Datenbank und Backups müssen privat außerhalb des Webroots liegen.

Der Import ist der zuletzt in ChatGPT erstellte Stand, kein Zugriff oder Abzug der laufenden Hetzner-Installation. Individuelle spätere Änderungen auf dem Webspace können abweichen. Die Feature-Tests müssen mit einer isolierten SQLite-Testdatenbank auf einem PHP-fähigen System ausgeführt werden. Kein automatischer Live-Deploy durch einen GitHub-Commit.

## Änderungen Beta 26.6 – Directional Wardrobe

- 74 individuelle Ausrüstungsgrundmodelle mit je vier separat gezeichneten Ansichten (296 im Renderer verwendete Richtungs-Sprites).
- 180 farblich variierte Kleidungsstücke, 22 Hüte, 39 individuelle tragbare Schals und die Team-Medaillenflügel nutzen die Ansichten direkt in der Spielwelt.
- Eigene Schuh-Einzelsprites pro Richtung, separate Fußanker, Rückansichten von Jacken, Taschen, Flügeln und Brillen mit passender Schichtung.
- [Alle Sprite-Atlanten, Renderprüfung und Hetzner-Update](docs/Beta-26.6.md).

## Änderungen Beta 26.5

- Gemeinsamer, poseabhängiger Ausrüstungsrenderer für Spieler, NPCs, Kleiderschrank, gespeicherte Outfits und Modeschau.
- Individuelle Fußpositionen in vier Stand- und 16 Laufposen, kleinere durchsichtige Brillen, korrekt geschichtete Taschen, Flügel, Schals, Jacken und Hüte.
- Drehbare Kleidungsvorschau, transparente WebP-Illustrationen, begrenzter Rendercache statt vollständiger Farbvarianten-Spriteblätter.
- [Grafikvorschau, technische Details und Update-Anleitung](docs/Beta-26.5.md).

## Änderungen Beta 26.4

- Individuelle handgemalte Inventar-Icons für alle 323 Katalogeinträge: 155 Grundmotive einschließlich zwölf Kleidungsmodelle in 15 Farben.
- Eigene Grafiken für alle 42 Dokis, 39 Schals, 22 Mützen, 19 Möbel, 16 Materialien, 4 Doki-Zubehörteile und Team-Medaillenflügel.
- Zuordnung über unveränderte Katalogschlüssel, gleiche Preis-/Club-/Beta- und Teamregeln. Neue Atlanten in WebP, alte Spielfiguren und Platzierungsgrafiken unverändert.
- [Grafikvorschau und Installation](docs/Beta-26.4.md).

## Änderungen Beta 26.3

- 50 neue handgemalte Icons für Chat, Werkzeuge, Ränge, Ressourcen und Aktivitäten.
- Gemeinsames Icon-System für Canvas, Spielmenüs und Portal; vorhandene neun Menüillustrationen wiederverwendet.
- [Icon-Vorschau und Update-Anleitung](docs/Beta-26.3.md).

## Änderungen Beta 26.2

- NPC-Sprechblasen, sichtbare Questziele und sechs zusätzliche Nebenquests
- Bereinigte UI und Zubehör-Freistellung, Garteninteraktionen nur im Garten
- Owner-Spielerverwaltung einschließlich eigenem Account
- Spielername-Login, Passwortanzeige, Passwort-Reset via SMTP

Produktive Reset-Mails und Echtgeldzahlungen bleiben einzurichten und zu testen. Beta 23 bleibt ausgespart.
