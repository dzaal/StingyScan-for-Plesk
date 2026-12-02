# Juno preview — 2 December 2026

These are historical validation notes for the Juno preview work now prepared for **GitHub release 2.24.138**. Juno received guarded incremental runtime deployments while its installed metadata remained 2.24.134. The release source is reconciled with that deployed runtime; the sections below retain their original checkpoint context. See [README](../README.md) for current user instructions, [validation history](database-scan-validation.md) for test evidence and [WORKFLOW](../WORKFLOW.md) for deployment/release checkpoints.

## Database review and cleanup

- Account-scoped live WordPress and disconnected orphan targets share the native content scanner. Disconnected targets are labelled, use an exact authorized prefix and have no public fetches, approval or cleanup controls.
- Source details show record/table/field, parent IDs, dates and WordPress state. A finding search filters displayed rows; individual labels and top/bottom Select all controls support selection. Bulk approval covers eligible current findings; bulk Trash covers comments/replies. Approved rows collapse to green summaries. Sticky actions, longer CSS-filtered excerpts and narrower source columns improve review.
- Full-value approval fingerprints support records up to 1 MiB. Changes after the first 64 KiB also invalidate approval. Content detection remains bounded to 64 KiB per field, with time limits and a 200-row display cap; counters include other matches. Incomplete reads are reported explicitly.
- Direct TRASH uses WordPress Trash and saves private backups. Metadata TRASH targets the parent post/page. There is no permanent wipe or scrolling confirmation. Settings use a separate guarded DELETE action with a full option backup; no bulk setting deletion exists. Core settings, home/posts-index pages and pages with published children remain protected.
- Trashed records are excluded. Post SMTP email archives and their metadata are excluded to avoid flagging quoted security alerts. Dedicated WAF/plugin log tables are outside the content scan's table allowlist; normal pages and security configuration remain eligible. Unicode boundaries distinguish `cialis` from `spécialisée`.

## Progress and interface behaviour

- The shared loading indicator works on direct Statistics and Tools entry as well as Dashboard startup. Database inventory loads independently of the Dashboard.
- Scan Monitor shows database and access-log tasks with stages and counters. Its button toggles the panel with an animation. Closed monitors stop rendering, their clock and child animations. Hidden tabs suspend monitor rendering. Reopening renders current task state.
- Countdown labels appear only below 1,000 seconds and update directly. Database progress updates only the slim progress line, without rebuilding the list or expanded findings each poll.
- Access-log progress reports file/byte/line totals, last-24-hour requests and failed-login signals, then firewall/mail/Wordfence/comment/WHMCS stages when available. Percentages describe stages, with actual byte progress for reading logs. Polling is account-scoped, job-matched and freshness-checked; it pauses when both views are closed or the tab is hidden. It never writes raw IPs, usernames, request URLs or log lines to the progress file.
- Both access-log gauges share front/rear hover, enlarged invisible hit areas, physical stops and a damped return. Measured values never change. The visible pointer is 1 px thicker on each side. At either endpoint the opening motion accelerates to the stop and rebounds inward; zero sweeps from full scale to zero. Deliberate section opening or a new result may animate once, while periodic refreshes remain still. Reduced-motion preferences are respected.
- Disclosure arrows rotate around the geometric centre of a 16 px square. Dashboard sections and Database scan groups/sites/details use the same icon and right/down states.

## Statistics and notifications

- The existing change chart counts infected → suspicious as an improvement. Events use the server timezone, matching daily history, so transitions after Amsterdam midnight appear on the correct date. The daily-change bars and seven-day average remain the visible model; the extra experimental score graph was removed.
- Added and removed sites are hidden together by default in the changes list. Notifications show the previous and new verdict with improvement/worsening direction.
- Exposed-comment aggregate health factors can remain in daily local history for later work. Missing database modules are checked before collecting them; unmeasured older days are not filled with invented values.

## Documentation and languages

README guidance now describes the current cleanup actions, exact limits/exclusions, orphan access, public-evidence labels, progress, monitor suspension and gauge behaviour. The obsolete whole-post confirmation instructions and duplicated appendices were removed. Privacy documentation covers local progress records and aggregate history.

The original five-language preview replaced English fallbacks in 222 existing database-related entries and added five missing interface/status messages. A later source update adds complete Italian and Turkish catalogs alongside English, Dutch, German, French and Spanish. All seven catalogs use matching keys and interpolation placeholders; provider names and technical data remain unchanged. The reviewed source is `plib/locales/messages.tsv`; `python3 tools/build-locales.py` builds the seven JSON catalogs. Generated literal inventory is in `plib/locales/source.json`. Adding the language support to source does not deploy it to Juno.

Validation includes locale selection/escaping/parity, placeholder checks, seven-language PHP rendering and JavaScript parsing, packaged language checks, the existing functional regression suite, and standard/legacy/Catalog builds. No live cleanup or approval was performed for this documentation/language update.

## Daily checks and consistent review indicators (2.24.129)

A separate Plesk task runs every five minutes to catch up live WordPress sites due for their daily check, independently of VirusTotal. It shares the manual per-site lock, skips fresh successful scans, retries failures after an hour, and stores the same approval-aware findings. Existing scheduler tasks are preserved. Dashboard badges show database status beside reputation scores; the old DB count in Why? is removed. Compact private summaries feed badges and account-filtered background jobs into the existing queue polling. Only changed badge nodes are updated; open site panels are not rebuilt for these updates. Database/file/admin section review counts share a red circle and red singular/plural label. Four corresponding messages were translated in the original five languages; the later Italian/Turkish catalogs cover them too.


## Seven-language follow-up deployed

Italian and Turkish now join English, Dutch, German, French and Spanish on Juno (1,020 strings per catalog). The language selector, locale detection and packaged inline runtime were updated and checked. The guarded deployment retains Juno metadata version **2.24.134**; no release was published. The [Database scan guide](database-scan-guide.md) includes an explicitly labelled saved Amstelglorie spam-reply capture and the Tools → Frameworks hosting application overview.


## Release 2.24.138 coverage

The release includes native database review and daily checks, independent filesystem/database application detection, Tools → Frameworks and Statistics chart interactions, scoped Plesk routing labels, public DNS/HTTP evidence, CMS activity sources and seven complete language catalogs (1,054 messages each). Wotan/Joomla failed-login views distinguish daily activity from retained history. Craft revision history is not a full audit trail; Drupal watchdog support was fixture-tested where no live Drupal configuration was present in Juno's sample. The selected Amstelglorie screenshot renders actual saved findings and is not a fresh live scan.
