Stingy Reputation Scanner keeps an eye on the reputation of every website on your Plesk server, and helps a site win its good name back after an attack.

**Reputation checks for every site**

- Checks every hosted site (and external sites you add) with **VirusTotal**, and optionally **Google Safe Browsing** and **AVG / Avast**, for malware, phishing and spam.
- Spreads the checks over the day so your free VirusTotal API quota is never used up.
- **Queue Management & Scan Scheduling**: every automatic scan with its own switch and interval, and a live preview of the expected queue and API use.
- Shows which vendors flag a site, why, and how to **ask each of them for a review**, with the full history of the site.

**When a site is flagged**

- Scan its files with **ClamAV, Maldet or Imunify**, or with the built-in **Stingy File scanner** (no extra software needed; it can also use the Maldet and ClamAV signatures already on the server). Clean or quarantine infected files, and keep an ignore list for files you trust.
- Optional **Heuristic Malware Detection** with YARA and the PHP Malware Finder rules finds obfuscated PHP that has no signature yet. Unmodified WordPress core and WordPress.org plugin files are skipped on their official checksums, and plugin files that differ from the official release are counted and always checked. Previews of images are made safely on the server, in an isolated process.
- **Cache malware remediation**: confirmed malware in verified, disposable cache files (WP Rocket, WP Super Cache, WP-Optimize, Autoptimize, Breeze, Joomla, Laravel) is deleted by default, or quarantined, or only reported. You choose in Settings.
- Find **rogue admin accounts**: every hour it compares who has admin rights on each WordPress site (and Joomla, Drupal, Nextcloud, WHMCS, Laravel) and reports new admins, promoted accounts and changed e-mail addresses, with the access-log requests that explain them.
- **Native Database scan**: daily checks for live WordPress sites, a separate status beside each Dashboard score, and manual review of WordPress content and disconnected database copies for suspicious scripts and spam links, check public exposure, and approve or use guarded Trash/Delete actions with private backups. No ClamAV installation is needed for this scan.
- **Access-log security scan**: follow real file/line/byte progress and review login signals, stored spam totals and available security-plugin records.
- **Pwned Admins**: see which administrator e-mail addresses appear in known data breaches (XposedOrNot or Have I Been Pwned), warn the administrator or reset the password in an emergency.

**For hosting companies**

- Customers and resellers see their own sites; the administrator sees everything.
- E-mail notifications showing verdict changes, a dashboard widget, daily improvement/worsening charts, and orphan-database review/backups.
- Native administrator activity from Wotan/Joomla/Drupal logs and Craft revisions where available, with sources and sampling limits. Retained failed-login usernames remain separate from authenticated activity.
- Dashboard labels identify configured aliases/forwarding and observed redirects without confusing shared document roots with aliases.
- English, Dutch, German, French, Spanish, Italian and Turkish interface. Scan Monitor shows detailed tasks and suspends its rendering when closed.

**Requirements:** Plesk Obsidian 18.0 or later on **Linux** (Plesk for Windows is not supported). A free VirusTotal API key.

Free to use on any server you manage; the source code is public (see the license). Nothing is sent to Digizaal unless you switch on the optional installation statistics. Built by [Digizaal](https://www.digizaal.nl/stingy-scanner/), an Amsterdam web agency hosting 600+ websites on Plesk.

Framework indicators identify local CMS, PHP and modern JavaScript applications, including Node.js deployments. Database applications are identified independently from schema metadata. Account-scoped Statistics show the framework distribution. Dashboard distinguishes local hosting from public DNS pointing elsewhere, shows HTTP response status, and verifies Cloudflare origins using temporary static-file challenges.
