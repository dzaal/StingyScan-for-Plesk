<img src="docs/logo.png" alt="" width="72" align="right">

# Stingy Scanner for Plesk

**A reputation scanner for every website on your Plesk server, and a helper to get a site's good name back after an attack.**

When a site is hacked, the damage does not stop when the malware is gone. Browsers warn visitors away, security vendors keep the address on their blocklists, mail from the domain lands in spam, and one bad site can drag down the reputation of the server's IP address and every other site on it. Stingy Scanner watches that reputation and walks you through the recovery:

1. **Notice it early.** Every hosted site (and any [external site](#external-sites) you add) is checked against [VirusTotal](https://www.virustotal.com)¹, and optionally Google Safe Browsing¹ and AVG / Avast¹, for malware, phishing and spam, within the limits of VirusTotal's free API.
2. **Find the cause.** Scan the site's files with ClamAV, Maldet or Imunify, clean or quarantine what was found, and look at the administrator accounts: admin rights that **appeared or changed** since the scan before (a new admin, an account promoted, an admin's e-mail address changed), and admins whose e-mail address is **[pwned](#pwned-admins-data-breaches)** in a known data breach, the usual way back in for an attacker. See [Rogue admin detection](#rogue-admin-detection-administrator).
3. **Close the door.** Delete rogue admins, warn pwned administrators by e-mail or reset their password with **🛠 Fix**, and use the Pwned Admins overview to see every administrator address on the server that appears in a breach.
4. **Get delisted.** See exactly which vendors still flag the site, ask each of them for a review with one click, and follow the [history of the site](#cleaned-but-still-red) until every vendor has removed it.

<sub>¹ Stingy Scanner is an independent product by Digizaal. It is not affiliated with, endorsed or sponsored by VirusTotal, Google, Gen Digital (AVG, Avast) or WebPros (Plesk). All trademarks belong to their owners; see [Trademarks](#trademarks).</sub>

Made by **Dirk Zaal** of **[Digizaal](https://www.digizaal.nl)**, a web development and hosting company in Amsterdam. Product and support page: **[digizaal.nl/stingy-scanner](https://www.digizaal.nl/stingy-scanner/)**. *Stingy* because it is sparing with every API call. Stingy Scanner was called **VT Site Scanner** until version 1.35; see [Coming from VT Site Scanner](#coming-from-vt-site-scanner-1x).

## What’s new (unreleased, after 2.26.2)

- **Heuristic Malware Detection** (optional, off by default): the Stingy File scanner can also search each site with **YARA** and the PHP Malware Finder rules, for obfuscated and dangerous PHP that has no known signature yet. Findings are review items with a confidence level, a safe preview with the matched lines, Approve and Quarantine. See [Heuristic Malware Detection](#heuristic-malware-detection-yara).
- **Official WordPress.org plugin checksums:** plugin files that are byte-for-byte the published release are skipped by both the Stingy File scanner and Heuristic Malware Detection, like unmodified core files. Per plugin you see whether it matches, how many files differ from the release, or that it is not on WordPress.org. The **WordPress file review** shows the totals, with a link to the overview per plugin. See [Official WordPress.org plugin checksums](#official-wordpressorg-plugin-checksums).
- **Scan these files anyway:** files the heuristic scan skipped (too large, or stopped at the time limit) can be checked again with larger limits; the *Scan incomplete* status updates.
- **Safe image previews:** an image is never sent to the browser as it is. It is decoded in an isolated process as the unprivileged user `nobody` (no network, no file writing, time and memory limits) and re-encoded as a new PNG or JPEG, so embedded code and metadata never reach you. SVG drawings can be shown the same way. See [Safe previews](#safe-previews-of-files-and-images).
- **Queue Management & Scan Scheduling:** one Settings page for every automatic scan, each with its own on/off switch and interval (hours, days, weeks or months) and a live **Expected CRON Queue** that shows what will run, when, and what it costs. See [Queue Management & Scan Scheduling](#queue-management--scan-scheduling).
- **Settings search:** a search box finds sections and options by name, text or alias (also Dutch words such as *quarantaine* or *klant*).
- **Media files:** *Do not search media files for hidden code* leaves images, video and audio out of the uploads check and the heuristic scan.
- **Faster Database scanner:** the inventory loads about twice as fast; table sizes are measured once per 10 minutes and filled in afterwards.
- **Database cleanup:** a cleanup analysis per WordPress database with 19 categories (revisions, auto-drafts, Trash, spam/pending comments, pingbacks, orphaned metadata, expired transients, duplicate metadata, oEmbed caches and more), a donut with the share of the whole database it can remove, and **Clean up** as a Plesk background task with a backup per batch. See [Database cleanup](#database-cleanup).
- **Database list:** sortable **Total size** and **Cleanable** columns, a size filter in the search box (`>100mb`), and a small cleanup chart on the Dashboard. **How the data is stored** shows the removable part as hatched slices, with callouts beside the largest slices.
- **Orphan databases** get the same analysis and panel as WordPress sites; cleaning up stays off for them, with the reason.
- **Trash all comment findings** and **bulk IP banning** run as Plesk background tasks: they keep going when the page is refreshed or closed and appear in the Scan Monitor and in Plesk's own task list.
- **Malware File Scanner:** play / pause / stop per website, toolbar Pause and Stop act on the selected websites, the Scan Monitor fills at once when you start many scans, and WordPress core files that match the official checksums are skipped whatever their size (no more *Partial coverage* for the large `vips/worker.min.js`).
- **Scan Monitor:** a collapse button (−/+), the overall progress of the queue as a pastel blue fill behind its head and on the **Scan Monitor** button, and the scanner's purple for malware scans.
- **Easier lists:** shift-click selects a range of rows (also hundreds at once), a search word follows you between tools (shown in red and flashing briefly), and website names are 14px in every list.

## What’s new in 2.26.0

- **Cache malware remediation:** confirmed malware in verified, disposable cache files (WP Rocket, WP Super Cache, WP-Optimize, Autoptimize, Breeze minification, Joomla, Laravel) is deleted automatically (the default), quarantined, or only reported. Everything else stays for your review. See [Cache malware remediation](#cache-malware-remediation).
- **Maldet and ClamAV signatures in the Stingy File scanner:** optional, using the signature files already on the server. See [Signature sources](#signature-sources).
- **Signature sources column:** Settings → File scanners shows how fresh the abuse.ch, Maldet and ClamAV signatures are.
- **Ignore list:** files and folders the file scanners no longer report, next to Imunify's own ignore list. See [Ignore list](#ignore-list).
- **Processes during cleanup:** CLEAN, Quarantine and cache remediation report (or stop) the file owner's processes that run or hold the malicious file. See [Processes during malware cleanup](#processes-during-malware-cleanup).
- **Focused panels:** on the Dashboard, Malware File Scanner, Log file scanner and Database scan, opening a site closes other panels, hides the other sites and slides its panel open; closing it brings the list back without moving the row you clicked.
- **Database scan list:** sort on the *Last scan* column; filters are reset each time you open the page; an empty list names the active filters and offers **Clear filters**.
- **Clearer file history:** after a Stingy File scanner **CLEAN**, Imunify's old *infected* entry for that file no longer counts. Finding a file and cleaning it are now separate events in the site history.

For details, see the [release notes](CHANGELOG.md), [cache remediation](docs/cache-remediation.md) and [file scanner signatures](docs/file-scanner-signatures.md).

## What’s new in 2.25.5

- **WordPress file review:** startup/upload observations and official core integrity checks, with their own background task, safe file previews and explicit, backed-up core restoration.
- **Spam cleanup:** batch-based Clean comments, Flamingo form-message Trash/cleanup, private backups and protection for scanner-approved findings.
- **Clearer panels:** compact database controls, wider database information, grouped reputation services and reliable site-history loading. Open WordPress findings stay open during background refreshes.
- **Scan Monitor:** resize it like a window, with remembered size/position and keyboard sizing. Scan actions share consistent busy Plesk-style controls.

For details and protections, see the [2.25.5 release notes](CHANGELOG.md#2255--2026-12-04), [WordPress review guide](docs/wordpress-core-integrity.md) and [database scan guide](docs/database-scan-guide.md).

## What’s new in 2.25.0

This release publishes the latest corrections tested on Juno.

- **Orphan databases:** one full-width, searchable operational list with sizes, table counts and existing scan/backup/Plesk controls. Connected databases and old prefixes inside connected databases are excluded; unverified usage is not labelled unused.
- **WordPress details:** show installation prefixes and search the website title and home URL stored in WordPress, including databases containing multiple installations.
- **Setup:** saved API keys no longer trigger missing-key onboarding when VirusTotal rejects an existing key. Validation warnings remain separate.
- **Interface:** Statistics now precedes Tools; Dashboard status dots align, and orphan database risks are explained in all seven supported languages.

Existing settings, keys and saved results are retained on update. For the complete changes, see [What’s New / changelog](CHANGELOG.md#2250--2026-12-02). [Install or update](#installation) using the release ZIPs, not GitHub’s source-code archive.


> **Scans, lookups and breach checks read and report.** Content changes require an explicit action: file cleanup/quarantine, WordPress account actions, or the Database scan TRASH/DELETE controls. The one exception is [cache malware remediation](#cache-malware-remediation): by default, confirmed malware in a verified, disposable cache file is deleted after a file scan. Set it to *Quarantine* or *Off* in **Settings → File scanners** if you prefer. Some actions require confirmation; Database scan Trash runs immediately and saves a private backup first. Approval records a finding-specific exception without changing WordPress content. See the relevant sections for protections and recovery.

> [!TIP]
> **Beta testers wanted.** Do you run a Plesk server with many websites, as a hosting company, agency or sysadmin? Try Stingy Scanner for two weeks and tell us what you think. You get early access to new versions, direct contact with the developer, and a mention in this README if you like.
>
> **[Sign up as a beta tester](https://github.com/dzaal/StingyScan-for-Plesk/issues/new?template=beta-signup.yml)** · install with [one command](#installation) · **[send feedback](https://github.com/dzaal/StingyScan-for-Plesk/issues/new?template=beta-feedback.yml)**

![Stingy Scanner 2.17 dashboard in Plesk: the daily budget, every hosted site grouped by customer with its status, score and Rescan (placeholder names)](docs/screenshots/scanner-dashboard.png)

## Who it's for

Hosting companies, agencies and server admins who look after **more sites than VirusTotal's free API can check in a day**. The free key allows 500 requests per day and 4 per minute. With 500 sites or more you can't check them all every day, and a simple scanner burns the whole quota before you get to the one site you just cleaned up.

Stingy Scanner makes that quota go a long way:

- **Every site gets its turn.** The nightly scan picks up where it stopped the night before, so all sites are checked in rotation, however many there are.
- **Quota left for you.** Part of the daily budget is always kept for manual rescans.
- **No wasted calls.** Clean sites are re-checked after 30 days, infected or suspicious sites after 1 day.
- **One overview.** All sites with their status on one page and on the Plesk Home page, so a flagged site stands out right away.

## Screenshots

**Dashboard:** every hosted website, grouped by reseller and customer, with its status, detection score, last scan, file scanner buttons and Rescan. Badges such as *Avast: Botnet* come from the optional direct checks.

(See the screenshot at the top.)

**Why is a site flagged, and how do you fix it?** Click a flagged site: you see Google Safe Browsing, AVG and Avast (direct), every VirusTotal vendor that flags it with a review link, and which reviews you already requested.

![Vendors that flag a site, with review links and requests already made](docs/screenshots/why-flagged.png)

Below that, the **history of the site**: detections, review requests, and classifications appearing or going away.

![History of a site](docs/screenshots/site-history.png)

**Pwned Admins:** every administrator account on the server (WordPress, Joomla, Drupal and more), with the data breaches its e-mail address appears in and a **🛠 Fix** button to warn the administrator.

![Pwned Admins: administrator addresses with the breaches they appear in, sorted by number of breaches (placeholder names)](docs/screenshots/pwned-admins.png)

**Admin changes:** admin rights that appeared or changed since the scan before, with **Approve** and **Explain** (the requests in the site's access log around that time).

![Admin changes on the Dashboard: a new admin account explained with the requests from the access log, a promoted account and a changed e-mail address (placeholder names)](docs/screenshots/admin-changes.png)

**Card on the Plesk Home page:** counts per status and the sites flagged by the most engines.

<p>
  <img src="docs/screenshots/home-widget.png" alt="Stingy Scanner card on the Plesk Home page" width="346">
</p>

*Domain names, IP addresses, customer names and API keys in these screenshots are replaced with placeholders. The trend graph partly shows demo data (the shaded days).*

---

## Why this extension exists

Digizaal hosts about 600 WordPress sites on a single Plesk server. A single compromised site can harm its visitors, get the server's IP address blacklisted, and damage the reputation of every other site on it, so we need to know early when a site has been flagged.

With that many sites, VirusTotal's free API quota (500 requests per day) runs out every single day: checking every site even once takes more than a day, and rescans of infected sites come on top of that. Plesk ships with its own VirusTotal integration (*VirusTotal Website Check*), but every day it reported that the API calls were exhausted and not all sites had been scanned, leaving the rest unscanned, with no control over which sites were checked or when. That left no room to rescan a site after cleaning it up, which is the moment you need it most.

Stingy Scanner was built to fix that:

- **Careful with API calls.** Every call goes through a rate limiter, results are cached, and the daily budget is split between background scans and manual rescans.
- **Interactive.** A live dashboard shows all sites, grouped by reseller and customer (click a customer to fold its sites away; the search box also finds customers), lets you filter on infected or suspicious ones, and rescans a site on demand, with a Scan Monitor that shows each step of each scan.
- **Hands-off.** A nightly background scan works through all sites in turn and picks up where it left off the night before.

## Features

- Dashboard with every website hosted on the server (WordPress or not): status (Infected / Suspicious / Clean / Queued / Error), detection score (e.g. `3/93` engines), IP address, domain age and danger tags (malware, phishing, …), with direct links to the site and to its VirusTotal page.
- **Home page card** for the Plesk admin (Plesk 18.0.60 or newer): infected / suspicious / clean counts and the worst-scoring sites, styled like Plesk's own cards. It reads cached results only and never uses API calls. Show or hide it via **Home → Customize → Security → Stingy Scanner**.
- **Scan Monitor**: a panel on the right that shows the VirusTotal lookups, file scans and Pwned? breach tests that are running, waiting and finished, each with its steps and result (blue = VirusTotal running, amber = file scan running, green = done and clean, red = failed or infected). The pause for VirusTotal's 4-requests-per-minute limit is waited out automatically instead of failing. Waiting entries have queue controls to reorder or remove them. Click the **Scan Monitor** button to open or close the panel with an animation; the monitor always opens fully. Drag the edges or corners to resize it, or use the ↘ handle (arrow keys, Shift for larger steps). Position and size are remembered in this browser and kept within the viewport. Closing stops its rendering, countdown timer and child animations. Reopening shows current task state. Only the first 10 waiting entries show a live countdown (seconds, then minutes or hours for long waits); it updates directly, without rebuilding every queue row. A collapsed monitor can still be made wider or narrower from its left and right edge. Database and access-log scans, database cleanups, comment cleanups and bulk IP bans also appear here with their own progress details. The **−** button next to close folds the monitor down to its head. The head and the **Scan Monitor** button fill with a pastel blue bar that shows the overall progress of the queue (done of all tasks since the queue last became busy; the tooltip gives the numbers); it is also correct after a page reload. Malware scans use the Malware File Scanner's purple.
- **Rescans keep going when you leave the page.** A rescan is also queued on the server, and a task that runs every 5 minutes finishes it if the browser was closed first.
- **Group or Sort:** sites grouped by reseller and customer, or one flat list. Click the **Domain**, **Score** or **Last scan** header to sort (within each group in Group mode). Mode, sort column and direction are remembered. *Last scan* shows how long ago the site was checked, with the exact time on hover.
- **Details per site:** click anywhere on a site's row (or its score) to open its details: the vendors that flag it with review links, Google Safe Browsing and AVG / Avast if switched on, and the history of the site. Opening a site closes any other open site and hides the other rows, so you see one site at a time. Click again (or close the panel) to bring the full list back; the row you clicked stays where it was.
- **History per site:** when it was first detected, when vendors started or stopped flagging it, status changes and every review request (see [Cleaned, but still red?](#cleaned-but-still-red)).
- **Optional Google Safe Browsing**, Google's official API: every site each night and live when you open its details (see [Google Safe Browsing](#google-safe-browsing-optional)).
- **Optional AVG / Avast Web Shield** classification (experimental), asked live (see [AVG / Avast Web Shield](#avg--avast-web-shield-optional-experimental)).
- **Update check:** when a newer version is on GitHub, a yellow banner appears with the release notes and, for the administrator, an **Install** button that upgrades the extension in one click.
- **Automatic scans on your schedule:** VirusTotal reputation, the Stingy File scanner, the Database scanner, admin account changes and the log file scanner each have their own on/off switch and interval, with a live preview of the expected queue (see [Queue Management & Scan Scheduling](#queue-management--scan-scheduling)). Registered automatically through Plesk's own scheduler.
- **Tools tab:** **Vendor requests**, Pwned Admins, Admin changes, Orphan databases and the Scan log are grouped in a **Tools** tab, each as a card with a live badge, with a navigation strip to jump between them. The Tools tab itself shows a red badge when admin changes need review.
- **Tools → Vendor requests:** every security vendor that flags one of your sites, with the sites under it and how to ask that vendor for a review: forms opened already filled in where the vendor allows it (AVG, Fortinet), ready-made texts for the description box, and per site *✓ Requested*, *denied* and *✓ delisting confirmed*. See [Vendor requests](#tools--vendor-requests).
- **Statistics tab:** a trend graph of infected, suspicious and cleaned sites per day over the last 1, 2 or 3 months, for the whole server, per reseller or per customer (see [Statistics](#statistics)).
- **Helps you solve it, not just report it.** Click the score of an infected or suspicious site to see which vendors flag it, with a link per vendor to ask for a review (see [Cleaned, but still red?](#cleaned-but-still-red)).
- **E-mail notifications:** one summary e-mail with status changes and the full list of infected sites (see [Notifications](#notifications)).
- **Works for every Plesk user level:** administrator, reseller and client (see [Users and roles](#users-and-roles)).
- **Category menus:** the small arrow next to each status button (All, Infected, Suspicious, …) opens a menu with **Rescan**, which rescans every site in that category, worst first and never more than today's manual budget allows. The menu next to **All** also has **Refresh site list**.
- **File scanners on demand:** in a site's details, one file-scan button for the engine found on the server (ClamAV, or Maldet when ClamAV is missing) plus Imunify's results and the built-in Stingy File scanner. Results and infected files appear right under the site (see [File scanners](#file-scanners-clamav-maldet-imunify) and [Stingy File scanner](#stingy-file-scanner-built-in)).
- **Heuristic Malware Detection** (optional): YARA with the PHP Malware Finder rules inside the Stingy File scanner, for unknown obfuscated PHP. Unmodified WordPress core and WordPress.org plugin files are skipped on their official checksums (see [Heuristic Malware Detection](#heuristic-malware-detection-yara)).
- **Clean and quarantine** (administrator): let Imunify clean a file after showing what changes, remove a recognised injection with the Stingy File scanner's **CLEAN**, or move a file to a root-only quarantine (see [Cleaning and quarantine](#cleaning-and-quarantine-administrator)).
- **Rogue admin detection** (administrator): every hour Stingy Scanner compares who has admin rights on each site with the scan before. A **new admin**, an **existing account made admin**, **admin rights without the administrator role**, a **role that got admin rights**, a new **Multisite super admin**, an admin's **e-mail address changed** or a **new application password** appears in **Tools → Admin changes** and is e-mailed once, with **Approve** and **Explain** (requests from the site's access log, the Stream audit log, the account's logins). Joomla, Drupal, Wotan, Nextcloud, WHMCS and Laravel admins are compared too. **Trusted admin addresses** (your own and your agencies') are approved automatically. In a site's details every admin account gets badges: **red** for strong signals (a change, a breached address), **grey** for hints (generic name, free or unrelated e-mail domain). **Delete** the user (posts go to another admin), **🛠 Fix** a pwned address, or **Reset pwd** via WP-CLI; **▶ Log** shows recent logins and content activity. See [Rogue admin detection](#rogue-admin-detection-administrator).
- **Tools → Pwned Admins:** every administrator of every WordPress, Joomla, Drupal, Wotan, Nextcloud, WHMCS and Laravel site on the server and whether their e-mail address is in a known data breach (with the year of each breach), with search, filters (Pwned / Not pwned / Not tested) and a view per address; each address is tested once. **🛠 Fix** e-mails the administrator a warning with the breaches and links to check or change the password, or (WordPress, emergency) resets the password. Add any other address by hand (see [Pwned Admins](#pwned-admins-data-breaches)).
- **Installation statistics ("Talk to mama", off by default):** only when you switch it on in Settings, shares the host name, version and number of hosted websites with Digizaal once a week; untick it to stop (see [Installation statistics](#installation-statistics-talk-to-mama)).
- **External sites:** watch the reputation of sites hosted elsewhere, in the same list (see [External sites](#external-sites)).
- **One search word across the tools:** a word searched in one tool stays active when you switch to another tool or the Dashboard, shown in red and flashing briefly; typing makes it normal again.
- **Tools → Scan log** with a colour-coded scan log, and **log rotation** so the logs stay small (see [Settings](#settings)).
- **About tab** about the maker, with a *Buy me a coffee* button.

### Domain aliases and redirects

Dashboard URL rows distinguish **Alias for …**, **301/302 redirect to …**, and **Frame redirect to …** when the relationship is configured in Plesk. The tooltip identifies configured Plesk routing versus a redirect observed from public HTTP. A shared document root alone is not treated as an alias and does not change framework detection. For an observed redirect to another domain, the destination is displayed without fetching that other website. Ordinary apex/`www` canonical redirects still use the final same-site HTTP response. Existing site discovery and account ownership remain unchanged; this does not add every forwarding-only domain to the website inventory.

## File scanners (ClamAV, maldet, Imunify)

VirusTotal judges a site from the outside (its URL and domain). To look inside a site, click the site (or its **Details** button): the details show a line **Check the files on the server** with the file-scan buttons. The ClamAV, Maldet, Dr.Web and Sophos scans are for further investigation and run only when you click them. The built-in [Stingy File scanner](#stingy-file-scanner-built-in) is different: a Dashboard **Rescan** and the nightly background scan also queue it for the site, at low priority and one site at a time.

**One scan engine, chosen automatically.** Maldet scans with ClamAV's engine when ClamAV is installed, and copies its own signatures (`rfxn.hdb`, `rfxn.ndb`, `rfxn.yara`) into ClamAV's database. A ClamAV scan therefore already covers Maldet, and running both would only scan every file twice. So a file scan uses exactly one engine:

| Installed on the server | Engine used | Button |
|---|---|---|
| ClamAV only | ClamAV | **ClamAV scan** |
| ClamAV and Maldet | ClamAV (with the Maldet signatures) | **ClamAV/Maldet scan** |
| Maldet only, *Maldet enabled* on | Maldet | **Maldet scan** |
| Maldet only, *Maldet enabled* off | none | disabled: *Maldet is installed but disabled in settings* |
| neither | none | disabled: *No scanner found (install ClamAV)* |

- **ClamAV** ([clamav.net](https://www.clamav.net)) scans the site's document root. It uses a running `clamd` (for example the one for mail scanning) via `clamdscan --fdpass`, so signatures are not loaded again; otherwise `clamscan`.
- **Maldet** ([Linux Malware Detect](https://www.rfxn.com/projects/linux-malware-detect/)) runs `maldet -a` on the document root only (the temp folders maldet normally adds are skipped). It is refused while ClamAV is installed.
- **Imunify results** (ImunifyAV / Imunify360) is not a scan engine: it **starts no scan** and shows the result of Imunify's own latest scan of the site, including files Imunify has already cleaned.

![A ClamAV scan in progress: 35%, 2,165 of 6,116 files](docs/screenshots/file-scan-progress.png)

A click opens the result under the site: the scan while it runs (with a progress bar, the number of files done and an estimate of the time left), then the result (labelled with the engine that was used) and the list of infected files with the signature that matched. **← Details** goes back to the site details. While a file scan runs, or when it found infected files, the site's **Details** button shows a spinner or a red number. **Scan again** runs a new scan.

- **Engine scans on demand only.** One engine scan runs at a time on the server; a click while another scan is busy waits its turn and starts by itself. You can leave the page; the scan keeps running.
- **The engines only detect.** The extension asks ClamAV and Maldet to report, never to clean, quarantine or delete. The one automatic action is StingyScan's own [cache malware remediation](#cache-malware-remediation), for confirmed malware in verified cache files only; set it to *Off* to make every scan detection-only. maldet runs with its own quarantine setting, which is off by default; leave `quarantine_hits=0` in `/usr/local/maldetect/conf.maldet`.
- **Why Imunify is read-only:** Imunify handles what it finds according to its own settings (*Default action on detect*, for example *cleanup*). Starting an Imunify scan from here could therefore change files, so the extension only reads its results. Cache malware remediation and the ignore list do apply to the Imunify results that StingyScan shows.
- Scans run at low CPU and disk priority. A large site takes a few minutes (about 17,000 files took 5–6 minutes with ClamAV in testing).
- maldet's own daily cron scan (`/etc/cron.daily/maldet`, on when `cron_daily_scan="1"` in `conf.maldet`) runs outside the extension. With ClamAV installed you may not need it; that is up to you.
- Scanners don't always agree, and VirusTotal can flag a site for spam or phishing content in its database while its files are clean. Signatures starting with `PUA.` or `Heuristics.` are often false alarms.

### Stingy File scanner (built in)

The built-in scanner needs no ClamAV or Maldet, uses no VirusTotal credits and never runs website code. It inspects PHP, JavaScript, HTML and template files for encoded injections and, with abuse.ch switched on, for script destinations on the URLhaus/ThreatFox lists. It runs from a site's details, after a Dashboard **Rescan** and in the nightly scan, one site at a time at low priority.

**Tools → Malware File Scanner** (administrator) lists every website with its latest Stingy File scanner result. Scan the selected sites or all shown sites, filter on *Infected*, *Clean*, *Not scanned* or *Scanning*. You can also set the CPU and disk-read limit per scan and the number of simultaneous scans (1–4).

- **Per website:** the ▶ / ❚❚ / ■ buttons next to the status start or resume (▶ shows the scan at once), pause (the checkpoint is kept, so ▶ continues where it stopped) or stop it (the checkpoint is dropped, the next scan starts from the beginning).
- **Toolbar:** **Pause** and **Stop** act on the selected websites only; **Continue** resumes every paused website. Starting scans from the list also ends a global pause.
- **Many at once:** **Scan selected** / **Scan all shown** put every website in the Scan Monitor right away; the requests to the server follow in batches.
- **Selecting:** shift-click a checkbox to select or clear the whole range since the previous click (one redraw, also for hundreds of rows).

The options are in **Settings → File scanners** (administrator only): scan depth, signature source, extra signatures, detection sensitivity, simultaneous site scans, cache malware remediation, processes during cleanup and the ignore list. Click **Save settings** to apply them; the ignore list saves each entry right away.

It also flags PHP files that start with an image header (PNG, GIF, JPEG, WebP): with PHP code behind the header this is the *cloaked image* backdoor that remote image caches get tricked into storing; without code it is an image or downloaded page saved under a PHP name, shown for review. Such whole-file findings have a **Quarantine** button.

To check the scanner, `php tools/make-test-samples.php <folder>` writes harmless samples for every rule (plus the EICAR test string for ClamAV and Imunify) and a `.htaccess` that blocks the folder from the web. Use a folder inside a test site and delete it afterwards.

#### Signature sources

Besides its own rules, the Stingy File scanner can use signatures that are already on the server (**Extra signatures**, both off by default):

- **Maldet signatures:** known malware files by MD5/SHA-256 hash (`md5v2.dat`, `sha256v2.dat`, `custom.md5.dat`) and Maldet's byte patterns (`hex.dat`, `custom.hex.dat`).
- **ClamAV hash databases:** the plain hash lists in `/var/lib/clamav` (`*.hdb`, `*.hsb`, for example InterServer and Sanesecurity). ClamAV's compressed main/daily databases, `.ndb`/`.ldb` patterns and YARA rules need the ClamAV engine and stay with the ClamAV scanner. Mail-only lists (spam, phishing, scam, junk) are skipped.

Nothing is downloaded: Maldet (`maldet -u`) and ClamAV (`freshclam`) keep the files up to date. Like ClamAV, empty files never match, files on ClamAV's allowlist (`*.fp`) never match and signatures retired in `*.ign2` are dropped. The signatures are compiled once per update into a root-only index (about 0.5 s); in testing, matching 75 MB of WordPress core took about 5 seconds. A hash hit is a confirmed detection; a byte-pattern hit is shown for review. Details: [file scanner signatures](docs/file-scanner-signatures.md).

The **Signature sources** column on the right of the settings shows, for abuse.ch URLhaus/ThreatFox, Maldet and ClamAV: when they were last updated, how often the provider publishes, the recommended update check, which scanners use them, and a mark that turns orange or red when they are older than expected, with how to fix it.

| Source | Publishes | Recommended update check |
|---|---|---|
| abuse.ch URLhaus / ThreatFox | Some exports every 5 minutes | 15–60 minutes (StingyScan downloads at most once an hour, with scans) |
| Maldet | As new signatures become available | 6 hours |
| ClamAV | Generally daily, sometimes more frequently | 1 hour |

#### Cache malware remediation

Malware in a cache file comes back from its source, and the cache file itself is disposable. **Settings → File scanners → Cache Malware Remediation** chooses what happens to **confirmed** malware in a **verified** cache folder after every file scan (manual and scheduled, all engines):

- **Delete** (default): the cache file is removed; the plugin regenerates it. No copy is kept, so there is nothing to restore.
- **Quarantine:** the file is moved to the quarantine, where **Restore** can put it back.
- **Off:** only reported.

A file counts as a cache file when it is in a verified plugin or framework cache (WP Rocket, WP Super Cache, WP-Optimize, Autoptimize, Breeze minification, Joomla cache, Laravel cache and compiled views, with that plugin installed and its own file names), **or simply in a folder called `cache`** (also `caches`, `.cache`, `_cache`, `page-cache`, `page_cache`), whatever plugin made it. Such files are removed and only reported: they don't need your approval and leave the review list. Executable cache files (`.php`, …) are always quarantined instead of deleted, so they can be restored. Never touched: protected files (`.htaccess`, `index.php`, `wp-config.php`, …), backups, upload/session/backup folders, Laravel's `bootstrap/cache` (the site's compiled configuration), folders only named `tmp`, `temp` or `compiled`, and heuristic detections; those are left for review. A PHP file that starts with image bytes counts as sure malware here. Each file is re-checked (owner, checksum, no links) right before the action. Remediated files stop counting as infected but stay on record, in the site history and in a root-only audit log. At most 100 files are handled per scan. Malware that keeps coming back shows a warning and, when another engine found it, a targeted Stingy File scanner rescan (at most once a day). After three automatic removals of the same malware in seven days it is no longer removed automatically: then the source must be found. See [cache remediation](docs/cache-remediation.md).

#### Processes during malware cleanup

Before CLEAN, Quarantine or cache remediation, StingyScan looks for processes of the file's owner that **run** the file or **hold it open**, so they cannot write it back:

- **Report only** (default): nothing is stopped; each process that would be stopped is listed in the site history and the StingyScan log.
- **Stop process:** at most 5 processes per cleanup are stopped (`SIGKILL`), right before the file action, after checking again that each process still belongs to the owner and has not been replaced.
- **Off:** no check.

Only processes that run entirely as the file's owner (a normal account, not root or a system account) are considered. Web servers, PHP-FPM/LSPHP and other shared workers, mail, database, cron and SSH processes are never stopped. The check applies to Stingy File scanner CLEAN, every Quarantine and automatic cache remediation. Imunify's own cleanups follow Imunify's setting. This is an administrator setting.

#### Ignore list

**Settings → File scanners → Ignore list** (administrator only) holds files or folders (under `/var/www/vhosts/<site>/…`, never a whole subscription folder) that the StingyScan file scanners no longer report, whatever their content, for example a database tool you use on purpose. A folder covers everything below it. It applies to the results of every engine StingyScan shows, from the next scan on. Each entry has an optional reason, the date and the Plesk login that added it; the table has a search box and sorts on date. The list holds up to 500 entries; additions and removals are written to the StingyScan log. Ignored findings stay on record as *ignored* and stop counting at once. Imunify's own ignore list is shown in the same table, read-only (manage it in Imunify). Unlike an approval, an ignore entry does not depend on the file's content: a changed file stays ignored.

#### Heuristic Malware Detection (YARA)

Signatures only find malware that is already known. **Heuristic Malware Detection** looks for the *shape* of malicious PHP instead: obfuscation, `eval` of decoded data, password-protected shells, dangerous functions fed by request data. It uses **YARA** with the [PHP Malware Finder](https://github.com/jvoisin/php-malware-finder) rules (LGPL-3.0, shipped unchanged in `plib/resources/yara/upstream`) and a few StingyScan rules of its own (`plib/resources/yara/stingyscan`).

- **Off by default.** Switch it on under **Settings → Scanners → Heuristic Malware Detection** (administrator). It needs the `yara` package on the server (AlmaLinux/Rocky/RHEL: `dnf install yara`). Without it the section says *Engine unavailable*, never *clean*.
- **Part of the Stingy File scan.** It runs during each Stingy File scan of a site, on that site's files only, and has no schedule of its own. YARA gets private copies of the file contents; nothing is executed. The rule set is compiled and test-scanned before use; a failing update keeps the previous working set.
- **Sensitivity:** *Conservative* (default: plugin and theme code often uses the same functions as malware), *Balanced* or *Aggressive*. Switching individual rules on or off under *Advanced settings* makes a *Custom* profile. Further options: also check files without a PHP extension that contain a real PHP open tag, the known-safe checksum whitelist, the scanner's ignore list, the maximum file size (default 5 MB) and the time limit per file (default 10 s).
- **Skipped on official checksums:** with the checksum whitelist on, unmodified WordPress core files and WordPress.org plugin files are not searched; see [Official WordPress.org plugin checksums](#official-wordpressorg-plugin-checksums). Media files are left out when *Do not search media files for hidden code* is on.
- **Never silently incomplete:** files over the size limit or past the time limit are listed, and the result says *Scan incomplete*. **Scan these files anyway** checks those files again with up to 32 MB and 120 seconds per file (at most 4 minutes), using a private copy of the rules without their 5 MB limit. The lists, the status and the counters update; files that still fail stay listed.
- **Findings** appear in a collapsed **Heuristic Malware Detection** section under the site's Stingy File result: an amber count of files (one per file, however many rules match), filters on confidence and category, paging for thousands of files. Hover a row for the preview: each rule with its category, confidence, description and line numbers, the matched code highlighted, and for images an **Image** tab with a safe copy. **Approve** accepts the file content (or one rule); a changed file is checked again. **Quarantine** works as for other findings.
- Heuristic findings are **review items, not confirmed malware**. They are never cleaned or removed automatically and do not take part in cache malware remediation.

More detail: [Heuristic Malware Detection](docs/heuristic-malware-detection.md).

### WordPress startup and uploads check

A Dashboard **Rescan**, and every domain selected for the nightly CRON scan, also queue the local WordPress file and integrity check (and a Stingy File scanner scan, see above). These checks use no VirusTotal credits. A serial background worker continues after the browser is closed; the Scan Monitor discovers its current/recent jobs. Administrators can use **WordPress file review** in a Dashboard site panel to run the startup/upload and core checks directly, with a Scan Monitor task and private per-site results. The review has its own white panel and WordPress shield. Red count pills identify observations on the site row, customer/reseller group, panel, subsections and completed monitor task. Real file counts show core hashing progress; uploads use an indeterminate bar because their total is not known in advance. **Scan all** in the file-scanner section also starts the independent WordPress task. No antivirus engine is required for this direct review. Non-WordPress roots are explicitly identified; nested installations are not automatically searched.

The same bounded, read-only check also follows a successful explicit local file scan and reviews PHP-like upload filenames, PHP markers in media, top-level must-use plugins/drop-ins and active PHP startup/handler settings. Its expandable report contains paths, hashes and line numbers, without file contents or secret setting values. These are **review observations, not confirmed malware**: legitimate plugins and hosting settings can appear. They do not change the antivirus infected count or VirusTotal verdict, and have no automatic cleanup actions.

Symlinks are skipped; size, traversal, time and result limits apply. Unreadable files, custom content paths and other coverage gaps are explicit. This runs on the selected conventional WordPress root; it does not inspect account cron or server PHP configuration. Refreshing existing Imunify findings starts no extra audit. See [coverage and limitations](docs/wordpress-startup-audit.md).

### Official WordPress core checksums

The same explicit local scans also compare WordPress core files with the official WordPress.org MD5 manifest for the statically identified release and locale. A separate **WordPress core integrity** report distinguishes matching, changed, missing and uncheckable files. Differences are not automatically malware. Scanning replaces no files. Administrators can explicitly use **Restore official core files** to preview and select changed/missing core files, then confirm a restore from the official package of the same version and locale. Original files are privately backed up before replacement; a fresh integrity job follows. Plugins, themes, uploads and wp-config.php are excluded. Plugins, themes, uploads and extra files outside the manifest are excluded.

Only version and locale are sent to the fixed WordPress.org HTTPS endpoint. A private 24-hour cache is shared per release/locale; failed lookups back off for 15 minutes. Unavailable references, unknown releases, symlinks, unreadable files and reached hashing limits are explicit. This does not consume VirusTotal or other provider credits. See [core comparison scope](docs/wordpress-core-integrity.md).

The **Stingy File scanner** uses the same manifest: a core file whose MD5 matches the official checksum of the installed release is skipped, whatever its size, and counted as *WordPress core files skipped after matching the official checksums*. A core file with a different checksum is always scanned, also above the normal read limit (up to 32 MB), and listed. No file is trusted on its name or location alone, and a file is never flagged only for its size or for embedded Base64. Other files above the read limit are listed by name, so *Partial coverage* says exactly what was not read.

### Official WordPress.org plugin checksums

WordPress.org publishes an MD5 checksum for every file of every release of every plugin in its directory. The **Stingy File scanner** and **Heuristic Malware Detection** use them like the core checksums: a plugin file that is byte-for-byte the published release is skipped; a changed or extra file is always scanned. The plugin and its version are read from the main plugin file's header.

- **Per site:** the scan result and the heuristic section show *Unchanged official files skipped: N WordPress core files, N plugin files*. Open it for the overview per plugin: **Matches WordPress.org checksums**, **N files differ from the release: checked** (changed or extra code in an official plugin file is a common hiding place for malware), **Not on WordPress.org: checked** (premium or custom plugins), or **Not downloaded yet: checked**.
- **WordPress file review** shows the totals of the last scan: plugins that match the release, plugins with changed files (and how many files), plugins not on WordPress.org, with **Show the overview per plugin**.
- **What is sent:** only the plugin slug and version, to the fixed address `https://downloads.wordpress.org/plugin-checksums/<slug>/<version>.json`. No site name, file name or content. A found list is cached for 30 days in a root-only folder (a release never changes), a plugin WordPress.org does not know for 7 days, a network error for 15 minutes. At most 25 new downloads per scan, so a site with many new plugins never slows a scan down much; the rest follows with the next scan.

### Safe previews of files and images

Previews (WordPress file review, Stingy File scanner, Heuristic Malware Detection) never run website code and never hand the original file to the browser:

- **Code and text** are shown as plain text, only when the file still has the checksum the scan saw. Secret files are refused; a `.user.ini` shows only its startup directives.
- **Images** (PNG, JPEG, GIF, WebP) are decoded on the server and encoded as a brand-new PNG or JPEG of at most 1280 px. Metadata, data appended to the image and any embedded code are always dropped. The decoding runs in a separate short-lived process as the user `nobody`: no network, no extra groups or capabilities, no file writing, at most 15 seconds and 1.5 GB of memory. A crafted image that abuses a flaw in the image libraries can therefore do nothing on the server. When the tools for that isolation (`setpriv`, `prlimit`, `timeout`, standard on current Linux) are missing, no picture is shown rather than decoding it as root.
- **SVG drawings** are shown as a picture when `rsvg-convert` is installed (AlmaLinux/Rocky/RHEL: `dnf install librsvg2-tools`). It draws the SVG in the same isolated process from standard input, so the drawing cannot load files or addresses it refers to and its scripts never run; the result is re-encoded like other images. The code stays available in its own tab.

### Cleaning and quarantine (administrator)

In the list of infected files, the administrator gets an **Action** column. Nothing happens without a click (the only automatic action is [cache malware remediation](#cache-malware-remediation)):

- **Clean** (needs ImunifyAV+ or Imunify360): Stingy Scanner first asks Imunify whether it recognises the file; if Imunify has not seen it yet, it scans only that file (detection only). It then shows **what Imunify will change** (removed lines in red) before you confirm. Imunify removes the malicious code, or empties the file when the whole file is malicious, and keeps the original: **Undo** puts it back. Files Imunify does not recognise cannot be cleaned; use Quarantine for those. This also works for files ClamAV found.
- **CLEAN** (Stingy File scanner, PHP files): removes exactly the injected block the scanner recognised, when the finding is marked repairable. The original file is first saved in a root-only backup under `/var/lib/stingyscan/`. The cleaned file must pass a PHP syntax check and a fresh scan; otherwise the change is rolled back. The file is then rescanned. There is no Undo button for this yet. Imunify may still list the file until its own next scan; StingyScan shows it as *cleaned by Stingy File scanner* and no longer counts it.
- **Quarantine** (any server): the file is moved to `/var/lib/stingyscan/quarantine`, a folder only root can open, together with its original place, permissions, date and checksum. **Restore** puts it back exactly, and never overwrites a file that is there again.
- A quarantined or cleaned file **no longer counts as infected**: the counts and badges go down right away; after a restore it counts again.
- **Quarantined files are kept 30 days**, then the nightly scan deletes them (**Settings → Quarantine**; 0 = keep them until you delete them). **Delete** removes one file for good from the site's details; **Settings → Quarantine** shows how many files are in quarantine and has **Delete all quarantined files**. Deleted files cannot be restored; both ask first.
![Infected files with Clean and Quarantine, and Imunify's preview of what cleaning changes](docs/screenshots/file-actions.png)

- **Clean all with Imunify** / **Quarantine all** handle every listed file one by one and report what was skipped.
- **Cleaned and quarantined files** in the site details lists everything that was handled, with Undo / Restore. Each action is written to the site history and the Log tab.

Safety: the file must be inside the site's document root (no `..`, no symbolic links). Quarantine and Restore work for any file owner (site user, `apache`, root), and do the file work without following links: the path is opened folder by folder from `/var/www/vhosts`, a link anywhere in it stops the action, files with extra hard links are refused, and only the exact file that was copied is removed. Restore never overwrites a file and puts back the original owner, permissions and date. Cleaning is done by Imunify itself. Check the site after cleaning: a cleaned or removed file can break it until you undo. Cleaning removes the symptom, not the hole; update the site and change passwords too.

### Settings and request rates

Every optional online service and every internal scanner has its own **1–5 requests/minute** limit (default **2**), shared by all users and browser tabs. Cached results use no request. New checks wait for their turn; internal file scans run one at a time.

### Scan engine settings

**Settings → File scanners** (the *Internal serverside file scanners* section) shows:

- **Scan engine:** ClamAV installed or not, with its version and whether the `clamd` daemon is running; Maldet installed or not, with its version.
- **Maldet enabled** (default off): use Maldet when ClamAV is **not** installed. With ClamAV installed the switch is ignored, and the page says so.
- **Signatures** (when both are installed): whether the Maldet signatures (`rfxn.hdb`, `rfxn.ndb`, `rfxn.yara`) are in ClamAV's signature folder. If they are missing, run `maldet -u` on the server.
- **Active engine:** the engine the rules above choose, and the label of its button.
- **Imunify:** an on/off switch for the Imunify results button.
- **Signature sources** (right-hand column): the age of the abuse.ch, Maldet and ClamAV signatures, see [Signature sources](#signature-sources).
- **Stingy File scanner options:** scan depth, extra signatures, resources (simultaneous site scans, CPU per scan), media files, cache malware remediation, processes during cleanup and the ignore list, see [Stingy File scanner](#stingy-file-scanner-built-in).
- **Heuristic Malware Detection:** its own section with on/off, the YARA version and rule set, sensitivity and limits, see [Heuristic Malware Detection](#heuristic-malware-detection-yara).

The switches save right away and apply to the whole server; only the administrator can change them. The extension checks what is installed once an hour, and again each time the administrator opens Settings. After you install or remove a scanner, **Re-detect engines** updates it immediately.

## Rogue admin detection (administrator)

A compromised or attacker-added administrator account is one of the most common ways a cleaned site gets re-infected: the attacker logs back in and uploads the malware again. Stingy Scanner looks for these accounts in two ways: it **watches for changes in admin rights** (the strong signal), and it **marks accounts that look unusual** (hints, for sorting).

### What makes an account suspected

An account is marked **to review** (red) only for a strong signal. Grey badges are hints: many real admins have them, so on their own they don't make an account suspected.

**Strong signals (red): something changed, or the address is known to attackers**

| Signal | What it means |
|---|---|
| **New admin account** | An account with admin rights appeared that was not there at the scan before. Attackers add one right after they get in. |
| **Existing account got admin rights** | An older account (a subscriber, customer, editor…) was promoted. Shows the previous role and when the account was created: an account from years ago can get admin rights today. |
| **Admin rights without the administrator role** | The account can take over the site through capabilities such as `manage_options`, `promote_users`, `create_users`, `edit_users` or `install_plugins`, given directly to the account or to a custom role. A role name alone does not show this, which is why attackers use it. |
| **A role got admin rights** | A role other than administrator (for example *editor* or a plugin's role) gained one of those capabilities. Everyone with that role now counts as an admin. |
| **New Multisite super admin** | A new super admin of a WordPress network. |
| **Admin e-mail address changed** | The address of an existing admin changed: the usual first step of an account takeover (the password reset mail then goes to the attacker). The admin list stays the same, so only a comparison catches it. |
| **New application password** | A new application password for an admin: a login for the REST API and XML-RPC that skips the normal login screen and two-factor login. |
| **Found in N breaches** | The address is in a known data breach (see [Pwned Admins](#pwned-admins-data-breaches)): if the password was reused, an attacker can simply log in. |
| **Created N days ago** (yellow) | The account is less than 30 days old. |

**Hints (grey): worth a look, not suspicious on their own**

| Hint | Why it is only a hint |
|---|---|
| Generic or bot-added username (`admin2`, `support`, `wpuser`, a random string…) | Bots use these names, but so do some site builders. |
| Free e-mail provider (Gmail, Hotmail…) | Many site owners use one. |
| E-mail from an unrelated domain | Normal for a web agency or maintainer. |
| Admin on N sites of other customers | The same address has admin rights on sites of different customers. Normal for an agency; otherwise one attacker may have added the same account to several sites. |

A badge is a reason to investigate, not proof. Always check before deleting an account.

### How the changes are found

- Every hour, Stingy Scanner reads who has admin rights on every WordPress site on the server: the administrator role, every role and capability that gives control over the site, Multisite super admins, the admins' e-mail addresses and their application passwords. Joomla, Drupal, Wotan, Nextcloud, WHMCS and Laravel admins (the ones listed in [Pwned Admins](#pwned-admins-data-breaches)) are compared too: new admin, existing account made admin, e-mail address changed, admin removed.
- The **first scan is the baseline**: the admins that are there already are not reported (their badge says *admin since before* that date). From then on, each scan is compared with the one before, and every difference becomes a change.
- **Tools → Admin changes** lists the changes that nobody approved yet, with the site, the account, what it was before and between which two scans it happened. A change appears there, and is e-mailed once, on the first scan that sees it. When changes are waiting, a compact alert bar on the Dashboard links directly to it.
- **Approve** a change that you or the site owner made. Changes of a **trusted address** (Settings) are approved automatically.
- **Explain** shows what happened in that period:
  - the requests that can change accounts, from the site's own access logs (WordPress user screens, the REST users route, application passwords, XML-RPC, plugin and theme changes, successful logins; for Joomla and Drupal their admin and user screens), with time and IP address;
  - the WordPress audit log of user changes, when the [Stream plugin](https://wordpress.org/plugins/stream/) is installed;
  - the logins of the account that WordPress still has stored, with IP address.

  No requests found usually means the change was made directly in the database or by a script uploaded to the site, which is itself a strong sign of a hack.
- **Scan now** compares right away instead of waiting for the next hour.

![Admin changes in Tools, with Approve and Explain (placeholder names)](docs/screenshots/admin-changes.png)

### In a site's details

![WordPress admin accounts of a site: red badges for a new admin, admin rights through roles and a breached address; grey hints; Fix for the pwned admin (placeholder names)](docs/screenshots/admin-accounts.png)

Open any site's details (click anywhere on the row) and scroll to **WordPress admin accounts**. It lists every account with admin rights (also the ones without the administrator role), with the badges above, since when the account has admin rights, and how (role or capabilities). A red change badge has its own **Approve** link.

- **▶ Log**: recent logins with time and IP address (from WordPress session tokens), recent posts and pages, and the Stream audit trail when that plugin is installed.
- **Delete** (off by default, switch it on in *Settings → WordPress admin accounts → Show a Delete button for admin accounts*): removes the user via WP-CLI, run as the site's own user; posts and pages go to another administrator (hover the button to see who). Click it twice to confirm. Deleting cannot be undone; *Reset pwd* or *🛠 Fix* locks an account out without losing anything. Requires WP-CLI.
- **🛠 Fix** (for a pwned address): opens the same Fix panel as in Pwned Admins, to warn the administrator by e-mail or reset the password in an emergency.
- **Reset pwd** (other accounts): generates a strong random password via WP-CLI, shown once; copy it immediately.

### Wotan, Joomla, Drupal and Craft activity

The **Log** button beside a detected CMS administrator also reads native activity records, without executing website code:

| CMS | Activity source | What is shown |
| --- | --- | --- |
| Wotan | `systemlog` or `system_log` | Recorded actions, login/logout events, timestamps, IPs and failed attempts targeting the exact username. |
| Joomla | Prefixed `action_logs` table (when present) | User actions, successful/failed logins and logout events; the account's stored last-visit date remains a fallback. |
| Drupal | Prefixed `watchdog` table, when Database Logging is available | Events attributed to the administrator UID, including recorded login/logout and content/system actions. |
| Craft | Native `revisions` joined to `elements` | Revisions attributed to their creator, supporting `sourceId` and `canonicalId` schema variants, plus account login/failed-attempt fields. This is revision history, not a complete audit trail. |

The panel identifies its source table and record IDs. It inspects at most the latest **2,000 source records**, with an explicit sampling notice when more exist. Missing tables, unavailable permissions or disabled logging are shown as **unavailable**, not proof of no activity. Historical records cannot be reconstructed if the CMS did not retain them. Craft's last login-attempt IP is labelled separately from a confirmed login IP.

**Access log security scan** also shows Wotan/Joomla's retained failed-login usernames and IPs from the last 24 hours, separately from HTTP-log estimates. An expandable **Retained failed-login history** section also shows older retained attempts within the bounded sample, separately from current-day counts. Attempted names are targets, not proof those accounts exist or authenticated. Wotan request data is reduced to its username line in the database query; passwords, request bodies and session blobs are never returned to the interface. Joomla's core action-log plugin can omit unknown usernames, so an empty result is not proof of no attacks. It requires the relevant logging configuration; older Joomla versions may lack the action-log table entirely. See [Joomla's action-log implementation](https://github.com/joomla/joomla-cms/blob/5.4-dev/plugins/actionlog/joomla/src/Extension/Joomla.php) and [Drupal's watchdog schema](https://api.drupal.org/api/drupal/core!modules!dblog!dblog.install/function/dblog_schema/10).

### Settings

**Settings → WordPress admin accounts** (administrator only):

- **Scan for rogue WordPress admin accounts**: on or off for the whole server.
- **Show a Delete button for admin accounts**: off by default. When on, each account in a site's details gets a *Delete* button that has to be clicked twice; the server refuses a delete while this is off.
- **Trusted admin addresses**: one per line, an address or `@domain` (your own and your agencies'). Their changes are approved automatically and they are not flagged for being admin on sites of different customers.
- **E-mail me when admin rights change**: once per change, to the notification address (or the Plesk administrator's address), from the sender in Settings → E-mail sender.

WP-CLI must be installed on the server for Delete and Reset pwd. Without it, those buttons show an error with a link to [wp-cli.org](https://wp-cli.org).

## Pwned Admins (data breaches)

**Why it matters.** Most hacked WordPress sites are not broken into through a clever exploit, but simply logged into. Billions of e-mail addresses and passwords from old data breaches (LinkedIn, Adobe, Canva, …) are traded, and bots try them on every WordPress login page they find. An administrator who once used the same password for a breached service and for WordPress hands the attacker the keys: they log in, upload malware, add an admin of their own, and the site is flagged again days after you cleaned it. On a server with many sites, one address that is administrator of dozens of sites can put all of them at risk.

![Pwned Admins: every administrator address with its data breaches and a Fix button (placeholder names)](docs/screenshots/pwned-admins.png)

**Tools → Pwned Admins** shows where that risk is:

- **Every site administrator on the server**: WordPress (from the database the site's `wp-config.php` points to), **Joomla** (groups *Administrator* and *Super Users*), **Drupal** 7–11 (role *administrator* and user 1) **Wotan / phpwotan** (users with admin rights, directly or through their group), **Nextcloud / ownCloud** (group *admin*), **WHMCS** (active staff accounts) and **Laravel** apps with their own `admins` table: site, customer, login, e-mail address and since when the account exists. Other systems than WordPress get a small label. Only the install in a site's document root counts (old copies next to it are skipped), and only databases on this server are read, read-only.
- **Whether the address is in a known data breach**: *Pwned: 3 breaches*, with the breach names and years (hover a name for the kind of data that leaked). Pwned addresses have a **red shield** and are printed in red, as in a site's *WordPress admin accounts*.
- It works like the site list: **search** (site, customer, login, address or breach name), filter buttons **All · Pwned · Not pwned · Not tested** with their counts, and **Group** (one block per site) or **Sort** (each address once, with every site it is administrator of; click a column to sort by address, number of sites or number of breaches, so the address that controls the most sites is on top).
- **Other e-mail addresses:** add any address by hand (your own, a colleague's, a customer's) and remove it again. Each user sees the addresses they added; the administrator sees all of them.
- Resellers and customers see the accounts of their own sites.

**Tested once.** A breach is history: an address that was in a breach stays in it. So each address is tested only once and the result is kept; a site's *WordPress admin accounts* section uses the same result, so an address is never sent twice. A failed test is tried again. **Check N addresses** tests the ones that were never tested, one after another within the service's rate limit; each test appears in the **Scan Monitor** (*Pwned?*, red), with the wait for the request limit and the result. You don't have to keep the page open: a background task tests a few addresses every hour, and the nightly run tests new ones too. Accounts are read again every 6 hours (**Read accounts again** for right now).

**What to do with a pwned address.** A pwned address does not mean the site is hacked; it means a password used with that address may be known to attackers.

1. Ask the owner of the address to set a new, unique password for the WordPress account (or click **Reset pwd** in the site's details), and for every other place they used the old one.
2. Turn on two-factor login for WordPress administrators.
3. Check the site's admin accounts for ones you don't know (the *WordPress admin accounts* section flags new accounts, bot-like names and foreign e-mail domains), and remove them.
4. If the site was flagged, scan its files, clean them, and ask the vendors for a review (see [Cleaned, but still red?](#cleaned-but-still-red)).

**Fix a pwned address** (administrator). Click **Fix…** next to a pwned administrator address and choose:

- **Warn** (recommended, the default): an e-mail only; nothing is changed. It asks the owner to check the account and set a new, unique password, with *Log in and change password* and *Forgot password* links for every site where the address is administrator (WordPress, Joomla, Drupal, Wotan, Nextcloud, WHMCS and Laravel).
- **Emergency: reset and warn**: the WordPress password is reset to an unknown random password (WP-CLI, run as the site's own user), the account is logged out everywhere, and the e-mail explains why the password was reset and links to each site's *Lost your password?* page. Only for WordPress accounts; requires WP-CLI on the server.

Both e-mails come from the server administrator's Plesk address and name the server as you open it. They list every breach (year, what leaked, how the passwords were stored), and under each site **what is known about the account**: last login with date and IP address (from WordPress' login sessions or a logging plugin such as WP Last Login or Stream; Joomla, Drupal, Nextcloud and WHMCS store it themselves), active login sessions, the last page or post edited, and when the account was created, so the owner can spot a login that was not theirs.

The panel shows the sites with that activity and a **preview** of the e-mail. **Send test** sends it to an address of your choice, marked as a test, and changes nothing. Sending for real asks for confirmation; the address is then marked *✓ warned* or *✓ reset* with the date, and the Log tab lists it.

**Settings → Breached admin accounts** (administrator) chooses the service; the Pwned Admins tab shows which one is in use, with a link to it. **Off** sends nothing and hides the Pwned Admins tab for everyone:

| Choice | Notes |
|---|---|
| **XposedOrNot** (default) | Free, no key. Breach years and leaked data come from its public breach list, fetched once a week. It allows about 25 tests an hour and Stingy Scanner keeps to 90 a day, so a large server is done in a few days, in the background. |
| **Have I Been Pwned** | Your own API key from [haveibeenpwned.com/API/Key](https://haveibeenpwned.com/API/Key) (paid subscription). The key is tested and its rate limit read when you save it. Breach data under CC BY 4.0. |
| **Off** | Nothing is sent; the overview still lists the accounts, without breach results. |

Only the e-mail address is sent, once per address. No passwords or password hashes ever leave the server.

## External sites

Watch the reputation of sites that are **not hosted on this server**: **Settings → Add custom not hosted domains → Add site** (type `example.com`, or paste an address). They are checked like the hosted sites by VirusTotal (lookups, nightly refresh, Rescan), Google Safe Browsing and AVG / Avast, and they count under Infected, Suspicious and Clean, marked **External** in the list and grouped under *External sites*. ClamAV, Maldet, Imunify and Pwned? do not apply: the site's files and accounts are not here.

Remove a site in Settings → Add custom not hosted domains, or with **Remove from the list** in its details. Each user has their own external sites (and gets them in their notification e-mails); the administrator sees and can remove all of them. A hostname that is hosted on this server cannot be added: it is already in the list.

## Settings

![Settings: the index of all sections at the top, then the Reputation services group with VirusTotal and its daily budget (keys hidden)](docs/screenshots/settings.png)

The **Settings** tab starts with an **index**: one column per group, with a link to each section (only the sections you can use are listed). Every group heading and every section has an **↑ Index** link back to it. The **search box** in the header finds sections by title, text, option names and aliases (for example *yara*, *api key*, *fail2ban*, or Dutch words such as *quarantaine* and *klant*); matching options are highlighted, Esc clears the search. Sections are indented in the one-page Index view only, not in the tabbed view. The sections, grouped (text in Settings is never lighter than rgb(32, 32, 32), for easy reading):

**Reputation services**
- **VirusTotal**: the API key, with a green check *API key active* when VirusTotal accepts it (a red cross when it doesn't). Administrator: **Resellers and customers may use my API key** (see [Users and roles](#users-and-roles)).
  - **Daily API budget**: the number of VirusTotal calls made today, large, split into background scan and manual rescans.
  - **Max calls / day** (default 500, the free tier).
  - A slider with a thin black line: left of it is the **background scan**, right of it is **reserved for manual scans (%)**. Each part is coloured and shows in orange how much of it was used today.
  - How long clean and infected results are cached.
- **Google Safe Browsing** (administrator): on/off, API key with green check, calls today, requests per minute, and how to get a key with direct links to the Google Cloud Console. See [Google Safe Browsing](#google-safe-browsing-optional).
- **AVG or Avast – Experimental** (administrator): **AVG Web Shield**, **Avast Web Shield** or off, with calls today and requests per minute. AVG and Avast are the same engine, so only one of them is checked. See [AVG / Avast Web Shield](#avg--avast-web-shield-optional-experimental).
- **Review requests**: who signs a review request to a vendor (name, company, e-mail address), used on the forms that allow it and in the ready-made texts. See [Tools → Vendor requests](#tools--vendor-requests).

**Sites**
- **Sites to scan**: all hosted websites, or WordPress sites only.
- **Add custom not hosted domains**: sites hosted elsewhere, see [External sites](#external-sites).
- **WordPress admin accounts** (administrator): enable or disable the rogue admin scan for all users on the server, the trusted admin addresses and the e-mail when admin rights change. When enabled, the **WordPress admin accounts** section appears at the bottom of every site's details panel. See [WordPress rogue admin detection](#rogue-admin-detection-administrator).
- **Breached admin accounts** (administrator): which service tests the administrator addresses in Tools → Pwned Admins (Off, XposedOrNot, Have I Been Pwned) and the Have I Been Pwned API key, tested before it is saved. Off also hides the Pwned Admins card in Tools. See [Pwned Admins](#pwned-admins-data-breaches).

**Scheduling**
- **Queue Management & Scan Scheduling** (administrator): every automatic scan with its switch and interval, and the Expected CRON Queue, see [Queue Management & Scan Scheduling](#queue-management--scan-scheduling).

**On this server**
- **File scanners** (*Internal serverside file scanners*): ClamAV, Maldet and Imunify, the Stingy File scanner and Heuristic Malware Detection, see [File scanners](#file-scanners-clamav-maldet-imunify).
- **Quarantine** (administrator): how long quarantined files are kept, and delete them all.

**Notifications**
- **E-mail notifications**: the summary e-mail when a site's status changes, see [Notifications](#notifications).
- **Plesk notifications** (administrator): which kinds go to the bell at the top of Plesk, how each one shows (Alert, Warning, Information) and a Test per kind, see [Notifications](#notifications).
- **E-mail sender** (administrator): see [E-mail sender](#e-mail-sender).

**Maintenance**
- **Installation statistics** (server administrator): *Talk to mama: Share installation statistics*, **off by default** (opt-in). See [Installation statistics](#installation-statistics-talk-to-mama).
- **Log rotation** (administrator, whole server): a scan log larger than the limit (default **5 MB**) is compressed to an old copy (`cron_<user>.log.1.gz`, `.2.gz`, …) and a new log is started; at most **5** old copies are kept, none older than **90 days**. The limits apply to each log file (every Plesk user has their own). Checked every 5 minutes and before the nightly scan.

Each online service has its own coloured block with its logo, so you see at a glance which service a setting belongs to.

## Users and roles

Stingy Scanner works at all three Plesk user levels: **administrator**, **reseller** and **client**. Each user opens it from their own Plesk panel and only ever sees their own sites.

| Level | Sees |
|---|---|
| **Administrator** | Every hosted site on the server |
| **Reseller** | Their own sites and those of their customers |
| **Client** | Only their own sites |

Every user has their own settings: API key, budget, sites to scan and notifications. Whether resellers and customers without a key of their own may use the administrator's VirusTotal key is up to the administrator: **Settings → VirusTotal → Resellers and customers may use my API key** (on by default). When it is off, each reseller and customer adds their own key in their Settings (free at virustotal.com); until then they cannot check or rescan sites, and a rescan they leave to the server is never done with the administrator's key. A rescan the server finishes always uses the key and the daily budget of the person who started it. The nightly scan of the whole server is the administrator's and uses the administrator's key.

**Orphan databases** for resellers and customers: they see the details (database, tables, size, why it is orphaned, the last ClamAV result and a link to the Databases page in Plesk) of the orphan databases in their own subscriptions only, never another customer's. *Back up* and *Scan with ClamAV* run as root and stay with the administrator.

The administrator can switch Stingy Scanner off for resellers and/or customers in **Settings → Access for resellers and customers**: the entry disappears from their Plesk menu, the page refuses them and they get no e-mails from it. The sites are still scanned; only the administrator sees the results.

## Notifications

In **Settings → Notifications**, each user can switch on e-mail for when one of their sites changes status:

- **When a site becomes:** Infected, Suspicious, and/or Clean again (only after it was infected or suspicious, so a first clean result doesn't count).
- **Send to:** one e-mail address. Leave it empty to use the address of your Plesk account.

You don't get an e-mail per site. Changes are collected and sent as **one summary e-mail** with:

1. the status changes (old → new status, score, and the vendors that flag the site), and
2. the full list of your sites that are **infected right now**, plus the suspicious ones.

The summary goes out at the end of the nightly scan, and during the day 10 minutes after a change, so several changes share one e-mail. A site that flips back to its old status before the summary is sent is left out. **Send test e-mail** sends a sample summary with your current infected list.

Mail is sent with the server's own mail system (PHP `mail()` via sendmail), from the administrator's e-mail address. Keep in mind that a single vendor flagging a site can be a false alarm, so check a site before alarming its owner.

**Plesk notifications (the bell).** Stingy Scanner can also put its news in Plesk's own notifications, with its logo: a site that became infected or suspicious, a site that is clean again, and admin rights that changed on a site. Choose the kinds in *Settings → Notifications → Plesk notifications* (default: infected, suspicious and admin changes). On each kind's line you also choose how it shows in Plesk, as a pop-up at the bottom and under the bell: **Alert** (red, stays on screen until you close it), **Warning** (orange) or **Information** (green); the last two close by themselves. The defaults: *infected* is an Alert, *suspicious* and *admin changes* a Warning, *clean again* Information. **Test** next to a kind sends one notification of that kind in the chosen style (and saves the style), so you see exactly how it will look. Several status changes are combined into one notification per kind within 5 minutes, and a click opens Stingy Scanner. Plesk can switch each kind off too (*Tools & Settings → Notifications → Panel*). These are for the administrator.

## Access-log security scan

Open **Dashboard → site details → Access log security scan** to read the site's retained access logs and review signals from the last 24 hours. The progress bar shows the current log file, files/bytes/lines read, recent requests and failed-login signals, followed by firewall, mail, Wordfence, stored-comment and WHMCS stages when available. The percentage represents stages; the log-reading portion is measured by bytes, not a time estimate. Request patterns are signals, not proof that a password was rejected or an attack succeeded.

**Tools → Log file scanner** lists every website's failed logins and comment posts. Opening a website there works like the Dashboard: other open panels close, the other rows are hidden, and closing the panel brings the list back without moving the row.

**BAN [number] IP's** per website, and **BAN IP's of selected websites** for the checked rows, ban the addresses with more failed logins than the threshold (see [IP blocking](#ip-blocking-and-banned-addresses)). A light blue, disabled button reads *BAN 0 IP's*: that website has no address above the threshold in the chosen period that is not banned yet. Banning runs on the server as a Plesk background task, one website after another, with an entry per website and a Stop button in the Scan Monitor; the page can be refreshed or closed. The **Spam overview** shows tiles for total, approved, trashed and spam comments (spam = the comment findings of the latest database scan).

The same task appears in Scan Monitor. Progress updates replace only the small progress block; they do not rebuild the site list or findings on every poll. Polling pauses while both the scan panel and monitor are closed, or the browser tab is hidden; the scan request itself continues. Rescan logs starts a fresh read.

The panel shows all-time WordPress spam-status totals, spam created in the last 24 hours, a bounded recent-comment preview and the latest native database finding summary. **Open Database scan** goes directly to that site's deep overview; **Scan database content** runs the native scan. These counts are separate from scanner findings and HTTP comment-submission attempts. A comment's recent period uses its creation date, not the date it was marked as spam.

Both gauges share the same visual interaction. After the opening animation, hover over the front needle to point it toward the cursor, or over the rear counterweight to move the rear toward it. No click or drag is needed. The needle tracks smoothly within its stops and returns with a damped bounce when the mouse leaves. This changes only the visual angle, never the displayed measurement. A zero reading opens with a 100% → 0% sweep and an inward bounce, mirroring the full-scale end-stop bounce. Both visible needle sections are thicker, with enlarged invisible hit areas.

Opening a section or receiving a new scan result may play the opening sweep once. Periodic refreshes of an already-open section do not replay gauge or section-body entry animations. Reduced-motion preferences are respected, and no spring animation loop runs after the needle settles.

## Statistics

The **Statistics** tab shows how infections develop, per day, over the last **1, 2 or 3 months**. The administrator sees the whole server; a **reseller** sees only their own customers and sites, and a **customer** only their own sites:

- **Infected** and **suspicious** sites per day, as lines.
- **Daily changes in site health**: green bars for improvements (including infected → suspicious), red bars for worsening, and a seven-day average of improvements minus worsening. Each recorded transition counts once. Days use the server timezone, including changes just after midnight.
- At the top: infected and suspicious now, with the change since the start of the period; how many sites were cleaned in the period; and the number of clean sites.
- Hover over a day for its figures, or open **Show as table**.
- **Recent status changes**, newest first (newly added sites and sites that left the list are hidden by default; untick **Hide added and removed sites** to include them), one line per change: the date (time), the status before and after as coloured badges with a solid arrow between them (green = better, red = worse), and the site, for example `20-11-2026 (11:10)  [Infected] ➡ [Suspicious]  flower-centrum.example`. Click the site to open its VirusTotal report. A site that was infected or suspicious and leaves the site list (deleted, disabled or suspended in Plesk) shows as *Left the list*. Changes from before this list existed are filled in once from the scan logs.

![Statistics in 2.19: infected, suspicious and clean sites per day on a logarithmic scale (3 months, the shaded days are demo data), and sites cleaned per day](docs/screenshots/trend.png)

*The shaded days are demo data; the days after are real totals.*

![Recent status changes: VirusTotal status changes and AVG / Avast classifications per site](docs/screenshots/status-changes.png)

One snapshot is kept per server calendar day and refreshed by the nightly scan (for the server, every reseller and every customer), and whenever someone opens the dashboard. The history is kept for about a year in the data folder (`vt_history.json` for the server, `vt_history_r_<login>.json` per reseller, `vt_history_c_<login>.json` per customer). Demo data is only added when you run the demo script below.

To see what the graph looks like before there is any history, you can fill the last 92 days with made-up example data (clearly marked as *demo*, shaded in the graph, and replaced by real totals day by day). The script is not part of the extension package; it is in [`tools/`](tools/seed_demo_history.php) in this repository. Copy it to the server and run it there:

```bash
cd /tmp && curl -sO https://raw.githubusercontent.com/dzaal/StingyScan-for-Plesk/main/tools/seed_demo_history.php
sudo -u psaadm /usr/local/psa/admin/bin/php seed_demo_history.php
```

Options: `--resellers` also fills every reseller's history, `--customers` every customer's. The demo figures are scaled to the number of sites (never more infected sites than there are) and end at today's real totals. `--remove` deletes all demo days again, everywhere. Resellers and customers see the same *Demo data* note and shading, so they can tell it's example data.

## Orphan databases

**Tools → Orphan databases** is a list of WordPress databases on the server for a hostname under one of your domains that doesn't exist in DNS: usually old copies, test or staging sites (`staging.`, `test.`, `2025.`, …) whose database was never removed.

Nobody can visit them, but VirusTotal often still has them on file, sometimes as infected, and an old copy that is never updated is an easy target. Per hostname you see:

- **The database**, the number of tables and their **size**, and the subscription it belongs to.
- **Whether a live site still uses it** (the extension reads the `wp-config.php` files on the server):
  - *No WordPress install on this server uses this database*: the whole database can go.
  - *Old tables inside a database a live site uses*: the old copy shares a database with a live site, under its own table prefix (for example `WzyRCpCbc_*`). **Delete only those tables, never the database**, or the live site goes down.
  - *A WordPress install on disk uses these tables*: check before deleting anything.
- **Scan database content** opens the native scan for that exact disconnected database/prefix, without a VirusTotal lookup or requests to its former site address. A separate ClamAV database-dump scan remains available when installed and permitted.
- **The cleanup analysis** in Database scan, the same as for a WordPress site: donut, estimate per category, *Cleanable* column, Dashboard chart and the hatched slices in *How the data is stored*. It shows how much of the old copy is revisions, spam or leftovers. **Clean up** and **Trash all comment findings** stay disabled, with the reason: cleaning up runs through the WordPress installation of a website, and an orphan has none. The server refuses every cleanup step except the analysis for them.

Buttons (administrator only):

- **Back up** makes a `.sql.gz` copy of the database, or only of the old tables, in the subscription's `private/vt-db-backups/` folder, owned by the subscription's user. Nothing is deleted.
- **Delete in Plesk ↗** opens the subscription's **Databases** page in Plesk. Delete the database there, or use phpMyAdmin from that page to drop only the old tables.

Stingy Scanner does not delete orphan databases or their tables. After you delete a database, the hostname disappears from the list within a day, or right away with **Refresh site list** in the menu next to **All**.

## Database scan

**Tools → Database scan** checks accessible WordPress databases for injected scripts, redirects, hidden spam links, suspicious scheduled hooks and changed site addresses. It also lists account-authorized orphan database/prefix targets, clearly labelled **Not connected to a website**. External websites are excluded. Orphan Databases offers the same **Scan database content** command.

**Live WordPress sites are checked automatically each server day**, independently of VirusTotal keys or quota. A separate Plesk task checks for due sites every five minutes and processes them serially in bounded batches. A successful manual scan counts for that day; failed checks are retried after an hour. Sites without a live configuration and disconnected databases remain manual.

Click **Scan**, or choose **Rescan / Scan all** from a category dropdown. Category counts and actions follow the site search, including matching sites inside collapsed groups. Work runs serially, supports Stop and appears in Scan Monitor. No scan starts just by opening the overview, and no VirusTotal quota is used. Inventory loads independently of Dashboard startup, with the shared page-loading indicator.

**Trash all comment findings** (in the red panel *Full spam clean up*) puts every comment and forum reply with a finding in the WordPress Trash, not only the 200 listed ones. It runs on the server as a Plesk background task in keyset batches of 100: it keeps going when the page is refreshed or closed, the page picks up its progress again when the site is opened, and **Stop** stops after the current batch. Scanner-approved findings are skipped. Every batch is checked again and backed up privately before WordPress trashes it; disabled WordPress Trash refuses the action. **Clean form spam** does the same for Flamingo contact-form messages. A database rescan refreshes totals afterward. Use individual review for uncertain material: WordPress publication approval and scanner approval are separate.

The list has a sortable **Total size** column (the tables of the row's prefix, data plus indexes) and a **Cleanable** column with a small chart of the share the cleanup can remove. The search box also filters on size: `>100mb`, `<1gb`, `>=500kb`, or just `2gb` for at least 2 GB.

Opening a site in the list closes any other open site, hides the other rows and slides its panel open; closing it brings the list back without moving the row. Click the **Last scan** header to sort on the date of the latest database scan (newest first; click again to reverse). The status filter and framework filter are reset each time you open Database scan. When no site matches, the list names the active filters and offers **Clear filters**.

See the [Database scan review guide](docs/database-scan-guide.md) for a step-by-step spam review workflow, an actual saved **Amstelglorie spam-reply screenshot**, and the related **Tools → Frameworks** hosting application overview.

### Database cleanup

Opening a site runs the **cleanup analysis** by itself (read-only). The chart, an estimate per category and **Clean up · about X MB** sit on top; the settings (what to clean up and what to keep, such as the newest *N* revisions and a minimum age) fold away below. The categories:

| Group | Categories |
|---|---|
| Posts | old revisions, old auto-drafts, posts in the Trash |
| Comments | pending, spam and trashed comments, pingbacks, trackbacks |
| Leftovers | post, comment, user and term metadata without their item; orphaned taxonomy relationships |
| Caches | expired site and network transients, post-bound oEmbed caches, byte-exact duplicate metadata |

Each category shows its count, size and a preview of the rows. Percentages are a share of the **whole database**, as in *How the data is stored*; totals count overlapping rows once. Spam comments are the ones WordPress itself marked as spam (`comment_approved = 'spam'`), not a guess by the scanner.

**Clean up** asks for a confirmation that fixes the selection. It runs as a Plesk background task in batches: every row is checked again right before WordPress deletes it, each batch is backed up privately first, a retry does not count twice, and it can be stopped and resumed. It appears in the Scan Monitor and ends with a report per category. Scanned sites without an analysis get one in the background when the list opens, one at a time.

**How the data is stored** (in *Database information*) is a pie of the database by kind of content. After the analysis, the part the current selection can remove is a hatched slice of its own. The largest slices carry a callout with their name and share; hovering a slice or callout highlights its legend row, and the other way round.

### Reading findings

Click a site row or **Details** to expand its light-grey findings panel. Group, site and detail arrows point right when closed and down when open, rotating around their centre. The site list shows a slim progress line; detailed stages and counters are in Scan Monitor.

The Dashboard shows a separate **Database** status beside the reputation score, with the last scan time in its tooltip and a link to the findings. It is separate from the VirusTotal verdict. Site-panel database, file and administrator section headers use matching red count circles and red **item(s) to review** text.

Each finding identifies its record ID, database, table, field, WordPress type/status and available creation/modification timestamps. Metadata shows the parent post/page ID. GMT dates display in the browser's locale/timezone; a WordPress date without GMT is labelled **Site time**. Long titles are shortened with a full hover tooltip. Previews remove CSS clutter and highlight whole spam words; `cialis` matches, while `spécialisée` does not. This does not change the stored content.

**Online** means evidence was matched in checked public HTML. **Stored only** means a finding is stored in the database but is not normally public, such as a draft or internal record; it is not a declaration that the content is safe. **Not observed** means evidence was not found on the pages checked. **Inconclusive** means the public check could not establish exposure. Public checks cover at most six same-site pages, use DNS-pinned bounded requests, and do not execute JavaScript or fetch external script hosts.

The keyword box above findings filters the displayed records. Individual checkboxes, their surrounding labels and **Select all findings** select matching visible rows. Selection and compact **Approve / TRASH** actions are available above and below the table. The right-hand actions remain visible while scrolling a wide table. Approved findings collapse to one green summary line and can be expanded again.

### Approvals and cleanup

**Approve** records an exception for the exact finding; it does not change WordPress content, publication status or moderation status. Bulk approval validates every selected current fingerprint before saving the batch; already-approved findings are skipped. Changed content or new findings require review after the next scan, so an approved site can become flagged again. Source values up to 1 MiB support full-value approval fingerprints; the separate content-detection limit below still applies.

**TRASH** moves the selected comment or whole post/page/reply into WordPress Trash immediately, without a scrolling confirmation or permanent-wipe option. Bulk Trash applies to selected comments and forum replies, not regular posts/pages or settings. Comments run in batches of at most 100; replies run serially with their own guarded plans. Explicit selections may include approved comments. Already-trashed items are excluded.

For a **post-metadata** finding, TRASH targets the **parent post/page**, not just the metadata field. It can remove legitimate content along with the finding. WordPress Trash must be enabled; the homepage, posts index and pages with published children are protected. Incoming links may stop working. Restore the item in WordPress before its configured automatic Trash expiry.

Primary options-table findings offer **DELETE**, which removes the **entire setting** through WordPress. Settings have no Trash; deleting a plugin/theme option can reset configuration or alter page layout. The setting name alone does not establish spam. Core URLs, active plugins/theme, roles and other protected configuration are refused. There is no bulk setting deletion.

Only saved findings in the primary live installation are eligible for cleanup. The helper uses WP-CLI as the site user and checks the current database, prefix, content and status again before changing anything. Direct actions also verify the displayed fingerprint. Private backups are written first under root-only `/var/lib/stingyscan/`: complete selected comment rows/metadata, whole posts with associated metadata/comments, or the full option name/value/autoload. Backups remain local until the server administrator removes them; option recovery requires administrator assistance. Single-use cleanup plans expire after ten minutes. Partial failures report how many records changed. Purge any page cache and rescan after cleanup.

### Scope, exclusions and limits

The scanner streams all eligible rows in supported options, posts, postmeta and comments tables in 250-row pages, with no total-row cap. Transients, revisions/auto-drafts, trashed comments/posts and metadata belonging to trashed posts are excluded. Post SMTP sent-mail archives (`postman_sent_mail`) and their metadata are excluded because they can quote Wordfence/WAF alerts. Dedicated plugin/WAF log tables are outside the content-table allowlist. Ordinary pages and security settings remain scanned, even when their titles or values mention a security plugin. File scanning is separate and unchanged.

The scan has a 95-second overall budget, a 20-second query limit and a 64 KiB inspection bound per field. The displayed high/medium finding list is capped at 200; counts include other matches. **Long values truncated** means only the bounded beginning of those fields was inspected, not that cleanup damaged them. Timeouts and other incomplete reads remain explicit; they are not a clean result. A fresh scan after cleanup refreshes totals and can reveal findings beyond the earlier display cap.

Live installations may include up to 50 multisite blogs. Disconnected scans stay within the exact authorized prefix and do not follow other multisite prefixes. They do not contact old site addresses or offer WordPress edit, approval or cleanup controls; they do get the read-only cleanup analysis. A stored address is shown as a previous address, not proof of a current connection or of offline exposure.

### Encoded email links

**Settings → Native database malware scanner → Allow encoded email links** is enabled by default. It recognises decimal `String.fromCharCode` email addresses inside plain links and simple `document.write` mailto anchors. No stored JavaScript is executed. Other payloads, redirects and mixed scripts remain subject to inspection. Disable this exception for strict matching and rescan after changing it.

### Local malicious-host list (abuse.ch)

Administrators can add their own **abuse.ch Auth-Key** beside **Allowed script hosts** in the **Native database malware scanner** section of Settings, below the internal file scanners. This built-in scanner needs no ClamAV/Maldet installation; its section explains the database and online stages and links directly to the tool. Get a key from [abuse.ch Authentication](https://auth.abuse.ch/); each server uses its own key. The password field never returns the saved key; blank keeps it, and **Remove stored abuse.ch key** disables the feature. **Test** makes a single, one-result URLhaus request without submitting a site URL. Both GitHub and Catalog editions require a configured key before downloading anything.

The existing five-minute maintenance task attempts a refresh at most once per hour, including failed attempts. It downloads the documented [URLhaus recent CSV export](https://urlhaus.abuse.ch/api/) and retains only `url_status=online` rows. The CSV schema is `id,dateadded,url,url_status,last_online,threat,tags,urlhaus_link,reporter`; a missing/changed header, invalid rows, failed request or size/time limit preserves the previous list and records a `[threathosts]` Scan log message. Each download is bounded by the remaining 30-second refresh request budget and 32 MiB. The recent export covers recent additions, **not all historical active URLs**. Export details beyond the public sample require signing in to abuse.ch; no live feed was authenticated during development.

**Also use ThreatFox domains** is off by default. When selected, the refresh merges domain and URL-host IOCs returned by [ThreatFox `get_iocs` for seven days](https://threatfox.abuse.ch/api/). A ThreatFox failure also keeps the previous complete list. Disabling ThreatFox excludes its cached entries immediately. Hostnames are normalized and deduplicated; IP-only entries are retained separately and are not matched as hostname suffixes. Local lookups include parents only down to the registrable domain, respecting the bundled [Public Suffix List](https://publicsuffix.org/list/) including private hosting suffixes (MPL 2.0; original notice retained in `plib/resources/public_suffix_list.dat`). No runtime PSL download is made.

Listed external script/iframe hosts yield `urlhaus-host` (**High / infected**); plain links in posts/comments yield `urlhaus-link` (**Medium / suspicious**). Findings retain the actual source, threat and first-seen date; ThreatFox matches have their own badge rather than being attributed to URLhaus. Allowed hosts always override list-based findings and show an exemption note. Badges open the provider's browse page only when clicked. Lists do not establish that stored content is currently online; run **Scan** for public HTML evidence. Existing saved results need a new database scan to include list checks.

Malicious-host data is provided by **abuse.ch URLhaus** and optionally **abuse.ch ThreatFox**. Use is subject to their [Terms of Use / fair-use principles](https://abuse.ch/faq/#tos), [URLhaus terms](https://urlhaus.abuse.ch/api/#tos), and [ThreatFox terms](https://threatfox.abuse.ch/api/#tos); commercial usage may require a subscription. No feed, credentials or customer inventory is shipped with Stingy Scanner.

Daily native monitoring is implemented. The [server-wide monitoring proposal](docs/proposals/database-scan-server-wide.md) retains further ideas that are not enabled, such as configurable nightly budgets and additional notifications.

## Cleaned, but still red?

A red or orange site raises two questions for the webmaster: *who* says the site is unsafe, and *how* do I get that changed once the site is clean? Stingy Scanner answers both on the same screen, so you don't have to search for each vendor's support page yourself.

![Vendors that flag a site, with review links and the steps to get delisted](docs/screenshots/why-flagged.png)

The status in Stingy Scanner comes from **VirusTotal**, not from the files on your server. VirusTotal shows what dozens of security vendors think of a site, and **each vendor keeps its own blocklist** and updates it on its own schedule. So after you clean a site, it can stay *infected* or *suspicious* in the dashboard for a while: sometimes hours, often days, sometimes weeks, and some vendors only remove a site when you ask.

The overall verdict is VirusTotal's too, not Stingy Scanner's: a single vendor that calls the site *malicious* makes it **infected** (red); vendors that only call it *suspicious* make it orange. VirusTotal regularly **adds new vendors**, and a newly added vendor that already had the site on its blocklist can turn a site from *suspicious* to *infected* overnight, without anything changing on the site. The *Why?* panel says so; compare the vendors with the site's history (a vendor that appears for the first time may simply be new on VirusTotal), check the site anyway, and ask that vendor for a review if it is clean.

Click a flagged site's row, or its **score** (for example *8/92 · Why?*). A second line opens with:

- **The vendors that flag the site** and what they call it (for example *Fortinet: malware*).
- **A review link per vendor**: a form or e-mail address where you can report that the site is clean. The contacts come from [VirusTotal's list of vendor contacts](https://docs.virustotal.com/docs/false-positive-contacts); where a vendor has its own form for websites, that form is used instead (for example [alphaMountain](https://alphamountain.freshdesk.com/support/tickets/new) and [Gridinsoft](https://portal.gridinsoft.com/false-positive)). For a vendor that is not in the list, the link goes to VirusTotal's list. Opening a review link **copies the site address to your clipboard**, so you can paste it straight into the vendor's form; a note above the table explains this.
- **Which vendors you already asked.** A click on a review link is remembered per site and per vendor, with the date and time and who clicked (*✓ Requested 21-11-2026 (22:58) by admin · denied · undo*). When a vendor turns the request down (for example because the site was added to its list less than a day ago), click **denied** and optionally give the reason: the note disappears so you can ask again later, and the history keeps *Review denied* with the reason. *Undo* is for a click made by mistake. It is saved on the server (`vt_reviews.json`), so everyone who manages the site sees it. The header shows at how many of the flagging vendors a review was requested.
- **The history of the site**, newest first: when it was first detected (score and vendors), when each vendor started or stopped flagging it, its status changes, and every review request: which vendor, via website form or by e-mail (and to which address), and by whom. Clean sites that have a history get a **History** button on their score. Saved in `vt_sitelog.json`; the first detection of each site is filled in once from the scan logs.
- **The steps to get delisted:**
  1. **Clean the site first.** Use the file scanner buttons to find infected files. Update WordPress, plugins and themes, remove unused plugins, change all passwords (admin, FTP/SFTP, database, hosting) and remove unknown admin users. Otherwise the site is soon hacked and listed again.
  2. **Click Rescan.** VirusTotal checks the site address again with all vendors (one manual API call). The score in the dashboard comes from VirusTotal's report for the whole domain, which follows when the vendors update their own lists, so it does not always drop right away.
  3. **Ask the vendors that still flag it for a review**, using the links. Mention the site address, that it has been cleaned and what you did.
  4. **Google:** if Chrome shows a red warning, the site owner can request a review in [Google Search Console → Security issues](https://search.google.com/search-console/security-issues).
  5. **Rescan again after a few days** to see who has removed it. Infected and suspicious sites are also re-checked daily by the background scan. If a vendor says it has removed the site but VirusTotal still shows it, open the `www.` and `http://` versions of the address on virustotal.com and click **Reanalyze** on each: VirusTotal keeps a separate report for each version.

**Vendors that often flag websites**, and where to ask for a review (checked November 2026):

| Vendor | Where | Notes |
|---|---|---|
| alphaMountain.ai | [false-positive page](https://www.alphamountain.ai/false-positive/) | Ticket form; you have to log in or sign up. After approval it takes up to 24 hours to apply; then reanalyze on VirusTotal. Many site owners complain about slow answers. |
| Gridinsoft | [portal.gridinsoft.com/false-positive](https://portal.gridinsoft.com/false-positive) | Gridinsoft's own form for websites (not their support desk). It works without an account only for an e-mail address Gridinsoft has not seen before; with an address that was used there already, you need a free Gridinsoft account. Give the full address and proof the site was cleaned. Gridinsoft also looks at other vendors' verdicts, so ask the others first. |
| Fortinet | [Malicious URL Appeal](https://www.fortiguard.com/faq/malurl) | Web form: the URL, your name, e-mail and company, and a comment. (Not the "classification dispute" form, which is for software.) |
| Sophos | [Submit a sample](https://support.sophos.com/support/s/filesubmission) | Choose *Web Address (URL)*; no Sophos account needed. Usually 24–72 hours; you may not get a reply. |
| BitDefender | [bitdefender.com/submit](https://www.bitdefender.com/submit) | Choose *False positive* and *URL*; mention you own the site and add the VirusTotal link. |
| CRDF | [false-positive form](https://threatcenter.crdf.fr/false_positive.html) | Web form. |
| G-Data | [submit a URL](https://www.gdata.de/help/en/general/GeneralInformation/submitFileAppURL/) | Web form. |
| Lionic | [report a false positive](https://www.lionic.com/supports/report-false-positive/) | Web form. |
| Chong Lua Dao | [report a mistake](https://chongluadao.vn/en/report/reportmistake) | Complaint form for mislabelled sites. |
| Trustwave | [VirusTotal detection review](https://support.trustwave.com/virustotal-detection-review/) | Web form. |
| Bfore.Ai PreCrime | [ticket form](https://portal.bfore.ai/knowledge-base/kb-tickets/new) | Ticket form. |
| Webroot | [change request](https://support.threatintel.opentext.com/tools/change-request.php) | Web form. |
| SOCRadar | vt@socradar.io | No form; e-mail with the VirusTotal link. Site owners report that it works. |
| CyRadar | virustotal@cyradar.com | No form; e-mail with the VirusTotal link. |
| MalwareURL | team@malwareurl.com | No form; e-mail with the VirusTotal link. |
| Google Safe Browsing | [Search Console → Security issues](https://search.google.com/search-console/security-issues) | For the site owner; otherwise the [report form](https://safebrowsing.google.com/safebrowsing/report_error/). |

For vendors with only an e-mail address, the link in the extension opens an e-mail with the subject and a short message already filled in, including the VirusTotal link. If a vendor has confirmed the removal but VirusTotal still shows it after reanalyzing, you can send that confirmation to VirusTotal through its [false positive page](https://docs.virustotal.com/docs/false-positive).

The extension does not send review requests itself: each vendor has its own form or address, and a request should come from someone who can vouch that the site is clean.

### Tools → Vendor requests

The *Why?* panel works per site. **Tools → Vendor requests** turns it around: per **vendor**, every site it flags, so you can work through one vendor's form for all its sites at once. Vendors with the most flagged sites come first; Google Safe Browsing and AVG / Avast are included when they are switched on.

- **Search** on vendor name and domain (every word must match), to find a site quickly when a vendor answers.
- **Collapse** a vendor to one line (its name, number of sites and requests), or all of them at once.
- **Check all again with AVG** (or **Avast**, whichever is switched on): asks that service again about every site listed under it, one at a time, without using VirusTotal requests. Each site is a line in the **Scan Monitor** (waiting, asking, the new verdict); *Skip* takes a waiting one out. Handy after you asked AVG or Avast for a review.
- **Per vendor** a short step list: make sure the site is clean, how to ask (a form, a ready e-mail, or no known form), what this vendor asks for, and what to click when it answers. The heading shows the progress, for example *2 of 5 requested · 1 delisting confirmed*.
- **Per site** the vendor's verdict, *request a review ↗*, *✓ Requested* with date and who, *denied* (with the reason) and **✓ delisting confirmed** when the vendor has removed the site (the row turns green and the confirmation goes into the site's history). Click a site name to open its *Why?* panel.
- **Forms filled in for you** where the vendor allows it: **AVG** (everything, including the [alert ID](#faq) you enter once per site from AVG Web Shield's block page, and the description) and **Fortinet** (the URL, your name, e-mail and company). You only pass the vendor's CAPTCHA and click Send; Stingy Scanner never sends a form.
- **📋 text** next to every link: a polite, factual request for the form's description box (the site, the vendor's classification, the VirusTotal link and your signature from *Settings → Review requests*), to edit and copy; *Another wording* gives a new version. For Fortinet, alphaMountain, Gridinsoft and G Data the text is also copied when you click *request a review*.
- **Copy** buttons: one per domain name, and **Copy N domain names** for all shown sites of a vendor, one per line (for forms that take several addresses at once, such as CRDF).

What Stingy Scanner knows about each vendor's form is in [`vendors.json`](#vendor-data-vendorsjson).

### Vendor data (`vendors.json`)

How Stingy Scanner asks each vendor for a review is kept in one file, [`plib/library/vendors.json`](plib/library/vendors.json): per vendor its false positive form (or e-mail address), how the request goes, which form fields it fills in, what goes on the clipboard, and advice. For example Fortinet:

```json
"fortinet": {
  "form": "https://www.fortiguard.com/faq/malurl",
  "method": "prefill",
  "fill": { "url": "{site}", "name": "{my_name}", "email": "{my_email}", "company": "{my_company}" },
  "copy": "text",
  "tested": "2026-11-27"
}
```

- **method**: `form` (open the form), `prefill` (the form takes the fields in `fill` from its address: AVG, Fortinet), `email` (a ready e-mail opens).
- **fill**: form field name → value, with `{site}`, `{domain}`, `{my_email}`, `{my_name}`, `{my_company}` (Settings → Review requests; without a company, the domain of your e-mail address), `{detection}`, `{classification}`, `{alert_id}` and `{text}` (the ready-made description). Empty values are left out.
- **copy**: what goes on the clipboard when you click *request a review*: `url` (the site address), `text` (the ready-made description) or `none`.
- **advice**, **captcha**, **account**, **alert_id**, **tested**: shown with the link, or what we know about the form.

**Your own version:** a copy at `/usr/local/psa/var/modules/stingyscan/data/vendors.json` is used instead of the one in the package, when it is there and valid; so a changed vendor form can be fixed on your server right away. Without either file the page falls back to its built-in list of addresses. Found a form that changed, or one that can be filled in? Please [open an issue](https://github.com/dzaal/StingyScan-for-Plesk/issues) with the address and the field names.

## Google Safe Browsing (optional)

[Google Safe Browsing](https://safebrowsing.google.com) is Google's list of unsafe sites (malware, phishing, unwanted software, harmful apps). Chrome, Firefox and Safari use it to warn visitors, so a listed site loses visitors right away. VirusTotal also shows a Google Safe Browsing verdict, but asking Google directly gives a fresh answer, uses no VirusTotal calls, and links straight to the right review page.

**Set it up** (administrator, once for the whole server):

1. In the [Google Cloud Console](https://console.cloud.google.com/projectselector2/home/dashboard), open or create a project.
2. [Enable the Safe Browsing API](https://console.cloud.google.com/apis/library/safebrowsing.googleapis.com).
3. [Create an API key](https://console.cloud.google.com/apis/credentials) (*+ Create credentials → API key*) and restrict it: *API restrictions* → only **Safe Browsing API**; *Application restrictions* → **IP addresses** → your server's outgoing IP address.
4. In **Settings → Google Safe Browsing**, tick the switch, paste the key and click **Save settings**. The key is first tested with Google's own test page (always listed as phishing); a key that doesn't work is not saved and you see Google's error. A green check *API key active* shows it works. The key is stored on the server and never sent to the browser.

**What it does:**

- **Every night** all sites are checked, up to 250 per request (the `https://` and `http://` address of each), before the VirusTotal scan.
- **Live** when you open a site's details or rescan it.
- A listed site gets a red badge such as *Google: Phishing* and a **Google Safe Browsing (direct)** row in the vendor table, with a link to [Search Console → Security issues](https://search.google.com/search-console/security-issues) to request a review after cleaning. The click is remembered like the other review links.
- Listing and delisting go into the site history and **Recent status changes**; clean results don't, so the feed is not flooded.
- Google's terms do not allow treating a site as unsafe on information older than 30 minutes. A result is therefore used for 30 minutes at most; after that it is shown as *last known* and checked again when you open the details.
- **Limits:** Google gives every project a default quota; see the [Quotas](https://console.cloud.google.com/apis/api/safebrowsing.googleapis.com/quotas) page of the API, where you can also ask for more. The nightly check needs 1 request per 250 sites. When Google answers *quota exceeded*, all checks pause for 10 minutes.

> Google allows the Safe Browsing API for **non-commercial use only** ([terms](https://developers.google.com/safe-browsing/terms)). For commercial use Google offers the paid [Web Risk API](https://cloud.google.com/web-risk). Only the site addresses are sent; Google may use them to improve its services.

Results are kept in `vt_gsb.json`, calls per day in `vt_gsb_state.json`.

## AVG / Avast Web Shield (optional, experimental)

VirusTotal's list does not always show what AVG and Avast think of a site, while many visitors use those products. In **Settings → External reputation checks** the administrator can switch on **AVG Web Shield** (product 147) or **Avast Web Shield** (product 146). Not both: they are the same engine. Both belong to Gen Digital and use one URL reputation database; on a test server every site checked by both got the same verdict and the same detection ID (for example `URL:Botnet`, `URF9C02CF8BEEAC615-0200`), so checking both only doubles the requests. A review request to either one clears the site for both. An older setting with both switched on keeps AVG. It asks the URL reputation service those products use themselves (their antivirus Web Shield and browser extensions) how they classify each site, for example `URL:Botnet`. Only that service is asked; the sites themselves are not visited.

> **Experimental, undocumented endpoints.** There is no public API for this: the service is not documented or supported by Gen Digital, and the format was worked out by hand. It may change, limit requests or stop working at any time, without notice. Settings says so above the switches. Off by default; when it fails, the result shows *Check failed* and nothing else is affected. VirusTotal, which also includes AVG and Avast, stays the main source.

- **Live, not in the background.** The check runs when you open the details of a site and after every rescan. A result of the last 5 minutes is reused; *check again* asks right away. Each product has its own requests-per-minute limit (default 2), and there is never more than one request per second for the whole server. On HTTP 429 all checks pause for the *Retry-After* time (at least 60 seconds). Settings shows the number of calls made today for each.
- **What you see.** AVG and/or Avast are rows of the vendor table in the details, marked *(direct)*: the classification with its detection name, *No classification received*, or *Check failed* with the reason. A classified site also gets a red badge such as *AVG: Botnet* under its status. For a false positive there is a link to the official form ([Avast](https://www.avast.com/report-false-positive), [AVG](https://www.avg.com/en-us/report-false-positive)); you submit it yourself and choose **URL** in the form.
- **History.** The site history and **Recent status changes** note when the classification appears, changes or goes away.
- The latest result per site is kept in `vt_avast.json`.

## How it saves API calls

VirusTotal's free API allows **4 requests per minute** and **500 requests per day**.

| Mechanism | What it does |
|---|---|
| Global rate limiter | Counts every request per API key across all users and never sends more than 4/min or 500/day. |
| Result cache | Clean sites are re-checked after 30 days, infected or suspicious sites after 1 day (both configurable). Opening the dashboard reads from the cache and costs no API calls. |
| Daily budget split | By default 80% of the daily limit is reserved for the nightly scan and 20% for manual rescans. |
| Round-robin queue | The nightly scan continues where it stopped the night before, so even with hundreds of sites every site is still checked in turn. |
| One request at a time | Manual rescans go through a single queue, together with the dashboard's automatic first-time lookups. |

Every API call is a domain report lookup (`GET /domains/{domain}`), a re-analysis request (`POST /domains/{domain}/analyse`) or an analysis status check (`GET /analyses/{id}`). Only domain names are sent to VirusTotal, never site content or customer data.

---

## Requirements

- **Plesk Obsidian 18.0 or newer** on Linux, with root SSH access to the server
- Websites hosted in Plesk. Every active domain and subdomain with web hosting is checked, whatever it runs (WordPress, Joomla, plain HTML, …), plus WordPress sites on a hostname under a hosted domain. Hostnames that only appear in a leftover WordPress database and no longer exist in DNS are listed separately under **Orphan databases** (see below). Forwarding-only domains, domains without hosting and suspended domains are skipped. The list is read from Plesk's own database. To check WordPress sites only, choose **Settings → Sites to scan → WordPress sites only**.
- **Two separate API keys for the external services:** a **VirusTotal API key** for website reputation and an **abuse.ch Auth-Key** for Database scan’s malicious-host lists. Free keys are available subject to each provider’s usage terms; obtain both as described in Step 3. Local database scanning itself does not require either key.
- Optional: a **Google API key** for Google Safe Browsing (free, non-commercial use; see [Google Safe Browsing](#google-safe-browsing-optional)).
- Optional: **YARA** (`dnf install yara`) for [Heuristic Malware Detection](#heuristic-malware-detection-yara), and **librsvg2-tools** (`dnf install librsvg2-tools`) to preview SVG files as a picture. Safe image previews use `setpriv`, `prlimit` and `timeout`, which are part of every current Linux (util-linux, coreutils).
- Optional: **ClamAV** (recommended) or **maldet** for the file scans, and **ImunifyAV / Imunify360** for its results. None of them is required. A file scan uses one engine: ClamAV when installed, otherwise maldet if you enable it in **Settings → Internal serverside file scanners**.

The extension runs on Plesk's own bundled PHP (8.x), so the PHP version of your websites doesn't matter.

---

## IP blocking and banned addresses

Administrators choose **Settings → IP blocking** for the method, default duration and bulk failed-login threshold. **Recheck blocking methods** refreshes installed/active availability without changing rules or the selected method. Fail2ban options appear only when Fail2ban is the effective method.

**Check and create Fail2ban jails** creates or repairs dedicated jails and verifies their active durations and current blocked-IP counts:

| Jail | Duration | Seconds |
| --- | --- | --- |
| `StingyScan-1day` | 1 day | 86400 |
| `StingyScan-1week` | 1 week | 604800 |
| `StingyScan-30days` | 30 days | 2592000 |
| `StingyScan-permanent` | Until manually unblocked | Unlimited |

Existing managed legacy blocks migrate only after their replacements are verified. Their original start/expiry times remain unchanged; unrelated automatic bans are preserved. **Moved** counts migrations, while each jail’s count comes directly from Fail2ban. New native bans expire through Fail2ban; migrated finite bans can still be lifted by Stingy Scanner at their original expiry. The table identifies the release owner. For iptables, the five-minute worker removes expired recorded bans and restores recorded rules after a reboot; expiration is processed on a worker run rather than guaranteed at the exact second.

A block affects the **whole server**, potentially including legitimate web, mail, FTP and SSH traffic. Review the evidence. In **Tools → Log file scanner**, choose the last hour, 1 day, 2 days or 1 week. **BAN [number] IP’s** selects addresses with failures **strictly greater** than the configured threshold: default **5 means at least 6**. Already recorded bans are excluded; a website without such addresses shows a disabled *BAN 0 IP's*. Select websites with the checkboxes to ban the addresses of all of them at once. Banning runs on the server as a Plesk background task, one website after another; the page can be refreshed or closed. Each website has its own entry with progress and Stop in Scan Monitor, and the task also appears in Plesk's own task list. Your own address, trusted IPs and hosts and this server are never banned.

**Tools → Banned IP addresses** provides IP search, sorting by IP/attempts/start/end, method/jail, expiry/release owner, duration changes and Unban. It lists Stingy Scanner’s recorded blocks, not all automatic bans across all firewall jails. Attempts reflect retained log evidence, not necessarily lifetime totals. A changed duration starts now; Unban preserves unrelated automatic bans. Available duration changes depend on the adapter.

Detailed IP-blocking instructions: [English](docs/ip-blocking/en.md), [Nederlands](docs/ip-blocking/nl.md), [Deutsch](docs/ip-blocking/de.md), [Español](docs/ip-blocking/es.md), [Français](docs/ip-blocking/fr.md), [Italiano](docs/ip-blocking/it.md), [Türkçe](docs/ip-blocking/tr.md).

## Installation

### Step 1: Install the extension

Log in to your Plesk server as root and run:

```bash
plesk bin extension --upgrade-url https://github.com/dzaal/StingyScan-for-Plesk/releases/latest/download/stingyscan.zip
```

That's all. Plesk downloads the latest release from GitHub and installs it. The same command updates an existing installation to the newest version.

**Without the command line:** download `stingyscan-<version>.zip` from the [latest release](https://github.com/dzaal/StingyScan-for-Plesk/releases/latest), then in Plesk go to **Extensions → My Extensions → Upload Extension** and select the zip. If you don't see the **Upload Extension** button, enable it once by adding these lines to `/usr/local/psa/admin/conf/panel.ini` on the server (create the file if it doesn't exist):

```ini
[ext-catalog]
extensionUpload = true
```

> Use the zip from the **Releases** page. GitHub's green **Code → Download ZIP** button gives you the *source*, which Plesk can't install.

Installing registers the nightly background scan automatically. You don't need to set up a cron job.

### Step 2: Check the requirements for file scans (optional)

VirusTotal checks work after its key is configured. The **file scan** button in a site's details uses the scan engine already installed on the server (ClamAV, or Linux Malware Detect when ClamAV is missing), next to ImunifyAV / Imunify360's results; see [File scanners](#file-scanners-clamav-maldet-imunify). You can check what was found under **Settings → Internal serverside file scanners**.

### Step 3: Obtain and configure both API keys

**Obtain two different keys: VirusTotal and abuse.ch.** Stingy Scanner does not supply these keys. At startup, a setup panel explains both services and links to their account pages and the corresponding Settings sections. It remains visible to the administrator while either key is missing, whichever tab is opened. A rejected saved key is reported separately as a validation error; it does not restart first-time setup.

| Key | How to obtain it | Where to save it | What it enables |
| --- | --- | --- | --- |
| **VirusTotal API key** | Create/sign in to a [VirusTotal account](https://www.virustotal.com/gui/join-us), then open [My API key](https://www.virustotal.com/gui/my-apikey). Copy the key from your profile. | **Settings → VirusTotal**, then **Save settings**. | Website reputation lookups and rescans. |
| **abuse.ch Auth-Key** | Register/sign in at the [abuse.ch Authentication Portal](https://auth.abuse.ch/) and obtain your Auth-Key. | As server administrator, open **Settings → Native database malware scanner → abuse.ch Auth-Key**, paste it and **Save settings**. Use **Test** to verify access. | URLhaus malicious-host list downloads; optional ThreatFox indicators use the same key. |

Free account keys are available, but eligibility depends on the provider's usage terms: [VirusTotal public API](https://docs.virustotal.com/reference/getting-started) excludes commercial products/services and business workflows; [URLhaus](https://urlhaus.abuse.ch/api/) is subject to fair use and commercial usage may require a subscription. Choose the appropriate service plan for your use.

The keys are not interchangeable. Without a working VirusTotal key, reputation lookups show **Needs API key**. Without an abuse.ch key, no threat-list downloads start; existing local database signatures still work. Resellers/customers may use the administrator's VirusTotal key when sharing is enabled; the server administrator configures the shared abuse.ch feed key. Neither key is needed for local framework recognition.

Open **Stingy Scanner** from Plesk’s navigation or **Extensions → My Extensions**. After saving the keys, choose **Sites to scan**, your VirusTotal daily budget and cache lifetime. See [Settings](#settings) and [Local malicious-host list](#local-malicious-host-list-abusech).

### Step 4: Check that it works

1. Open the **Dashboard** tab. Your hosted websites appear within a few seconds. Sites without a cached result are looked up gradually (at most 10 per page load, 4 per minute); the nightly scan handles the rest.
2. Click **Rescan** on any site. The **Scan Monitor** shows the scan moving through its steps.
3. Optional: switch on the summary e-mail in **Settings → Notifications** and click **Send test e-mail**.
4. Check that the nightly scan is scheduled:
   ```bash
   crontab -l -u psaadm | grep stingyscan
   ```
   You should see a line ending in `stingyscan/scripts/background_scan.php` (the nightly scan) and one ending in `scripts/manual_scan.php` (every 5 minutes: rescans that were still queued when the page was closed).

To start a background scan straight away instead of waiting for 03:00:

```bash
sudo -u psaadm /usr/local/psa/admin/bin/php /usr/local/psa/admin/plib/modules/stingyscan/scripts/background_scan.php
```

> Always run it as `psaadm` with Plesk's PHP (`/usr/local/psa/admin/bin/php`). Running it as root leaves files the panel can't write to, and the operating system's own `php` is often too old for this code.

### Step 5 (recommended): Avoid two scanners sharing one quota

If Plesk's built-in **VirusTotal Website Check** is also active with the same API key, both draw from the same 500 requests per day, and the built-in one checks every hour. Turn it off in its own settings, or remove it:

```bash
plesk bin extension --uninstall website-virus-check
```

---

## Updating

When a newer version is out, a yellow banner appears at the top of the dashboard; the administrator can click **Install** to upgrade in one click. Or run the same command as for installing:

```bash
plesk bin extension --upgrade-url https://github.com/dzaal/StingyScan-for-Plesk/releases/latest/download/stingyscan.zip
```

Plesk keeps your settings, API key, scan results and history, and the nightly task is re-registered automatically. Each release on the [Releases page](https://github.com/dzaal/StingyScan-for-Plesk/releases) lists what changed in it and in all earlier versions; the full history is in [CHANGELOG.md](CHANGELOG.md). In the extension, **About → What's new** links to both.

### Coming from VT Site Scanner (1.x)

Until version 1.35 Stingy Scanner was called **VT Site Scanner** (repository [dzaal/VT-Scanner-for-Plesk](https://github.com/dzaal/VT-Scanner-for-Plesk)). An installed VT Site Scanner updates to Stingy Scanner **in place**: click **Install** on its update banner (1.31.2 and newer), or run as root:

```bash
plesk bin extension --upgrade-url https://github.com/dzaal/VT-Scanner-for-Plesk/releases/latest/download/virustotal-extension.zip
```

This is the same Stingy Scanner, packaged under the old extension id (`virustotal-extension`), so your settings, API keys, results and history stay where they are and the panel address stays `/modules/virustotal-extension/`. After that, updates come from this repository automatically.

New installations use the extension id `stingyscan` ([Installation](#installation)). If a server has both, Stingy Scanner copies the data of VT Site Scanner once and shows a reminder to remove the old one with `plesk bin extension --uninstall virustotal-extension`.

**Upgrading from 1.0.x?** Earlier versions asked you to add a line to root's crontab by hand. Remove that line (`crontab -e` as root, delete the line with `background_scan.php`); the extension now schedules itself.

## Uninstalling

```bash
plesk bin extension --uninstall stingyscan
```

This removes the extension and its scheduled task. To also delete all stored settings, results and logs (including the API key), remove the data directory:

```bash
rm -rf /usr/local/psa/var/modules/stingyscan
```

Root-only files (quarantine, cleanup backups, the cache remediation audit log and the signature index) are in `/var/lib/stingyscan` and are not removed on uninstall. Check the quarantine first, then remove that folder too if you no longer need it.

---

## FAQ

**Does the database scan change my database?**
Scanning and approving findings do not change WordPress content. Explicit **TRASH** and **DELETE** actions do: TRASH moves a comment or whole post/page to WordPress Trash; DELETE removes an entire eligible setting. Both save private backups and apply safeguards. Metadata TRASH targets the parent post/page. See [Approvals and cleanup](#approvals-and-cleanup). **Edit in WordPress** opens the normal editor.

**Who decides whether a site is infected or suspicious?**
VirusTotal, not Stingy Scanner. Stingy Scanner shows VirusTotal's verdict: a single vendor that calls the site *malicious* makes it **infected** (red); vendors that only call it *suspicious* make it **suspicious** (orange); otherwise it is **clean**. The file scanners (ClamAV, Maldet, Imunify) are separate: they look at the files on the server and never change this status. Google Safe Browsing and AVG / Avast show their own result next to it.

**A site went from suspicious to infected, but nothing changed on the site. Why?**
Most likely VirusTotal **added a new vendor** that already had the site on its blocklist. One vendor calling a site *malicious* is enough to make it infected, so a new vendor can turn a site red overnight without a new infection. Open the site's *Why?* panel and compare the vendors with the site's history: a vendor that appears for the first time may simply be new on VirusTotal. Check the site anyway (a file scan, the admin accounts), and if it is clean, ask that vendor for a review.

**I cleaned the site. Why is it still red or orange?**
Each vendor updates its own blocklist on its own schedule: some within hours, others after days or weeks, and some only when you ask. See [Cleaned, but still red?](#cleaned-but-still-red) for how to ask each vendor for a review.

**AVG asks for an "alert ID" when I report a false positive. Where do I find it?**
Only in AVG's own Web Shield: open the site with AVG installed and Web Shield on; the block page shows the ID. It is not derived from the address or the detection name (`URF…`) that Stingy Scanner shows, so the extension cannot work it out for you. Web Shield blocks the page, so opening it this way is safe.

**Does Stingy Scanner change or delete anything by itself?**
Only one thing on websites: [cache malware remediation](#cache-malware-remediation). By default it deletes confirmed malware in verified, disposable cache files after a file scan (executable cache files are quarantined instead). Set it to *Quarantine* or *Off* if you want no automatic deletion. The optional *Stop process* setting can also stop the file owner's processes during a cleanup. Everything else (cleaning, quarantine, password resets, deleting an account, Database scan Trash) only happens when you click it, and some only after a second click. Database backups are copies; Stingy Scanner never deletes a database or a backup. Besides that, it deletes its own temporary files, such as the dump after a ClamAV scan of an orphan database, and quarantined files after the retention period you set.

**Why are orphan databases not checked by VirusTotal?**
Their hostnames no longer exist in DNS, so nobody can visit them and a VirusTotal check would only use quota that the real sites need. You can use the native **Scan database content** command in Tools → Orphan databases, or the separate ClamAV dump scan when available.

**Which sites are checked, and when?**
Three things start a VirusTotal check:
- **The nightly scan** (03:00, server time) checks the sites whose cached result has expired: clean sites after 30 days, infected or suspicious sites after 1 day (Settings → VirusTotal). It uses the *background* part of the daily budget and continues the next night where it stopped, so with many sites every site still gets its turn.
- **Rescan** on a row, or a rescan of a whole category from the arrow next to a filter button: only the sites you pick. These use the part of the budget *reserved for manual scans*.
- **The dashboard itself** looks up, once, a site that has no result yet (a new site). Only while the page is open.

Which sites take part at all is set in Settings → *Sites to scan* (all hosted websites, or WordPress sites only), plus any external sites you added. Orphan databases are never checked by VirusTotal.

**I started a rescan of 20 sites and went to another page. Does it keep going?**
Yes. Every rescan is also put in a queue on the server. While the page is open, the page checks the sites itself, one at a time, at VirusTotal's pace (4 requests per minute). When you leave, the server takes over what is left after 3 minutes: its queue processor runs every 5 minutes and checks up to 6 sites per run (about a minute per site). Closing the browser works the same way. The site that was being checked when you left is checked again from the start.

**When I come back, where do I see them?**
In the **Scan Monitor**, marked **Server**: the site the server is checking now (with its step: asking VirusTotal for a new analysis, VirusTotal analysing, fetching the report), then the waiting ones with their place in line and when the next server run starts. In the table those rows show *In queue #n (server)* or *Server: checking*. Finished sites appear in the monitor as done and their row updates; the page looks every 15 seconds. The queue stays with the server: the page does not take the sites back.

**Can I stop or change what is queued?**
**Skip** takes one site out of the queue (in the browser or on the server); **Cancel waiting** in the Scan Monitor takes out every site the page has not started yet. A site that is being checked right now finishes. The order is the order in which you started them.

**Why does a rescan wait so long?**
VirusTotal's free API allows 4 requests per minute and a rescan needs at least two (ask for a new analysis, fetch the report), with about 30 seconds for VirusTotal to analyse in between. Rescans also stop for the day when the *manual* part of the daily budget is used up (Settings → VirusTotal); the nightly scan keeps its own part.

**The *Clean sites* line in Statistics is higher than the number recorded that day. Why?**
The chart counts every site that is not flagged, at today's number of sites. Earlier days may have counted fewer sites (for example only the WordPress sites, or sites that were not checked yet). The tooltip and the table also show the number recorded that day.

## Troubleshooting

| Problem | What to check |
|---|---|
| "No sites found" | Open the arrow menu next to **All** and click **Refresh site list** (the site list is cached for a day). Only active domains with web hosting are listed; forwarding-only and suspended domains are skipped. |
| "Invalid API key (401)" | Re-paste the key in **Settings**; make sure there are no spaces around it. |
| Many sites stay "Queued" | VirusTotal has never seen these domains; the first lookup submits them for a scan. They resolve on a later lookup or the next nightly run. |
| Rescans say "Daily manual rescan limit reached" | The manual share of today's budget is used up. It resets at midnight UTC, or raise the percentage in **Settings**. |
| Google Safe Browsing: key not saved, or a red cross | The message shows Google's answer. *API key not valid*: re-paste the key. *Access denied*: enable the Safe Browsing API for the key's project, and check that the key's IP restriction contains the server's outgoing IP address. *Quota*: see the Quotas page of the API in the Google Cloud Console. |
| The nightly scan doesn't seem to run | Run `crontab -l -u psaadm \| grep virustotal`, then run the scan by hand (step 4) to see its output. The **Log** tab shows every run. |

## E-mail sender

**Settings → E-mail sender** (administrator) sets the address and name of every e-mail Stingy Scanner sends: the Pwned? warnings to site administrators and the status notifications. Empty = the administrator's Plesk address. The address is also the envelope sender (Return-Path), so receiving mail servers check SPF, DKIM and DMARC against the same domain.

**Check SPF, DKIM and DMARC** looks it up live, from the server:

- **SPF:** does the domain's SPF record allow the server that actually hands the mail to the internet? That is the relay host when Postfix uses one (`relayhost`), otherwise this server's own addresses. Includes are followed.
- **DKIM:** does this server sign mail of that domain (Plesk: *Use DKIM spam protection system to sign outgoing email messages*), and does the published key `default._domainkey.<domain>` match the key on the server? This needs a domain with mail service on this server.
- **DMARC:** is there a `_dmarc.<domain>` record, and its policy. `p=none` only monitors; once SPF and DKIM pass for all mail of the domain, `p=quarantine` makes forged mail in your name land in spam.

**Send test** sends a short e-mail from the address; in the received message's source, *Authentication-Results* shows whether SPF, DKIM and DMARC passed.

## Data and privacy

The full privacy policy is in [PRIVACY.md](PRIVACY.md) and online at [digizaal.nl/stingy-scanner/privacy](https://www.digizaal.nl/stingy-scanner/privacy/). Questions and support: [digizaal.nl/stingy-scanner](https://www.digizaal.nl/stingy-scanner/#support).

All data stays on your server in `/usr/local/psa/var/modules/stingyscan/data/`: settings (including the API keys, readable only by the panel user, and the file ignore list), cached results, budget counters, site history and logs (rotated, see [Settings](#settings)). Files only root may see are kept in `/var/lib/stingyscan/`: the quarantine, cleanup backups, the Stingy File scanner's signature index and the cache remediation audit log (`cache-remediation-audit.jsonl`). Nothing is stored in this repository.

What leaves the server, and only for the services you switched on:

| Service | What is sent |
|---|---|
| VirusTotal | The domain names of the sites being checked. |
| Google Safe Browsing | The `https://` and `http://` address of each site. Google may use them to improve its services. |
| AVG / Avast | The address of the site whose details are opened or that is rescanned. |
| XposedOrNot or Have I Been Pwned (Pwned?) | The e-mail addresses of WordPress administrators and the addresses added in the Pwned Admins tab, each once. Off when **Settings → Breached admin accounts** is set to Off. |
| GitHub | The update check asks GitHub for the latest release number. |
| Digizaal (stats.digizaal.nl) | Only when the administrator switched on **Settings → Installation statistics** (off by default): once a week the server's host name, the Stingy Scanner version, the number of hosted websites and a random installation ID. See [Installation statistics](#installation-statistics-talk-to-mama). |

No site content or files are sent anywhere.

## Installation statistics ("Talk to mama")

*GitHub edition only.* The edition in the Plesk Extensions Catalog has no installation statistics and no update check of its own (Plesk updates it); it sends nothing to Digizaal.

**Settings → Maintenance → Installation statistics** (server administrator only) has one checkbox, **Talk to mama: Share installation statistics**. It is **off by default** (opt-in): on a new installation nothing is sent, and since version 2.17.0 it is also off after an upgrade on a server where it was never switched on explicitly. Tick it and save to start sharing; untick it and save to stop, nothing more is sent from that moment. Only the server administrator can change it; the server refuses the change from anyone else.

**What is sent**, as a JSON `POST` over HTTPS to `https://stats.digizaal.nl/check-in`, and nothing else:

```json
{"installation_id": "3f9c0d6e8a7b41c2a5d0e9f1b2c3d4e5", "hostname": "server22.example.com", "version": "2.17.0", "hosted_sites": 128}
```

| Field | Where it comes from |
|---|---|
| `installation_id` | 32 random hex characters (`random_bytes`), made the first time sharing is switched on and kept in the data folder (`vt_installation_id`). It stays the same across upgrades, host name changes and switching sharing off and on; an installation upgraded from VT Site Scanner 1.x keeps the ID its data folder already had. Uninstalling deletes the data folder, so a new installation gets a new ID. |
| `hostname` | The host name configured in Plesk (*Tools & Settings → Server Settings*), or the machine's own host name. Never the address in the browser. |
| `version` | The installed Stingy Scanner version. |
| `hosted_sites` | Active hosted domains and subdomains in Plesk, server-wide. Aliases and external sites are not counted; 0 is a valid number. When the list of sites cannot be read, **nothing is sent** (rather than a wrong 0) and it is tried again an hour later. |

No domain names, customer information, API keys or scan results are ever sent.

**When:** the 5-minute background task checks whether a check-in is due, **at most once every 7 days**, after the task's own work and with short timeouts (4 s to connect, 8 s in total), so a slow or unreachable collector never delays or stops a scan. A failed request is tried again about 6 hours later. A lock makes sure two runs at the same moment cannot both send. The setting is checked again right before sending, so **switching sharing off stops the check-ins immediately**. Opening Settings or the dashboard never contacts the collector.

**In Settings** you see what would be sent, computed on your own server: the host name, the number of hosted websites, the version, whether an installation ID exists, and when the last check-in went out (or why the last try failed).

**When you switch it off:** nothing more is sent. Digizaal keeps the last check-in of your installation until it is older than the collector's retention period (90 days by default), then deletes it; after 30 days without a check-in it no longer counts as active. To have it deleted sooner, ask Digizaal with your host name.

The collector itself (the service at stats.digizaal.nl) is in [`collector/`](collector/README.md) in this repository. It is not part of the extension package.

---

## Interface languages

The interface supports **English, Dutch, German, French, Spanish, Italian and Turkish**, using the supported Plesk language or browser preference with English fallback. UI labels and developer-authored messages are translated locally; domains, account names, table/field identifiers and finding excerpts stay unchanged. No translation service receives site data.

Reviewed translations live in `plib/locales/messages.tsv`. After edits, run `python3 tools/build-locales.py`; keep all seven catalogs and `{placeholder}` names consistent. See [today’s preview notes](docs/juno-preview-2026-12-02.md) for the current documentation and language coverage, and [validation](docs/database-scan-validation.md) for checks.

## Development

### Releases

See [Release and update workflow](WORKFLOW.md) for download triggers, update caching, package identities, GitHub release assets and the separate Plesk Extensions Catalog process.

Every new version gets a ready-made zip on the [Releases page](https://github.com/dzaal/StingyScan-for-Plesk/releases). This happens automatically: when the `<version>` in `META_INF/meta.xml` changes on `main`, the GitHub Action in `.github/workflows/release.yml` builds the package with `build.sh` and publishes release `v<version>` with three copies of it: `stingyscan-<version>.zip`, `stingyscan.zip` (a fixed name, so the `releases/latest/download/...` link always gives the newest version) and `virustotal-extension.zip` (the same Stingy Scanner built with the old extension id by `bash build.sh legacy`, so installations of VT Site Scanner 1.x update to it in place).

The release notes come from `CHANGELOG.md` (`.github/release-notes.sh`): add a `## <version> — <date>` section there with each version bump. Changing `CHANGELOG.md` also refreshes the notes of all existing releases.

### Building it yourself

On any machine with `bash` and either `zip` or Python:

```bash
git clone https://github.com/dzaal/StingyScan-for-Plesk.git
cd StingyScan-for-Plesk
bash build.sh
```

This creates `dist/stingyscan-<version>.zip`. Install it on the server with `plesk bin extension --install <file>`.


```
META_INF/meta.xml            Extension metadata (id, name, version)
htdocs/index.php             Entry point (Plesk MVC bootstrap)
plib/controllers/            IndexController: page + JSON actions
plib/views/scripts/index/    Dashboard UI (vanilla JS + CSS, no build step)
plib/library/                VirusTotal client, Google Safe Browsing, AVG / Avast, rate limiters,
                             cache, settings, domain discovery, queue, history, log rotation
plib/library/Hook/           Home page card (HomeBlock)
plib/scripts/                Nightly scan, 5-minute rescan queue, install/uninstall hooks
sbin/                        Root helpers: file scans (site-scan), one-click updates (extension-update)
plib/hooks/Home.php          Registers the Home page card (Plesk SDK hook, returns an anonymous class)
_meta/icons/                 Extension icons shown in Plesk's Extensions list
docs/                        Logo and screenshots used in this README
build.sh                     Builds dist/stingyscan-<version>.zip
.github/workflows/release.yml  Publishes the zip as a GitHub Release for every new version
deploy.sh                    Build + install on a server over SSH
LICENSE                      License (included in every package)
```

Build and install in one step:

```bash
VT_DEPLOY_HOST=root@your-plesk-server bash deploy.sh
```

Notes:
- Plesk routes `?action=save-settings` to `saveSettingsAction()` (dashes become camelCase).
- For JSON responses, disable the layout with `$this->_helper->layout->disableLayout()` and set the response body. Never use `header()` or `exit` inside `pm_Application`.

## Stack

- PHP 8 (Plesk's bundled sw-engine), Zend Framework 1 (Plesk's built-in MVC)
- VirusTotal API v3, Google Safe Browsing Lookup API v4
- Vanilla JavaScript and CSS, no dependencies

## Trademarks

Stingy Scanner is an independent product of Digizaal. It is **not affiliated with, endorsed, sponsored or approved by** any of the companies below. Their names and logos are used only to identify the services and software the extension works with (nominative use); the logos are their favicons, shown next to the settings and results of that service.

- **Stingy Scanner** and **Digizaal** are names of Dirk Zaal (Digizaal).
- **VirusTotal** is a trademark of Google LLC.
- **Google**, **Google Safe Browsing**, **Google Cloud**, **Google Search Console** and **Chrome** are trademarks of Google LLC.
- **AVG** and **Avast** are trademarks of Gen Digital Inc. or its affiliates.
- **Plesk** is a trademark of WebPros International GmbH.
- **WordPress** is a trademark of the WordPress Foundation. **Joomla** is a trademark of Open Source Matters, Inc.
- **ClamAV** is a trademark of Cisco Systems, Inc. **Imunify360** and **ImunifyAV** are trademarks of CloudLinux Software, Inc. **Linux Malware Detect** (maldet) is a product of R-fx Networks. **Linux** is a registered trademark of Linus Torvalds.
- **Firefox** is a trademark of the Mozilla Foundation. **Safari** is a trademark of Apple Inc.
- **GitHub** is a trademark of GitHub, Inc. **PayPal** is a trademark of PayPal, Inc.
- The security vendors named in [Cleaned, but still red?](#cleaned-but-still-red) (Fortinet, Sophos, Bitdefender, G DATA and others) and all other product and company names mentioned are trademarks or registered trademarks of their respective holders.

Use of these services is subject to their own terms, which you accept with your own account or API key.

## License

Copyright © 2026 Dirk Zaal, trading as Digizaal. All rights reserved.

Stingy Scanner, its code, design and the way it works, is the intellectual property of Dirk Zaal. The source code is public so you can read it; it is **not** open source.

- **You may:** install and use Stingy Scanner, exactly as published, on servers you manage, also for your business and for sites you host for others. Free of charge.
- **You may not, without written permission:** change the code (also not privately), copy parts into other software, or distribute it.

Want to do one of these? Just ask, via the [support page](https://www.digizaal.nl/stingy-scanner/#support). Full terms, in plain language: [LICENSE](LICENSE).

**Third-party rules:** the [PHP Malware Finder](https://github.com/jvoisin/php-malware-finder) YARA rules used by Heuristic Malware Detection are licensed under the LGPL-3.0. They are shipped unchanged, with their license, in `plib/resources/yara/upstream`; their source, version and checksums are in `plib/resources/yara/manifest.json`. StingyScan's own rules are kept apart in `plib/resources/yara/stingyscan`. YARA itself is installed from your distribution and is not part of the extension.

## Author

**Dirk Zaal**, [Digizaal](https://www.digizaal.nl), Amsterdam · Support: [digizaal.nl/stingy-scanner](https://www.digizaal.nl/stingy-scanner/#support)

Stingy Scanner is free. If it saves you time or catches a hacked site, you can [buy me a cup of coffee ($3)](https://www.paypal.com/paypalme/zirk020/3USD) ☕

### Framework and public-hosting recognition

Dashboard and Database show cached local application identities, full-colour SVGs and counted Framework filters. Statistics includes an account-scoped distribution chart. Public DNS/HTTP status is separate from local findings; Cloudflare origins can be verified with a temporary static-file challenge. See [detection architecture, limits, privacy and validation](docs/framework-detection.md).

### Queue Management & Scan Scheduling

**Settings → Queue Management & Scan Scheduling** (administrator; group *Scheduling*) sets when the automatic scans run. Manual scans are never affected.

- **Per scheduled operation:** VirusTotal reputation, Stingy File scanner, Database scanner, Admin account changes and Log file scanner (only those this installation has), each with an on/off switch and *Every [1–24] [Hours / Days / Weeks / Months]*, with its next execution. Heuristic Malware Detection runs inside the Stingy File scanner and has no schedule of its own.
- **Preferred execution time** in the server time zone. Hours roll from the last run; days, weeks and calendar months follow the preferred time (daylight saving keeps the wall-clock time, month ends clamp to the last day, leap years are handled).
- **VirusTotal cache durations** (clean and infected results) as the same number + unit selectors, from 1 hour to 7 days. Only websites whose cached result has expired are scanned; more frequent scheduling never bypasses cache lifetimes or API budgets.
- **Expected CRON Queue** (right): tabs All, VT, Malware, DB, Admin and Logs with counters, a summary per tab (next run, expected, due now, deferred, expected completion; for VirusTotal the API calls, daily budget, manual reservation, credits left and rate limit; for local scans the websites, queue, worker limits and measured average duration) and a period (next execution, 24 hours, 7 days, 30 days). It follows unsaved changes live and is calculated read-only on the server with the same code the workers use: no scans, no API requests, no queue changes.

The background task runs hourly at the minute of the preferred time: daily housekeeping (log rotation, quarantine purge, breach checks, framework detection, Google Safe Browsing, history) at the preferred time, the VirusTotal scan when its interval is due. After downtime there is one catch-up run, never a backlog. The five-minute worker hands websites that are due to the Stingy File scanner queue (respecting a paused queue, never a second job for a site). Older settings keep working: values that fit show as selectors, others as *(legacy)* until you choose a new value. Nothing is rewritten on upgrade.
