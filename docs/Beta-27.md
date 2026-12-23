# Pandoki – Island Life 1.0.0-beta.27

Inkrementelles Update für Beta 26.1 und 26.2. Keine Migrationen, keine Änderung an `.env`, Accounts oder Spielständen.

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

- **Spielfenster:** Die Welt füllt den Browser und folgt dem Panda. Chat, Menüleiste, Akademie, Statusmeldungen und Aufträge liegen im Fenster.
- **Chat:** eigenes Fenster mit Eingabe, Emojis und Schnellnachrichten; eingeklappt mit Zähler für neue Nachrichten.
- **Inselkarte:** alle 28 Gebiete mit Zoom, Ziehen und Infokarte. Der Panda läuft den Weg entlang. Die Karte zeigt offene Aufträge, Freunde, Minispiele, Fundorte und die Zahl der Pandas vor Ort. Gesperrte Gebiete nennen den Grund; der Server prüft jede Reise weiterhin selbst.
- **Privatsphäre:** Baumhäuser und Teammitglieder im Beobachtungsmodus zählen auf der Karte nicht mit.
- **Fehlermeldungen:** Bei Serverfehlern sehen Spieler einen verständlichen Hinweis statt technischer Details.
- **Tests:** neuer Test für die Karte. Der Reisetest läuft jetzt zu jeder Tageszeit und erwartet die tatsächlichen 22 freien Gebiete.

Die Schrift Fredoka steht unter der SIL Open Font License (`overlay/public/pandoki/fonts/FREDOKA-LICENSE.txt`).
