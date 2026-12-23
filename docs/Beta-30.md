# Pandoki – Island Life 1.0.0-beta.30

Inkrementelles Update für Beta 26.1, 26.2, 27, 28 und 29. Keine Migrationen, keine Änderung an `.env`, Accounts oder Spielständen.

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

- **Flächiger Malstil:** Icons und Gegenstände haben keine Prägung und kaum Glanz mehr. Stattdessen warme braune Konturen, ruhige Farbflächen, ein weicher Schatten und leichte Pinselstruktur.
- **Flache Kacheln:** Auch die Felder hinter den Icons in Menüs und auf der Karte sind jetzt einfarbig.
