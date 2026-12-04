# Digizaal website manual update — 2 December 2026

Published and verified the English 2.25.0 user guide plus full Dutch, German, Spanish and French equivalents on Juno's active `/var/www/vhosts/digizaal.nl/wp2021` WordPress installation. This is separate from the older `httpdocs` installation.

## Public pages

- English: https://www.digizaal.nl/stingy-scanner/documentation/ (page 2889)
- Dutch: https://www.digizaal.nl/stingy-scanner/documentation/nl/ (2932)
- German: https://www.digizaal.nl/stingy-scanner/documentation/de/ (2933)
- Spanish: https://www.digizaal.nl/stingy-scanner/documentation/es/ (2934)
- French: https://www.digizaal.nl/stingy-scanner/documentation/fr/ (2935)

## Editorial changes

Reduced the old approximately 17,000-word guide to approximately 5,000 words of visible English prose. Retained the task workflows and moved detailed vendor contacts, registry JSON, demo-seeding and developer instructions to links. Updated obsolete 2.24.37 references, orphan database behaviour, API-key setup, interface languages and scan/cleanup explanations.

All versions cover installation/update editions, both provider keys and usage terms, Dashboard reputation/hosting evidence, delisting, access logs/CMS activity, files/cleanup/quarantine, Statistics, Tools, native Database scan, spam review, precise approval/Trash/Delete consequences, scan limits, Frameworks/hosting platforms, orphan databases, administrator changes, breach checks, Scan Monitor, settings/permissions/notifications, troubleshooting and privacy/reference.

Preserved 21 independently editable UX Builder sections and eight screenshots. Added the current Tools launcher image (media 2930; rendered from extension interface without customer data) and saved Amstelglorie database-review example (2931; explicitly labelled saved evidence). Earlier screenshots retain example captions. Translations preserve section anchors, links, screenshots, command examples and substantive instructions.

## Page-only language switching

The manual navigation links between normal WordPress child pages; no site-wide language cookie or locale change is introduced. A narrowly scoped MU helper, `wp-content/mu-plugins/digizaal-stingy-manual-languages.php`, reads the `digizaal_stingy_manual_pages` option solely to set the five pages' HTML language and alternate-language metadata. It adds no language controls to other pages. The original product page's HTML language was verified unchanged.

Future manual edits should update all five pages; the language switcher does not translate new text automatically.

## Validation and recovery

Validated translated coverage, all internal anchors, image/code/link parity and balanced builder blocks. All five rendered previews and live pages passed desktop (1280px) and mobile (390px) overflow/switcher/image checks. Verified each public response, HTML language, five switcher links, one current-language marker and six alternate links (five languages plus x-default). Inspected live desktop Database scan and mobile French screenshots.

Original English post/content/metadata, publication manifest, all five published sources and the language helper are archived in the root-only server directory `/root/digizaal-stingy-manual-20261202-213006`. No extension version change or release was made for this website-only work.

## Related Dutch news item

At the user's request, updated existing post 2853 at https://www.digizaal.nl/vt-site-scanner-voor-plesk/ to **Stingy Scanner 2.25: meer inzicht in de beveiliging van je websites**. Preserved its URL, author and original publication date; the text explicitly states the update date. Replaced obsolete VT Site Scanner scope/“never changes databases” claims and old repository URL, explained native database review, frameworks/hosting evidence, admin checks, orphan databases and explicit cleanup actions, and used current Tools image 2930 as article/featured image. Corrected “open source” to free use/publicly readable source subject to the actual license and noted separate provider terms/keys. The closing paragraph links to the Dutch manual.

Original content/post/meta and publication manifest are backed up in `/root/digizaal-stingy-news-20261202-214129`. Verified the public page returns updated title/text/image/current links and no old “never changes” claim.

## Cartoons, sticky language control and additional graphics

