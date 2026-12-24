# Pandoki – Island Life 1.0.0-beta.26.3 · Insel-Icons

50 neue handgemalte Originalsymbole; dazu neun vorhandene, passende Menüillustrationen. Die Atlanten werden für DOM und Canvas gemeinsam verwendet. Chatnachrichten und echte Unicode-Emojis bleiben unverändert. Die vier visuellen Rätselzeichen bleiben unterscheidbar. Inventar- und Charaktergrafiken bleiben erhalten.

## Vorschau

![Bedienelemente](../overlay/public/pandoki/art/ui-icons.webp)

![Materialien und Aktivitäten](../overlay/public/pandoki/art/world-icons.webp)

## Bestehende Installation

Nach Freigabe auf main: Repository außerhalb des öffentlichen Verzeichnisses abrufen; ein bereits vorhandener Clone kann per `git pull --ff-only` aktualisiert werden.

```bash
cd ~/Projekte/Pandoki
git clone https://github.com/MalerWanne/Pandoki.git Pandoki-26.3
cd Pandoki-26.3
bash update.sh ~/Projekte/Pandoki/PandokiLive-beta26-tutorial ~/public_html/pandoki.de
```

Der erste Pfad muss der tatsächlich von der Domain genutzten privaten Laravel-App entsprechen. Unterstützt werden die unveränderten Beta-26.1-/26.2-Dateien; das Skript bricht bei individuellen Anpassungen ab, legt ein privates Backup an und verifiziert öffentliche HTTPS-Dateien. Keine Migration und keine Änderung an .env oder Datenbank.

## Test

`node tools/check-icons.cjs` prüft alle in den Konfigurationsdateien definierten Symbolwerte sowie die Atlaszuordnung. Ein echter Browser- und Hetzner-Test ist weiterhin erforderlich.
