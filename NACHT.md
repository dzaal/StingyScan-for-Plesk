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

### Stap 5 — directe review en gevraagde Juno-preview
De gebruiker vroeg expliciet “kan ik een preview zien werken hiervan op juno?”. Die nieuwe instructie geeft toestemming voor deze preview en vervangt hiervoor de eerdere nachtgrens tegen deployment/SSH. Geen toestemming afgeleid voor versie wijzigen of GitHub pushen.
- Core-rapportweergave en 18 aanvullende labels in zeven talen toegevoegd; totaal 1535 catalogusteksten.
- Administrator-only POST wordpress-review: strikt geselecteerde hosted domeinnaam, sessie vrij vóór roothelper; neutrale monitorjob, rootprivate resultaatcache 60 seconden en nonblocking reviewlock. Geen automatische antivirusopruiming, geen extra VT-request.
- Alle 123 testbestanden slagen, inclusief POST/rol/site-autorisatie, enkel-site-dispatch, UI-escaping, zeven talen, geen verzonnen malwareoordeel en private foutmeldingen.
- Preview geplaatst met vooraf gecontroleerde hashes en root-only rollbackback-ups. Eerste poging stopte vóór wijzigingen op een afwijkende niet-runtime messages.tsv; die live bron is ongemoeid gelaten. De 12 runtimebestanden en JSON-catalogi zijn gecontroleerd geplaatst. Back-ups: /root/stingyscan-sentinel-preview-20261204-101437 en /root/stingyscan-sentinel-preview-20261204-101809.
- Tijdelijke onschuldige fixtures onder private /var/lib/stingyscan bewezen uploaddetectie, 2793 officiële 6.7.1-corepaden en cachegebruik; fixtures na test verwijderd. Geen malware geplaatst.
- Echte directe review van bestaatnietland.nl: startup complete, 0 observaties; core release 7.1.5: 3337 overeenkomsten, 0 wijzigingen, 0 ontbrekend, 1 bestand boven leeslimiet; expliciet gedeeltelijke dekking. Ruwe sitespecifieke rapportage blijft buiten Git, in genegeerde testmap/serverprivate cache.
- Een detectie-only ClamAV-previewscan op bestaatnietland.nl is gestart en liep tijdens de controle nog; deze verandert geen sitebestanden. Die eerste worker startte vóór de geslaagde previewdeployment; directe review werkt daarvan onafhankelijk.
- Native Chrome geopend op Juno, maar bestaande browsersessie is verlopen. Geen credentials geraden of veiligheidswaarschuwingen omzeild. De visuele paneelcontrole vereist opnieuw inloggen. Knop: Dashboard → bestaatnietland.nl → sitepaneel → WordPress file review / WordPress-bestanden beoordelen.
- META_INF/meta.xml is niet gewijzigd. Geen push, tag of release.

### Vervolgstatus
Officiële corechecksums zijn nu wél geïmplementeerd; eerdere vermelding als vervolgwerk hierboven beschrijft de eerdere oplevering. Plugin/theme-checksums, kwetsbaarheidsfeeds, historische hashvergelijkingen en accountcron blijven buiten deze preview.
Laatste verificatie na directe-reviewtoevoeging: 123/123 tests geslaagd; drie builds en ZIP-integriteit/moduleaanwezigheid/ongewijzigde 2.25.4-versie geslaagd; controller/helper/view-lint en diffcheck schoon.

### Preview hersteld na verdwenen knop
Gebruiker meldde dat de reviewknop ontbrak. Read-only controle wees uit dat alle 12 previewbestanden weer de gewone 052afbe-release waren (nieuwe libraries afwezig). De oorzaak van die terugzetting/installatie is niet vastgesteld. Geen interfacebug aangenomen: dezelfde geteste preview opnieuw geplaatst na hashvergelijking met bekende release/previewstanden. Nieuwe rollbackback-up: /root/stingyscan-sentinel-preview-20261204-104046. Live view bevat wpReviewHTML en de knop; volledige live viewhash is gecontroleerd en de geselecteerde-site review antwoordt succesvol. Geen broncodewijziging of GitHub-push voor dit herstel. Een gewone pakketupdate kan een niet-gepubliceerde preview overschrijven.

