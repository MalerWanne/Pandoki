# Pandoki – Island Life 1.0.0-beta.26.4 · Inventar-Illustrationen

**323 vorhandene Katalogeinträge, 155 handgemalte Grundmotive, acht transparente WebP-Atlanten.** Die zwölf Kleidungsmodelle verwenden jeweils 15 Farbvarianten nach der vorhandenen Spielpalette (CSS-Farbfilter, keine 180 separaten Bilddateien). Preis, Zugang, Besitz, Rezepte und Datenbank bleiben unverändert.

Der neue Icon-Registry-Layer ordnet Grafiken anhand stabiler Schlüssel zu. Die neuen Icons werden in Boutique, Garderobe, Baumhaus-Einrichtung, Doki-Sammlung und Doki-Pflege, Materialbeutel, Werkstatt, Handel, Geschenken und Sammelmarkern eingesetzt. Spielfiguren, getragene Ausrüstung und platzierte Möbel behalten ihre bestehenden Welt-Sprites. Die 26.3 UI-Icons bleiben erhalten.

## Vorschau

**Kopfbedeckungen und Team-Medaillenflügel**

![22 Kopfbedeckungen und Teamflügel](../overlay/public/pandoki/art/inventory-hats.webp)

**Schals – Standard, Fest und Abenteuer**

![Schals Teil 1](../overlay/public/pandoki/art/inventory-scarves1.webp)

**Schals – weitere Standard-, Club- und Beta-Designs**

![Schals Teil 2](../overlay/public/pandoki/art/inventory-scarves2.webp)

**Möbel und Doki-Zubehör**

![Möbel und Zubehör](../overlay/public/pandoki/art/inventory-furniture.webp)

**Materialien**

![Materialien](../overlay/public/pandoki/art/inventory-materials.webp)

**Zwölf Kleidungsgrundmodelle**

![Kleidung](../overlay/public/pandoki/art/inventory-clothes.webp)

**42 Doki-Porträts**

![Dokis 1](../overlay/public/pandoki/art/inventory-doki1.webp)

![Dokis 2](../overlay/public/pandoki/art/inventory-doki2.webp)

Die lokale [interaktive Icon-Galerie](inventory-preview.html) zeigt alle 323 Einträge einschließlich 180 Kleidungsfarben mit Suche und Zugangsfiltern. Nach dem Git-Clone die HTML-Datei im Browser öffnen.

Für die genaue Zuordnung und Freischaltungskennzeichen siehe [Katalog](inventory-catalog.json). Die leeren Randfelder der Atlanten sind nicht spielbar und haben keine Katalogschlüssel.

## Update einer bestehenden Installation

Nach Freigabe auf main: Repository außerhalb des öffentlichen Verzeichnisses abrufen; ein vorhandener Clone auf main kann per `git pull --ff-only` aktualisiert werden.

```bash
cd ~/Projekte/Pandoki
git clone https://github.com/MalerWanne/Pandoki.git Pandoki-26.4
cd Pandoki-26.4
bash update.sh ~/Projekte/Pandoki/PandokiLive-beta26-tutorial ~/public_html/pandoki.de
```

Der erste Parameter muss auf die tatsächlich aktive private Laravel-Anwendung zeigen. Beta 26.1, 26.2 und 26.3 werden unterstützt, soweit die betroffenen Dateien unverändert sind. Das Skript kontrolliert Prüfsummen, erstellt ein privates Backup und verifiziert öffentliche HTTPS-Dateien. Keine Migration und keine Änderung an .env oder Datenbank.

## Test

`node tools/check-inventory-icons.cjs` prüft 323 Katalogeinträge, 155 Motive, acht Atlanten, alle 180 Farbvarianten, vorhandene Zugangskennzeichen, DOM- und Canvas-Zuordnung. Ein echter Browser- und Hetzner-Test bleibt erforderlich.
