# Pandoki – Island Life 1.0.0-beta.28

Inkrementelles Update für Beta 26.1, 26.2 und 27. Keine Migrationen, keine Änderung an `.env`, Accounts oder Spielständen.

## Installation auf Hetzner

```bash
cd ~/Projekte/Pandoki/Pandoki
git pull
bash update.sh
```

Ohne Angaben aktualisiert das Skript `~/Projekte/Pandoki/PandokiLive-beta26-tutorial` und `~/public_html/pandoki.de`.
Andere Pfade: `bash update.sh /pfad/zur/app /pfad/zum/webroot`.

Das Skript prüft zuerst alle Dateien und bricht bei eigenen Änderungen ab, ohne etwas zu überschreiben.
Danach legt es ein privates Backup an, aktualisiert und vergleicht die ausgelieferten Dateien.
Bei einem Fehler stellt es die vorherigen Dateien wieder her.

## Änderungen

- **Echte Gegenstände:** Jede Aktion und jede Sammelstelle hat ein gemaltes Objekt, zum Beispiel schwebende Kristalle, Truhen, Glocken, Seilbahn oder Schneepanda. Sie reagieren auf Zeigen und Antippen. Noch gesperrte Dinge sind grau.
- **Lebendige Welt:** Wasser und Blätter bewegen sich, Laternen leuchten nachts stärker, Schmetterlinge und Glühwürmchen weichen aus, Fische springen.
- **Atmosphäre:** Schnee, Blüten, Laub, Blasen oder Lichtstaub je nach Gebiet, Sonnenstrahlen am Tag, Sternschnuppen in der Nacht.
- **Belohnungen:** Münzen fliegen in die Anzeige, XP steigen auf, ein neues Level wird gefeiert.
- **Übersicht:** Namen erscheinen nur noch in der Nähe und überlappen sich nicht mehr.
- **Einstellungen:** „Lebendige Welt“ schaltet die aufwendigen Bewegungen von Wasser und Blättern aus. Auf langsamen Geräten passiert das automatisch. „Pfeiltasten“ blendet die Tasten am Handy ein; sie sind jetzt standardmäßig aus. Die Systemeinstellung für reduzierte Bewegung wird beachtet.

Alle Effekte sind reine Darstellung. Regeln, Belohnungen und Reichweiten prüft weiterhin der Server.