### Ruimere limieten op verzoek
Gebruiker vroeg alle grenzen flink te verhogen. Startup/uploads: 120000 items, 512 MiB totaal, 8 MiB per bestand, diepte16,60s. Corehashing: 1 GiB totaal,64 MiB per bestand,60s. Resultaatlimiet300 en manifestvalidatie blijven behouden. Hashing streamt in 1 MiB-blokken; statische configtokenisatie blijft128KiB om geheugengebruik te begrenzen. Controller/browserreviewtimeout180s. Nieuwe regressie controleert3MiBupload en32MiBcorefile onder24MiBPHPmemory. Documentatie bijgewerkt; geen versie- of APIbudgetwijziging.
124/124 tests en alle drie builds geslaagd. Juno-preview bijgewerkt met back-up /root/stingyscan-sentinel-preview-20261204-113740. Reviewcache herkent nieuw read_policy2 zodat oude beperkte resultaten niet worden hergebruikt. Echte hercontrole bestaatnietland.nl:3338 corebestanden overeenkomend,0 afwijkend/ontbrekend/onbeschikbaar; geen core- of startupdekkingsgaten. Versie ongewijzigd,geen push.

### PNG-ruis voorkomen
Gebruiker noemde een concrete ShortpixelBackups-PNG op camilledolibeau.com. Read-only controle:1511008 bytes,2048x1280RGBA,alle CRCs correct,geen trailing bytes,zlibdata valide,een enkele <?= marker in IDAT. Dat is een vals positief van de generieke markerheuristiek. Nieuwe onafhankelijke PNG-structuurcontrole onderdrukt alleen incidentele korte markers binnen geverifieerde IDAT-ranges; volledige PHP-tags, syntaxgeldige short-echo snippets, metadata/trailercode en malformed PNGs blijven gemeld. Geen beelddecompressie in de scanner; syntaxcontrole via token_get_all(TOKEN_PARSE),nooit uitvoering. Cachebeleid3 voorkomt hergebruik van oude ruisrapporten. Geen afbeeldingen of websitecode gewijzigd.
125/125 tests en drie builds geslaagd. Juno-preview bijgewerkt met back-up /root/stingyscan-sentinel-preview-20261204-115344. Exacte genoemde PNG met gedeployde klasse opnieuw alleen-lezen gecontroleerd:reviewable_php_marker=false. Nieuwe review toont het niet meer; bestaande oude scanrapporten blijven historische resultaten tot opnieuw scannen. Geen versiewijziging of push.

### Expliciete integriteitstest microscience.nl
Op verzoek van gebruiker één onschuldige PHP-commentaarregel toegevoegd direct na de opening van wp-includes/version.php op microscience.nl. Vooraf3338/3338 corebestanden overeenkomend. Origineel plus eigenaar/mode/tijdstempels/checksums veilig geback-upt in /root/stingyscan-core-test-microscience-20261204-121008; guarded restore.py aanwezig. PHP-lint vóór atomische plaatsing slaagt. Alleen afgeleide reviewcache verouderd gezet om nieuwe controle mogelijk te maken. Echte hercontrole meldt3337 matches,1 gewijzigde corefile:wp-includes/version.php. Testregel blijft op uitdrukkelijk verzoek zichtbaar voor review; nog niet hersteld. Geen uitvoerbare logica, versiegegevens of websitefunctionaliteit gewijzigd.

## WordPress review panel, progress and safe previews
Plan: dedicated white shield panel; issue counts at row/panel/section levels; progress snapshots during read-only checks and a separate monitor task; bounded evidence-bound text/raster previews; full-file-scan integration. Validate all tests and builds before Juno preview. No release/version change.

Implemented: white WordPress shield panel; red counts on rows, groups, panel, subsections and monitor tasks; core details auto-open when changed/missing; numeric core progress and indeterminate upload discovery progress; full local scans retain core checks and safe-preview evidence, with separate monitor representation. Scan all also starts the independent WordPress task. Admin-only POST preview verifies current SHA-256, confines paths and refuses symlinks/config secrets; escaped 64 KiB text or bounded local raster data only. Seven-language labels compiled.
Validation:127/127 PHP/Node/Python test scripts pass; standard, legacy and Catalog builds all pass with version2.25.4 unchanged. Guarded Juno preview deployed13runtime/assets files, backup /root/stingyscan-sentinel-preview-20261204-125219. Live read-only microscience.nl test:3337matches,1changed,0missing,0unavailable; progress sampled0 then2425/3338; preview contains authorized harmless test comment; unlisted wp-config preview refused; no stderr. No other website file changed.
Browser layout not visually verified because the existing Juno browser session required sign-in. Tomorrow: reload extension, open microscience.nl, check white shield panel/red pills, run review and inspect Scan Monitor, Preview version.php, test Scan all and a raster finding. Test comment remains backed up and unrestored as requested. No GitHub push, tag, release or metadata change.

