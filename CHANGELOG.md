# Changes

## Unreleased

- **Reputation only.** Stingy Scanner is again a reputation scanner: VirusTotal, Google Safe Browsing and AVG / Avast checks, scheduling and the queue, the Dashboard, external sites, Statistics, notifications and Tools › Vendors. The file scanners (ClamAV, Maldet, Imunify, Stingy File scanner, Heuristic Malware Detection, cache remediation), the Database scanner and orphan databases, admin-account changes, Pwned Admins, the log file scanner and IP banning, and framework detection were removed, with their settings, helpers, background tasks and documentation. RootPatrol continues these tools.
- Upgrade: the extension id `stingyscan`, the data folder, settings, API keys, results, history and the update channel are unchanged. Post-install removes the scheduled tasks of the removed tools and registers the reputation tasks again. Data the removed tools stored (for example in `/var/lib/stingyscan`) is not deleted.
- Ported from RootPatrol: the dashboard filter is called *Infected (reputation)* and explains which services count; panel notifications have a *None* style that switches a kind off, and the test button sends a test in the chosen style. Queue Management & Scan Scheduling only offers the VirusTotal check.
- Expected CRON Queue: a run that lies beyond the chosen period (for example a monthly run next week in the 24-hour view) is no longer counted in that period.

- Documentation: `WORKFLOW.md` is now a short contributor guide (layout, build, tests, releases, updates). Internal deployment notes, preview checkpoints and examples with real site names were removed from the repository; tests and examples use example domains.
- Documentation: README (what's new, Heuristic Malware Detection, official WordPress.org plugin checksums, safe previews of files and images, Queue Management & Scan Scheduling replacing *Automatic scan time*, settings search, requirements for YARA and librsvg2-tools, third-party rule licence), a new guide `docs/heuristic-malware-detection.md`, PRIVACY (plugin checksum requests, local heuristic scan, isolated image previews) and DESCRIPTION.
- Heuristic Malware Detection counts per plugin how many files differ from the official WordPress.org release (shown as "N files differ from the release: checked" in the checksum overview); the result is remembered with the scan cache. WordPress file review shows the plugin checksum totals of the last scan (plugins that match the release, plugins with changed files and how many files, plugins not on WordPress.org) with a link that opens the overview per plugin. The checksum overview keeps the version column and the status on one line; long explanations moved to a tooltip.
- Safer image previews: images are decoded in a separate short-lived process as the unprivileged user nobody, without network, extra groups, capabilities or file writing, and with time and memory limits; a crafted image that abuses a flaw in the image libraries can no longer reach the root helper. Without the server tools for that isolation no picture is shown. SVG files are shown as a picture too, when rsvg-convert (librsvg2-tools) is installed: drawn in the same isolated process from standard input (no files or addresses it refers to are loaded, no scripts run) and re-encoded like other images; the code stays available in its own tab.
- Stingy File scanner: WordPress.org plugin files that are byte-for-byte the published release (official plugin checksums) are skipped like unmodified core files; the scan result shows the same checksum overview as Heuristic Malware Detection (core and plugin files skipped, per plugin: matched, not on WordPress.org, or follows with the next scan). The checksums are fetched once per scan for both scanners. Heuristic Malware Detection: "Scan these files anyway" checks the files the last scan skipped (over the size limit or stopped at the time limit) with up to 32 MB and 120 seconds per file and a private copy of the rules without their 5 MB limit; the skipped/incomplete status and the counters are updated and later scans reuse the result while a file is unchanged.
- Database scanner: the inventory loads about twice as fast. Table sizes of all databases (1–2 s of MySQL work on every load) are now measured once per 10 minutes; the list shows at once with the last measurement and fresh sizes are filled in afterwards. The inventory request reports its timings in a Server-Timing header.
- Image previews (Stingy File scanner and Heuristic Malware Detection) go through a server-side image proxy: the pixels are decoded and a new PNG or JPEG is encoded, so the browser never receives the original bytes (metadata, appended data or embedded code are always dropped). The heuristic preview of an image opens on an Image tab, with Code / matches next to it. Heuristic Malware Detection follows Settings › Stingy File scanner › Media files (images, video and audio left out). Each site's heuristic section shows the checksum outcome: unchanged core and plugin files skipped, and per plugin whether WordPress.org checksums matched, the plugin is not on WordPress.org, or the checksums follow with the next scan.
- Heuristic Malware Detection: plugin files that are byte-for-byte the published WordPress.org release (official plugin checksums from downloads.wordpress.org, only slug and version are sent; cached 30 days, unknown plugins 7 days, at most 25 new downloads per scan) are skipped, like unmodified core files. Non-PHP files (images, text) are only checked when they contain a real PHP open tag (`<?php`, `<?=` or `<?` followed by whitespace): `<?` followed by binary bytes in compressed image data is never executed and caused false positives. New default sensitivity: Conservative (an existing saved choice is kept).
- Heuristic Malware Detection: hovering a finding row opens the file preview, like the other File Scanner findings; the preview now holds what Details showed (each rule with category, confidence, description, line locations and per-rule approval), so the Details button is gone. Unmodified official WordPress core files (official checksums) are skipped when the known-safe checksum whitelist is on: the 2023 PHP Malware Finder whitelist does not know current WordPress releases.
- Settings: a search box in the Settings header finds sections by title, text, options and aliases (for example *yara*, *quarantaine*, *api key*, *fail2ban*, *klant*); matching options are highlighted and the result count is shown; Esc clears. Sections are indented only in the one-page Index view, not in the tabbed view. Scanners: Signature sources now sit next to the signature options only (no second column for the whole page); Heuristic Malware Detection is its own section with its own icon and compact select boxes.
- Settings › **Queue Management & Scan Scheduling** (was *Automatic check (CRON job)*; Settings index entry with a calendar-clock icon, group *Scheduling*). Left: per scheduled operation (VirusTotal reputation, Stingy File scanner, Database scanner, Admin account changes, Log file scanner; only those this installation has) an on/off switch and *Every [1–24] [Hours/Days/Weeks/Months]* with its next execution; the preferred execution time with the server time zone; VirusTotal cache durations as the same number + unit selectors (1 hour to 7 days). Right: the **Expected CRON Queue** with tabs (All, VT, Malware, DB, Admin, Logs) and counters, a summary per tab (next run, expected, due now, deferred, completion when it can be calculated; for VirusTotal the API calls, daily budget, manual reservation, credits left, rate limit and a usage bar; for local scans websites, queue, worker limits and the measured average), a period (next execution, 24 hours, 7 days, 30 days), date separators and paging. It follows unsaved changes live (debounced; "Based on unsaved settings") and is calculated read-only on the server by `VtScanSchedule`, the same code the workers use: no scans, no API requests, no queue changes. Heuristic Malware Detection runs inside the Stingy File scanner and has no schedule of its own. Turning an automatic scan off never affects manual scans.
- Scheduler: hours roll from the last run; days, weeks and calendar months follow the preferred time in the server time zone (daylight saving keeps the wall-clock time, month ends clamp to the last day and keep the anchor day, leap years). The background task now runs hourly at the minute of the preferred time: housekeeping (log rotation, quarantine purge, breach checks, framework detection, Google Safe Browsing, history) once a day at that time, the VirusTotal scan when its interval is due (hour intervals spread the day's automatic budget over the day's runs), with a run lock; after downtime one catch-up run, never a backlog. The Stingy File scanner gets its own interval: the five-minute worker hands due websites to its queue (at most two waiting automatic scans per parallel scan, never a second job for a site, paused queue respected) instead of every site the nightly VirusTotal scan checked; the root helper's 24-hour CRON gate allows a quarter hour early so daily runs do not drift. Database and admin-change scans and the hourly log scan use the same intervals and on/off switches.
- Settings migration: older values stay as they are. Exact ones show as selectors (database 1440 minutes → 1 Day, 10080 → 1 Week, 360 → 6 Hours); others (for example admin changes every 45 minutes, clean cache 1.1 days, infected cache 38 minutes) show as *(legacy)* and keep working unchanged until another value is chosen. Nothing is rounded or rewritten on upgrade; saving again changes nothing. The old minute settings are kept in step for hours, days and weeks.

- Settings › Signature sources: each source is collapsed to a larger icon, its name and its age (colour dot and date). Click to see what it publishes, the advised update check, who uses it and the fix when it is old; opened sources stay open while the page is open.
- Stingy File scanner: optional **Heuristic Malware Detection** (off by default) with YARA and the PHP Malware Finder rules (LGPL-3.0, unchanged copies in `plib/resources/yara/upstream`, own rules apart in `plib/resources/yara/stingyscan`, source, version and checksums in `manifest.json`). Settings › Scanners: sensitivity Conservative / Balanced / Aggressive (individual rules under Advanced settings make a Custom profile), hidden PHP in non-PHP files, the known-safe checksum whitelist, the ignore list, maximum file size (5 MB) and time limit per file (10 s). It runs as part of each Stingy File scan of a site, on that site's files only: YARA gets private copies of the file contents and never executes anything. The rule set is compiled and test-scanned before use; a failing update keeps the previous working set. Files over the size limit or past the time limit are listed and make the result *Scan incomplete*, never clean. Without YARA the section says *Engine unavailable* (install the `yara` package). Each site's Stingy File result gets a collapsed **Heuristic Malware Detection** section (amber count of files, one per file however many rules match, also added to the File Scanner total; never counted as confirmed malware), with confidence and category filters, 10 files at first and paging for thousands, details per rule (line numbers, matched text), the safe preview with highlighted matches and match navigation, Approve (file content, or one rule) and Quarantine. Heuristic findings are never remediated automatically and do not take part in cache malware remediation.
- Settings › abuse.ch downloads: the wide feed table (scope text broken into one-letter columns, values cut off on the right) is now one card per feed: name, format and status on top, the scope as plain text, then downloaded and retained records, unique domains, IP indicators and download size as labelled values, and the checksum.
- Settings › Stingy File scanner: a compact **Resources** row with *Simultaneous site scans* and *CPU per scan* (10–100% of one core, default 100%), the same setting as the CPU slider in the Malware File Scanner, saved with Save settings and validated server-side.
- Settings › Stingy File scanner: new **Media files** option, *Do not search media files for hidden code* (off by default). With it on, the WordPress startup and uploads check skips images in uploads (jpg, png, gif, webp, ico); PHP files in uploads are always checked. Layout: the Settings tab may use up to 1440 px (was 1080 px), scan depth above a full-width limits table (no more cut-off column), options in two columns, a wider Signature sources panel with labels above values.
- WordPress startup and uploads check: the safe preview reads files up to 32 MB (was 8 MB), so large uploaded images (for example a 10 MB PNG with a PHP marker) can be previewed as a thumbnail. A bigger file now says it is too large instead of "File changed or preview unavailable".
- Dashboard: all text is 1px larger. Every px font size gets a copy scoped to the dashboard panel at load time, so other tabs keep their sizes and proportions stay the same.
- Scan Monitor: the live Avast, AVG and Google Safe Browsing checks of a site (when its dashboard panel opens, or after a rescan) appear as lines in the queue, with Listed / Clean when done. A result reused from the last 5 minutes is no new check and does not stay in the list.
- Database scan findings: **Show full content** shows the whole stored value of a finding (up to 256 KB) as plain text, read-only, for findings of the saved scan. More than one approved finding is folded into one line on opening. Web Stories (`web-story`) counts as plugin content: with the plugin inactive it is not public, **Edit in WordPress** is replaced by a note (WordPress no longer knows the post type), and such leftovers of an inactive plugin (Web Stories, bbPress forums/topics, WooCommerce, The Events Calendar, BuddyPress) get **TRASH**, checked again by the root helper (only while WordPress does not know the post type) with the usual backup.
- Log file scanner: every website can be selected (not only those with addresses to ban). **Scan logs of selected websites** scans their access logs one after another, each row has its own **Scan** button, and **BAN IP's of selected websites** bans only the selected websites that have addresses to ban (the others are skipped). The buttons in the list use Plesk's grey style.
- Database scan: an opened site no longer reloads its panel every few seconds. The open site's full result replaced its summary in the page, so every queue-status poll saw a "change" and fetched the result (and its cleanup state) again; changes are now compared with the previous server summary, and a new cleanup estimate only repaints the small chart.
- Performance: the Malware File Scanner overview refreshes every 5 s while a scan runs and every 15 s while scans only wait (was 3 s), and opening the page no longer polls every waiting site once.
- Performance: a waiting Stingy File scan is no longer polled per site (one `file-result` request per waiting site every few seconds: about 18 requests per second for 160 waiting sites, keeping Plesk's panel workers busy). The queue status, one request for all sites, starts polling a site only once its scan runs.
- Scan Monitor: an invisible, wider grab zone for resizing (8 px outside to 10 px inside each edge).
- Dashboard: a site found by its customer or reseller name (for example a reseller's name finding that reseller's site) now opens its panel; the panel row was filtered out because only the site row carries those names.
- Scan Monitor: only the first 10 waiting entries count down (the 1,000-second limit is gone; long waits read as minutes or hours), the rest show no countdown and cost no updates. A collapsed monitor can be resized in width from its left and right edge; its open height is kept.
- Scan Monitor: server scans started by a reseller or customer (Stingy File scanner, WordPress file review, VirusTotal rescans on the server) show "Started by reseller <login> (<name>)" or "Started by customer …" to the administrator, and to a reseller for their customers' scans. Your own starts and nightly CRON scans show no line.
- Scan Monitor and site panel: a Stingy File scan waiting on the server shows its place in the whole server queue, how many scans are running and an estimated start time (from the average duration of the last 40 finished scans and the number of simultaneous scans), also for resellers and customers; other customers' scans are counted but not named. A globally paused queue says so.
- VirusTotal rate limit: checking and counting a request is one locked step (`VtRateLimiter::acquire`), so the administrator, resellers sharing the key and the nightly scan can never together send a 5th request within a minute. Analysis polls and first-time URL submissions now count against the per-minute and daily limit too (they were sent uncounted).
- Documentation: README (what's new, Malware File Scanner controls, core checksums in the Stingy File scanner, Scan Monitor, Log file scanner banning, orphan analysis, a new Database cleanup section) and the database scan guide and IP-blocking guides (7 languages: background banning, no confirmation step) describe the current behaviour.
- Scan Monitor: the overall progress fill also shows while the monitor is closed and after a page reload (finished tasks still listed count as done).
- Database scan: the category table (Keywords, Scripts, Links to review, Phishing signals) is at most 400 px wide.
- Database scan: orphan databases (no website) get the same cleanup analysis as WordPress sites: donut, estimate, Cleanable column, dashboard ring and storage chart slices. Cleaning up itself stays off for them (it runs through WordPress), with an explanation; the server refuses every other cleanup stage for them.
- Malware scanner: Pause and Stop in the toolbar work on the selected websites only; Continue resumes every paused website.
- Scan Monitor: a collapse button (−/+) next to close; the progress fill follows the whole queue (a batch starts when the monitor gets busy, Clear done no longer resets it) and also fills the Scan Monitor button.
- Scan Monitor: the head shows the overall progress (done of all scans in the monitor) as a pastel blue fill across its background.
- Website names are 14px in every list (Dashboard, Malware scanner, Database, Log scanner, Pwned, Banned IPs, Vendors, Admins, Orphans, Scan Monitor).
- Malware scanner: play / pause / stop buttons per website, right before the status (play shows the scan at once) (play resumes a paused scan, stop also drops its checkpoint); Continue resumes every paused website, and starting scans from the list ends a global pause.
- Malware scanner: Scan selected / Scan all shown put every website in the Scan Monitor at once (the server requests follow in batches); malware scans use the scanner's purple in the Scan Monitor.
- Stingy File scanner: WordPress core files that match the official checksums of the installed release are skipped whatever their size (so the 12.8 MB wp-includes/js/dist/script-modules/vips/worker.min.js no longer makes a scan "Partial coverage"); a core file with a different checksum is always scanned, also above the normal read limit (up to 32 MB); no file is trusted on its name or location alone. Other files over the read limit are listed by name.
- Lists with row checkboxes (Malware scanner, Log scanner, comment findings): shift-click selects or clears the whole range since the previous click (one update and one redraw, also for hundreds of rows).
- Malware scanner: the row being scanned keeps a fixed height while it shows the current file; light grey rows with a darker hover.
- One search word across the tools and the Dashboard: switching tools keeps the word you searched, shown in red and flashing briefly; typing makes it normal again.
- How the data is stored: callouts with a short name and percentage beside the largest slices; hovering a slice or callout highlights its legend row (and the other way round).
- Database cleanup percentages (chart, Cleanable column, Dashboard) are now a share of the whole database, as in "How the data is stored"; the share of the checked WordPress content is shown as an extra line.
- Database information → How the data is stored: after the cleanup analysis, the part the current selection can remove is its own hatched slice (revisions/drafts/trash, comments/pings, metadata/caches), taken out of the slice it belongs to; legend shows the size just left of the percentage. The cleanup form slides open and closed. Shorter tool tabs (Malware scanner, Database, Vendors, Pwned, Admins, Log scanner, Banned IPs, Activity log).
- Database cleanup chart: its own sortable "Cleanable" column (40 px chart) next to Total size in the database list, and a 14 px chart on the Dashboard's Database field between the verdict and the review count.
- Database scan list: scanned sites without a cleanup analysis get one in the background when the list opens, one at a time, so every row gets its small cleanup chart.
- Database scan list: a tiny cleanup chart with the cleanable percentage under the total size of every analysed site, sortable via "Cleanable" in the column header. It follows the selection of an opened site, otherwise the default selection.
- Database cleanup: the analysis runs by itself when a site is opened (no Analyse button). The chart, an estimate per category for the current settings and the Clean up button sit on top; the settings form (what to clean up and what to keep) folds away. The spam panel below is renamed "Full spam clean up".
- Database scan → Database cleanup, directly under "Database rows checked": 19 selectable categories (old revisions with keep-newest-N and age, old auto-drafts, posts in the Trash, pending/spam/Trash comments, pingbacks, trackbacks, post/comment/user/term meta without their item, orphaned taxonomy relationships, expired site and network transients, byte-exact duplicate meta, post-bound oEmbed caches) with counts, size, a preview per category and a donut with the share of the checked data the selection can remove. Totals count overlapping rows once. Cleaning up needs a confirmation that fixes the selection; it runs as a Plesk background task in batches, rechecks every row just before WordPress deletes it (backup per batch), retries without counting twice, can be stopped and resumed, appears in the Scan Monitor and ends with a report per category. One rule set (VtDbTidy) serves analysis, preview and recheck.
- Database scan list: a sortable **Total size** column (the tables of the row's prefix, data plus indexes). The search box also filters on size: `>100mb`, `<1gb`, `>=500kb`, or just `2gb` for at least 2 GB.
- Log file scanner → Spam overview: tiles for total comments, approved, trashed and total spam. Total spam is the number of comment findings of the latest database scan (all of them, not only the 200 listed rows); it drops when findings are trashed.
- Log file scanner: a checkbox column selects websites, and "BAN IP's of selected websites" bans the addresses of all of them. Banning (also the per-site BAN button, now one click) runs on the server as a Plesk background task, one website after another, so the page no longer freezes and several sites can be queued within seconds. Every website gets its own entry in the scan monitor with progress and a Stop button; a refresh picks the jobs up again.
- Tools: the navigation between tools is a real tab bar with the same look and class (`vt-toc-tabbar`) as the Settings tabs.
- Database scan: Trash all comment findings runs on the server as a Plesk background task. It keeps going when the page is refreshed or closed; the page picks up its progress again when the site is opened, and Stop shows "Stopping…" at once and stops after the current batch. The task also appears in Plesk's own task list.
- Database scan: the notes sit in a narrow right-hand column (3/12) next to the preview controls.
- Database scan: saved excerpts keep the full 456 characters (they were cut to 300 when saved).
- Database scan: the Clean comments button is gone; Trash all comment findings and Clean form spam sit in a separate red panel "Clean up the whole database", and the list below is marked as a preview ("Findings 200 of 949") so it is clear that search and selection only apply to that preview; the preview uses the full width below the overview and database information.
- Database scan: signature types and hosts moved into a tooltip on the risk pill; the first column holds only the checkbox and the pill.
- Database scan: excerpts show twice as much text in a taller box.
- Database scan: cached embeds (`oembed_cache`) with a finding can be put in the WordPress Trash, one by one or with the selection; WordPress rebuilds them when needed.
- Database scan: the database information panel takes half the width, with the details and the storage chart side by side in two equal columns; the chart animates (ease-out, slice after slice) when it scrolls into view.
- Database scan: closing a site keeps its row under the mouse pointer.
- Database scan: content of a plugin that is no longer active (bbPress forums, WooCommerce products, The Events Calendar events) counts as not public, with the reason, and as offline in the storage chart. Leftover forum spam is no longer reported as online.

## 2.26.2 — 2026-12-05

- Database scan: hovering Other data names its parts in plain language (revisions, Flamingo contact form messages, media records and more), and tables of a second WordPress installation in the same database are grouped under its prefix.
- Database scan: the storage chart sweeps open clockwise, slice after slice; hovering a slice or its legend line moves that slice 4 px out of the ring with a small shadow.
- Database scan: in the findings list the first column is 74 px and the actions column 120 px wide (buttons stacked); Excerpt takes the remaining width.
- Database scan: the storage chart splits out Forum posts online and offline (bbPress replies, topics, forums; trash, spam and pending count as offline), Plugin data (binary tables included) and Logs & statistics (plugin log, hit and statistics tables); hovering a slice lists its largest tables or post types. The chart animates in once when a site is opened.
- Frameworks: a homepage rewrite in .htaccess (`RewriteRule ^$ /webpages/index.php`) is followed before the DirectoryIndex order, so a site whose `/` goes to its application is no longer reported as HTML because an old `index.html` is present (three Wotan sites).
- Database scan: the opened website is kept in the address (`#/tools/dbscan/<site>`), so a page refresh or the browser's back button returns to it instead of the full list.
- Database scan: "Limited scan" only for real gaps (time limit reached, a table that could not be read), with those notes inside the warning. Values over 64 KB (checked in their first 64 KB), the 200-finding cap and allowlist overrides are listed under Notes instead and no longer make a scan limited or "review".
- Database scan: Trash all comment findings also covers bbPress forum replies (stored as posts of type reply, not as comments), up to 100 per step with backup, unchanged-check and WordPress Trash; the button now also appears on forum sites. Findings of that type are labelled "Forum reply (bbPress)".
- Database scan: Clean comments and Trash all comment findings show a progress bar (how far through the comments table) with a percentage.
- Database scan: Database information has a pie chart of how the space is used: pages, posts, comments online and offline, media entries, settings & metadata, binary (BLOB) tables and other data, with size, share and number of records per part. Measured with table sizes and indexed counts (about 0.1 s on a 300 MB database); for scans with older chart data it is measured again when the site is opened.
- Frameworks: one central registry (`plib/resources/frameworks.json`, version 2) now holds, per application, the recognition rules, the logo and its source (file, upstream source, brand page, licence, colours, homepage; replaces `htdocs/images/frameworks/SOURCES.json`) and the application knowledge from the framework research: database configuration keys, users, administrators, audit tables, content and comment tables, password hashing, logs, cache folders and references. Code reads it through `VtFramework::knowledge()`.
- Frameworks: installed but not active applications are reported, e.g. a complete WordPress behind an `index.html`, or a forgotten copy in `/old/`. They are still reachable over the web and are listed as "installed, not the active website" (root) or "separate installation in /old/" (subfolder). Folders of other websites are skipped.
- Frameworks: Kirby and Statamic recognised (Statamic before the Laravel it runs on); version numbers for phpBB, MyBB, SMF, OpenCart, Matomo, Roundcube, Grav, Concrete, TYPO3, DokuWiki, MediaWiki and newer PrestaShop, and from composer.lock for package-based CMSes.
- Database scan: the search box filters again while typing (it only worked after clicking a category); the same fix for "Include orphaned".
- Database scan: "Trash all comment findings" trashes every comment the scan flags, going through the whole comments table instead of only the 200 listed, with the same allowlist, backups and WordPress Trash as Clean comments.
- Database scan: UNAPPROVE button on comments that are approved in WordPress; it takes the comment offline (Pending) without deleting it.
- Database scan: findings list has the checkbox, a risk pill (yellow Medium, red High/Urgent, grey Low/Review), signatures and hosts stacked in the first column; the Severity and Hosts columns are gone.
- Stingy File scanner: saved unfinished scans (Resume) are removed after 2 days.
- ClamAV/Maldet and Imunify findings and "Cleaned and quarantined files" are a responsive list instead of a table: long paths wrap at each folder (folders muted, file name bold), actions move below the file in narrow panels.
- WordPress review: the scan depth setting (Quick, Balanced, Thorough) now also sets its limits: 2 MB per file and 512 MB per scan, 8 MB and 2 GB, or 64 MB and 8 GB. Images above the per-file limit are checked at their first and last megabyte (where hidden PHP sits) instead of being skipped, so large photo originals no longer cause "Some files exceed the read limit".
- Folder placeholders such as "Silence is golden" index.php are never shown as findings. They are recognised by size (at most 512 bytes) and code: PHP's tokenizer must find nothing but comments, exit/die, the ABSPATH/WPINC guard or a 403/404 status. Wording alone never counts, so disguised code is still reported.
- No scan reports an empty (0-byte) file as a finding any more: ClamAV, Maldet, Imunify, the Stingy File scanner and the WordPress review (uploads and core checks) skip them; the counts follow.
- Approved findings take one line: the file name and Undo approval; size, type and description are hidden.
- WordPress file review: after the first review the button says RESCAN (light grey); findings show the file size.
- WordPress review: WPML's compiled Twig templates (wp-content/uploads/cache/wpml/twig/xx/<sha256>.php, verified in the WPML source) are removed automatically and reported in one line instead of being listed as PHP in uploads. Only exact Twig file names with WPML's Twig code and the reviewed checksum qualify; other cache folders inside uploads stay protected. The cache action setting applies (delete, quarantine or off).
- Statistics: with demo hits switched on, the demo figures only fill the days before the first real recorded day; from then on the real Stingy File Scanner hits are shown.
- Admin changes: Scan now is light grey; while it scans, a progress bar shows the overall progress (x of y) and the website being read; the icon at the top left is half the size. The Tools card follows the same progress.
- Malware File Scanner page: the logo at the top left is half the size; each website name in the list has an outline.
- Fix: Stingy File scanner findings that only matched a Maldet or ClamAV signature (for example ntunnel_mysql.php) could not be approved or previewed ("Preview unavailable"). The check now also recognises signature matches, and the preview shows the signature name with the start of the file or the matching bytes.
- Stingy File scanner findings show the file size.
- Automatic scans run at most once per 24 hours per site for each kind: VirusTotal reputation (also for infected or suspicious sites), Stingy File scanner (also after a ClamAV/Imunify scan), WordPress review and database scan (also after a failed scan; the interval setting starts at 1440 minutes). Manual scans are never held back.
- Fix: parallel VirusTotal scans overwrote each other's saved results and budget counts, so sites looked out of date again and were rescanned many times a day (digizaal.nl 13 times before noon) while the daily counter showed too few calls. The cache is now written under a lock, merged with the current file and replaced atomically.
- Tools: a new Reputation Scanner card opens the dashboard with the VirusTotal reputation of every website.
- Tools: while a tool scans, its card shows a thin overall progress bar at the bottom (Reputation Scanner, Malware File Scanner, Database scan, Log file scanner, Admin changes); hover it for "x of y done".
- Every Stingy File scanner finding now has a Quarantine button (administrator), not only whole-file malware.
- ClamAV/Maldet and Imunify findings use the same layout as the Stingy File scanner (file name, signature label, actions on the right); no sideways scrolling in the scanner panels.
- Scan-again buttons say RESCAN and are light grey; the duplicate "Scan again" link next to the result is gone.
- The hover preview of a file closes as soon as you act on the file (Approve, CLEAN, Quarantine, Clean, Restore) or when the file leaves the list.

## 2.26.1 — 2026-12-05

- Fix: the Scan Monitor showed only the first Stingy File scanner scan of a batch; it now keeps following waiting and running Stingy and WordPress review scans until the queue is empty.
- Malware File Scanner: tidier findings list (file name, a coloured description, signature and host as small labels, buttons on the right, no sideways scrolling); the Findings, Files checked and Last scan columns are spaced and right-aligned; the extra purple logo tile is removed.
- Cache malware: removed cache files are no longer listed anywhere; one line says how many were deleted or quarantined. Only files that could not be removed stay in the findings list.
- Fix: many cache files with the same signature in one scan counted as repeated returns, so automatic removal stopped after three files and a false "Recurring cache malware" warning appeared. Recurrence now counts once per scan and only across later scans.
- Fix: in Cleaned and quarantined files the description column no longer squeezes file names to one letter per line; the cache warning wraps.

## 2.26.0 — 2026-12-05

- Add the Stingy File scanner: a built-in scanner that runs with site scans without VirusTotal credits and never runs website code, with Tools → Malware File Scanner, scan depth/CPU/disk limits, approvals, and CLEAN for encoded hidden iframe injections (the original is kept in a root-only backup).
- Add Cache Malware Remediation (Settings → Stingy File scanner): confirmed malware in cache files is deleted (default), quarantined, or only reported (Off). A cache file is one in a verified plugin/framework cache or in any folder named `cache` (also caches, .cache, _cache, page-cache, page_cache); removed files are only reported and need no approval. Executable cache files are always quarantined instead of deleted; protected files, backups, upload/session/backup folders, Laravel's bootstrap/cache, tmp/temp/compiled folders and heuristic detections are left for review. The cache table shows two columns; removed files are listed on request. Applies to every file scanner, manual and scheduled. Remediated files stop counting as infected but stay on record, in the site history and in a root-only audit log. Recurring cache malware shows a warning, queues a targeted rescan and stops automatic removal after three times in seven days. See docs/cache-remediation.md.
- Stingy File scanner: detect PHP files that start with an image header (PNG, GIF, JPEG, WebP). With PHP code after the header it is the "cloaked image" backdoor (`image-cloaked-php`, confirmed, Imunify's `php.bkdr.cloaked.img` family); without code it is an image or downloaded page saved under a PHP name (`image-as-php`, for review), as left behind by abused remote-image caches. Whole-file findings get a Quarantine button. Scan caches are renewed once.
- Add `tools/make-test-samples.php`: harmless test samples for every Stingy File scanner rule plus EICAR, with a web-blocking .htaccess, and a regression test that each sample hits its rule.
- Add Maldet and ClamAV as extra signature sources for the Stingy File scanner (Settings → File scanners, off by default): known malware files by MD5/SHA-1/SHA-256 hash (Maldet md5v2/sha256v2, ClamAV *.hdb/*.hsb such as InterServer and Sanesecurity) and Maldet's byte patterns, read from the files Maldet and ClamAV already keep up to date. Like ClamAV, empty files, ClamAV's allowlist (*.fp) and retired signatures (*.ign2) never match; mail-only databases are skipped. The index is compiled once per signature update.
- Add a Signature sources column to Settings → File scanners: abuse.ch, Maldet and ClamAV with their last update, the provider's publication rhythm, the recommended update check, which scanners use them, and a green/orange/red freshness mark with how to fix stale signatures.
- Add an Ignore list (Settings → Stingy File scanner): files or folders under /var/www/vhosts that the StingyScan file scanners no longer report, with reason, date and user, search and a sortable date column. Ignored findings stay on record and stop counting at once. Imunify's own ignore list is shown read-only in the same table.
- Add Processes during malware cleanup (Settings → Stingy File scanner): before CLEAN, Quarantine or automatic cache remediation, find processes of the file owner that run the file or hold it open. Report only (default) lists them; Stop process stops at most 5 per cleanup. Web servers, shared workers, root, system and other accounts' processes are never stopped. Each process is listed in the malware history and the StingyScan log.
- Dashboard, Malware File Scanner, Log file scanner and Database scan: opening a site closes other open panels, hides the other sites and slides its panel open; closing it shows the list again without moving the clicked row.
- Database scan: sortable Last scan column; the status and framework filters are reset each time the page is opened; an empty list names the active filters and offers Clear filters.
- After a Stingy File scanner CLEAN, Imunify's stale infected entry for that file is shown as cleaned by the Stingy File scanner and no longer counts. Files a scanner finds are recorded in the site history as separate events from cleaning (once per file version, at most 30 new per scan).

## 2.25.5 — 2026-12-04

- Add an independent WordPress file review panel with a WordPress shield, startup/upload observations, official core integrity checks, coverage information and detailed progress. Dashboard rescans and nightly CRON targets queue the read-only review in a serial background worker without VirusTotal calls.
- Compare the exact detected WordPress version and locale against cached official checksums. Administrators can explicitly preview and restore selected changed or missing core files from the matching official package, with verified checksums, private original backups, atomic replacement and guarded rollback. Scans never restore files automatically.
- Add safe hover previews for reviewed files, image/text tabs and redacted PHP-startup configuration previews. Group repeated observations for the same file while preserving their rules and line numbers. Preserve open findings and table scroll positions during background refreshes, and keep previews above the floating Scan Monitor.
- Reduce incidental PHP-marker matches in compressed image data. Recognize verified SlimStat/Browscap libraries and inert Sucuri data; apply the configured startup-file exclusions to historical cached results as well as fresh reviews. Antivirus verdicts remain independent of these observations.
- Add explicit, evidence-bound removal of reviewed uploads from their preview: a confirmation moves the file into private, restorable quarantine. Changed files and protected core/startup paths are refused.
- Add Clean comments with bounded full-table batches, current-content checks, private backups, stop controls, activity logging and Scan Monitor totals. Automatic cleanup skips scanner-approved records, including approvals given between preparing and applying a batch.
- Recognize Flamingo form messages and metadata separately from WordPress comments. Enable guarded individual/bulk Trash and Clean form spam, counting each parent message once and preserving approved findings. Form cleanup covers the displayed detected findings; comment cleanup walks the comments table independently of the 200-row display cap.
- Improve database layout, identifier wrapping, neutral finding surfaces and compact search/selection controls. Widen database information and place Open in Plesk on its own line. Move Grouped/Sort controls below categories and use consistent Plesk-style busy scan and bulk-action buttons.
- Group VirusTotal, Google and AVG/Avast results under Reputation Sites. Rename File Scanner and Database Scanner sections, keep admin accounts closed initially, and move site history to the bottom with load-on-open, request deduplication, timeout and retry feedback.
- Give login activity and comment spam separate, clearly spaced warnings and review pills. Add resizable Scan Monitor edges/corners, a keyboard-accessible sizing handle, remembered browser-local geometry and viewport limits; remove its Collapse control.
- Update all seven interface languages, README, privacy notes and scanner guides. Add regression tests for previews, image false positives, core restoration, background review, comment/form cleanup, approved selections, history loading and monitor interactions.

## 2.25.4 — 2026-12-04

- Document IP blocking, native jail counts/durations, bulk workflows and managed-ban controls in the README and all seven language chapters; update the five published website manuals.

- Add duration-specific StingyScan Fail2ban jails, verified active durations and live blocked-IP counts. Preserve original expiry times when migrating existing managed blocks; improve bulk expiry handling.
- Move managed bans into Tools → Banned IP addresses with search, sortable attempts/dates and duration controls. Add configurable failed-login thresholds, selectable log periods and clearer bulk-ban progress.
- Refresh available blocking methods in Settings; hide Fail2ban controls when another method is selected and use consistent ban-button styling.
- Improve access-log scan progress and framework routing, startup responsiveness, database-name/domain search and optional orphan-database inclusion. Prefer WordPress schema signatures over generic analytics matches.
- Recognize active WordPress database configuration literals and show installed versions per database/prefix, including older nested installations, without executing website code.
- Add estimated start countdowns for queued AVG/Avast checks. Clarify Google Safe Browsing lookup scope and release the browser session while waiting for Google.
- Preserve shared API usage accounting when changing the VirusTotal key.

- Add regression coverage for configurable CRON schedules and intervals, logarithmic cache durations, next-cron forecasts, shared budgets and minute/status queue display.
- Complete the reviewed Italian/Turkish translation registry and manual language selection; recognize raw database error prefixes before formatting translated messages.
- Update configuration/reference documentation and record the multilingual website manual work.

## 2.25.3 — 2026-12-03

- The Ban button keeps showing "Banning…" until the firewall has answered (it went back to Ban after 4 seconds, and when the panel was drawn again).
- Scan Monitor: a moved monitor lies above Plesk's top bar, so it can be placed at the very top of the window and its header can always be grabbed.
- Tools → Scan log is now **Stingy Activity log**. Every access log scan is written to it: a site's scan (with its failed logins, addresses and comment posts) and each read of all access logs by the Log file scanner (hourly, or Scan now).
- New tool: **Log file scanner** (Tools). Every website with its failed logins, comment posts and attacking addresses of the past 24 hours, from all access logs in one pass (refreshed every hour, or with Scan now). Click a website for the same access log scan as in its dashboard panel, with the Ban buttons. Websites with possible botnet activity are marked and counted on the card.
- Dashboard: the Imunify count button is gone from the URL list; Imunify results stay in the site's panel.
- Fixed: the IP blocking method and ban length were not saved (the setting always fell back to 1 week).
- Banned addresses shows the country (flag and name) under each address, and every website the address tried to log in on, with the number of attempts. The 5-minute task reads the websites from the access logs: new bans at once, bans of the past week again once a day. The country is looked up once and kept with the ban.
- Settings → IP blocking is now its own section in the Settings index, with three parts: **Method and ban length**, **Blocking methods explained** and **Banned addresses**.
- Ban length for every method: 1 day, 1 week, 30 days or permanent (until you unban it). Fail2ban uses Plesk's jails (plesk-one-week-ban for a week, plesk-permanent-ban for 30 days and permanent); every other limited ban is lifted by the 5-minute task when its time is up.
- Blocking methods explained: per method (Imunify360, Fail2ban, CSF, firewalld, Plesk Firewall, iptables) whether this server has it and why not, how it blocks, how long a ban lasts, and whether it survives a reboot (iptables does not: its rules are put back within 5 minutes).
- Banned addresses: every ban made with the Ban button, with method, jail, when and by whom, when it ends, and Unban.
- Wider method and length selectors.
- Includes the scan intervals, cache and cron forecast settings deployed to the test server on 3 December.

## 2.25.0 — 2026-12-02

- Fix API-key setup prompts when keys are already saved: show rejected VirusTotal keys separately from missing-key onboarding and clear stale warnings when settings cannot be loaded. Preserve saved credentials.
- Restore Tools → Orphan Databases as a full-width operational table with size, table counts, content scan, backup and Plesk controls. Remove the duplicate database application search/list.
- Show only verified unused databases in the orphan list, excluding databases referenced by server-wide WordPress/CMS configurations or framework associations, and old prefixes within connected databases. Do not label unverified usage as unused. Count distinct unused databases.
- Widen the domain and database-name columns; show each WordPress installation’s table prefix, including separate installations sharing a database. Search stored WordPress site titles and home URLs as well as domains, database names, prefixes and subscriptions. Read only bounded siteurl/home/blogname values and refresh older inventory caches.
- Explain the sensitive data and old unencrypted passwords that unused databases may retain, translated into all seven supported languages.
- Place Statistics before Tools in the main menu. Align Dashboard VirusTotal and Database status dots using equal fixed-width labels.


## 2.24.76 — 2026-12-02

Publishes the server-tested database scanner, framework detection and interface improvements through the normal GitHub updater. This includes the preview work since the previous public release, 2.24.75.

- Add native WordPress database review for injected content, suspicious links, spam comments and supported forum replies. Show record/table/field, timestamps, publication/moderation state and bounded public exposure evidence; filter findings, select individual/all matching records, approve exact findings and use guarded Trash with private backups. Settings use a separate protected DELETE action. Clearly label incomplete scans and disconnected, read-only orphan targets.
- Schedule live WordPress database checks daily and show their independent status beside VirusTotal. Display scan stages in Scan Monitor; suspend closed-monitor rendering and avoid rebuilding site rows during progress updates.
- Add static, cached website framework detection and independent database-schema application recognition with local SVG logos. Support active Wotan bootstraps, older WordPress/Joomla and Craft path constants; never execute website code. Tools → Frameworks provides a compact searchable inventory. Statistics labels link to it; slice and label hover share a subtle lift/shadow that survives unchanged refreshes.
- Show public DNS/HTTP evidence separately from local installations, including hosted-elsewhere explanations and passive public CMS signatures. Canonical apex/www redirects display the final same-site response. Retry transient HTTP/redirect errors after five minutes while successful observations remain hourly.
- Label account-scoped Plesk aliases, SEO/standard forwarding and frame forwarding beside Dashboard URLs. Record public cross-domain redirect destinations without fetching the other site. Shared document roots remain ordinary hosted websites with their actual framework.
- Read Wotan systemlog/system_log, Joomla action_logs, Drupal watchdog and Craft revision activity, with per-account attribution, source tables, record IDs and explicit missing/sampled-history notices. Show Wotan/Joomla attempted usernames separately from HTTP estimates and separate retained history from current-day counts. Exclude raw request/session payloads; support Craft email-only logins and label its last-attempt IP accurately.
- Improve compact Dashboard score/database badges, consistent review counts, readable findings, responsive controls, startup loading and access-log progress. Keep both gauge interactions consistent and prevent periodic refreshes replaying opening animations.
- Explain both VirusTotal and abuse.ch keys at startup and in installation instructions, including what each enables and provider usage terms. Add Italian and Turkish, with 1,054 messages in each of seven supported languages.
- Update the README and Database scan guide with a selected actual saved Amstelglorie spam-reply capture, review/cleanup safeguards, scan limits, CMS log coverage and routing explanations.

## Preview 2.24.137 — 2026-12-02

- Fix framework-chart slice and label hover using shared pointer/focus handling and global styles; preserve active hover on unchanged statistics refreshes and keep an immediate highlight with reduced motion.

- Increment the package version from 2.24.136.

## Preview 2.24.136 — 2026-12-02

- Explain both VirusTotal and abuse.ch account keys in installation steps and an all-tab startup setup panel; distinguish reputation/feed access from keyless local scans and preserve provider usage terms.

- Add Italian and Turkish interface support, including local catalogs, automatic regional-language selection and header language choices. Complete database-review and framework tooltip translations across the supported languages.

- Add a Database scan review guide with an actual saved Amstelglorie spam-reply capture, exposure/status explanations, selection and approval/Trash workflows, scan-limit notes and the Tools → Frameworks hosting application overview.

- Match Dashboard VT/database verdict badge styling. Show VT-Score with its verdict and the same red attention circle for malicious plus suspicious VirusTotal vendors, preserving site-panel access.

- Give every framework-chart label a logo and thin border; keep labels clickable and remove the separate bottom link row.
- Recognize Craft bootstraps using literal path constants, including Craft5.11.5.1 at HetVaarbedrijf, without executing website code.
- Prevent framework-chart label connectors crossing or touching the donut by routing them outside the ring in slice order.
- Retry a busy framework worker without consuming the completed-batch limit.
- Keep Dashboard shortcuts on one row; show white-on-green HTTP success or red failure directly beside the IP.
- Load site favicons lazily in Tools → Frameworks, directly from the website.
- Remove database-only inferred hostnames from Dashboard; include owned disconnected prefixes in Orphan databases independently of DNS, with subscription-site search aliases.
- Add passive public WordPress (legacy and modern), Joomla and Craft recognition to the existing bounded homepage check, preserving local identities separately.
- Add a responsive right-column database summary with table count, estimated rows, data/index size and actual scanned rows. Metadata-only lookup; no full-table counts.
- Recognize active Wotan bootstrap v3/v4, document-root/ancestor expressions, local virtual-page routes and one-link HTML splash pages. All 16 supplied examples pass; two additional matches were approved. Cached identities populate the Wotan group in Tools → Frameworks.


## Preview 2.24.134 — 2026-12-02

- Show disconnected WordPress databases from authorized subscriptions under their stored site address, including subscriptions with no matching on-disk configuration. Avoid a duplicate invalid live-scan row.
- Authorize database access by database ID and account/reseller ownership independently of website hosting; preserve disconnected scan-only safeguards.
- Make Database scan indicators 30px and logo-only. Hide known framework names in Dashboard while retaining unknown/unavailable labels and tooltips.


## Preview 2.24.133 — 2026-12-02

- Add Tools → Frameworks: compact, searchable website lists grouped by cached framework, with counts, versions and account-scoped deep links.
- Statistics framework names now link directly to the corresponding Frameworks tool group; the distribution chart sits below the other graphs and above History.
- Keep the framework inventory independent of Dashboard startup and skip rendering when the tool is closed. Opening or refreshing the list reads cached results without running scans.


## Preview 2.24.131 — 2026-12-02

- Fix quoted Plesk DirectoryIndex values and follow literal local redirects to the active application; add Wotan layout and legacy Joomla/WHMCS variants.
- Add Plesk redirect and Shopify identities, with explicit account-owner public-application confirmations kept distinct from local filesystem evidence.
- Remove the Dashboard Framework selector and inline hosting explanation; the explanation remains in a tooltip.
- Avoid rendering hidden database/account/vendor tools; patch only changed administrator-risk rows, yielding between batches and filtering once. Keep secondary startup work in the progress indicator.
- Show a red unresolved-domain error and cache identities before the first Dashboard row render.

## Preview 2.24.130 — 2026-12-02

- Recognize website applications through bounded, static entry-point and local bootstrap analysis; no tenant code execution, network requests or VirusTotal credits.
- Recognize database applications independently from read-only table/column metadata, including arbitrary prefixes and multiple installations.
- Add cached framework indicators with local SVGs, evidence tooltips, counted filters and manual refresh. Dashboard indicators sit immediately left of the score.
- Add an account-scoped framework distribution chart with connector labels and logos on major slices.
- Show public DNS/local hosting differences and HTTP status; verify Cloudflare origins with temporary static challenges and automatic cleanup.
- Include modern JavaScript frameworks and Node.js, Express, NestJS and Fastify; unrecognized PHP uses the PHP logo.
- Reuse daily/five-minute scan workers and preserve existing scan caches through additive versioned detection storage.


Every version of Stingy Scanner for Plesk (called StingyScan in 2.0–2.1.1, VT Site Scanner until 1.35), newest first.
Install or update: see the [latest release](https://github.com/dzaal/StingyScan-for-Plesk/releases/latest).

## Preview 2.24.129 — 2026-12-02

- Show a separate labelled database-scan status beside the Dashboard reputation score, with last-check time and a link to the findings. Remove the ambiguous DB count inside Why?.
- Use matching red circles and red item(s)-to-review text in site-panel database, file and administrator sections.
- Automatically check live WordPress databases daily, independent of VirusTotal keys and budgets. A separate five-minute worker catches up due sites in bounded batches, shares manual scan locks and retries failures later. Disconnected databases remain manual.
- Report background database tasks in Scan Monitor and update Dashboard badges from compact account-scoped status data without rebuilding open site panels.

## Preview 2.24.128 — 2026-12-02

- Update README, privacy notes and the daily preview/validation documentation for the current database review, cleanup, progress, Statistics and gauge behaviour. Remove obsolete confirmation instructions.
- Complete German, French and Spanish translations for 222 existing database-related messages and add five missing interface/status messages across all supported languages. Validate catalog keys, placeholders and packaged resources.

## Preview 2.24.127 — 2026-12-02

- Deliberately opening cached access-log results replays both gauge opening sweeps. Zero readings sweep from 100% down to 0% with the mirrored end-stop bounce; periodic open-panel refreshes stay still.

## Preview 2.24.126 — 2026-12-02

- Center section-chevron rotation on a fixed 16 px square; use matching animated arrows for Database scan groups, sites and expandable details. Respect reduced motion.
- Prevent periodic refreshes replaying gauge opening sweeps or section-body entry animations. Gauge hover remains enabled; new scan results can animate once.

## Preview 2.24.125 — 2026-12-02

- At 0% and 100%, accelerate the needle toward its end stop and show three visible inward rebounds. Use the same opening easing and return settings on both access-log gauges.
- Strengthen the damped overshoot at intermediate values so the spring return reads as a bounce.

## Preview 2.24.124 — 2026-12-02

- Replace whole-gauge mouse following with needle-only hover after the opening animation. Front and counterweight have enlarged invisible hit areas, smooth spring tracking, physical angle limits and damped return to the measured value. No click or drag is needed; values stay unchanged.
- Thicken both needle sections by 1 px on each side. Stop spring frames when settled, detached or hidden; respect reduced motion.

## Preview 2.24.123 — 2026-12-02

- Show real access-log scan progress with current file, files/bytes/lines read, recent requests and failed-login signals, followed by firewall/mail/Wordfence/comment/WHMCS stages.
- Add account-scoped progress polling with job/freshness checks. Update only the scan progress block; pause polling when its panel and monitor are closed.

## Preview 2.24.122 — 2026-12-02

- Group Statistics health-change events in the server timezone, matching daily history. Improvements after Amsterdam midnight now appear on the correct day instead of the previous UTC day.

## Preview 2.24.121 — 2026-12-02

- Show live queue countdowns only below 1,000 seconds. Update short counters directly instead of rebuilding all monitor rows every second; long waits remain static until the threshold.

## Preview 2.24.120 — 2026-12-02

- Suspend Scan Monitor rendering, countdown timer and child animations while closed, and resume with current task state on reopen. Suspend monitor rendering in background tabs.
- Database progress updates patch only the slim progress line instead of rebuilding site lists and findings every poll.

## Preview 2.24.119 — 2026-12-02

- Remove the experimental daily site-health score graph from Statistics pending redesign. Existing Statistics charts remain.

## Preview 2.24.118 — 2026-12-02

- Exclude Post SMTP sent-mail archives and their metadata from content malware findings, including stored WAF reports. Dedicated plugin log tables remain outside the content-table allowlist; normal pages and security settings remain scanned. Cached log findings are removed on refresh without deleting content.

## Preview 2.24.117 — 2026-12-02

- Daily site-health factors include confirmed exposed comment spam once per site, with optional database-module capability checks and no invented historical data.
- Unicode keyword boundaries prevent spécialisée being marked as cialis.
- Larger page approvals fingerprint full content up to 1 MiB; sticky actions and larger clickable selection labels.
- Scan Monitor button toggles closed with a short CSS animation and safely reopens during closing.

## Preview 2.24.116 — 2026-12-02

- Show the shared loading animation above all pages, including direct Statistics/Database scan startup. Keep it visible until pending page data settles; prevent an earlier completion timer from hiding a newer load.

## Preview 2.24.115 — 2026-12-02

- Panel notifications show previous → new verdict with improved/worsened direction, including per-site details for mixed batches.
- Narrow the Where column and truncate long source titles while retaining full text in hover tooltips.

- Add native content scans to Orphan Databases and show account-scoped disconnected database/prefix targets in Database scan, with explicit disconnected labels and no live/public/mutation actions.
- Replace the access-log panel's old bounded 24-hour heuristic comment scan with all-time/recent WordPress spam totals, cached native-scan status and direct deep-overview/scan links.
- Add keyword filtering and matching-row counts above findings. Select all and bulk approval use only matching records; duplicate selection/Trash/Approve controls below the table.
- Statistics defaults hide both newly added sites and sites that left the list; rename the checkbox accordingly.

## Preview 2.24.114 — 2026-12-02

- Fix undefined regex capture warnings when public finding metadata contains empty HTML URL attributes. Preserve quoted and unquoted URL evidence.

## Preview 2.24.113 — 2026-12-02

- Add Approve selected beside bulk Trash. Select all now includes approvable settings/posts/metadata as well as comments/replies; Trash remains limited to eligible comment/reply selections. Batch approval validates every current fingerprint before saving once, preserving changed-content re-flagging.

## Preview 2.24.112 — 2026-12-02

- Add a dedicated sticky checkbox column for individual comment/reply selection, with Select all in the table header. Approved items remain selectable without expanding Details.

## Preview 2.24.111 — 2026-12-02

- Exclude trashed comments/posts and metadata belonging to trashed posts from scans. Hide already-trashed rows in saved reports and remove successfully trashed findings immediately, adjusting totals without discarding findings beyond the display cap.

## Preview 2.24.110 — 2026-12-02

- Show source creation/modification timestamps for posts/pages/replies and comment creation time, converting stored UTC dates to browser-local display with explicit site-time fallback.

- Select all and bulk Trash include forum reply findings alongside ordinary comments, with separate record identities.

- Match Approve/Trash/Delete finding actions to72×24px; compact Revert label keeps approval reversal the same size.

- Open Database scan directly without waiting for Dashboard initialization; defer Dashboard work until needed, deduplicate site-list loads and reuse inventory for30s. Release read-only request session locks so update checks cannot block navigation.
- Support Trash for published forum replies, through WordPress Trash and its forum hooks; identify reply findings explicitly.

## Preview 2.24.109 — 2026-12-01

- Finding rows and expanded panels use #efefef, replacing severity-tinted finding backgrounds. Severity labels/borders and approved green summaries remain visible.

## Preview 2.24.108 — 2026-12-01

- Expanded site/findings panels use a neutral light gray background independent of the site verdict colour.

- Add compact DELETE action for saved primary-install WordPress setting findings, backed up privately before WordPress API deletion. Protect key core settings, bind displayed fingerprints and recheck values/names before deletion.
- Preserve metadata guards in the post Trash helper payload.

## Preview 2.24.107 — 2026-12-01

- Approved finding summaries cap titles at 60 characters and previews at 100 characters; Details retains the full finding.

## Preview 2.24.106 — 2026-12-01

- Compact TRASH actions for comments and whole posts/pages; direct Trash without scrolling confirmation, selectable comments and bulk Trash. Permanent wipe removed; backups and changed-content guards retained.
- Wider source column and 1.9× content previews with display-only CSS filtering and inverse red matched-keyword/feed-host highlights.

## Preview 2.24.105 — 2026-12-01
- Handle empty href/src/style/action attributes without PHP warnings, including previously unvisited rows in expanded scans.

## Preview 2.24.104 — 2026-12-01
- Remove the 1,000-row cap and SQL keyword prefilter: scan all eligible content rows using streamed 250-row keyset pages. Retain explicit time, field-size and finding-display limits; older rows and plain fields are included.
- Improve findings contrast with darker text, stronger borders, severity row colours and clear excerpt backgrounds, while retaining green approved rows.
- Place About this scan in the right-hand header column, with a narrow-screen layout beneath the title.

## Preview 2.24.103 — 2026-12-01
- Allow domain names in Dashboard and Database scan site lists to wrap after dots, preserving their copied text and link destinations and limiting very wide domain labels.

## Preview 2.24.102 — 2026-12-01
- Add category dropdown arrows with Rescan/Scan all actions to Database scan, using keyword-filtered category snapshots including collapsed groups. Remove the main Scan all shown button.
- Add database tasks to Scan Monitor with live two-stage details, row/page counters, findings, elapsed time, errors and completion history. Replace site-list progress panels with one slim line spanning the URL row; detailed batch progress stays in Scan Monitor.

## Preview 2.24.101 — 2026-12-01
- Place Database scan keyword search immediately left of the category filter pills, using the same search class and responsive width as Dashboard.

## Preview 2.24.100 — 2026-12-01
- Move database scan progress and detailed stage counters into the website URL row in Dashboard and Database scan, on the same background; keep saved findings in the details panel.
- Add Trash whole post/page beside approval for primary-install post/page findings. Require a single-item preview, typed site confirmation, content/config checks and a private backup before WordPress Trash. Refuse homepage/posts-index pages, pages with published children, internal record types and disabled WordPress Trash. No permanent post deletion is offered.

## Preview 2.24.99 — 2026-12-01
- Identify finding sources by WordPress content type, title, database/table, record ID and field. Add direct same-site view links for published primary-install content alongside WordPress edit links.
- Display decoded email addresses from complete numeric character lists without executing stored code or guessing truncated excerpts. Recognise the legacy encoded email-link suffix used by some themes.

## Preview 2.24.98 — 2026-12-01
- Add an individual Trash action beside Approve for comment findings, with a one-comment preview, backup and confirmation. Already trashed comments cannot be trashed again; permanent wipe stays separate.

## Preview 2.24.97 — 2026-12-01
- Apply the collapsed green approved-finding row to every database finding type, including posts and options, rather than only WordPress comments.

## Preview 2.24.96 — 2026-12-01
- Collapse approved comment findings into one green-tinted line by default, with expandable details retaining status, undo approval and wipe controls.

## Preview 2.24.95 — 2026-12-01
- Show a red flagged-website count in Database scan customer/reseller group headers, including collapsed groups, matching the Dashboard overview. Count infected and suspicious sites separately from urgent online-comment alerts.

## Preview 2.24.94 — 2026-12-01
- Remove the small shield beside the Database scan page title; retain the reduced database hero icon and settings logo.
- Replace Database scan’s floating header layout with a two-column icon/title row and full-width help/content below, preventing narrow wrapping around the icon.

## Preview 2.24.93 — 2026-12-01
- Make permanent-wipe controls solid red with a trash icon, including per-comment and final-confirmation buttons.

## Preview 2.24.92 — 2026-12-01
- Halve the Database scan hero icon on desktop and mobile.
- Show matching site counts inside every Database scan filter pill, updating with search and scan results independently of the selected verdict filter.

## Preview 2.24.91 — 2026-12-01
- Attribute hidden-link findings to the anchor or its enclosing elements instead of nearby unrelated markup. Visible internal/external links no longer inherit hiding styles from adjacent widgets, comments, stylesheets or script text; fractional font sizes are not treated as zero.

## Preview 2.24.90 — 2026-12-01
- Add the StingyScan logo to the native scanner settings heading (32px) and a small icon to Tools → Database scan (20px).
- Add an administrator setting to allow narrowly recognised encoded email links and plain mailto document.write templates, without executing stored code or suppressing unrelated script signals. Rescan to apply it to old findings.
- Show abuse.ch download details in Settings: feed scope, raw/retained record counts, unique domains/IP indicators, downloaded/cache bytes, successful/attempt/eligible update times and content-checksum snapshot versions. Older caches retain unknown fields until the next successful download.

## Preview 2.24.89 — 2026-12-01
- Keep spam-comment cleanup inside the details panel; remove its shortcut from the site row.

## Preview 2.24.88 — 2026-12-01
- Show a named WordPress moderation status for each comment finding, separate from public-page evidence and scanner approval.
- Add Wipe comment to each primary-install comment finding, with a single-comment preview, typed site confirmation and backup. Explicit single-comment wiping can include an approved finding; bulk spam cleanup retains its exclusions. Arbitrary IDs, plugin notes and other tables remain excluded.

## Preview 2.24.87 — 2026-12-01
- Expose Delete spam comments directly beside Scan/Details for sites with scanned comments. Open the selectable Trash preview from that shortcut and keep cleanup controls visible when findings have been approved, explaining exclusions.

## Preview 2.24.86 — 2026-12-01
- Hide the Not checked public-status label on approved findings; undoing approval restores it. Keep observed public-status evidence visible.

## Preview 2.24.85 — 2026-12-01
- Add reviewed spam-comment cleanup with a selectable preview: move to WordPress Trash, or explicitly confirm permanent wipe by typing the site name.
- Bind expiring, single-use cleanup plans to the account, site and WordPress configuration. Recheck comment content/status before changing anything, limit each batch to 100 and save comment/metadata backups in the root-only server folder.
- Keep approved findings, corrected comments, posts and non-comment records out of cleanup; refuse Trash when WordPress has disabled it.

## Preview 2.24.84 — 2026-12-01
- Reduce the header logo to 28px outside Dashboard, including Database scan, and hide the tagline to keep those screens compact.

## Preview 2.24.83 — 2026-12-01
- Identify Cloudflare proxy IPs in login/activity details using published IPv4 and IPv6 ranges, without marking visitors trusted.

## Preview 2.24.82 — 2026-12-01
- Make Database scan site rows toggle their details with a click, Enter or Space, while preserving independent action buttons and links.
- Restore light-gray detail trays and give open site rows a raised edge and shadow above the tray.

## Preview 2.24.81 — 2026-12-01
- Use the Dashboard table typography, verdict pills, status dots and row tints in Database scan.
- Prominently mark harmful comments matched in public HTML with a dark-red row alert and details banner. Distinguish high/known-malware signals from other suspicious comments; approved and known non-public comments do not trigger this alert.
- Stop retaining stale online evidence when publication metadata now marks a comment as spam, unpublished or private.

## Preview 2.24.80 — 2026-12-01
- Validate URLhaus/ThreatFox evidence before rendering it, ignore empty arrays and inherited properties, and deduplicate matching source/threat/date explanations. Missing metadata no longer generates repeated undefined labels.
- Remove completed scan progress panels after two seconds, while preserving the saved result and error details.
- Color Database scan details with the Dashboard status palette and animate opening/closing, respecting reduced-motion preferences. Format Last scan dates as day, short month and two-digit year.

## Preview 2.24.79 — 2026-12-01
- Combine database inspection and public HTML checks into a single Scan action and server job, preserving database results if the public stage fails.
- Show a two-stage progress panel directly below each scanned site, with live table/row and public-page counters. Keep only a batch completion overview above the table; no central panel for a single site.
- Add a Native database malware scanner settings section with its own explanation, trusted hosts and optional abuse.ch controls.
- Compact the header and halve its logo; move Database scan Grouped/Sort controls right and add a persistent Collapsed checkbox with manual group overrides.
- Fix grouped mode to reseller → client, remove the grouping dropdown and match Dashboard header backgrounds and spacing. Protect progress polling with existing account permissions and a per-job ID.

## Preview 2.24.78 — 2026-12-01
- Add an optional local abuse.ch URLhaus malicious-host list, using each server administrator's own Auth-Key, with an optional ThreatFox domain feed. No download occurs before a key is saved, in either edition.
- Refresh at most hourly through the existing scheduled task, with locking, bounded HTTPS downloads, active-only CSV filtering, atomic replacement and previous-list preservation on errors.
- Raise listed script/iframe hosts to High and listed links in posts/comments to Medium. Allowlisted hosts win; findings show source evidence, browse links and local list status. Parent matching respects bundled public-suffix boundaries.
- Match Database scan category controls to the Dashboard, add Grouped/Sort controls, remove the client column and show request-completion progress. Confirmed online harmful comments receive urgent attention.

## Preview 2.24.77 — 2026-12-01
- Separate database findings into keyword, script/code, link-review and possible-phishing signals, with distinct confirmed-online counts. Add a bounded, same-site, DNS-pinned public HTML check; failed or incomplete checks remain unknown.
- Recognize unpublished content, spam comments and private form submissions. Show saved-only findings neutrally, preserve scan coverage warnings, and retain counts beyond the displayed finding cap.
- Add content-bound, reversible report approvals, public evidence links and publication metadata. Group and sort sites by reseller/customer like the Dashboard. WordPress databases remain read-only; no cleanup actions are executed.

## Preview 2.24.76 — 2026-12-01
- Add a manual, read-only WordPress Database scan in Tools and site details, with bounded content checks, severity counts, escaped findings, trusted-host settings, sequential bulk scans and per-account permissions. Results and history stay local; no WordPress content is changed and no VirusTotal quota is used.
- Include removed clean sites in Statistics as Clean → Left the list, without counting deletions as health improvements.
- Add Dutch database-scan translations, classifier/controller/escaping tests and a proposal for a later server-wide nightly phase. The proposal is documentation only.

## 2.24.75 — 2026-12-01
- Scan Monitor: the move and remove buttons of a waiting item sit in the middle of the item; the countdown or status stays on the right, centred in the height of the item.

## 2.24.74 — 2026-12-01
- Tools → Vendor requests: clicking a site name showed an empty page (only the header). It still pointed at the old Overview tab. It now opens the site's details on the Dashboard through the site's own address, so Back returns to Vendor requests.

## 2.24.73 — 2026-12-01
- Admin accounts of more systems: **Craft CMS, Magento 2, PrestaShop (1.6 to 8), OpenCart, TYPO3, phpBB and MediaWiki**, next to WordPress, Joomla, Drupal, Wotan, Nextcloud, WHMCS and Laravel. Their administrators (username and e-mail address) appear in the site details, in Pwned admins and in Admin changes; *Fix* links to each system's own login and password-reset page.
- *Log* for these accounts in the site details: created, last login, last IP address (with country), failed logins and the number of actions where the system keeps them, and the latest actions with time and IP address: Craft (saved revisions), Magento (admin sessions), PrestaShop (its log, including every back office login with the address), OpenCart 4 (logins), TYPO3 (sys_log), phpBB (admin log) and MediaWiki (recent changes).

## 2.24.71 — 2026-12-01
- Access log security scan of a WHMCS site: *Failed logins · WHMCS*, read from WHMCS's own activity log (last 30 days): how many on the admin login and on the client area, the attempted usernames as a word cloud, and the IP addresses with their country and a Ban button. A failed WHMCS login is answered with a redirect, like a successful one, so the access log alone cannot tell them apart.

## 2.24.70 — 2026-11-30
- Settings → On this server → *IP blocking*: choose how the Ban button blocks an address: *Automatic* (the first available), Imunify360, Fail2ban, CSF, firewalld, the Plesk Firewall or iptables. Methods that are not on the server are marked and cannot be chosen; the length (1 week or permanent) is shown for Fail2ban only.
- New methods, each with Ban and Unban: firewalld (zone *drop*, permanent and at once, without a reload; only while firewalld runs), the Plesk Firewall (one deny rule *Stingy Scanner bans* with every banned address, applied at once; only while its rule management is switched on) and iptables (chain *STINGYSCAN*; iptables keeps no rules after a reboot, so the list is kept and missing rules are put back every 5 minutes).

## 2.24.68 — 2026-11-30
- Settings → On this server → *IP blocking (Fail2ban)* (administrator): choose how long the Ban button bans an address, *1 week* (jail plesk-one-week-ban, the default) or *Permanent* (jail plesk-permanent-ban). Bans already made keep their own length; Unban works for both.

## 2.24.67 — 2026-11-30
- Ban button with fail2ban: an address is banned for one week (jail *plesk-one-week-ban*), not permanently. Only when that jail is switched off, the permanent jail is used. The label says *Banned (Fail2ban, 1 week)*.
- Unban takes an address out of every Plesk jail that has it, so older permanent bans can be undone with the same button.

## 2.24.66 — 2026-11-30
- Statistics: the popup over a day in the charts names the day before the date: *Today*, *Yesterday*, or the weekday (*Saturday · 28-11-2026*), in the panel language.

## 2.24.65 — 2026-11-30
- Ban button: the tool is chosen automatically, in this order: the Imunify360 firewall (when its blacklist commands are there), Plesk's IP Address Banning (fail2ban, when the jail *plesk-permanent-ban* is active), CSF. Without any of them there is no Ban button, and a note under the list says what to switch on. Imunify360 without its firewall (malware scanning only) is skipped.
- A ban made with the button shows its tool, for example *Banned (Imunify360)* or *Banned (Fail2ban)*, with who did it and when in the tooltip. Unban uses the same tool that made the ban.
- Dutch: *WordPress comments* and *access-log* instead of *WordPress-reacties* and *toegangslog*, the terms used in practice; also two missing translations in the access log scan.

## 2.24.64 — 2026-11-30
- Access log security scan → Top 10 IPs: a *Ban* button per address (administrator only). It blocks the address on the whole server (all sites, mail, FTP and SSH) through Plesk's IP Address Banning, jail *plesk-permanent-ban*, which fail2ban keeps after a reboot. Click twice to confirm. A banned address gets *Unban*; it can also be undone under Tools & Settings → IP Address Banning. Your own address, your trusted IPs and hosts, and the server's own addresses are refused.

## 2.24.63 — 2026-11-30
- Attempted usernames stays open: it closed again within about 10 seconds, when the site details were redrawn. It now remembers that it is open, like the list of IP addresses.
- Attempted usernames as a word cloud: the more attempts, the larger and darker the name; the number of attempts in small print after it, and in the tooltip.
- Wordfence attempts per IP address: no *not trusted* label next to every address any more (a trusted address keeps its label).

## 2.24.62 — 2026-11-30
- Access log security scan (site details, also from Admin changes): a *Rescan logs* button with the time of the last scan reads the access logs and the Wordfence records again. Before, the result stayed until the page was reloaded.
- Attempted usernames (Wordfence and access log): the usernames are larger and bold, with the number of attempts after them in small print.
- Wordfence attempts per IP address: the country is shown next to each address (with the IP lookup switched on in Settings → Trusted admin IPs; otherwise a note says where to switch it on).

## 2.24.61 — 2026-11-30
- Pwned admins: a WordPress account deleted from a site's details disappears from the list at once. It used to stay there until the next read of all sites (up to 6 hours), and a reseller cannot start that read.

## 2.24.60 — 2026-11-30
- Deleting a WordPress admin account said *WordPress did not confirm that the administrator was removed* although it was deleted. The list added the accounts of the last hourly admin-rights scan, which still had the deleted one. Such an account is now only added while it still exists in the site's database.

## 2.24.59 — 2026-11-30
- WordPress admin accounts of a site that has old copies of its database (a backup or clean-up copy with the same site address): the accounts are now read from the database the site really uses (its wp-config.php), not from the first copy found. Deleting or resetting an account failed there with *WordPress path not found on disk*, and the list could show the accounts of an old copy.

## 2.24.58 — 2026-11-30
- Settings → WordPress admin accounts also applies to resellers: each reseller switches the account scan and the Delete button on or off for the sites of their own customers. The explanation no longer says the accounts are only visible to the server administrator.

## 2.24.57 — 2026-11-30
- Pwned admins: a reseller can fix a breached address too, as the administrator does: send the warning e-mail, or in an emergency reset the password on the WordPress sites. Only for the sites of the reseller's own customers; the e-mail then names only those sites. It used to say *Only the administrator can do this*.

## 2.24.56 — 2026-11-30
- Dashboard category buttons that are not the active filter: only the fill is 60% transparent. The coloured border stays solid, and the text and dot are a darker shade of the category colour so they stay readable (the whole button used to fade).

## 2.24.55 — 2026-11-30
- Resellers see the WordPress admin accounts of their customers' sites, as the administrator does: the list with its warnings, each account's activity, password reset and (when switched on in their own Settings) delete. Only for sites in the reseller's own Plesk account. Customers (Plesk clients) still do not see them.
- The activity of an admin account is now also refused for a site outside your own account (it was only limited to the administrator before).

## 2.24.54 — 2026-11-30
- Scan Monitor: the move and remove buttons of a waiting item sit beside its countdown, centred in the item, not on a line of their own below it. Each item is about a third less high, so more of the queue fits.

## Test-server source snapshot — 2.24.53 (not published as a release)
- Preserve the newer test-server vendor/domain search, country-flag images, WordPress activity timestamps and text-encoding fixes, and support for database names containing dots.
- Automatically display each hosted site's known Imunify infected-file count, in red above zero. Read existing detections through the CLI; exclude handled or deleted files and refresh every minute without starting a scan.
- Keep Scan Monitor open when the queue empties. Remember explicit close/minimize choices and always show its reopen button.
- Apply the updated API budget immediately after Settings are saved and refresh it before category rescans. Do not reserve manual allowance twice for already-submitted jobs.

## 2.24.50 — 2026-11-30
- **Statistics** and **Tools → Vendor requests** in Dutch, German, French and Spanish: headings, buttons, tiles, chart legends and tooltips, the status-change list, the API usage card, the vendor steps, counts, progress and copy buttons (138 new texts). The ready-made review texts that are sent to vendors stay in English, like vendor names, verdicts and detection IDs.
- Vendor requests: the explanation now names the button by its real label, *Copy N domain names* (it still said *Copy URLs*).
- Removed 39 CSS rules that no page used any more (old layouts of Admin changes, Vendor requests, the detection-date column, the Tools back bar and the VirusTotal budget); about 3 KB less.

## 2.24.49 — 2026-11-30
- Statistics → Daily changes in site health: the buttons *Worsened*, *Improved*, *7-day avg* and the *Other scanners* checkbox are on their own line below the chart title.

## 2.24.48 — 2026-11-30
- Statistics → Daily changes in site health: the checkbox is now called **Other scanners**; its tooltip says exactly which services are counted (the ones switched on, for example AVG and Google Safe Browsing) and how: a site one of them starts listing counts as worsened, one it stops listing as improved, in the bars and the 7-day average, and the first check of a site is not counted.

## 2.24.47 — 2026-11-30
- **Fix:** the first AVG / Avast / Google Safe Browsing result of a site is the service being switched on, not a new detection. Results from before such first checks were marked (on a test server: 26 AVG and 4 Avast "detections" on 22 November, the day AVG was added) counted as *worsened* in the health chart with external detections included, and showed as changes in Recent status changes and the site history. The first entry of each site and service is now always treated as a first check.

## 2.24.46 — 2026-11-30
- Statistics → Daily changes in site health: well visible arrows. *Worsened* and *Improved* (legend and tooltip) get a thick red down / green up arrow instead of a thin text arrow; inside the chart *Net cleaned* and *New infected* get drawn arrows in green and red, and the 7-day average badge a thick arrow in its colour.

## 2.24.45 — 2026-11-30
- Statistics → Daily changes in site health: a checkbox **Include AVG / Avast and Google Safe Browsing detections** (only the services that are switched on are named; hidden when none is). Ticked, a classification of those services appearing counts as *worsened* and disappearing as *improved*, in the bars, the tooltips and the 7-day average; their first check is not counted. Off (the default) the chart stays VirusTotal only. The choice is remembered in this browser.
- **Fix:** Google Safe Browsing changes were left out of Recent status changes and the site history since 2.24.41 (they are recorded under the same entry type as AVG / Avast).

## 2.24.44 — 2026-11-30
- Scan Monitor: AVG / Avast and breach checks that wait for their turn or a request limit are counted as *queued* in its summary (they were counted as *checking*), so the number of waiting requests is right.
- The **Scan Monitor** button shows a counter: how many requests are running or waiting (VirusTotal, file scans, breach checks, AVG / Avast, the server queue).
- Clicking **Scan Monitor** always opens it fully, never as just its collapsed header.

## 2.24.43 — 2026-11-30
- Plesk Home gadget: the status bars (Infected, Suspicious, Clean) in the left column, and in the right column the trend at a glance: a green **thumbs up** with *+2.0 sites a day cleaned*, a red **thumbs down** with *sites a day became infected or suspicious*, or a grey line when stable. It is the same 7-day average as the health chart in Statistics (sites that got better minus those that got worse, first appearances not counted), with the number improved and worse; a click opens Statistics.
- Plesk Home gadget: a small, light grey monochrome shield icon in its heading, like Plesk's own gadgets, instead of the large coloured logo.

## 2.24.42 — 2026-11-30
- Tools → Vendor requests: the AVG (or Avast, whichever is switched on) section has **Check all again with AVG / Avast**. It asks that service again about every site listed there, one at a time, using no VirusTotal requests. Every site is a line in the Scan Monitor: waiting, asking, then the new verdict (for example *AVG: Botnet* or *no classification*); a waiting one can be skipped, and AVG's request limit is waited out. The list, the site rows and Statistics update afterwards.

## 2.24.41 — 2026-11-30
- AVG or Avast switched off in Settings no longer shows up anywhere: its classification changes are left out of Statistics → Recent status changes and of a site's history (as were its badges, vendor requests and API usage already). The records are kept, so switching it on again brings them back.

## 2.24.40 — 2026-11-30
- Settings: **AVG or Avast** instead of both: choose AVG Web Shield, Avast Web Shield or off. A note explains why: AVG and Avast are the same engine (Gen Digital, one URL reputation database; same verdict and the same detection ID for every site checked by both), so checking both only doubled the requests, and a review request to either clears both. An installation that had both switched on keeps AVG.

## 2.24.39 — 2026-11-30
- Dashboard: the category buttons (All, Infected, Suspicious, Clean, Queued …) that are not the active filter are 60% transparent, so the active one stands out; hovering makes them clearer.

## 2.24.38 — 2026-11-30
- Tools → Vendor requests: every vendor section can be collapsed to one line (click its header or the arrow): the vendor, its number of sites, how many reviews were requested and the copy button. **Collapse all** and **Expand all** next to the search; collapsed vendors are remembered in this browser.
- Dashboard: larger, wrapping badges and clockwise ring animations; translated VirusTotal explanations and new status button styling.
- Scan Monitor: countdowns per queued site, priority controls, immediate removal, highlights on hover and move, and a header you can drag (its position is remembered).
- Statistics: semantic colours in the health chart, demo backfill marked as such, a thicker rolling average and clearer line labels; a filter for newly added sites in recent changes.
- Links straight to a view: `#/dashboard/infected`, `#/site/example.org`, `#/tools/pwned`, `#/settings/virustotal`, `#/scan-monitor` and more (see WORKFLOW.md); browser back and forward follow them. The Plesk home gadget links to them.

## 2.24.37 — 2026-11-29
- Stack Email activity directly beneath Access log in one right-hand column, keeping both together when the security overview wraps on smaller screens.

## 2.24.36 — 2026-11-29
- Add a fourth transparent 24-hour email widget with observed Postfix queued messages using the exact sender domain and messages with recorded SMTP handoffs. Deduplicate queue retries, include retained rotations and label partial coverage as minimum counts.
- Bound mail-log reads by time and bytes. Missing or unsupported logs remain unavailable, not zero. Explain mailbox/domain attribution, external-mail blind spots and the difference between SMTP handoff and inbox delivery.

## 2.24.35 — 2026-11-29
- Double pointer animation duration from 1.15 to 2.3 seconds for readings strictly between zero and full scale, on both gauges, including return after mouse hover.

## 2.24.34 — 2026-11-29
- Refine over-range easeOutBounce to accelerate into the stop and settle with three short, shrinking mechanical rebounds. Cap the first recoil at 6.67 degrees instead of scaling it to a large fraction of the dial; scale it down further when returning from near the stop.

## 2.24.33 — 2026-11-29
- Let both gauge pointers follow the mouse around the dial, then animate back from the mouse position to their actual reading on leaving. Use the previously selected elastic/bounce return rules. Remove click replay and hover/touch wiggles.
- Reduce full-scale and over-range rebound amplitude by one third while preserving the initial sweep.

## 2.24.32 — 2026-11-29
- Trigger a bounded elastic wiggle when hovering over or touching the pointer, with at most 10 degrees of movement around its reading. Share all interactions between login and comment gauges. Clicking the dial still replays opening; pointer touches wiggle instead.

## 2.24.31 — 2026-11-29
- Open known zero readings from the 100% position down to zero using easeOutElastic. Click replay follows the same path; unknown readings stay still and reduced-motion preferences remain respected.

## 2.24.30 — 2026-11-29
- Use sampled easeOutBounce for values exceeding the dial maximum and easeOutElastic for readings strictly between zero and full scale. Preserve the dedicated zero and exact-full-scale animations, click replay and reduced-motion support. Keep animated angles within the dial stops.

## 2.24.29 — 2026-11-29
- Give full-scale gauge readings a dedicated animation: accelerate into the 100% stop, recoil 10 degrees, return, then settle after a smaller 3-degree bounce. Click replay uses the same animation; reduced motion remains respected.

## 2.24.28 — 2026-11-29
- Do not interpret a failed settings request as empty/default settings or a missing API key. Preserve displayed values, disable saving until a valid settings response arrives, show the request error and provide Retry loading saved settings. This addresses apparent settings loss during intermittent request failures; recovery of an actually damaged server file still requires checking backups.

## 2.24.27 — 2026-11-29
- Read retained Wordfence failed-login usernames and IPs from this installation’s wfLogins/wflogins table over the last 24 hours. Keep these records separate from access-log estimates, show per-IP username badges, and disclose sampling beyond 2,000 failures. Never read passwords or execute WordPress/plugin code.
- Hide the attempted-username subsection when neither Wordfence records nor observed access-log usernames are available.

## 2.24.26 — 2026-11-29
- Replay the original opening pointer animation on gauge click, Enter or Space. Trigger a damped five-degree pointer wobble when leaving the gauge, rather than on hover entry. Keep motion within the scale and honor reduced-motion preferences.

## 2.24.25 — 2026-11-29
- Show confirmed Fail2ban jail bans beside failed-login IPs even without an exact plain iptables rule. Check iptables presence first, then read Fail2ban independently; distinguish Fail2ban evidence from DROP/REJECT rule evidence and show jail details on hover. No firewall changes are made.

## 2.24.24 — 2026-11-29
- Clarify the admin scan empty result as No suspicious admins found, including the summary and translated explanation about excluded trusted accounts.

## 2.24.23 — 2026-11-29
- Show observed attempted usernames and counts as compact badges beneath each failed-login IP (up to five names per IP). Keep an aggregate Last 24 hours username list visible as a collapsed item, including an explicit unavailable explanation when ordinary access logs omit submitted usernames. Escape all names and never infer account names from existing users.

## 2.24.22 — 2026-11-29
- Use daily counts for login danger: zero green, 1–10 amber, more than 10 red, regardless of visitor traffic. Match the gauge pointer, colored ring and activity status to these thresholds. Display actual attempt counts on the login dial; retain the comment-growth ratio.

## 2.24.21 — 2026-11-29
- Preserve valid JSON responses when stored accounts or log text contains malformed UTF-8. Replace invalid bytes instead of returning an empty response.
- Show HTTP, timeout, network or invalid-response details for log and admin scans instead of hiding every failure behind Request failed. Live error diagnosis remains pending.

## 2.24.20 — 2026-11-29
- Move estimated visitors directly below suspected failed login requests, beside the gauge. Put the all-time comment total directly below the 24-hour comment figure in the same large number style; retain moderation totals below.

## 2.24.19 — 2026-11-29
- Remove the Run all available scanners button; retain each scanner’s own controls.
- Add a brief gauge wobble and damped pointer movement on hover, click, Enter or Space. Always settle on the actual reading, constrain the pointer to the scale and honor reduced-motion preferences.

## 2.24.18 — 2026-11-29
- Expand access-log login recognition for WHMCS dologin.php, login routes and explicit query routes, including subdirectory installations.
- Recognize Joomla user.login tasks regardless of query ordering and avoid counting explicit registration, logout or administrator editing actions as login attempts. Retain Wotan admin/member routes.
- Ordinary access logs cannot reveal hidden POST fields, arbitrary custom routes or prove authentication outcomes; redirects stay separate.

## 2.24.17 — 2026-11-29
- Speed up gauge endpoint animations to 0.65 seconds, including the rebound at zero and 100%.
- Update only the active scanner result during progress polling instead of rebuilding the entire site panel. Reserve a fixed-height scrollable result area while scans run or queue.
- Recognize Wotan memberlogin/chklogin POST requests in access-log security checks. Redirects remain separate from suspected failures; access logs cannot confirm password rejection. Live counts still require server verification.

## 2.24.16 — 2026-11-29
- Start the access-log security section collapsed when site details open. Rebuild cached log widgets on reopening the section so both CSS pointer animations restart without another scan request.

## 2.24.15 — 2026-11-29
- Animate known zero gauge readings from the 50% midpoint down to zero with a small inward rebound. Keep unknown readings still and honor reduced-motion preferences.

## 2.24.14 — 2026-11-29
- Clearly label new WordPress comments as the last 24 hours. Add separate all-time total, approved, awaiting-moderation and spam figures from the database. Keep unavailable counts unknown and explain that the overall total also includes trash and other statuses.

## 2.24.13 — 2026-11-29
- Animate both security gauge pointers from zero to their reading with a small, damped bounce. Keep the pointer rigid, constrain the motion to the dial scale, and honor reduced-motion preferences. Unknown and zero readings stay still.

## 2.24.12 — 2026-11-29
- Make the 24-hour window prominent in security widget headings. Show estimated visitors and total logged requests alongside the failed-login figure, clearly distinguishing unique IPs from requests.

## 2.24.11 — 2026-11-29
- Keep the Settings index in one desktop row of five columns. Stack the two reputation sections in the first column and keep every subsection list intact. Retain a responsive layout on smaller screens.

## 2.24.10 — 2026-11-29
- Arrange the Settings index in three equal-width columns with equal-height groups. Keep every subsection list together; use two columns on smaller screens and one on phones.

## 2.24.9 — 2026-11-29
- Keep failed-request attempt counts visible in a fixed-width column. Long IPs scroll within their own cell; country/trust metadata stays beneath the address.
- Check iptables presence before inspecting ban evidence. Read exact-host DROP/REJECT rules and corroborate Fail2ban jail membership without changing any rule or ban. Label matching rules with their scope; unavailable checks never imply an all-clear. Bound firewall checks to two seconds and return only evidence for this site’s top IPs.

## 2.24.8 — 2026-11-29
- Hide the Dr.Web site widget and Settings row when its scanner is no longer installed. Prefer the fresh scanner inventory at startup so an uninstall is reflected immediately. Retain Dr.Web support on servers where it is installed.

## 2.24.7 — 2026-11-29
- Correct the modern Dr.Web adapter to use documented drweb-ctl scan options and explicit REPORT actions for all threat categories. Remove unsupported scan flags. Treat nonzero modern CLI exit codes as errors, even when partial findings exist.
- Detect drweb-ctl in additional root-managed installation paths, including /opt/drweb/bin. Server installation and licensing still require live verification.

## 2.24.6 — 2026-11-29
- Keep the top failed-login IP list collapsed by default. Add a matching collapsed View comments list in the comments widget, showing the latest 10 stored comments from the past 24 hours with date, author, moderation state and a plain-text excerpt.

## 2.24.5 — 2026-11-29
- Remove a successfully deleted WordPress administrator immediately, update the visible account count, and discard that account’s expanded activity and temporary password state. Prevent late account-list responses from reintroducing a confirmed deletion.
- Keep accounts visible on deletion errors and verify server-side that WordPress no longer lists the removed administrator before reporting success.

## 2.24.4 — 2026-11-29
- Fix site details that could not be opened while reputation data was loading or unavailable. Always provide Details independently of scan status.
- Slide site panels open and closed, with a narrow shadow. Animate only user-triggered opening, not every background result refresh; respect reduced-motion preferences.
- Give expandable subsections a grey surface and larger, clearer arrows.

## 2.24.3 — 2026-11-29
- Keep a Dr.Web readiness widget visible even when its command-line file scanner is unavailable. Explain that Dr.Web mail protection can be installed separately; do not offer an unusable scan or falsely claim a mail product supplies the file scanner.
- Add a regression test for the language runtime in Plesk’s separated deployment directories, including the missing-asset English fallback.

## 2.24.2 — 2026-11-29
- Inline the trusted language runtime from the PHP library directory to avoid script-loading races when Plesk injects the view. Package the runtime beside its loader and retain an English fallback so translation problems cannot block the dashboard or updates.

## 2.24.1 — 2026-11-29
- Load the local language runtime through the extension web URL, matching Plesk’s separate deployment directories for PHP views and web assets. Fix the startup error found during the live server check.

## 2.24.0 — 2026-11-29
- Group Google Safe Browsing with the external reputation services.
- Compact access-log security results into three wrapping widgets with transparent backgrounds: login activity, WordPress comments including the database spam review, and access-log totals. Keep the small ring dials and explain suspicious request sources in readable sentences.
- Show the date before the IP address in saved-session and recorded-login tables.
- Fix Dr.Web/Sophos installation status, keep installed but disabled scanners visible with an administrator enable control, and detect the legacy Dr.Web scanner as well as drweb-ctl. Legacy scans explicitly disable cure, deletion, quarantine and symlink traversal.
- Register fixed-category Plesk notification IDs so changing the selected priority cannot reuse an earlier Information registration. Remove unsupported color and popup-duration promises from Settings.
- Prepare English, Dutch, German, French and Spanish localization with Plesk/browser language detection, a page language selector, local catalogs and localized dates/numbers. Translate the core interface; unreviewed long help text and email bodies retain an explicit English fallback. See TRANSLATIONS.md.

## 2.23.24 — 2026-11-29
- Fix settings save rejection when Dr.Web or Sophos is installed: accept both configured scanner rate fields and enforce their saved limits when scans run. Distinguish unknown scanner IDs from invalid numeric limits.

## 2.23.23 — 2026-11-29
- Load the stored comment review helper explicitly in Plesk, alongside the extension’s other library classes.

## 2.23.22 — 2026-11-29
- Give every configured file scanner its own widget with controls, saved findings, running progress and errors together. Add Run all available scanners; preserve the server scan queue and combined ClamAV/Maldet engine.
- Add a read-only WordPress database comment spam review to the access-log section. Separate comments marked spam from content signals needing review; check up to 500 recent non-spam comments, show reasons and escaped excerpts, and disclose sampling limits.

## 2.23.21 — 2026-11-29
- Group comment attempts, login redirects, login IPs and visitor IPs in their own bordered access-log widget, labeled Last 24 hours.

## 2.23.20 — 2026-11-29
- Replace gauge pie sectors with a narrow green/amber/red ring around the white dial, keeping the center clear for the pointer.
- Combine failed-login and new-comment figures in one compact activity widget.

## 2.23.19 — 2026-11-29
- Make the security overview easier to assess with a prominent activity status, large failed-request and new-comment figures, and amber/red emphasis matching the gauges. Keep login redirects clearly separate from confirmed authentication.

## 2.23.18 — 2026-11-29
- Keep each failed-request IP row on one line in the compact widget; long rows scroll horizontally instead of wrapping. Explicitly label its time window Last 24h.
- Shrink the gauges' center color sectors to less than half their previous area and add a fine light edge to the pointer, making the needle easier to distinguish.

## 2.23.17 — 2026-11-29
- Fix stale update notices confirmed on the test server: add a visible Check for updates button and request a fresh release check when the administrator opens the extension. Manual checks bypass cached results older than 10 seconds.
- Check again every minute while the page is visible, with a five-minute normal server cache. Show GitHub/network errors beside the button instead of silently hiding them.
- Preserve the update progress banner while an installation is running, and only show Install controls to administrators.
- Includes all admin activity/IP, login-redirect wording and compact widget fixes from 2.23.16.

## 2.23.16 — 2026-11-29
- Make the past-24-hour access-log counts prominent as compact badges: comment attempts, login redirects, login IPs, visitor IPs and comment counts. Move the top 10 failed-request IPs into a small collapsible widget; remove the long gauge explanation.
- Correct misleading login wording: HTTP redirects from login POST requests do not prove successful authentication or identify a WordPress admin. Count 307/308 redirects as redirects too, and count distinct login IPs separately from failed-request IPs.
- Fix WordPress admin activity: Stream uses the connector column, not type. Read recorded action IPs and login events, including older logins that would otherwise be hidden by many later edits.
- Show recorded login history separately from retained WordPress sessions. Explain an empty session list without implying that the account never logged in. Actions with no recorded IP explicitly say so; no IP is guessed from another event.

## 2.23.15 — 2026-11-29
- Follow the refined gauge reference: a slim silver rim, white face, fine black outer ticks, green/yellow/red center sectors and a long straight tapered pointer with a narrow rounded counterweight.
- Keep the compact 110 px diameter and readable external titles, percentages and counts from 2.23.14.
- Includes the automatic update-discovery and settings-loading fixes from 2.23.13.

## 2.23.14 — 2026-11-29
- Make the round gauges half the diameter (110 px), with a compact right-hand column.
- Move titles, percentages and counts outside the SVG so text stays readable at the smaller size; simplify dial labels and enlarge supporting text.
- Includes the trusted-host settings crash and independent update-discovery fix from 2.23.13, plus the requested visitor/comment ratios and reference-style needles.

## 2.23.13 — 2026-11-29
- Fix the observed `ips.forEach is not a function` settings error: normalize resolved trusted-host IP lists before displaying or using them, including arrays, individual IP strings and indexed objects.
- Start the GitHub update check independently of dashboard initialization. A slow or broken settings load can no longer prevent an available release from being announced.
- Includes the round white gauges and tapered counterweight pointers from 2.23.12, with failed logins / estimated visitors and new comments / total comments ratios.

## 2.23.12 — 2026-11-29
- Replace the dark gauges with round white dials, a dark rim, correct colored arc geometry and a straight tapered needle with a rounded counterweight and center cap, following the pressure-gauge reference.
- Login gauge: failed login attempts in the last 24 hours divided by estimated visitors in the same period. Visitors are distinct IPs making successful GET requests; the display explains the limitations of this estimate.
- Comment gauge: actual WordPress comments added in the last 24 hours divided by total stored comments, including spam and trash. Submission attempts remain separately reported.
- Both dials use a 0–100% scale, amber from 10% and red from 25%. Readings above 100% remain visible while the pointer stops at the end of the scale. Missing or zero denominators show no comparison data.

## 2.23.11 — 2026-11-29
- Fix the standard and catalog ZIPs declaring the old extension ID in their metadata: they now correctly update stingyscan. The legacy ZIP still updates virustotal-extension in place.
- Refuse a build if the package folder and metadata IDs differ, so a successful download cannot silently target the other installation.
- Includes the admin details, external scanner settings, comment counts and gauge fixes from 2.23.10.

## 2.23.10 — 2026-11-29
- Restore WordPress admin accounts and external scanner settings (Google Safe Browsing, AVG and Avast) using the authenticated server role, independently of scanner detection and settings loading.
- Open admin accounts and access-log security details with the site; preserve their state across refreshes and prevent duplicate in-flight requests. Exclude trusted admin addresses from the account list.
- Keep login-session IPs visible alongside Stream activity and restore country names after details refreshes (when IP country lookup is enabled).
- Show both classic needle gauges on the right without clipping their values; flag possible distributed login attacks even when the share of all traffic is small.
- Show actual stored WordPress comment totals and comments added in the last 24 hours separately from attempted submissions in access logs. Include spam and trash; exclude pingbacks and trackbacks.

## 2.23.9 — 2026-11-29
- **Dr.Web and Sophos scanners:** Revisium / AI-Bolit replaced with two new independent file scanners. Dr.Web (Plesk Premium Antivirus for Servers) and Sophos Anti-Virus are auto-detected, shown in Settings → File scanners with enable/disable toggles, and appear as scan buttons in every site's details when installed and enabled. Both run *alongside* ClamAV/Maldet.
- **Fix scanner buttons:** clicking a file scanner button (ClamAV, Dr.Web, Sophos, Imunify) now correctly opens the scan result panel and shows the loading bar. The 2.23.6 "keep details open" change was reverted as it prevented the scanner panel from displaying.
- **Fix AVG/Avast logos and settings card:** brand icons for AVG and Avast are restored in site rows and in the External reputation section of Settings.
- **Trademark notice updated:** About now names Dr.Web (Doctor Web, Ltd.) and Sophos (Sophos Limited) instead of Revisium.

## 2.23.8 — 2026-11-29
- **Revisium / AI-Bolit scanner:** added as an independent file scanner that runs *alongside* ClamAV/Maldet. Specialised in PHP web shells, obfuscated backdoors and injected code. Auto-detected from common install paths; custom path configurable in Settings → File scanners → AI-Bolit path. Enable/disable toggle same as Imunify.
- **Logos on scan buttons:** each scan button (ClamAV, Maldet, Imunify, Revisium) now shows the product's 14 px brand icon before its label.
- **Trademark notice expanded:** "License and trademarks" in About now individually names every integrated product and its owner, including Revisium Antivirus, AI-Bolit, Linux Malware Detect, and states that all logos are the property of their respective owners.

## 2.23.7 — 2026-11-29
- **Access log — login pressure gauge:** the third column now shows a realistic analogue SVG gauge. The needle indicates the percentage of requests that were failed login attempts on a 0–25 % scale. Green zone (0–2 %) is normal, amber (2–8 %) is elevated, red (8–25 %+) is under attack. Visuals include a machined bezel, dark face with radial gradient, coloured arc sectors with edge shimmer, minor + major tick marks, a glowing needle with drop shadow, metallic centre cap, and a subtle glass-reflection arc.

## 2.23.6 — 2026-11-29
- **Calendar widgets side by side:** "Detection history" and "VirusTotal" date calendars now render horizontally next to each other instead of stacked. The widgets are smaller and more subtle (110 px wide, day number 40 px, softer shadow).
- **ClamAV/file scanner — keep details open:** clicking a file scanner button (ClamAV, Imunify, etc.) while the site detail tray is open no longer switches away from the VT details panel. The scan starts in the background and a toast notification appears when it finishes.
- **"31 days ago" wording:** relative time values that previously read "31d ago" now read "31 days ago" everywhere (site list, detection badges, VT analysis age, calendar footer).

## 2.23.5 — 2026-11-29
- **3D depth on site rows:** when a site row is expanded, it casts a downward box-shadow onto the detail tray. The detail tray uses a dark-to-grey gradient at the top plus an inset highlight line, making it visually lower than the site row above it.

## 2.23.4 — 2026-11-29
- **Collapsible sections:** toggle bar is now a prominent pill with background, hover effect and a smooth `›` arrow that rotates 90° when open. Content slides in with a brief fade+translate animation.
- **Fix JS syntax error:** missing ternary else branch in the logsec total-requests hint caused `Unexpected token ')'` and broke the page.

## 2.23.3 — 2026-11-29
- **Access log security scan — total requests:** a third metric card now shows the total number of requests in the past 24 hours alongside failed logins and botnet indicator. The card shows the percentage of requests that were a failed login attempt (e.g. "0.03% of requests were a failed login attempt (5 of 15,432)").

## 2.23.2 — 2026-11-29
- **WordPress admin → Login sessions:** the "Recent logins (active sessions)" fallback (shown when the Stream plugin is not installed) now groups sessions by IP address and displays the top 10 most frequent source IPs as a table (IP + country flag + trust badge + last login time + session count). The backend session limit was raised from 5 to 50 so there is enough data to aggregate. Country flags are filled in after the row re-renders.

## 2.23.1 — 2026-11-29
- **Access log security scan — top attacking IPs:** below the two overview metrics a ranked table now shows the top 10 source IPs, each with country flag (when geo lookup is enabled) and a trust badge. After the table loads, `vtGeoFill` fills in the country flags asynchronously.
- **Access log security scan — top attempted usernames:** a second ranked table shows the most-used usernames extracted from HTTP Basic Auth and URL query parameters (`log=`, `username=`, `user_login=` etc.). A note explains that POST body credentials are not visible in Apache/Nginx access logs.
- **Scan Monitor — log scans:** opening the access log security scan for a site now creates a *Log Scan* entry in the Scan Monitor (amber badge), showing the domain, elapsed time, and a result badge (failed-login count or clean). The entry expires after 30 s like other completed jobs.

## 2.23.0 — 2026-11-29
- **Settings → Trusted admin IPs** (new section with TOC entry): on/off toggle for IP-to-country country flag; textarea for trusted IPv4/IPv6 addresses (one per line); textarea for DNS hostnames (e.g. `office.digizaal.nl`) whose A/AAAA records are resolved server-side on every settings load, with a *Resolve now* button for an immediate re-resolve.
- **IP trust badges:** every IP address shown in admin logins, the access log, the Stream audit log and site history now shows a green *trusted* badge when the IP is in the trusted list, or an amber *not trusted* badge when any trusted IPs are configured but the IP is not in the list.
- **Geo IP toggle restored:** the country flag lookup (ipwho.is) is now a proper on/off setting in *Settings → Trusted admin IPs* instead of being always-on.

## 2.22.3 — 2026-11-29
- **Scan Monitor:** IP-to-country lookups (ipwho.is) now appear in the Scan Monitor as a first-priority item at the top of the active queue, with a teal accent. While lookups are running, the item shows the number of IPs being resolved and the current IP. When all are done it collapses to a single "X addresses resolved" line and expires after 30 seconds. The Scan Monitor button pulses while geo lookups are in flight.

## 2.22.2 — 2026-11-29
- **Date formatting:** all dates throughout the UI now use the browser's own locale instead of a hardcoded Dutch format. Added shared `fmtDT(ts)` and `fmtD(ts)` helpers; `last_scan_ts` (raw Unix timestamp) added to VT API response so JS can format it.
- **IP-to-country lookup:** now always enabled — the country flag and code appear next to every admin IP address in logins, access logs, the Stream audit log and site history without any setting toggle. The *Show country for admin IP addresses* checkbox has been removed from Settings.

## 2.22.1 — 2026-11-29
- **Site details → Access log security scan:** new collapsible section that scans the site's access log on demand and shows two metrics for the past 24 hours: *Failed logins* (count of POST requests to login paths that did not redirect, plus HTTP 401 auth failures) and *Possible botnet activity* (flagged when 5+ unique IPs each attempt a login). Each metric has an inline explanation of how the count is derived and what its limitations are.

## 2.22.0 — 2026-11-29
- **Settings → WordPress admin accounts:** new *Show country for admin IP addresses* checkbox. When enabled, StingyScan resolves each unique IP address in admin logins, access logs, the Stream audit log, and site history to a country flag and two-letter code (via ipwho.is — HTTPS, free, no API key). Off by default.

## 2.21.11 — 2026-11-29
- Internal version bump; no functional changes.

## 2.21.10 — 2026-11-29
- Internal version bump; no functional changes.

## 2.21.9 — 2026-11-29
- Internal version bump; no functional changes.

## 2.21.8 — 2026-11-29
- Internal version bump; no functional changes.

## 2.21.7 — 2026-11-29
- Internal version bump; no functional changes.

## 2.21.6 — 2026-11-29
- **Why? panel:** *Known to VirusTotal since* is now also a full calendar widget, styled in blue (matching VT's brand) instead of red, stacked below the red *First flagged* calendar. Both share the same torn-paper shape and footer age label.

## 2.21.5 — 2026-11-28
- **Fix:** Remove Google Fonts `@import` (Oswald) — the project has no external dependencies; calendar day/month now uses `'Arial Narrow','Impact',ui-sans-serif` system font stack.
- **Fix:** `shieldx` and `thumbup` icons now use `svgI()` (14×14 px) like all other icons in the project, instead of hardcoded 28×28 px raw SVG strings.

## 2.21.4 — 2026-11-28
- **Why? panel:** detection history shown as a torn-paper calendar widget with the day large, month/year below and "Xd ago · StingyScan" in a red footer; *Known to VT since* shown beneath it. Vendor rows now show a red shield pill for the verdict.
- **Scan Monitor:** close button (×) dismisses the panel; a *Scan Monitor* button appears in the tab bar when the panel is dismissed and scans are active, so it can be reopened.
- **Loading screen:** animated striped progress bar while waiting for scan data; sub-message updates with phase descriptions.
- **Responsive layout:** CSS breakpoints at 700 px and 480 px for narrow viewports and phones (hide Last scan column, compact toolbar, scrollable tabs, full-width Scan Monitor).
- *How asking for a review works* explanation only shown when at least one vendor is actually flagging the site.

## 2.21.3 — 2026-11-28
- **Why? panel:** the detection history dates are now displayed as a right-side column alongside the two yellow explanation paragraphs, matching their combined height. The column shows *First flagged* (StingyScan date) and *Known to VT since* (VirusTotal's `first_seen_date`) each with the date and age in days.

## 2.21.2 — 2026-11-28
- **Why? panel:** the *First detected* badge now shows two dates side by side: *First flagged (StingyScan)* from the site's history log, and *Known to VirusTotal since* from VT's own `first_seen_date` field (the date VT first observed the domain — not when it was first flagged, but the oldest anchor VT provides). The tooltip clarifies both. The `vt_first_seen` field is stored in the scan cache and populated on the next scan for each site.

## 2.21.1 — 2026-11-28
- **Why? panel:** a *⚑ First detected* badge in the header shows the oldest date StingyScan first recorded a flag on the site (from site history or detected entries). Each vendor in the Verdict column now shows *since DD-MM-YYYY (Xd ago)* for the date that specific vendor first appeared in the history. The dates are populated from the site's history log (loaded async on open) and fall back to the `detected_since` data already available on page load.

## 2.20.0 — 2026-11-28
- **Settings → VirusTotal → Resellers and customers may use my API key** (administrator, on by default). Off: a reseller or customer without a key of their own cannot use the administrator's key; they see a note to add their own key in their Settings.
- Rescans the server finishes (after you left the page) now use the key and the daily manual budget of the person who started them, not always the administrator's. Without a key (and no shared key) the rescan is taken off the queue, with a line in the log.
- **Fix:** Tools → Orphan databases: resellers and customers saw *No database details (administrator only)*. They now see the details of the orphan databases in their own subscriptions (database, tables, size, why orphaned, last ClamAV result, a link to the Databases page in Plesk); never another customer's. Back up and Scan with ClamAV stay with the administrator.

## 2.19.19 — 2026-11-28
- **Fix:** Settings: *E-mail sender* and the *Maintenance* group (Talk to mama, Log rotation) showed on the About tab instead of in Settings, and were missing from the Settings index (since 2.19.15, when Plesk notifications became a section of its own and closed the Settings page too early).

## 2.19.18 — 2026-11-28
- Tools: on each tool page the large icon sits top left, with the title, the explanation and the search bar to its right; the lists and tables start below it, at full width.

## 2.19.17 — 2026-11-28
- Tools: the large icon of each tool now sits left of the page title, instead of in a column that pushed the whole page to the right. *Admin changes* got a page title too.

## 2.19.16 — 2026-11-28
- Tools: each tool's page (Vendor requests, Pwned Admins, Admin changes, Orphan databases, Scan log) shows the icon of its card, large (8em) and in the card's colour, in a column to the left of the page. On narrow screens it is smaller and above the page.

## 2.19.15 — 2026-11-28
- Settings: the group *E-mail* is now **Notifications**, with three sections: **E-mail notifications**, **Plesk notifications** (now a section of its own) and **E-mail sender**. **Review requests** moved to *Reputation services*, under the services whose vendors you ask for a review.

## 2.19.14 — 2026-11-28
- Settings → Plesk notifications: the style choices now say what they do in Plesk: **Alert** is red and stays on screen until you close it; **Warning** (orange) and **Information** (green, not blue as 2.19.12 said) close by themselves.

## 2.19.13 — 2026-11-28
- Statistics → API usage today: each service now says when its "today" began (00:00 server time for AVG, Avast and Google; 00:00 UTC for the breach check, like its limit) and shows **yesterday's** total too, so a low number just after midnight is not mistaken for a missing count. The heading shows the server time.

## 2.19.12 — 2026-11-28
- Settings → Notifications → Plesk notifications: each kind (infected, suspicious, clean again, admin changes) has, on its own line, a choice of how it shows in Plesk (**Alert** red, **Warning** orange, **Information** blue; Plesk has no "success" style) and a **Test** button that sends one notification of that kind in that style. The separate *Send a test notification* button is gone.

## 2.19.11 — 2026-11-28
- Statistics: new **API usage today** at the top. VirusTotal with large rings (Auto, Manual left, VT quota, the daily limit and date), then every other online service that is switched on: AVG and Avast Web Shield, Google Safe Browsing and the breach check (XposedOrNot or Have I Been Pwned, administrator only), each with its requests today, its daily limit as a ring where there is one, and how many requests a minute it is allowed. Refreshed each time you open Statistics.
- Header: the *by Digizaal* link is gone (the maker is still in About).

## 2.19.10 — 2026-11-28
- Dashboard: the API usage rings (Auto, Manual left, VT quota, with the daily limit and date) moved from their own bar into the header, top right next to *by Digizaal*, at the height of the logo. They show on the Dashboard tab only; on narrow screens the limit and date are left out and the rings move below the title.

## 2.19.9 — 2026-11-28
- Scan Monitor: rescans the server finishes after you left the page now show what the server is doing: the site it checks now with its step (asking VirusTotal, VirusTotal analysing, fetching the report) and how long it takes, then the waiting sites with their place in line and when the next server run starts (or when a site left behind by a page is handed to the server). The summary counts them as *checking* and *queued*.
- Dashboard: those sites show *In queue #n (server)* or *Server: checking* in the table, with the Rescan button disabled, like rescans in the page.
- The server marks each site as done as soon as it has its result (not at the end of its run of up to 6 sites), and the page looks every 15 seconds instead of 30.
- README: FAQ on which sites are checked when, what happens to a rescan when you leave the page, and how to stop queued rescans.

## 2.19.8 — 2026-11-27
- **Fix:** Tools → Vendor requests: the **📋 text** popup fell behind Plesk's menu bars and its **Copy text** button was invisible (the popup sat outside the page's styles). It now opens on top, centred, with a visible **Copy text** button and a **Close** button.

## 2.19.7 — 2026-11-27
- Tools: the card icons are coloured without the tinted box behind them.

## 2.19.6 — 2026-11-27
- Tools: the big card icons are coloured again, each in its own tinted box (64 px).

## 2.19.5 — 2026-11-27
- Tools: the card icons are bigger (52 px instead of 24 px) and dark monochrome, without the coloured box behind them.

## 2.19.4 — 2026-11-27
- **Fix:** Dashboard: with *Collapsed* ticked, switching to *Sort* showed no sites (the folded-up customers kept their sites hidden, without headers to open them). Folding up now only applies in the *Grouped* view; *Sort* always shows every site, and *Collapsed* is hidden there.
- Dashboard: the search box has an **✕** to clear it, like the search in Tools → Vendor requests.
- Tools: new monochrome icons on the cards of Vendor requests, Pwned Admins, Admin changes, Orphan databases and Scan log.
- Plesk notifications: **Send a test notification** now sends an *Alert*, the same category as a site that became infected, so the test shows the way a real alert does. README: the category of each kind.

## 2.19.3 — 2026-11-27
- **Plesk notifications (the bell):** Stingy Scanner can show its news in Plesk's own notifications, with its logo: a site that became **infected** or **suspicious**, a site that is **clean again**, and **admin rights changed** on a site (Tools → Admin changes). Choose the kinds in *Settings → Notifications → Plesk notifications* (default: infected, suspicious and admin changes); Plesk can also switch each kind off under *Tools & Settings → Notifications → Panel*. Several status changes become one notification per kind, within 5 minutes; a click opens Stingy Scanner. *Send a test notification* checks it. For the administrator (Plesk shows panel notifications to administrators).
- **Settings → Access for resellers and customers** (administrator): switch Stingy Scanner off for resellers and/or customers. The entry disappears from their Plesk menu, the page refuses them, and they get no e-mails from it; the sites are still scanned for you.
- Dashboard: the **Collapsed** checkbox (Grouped view only) sits in the toolbar again, after *Grouped | Sort* and before the loading status (*All loaded*), in the normal font; when there is not enough room, they wrap to the next line together.

## 2.19.2 — 2026-11-27
- **Fix:** several buttons and search boxes did nothing, because the page could not reach their function:
  - Tools → **Vendors**: the search (it now filters while you type) and *Refresh*;
  - Tools → **Admin changes**: the search and the *All / Pending / Approved* buttons (the cursor stays in the search box);
  - Status changes: *Show all*;
  - Settings → Quarantine: *Cancel*;
  - a site's file actions: *cancel*;
  - a site's WordPress admin accounts: *Retry* and reload (↺).
- README: a section about **Tools → Vendor requests**, and the Tools tab, Orphan databases and alphaMountain's form address brought up to date.
- README: a new **FAQ** (who decides the verdict, a site that turns red because VirusTotal added a vendor, still red after cleaning, AVG's alert ID, what Stingy Scanner changes by itself, orphan databases and VirusTotal, the clean line in Statistics).
- *Why?* panel and README: the overall verdict is VirusTotal's, not Stingy Scanner's. One vendor that calls a site *malicious* makes it infected; a vendor that VirusTotal **newly adds** and that already had the site on its blocklist can turn a site from suspicious to infected overnight without a new infection. The panel explains this and how to check it.
- **Statistics:** the line chart has a **logarithmic scale** (default; *Linear* switches back), so the infected and suspicious lines stay readable next to the hundreds of clean sites. *Clean sites* in the chart are all sites that are not flagged, at today's number of sites: days that counted fewer sites (WordPress sites only, or sites not checked yet) no longer make the line jump; the tooltip shows the number recorded that day.
- **Statistics:** the chart opens on **2 months** (your choice of range is remembered) and also shows the **clean sites** (dashed green line). Click a line name in the legend to hide or show it: the scale adapts, so with *Clean sites* hidden the infected and suspicious lines fill the chart again. Hovering shows a dot on every line for that day; a click pins the day (click again to release). The suspicious line is a darker amber, easier to see.
- **Fix:** Tools → Vendor requests said *No sites are currently flagged by any vendor* when it was opened before the scan results had loaded, and stayed that way. It now says *Loading the scan results…* and shows the vendors as soon as they are in.
- **Fix:** Tools → Vendor requests: *Copy … URLs* did nothing (the list of addresses broke the button). It is now **Copy N domain names** and copies the shown domain names one per line (search applied). Each site also has a small copy button next to its name.
- **Vendor data in one file: `vendors.json`.** Every vendor's false positive form (or e-mail address), how the request goes (`form`, `prefill`, `email`), which fields are filled in, what is copied on click, and advice, are now in `plib/library/vendors.json` (105 vendors) instead of spread over the page code. One generic link builder uses it, so AVG, Fortinet, alphaMountain, Gridinsoft and G Data are no longer special cases. A copy in the data folder (`/usr/local/psa/var/modules/stingyscan/data/vendors.json`) is used instead when it is there; without either file the built-in list of addresses is used. See the README.
- **G Data:** *request a review* opens G Data's URL form (submit.gdatasoftware.com/url) and copies the text; the advice says what to fill in (the site address, the first option, *Website* in the list, `https://virustotal.com`). G Data first asks for consent and an "I am human" check, which stays yours to do.
- E-mail review requests now use the ready-made text (with your signature) as the body.
- **Ready-made texts for review requests:** next to every *request a review* there is **📋 text**. It opens a panel with a polite, factual request for the form's description box (the site, the vendor's classification, the VirusTotal link and your signature) that you can edit, copy with one click, or replace with **another wording**. For Fortinet and alphaMountain the text is also copied when you click *request a review*. Copying now also works inside the Plesk frame (it tried the clipboard function first, which Plesk's frame often refuses, and then showed the text in a message you could not copy from). Check it before you send it: it says the site was checked and cleaned.
- **Settings → Review requests:** your name, company and e-mail address for review requests (per user). Used in the texts and filled in on the forms that allow it. Without a company name, the domain of your e-mail address is used.
- **alphaMountain** and **Gridinsoft:** *request a review* opens the vendor's form (alphaMountain: its new ticket form on Freshdesk) and copies the text for the description at the same click. Both forms were tested in a browser: they take no values from the address (Gridinsoft's page only reads a token from it), so they cannot be filled in from here.
- **Fortinet** (the vendor most often asked here): the Malicious URL Appeal form opens with the URL, your name, e-mail and company filled in, and the text for the comment box is copied when you click (that box cannot be filled from outside). Researched for the vendors that flag sites most on this server: only AVG and Fortinet accept filled-in fields; Gridinsoft, alphaMountain, CRDF, CyRadar, Chong Lua Dao, G-Data, Lionic and Webroot don't, so they get the copied text.
- **AVG: false positive form filled in for you.** AVG has a new form (avg.com/en-ww/report-false-positive), and it takes its field values from the address. *Request a review* / *report a false positive* for AVG now opens it with **Website** chosen and the site address, your e-mail address (Settings → Review requests, the notification address, or your Plesk address), AVG's detection name (`URF…`), the **alert ID** and a description filled in; you only tick the reCAPTCHA and click Send (the form is never sent by Stingy Scanner). Each site has an **Alert ID** box next to the AVG link: copy the ID once from AVG Web Shield's block page and it is remembered.
- **Tools:** *Vendors* is renamed **Vendor requests** and comes first (card and navigation). *Orphan databases* is always listed, right from the start, instead of appearing once the data is loaded.
- **Vendor requests:** each vendor has a clear step-by-step box: make sure the site is clean, how to ask (form with the address on the clipboard, or a ready e-mail, or no known form), what this vendor asks for, and what to click when the vendor answers; with how many sites were requested and confirmed. The AVG / Avast advice now explains the **Web Shield alert ID**.
- **Database scan with real progress:** *Scan with ClamAV* (Tools → Orphan databases) now runs in the background. The Scan Monitor shows the real progress of the dump (*table 12 of 34*, megabytes written, time), then *ClamAV is scanning the 8.4 MB dump* with a moving stripe instead of a made-up percentage (ClamAV reports nothing until it is done). Afterwards it shows the figures: tables, rows (MySQL's estimate), size in the database, dump size and time, scan engine and time, ClamAV signature version. The log line and the ClamAV column show them too. If you leave the page during a scan, it continues on the server and is picked up the next time the page opens.
- Settings: every **Save settings** button shows what happens: *Saving…* with a spinner, then a green *✓ Saved* or a red *✕ Not saved*, and a message at the bottom of the screen (before, the message only showed at the top and bottom of Settings, often out of view).
- **Fix:** Settings → **Trusted admin addresses** and *E-mail me when admin rights change* were never saved (the field was empty again after saving), so trusted addresses were never approved automatically or left out. The same was true for *Show a Delete button for admin accounts* and the WordPress admin account scan switch. All four are saved now.
- **Fix:** Tools → Vendors showed `[object Object]` as the verdict of AVG / Avast; it now shows the classification and the detection code, e.g. *Botnet (URF9C02CF8BEEAC615-0200)*. Google Safe Browsing shows its threat types instead of *unsafe*. Sites that only Google or AVG / Avast flag (VirusTotal clean) are listed in Vendors too.

## 2.19.1 — 2026-11-27
- **Tools → Orphan databases redesigned:** one row per database with its own columns for **Database**, **Tables**, **Size**, **Why orphan**, **Reputation** and **ClamAV**; click any column heading to sort (largest first by default). A **keyword search** of its own filters on domain, database, table prefix and subscription (the search box of the site list still applies here too).
- **Scan with ClamAV** for an orphan database (administrator): the root helper makes a temporary SQL dump in the root-only folder `/var/lib/stingyscan`, scans it with ClamAV (clamd, or clamscan with higher size limits for large dumps) and deletes it again right after, also when the scan fails. Nothing is written in the site's folders; only the result is kept (date, size, what was found) and shown in the ClamAV column. A scan error is reported as an error, never as clean. For a database that a live site shares, only the old tables are scanned.
- A database scan is shown in the **Scan Monitor** (running, then the result or the error) and written to the **Scan log** (result, dump size, engine, duration, who) and to the site's **history**; a failed scan is logged too.
- Dashboard: the *Orphan DBs* button in the site list toolbar is gone; the orphan databases are in Tools → Orphan databases.
- **Orphan databases are no longer checked by VirusTotal** (their hostnames don't exist in DNS): no Rescan button and no Reputation column, the server refuses a VirusTotal check or rescan for them, and the 5-minute task takes any that are still in the rescan queue out of it. This saves VirusTotal quota for the real sites.
- The orphan table has no fixed column widths, so it fits narrow screens; long names wrap, and the action buttons are stacked one per line.
- Tools → Admin changes: in *Same address, admin on sites of different customers* the address column has a fixed width (a long address wraps), so the sites line up.
- **Dashboard → Grouped → Collapsed:** a checkbox on the line below the toolbar, shown only in the *Grouped* view (the button was renamed from *Group*), folds up every customer in the site list; each customer's header still shows how many of its sites are flagged. Click a customer to open or close it; the choice is remembered in the browser.
- **Tools → Vendors:** a keyword search for vendor names and domains (every word must match), so you can quickly find a site to request a review or confirm a delisting. The sites under each vendor are indented, so the vendor names stand out.
- **Tools → Scan log:** a find box: shows only the lines with all the words and highlights them.
- **Pwned Admins:** the **Trusted admin addresses** from Settings (your own and your agencies') are left out: not shown and not checked with the breach service. An address you added by hand in Pwned Admins stays.
- **Settings → File scanners:** shows how recent the **latest definitions** are for ClamAV, Maldet and Imunify (orange after 3 days, red after 7, with how to update them).

## 2.18.8 — 2026-11-27
- **Statistics tab always visible:** the tab no longer hides until settings finish loading — it is shown immediately when the page opens.
- **Settings index appears instantly:** the contents list at the top of Settings is now built from the static page structure at load time, so it appears without waiting for domain data. Dynamic sections (quarantine, mail sender, log rotation) are added once settings finish loading.
- **Faster initial load:** the full scan results (`action=all`) and settings (`action=get-settings`) are now fetched in parallel instead of sequentially, cutting the wait on servers with many domains roughly in half.

## 2.18.6 — 2026-11-27
- **Vendors tool:** new entry in the Tools tab showing every security vendor that flags one or more of your sites, sorted by number of flagged sites. Under each vendor the flagged domains are shown as coloured chips (red = infected, orange = suspicious). A **Copy URLs** button copies all flagged site addresses at once — handy for vendors like CRDF / Fortinet whose form accepts multiple URLs in one go. Clicking a site name switches to Overview and opens that site's Why? panel. Includes VirusTotal vendors, Google Safe Browsing and AVG / Avast.

## 2.18.4 — 2026-11-27
- **Persistent tools navigation:** a horizontal nav strip stays visible at the top of every tool (Pwned Admins, Admin changes, Orphan DBs, Scan log) so you can jump directly to another tool without going back to the grid. Badges on the nav items mirror the card badges (orange count for pending admin changes, red for pwned admins, gray for orphan databases). The old ← Tools back links are removed.

## 2.18.3 — 2026-11-27
- **Vendor delisting confirmation:** after a review request is accepted and the vendor delists your domain, click **✓ delisted** in the Why? panel to record the confirmation. The orange "Requested" pill turns into a bold green "✓ Delisted [date]" badge; the vendor row gets a "✓ delisted" label; and the confirmation is added to the site's history. Click *undo* if you recorded it by mistake.

## 2.18.2 — 2026-11-27
- **Admin changes now visible to resellers and clients:** each role sees only the changes on their own sites. Approve and Explain work for resellers and clients too (domain ownership is verified server-side).
- **Admin changes redesigned:** domain-grouped view with a search bar and All / Pending / Approved filter. Domains with pending changes sort to the top. The "Scan now" button is only shown to administrators.

## 2.18.1 — 2026-11-27
- Statistics stays as its own tab (reverted from Tools card in 2.18.0).

## 2.18.0 — 2026-11-27
- **Tools tab:** Pwned Admins, Admin changes, Orphan databases and the Scan log moved from separate tabs into a single **Tools** tab. Statistics stays as its own tab. The Tools tab opens to a card grid — each tool has an icon, a short description and a live badge showing the number of items that need attention. Clicking a card opens that tool with a **← Tools** back link. The Tools tab itself shows a red badge when admin changes are waiting to be reviewed.
- **Dashboard:** When admin changes need review, a compact alert bar links directly to Tools → Admin changes. The *Orphan DBs* filter button in the site list toolbar now navigates to Tools → Orphan databases instead of hiding the site table.

## 2.17.1 — 2026-11-26
- **Plesk Extensions Catalog edition** published with every release: `stingyscan-catalog-<version>.zip` (see below).
- **Database backup (Orphan DBs) uses Plesk's own `plesk db dump`:** the root helper no longer reads the Plesk database password (`/etc/psa/.psa.shadow`) or uses `mysql`/`mysqldump` directly. A backup of only the tables with one prefix skips the other tables with `--ignore-table`; a database with unusual table names is refused (back it up in Plesk instead).
- Settings → External reputation checks (AVG & Avast): a clear note that these checks use **undocumented endpoints** of Gen Digital and are **experimental** (may change, be limited or stop without notice; off by default; a hint, not proof).
- Privacy policy and README: the update check (GitHub) and the installation statistics ("Talk to mama") are marked **GitHub edition only**; the Plesk catalog edition sends nothing to Digizaal and does not contact GitHub.
- The extension's name in Plesk and in the catalog is now **Stingy Reputation Scanner** (was *Stingy Scanner by Digizaal*), the same as the header in the extension. The `meta.xml` description mentions Joomla, Drupal and the hourly admin check, and *Pwned Admins*.
- `meta.xml` declares **Linux only** (`<os>unix</os>`); the catalog description says Plesk for Windows is not supported.
- **Security (root helper `site-scan`):** root no longer writes anywhere a less trusted user could have put a link. Database backups are written into the private folder by the site user itself (root's database password is not passed on). Scan results are written as new files and renamed into place, the scan lock moved to the root-only `/var/lib/stingyscan`, and the request rate limiter runs as the panel user. WP-CLI and file actions only run as a real site user (uid 1000 or higher), never as a system account such as `psaadm` or `nginx`. A Laravel `.env` that is a link is skipped. The helper's description lists every command and these rules.
- Vendor table (*Why?*): a short explanation above it: *request a review* opens the vendor's form and copies the site address to the clipboard, and every request is remembered for the site (date, who, history), with *denied* and *undo*.
- **Plesk catalog edition:** `bash build.sh catalog` builds `stingyscan-catalog-<version>.zip` from the same code (`VtEdition::CATALOG`): no updater of its own (Plesk updates catalog extensions; no GitHub check, no `sbin/extension-update`), no installation statistics (`VtStats` is not in the package), and it does not uninstall the old VT Site Scanner by itself.
- The demo-data script for the trend graph is no longer in the extension package: it moved to [`tools/seed_demo_history.php`](tools/seed_demo_history.php) in the repository. Copy it to the server to use it (see the README); it uses the installed extension's library.

## 2.17.0 — 2026-11-26
- **Installation statistics are now off by default (opt-in).** Nothing is sent to Digizaal until the server administrator ticks *Settings → Maintenance → Talk to mama: Share installation statistics* and saves. This also applies after an upgrade: a server where the setting was never saved explicitly stops sending. A server where the administrator ticked it keeps sharing.
- **Privacy policy** for the extension: [PRIVACY.md](PRIVACY.md), also online at <https://www.digizaal.nl/stingy-scanner/privacy/>. It lists what stays on the server, what goes to which service, and what the optional statistics contain, why, where they are stored and for how long.
- **Plesk Extensions Catalog:** `meta.xml` has the product page (`url`, `help_url`), the support page (`support_url`) and the privacy policy (`privacy_policy_url`); the package contains `DESCRIPTION.md` (the catalog description), `CHANGES.md` (this changelog) and `PRIVACY.md`, and three catalog screenshots of 1024×768 in `_meta/screenshots/`.
- Product and support page: <https://www.digizaal.nl/stingy-scanner/>. The extension has a **Help and support** card with links to it and to the privacy policy; the README links to it too.

## 2.16.2 — 2026-11-26
- **Fix:** *Delete* and *Reset pwd* for a site's WordPress admin accounts always failed with *WordPress path not found on disk*. The path is now passed to the root helper (`site-scan wpuser`), which runs WP-CLI as the site's user, the same way as the Pwned emergency reset. Both also log the account out everywhere.
- **Delete is off by default:** Settings → WordPress admin accounts → *Show a Delete button for admin accounts*. When it is on, *Delete* has to be clicked twice; the server refuses a delete while the setting is off.
- README: new screenshots of **Pwned Admins**, **Admin changes** (with Explain) and a site's **WordPress admin accounts** with red signals and grey hints, and a new Settings screenshot with the index; the intro, features and Settings section describe the current functionality (placeholder names in all screenshots).
- Settings: every section and group heading has an **↑ Index** link back to the index at the top. The statistics section is listed in the index as *Talk to mama (statistics)*.
- **Installation statistics ("Talk to mama"), on by default:** Settings → Maintenance → *Talk to mama: Share installation statistics*. Once a week the 5-minute task sends the server's host name, the version, the number of hosted websites and a random installation ID to stats.digizaal.nl. Nothing else; never domain names, customers, API keys or scan results. Untick it and save to stop. Settings shows what is sent, from the server itself. See the README.
- Settings: the checkbox next to a long text is no longer squeezed (all checkboxes in Settings).
- **Collector** for those statistics in `collector/` (separate from the extension package), for stats.digizaal.nl: PHP and MariaDB, validation of exactly the documented fields, rate limits, one row per installation, a retention period (90 days) and a private dashboard with an overview, a trend chart of active installations, versions and hosted websites. Ready for more open-source programs: each is a project with its own fields in the config.

## 2.16.1 — 2026-11-26
- Settings: **Breached admin accounts** moved to the *Sites* group, right below *WordPress admin accounts*.

## 2.16.0 — 2026-11-26
- **Admin changes:** every hour Stingy Scanner compares who has admin rights on each WordPress site with the scan before, and reports what changed: a **new admin**, an **existing account made admin** (with its previous role), **admin rights without the administrator role** (capabilities given to an account or a custom role), a **role that got admin rights**, a new **Multisite super admin**, an admin's **e-mail address changed** and a **new application password**. Joomla, Drupal, Wotan, Nextcloud, WHMCS and Laravel admins are compared too. The first scan is the baseline.
- **Dashboard → Admin changes** lists the changes to review, with **Approve** and **Explain**: the requests to the admin screens in the site's access logs around that time (with IP address), the Stream plugin's audit log, and the account's logins. Each change is e-mailed once (Settings → WordPress admin accounts → *E-mail me when admin rights change*). **Scan now** compares right away.
- **Trusted admin addresses** (Settings): your own and your agencies' addresses or `@domains`; their changes are approved automatically. An untrusted address with admin rights on sites of **different customers** is shown as a hint.
- Site details, WordPress admin accounts: **red** badges are strong signals (a change, a breach, a new account), **grey** badges only hints (generic name, free or unrelated e-mail domain); only red ones count as *to review*. Each account shows since when it has admin rights and how. Accounts with admin rights but without the administrator role are listed too.
- **🛠 Fix** for a pwned admin, in a site's admin accounts (instead of *Reset pwd*) and in Pwned Admins (now a clear red button): opens the Fix panel to warn the administrator or reset the password in an emergency.
- README: a new section *What makes an account suspected*.

## 2.15.0 — 2026-11-26
- Site details: the vendor table first lists the **VirusTotal vendors** that flag the site (with how many of all VirusTotal vendors), then the **extra services** switched on in Settings (Google Safe Browsing, AVG, Avast), each group under its own heading.
- Pwned Admins: the first column (e-mail address, or site in the Group view) is wider.

## 2.14.1 — 2026-11-26
- Site details: the note *Already cleaned the site, and it is still red or orange?* is only shown for an infected (red) or suspicious (orange) site, or when a vendor flags it; no longer for clean sites.

## 2.14.0 — 2026-11-26
- Settings: the section *Breach data* is now called **Breached admin accounts**.
- When it is switched **Off**, the **Pwned Admins** tab is hidden for every user (right away after saving, and on every page load). Choosing XposedOrNot or Have I Been Pwned brings it back.

## 2.13.1 — 2026-11-26
- Settings: the section *External sites* is now called **Add custom not hosted domains**. In the site list these sites are still marked *External*.

## 2.13.0 — 2026-11-26
- **Settings has a table of contents** at the top, with a link to every section, and the sections are grouped: *Reputation services* (VirusTotal, Google Safe Browsing, AVG & Avast, Breach data), *Sites* (Sites to scan, External sites, WordPress admin accounts), *On this server* (File scanners, Quarantine), *E-mail* (Notifications, E-mail sender) and *Maintenance* (Log rotation). Only the sections you can use are listed.
- **Settings → Breach data** (new section): the choice of breach service (Off, XposedOrNot, Have I Been Pwned) and the Have I Been Pwned API key moved here from the Pwned Admins tab. That tab now shows which service is in use, with a link to the setting.

## 2.12.1 — 2026-11-26
- The Pwned? tab is now called **Pwned Admins** and is the second tab, right after Dashboard.

## 2.12.0 — 2026-11-26
- **Scan Monitor: Skip** a single waiting entry. Every entry that is still waiting has a *Skip* button: a VirusTotal rescan waiting for its turn (it is taken out before it costs a VirusTotal call), a rescan waiting in the server queue for cron, and a Pwned? test waiting for the request limit of the breach service (when *Check N addresses* runs, it goes on with the next address). *Cancel waiting* still takes out all waiting rescans at once.

## 2.11.1 — 2026-11-25
- Settings → E-mail sender: the address field is wider, so long addresses are fully visible.

## 2.11.0 — 2026-11-25
- **Settings → E-mail sender** (administrator): the address and name every e-mail of Stingy Scanner is sent from (Pwned? warnings and status notifications), for example *webmaster@example.com*. It is also the envelope sender, so receiving mail servers check SPF, DKIM and DMARC against it. Empty = the administrator's Plesk address, as before.
- **Check SPF, DKIM and DMARC** for that address, live from the server: whether SPF allows the server that really sends the mail (the relay host when there is one), whether this server signs the domain's mail with DKIM and the published key matches, and the DMARC policy, each with what to change. **Send test** sends a short test e-mail from it.

## 2.10.0 — 2026-11-25
- **Pwned? lists more systems:** administrators of **Nextcloud / ownCloud** (group *admin*; e-mail address and last login from the user preferences), **WHMCS** (active staff accounts; last login and IP address from the admin log; a custom admin folder is followed) and **Laravel** apps that have their own `admins` table (the app's `public/` folder is the site's document root) are listed and tested too, and can be warned by e-mail. An emergency reset is still WordPress only.

## 2.9.3 — 2026-11-25
- Sites installed in a folder of a domain (for example several Joomla sites in `example.com/shop`, `example.com/demo`) are shown with that folder: in the Pwned? list (a small label with the folder), the fix panel and the e-mails, instead of only the domain name. The links already went to the right folder.

## 2.9.2 — 2026-11-25
- Wotan sites: the *Forgot password* link in the Pwned? e-mails now goes to `/login/forgotpassword/`.

## 2.9.1 — 2026-11-25
- Fix… panel: in the e-mail preview the buttons and links are grey and cannot be clicked (they would open the customer's site); the real e-mail is unchanged.

## 2.9.0 — 2026-11-25
- **Fix… has two options.** **Warn** (the default) only sends an e-mail and changes nothing: it asks the owner to check the account and change the password, with *Log in and change password* and *Forgot password* links per site; it covers WordPress, Joomla, Drupal and Wotan sites. **Emergency: reset and warn** resets the WordPress password, logs the account out everywhere, and sends an e-mail that explains why it was reset. Both can be previewed and sent as a test; the address is then marked *warned* or *reset*.
- Both e-mails show **per site what is known about the account**: last login with date and IP address (from WordPress' login sessions, or a logging plugin such as WP Last Login or Stream; Joomla and Drupal store it themselves), active login sessions, the last page or post edited, and when the account was created. *If you do not recognise a login, contact us right away.*

## 2.8.1 — 2026-11-25
- E-mails and links name the server **as you open it** in the browser (for example *server22.example.com*), with the machine's internal name in brackets when it differs: in the Pwned? fix e-mail ("Sent by the hosting server …"), the fix panel, the notification e-mails and their link to Stingy Scanner. The name is remembered each time the administrator opens Stingy Scanner.

## 2.8.0 — 2026-11-25
- **Pwned? covers more than WordPress:** administrators of **Joomla** (groups *Administrator* and *Super Users*), **Drupal** 7–11 (role *administrator* and user 1) and **Wotan / phpwotan** (users with admin rights, directly or through their group) are listed and tested too, with a small label showing the system. Only the install in a site's document root counts, so old copies next to it are skipped; only databases on this server are read, read-only.
- *Fix…* resets WordPress passwords only; accounts in other systems are listed in the fix panel to change by hand.

## 2.7.1 — 2026-11-25
- The name next to the shield at the top of the page is now **Stingy Reputation Scanner**; the line under it no longer repeats "reputation scanner".

## 2.7.0 — 2026-11-25
- **Fix a pwned address** (administrator): *Fix…* next to a pwned administrator address in the Pwned? tab. It resets that administrator's password on every WordPress site where the address is administrator (to an unknown random password, with WP-CLI as the site's own user), logs them out everywhere, and e-mails them: which breaches their address is in (every breach with year, what leaked and how the passwords were stored), why the password was reset, and per site a link to choose a new password themselves. Nobody knows the new password.
- The panel shows the sites, a preview of the e-mail, and **Send test** to any address: the test is marked as a test and changes nothing. The real action asks for confirmation first, and the address is marked *fixed* with the date.

## 2.6.8 — 2026-11-25
- Settings: section names (Notifications, Sites to scan, …) are larger with a blue bar, and the content of each section is indented below its name.

## 2.6.7 — 2026-11-25
- Pwned?: every breach shows its **year** (for example *Collection-1 (2019), MyHeritage (2017)*), newest first, with the kind of data that leaked on hover. With Have I Been Pwned the date comes with each result; XposedOrNot only gives breach names per address, so there the dates come from its public list of breaches, fetched once a week. A site's WordPress admin accounts show the years too.

## 2.6.6 — 2026-11-25
- About tab: instead of the maker, it now explains what happens when a WordPress administrator is pwned (infection, blocklists and web shields, e-mail refused because it mentions a listed site), what Stingy Scanner does about it, and that it runs entirely on free APIs, optionally with Imunify, Maldet or ClamAV.

## 2.6.5 — 2026-11-25
- New subtitle under the name: *Reputation scanner for every website on this server: finds malware, phishing and hacked admin accounts, and helps a site win its good name back after an attack* (also on the Stingy Scanner button in Plesk).

## 2.6.4 — 2026-11-25
- Pwned?: the red shield of a pwned address is twice as large.

## 2.6.3 — 2026-11-25
- Gridinsoft review tip: the form works without an account only for an e-mail address that was not used there before; otherwise you need a free Gridinsoft account.

## 2.6.2 — 2026-11-25
- **Pwned? tests in the Scan Monitor:** every address sent to the breach service shows up there (red *Pwned?* label) with the wait for the request limit and the result (*Pwned: 3* or *Not pwned*). A short wait for the limit is now waited out instead of stopping.
- XposedOrNot allows only about 25 tests an hour (above that it asks to wait half an hour), so tests are now spread out: one every 2½ minutes at most, and the 5-minute background task tests untested addresses on its own, so nobody has to keep the page open. When the service asks for a long wait, the message says so instead of calling it the daily limit.
- The category for addresses that were not tested yet is called **Not tested** (next to Pwned and Not pwned).
- Documentation: Stingy Scanner described as what it has become, a reputation scanner and a helper to get a site's good name back after an attack; a new Pwned? section on why breached admin addresses matter and what to do about them.

## 2.6.1 — 2026-11-25
- **Pwned?** works like the site list: a **search** box (site, customer, login, e-mail address or breach name), filter buttons **All · Pwned · Not pwned · Not tested** with their counts, and **Group / Sort**. *Group* shows one block per WordPress site; *Sort* shows each e-mail address once, with every site it is administrator of, sortable by address, number of sites or number of breaches.
- A pwned address shows the same **red shield** as in a site's WordPress admin accounts, and is printed in red.

## 2.6.0 — 2026-11-25
- **Pwned?** tab next to Statistics: the administrator accounts of every WordPress site in one list, with whether each e-mail address is in a known data breach (breach names and years). *Only pwned* shows just the ones that need a new password. Each address is checked **once** and never again; **Check N addresses** does the rest within the rate limit, and the nightly run checks new ones.
- Add **other e-mail addresses** by hand in the Pwned? tab, and remove them again.
- **Breach data from** XposedOrNot (free, default) or Have I Been Pwned (your own key), or Off; chosen by the administrator in the Pwned? tab. The *WordPress admin accounts* section of a site uses the same results, so an address is never asked twice (results of the 24-hour cache of 2.5.7 are taken over).
- **External sites:** watch the reputation of sites hosted elsewhere (Settings → External sites). VirusTotal, Google Safe Browsing and AVG / Avast check them like the other sites; they are listed under Infected, Suspicious or Clean with an **External** mark, and can be removed in Settings or from their details. File scans and Pwned? do not apply to them.

## 2.5.8 — 2026-11-25
- **Fix: OTA update failed silently on some Plesk versions.** The self-install button used `--upgrade-url`, which is not a valid Plesk CLI flag on all versions; Plesk would exit 0 without installing anything. The updater now downloads the zip first and runs `--upgrade` with a local file, which works on every supported Plesk version.

## 2.5.7 — 2026-11-25
- **XposedOrNot breach check** (replaces EmailRep.io and HIBP). Each WordPress admin email is now checked against XposedOrNot — free, no API key needed, 25 checks/hour per server. The red badge shows the breach count; hover shows the breach names (e.g. "Adobe, LinkedIn, Dropbox"). Results are cached 24 hours.

## 2.5.6 — 2026-11-25
- **Have I Been Pwned v3 breach check.** Replaces EmailRep.io. Each WordPress admin email is now checked against the actual HIBP database — the same source everyone checks manually. The red badge shows the breach count; hover shows the breach names (e.g. "Adobe, LinkedIn, Dropbox"). Results are cached 24 hours. Requires a HIBP API key in Settings (personal plan, $3.50/month from haveibeenpwned.com). Without a key the check is skipped.

## 2.5.5 — 2026-11-25
- **Collapsible cleanup steps and site history.** In the Details panel of a flagged site, the "How to clean up" numbered steps and the "History of this site" section are now collapsible. Both always appear at the bottom. All collapsible sections (including WordPress admin users) now have a larger, more prominent ▶/▼ arrow in accent blue.

## 2.5.4 — 2026-11-25
- **Free breach check via EmailRep.io.** Each WordPress admin email is automatically checked against EmailRep.io (free, no key required, 100 checks/day). A red "Credentials leaked" or "Found in data breach" badge appears when an email was found in known breach data; results are cached 24 hours. An optional free EmailRep.io API key raises the limit to 1000/day.
- **Fix: "Invalid database or table prefix"** for sites whose database name contains a hyphen (common in Plesk-generated names). The validation regex now allows hyphens in database names.

## 2.5.3 — 2026-11-25
- **Have I Been Pwned integration** (replaced in 2.5.4 by EmailRep.io). Add a HIBP API key in Settings → WordPress admin user detection. Each admin email is then checked against the HIBP database; a red badge appears if the address was found in a known data breach, with the breach names as a tooltip. Results are cached 24 hours.
- **Fix: Reset password / Delete returned "invalid parameters"** — the POST parameter was named `action`, which Plesk's router reserves for routing. Renamed to `act`.
- **Delete tooltip** shows which admin will receive the deleted user's posts and pages (or warns when there is no other admin).

## 2.5.2 — 2026-11-25
- **WordPress admin user detection.** A site's Details panel now shows all WordPress administrator accounts and flags suspicious ones. Four heuristics: account younger than 30 days, generic/bot-added username, free email provider, and email domain unrelated to the site. Each flag comes with a full explanation. Requires the administrator role; can be switched off in Settings → WordPress admin user detection.
- **Delete or reset password** for a flagged (or any) admin user, using WP-CLI. Reset shows the new random password once; it is never stored. Useful when a pwned password may have given an attacker access to every site on the server.
- **Pwned password warning** in the WP admin section and in the flag details: even a known legitimate admin account is dangerous when its password appeared in a data breach — the attacker can log in and infect all sites on the server.
- **AVG / Avast false-positive help**: the contact tip for AVG now explains that the whitelist form requires a browser extension ID that is only visible inside the full AVG Browser app (not a Chrome extension). Same context added for Avast.

## 2.5.1 — 2026-11-24
- Installing or upgrading to Stingy Scanner now automatically removes the old VT Site Scanner extension (`virustotal-extension`) if it is still installed. Settings, results and history are copied over first.

## 2.5.0 — 2026-11-24
- Dashboard budget strip replaced by three compact donut charts: **Auto** (blue), **Manual left** (green) and **VT quota** (amber), with the daily limit and date alongside.
- File scanner jobs in the Scan Monitor now show real progress: ClamAV reports *X of Y files · ~N min left*; Imunify shows its own phase and percentage. Duration is shown when the scan finishes.

## 2.4.1 — 2026-11-23
- The **Error** filter button above the site list is gone. Sites without a result still show *No result* in the list and can be rescanned from their row.

## 2.4.0 — 2026-11-23
- A file that is quarantined or cleaned **no longer counts as infected**: the *files infected* badges and counts go down right away, and the file stays in the list, struck through, with Restore / Undo. After a restore it counts again. Imunify results also skip files that no longer exist.
- **Quarantined files are deleted after 30 days** (Settings → Quarantine; 0 = keep them until you delete them), by the nightly scan. Each site's list of quarantined files shows the date.
- **Delete** a quarantined file for good from the site's details, or **Delete all quarantined files** in Settings → Quarantine, which also shows how many files (and how much space) are in quarantine. Both ask first and warn that deleted files cannot be restored. Every deletion is in the site history and the log.

## 2.3.0 — 2026-11-23
- **Real progress for file scans.** A ClamAV scan now shows a bar that fills up, with *X of Y files*, the percentage and an estimate of the time left (from the speed so far). ClamAV scans from a list of the site's files, so it reports every file; this is as fast as before.
- When Imunify is scanning the site itself, **Imunify results** waits for it and shows Imunify's own percentage and phase, then the results.
- Site list: **Site**, **VT**, **Panel** and **Copy** are now small icons (globe, VirusTotal logo, control panel, copy), with a tooltip; Copy turns into a green check when copied.

## 2.2.2 — 2026-11-23
- Site list: next to **Site** and **VT**, two more small buttons: **Panel** opens the site in Plesk (Websites & Domains), and **Copy** copies the domain name.

## 2.2.1 — 2026-11-23
- Quarantine now works for every file, also for files owned by root or another user (before, only files the site user could read). Root does the file work without following any link: the path is opened folder by folder, a link anywhere stops it, hard links are refused, and only the exact file that was copied is removed. Restore puts back the original owner, permissions and date, and never overwrites a file.
- When cleaning or quarantine fails, the log says why, and *Clean all* / *Quarantine all* name the reason per file.

## 2.2.0 — 2026-11-23
- **New name: Stingy Scanner** (was StingyScan). Everywhere you see it: the Plesk menu, the extension list, the Home card, e-mails, the About tab, the license and the documentation. The extension id (`stingyscan`), the panel address, the download names and the repository stay the same, so updates keep working as before.

## 2.1.1 — 2026-11-23
- Site list: the status column is wider, so every detection (file scans, Avast/AVG, Google) stays on one line.
- On the site rows, *Infected* now reads **Infected Reputation**: it is the reputation of the site address (VirusTotal and the other online services), not a file scan. The filter buttons keep the short name.

## 2.1.0 — 2026-11-23
- **Clean and quarantine infected files** (administrator), in the list of infected files of a file scan:
  - **Clean** with Imunify (ImunifyAV+ or Imunify360): shows first what Imunify will change, then cleans after your confirmation. Imunify keeps the original: **Undo** puts it back. Works for files ClamAV found too (Imunify checks that one file first).
  - **Quarantine** on any server: the file moves to a root-only folder with its original place, permissions and date; **Restore** puts it back exactly.
  - **Clean all** / **Quarantine all**, a list of cleaned and quarantined files per site with Undo / Restore, and every action in the site history and the log.
  - Safe by design: only files inside the site's folder, no links, and all file work runs as the site's own system user, never as root.
- The **Trend** tab is now called **Statistics**.
- Settings show the Imunify license; with the free ImunifyAV (detection only) there is no Clean button.

## 2.0.4 — 2026-11-23
- **One file-scan engine, chosen automatically.** Maldet scans with ClamAV's engine and puts its signatures (rfxn.*) in ClamAV's database, so running both only scanned every file twice. Now: ClamAV only → **ClamAV scan**; ClamAV and Maldet → ClamAV only, button **ClamAV/Maldet scan**; Maldet only → **Maldet scan**, but only when the new setting *Maldet enabled* is on (default off); otherwise the button is disabled with the reason. A Maldet scan is refused while ClamAV is installed. Old Maldet results stay in the files but are no longer shown while ClamAV is used.
- Settings → Internal serverside file scanners: new **Scan engine** section with ClamAV and Maldet versions, whether clamd runs, the *Maldet enabled* switch, whether the Maldet signatures are in ClamAV (with a hint to run `maldet -u`), the active engine, and **Re-detect engines**. Opening Settings detects the engines again.
- The result of a file scan names the engine; a ClamAV scan with the Maldet signatures says so.

## 2.0.3 — 2026-11-23
- The file scanners (ClamAV, Maldet, Imunify) are for further investigation only. Their buttons are no longer on every site row; click a site (or its **Details** button) to see them. A scan or rescan never starts a file scan; a file scan starts only when you click its button. While a file scan runs, or when it found infected files, the Details button shows that.

## 2.0.2 — 2026-11-22
- New home: [dzaal/StingyScan-for-Plesk](https://github.com/dzaal/StingyScan-for-Plesk). The old repository dzaal/VT-Scanner-for-Plesk stays, so existing installations keep finding their updates.
- An installed VT Site Scanner now updates to StingyScan **in place**: `virustotal-extension.zip` is the same StingyScan, packaged under the old extension id (`bash build.sh legacy`). Settings, keys, results, history and the panel address stay as they are. Updates then come from the new repository.
- License in plain language: StingyScan is the intellectual property of Dirk Zaal (Digizaal). Free to install and use as published; changing, copying into other software or distributing needs written permission.

## 2.0.1 — 2026-11-22
- Fix: the Plesk hooks (menu button, Home card) still had class names of the old extension id. While VT Site Scanner was installed next to StingyScan this gave "Cannot redeclare class Modules_VirustotalExtension_CustomButtons", and the Home card did not load.

## 2.0.0 — 2026-11-22
- **New name: StingyScan** (was VT Site Scanner), with a new logo. *Stingy* because it is sparing with every API call; the name no longer contains a third party's trademark.
- New extension id `stingyscan` (was `virustotal-extension`), panel address `/modules/stingyscan/`, and repository `dzaal/StingyScan-for-Plesk` (the old address redirects).
- **Coming from VT Site Scanner:** install StingyScan; it copies the settings, API keys, results, history and logs of VT Site Scanner. Then remove the old extension with `plesk bin extension --uninstall virustotal-extension`. Until then StingyScan shows a reminder, because both would run their own scans. Releases also carry the zip under its old name, so the update check of VT Site Scanner finds StingyScan.
- Documentation: Settings, Google Safe Browsing and AVG / Avast Web Shield described in full; what is sent to which service; trademark notices in the README and in the About tab.

## 1.35.3 — 2026-11-22
- License: VT Site Scanner by Digizaal, including its code, design and way of working, is the intellectual property of Digizaal. The source code may be read; installing and running the unmodified extension is allowed. Modifying the code in any way, derivative works and redistribution are not allowed without written permission. See LICENSE.

## 1.35.2 — 2026-11-22
- Google Safe Browsing has its own card in Settings, apart from the experimental AVG / Avast checks (it is Google's official API).
- The card explains how to get a key, with direct links to the Google Cloud Console: enable the Safe Browsing API, create and restrict the key, and see its quotas and usage.

## 1.35.1 — 2026-11-22
- Settings: no text lighter than rgb(32, 32, 32), for easier reading.
- The online services (VirusTotal, AVG, Avast, Google Safe Browsing) each have their own coloured block with a larger logo.
- A green check (*API key active*) next to VirusTotal and Google Safe Browsing when the key is accepted and in use; a red cross with the reason when VirusTotal or Google rejects it (for Google: the last answer from Google).

## 1.35.0 — 2026-11-22
- New: **Google Safe Browsing** (optional, administrator), Google's official list of unsafe sites that Chrome, Firefox and Safari use to warn visitors. Uses your own Google API key (Google Cloud → APIs & Services → Safe Browsing API); a new key is tested with Google's own test page before it is saved, and the key is never sent to the browser.
- Every site is checked each night (up to 250 sites per request), and live when you open a site's details or rescan it. Adds no VirusTotal API usage. Calls today and a per-minute limit are shown in Settings.
- A listed site gets a badge (for example *Google: Phishing*) and a row in the Why? table with a link to Google Search Console to request a review. Listing and delisting go into the site history and Recent status changes.
- Following Google's terms, a result is used for 30 minutes at most; after that it is shown as *last known* and checked again. Google allows this API for non-commercial use only.

## 1.34.1 — 2026-11-22
- Fix: a rescan could run twice, in the browser and by the server queue at the same time (two VirusTotal calls, budget charged twice). The open page now reports its rescans every 30 seconds; the server only takes over a rescan when no page has reported it for 3 minutes.
- Fix: after the server queue had finished rescans, every page load for 2 hours fetched those reports again from VirusTotal (spending manual calls). It now shows the result the server already saved.
- Fix: two runs of the server queue could overlap and scan the same sites; only one runs at a time now. The queue file is changed under a lock and written safely, so the browser and the server no longer overwrite each other's changes. A rescan that VirusTotal refuses is taken off the queue instead of being retried every 5 minutes.
- Security: the review address saved with a review request must be an http(s) address or an e-mail address, and the site history only makes links of http(s) addresses (a `javascript:` link could otherwise run code when the administrator clicked it).
- Removing a rescan from the server queue now checks that the site is yours.

## 1.34.0 — 2026-11-22
- Max calls / day is a number field again (default 500); the separate slider for it is gone.
- The slider for background scan / reserved for manual scans has a thin black line as its handle.
- Number fields in Settings (cache days, max calls, log rotation) are narrower: 2/12 of the width each.
- New: **Log rotation** (administrator, server-wide). A scan log larger than the limit (default 5 MB) is compressed to an old copy (`cron_<user>.log.1.gz`, …) and a new log is started; at most 5 old copies are kept and none older than 90 days. All three are adjustable. Checked every 5 minutes and before the nightly scan.

## 1.33.0 — 2026-11-22
- VirusTotal daily budget as two clear sliders, each with its name inside: **Max calls / day** (0 – 1,000) and **Reserved for manual scans (%)**. Each range has its own colour (background scan blue, manual rescans purple, outside the budget hatched) and an orange bar inside it shows what was used today. The number of VirusTotal calls made today is shown large above the sliders, split into background and manual rescans.
- AVG and Avast one below the other as **AVG Web Shield** and **Avast Web Shield**, with what they are, and the number of calls made today next to each.
- "Internal scanners" is now "Internal serverside file scanners".

## 1.32.0 — 2026-11-22
- VirusTotal daily budget as one slider from 0 to 10,000 calls: drag the bottom knob for the daily limit and the top knob for the share kept for manual rescans (the rest is for the background scan). Orange bars show the calls used today in each part. The numbers can still be typed.
- A 20px logo next to each scanner and service in Settings (VirusTotal, AVG, Avast, ClamAV, Maldet, Imunify) and next to Avast / AVG in the site details. The logos ship with the extension; nothing is loaded from outside.

## 1.31.2 — 2026-11-22
- Fix a missing request-token variable that stopped the Install button before it sent a request. Use Plesk's privileged extension helper, wait for its actual result, and verify the installed version before reloading.
- Report failed upgrades and connection errors instead of treating them as success.
- Read the installed version directly from package metadata; refresh GitHub update checks every 15 minutes instead of 24 hours.

## 1.31.1 — 2026-11-22
- Keep today's VirusTotal API usage with its API settings in a compact two-column summary, including background/manual counters and the date. Remove the separate statistics card at the bottom.

## 1.31.0 — 2026-11-22
- Redesign Settings: VirusTotal first with four columns of numeric controls; AVG/Avast directly below in a separate Experimental section; detected internal scanners next.
- Enable AVG, Avast, Imunify, Maldet and ClamAV independently, with a separate 1–5 requests/minute limit per provider/scanner (default 2).
- Enforce optional check limits server-wide across users and browser tabs. External checks wait without losing the previous result; internal scanner starts respect their rate and the existing single-scan queue. Imunify still only reads its own results.
- Keep settings usable on narrow screens, with two-column VirusTotal fields and stacked provider controls.

## 1.30.4 — 2026-11-22
- Copy the site's full HTTPS URL when opening a vendor review form or e-mail, including direct AVG/Avast false-positive requests.
- Clipboard contents are replaced, never appended; show confirmation or an explicit message if copying is blocked. Undoing or denying a request does not copy anything.

## 1.30.3 — 2026-11-22
- Show direct AVG and Avast checks and classification changes in Recent status changes, separately from VirusTotal verdicts.
- Record the first successful clear check as “No classification”; do not present it as a proven delisting. Import existing checks at their original timestamps.
- Compare with the last successful observation, so a failed request between two successful checks does not hide an improvement.

## 1.30.2 — 2026-11-22
- Trend tab, Recent status changes: a solid, coloured arrow between the two statuses (green = better, red = worse).

## 1.30.1 — 2026-11-22
- The Avast / AVG badge in the site list (for example *Avast: Botnet*) no longer wraps onto two lines.

## 1.30.0 — 2026-11-22
- Click anywhere on a site's row to open or close its details (Why?), not only on the score.
- Fix: the details of an infected site made the page too wide; long text and links now wrap within the table.

## 1.29.1 — 2026-11-22
- Avast / AVG false-positive link: explains that the form's Alert ID comes from the warning popup of the Avast / AVG app, not from this check, and what to do without one.

## 1.29.0 — 2026-11-22
- Avast and AVG are now two checkboxes in Settings: switch on either one or both. With both, each site gets a row for Avast and one for AVG in the details, and a badge for each that classifies it (two requests, one second apart).
- The earlier choice and the saved results are carried over.

## 1.28.0 — 2026-11-22
- Avast / AVG is now checked live instead of in the background: when you open the details of a site, and with every rescan. A result of the last 5 minutes is reused; *check again* asks right away. Still at most one request per second server-wide.
- AVG (or Avast) is the first row of the vendor table in the details, marked *(direct)*, with its classification, *No classification received* or *Check failed*, and the false-positive link (remembered like the other review links).
- While the check is on, every site has a *Details* button on its score, also clean sites.
- The background task (`avast_scan.php`) and its queue are gone.

## 1.27.1 — 2026-11-22
- Fix: the Avast / AVG setting jumped back to Off after saving.

## 1.27.0 — 2026-11-22
- Optional Avast / AVG classification (Settings, administrator; off by default). Asks the URL reputation service of Avast (product 146) or AVG (147) how it classifies each site, for example *URL:Botnet*. Unofficial: worked out by hand, so it may stop working; failures show as *Check failed*.
- Runs as its own background task every 5 minutes, never in a page request: at most one request per second server-wide, never two at once (shared lock, also across processes), and a pause on HTTP 429 (Retry-After, at least 60 seconds).
- Every site about once a week, classified sites every day, failed checks after an hour; *Check now* in the Why? panel puts a site first in the queue.
- Dashboard: a red *AVG: Botnet* badge under the status of a classified site. Why? panel: the checked URL, time, HTTP status, classification and detection name, or *No classification received*, with a link to the official false-positive form (choose URL in the form).
- Site history: when the classification appears, changes or goes away.

## 1.26.0 — 2026-11-22
- Review requests: mark one as **denied** (for example "added less than a day ago"), with an optional reason. The Requested note is removed from the overview, so you can ask again later, and the site's history shows "Review denied" with the reason.
- The undo link is now only for a click made by mistake.

## 1.25.0 — 2026-11-21
- History per site, at the bottom of the Why? panel, newest first, with date (time):
  - Detected: the first time the site was flagged, with the score and the vendors.
  - Flagged / Delisted: a vendor started flagging the site, or no longer flags it.
  - Status changes: coloured [status] → [status].
  - Review asked: which vendor, via website form or by e-mail (and to which address), and by whom; undone requests too.
- Clean sites that have a history get a History button on their score.
- The first detection of every site is filled in once from the scan logs.

## 1.24.0 — 2026-11-21
- Why? panel: a click on a vendor's review link (website form or e-mail) is remembered per site and per vendor: "✓ Requested 21-11-2026 (22:58) by admin", with undo.
- Saved on the server, so every admin, reseller or customer who manages the site sees it, in any browser.
- The panel header shows at how many of the flagging vendors a review was requested, and those vendors get a check mark.

## 1.23.1 — 2026-11-21
- Recent status changes: the coloured status change is now the second column, before the site name; badges have the same width so the columns line up.

## 1.23.0 — 2026-11-21
- Includes the work of 1.21 to 1.22.1, which ran on the server but was never released:
  - Rescans keep going on the server when you leave the page: a queue that is processed every 5 minutes.
  - Recent status changes are recorded at the moment a site is scanned.
- Recent status changes (bottom of the Trend tab): one line per change with date (time), site, and coloured [status] → [status]; the arrow is green when it got better, red when it got worse.
- Older status changes are filled in once from the scan logs.
- An infected or suspicious site that leaves the site list (deleted, disabled or suspended) shows as Left the list.
- A site's first result (pending → infected) no longer counts as a change.
- The administrator sees all changes on the server, including sites that have left the list.

## 1.20.0 — 2026-11-21
- Trend tab: Recent status changes at the bottom, per site with date and time, coloured from → to status (infected, suspicious, clean, or left the list).
- Older status changes are filled in once from the scan logs.
- A site that was infected or suspicious and leaves the site list (deleted, disabled or suspended) is recorded as Left the list.
- About tab: What's new, with links to the latest changes and all versions.

## 1.19.0 — 2026-11-20
- Infected files badge: when ClamAV, maldet or Imunify finds infected files, a red badge appears in the site's status column; a click opens the file scanner details.
- Click the Scan Monitor header to open or close it.
- Fix: after a failed rescan the Score and Last scan columns kept spinning.

## 1.18.0 — 2026-11-20
- File scans (ClamAV, maldet, Imunify) show in the Scan Monitor next to the VirusTotal lookups, with the infected count.
- Colour bars per job: blue = VirusTotal running, amber = file scan running, green = done and clean, red = failed or infected.
- A Completed divider separates running from finished jobs; Clear finished also clears file scans.
- Scan Monitor is a panel on the right, just below the header.

## 1.17.0 — 2026-11-19
- Scan Queue renamed to Scan Monitor, with Collapse and Expand.
- Shows several jobs at once (running, up to 5 waiting, up to 8 finished), so failures stay visible; finished jobs disappear after 30 seconds.
- A failed job marks only the step that failed in red.
- When the Plesk session has expired, the page reloads to the login.

## 1.16.0 — 2026-11-19
- Update check: a yellow banner shows when a newer version is available, with the release notes and an Install button (admin only) that upgrades the extension in one click.
- Sort by Domain, Score or Last scan by clicking the column header, in both Group and Sort mode (within each group).
- Group or Sort mode: grouped by reseller and customer, or one flat list. Mode, sort column and direction are remembered.
- Last scan shows how long ago the site was checked; the exact time on hover, VirusTotal's own analysis date below it.
- Faster first load: the site list appears right away while results load, with a progress bar.
- Fix: Rescan failed with Submit failed.
- Fix: two VT Site Scanner items in the Plesk menu; stray menu buttons are cleaned up on update.

## 1.15.6 — 2026-11-18
- Demo data for resellers and customers: `seed_demo_history.php --resellers`, `--customers` and `--remove`.
- Demo data is scaled to the number of sites on the server.

## 1.15.4 — 2026-11-18
- Trend tab for customers: their own sites, recorded daily per customer.

## 1.15.3 — 2026-11-18
- Menu item in the customer panel too (hosting panel tabs).

## 1.15.2 — 2026-11-18
- Trend tab for resellers: their own customers and sites, recorded daily per reseller.

## 1.15.1 — 2026-11-18
- A ready-made, installable zip is published as a GitHub Release for every version.
- One-command install and update:
  `plesk bin extension --upgrade-url https://github.com/dzaal/VT-Scanner-for-Plesk/releases/latest/download/virustotal-extension.zip`

## 1.15.0 — 2026-11-18
- Dashboard groups sites by reseller and customer; groups can be folded.
- Search also finds customers.

## 1.14.1 — 2026-11-18
- Orphan databases outside Plesk can be backed up too.
- Demo trend data in proportion to the number of sites.
- README: trend screenshot.

## 1.14.0 — 2026-11-17
- New Trend tab: infected, suspicious and cleaned sites per day over 1, 2 or 3 months; daily totals are saved.
- Orphan DBs has its own filter button.
- Refresh also reloads the orphan databases.

## 1.13.0 — 2026-11-17
- Orphan databases: per leftover hostname the database, its size and whether a live site still uses it.
- Back up an orphan database to a private folder, with a Delete-in-Plesk link.

## 1.12.0 — 2026-11-17
- Related hostnames: leftover WordPress hostnames without DNS are listed separately and checked only on request.
- API key comes first in Settings.

## 1.11.1 — 2026-11-17
- WordPress hostnames from leftover databases that no longer exist in DNS are skipped.

## 1.11.0 — 2026-11-17
- Left menu item for the admin, resellers, customers and the Power User view.
- Sites wait for an API key instead of showing Error.

## 1.10.3 — 2026-11-17
- Fortinet: links the Malicious URL Appeal form instead of the software dispute form.

## 1.10.2 — 2026-11-17
- Review links to the website forms of Sophos, BitDefender, Chong Lua Dao, Trustwave and Bfore.Ai.
- Tips per vendor and a pre-filled e-mail for vendors without a form.

## 1.10.1 — 2026-11-17
- Review links to the vendor forms of alphaMountain and Gridinsoft.
- Clearer rescan steps.

## 1.10.0 — 2026-11-17
- Why flagged: per site, the vendors that flag it, with review links and delisting steps.

## 1.9.1 — 2026-11-17
- Settings: scanner details wrap at words.

## 1.9.0 — 2026-11-17
- File scanners can be switched on and off in Settings, with their detection status.

## 1.8.3 — 2026-11-17
- The page breaks out of the Plesk frame, so notifications are no longer shown twice.

## 1.8.2 — 2026-11-17
- Fix: scanner bar was squashed by the score-bar style.

## 1.8.1 — 2026-11-17
- Scanner buttons are easier to see.

## 1.8.0 — 2026-11-17
- Scanner bar per site for ClamAV, maldet and Imunify, through one root helper (`sbin/site-scan`) with an adapter per scanner.
- Detects which scanners are installed; runs ClamAV or maldet on demand on the document root.
- Reads Imunify's latest result without starting a scan (Imunify may be set to clean up on detect).
- A click opens a second line under the site with progress, then the infected files.
- The extension only detects; it never changes sites.

## 1.7.4 — 2026-11-17
- Queued count includes automatic lookups.
- File-list dialog shows above the Plesk UI.

## 1.7.2 — 2026-11-17
- Scan files: on infected or suspicious rows, scans the site's document root with the running clamd (read-only, one scan at a time, later clicks queue).
- Results show on the row, with a file-list dialog.
- About tab and README explain why the tool exists: Plesk's own VirusTotal check ran out of API calls daily and left sites unscanned.

## 1.6.4 — 2026-11-17
- Disabled and suspended sites drop out of the list, also when they are WordPress subsites of a hosted domain.
- The hosted-domain list is cached 10 minutes instead of a day.

## 1.6.3 — 2026-11-17
- Coffee button: PayPal.Me link updated.

## 1.6.2 — 2026-11-17
- Buy-me-a-coffee button goes to PayPal, $3.

## 1.6.1 — 2026-11-17
- Notifications go to one e-mail address (empty = your Plesk address).
- One summary e-mail with the status changes and the full list of infected and suspicious sites: after the nightly scan, and during the day 10 minutes after a change.
- A site that flips back before the summary is sent is left out.

## 1.6.0 — 2026-11-17
- E-mail notifications when a site becomes infected, suspicious or clean again; from the nightly scan and from dashboard lookups and rescans.
- Refresh and Rescan infected buttons replaced by a menu on each status button: Rescan (capped at the manual budget) and, on All, Refresh site list.
- README: users and roles, notifications.

## 1.5.0 — 2026-11-17
- New official VT shield logo with a transparent background, in the Extensions list, left menu, tools entry, page header and README.

## 1.4.0 — 2026-11-17
- Scan queue on one line: the site being checked, or the latest result.
- Animated bar counts down the pause for VirusTotal's 4-per-minute limit.
- New About tab: the maker, who the tool is for, and a Buy-me-a-coffee button.
- README: who it's for.

## 1.3.2 — 2026-11-17
- Scan queue keeps every finished site with its result: status, score and time, or why the lookup failed.

## 1.3.1 — 2026-11-17
- Plesk's page header is hidden on the scanner page; only the branded header shows.

## 1.3.0 — 2026-11-17
- Scans every hosted website: active domains and subdomains with hosting, plus WordPress sites on hostnames under them.
- New setting Sites to scan: all hosted websites or WordPress only.
- The Scanner enabled switch is gone.
- Home card and nightly scan follow the chosen scope.

## 1.2.1 — 2026-11-17
- Page title completes Plesk's breadcrumb (Home > Extensions > VT Site Scanner).
- Branded header with logo, version and Digizaal link.
- Catalog icons; deep links work.

## 1.2.0 — 2026-11-17
- Plesk Home page card: infected, suspicious and clean counts and the worst-scoring sites; reads cached results only.
- Fix: removed a broken permissions hook that logged an error on every request.
- README: screenshots.

## 1.1.0 — 2026-11-17
- Installable by others: the nightly scan is registered in Plesk's scheduler on install and removed on uninstall.
- `build.sh` builds the zip; settings file with the API key is written with mode 0600.
- README: requirements, installation, updating, uninstalling, troubleshooting, data and privacy.

## 1.0.0 — 2026-11-17
- First version: scans the WordPress sites on a Plesk server against the VirusTotal API v3.
- Per-key rate limiter (4 per minute, 500 per day), result caching, nightly background scan and a live queue for manual rescans.
