# Pandoki – Island Life 1.0.0-beta.26.6 · Directional Wardrobe

Jedes vorhandene tragbare Panda-Ausrüstungsmodell erhält vier eigenständig illustrierte Ansichten: vorne, links, rechts und hinten. Der Renderer verwendet die passenden Richtungs-Sprites statt gespiegelter Inventar-Icons. Die vorhandenen acht Bewegungsrichtungen verwenden die jeweils zugehörigen vier Panda-Ansichtsreihen (vier Standposen und 16 Laufphasen). Die bestehenden 15 Farbvarianten nutzen die Farbpalette des jeweiligen Grundmodells.

## Vorschau mit dem Spielrenderer

![Vollständige Outfits über 20 Stand- und Laufposen](wardrobe-directions-preview.webp)

*Vergrößerte lokale Renderprüfung, kein Screenshot des produktiven Servers.*

## Sprite-Atlanten

Alle Atlanten sind transparent und teilen sich die gleiche Rasterlogik: ein Modell pro Zeile, vier Ansichten in der Reihenfolge **vorne / links / rechts / hinten**. Bei Rückenanbauten wird die Ausrichtung relativ zur Figur angepasst, sodass z. B. die dekorative Flügelseite von hinten sichtbar ist.

| Kategorie | Ansichten |
|---|---|
| 22 Kopfbedeckungen + Team-Medaillenflügel | [Hüte 1](../overlay/public/pandoki/art/wardrobe-hats-1.webp), [Hüte 2](../overlay/public/pandoki/art/wardrobe-hats-2.webp), [Hüte 3](../overlay/public/pandoki/art/wardrobe-hats-3.webp), [Hüte 4 und Teamflügel](../overlay/public/pandoki/art/wardrobe-hats-4.webp) |
| 39 Schals | [Schals 1](../overlay/public/pandoki/art/wardrobe-scarves-1.webp), [Schals 2](../overlay/public/pandoki/art/wardrobe-scarves-2.webp), [Schals 3](../overlay/public/pandoki/art/wardrobe-scarves-3.webp), [Schals 4](../overlay/public/pandoki/art/wardrobe-scarves-4.webp), [Schals 5](../overlay/public/pandoki/art/wardrobe-scarves-5.webp), [Schals 6](../overlay/public/pandoki/art/wardrobe-scarves-6.webp), [Schals 7](../overlay/public/pandoki/art/wardrobe-scarves-7.webp) |
| Oberteile, Hosen, Schuhe (6 Grundmodelle) | [Kleidungsatlas](../overlay/public/pandoki/art/wardrobe-clothes-1.webp), [Schuh-Einzelsprites](../overlay/public/pandoki/art/wardrobe-shoes-1.webp) |
| Brillen, Taschen, Flügel (6 Grundmodelle) | [Zubehöratlas](../overlay/public/pandoki/art/wardrobe-gear-1.webp) |

**74 Grundmodelle × 4 Ansichten = 296 im Renderer verwendete Richtungs-Sprites.** Zusätzlich enthält der kombinierte Kleidungsatlas acht Paar-Schuhansichten; für das Anziehen verwendet der Client die acht neu gezeichneten Einzelschuhe. Die Gesamtzahl der gespeicherten Atlaszellen beträgt somit 304. Alle 242 tragbaren Katalogeinträge bleiben unverändert, ebenso die Inventar-Icons, Zugangsvoraussetzungen, Preise, Ausrüstungsschlüssel und der Besitz der Spieler. Die weltlichen Doki-, Möbel- und Materialillustrationen sind nicht Bestandteil dieses Richtungsupdates.

## Technische Änderungen

- Individuelle Halsbekleidung statt reinem Farbwechsel des eingemalten Halsbands. Die ursprüngliche Schleife wird bei einem ausgerüsteten Schal durch den neuen Aufsatz ersetzt.
- Richtungsabhängige Vorder-, Seiten- und Rückseiten bei Jacken, Tuniken, Hosen, Schuhen, Brillen, Hüten, Taschen und Flügeln.
- Rucksäcke zeigen vorne die Schultergurte und hinten den Rucksack; auf der direkten Rückansicht sind nur sichtbar sinnvolle Brillenteile zu sehen.
- Schuh-Einzelsprites folgen den separaten Fußankern in sämtlichen Laufphasen.
- Alle Ansichten sind auch über die drehbare Vorschau im Kleiderschrank, gespeicherte Outfits und Modeschau erreichbar.
- Zusätzliche Atlanten werden beim Spielstart geladen; der kombinierte Look-Cache bleibt auf 72 Einträge begrenzt.

## Installation auf Hetzner

Für eine bestehende Beta 26.1 bis Beta 26.5 (unveränderte Dateien):

```bash
cd ~/Projekte/Pandoki
git clone --branch development https://github.com/MalerWanne/Pandoki.git Pandoki-26.6
cd Pandoki-26.6
bash update.sh ~/Projekte/Pandoki/PandokiLive-beta26-tutorial ~/public_html/pandoki.de
```

Der erste Parameter muss auf deine tatsächlich aktive, private Laravel-App zeigen, der zweite auf den öffentlichen Domainordner. Wenn du bereits einen Git-Clone auf `development` verwendest, genügen `git pull --ff-only origin development` und das Update-Skript.

Das Update prüft die Dateihashes, legt vor Änderungen ein privates Backup an und verifiziert alle ausgelieferten neuen WebP-Atlanten. Bei unbekannten lokalen Änderungen bricht es vor dem Überschreiben ab. Es führt keine Migration aus und ändert weder Accounts noch die Datenbank oder `.env`.

## Prüfung

```
node tools/check-icons.cjs
node tools/check-inventory-icons.cjs
node tools/check-wardrobe.cjs /tmp/directions-preview.png
```

Die dritte Prüfung benötigt `@napi-rs/canvas` auf einem Entwicklungssystem und kontrolliert 296 unterschiedliche transparente Richtungsbilder, alle 242 tragbaren Einträge in vier Ansichten, zwei vollständige Outfits über alle 20 Posen, Ausrüstungsvalidierung und die Cachegrenze. Ein realer Browser- und Hetzner-Test bleibt erforderlich.