## Hover preview and sintonia JPG
Plan: diagnose the evidence-bound JPG failure; safely thumbnail large camera photos; replace preview buttons with hover/focus on the rightmost hash code; protect against stale asynchronous responses and keep popup reachable. Run tests/builds and update the authorized Juno preview.

Completed hover preview: rightmost SHA-256 code is the hover/focus trigger (no Preview button); delayed opening/closing keeps popup reachable, Escape/Close dismisses it, stale async responses are ignored and errors stay inside the popup. Exact sintonia.nl IMG_0579.jpg is3921383bytes/4284x5712: old2MiB/16Mpixel gate caused its error. Memory-budgeted GD thumbnail supports up to8MiB/32Mpixels, max1280pixel output and2MiB encoded output; no website image changes. All7language labels regenerated.127/127 tests and all3builds pass. Juno9-file guarded deployment backup:/root/stingyscan-sentinel-preview-20261204-130316. Exact live preview now ok:true,thumbnail:true,142823bytes,no stderr; original SHA-256 unchanged. Test tomorrow: hover/focus rightmost code, move pointer into popup, leave/Escape, repeat across findings. No version bump or GitHub push.

## Configuration and marker previews
Plan: safe redacted .user.ini preview, image/text tabs with exact marker offsets and escaped binary context; retain evidence hash guards and no website execution. Test all languages and Juno read-only examples.

Completed: review panel moved inside Check the files on the server, with combined antivirus/WordPress red count on its summary (including collapsed state; standalone review stays available without an antivirus engine). Image/Text-marker tabs show bounded escaped context and highlighted opening sequence, exact zero-based offsets, no execution. .user.ini gets an evidence-bound line-numbered summary of startup directives and script basenames; other values/comments/directories hidden. Seven-language labels compiled.127/127 tests and all3builds passed. Guarded Juno9-file deployment backup:/root/stingyscan-sentinel-preview-20261204-132554. Live sintonia.nl:.user.ini ok/redacted; IMG_0579.jpg image+marker evidence ok,one <?= at byte599283,no stderr. No website files modified,version unchanged,no push.

## Collapse vendor-review explanation
Plan: place How asking for a review works inside the existing How to clean up details, closed by default, preserving all translated copy and vendor controls. Validate existing tests/builds and Juno preview.

Completed: review-request explanation is inside How to clean up and remove VT Flag, following the cleanup steps; default remains collapsed, manual expansion survives row refresh. Existing translated copy retained; help also available for flagged extra services.127/127 tests and3builds passed. Guarded single-view Juno deployment completed. No version bump or push.

## Single WordPress report and half-width layout
Plan: remove audit/core presentation from antivirus output, keep WordPress results in their own panel; share a two-column file-check grid on desktop and one column on narrow screens. Preserve scan execution and stored evidence.

Completed: removed WordPress startup/core HTML from all antivirus result cards, preserving stored reports/scanning. Standalone WordPress panel is the first cell of the two-column desktop file-check grid, beside the other scanners; narrow screens <=900px use one column. Existing renderer checks updated to reject duplicate insertion.127/127 tests and3builds passed; guarded single-view Juno preview deployed. No version change/push.

## WordPress badge in score column
Plan: move existing WordPress notification from reputation/status column to directly below Database in score stack, using the existing review-count wrapper for right alignment.

Completed: WordPress notification now follows Database in the score-column stack; removed from left status column. Uses the same fixed-width button and vt-review-count wrapper for right-aligned red circle.127/127 tests and3builds pass. Juno preview backup:/root/stingyscan-sentinel-preview-20261204-134314. No version change/push.

## Anchored preview balloon and JPEG noise
Plan: anchor a compact balloon to the hovered filename (retain hash hover), left arrow toward source; proper accessible tabs; validate JPEG container/entropy boundaries before suppressing incidental short markers. Keep metadata/trailer/full tags and valid PHP code reviewable. Tests/builds/Juno preview.

