# Nachtwerk: aanvullende WordPress-bestandscontrole

## Opdracht en plan (voor implementatie)
De gebruiker wil de nuttigste technieken uit HarbourBob/WP-Sentinel ook in StingyScan.
1. Vergelijk README/FEATURES/PERSISTENCE en licentie met bestaande StingyScan-functies.
2. Voeg een eigen, begrensde, alleen-lezen controle toe aan expliciete lokale bestandsscans: PHP in uploads, startupbestanden en actieve PHP-startupinstellingen. Geen websitecode uitvoeren, geen automatisch herstel, geen extra providercalls.
3. Toon bevindingen als afzonderlijke aandachtspunten, met hash, regel en dekking; beïnvloed het malwareoordeel niet. Gebruik alle zeven talen.
4. Test elke stap met alle PHP-, Node- en Python-testbestanden. Commit alleen bij slagen. Bouw standaard-, legacy- en catalogeditie.

## Werkmap en grenzen
Actuele 2.25.4-bron (052afbe) opgehaald in de geïsoleerde submap nacht-stingyscan binnen de oorspronkelijke projectmap. Werkbranch: nacht/sentinel-tricks. Oude lokale wijzigingen in de bovenliggende checkout blijven onaangeroerd. Geen push, tags, release, serververbinding of metadatawijziging.
Alle tijdelijke test/buildbestanden worden via TMPDIR in .night-tmp binnen deze checkout aangemaakt.

## Onderzoek en keuzes
Bronnen: https://github.com/HarbourBob/WP-Sentinel (README.md, FEATURES.md, documentation/PERSISTENCE.txt, LICENSE; gelezen via openbare GitHub API/raw).
StingyScan heeft al database-inhoudscontrole, adminbewaking, afzonderlijke scanengines, expliciete quarantaine/herstel en sitehistorie. Aanvullende detectie van persistentie en uitvoerbare bestanden in uploads heeft direct nut zonder een nieuwe externe feed of uitvoerbare tenantcode.
Nieuwe PHP-code wordt zelfstandig geschreven; geen Sentinel-broncode gekopieerd. Integriteitscontrole tegen officiële WordPress-archieven en kwetsbaarheidsfeeds blijven apart vervolgwerk: hiervoor zijn netwerk/cache/versie/bronvertrouwen en eventueel een extra sleutel nodig.
Voorwaarde gevonden: messages.tsv bevat bestaande tabgescheiden regels terwijl build-locales.py uitsluitend pipes leest. Eerst normaliseren en aanwezige catalogusteksten behouden, zodat voorgeschreven compilatie weer werkt.

## Status
Implementatie en validatie volgen hieronder.

### Stap 1 — vertaalbouw hersteld
54 bestaande tabgescheiden regels genormaliseerd; twee dubbele sleutels samengevoegd met behoud van de actieve catalogustekst. Ontbrekende catalogussleutels teruggebracht in de bronregistry. tools/build-locales.py compileert nu 1492 gecontroleerde teksten in zeven talen. Alle 115 bestaande tests slagen vóór en na compilatie. Deze reparatie verandert geen scanfunctionaliteit.

### Stap 2 — begrensde statische controle
Eigen VtWpPersistence toegevoegd en gekoppeld na succesvolle expliciete bestandsscans. Imunify-resultaten ophalen voert geen extra audit uit. Maximaal 12000 directory-items, 16 MiB gelezen inhoud, 1 MiB per bestand, 300 observaties, diepte 8 en 8 seconden. Geen vendor/node_modules/algemene recursie: alleen conventionele startupbestanden en uploads. Symlinks worden niet gevolgd; geopende inode en pad worden gecontroleerd. Geen snippets, configuratiewaarden of wachtwoorden opgeslagen. Ontbrekende/restricted bestanden, limieten, custompaden en symlinks leveren expliciete gedeeltelijke dekking op. Nieuwe resultaten worden niet in de algemene dashboard-bootstrap geladen. Alle 117 tests slagen. Geen malwareoordeel of bestanden gewijzigd.
