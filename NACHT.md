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

### Stap 3 — rapportweergave en talen
Uitklapbaar auditrapport onder bestaande bestandsscan, met aandachtspunten, regels, hashes en expliciete dekkingsgaten; geen opruimknoppen. Alle 25 nieuwe labels in zeven talen via messages.tsv en tools/build-locales.py (1517 teksten). Rapport start gesloten, tabel blijft binnen beschikbare breedte en kan horizontaal scrollen. Nieuwe Node-test controleert alle zeven talen, XSS-escaping, gedeeltelijke dekking en het ontbreken van mutatieknoppen. Alle 118 tests slagen. Aanvullende schaal-/herhaaltest en documentatie volgen in dezelfde afrondingsstap.

## Afsluiting

### Af
- Nuttigste nog ontbrekende familie van Sentinel-technieken zelfstandig geïmplementeerd: startup/persistentie-observaties en PHP in uploads/media, geïntegreerd met bestaande expliciete bestandsscans en detailresultaten.
- Nieuwe interface in alle zeven talen; vertaalbron compileert weer.
- README, WORKFLOW, privacy en begrenzingsdocumentatie bijgewerkt.
- Auditlijsten blijven buiten de dashboard-bootstrap; antivirusoordeel blijft apart.
- Tests omvatten herkenningsregels, legitieme/commentaar/uitgeschakelde instellingen, hashes, geen code-uitvoering, geheimhouding, symlinks/lussen, ontoegankelijke bestanden, byte-/diepte-/item-/resultaatlimieten, 200 herhaalde scans, zeven talen en HTML-escaping.

### Niet gedaan / bewuste afbakening
Geen volledige port van WP-Sentinel. Geen officiële core/plugin/theme-checksums, kwetsbaarheidsfeed, accountcron, automatische vervanging, nieuwe opruimacties of aangepaste WP-inhoudspaden. Een analyse zonder observaties bewijst niet dat de site schoon is. Dit is geen definitieve kwantitatieve malwaredetectietest met echte malware.

### Morgen op Juno testen (nu niet uitgevoerd)
1. Installeer later pas een beoordeelde testbuild; er is vannacht niets uitgerold.
2. Start expliciet een lokale bestandsscan op een conventionele WordPress-testsite. Open onder het scannerresultaat “WordPress startup and uploads check”.
3. Gebruik uitsluitend onschuldige fixtures: leeg test.php in uploads, een MU-testbestand en een legitieme opstartinstelling. Controleer locatie, regel, hash en neutrale reviewtekst. Verwijder eigen fixtures na de test.
4. Controleer een symlink, ontoegankelijk bestand, grote uploadboom en aangepast inhoudspad: gedeeltelijke dekking zichtbaar, geen vals schoonoordeel.
5. Refresh alleen Imunify-resultaten: geen extra audit. Test een niet-WordPress-site: geen WP-auditsectie.
6. Controleer de detailtabel op smalle schermen en in alle zeven talen; wissel/ sluit Scan Monitor en controleer de bestaande rustige achtergrondweergave.
7. Geen wijziging in VT-status, antivirusinfectieteller, websitebestanden of configuratie.

### Verificatie
Alle 119 testbestanden slagen na implementatie; bronlint, drie builds en pakketcontrole worden hieronder vastgelegd. META_INF/meta.xml blijft 2.25.4. Geen push, tags, release, deploy of SSH/SCP/rsync.

Eindcontrole: 119/119 testbestanden slagen; PHP-lint van helper, controller, view en auditmodule slaagt; git diff --check schoon. Standaard-, legacy- en catalogbuild succesvol; ZIP-integriteit, ongewijzigde versie 2.25.4, aanwezigheid auditmodule en alle zeven catalogi gecontroleerd. De ZIPs zijn lokale testpakketten, geen gepubliceerde release.

## Vervolg na “continue if stopped”
Plan vóór volgende implementatiestap: officiële WordPress-corechecksums toevoegen na expliciete lokale scans. Alleen statisch vastgestelde versie/taal naar het vaste HTTPS-endpoint api.wordpress.org; geen domeinnaam, bestanden, credentials of providertokens versturen. Versie-/taalgebonden privé-cache begrenst herhaalverzoeken. Vergelijkingen blijven los van malwareoordelen, geen automatische vervanging. Ontbrekende referentie, TLS/netwerkfouten, symlinks, lees- of budgetbeperkingen worden expliciet onvolledig. Daarna zeven talen, alle tests en drie builds. Alle nachtgrenzen blijven gelden.
Officiële referentie: https://developer.wordpress.org/cli/commands/core/verify-checksums/ beschrijft MD5-checksums per versie/locale en verificatie zonder WordPress te laden. Implementatie gebruikt geen WP-CLI of tenant-bootstrap.

### Stap 4 — officiële corevergelijking
Statische release/locale-extractie en generieke begrensde fingerprintreader toegevoegd. Officiële MD5-manifests worden alleen via vaste HTTPS-origin opgehaald, zonder redirects en met TLS-validatie, maximaal 2 MiB/6 seconden. Privé-cache: 24 uur; fout/backoff: 15 minuten; gelijktijdige refresh blokkeert niet. Roothelper roept de vergelijking alleen na een succesvolle expliciete niet-Imunify-scan aan. Vergelijking beperkt tot core; bundled wp-content wordt bewust uitgesloten. Tests coveren 2.9.2/nl_NL, wijzigingen, ontbrekende/onleesbare files, symlinks, cache, time/size-coverage en ongeldige manifestpaden. Een echte 6.7.1/en_US API-referentie lokaal gevalideerd: 2793 corebestanden; toegestane komma/@ in uitgesloten bundled-contentnamen verwerkt. Geen Juno-contact. Alle 120 testbestanden slagen.