Completed: compact filename-anchored balloon with left arrow (hash hover still supported), bounded image height, strong selected-tab styling and accessible panel/tab associations plus arrow/Home/End keyboard controls. JPEG baseline/progressive segment, quantization/Huffman and entropy boundaries inspected without decoding; incidental short markers only within entropy ranges may be suppressed. Full tags, executable-looking/padded expressions, valid short code, compiler-halt, metadata/trailers and malformed structures stay reviewable. Cache policy4 invalidates old immediate-review cache.127/127 tests and3builds passed. Guarded3-file Juno preview backup:/root/stingyscan-sentinel-preview-20261204-135752. Exact sintonia IMG_0579.jpg now reviewable_php_marker:false,original SHA256 still9e32c869f6994717e88ca479f31bd10d9825c0ec017554325173bc180ac665a6. No website file changed. Historical findings require re-scan; no version bump/push. Browser layout remains to verify in the authenticated panel.

## Plugin-data false positives and damaged PNG preview
Plan: pinned upstream SlimStat library checksums; content-validated inert Sucuri datastores; skip empty drop-ins; retain unknown/modified PHP findings. Fix incidental numeric-prefix marker noise. Damaged PNGs retain text evidence and explicit decoder warning. Tests and bounded read-only Juno verification.

Completed: pinned107 upstream Browscap PHP hashes from slimstat/browscap-db commit521ca8cfbb429716cc17b97ca883c4b81b8cb641 (archive hashed locally, never executed); require plugin context and exact file hash. Known Sucuri names require only exit(0) before inert inline data and no second PHP block. Empty dropins omitted. Recognition counts shown separately. Numeric-binary marker false positive fixed. Damaged PNG fallback preserves marker evidence and explicit warning. Seven-language labels compiled.
User additionally requested removing Line number/SHA-256 columns: both WordPress tables now only File/Review, safe preview on filename, hashes retained internally.128/128 tests and3builds pass. Juno12-file backup:/root/stingyscan-sentinel-preview-20261204-142215; final1-view backup:/root/stingyscan-sentinel-preview-20261204-142311. Live camilledolibeau.com audit drops123=>2 observations;107SlimStat+11Sucuri recognised; remaining maintenance.php and actually truncated PNG. That PNG has5marker contexts, preview_ok:true and explicit damaged/incomplete warning. Coverage still honestly reports oversized files. No website files modified, no version bump/push.

## WordPress dashboard verdict
Plan: standard Suspicious/Clean pills next to the WordPress label; incomplete checks never green. Red only for a recent non-heuristic antivirus finding matching a WordPress-review file, not merely a core mismatch. Persist review completion state for reloads.

Completed: WordPress dashboard row now has standard Suspicious/Clean/Infected pills and neutral Partial coverage/Scanning state. Counts remain right-aligned. Red requires recent completed non-heuristic/non-PUA antivirus evidence matching an unhandled review file; checksum changes alone stay yellow. Completion state persisted in compact per-site summary; old count-only caches cannot imply Clean.128/128 tests and3builds pass. Juno2-file guarded preview backup:/root/stingyscan-sentinel-preview-20261204-142620. No website mutation,version bump or push.

## Explicit WordPress-review exclusions
User explicitly requests always ignoring .user.ini and wp-content/maintenance.php. Plan: skip these paths before inspection in the WordPress heuristic review; keep other filenames and antivirus/core scanning unchanged. Bump private review-cache policy, test and deploy preview.

Completed explicit exclusions before reading/heuristic classification, irrespective of contents: basename .user.ini and exact wp-content/maintenance.php. Other Apache startup settings, drop-ins and antivirus/core paths remain unchanged. Review cache policy6 forces fresh manual review.128/128 tests and3builds pass. Juno2-file guarded preview backup:/root/stingyscan-sentinel-preview-20261204-143800. Historical reports refresh on rescan. No site-file changes/version bump/push.

## WP Toolkit MU-plugin alert exclusion
Plan: exclude exact wp-content/mu-plugins/wp-toolkit.php from the heuristic review/count as requested, preserving other MU-plugin checks and antivirus scanning. Validate and update Juno preview.

Completed exact WP Toolkit MU-plugin heuristic exclusion; other MU-plugin test fixture remains detected. Cache policy7 ensures fresh manual reviews.128/128 tests and3builds pass. Juno2-file guarded preview backup:/root/stingyscan-sentinel-preview-20261204-144533. Antivirus unchanged; historical finding disappears on rescan. No site mutation,version bump or push.

