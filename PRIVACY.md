# Privacy policy: Stingy Reputation Scanner for Plesk

*Last updated: 5 December 2026. Online version: <https://www.digizaal.nl/stingy-scanner/privacy/>*

Stingy Scanner is a free Plesk extension made by Dirk Zaal of **Digizaal** (Digizaal webdev VOF), Stuurmankade 224, 1019 WC Amsterdam, the Netherlands (Chamber of Commerce 30153598), <info@digizaal.nl>. This page explains which data the extension handles, where it goes and who is responsible for it.

There are two editions with the same features, and one difference that matters here:

- **Plesk Extensions Catalog edition** (installed from *Extensions* in Plesk): sends **nothing** to Digizaal and does not contact GitHub. Plesk itself offers its updates.
- **GitHub edition** (installed from a zip on [GitHub](https://github.com/dzaal/StingyScan-for-Plesk/releases)): also has an **update check** (GitHub) and the optional **installation statistics** ("Talk to mama", off by default). Both are marked *GitHub edition only* below.

## In short

- The extension runs **on your own server**. Its settings, results and logs stay there.
- It only contacts the outside services **you switch on**, and only sends them what they need for the check.
- **Nothing is sent to Digizaal**, unless you use the GitHub edition and switch on its installation statistics ("Talk to mama", **off by default**).
- Digizaal never receives your sites' files, your customers' data, your API keys or your scan results.

## Who is responsible

For the data on your server and what the extension sends to the services you switch on, **you** (the server administrator or hosting company that installs the extension) decide what is processed and why. Digizaal does not see that data and does not process it on your behalf.

Digizaal is only responsible for the installation statistics described below (GitHub edition only), and only when you switch them on.

## Data that stays on your server

Everything the extension keeps is stored in `/usr/local/psa/var/modules/stingyscan/data/` on your server: settings (including API keys, readable only by the Plesk panel user), cached scan results, budget counters, the history of each site, the administrator accounts it found (login, e-mail address, role) and logs. Logs are rotated according to *Settings → Log rotation*. Uninstalling the extension deletes this folder. Files that only root may read (quarantine, cleanup backups and the audit log described below) are kept in `/var/lib/stingyscan/`. Uninstalling does not remove that folder; the server administrator can delete it.

## Data sent to outside services

Each service is only contacted when it is switched on in Settings (VirusTotal needs your own API key). Each service handles the data under its own privacy policy.

| Service | What is sent | When |
|---|---|---|
| [VirusTotal](https://www.virustotal.com) (Google) | The domain names of the sites being checked. | Always, with your API key. |
| [Google Safe Browsing](https://safebrowsing.google.com) | The `https://` and `http://` address of each site. Google may use them to improve its services. | Only when switched on. |
| AVG / Avast Web Shield | The address of a site whose details are opened or that is rescanned. | Only when switched on. |
| [XposedOrNot](https://xposedornot.com) or [Have I Been Pwned](https://haveibeenpwned.com) | The e-mail addresses of website administrators (WordPress, Joomla, Drupal and others) and addresses you added in the Pwned Admins tab, each once. | Only when *Breached admin accounts* is not Off. |
| GitHub | A request for the latest release number (no data about your server). | Update check. **GitHub edition only.** |
| Digizaal (stats.digizaal.nl) | See *Installation statistics* below. | **GitHub edition only**, and only when you switch it on. |

**Review requests.** When you click *request a review* for a vendor, Stingy Scanner opens the vendor's own form or an e-mail in your browser; you send it yourself. For **AVG** and **Fortinet** the form opens already filled in: the site address and **your e-mail address** (Settings → Review requests, the notification address, or your Plesk address), and for Fortinet also your **name and company** (Settings → Review requests); for AVG also the detection name, the alert ID you entered and a ready-made description. These are put in the address of the form, so the vendor receives them when the page opens. *📋 text* only copies a text to your clipboard. Nothing is sent to a vendor without that click.

E-mail notifications and the Pwned warning e-mails are sent by your own server's mail system to the addresses you choose.

The administrator e-mail addresses sent to a breach service are personal data of those administrators. If you switch the breach check on, make sure you have a basis for it under the GDPR (usually the legitimate interest of keeping the websites you host secure) and tell your customers in your own privacy statement.

## Installation statistics ("Talk to mama")

**GitHub edition only.** The Plesk Extensions Catalog edition does not contain this feature and never sends anything to Digizaal.

**Off by default.** Nothing is sent until the server administrator ticks *Settings → Maintenance → Talk to mama: Share installation statistics* and saves.

**What is sent when it is on**, once a week over HTTPS to `https://stats.digizaal.nl/check-in`, and nothing else:

| Field | Content |
|---|---|
| `installation_id` | A random ID made by the extension, not linked to anything else. |
| `hostname` | The server host name configured in Plesk. |
| `version` | The Stingy Scanner version. |
| `hosted_sites` | The number of hosted websites (a number, no names). |

**Why:** to count active installations and to know which versions and server sizes are in use, so Digizaal knows what to support and test. The legal basis is your consent (opt-in), which you can withdraw at any time by unticking the setting.

**Storage:** in a database on Digizaal's own server in the Netherlands. The statistics database stores **no IP addresses**. The web server's access log records the connecting IP address of each request, as for any website; it is rotated monthly and the previous month's file is then deleted. It is only used for security and is not linked to the statistics.

**Retention:** an installation that stops checking in is no longer counted after 30 days and is deleted after 90 days.

**Sharing:** the statistics are not sold or shared with anyone. Digizaal may publish totals (for example the number of active installations), never data of a single server.

**Your rights:** you can ask Digizaal to see or delete the data of your installation; send your server's host name to <info@digizaal.nl>. You can also file a complaint with the Dutch Data Protection Authority (Autoriteit Persoonsgegevens).

## The Digizaal website

When you visit www.digizaal.nl, the general [Digizaal privacy policy](https://www.digizaal.nl/privacy-policy/) applies.

## Changes

Changes to this policy are listed in the extension's [changelog](CHANGELOG.md) and on the page above.

## Contact

Digizaal webdev VOF, Stuurmankade 224, 1019 WC Amsterdam, the Netherlands. <info@digizaal.nl>

## Optional abuse.ch malicious-host list

When the administrator saves this server's own abuse.ch Auth-Key, Stingy Scanner downloads the URLhaus recent URL export and keeps only active entries locally. If **Also use ThreatFox domains** is enabled, it also downloads seven days of domain/URL-host IOCs from ThreatFox. The existing maintenance task refreshes at most hourly. Without a saved key neither edition downloads a feed; clearing the key disables further downloads and lookups. The key stays in the administrator's local extension settings and is not returned to the browser. The key test requests one recent URLhaus result.

**Only the list is downloaded: no hosted domain, WordPress content, finding, customer data or scan result is sent to abuse.ch.** Matching happens locally. Like any HTTPS download, abuse.ch receives the server's IP address, its Auth-Key and the `StingyScanner/<version>` User-Agent. URLhaus's documented export carries the key in the HTTPS URL path; the extension excludes URLs/keys from its errors and logs. A provider browse link contacts the provider with the selected host only when a user clicks it. Feed use is subject to [abuse.ch's terms and fair-use principles](https://abuse.ch/faq/#tos).

## Optional comment cleanup backups

When Trash is clicked in Database scan, comment cleanup saves the selected complete WordPress comment rows and metadata in a root-only JSON backup under `/var/lib/stingyscan/` on your server before moving them to Trash. This can include author names, e-mail and IP addresses contained in the selected comments. The backup is not sent elsewhere and remains until the server administrator removes it. Internal cleanup plans expire after ten minutes and store bounded excerpts and content hashes in the extension’s private data folder; a later plan replaces the previous one, and applying it removes it.

Whole-post Trash also saves the selected complete post/page, its metadata and associated comments (bounded to 1,000) under the same root-only server folder before changing its status. These backups remain local until removed by the server administrator.

Optional setting deletion saves the full selected options-table row in a root-only `option-*.json` backup under `/var/lib/stingyscan/` before WordPress deletes it. A setting value may include plugin configuration or personal information. The backup remains on the server until its administrator removes it.

## Disconnected database scans and spam totals

Optional native orphan scans inspect only database/prefix pairs from the current account's existing Plesk orphan inventory. Findings and bounded excerpts stay in the extension's local report storage. Disconnected scans do not contact old site addresses or run WordPress cleanup commands. The access-log panel uses local WordPress spam-status totals and comment creation dates, with a bounded recent-comment preview and a link to the native detailed report. Neither these totals nor finding keyword searches send content to VirusTotal or abuse.ch.

## Local scan progress and daily history

Access-log scan progress stores a job identifier, update time, stage, current log-file basename and aggregate byte/line/request/failed-signal counts in `vt_logprogress_<domain-hash>.json` in the extension data folder. It does not copy request URLs, usernames, IP addresses or raw log lines into that progress file. A later scan for the same site replaces it; progress older than ten minutes is not returned. Access follows the existing Plesk account/site authorization. Database progress is also local and account-scoped. No progress data is sent to external services.

Daily history may retain aggregate counts of sites with confirmed exposed comment findings and their health factors. These measurements use the current account scope, exclude disconnected targets and matching approved findings, and do not backfill unmeasured historical days. The experimental additional score graph was removed; recording these aggregates does not submit WordPress content to third parties.

Gauge hover, disclosure arrows and animation preferences are local interface behaviour. Moving a needle changes only its visual angle, not a measurement, scan result or WordPress value.

## Daily native database checks

A separate local scheduled task checks eligible live WordPress installations each server day, independently of VirusTotal credentials and budgets. It uses the same bounded database/public-page checks and local report storage as a manual scan, without changing WordPress content. Disconnected databases are not scanned automatically. Local compact summaries and recent background task counters allow account-scoped Dashboard badges and Scan Monitor updates without returning full finding content on every poll. No VirusTotal request or abuse.ch content submission is made by this worker.

### Local framework recognition and public hosting verification
Framework recognition statically reads bounded entry points, local bootstrap files and manifests; it never executes website code or contacts an external service. Database application recognition reads table/column metadata only. Application names, versions, evidence filenames, timestamps and credential-free website/database associations are cached locally and scoped to the current account.

A separate public-hosting check resolves hosted domains and requests their public homepage with short DNS-pinned, byte-limited HTTP requests. It stores public IP addresses, HTTP status and check dates locally. These checks do not use VirusTotal credits. Cloudflare origin verification temporarily creates an unguessable text file in the document root as the subscription user, requests its exact random token through the public HTTPS address, and removes it. No page, application configuration or database record is changed. Normal cleanup runs immediately; interrupted-job recovery retries after five minutes. Blocked requests are inconclusive. Origin verification is separate from application detection and reputation checks.

The Frameworks tool only displays cached application identities for websites in the current account; opening, searching or refreshing its list sends no website scan or public request. Public-hosting DNS checks use Cloudflare’s public recursive DNS resolver, with Google Public DNS as a fallback when the `dig` utility is available, to avoid mistaking undelegated Plesk-local DNS zones for public DNS. Only the queried public hostname is sent to the resolver.

The same public homepage response can identify WordPress, Joomla or Craft from public CMS declarations and combined asset signatures. Up to 64 KiB of HTML is inspected in memory; no extra application endpoints are requested. Only the inferred application, evidence, confidence and observation time are kept locally, separately from filesystem/database identities. Raw HTML, response headers and cookies are not stored. Framework-list favicons load directly from each website’s `/favicon.ico` in the browser, lazily and without a Referer header; no third-party favicon service is used.


### Native CMS activity and domain routing

Administrator activity can read the latest 2,000 source records from Wotan system logs, Joomla action logs, Drupal watchdog or Craft revision metadata, scoped to the current account and installation. Failed-login usernames are attempted targets and are not treated as authenticated actors. Wotan request columns are reduced in the SQL projection to their username line within a bounded prefix; raw request/session payloads and passwords are not returned. Joomla message payloads are normalized to recognized event fields; Drupal serialized log variables are not read. Missing logs and sampled histories are labelled. These records are not sent to VirusTotal, abuse.ch or breach providers; the separately configured breached-email check still sends only the administrator address as described above. Optional IP geolocation uses the existing IP-lookup setting.

Dashboard routing labels use authorized Plesk alias/forwarding metadata or a public HTTP redirect response. Public redirect targets are stored without query strings, fragments or embedded credentials; unrelated destination sites are not fetched. A shared document root does not imply an alias or change the framework classification. This adds no hosted domains to the inventory.

### WordPress startup and uploads observations

Dashboard rescans, domains selected for nightly CRON checks, and explicit successful local file scans (not an Imunify findings refresh) can queue an additional bounded static check, which stores relative file paths, observation codes, line numbers and complete-file SHA-256 hashes in the existing site/scanner result. Coverage codes, a timestamp and aggregate read/entry counts are stored alongside them. No raw file contents, configuration values or database credentials are included. These observations are local to the hosting server and follow the existing site-scoped file-result authorization. No external API or network request is made by this check. Existing results are replaced on a subsequent scan; the observation list is omitted from the general dashboard startup response.

### Official WordPress core integrity

These local WordPress reviews can request an official MD5 core manifest from the fixed HTTPS endpoint `https://api.wordpress.org/core/checksums/1.0/`. Only the statically identified WordPress release and locale are supplied; WordPress.org also receives the requesting server’s normal network address and a generic tool user agent. No hosted domain name, file contents, credentials or provider API key is sent. The release/locale manifest is cached privately under `/var/lib/stingyscan/wordpress-checksums` for 24 hours, with a 15-minute backoff for failures. Site-scoped results contain aggregate comparison counts, relative paths and SHA-256 evidence for differences/uncheckable files, coverage codes and reference timestamps. This information stays in the existing local scanner result and is excluded from the general dashboard startup response. No files are automatically replaced or removed.

Administrators may explicitly run both WordPress review checks from a site panel without running antivirus. The helper resolves only the requested hosted domain through Plesk and retains a private per-site result under `/var/lib/stingyscan/wp-review-<hash>.json`. This includes the same bounded review evidence and release-reference information described above. No cross-site data is returned by the action; no website files are modified.

### Official WordPress.org plugin checksums

The Stingy File scanner and the optional Heuristic Malware Detection can request the official checksums of installed WordPress.org plugins from the fixed HTTPS address `https://downloads.wordpress.org/plugin-checksums/<slug>/<version>.json`. Only the plugin slug (its folder name) and version are supplied; WordPress.org also receives the server's normal network address and a generic tool user agent. No hosted domain name, file name, file contents or credentials are sent. Answers are cached privately under `/var/lib/stingyscan/wordpress-checksums/plugins` (30 days when found, 7 days for plugins WordPress.org does not know, 15 minutes after a network error). At most 25 new requests take place per scan. Results per site (which plugins matched, how many files differ) stay in the local scan result.

### Heuristic Malware Detection

The optional heuristic scan runs locally with YARA. File contents are copied into a root-only staging folder for the duration of the scan and removed afterwards; nothing is sent to an outside service. Findings, file hashes, matched lines and approvals stay in the extension's data folder, scoped to the account that owns the site.

WordPress finding previews are administrator-only and tied to the saved file hash. Text samples (up to 64 KiB) or a server-side re-encoded copy of an image (decoded in an isolated process as the user `nobody`, without network; never the original bytes) are returned only to the authenticated panel; no preview content is sent to external services. Secret/configuration files and symlinks are refused, except a redacted `.user.ini` summary showing only startup directive names and script basenames. Marker evidence contains up to 12 bounded byte contexts and offsets; it remains administrator-only and is never executed. Root-private progress snapshots contain phase and numeric counts, not source contents. Dashboard summaries contain only review counts and dates.

WordPress review jobs run serially through a root-private queue containing domains, random job IDs, source, state, timestamps and review counts, not file contents. Administrative Scan Monitor responses are filtered to the current account’s domains. Queue metadata does not grant access to results or previews; existing administrator/hosted-site authorization still applies. Job execution is read-only and uses no VirusTotal credits.

### Explicit WordPress core restoration

Only an administrator’s confirmed repair replaces selected official core paths. A ten-minute, one-use preview token is bound to the hosted domain, root identity, WordPress version/locale and observed file hashes. WordPress.org receives only the release/locale package request and the server’s normal IP/user agent; no hosted domain, site contents or credentials are sent. Before replacing anything, originals and a manifest are stored under the root-private `/var/lib/stingyscan/core-repair-<id>` directory. Backups can contain original malicious or customised PHP and are never executed or served by the extension. They remain until an administrator removes them. Plugins, themes, uploads, databases and wp-config.php are outside this action. No repair is initiated by CRON, a rescan or a preview.

### Stingy File scanner, cache remediation, processes and ignore list

None of these features sends anything to Digizaal or to another outside service. They work only with data on your own server.

- **Extra signatures** (Maldet and ClamAV, off by default) are read from the signature files Maldet and ClamAV already keep on the server. Nothing is downloaded or uploaded. A compiled index (`native-signatures.bin`) is kept in the root-only folder `/var/lib/stingyscan/`.
- **Cache malware remediation** writes one line per automatic action to the root-only audit log `/var/lib/stingyscan/cache-remediation-audit.jsonl`: date, domain, subscription system user, relative file path, framework and cache provider, signature, engine, confidence, SHA-256 checksum, size, mode, action, result, quarantine ID and any processes found. The log is not rotated; it stays until the server administrator removes it. A small state file (`cache-remediation-state.json`) keeps dates and failure counts to detect recurring malware. Deleted cache files are not kept; quarantined files stay in the root-only quarantine for the retention period you set. The action is also written to the site history.
- **Processes during malware cleanup**: for each process that is found (or stopped), the process ID, the program name, whether it runs or holds the file, and up to 160 characters of its command line are written to the site's history and the StingyScan log. A command line can contain file paths or arguments of the site owner. With *Off* nothing is checked or recorded.
- **Ignore list**: each entry stores the path, the date, the Plesk login of the user who added it and the optional reason, in the administrator's extension settings. Additions and removals are written to the StingyScan log. Imunify's own ignore list is read from Imunify when the settings are shown and is not stored by StingyScan.
- **Site history** now records each file a scanner finds (path, scanner and signature; at most 30 new files per scan) separately from cleaning actions.
- **Stingy File scanner CLEAN** saves the original file in a root-only backup under `/var/lib/stingyscan/` before changing it. Such a backup can contain the malicious code; it is never executed or served, and stays until the server administrator removes it.
