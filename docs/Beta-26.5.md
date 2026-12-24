# Pandoki – Island Life 1.0.0-beta.26.5 · Fitted Wardrobe

Die Ausrüstung wird jetzt direkt an die tatsächlichen Panda-Posen angepasst. Kein neues Datenbankschema, keine Änderung an Preisen, Besitz, Team-, Beta- oder Clubrechten.

![Lokale Renderprüfung: vier Ansichten und alle Laufphasen](wardrobe-preview.webp)

*Renderprüfung mit dem tatsächlichen Canvas-Renderer, vergrößert; kein Screenshot der Live-Website.*

## Änderungen

- 22 Kopfbedeckungen: auf dem Kopf platzierte, alpha-beschnittene Illustrationen. Für Blattmütze, Sternenmütze und Mondkappe werden die vorhandenen, richtungsspezifisch gezeichneten Ansichten genutzt. Andere Hüte verwenden die jeweilige neue Inventarillustration mit perspektivischer Größenanpassung und Spiegelung.
- 180 Kleidungsvarianten: alle zwölf Grundmodelle in 15 Farben. Getrennte Anker für Körper, Beine und Füße; Oberteile und Hosen auf die Silhouette der aktuellen Pose begrenzt.
- Brillen: durchscheinende Linsen statt undurchsichtiger Inventarlinsen; bei Rückansicht ausgeblendet.
- Taschen und Flügel: passend zur Schulter beziehungsweise Hüfte, Rucksack in der Rückansicht vor dem Rücken, Flügel hinter dem Körper; Team-Medaillenflügel nutzen ihre eigene Illustration.
- 39 Schals: vorhandene anatomisch passende Halsbänder werden pro Pose in der gewählten Farbe gerendert und bleiben vor dem Jackenkragen. Die individuell gezeichneten Inventarschalformen sind nicht als eigene tragbare Sprites nachgebaut.
- Vier Standposen und 16 Laufphasen, Zuordnung aller acht Bewegungsrichtungen. Einige Kleidungsstücke verwenden perspektivische Transformationen derselben Vorlage, keine neu gezeichneten Seiten- und Rückansichten.
- Kleiderschrank, Outfit-Speicher und Modeschau teilen denselben Renderer. Die Vorschau lässt sich drehen. Der Rendercache ist auf 72 Looks begrenzt, damit Farbwechsel nicht dutzende komplette Spriteblätter im Speicher halten.

## Installation auf Hetzner

Aktueller Entwicklungsstand: Branch `development`. Das Update arbeitet mit bestehenden, unveränderten Installationen von Beta 26.1 bis Beta 26.4. Eine produktive Veröffentlichung erfolgt erst, wenn du das Update-Skript ausführst.

Wenn das Repository bereits außerhalb des öffentlichen Verzeichnisses existiert:

```bash
cd ~/Projekte/Pandoki/Pandoki
git status --short
git fetch origin
git switch development
git pull --ff-only origin development
bash update.sh ~/Projekte/Pandoki/PandokiLive-beta26-tutorial ~/public_html/pandoki.de
```

Alternativ neu klonen:

```bash
cd ~/Projekte/Pandoki
git clone --branch development https://github.com/MalerWanne/Pandoki.git Pandoki-26.5
cd Pandoki-26.5
bash update.sh ~/Projekte/Pandoki/PandokiLive-beta26-tutorial ~/public_html/pandoki.de
```

Der erste Parameter muss die wirklich aktive private Laravel-App sein. Bei lokalen Änderungen bricht das Skript ab, bevor es Dateien ersetzt. Das Skript sichert die betroffenen Dateien und verifiziert ausgelieferte HTTPS-Ressourcen. Keine Migration und keine Änderung von `.env` oder vorhandenen Accounts.

## Prüfung

- Bestehende Icon-Registry-Tests: `node tools/check-icons.cjs` und `node tools/check-inventory-icons.cjs`.
- Native Canvas-Renderprüfung (optional, Entwicklungssystem mit `@napi-rs/canvas`): `node tools/check-wardrobe.cjs /tmp/wardrobe-preview.png`.
- Die Renderprüfung vergleicht 242 tragbare Katalogeinträge mit dem Basis-Panda, testet alle 20 Posen mit zwei vollständigen Outfits, acht Bewegungsrichtungen, Rückansichtsbrillen, transparente Bildecken, fehlerhafte Ausrüstungsschlüssel und Cachegrenze.
- Ein Test in einem echten Browser auf Hetzner bleibt erforderlich; dieser GitHub-Stand veröffentlicht sich nicht automatisch.