## PNG operator-prefix false positives
Read-only inspection of three francistenhove.nl PNGs: valid CRCs/structure, no trailing bytes, short markers only in IDAT; following bytes are + then0x11 or ~ then0xFD. Plan: require a plausible expression operand after unary operators rather than flagging the operator alone. Preserve executable-looking/valid PHP and malformed-container rules. No domain/path whitelist.

Completed operand-aware unary-prefix heuristic; padded PHP still retained. All128test scripts and3builds pass. Juno2-file guarded preview backup:/root/stingyscan-sentinel-preview-20261204-144943. Direct read-only installed-detector check returnsfalse for all3exact francistenhove.nl PNGs. Cache policy8 bypasses previous short-lived review cache on rescan. No image changes/domain whitelist/version bump/push.

## WordPress checks with Dashboard/CRON and consistent scan controls
Plan: persistent serial root worker for WordPress reviews, shared by explicit review, Dashboard rescan and actual nightly VT checks; account-scoped monitor discovery across reloads; real startup/core progress; consistent busy action controls for all file engines. No implicit antivirus starts.

Completed: Dashboard reanalyze and server-side manual fallback plus actual nightly VT targets enqueue read-only WordPress file/core checks. Root-private FIFO queue deduplicates active hosts, validates hosted WordPress roots, serialises jobs with worker lock, retries a pre-existing direct-review lock, bounds subprocesses and persists compact Dashboard summaries even without browser. Queue metadata/results remain account/admin scoped; monitor rediscovers running/recent jobs and survives background-tab metadata expiry via fresh result timestamps. No antivirus engines are started implicitly.
WordPress/ClamAV-Maldet/Imunify scan controls share primary action styling, disabled aria-busy state and animated spinner. WordPress monitor label explicitly says files and integrity and records actual file/core comparison counts. Dashboard database panel action moved top-right with same styling/animation. Three new messages compiled in7languages; README/privacy/core docs updated. Official core restoration was explained as possible with exact version/locale + backup but no repair action implemented or performed.
Validation:131/131 test scripts and standard/legacy/Catalog builds pass. Guarded14-file Juno preview backup:/root/stingyscan-sentinel-preview-20261204-150901. Live queue test: duplicate microscience request same job; observed microscience running/francistenhove queued, then first done/second running, then both done. CRON/manual source preserved. Persisted summaries microscience suspicious/count1 (authorised earlier harmless test comment),francistenhove clean/count0. No VirusTotal calls and no website file changes. Final view-only background-tab recovery deployed with guarded backup. Tomorrow reloadextension, Dashboard Rescan=>WPmonitor task, inspect busy controls and DBtop-right button; verify normal nightly selected targets enqueue. Full VT cron not manually triggered to avoid spending API credits. No version bump, GitHub push, tags or release.

## Explicit official WordPress core restoration and Plesk controls
Plan: administrator-only preview/confirmation with exact version+locale and selected manifest paths; private one-time preview token; TLS official archive, per-file checksums, complete original backups before any writes, no-follow anchored atomic replacement with rollback; fresh integrity job afterward. No automatic live repair testing. Also standardise file/log/database bulk action button placement/style as requested.

Implemented explicit administrator-only official core restore preview/selection with one-use scope-bound token, exact version/locale archive, checksum validation, private originals and manifest before writes, no-follow atomic replacement and guarded rollback. Fresh read-only integrity verification queued afterward. Four new test scripts cover controller permissions, UI confirmation, actual fixture restoration, concurrent edits, unsafe paths and rollback. New UI messages compiled in all seven languages. No live website restoration performed.
Plesk-style controls: database bulk TRASH/Approve, top-right file-scanner actions and access-log Scan/Rescan logs (including initial/loading/error states). Log tool page primary action is also in its header. Regression assertion ensures one rescan control before results.
Validation: all 135 test scripts pass; standard, legacy and Catalog builds pass. Version unchanged. This batch is local, not deployed or pushed. Tomorrow: inspect button alignment at narrow widths; confirm explicit repair preview on the harmless microscience core test, and review selected paths/backups before any actual restoration. Missing core directories require manual investigation/full reinstall; backup retention is administrator-managed.