Follow-up correction restored all eight user-supplied cartoon images that had been omitted during the initial guide restructuring. Recovered their original media markup from the English backup and placed them at the corresponding current chapter openings in all five languages: Dashboard, reputation/delisting, access logs, files, administrator changes, breach checks, Statistics and purpose/scope. Added localized alt/ARIA descriptions; reused the actual artwork without modifying it.

Moved each manual's existing language switcher above the chapter links inside the sticky chapter menu. It remains manual-only, highlights the current language, wraps on mobile and has larger anchor scroll offsets to avoid covering headings.

At the user's explicit request for both destinations, added the Statistics screenshot (media 2901) to every manual and the two-meter access-log view (2908) plus Statistics screenshot to news post 2853. The manuals retain the meter screenshot in the access-log chapter and the native database findings screenshot in Database scan. Captions clearly distinguish the access-log meters from the native database scanner and label the older statistics/demo-data example; no new live result is claimed.

All five rendered manuals passed desktop/mobile checks with 17 images each (eight cartoons plus nine screenshots), valid language controls and non-overlapping sticky menu rows. Visually inspected the fixed language menu and mobile cartoon layout. Public responses for all five manuals and the news post were verified after publication. Six-page guarded publication checked before/after hashes and preserved titles, URLs and other metadata. Recovery archive: `/root/digizaal-stingy-illustrations-20261202-214718`.

## Transparent statistics cartoon and 20% width reduction

At the user's explicit request for delegated work, edited the original `statistics-comic.jpeg` using the built-in imagegen background-extraction tool, preserving the existing illustration/text and removing the outer pale-grey paper background. Exported a new transparent RGBA PNG; the original JPEG remains untouched in the media library. New attachment 2949: https://www.digizaal.nl/wp-content/uploads/2026/12/statistics-comic-transparent.png . The generated export is937×1679 (original768×1376), retaining the original aspect ratio with slight resampling/edge smoothing. Alpha inspection found658,593fullytransparent pixels; the board/speech-bubble faces remain near-opaque white.

Replaced only the statistics cartoon's href/image/srcset in all five manuals, retaining each localized alt/ARIA text, chapter position, other seven cartoons and sticky language menu. Dedicated scoped `.sd-statistics-cartoon` styling changes width500→400px and max-width100→80%, so the reduction is20% on narrow containers as well. Hash-guarded publication and exact saved-content checks passed; recovery archive `/root/digizaal-statistics-cartoon-20261202-220820` includes all original page data and new attachment metadata.

Live Chrome checks passed for all five languages:400px desktop width;240px inside a300px mobile content container; PNG srcset image loaded; eight cartoons and the fixed language selector retained; no horizontal overflow. Inspected desktop/mobile captures on the public pages.

## News title/images, portfolio and animated statistics follow-up

Corrected news post 2853 title to **Stingy Scanner voor Plesk**. The featured Tools image remains once; its duplicate inside the article was removed. Moved the two-meter access-log screenshot immediately after the introduction and made that image eager-loaded. Content/title recovery snapshot: `/root/digizaal-stingy-news-fix-20261202-214938`.

Created and published two native `featured_item` portfolio entries, using the existing portfolio structure/author and full-width content convention:

- Matchoice, post 2958: https://www.digizaal.nl/featured_item/matchoice/ . Dutch project text, actual public homepage/results captures (media 2950/2951), already-public question-weighting editor screenshot (2952), product/function/contact links. Demo results are explicitly labelled as including simulated answers. Capturing did not submit any quizzes or forms.
- Stingy Scanner, post 2960: https://www.digizaal.nl/featured_item/stingy-scanner/ . Dutch project text, Tools menu (2930), saved native database-review example (2931), access-log meters (2908), product/manual/news links. Exact scope and cleanup limitations remain explicit.

Both entries have three unique project images and are present in the homepage's automatically queried portfolio listing. Drafts were hash-verified before publication, and source/publication snapshots are under `/root/digizaal-portfolio-20261202-221238`.

