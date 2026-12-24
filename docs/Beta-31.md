# Pandoki – Island Life 1.0.0-beta.31

Inkrementelles Update für Beta 26.1 bis 26.3 und 27 bis 30. Keine Migrationen, keine Änderung an `.env`, Accounts oder Spielständen.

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

- **Insel-Icons eingebaut:** Alle 50 Motive aus Beta 26.3 (`ui-icons.webp`, `world-icons.webp`) gehören jetzt zum gemeinsamen Satz `art/objects.webp` mit 116 Bildern. Wo es ein Motiv doppelt gab, gilt das aus 26.3.
- **In der Welt:** Kristalle, Laternen, Muscheln, Pilze, Bambus, Pakete, Türen und mehr. Amethyst und Smaragd sind Farbvarianten des Kristalls.
- **Quest-Zeichen:** Ausrufezeichen für neue Aufträge, Geschenk für abholbare Belohnungen.
- **Knöpfe:** Schließen, Senden, Quest-Pfeil und Rang-Symbole.
- **Portal:** Startseite, Anmeldung, Club und Teamseiten nutzen `icons.css` aus Beta 26.3.