## Database findings width
Bound the outer database list with fixed table layout so comment evidence cannot enlarge the entire page; findings retain their own horizontal scroll area. Database overview children can shrink and database identifiers wrap. Category counters use non-wrapping content-sized tracks (8169 no longer splits). Bulk controls can wrap. WordPress publication approval remains independent of scanner finding approval; no comments modified. All 135 test scripts pass. Visual validation on Juno remains pending; not deployed.

## Clean comments across full table
Implemented explicit Clean comments/Stop in database findings, all seven languages. Reads indexed ascending pages of 100 up to initial maximum ID, independent of 200 saved findings. Automatic policy: WordPress spam or spam wording with at least three distinct external URLs; BBCode recognised. Conservatively skips any scanner-approved comment, ordinary discussions, plugin record types, oversized rows and existing Trash. Reuses scope/config-bound one-use cleanup preview and root WordPress Trash helper with current-content/status guards and private backups. No permanent deletion or CRON cleanup. Newly scanner-approved items are rechecked before apply. Logs every page, apply backup and terminal outcome. Dedicated monitor task includes database/table and checked/trashed/skipped totals with ID-range progress. Closed browser stops future pages; in-flight batch may finish. Rescans afterward to refresh totals. Tests exercise >200 rows, prefixes, approvals, ordinary discussions, large values, BBCode and Stop/monitor/log UI. No live cleanup or deployment performed. Investigating publication approval would require actual moderation settings/history; comment count alone is not proof of compromise.
Validation complete: 136/136 test scripts pass; standard, legacy and Catalog builds pass. Local commit only; version remains 2.25.4. On Juno test a small known-spam site first, inspect monitor/log/backup and verify Trash can be restored in WordPress before running on a large site.

User explicitly requested Juno deployment: guarded 14-file installation completed, backup /root/stingyscan-sentinel-preview-20261204-155125. All installed hashes verified against tested package, seven locale JSON files parsed, Python 3.6 syntax parsed, PHP files linted by deployment script; ZipArchive available. Includes batched comment cleanup, constrained database layout, consistent Plesk controls and explicit core restoration UI. No cleanup or core restoration was invoked; no website content changed. Browser interaction still needs reload/user verification. No GitHub push/version change.

## Collapsible reputation and scanner section names
Reputation Sites now wraps the VirusTotal result and enabled Google/AVG/Avast service rows in a standard collapsed section; explicit open/close survives result rerenders. File section renamed File Scanner; database section Database Scanner. Admin accounts default closed and suspicious results no longer auto-open it; explicit user opening still works. Labels compiled in seven languages. Regression tests verify closed defaults, reputation toggle, wrapping and File Scanner heading. All136tests and3builds pass. Guarded8-file Juno preview deployed and hashes verified; backup /root/stingyscan-sentinel-preview-20261204-155735. No content scanning/cleanup started, no version change or push.

## Log scanner alert layout and review pills
Activity summary uses one-third width, full width below760px. High-activity state is red with white copy and outlined red review circle. Review categories: failed requests strictly>10 =>1; selected-period WordPress-marked spam or confirmed-online database comment alerts =>1. Both=>2; submissions alone and historical-only spam do not count. Pills shown in alert, Login activity, Spam overview and collapsed access-log summary, including immediately after fetch and rerenders. Boundary tests pass; all136test scripts and3builds pass. Single-file guarded Juno deployment/hash verified; backup /root/stingyscan-sentinel-preview-20261204-160120. No scan or content change started; version unchanged, no push.

## Site history loading and placement
History moved after admin accounts at bottom of Dashboard website panel. Opening history now fetches fresh data; concurrent loads deduplicate and result rerenders do not trigger another load. Requests abort after20s, failed/invalid responses show a translated retry explanation rather than permanent Loading; closing/reopening retries. Existing history is not overwritten on failure. Shared vtFetch accepts optional fetch options for this abort signal. Tests cover opening, concurrent callers, rerender, failure/retry, empty response and bottom placement. All137test scripts and3builds pass. Guarded8-file Juno deployment/hash verified; backup /root/stingyscan-sentinel-preview-20261204-160313. No content changes or version bump/push.

## Preserve WordPress finding disclosures during background scans
Dashboard periodic replacements reset startup findings to closed and core findings to their default. Capture live DOM open state and inner table scroll by domain+review kind before both row and whole-table replacements, then restore on the new nodes. Preserves explicit closed state too; unseen sites retain initial defaults. Tests simulate12successive replacements, independent sites/sections and user closing; all138test scripts and3builds pass. Single-file guarded Juno deployment/hash verified; backup /root/stingyscan-sentinel-preview-20261204-160858. No scan/content changes, version bump or push. User should reload once and leave findings open during background scan to visually verify.

