# Pandoki – Island Life 1.0.0-beta.29

Inkrementelles Update für Beta 26.1, 26.2, 27 und 28. Keine Migrationen, keine Änderung an `.env`, Accounts oder Spielständen.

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

- **Ein Icon-Satz:** 98 gemalte Motive mit weichem Licht, Volumen und farbigen Konturen. Gegenstände in der Welt und Icons in den Menüs stammen aus derselben Datei `art/objects.webp`.
- **Überall eingesetzt:** untere Leiste, Kopfzeile, Chat, Inselkarte, Umgebungsliste, Inselleben, Emotes, Quests, Minispiele, Münzen.
- **Keine System-Emojis in der Oberfläche:** Icons sehen damit auf jedem Gerät gleich aus. Chattexte bleiben, wie Spieler sie schreiben.
- **Pflege:** `public/pandoki/icons.js` ordnet Symbole aus der Konfiguration den Bildern zu. `[[name]]` im Skript fordert ein Bild direkt an.
