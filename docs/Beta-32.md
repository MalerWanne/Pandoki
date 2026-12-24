# Pandoki – Island Life 1.0.0-beta.32

Inkrementelles Update für Beta 26.1 bis 26.4 und 27 bis 31. Keine Migrationen, keine Änderung an `.env`, Accounts oder Spielständen.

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

- **Inventar-Illustrationen:** Alle 323 Einträge aus Beta 26.4 (155 Grundmotive, 180 Kleidungsfarben) in Shop, Garderobe, Baumhaus, Doki-Sammlung, Werkstatt, Handel und Geschenken. [Katalog](inventory-catalog.json), [Galerie](inventory-preview.html).
- **Welt:** Sammelstellen zeigen die gleichen 16 Materialmotive wie der Materialbeutel. Kristall, Sternquarz, Mondstein, Feder und Schnee schweben.
- **Aufgeräumt:** Abgeschnittene Randstücke, die im Nachbarfeld lagen, sitzen wieder am richtigen Motiv.
- **Unverändert:** Getragene Kleidung, platzierte Möbel und Dokis in der Welt nutzen weiter die bisherigen Welt-Sprites.