## File preview above floating Scan Monitor
Raised body-mounted non-modal WordPress file preview z-index from10000 to2147483100, above floating monitor2147483000, preserving hover and non-modal behavior. All138test scripts and3builds pass. Single-file guarded Juno deployment/hash verified; backup /root/stingyscan-sentinel-preview-20261204-161324. First install SSH connection closed, retry succeeded. No scans/content changes/version bump/push.

## Separate column warnings and relevant cleanup controls
Removed shared activity banner above cards. Login warning now lives inside first column; comment spam has its own independent red warning in comment column. Increased padding, line-height and vertical spacing; friendlier specific guidance translated into all7languages. Comment growth without known spam uses separate non-accusatory wording. Clean comments controls hidden when no non-trashed primary-prefix comment findings; active job keeps controls visible. Tests verify warning placement and cleanup visibility, all138test scripts and3builds pass. Guarded8-file Juno deployment/hash verified; backup /root/stingyscan-sentinel-preview-20261204-161714. No scans/content changes/version bump/push.

## Historical exclusions and invisible core restore action
Verified snoeppi.nl .user.ini auto_prepend_file points to its own /var/www/vhosts/snoeppi.nl/httpdocs/wordfence-waf.php. Saved review policy5 predated existing explicit exclusions. Centralised exclusion predicate (existing user-requested .user.ini/maintenance/wp-toolkit scope unchanged) and apply it to historical status reports. Persist filtered audit/count under worker lock, rereading latest under lock; preserve timestamp and all core evidence. Core restore dialog mounted on body lacked #vt-wrap theme variables, leaving white primary text on uncoloured background; dialog now defines its own colours and explicit primary style, footer spacing/wrapping. Local tests include idempotent legacy filtering and core/timestamp preservation; all138tests and3builds pass. Guarded3-file Juno deployment backup /root/stingyscan-sentinel-preview-20261204-162146. Live read-only status confirms snoeppi startup findings empty, core onlymissing1. Explicit plan-only check offers readme.html onWordPress7.1.5; NO apply/website mutation. ClamAV column arrangement clarification pending asynchronous user answer.

## Duplicate htaccess preview, reversible preview deletion and description colour
Merged startup observations by relative path+SHA256 while preserving rule/line observations; applied to fresh and historical reports. .htaccess now supports evidence-bound redacted directive-only preview: no auth/env values, comments, rewrite data or absolute paths. UI shows all distinct rule descriptions in black; filename remains red preview link.
Added admin Delete file in preview with inline confirmation. Only reviewed conventional uploads eligible; core/startup/config protected. Existing scope/config/POST file-action path verifies saved finding+expected SHA; quarantine helper gets optional expected hash and checks bounded copied bytes + file metadata before unlinking, keeping private original and existing restore/log/history integration. Fresh review after success. No permanent-delete action added. Interface text translated7languages. Tests cover grouped rules, redacted secrets, protected paths, real hash mismatch/symlink/copy-move fixtures, explicit confirmation/UI payload. All140test scripts and3builds pass. Guarded11-file Juno preview/hash verified; backup /root/stingyscan-sentinel-preview-20261204-162744. Live read-only2repair-it.nl test: duplicate .htaccess=>1row/2observations, redacted preview ok, delete disabled. NO live file removal performed. Version unchanged/no push. ClamAV column clarification still pending.

## Flamingo form spam selection at2repair-it.nl
Read-only saved scan shows14findings:7posts and7postmeta rows, all flamingo_inbound. They were selectable only as approval findings. Added specific Flamingo type to guarded post planning/helper allowlist, clear form/metadata labels and form Trash action. Shared post:<parentID> key deduplicates selected primary/metadata findings; top/bottom bulk buttons enable and count logical submissions. Existing WordPress Trash/private backups, config/content/metadata/homepage/child protections unchanged. Tests cover button enable/count/dedup, plan and helper Trash. All140tests and3builds pass. Guarded10-file Juno install/hash verified, backup /root/stingyscan-sentinel-preview-20261204-163744; no cleanup executed. Documentation updated; no push/version bump.