Replaced the static Statistics image in the news article with `[stingy_statistics_demo]`, a local interactive demonstration. Files are in `wp-content/mu-plugins/digizaal-stingy-statistics.php` and `wp-content/uploads/stingy-statistics-showcase/` on the active `wp2021` installation. Assets only enqueue on singular content containing that shortcode. Fixed example data is clearly labelled; no connection to Juno, provider API request, private inventory or live-customer data is used. It animates health bars, moving-average/status lines, counters, framework donut segments and API rings as each block enters view. The framework labels support pointer/keyboard highlight with a 6px lift. No ongoing timers or animation loops remain after entrance finishes. It respects reduced motion and retains the original static screenshot if JavaScript is unavailable.

Browser checks cover offscreen initialization, actual scroll-started animations, completion/no entrance replay, corresponding label keyboard highlight, mobile overflow, reduced motion and no-JavaScript fallback. Live theme testing exposed Flatsome's generic `data-animate` opacity rules; the module now uses `data-ss-animate` attributes and asset version1.0.1. Purged only this article through `WPO_Page_Cache::delete_cache_by_url` to remove stale HTML referencing1.0.0, then checked actual panel visibility and captured live desktop/mobile screenshots. Initial installation backup: `/root/digizaal-stingy-statistics-20261202-230723`; compatibility backup: `/root/digizaal-stingy-statistics-theme-fix-20261203-001616`.

The gauge-needle animation remains a possible next step after user evaluation of the statistics demo; no claim was made that a screenshot's needles are already animated.

## Interactive statistics and viewport replay — 3 December 2026

Updated the news-only showcase assets to1.1.0 at the user's request. Each chart now replays its entrance after leaving the viewport fully and re-entering; a17% entry threshold and full-exit reset avoid jitter. Offscreen Web Animations and counter frames are cancelled with final values retained. No data fetching or provider calls were added.

Added clickable health/status-series legends with pressed/hidden states; pointer and roving-keyboard day selection with numeric readings, click/Enter pinning and Escape release; and persistent framework selection with count/percentage details. Selected frameworks take precedence over incidental pointer hover. State survives replay. New controls/data attributes remain namespaced to avoid Flatsome collisions.

Local browser checks pass for health legend toggles, real pointer readings, pin/unpin, arrow/Enter/Escape controls, repeated entrance for health bars/status lines/framework donut/API rings, cancellation when offscreen, status legend readings, framework selection, mobile width and reduced-motion interactions/final values. Repeated public checks passed all interaction/replay cases. Reduced-motion acceptance is scoped to the showcase rather than unrelated host-theme animations. Published three files with before/after hashes and backups at `/root/digizaal-stingy-statistics-interactive-20261203-003433`; purged only news2853 through WP-Optimize so its HTML references1.1.0.

## Website animation work stopped

After further feedback that the showcase interaction still did not match expectations, the owner stopped website-animation work and returned to the Plesk extension. No further gauge-animation work was performed. The legacy missing local hover3d asset was restored separately; this does not establish acceptance of the showcase.

## IP blocking documentation — 4 December 2026

Added the IP blocking chapter and its navigation link to all five existing published manuals (EN/NL/DE/ES/FR), preserving the other page content. Covers methods, availability refresh, server-wide impact, four native jails and live counts, migration versus existing totals, preserved expiry/release owner, iptables worker timing, selected log periods, strict bulk threshold, browser-tab requirement, progress and searchable managed-ban controls. Seven standalone language chapters (including IT/TR) are stored in `docs/ip-blocking/` and linked from the updated README. No full Italian/Turkish website manuals were created. Original post records are backed up in `/root/digizaal-ip-blocking-docs-20261204-012708`. Guarded WordPress updates and exact saved-content checks passed; all five public HTTP200 pages expose the new anchor, menu link and four jail names.
