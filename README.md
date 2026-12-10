<img src="docs/logo.png" alt="" width="72" align="right">

# Stingy Scanner for Plesk

**Watches the reputation of every website on your Plesk server and helps a site win its good name back after an attack.**

After a hack, the damage does not stop when the malware is gone. Browsers warn visitors away, security vendors keep the address on their blocklists, and one bad site can drag down the reputation of the server's IP address. Stingy Scanner notices this early and shows you how to get delisted. *Stingy* because it is sparing with every API call.

## What it does

- **Reputation checks for every site:** every hosted website (and any external site you add) is checked with **VirusTotal**¹, and optionally **Google Safe Browsing**¹ and **AVG / Avast**¹, for malware, phishing and spam.
- **Stays within the free VirusTotal API:** results are cached, the daily budget is spread over the day, and a share is kept for manual scans.
- **Queue Management & Scan Scheduling:** an on/off switch and interval for the automatic VirusTotal check, a preferred time, cache durations, and a live preview of the expected queue and API use.
- **Why flagged, and how to get delisted:** which vendors flag a site, what they say, and a review request link per vendor (**Tools → Vendors**), with the full history of every site.
- **Dashboard, Statistics and Scan Monitor:** status per site, daily improvement and worsening, and every running and waiting check.
- **Notifications:** e-mail and Plesk panel notifications when a verdict changes, and a home-page widget.
- **For hosting companies:** customers and resellers see only their own sites; the administrator sees everything.
- Interface in English, Dutch, German, French, Spanish, Italian and Turkish.

Stingy Scanner does not scan files or databases on the server. It looks at a site from the outside, the way browsers and security vendors see it.

## Requirements

- **Plesk Obsidian 18.0 or newer on Linux** (Plesk for Windows is not supported), with root SSH access.
- A free **VirusTotal API key**.
- Optional: a **Google API key** for Google Safe Browsing.

The extension runs on Plesk's own bundled PHP, so the PHP version of your websites does not matter.

## Installation and updates

As root:

```bash
plesk bin extension --upgrade-url https://github.com/dzaal/StingyScan-for-Plesk/releases/latest/download/stingyscan.zip
```

The same command updates an existing installation; the yellow update banner in the extension does the same in one click. Settings, API keys, results and history are kept. After a new installation, open **Stingy Scanner** in Plesk and enter your VirusTotal API key in **Settings**.

Without the command line: download `stingyscan.zip` from the [latest release](https://github.com/dzaal/StingyScan-for-Plesk/releases/latest) and upload it under **Extensions → My Extensions → Upload Extension**. GitHub's **Code → Download ZIP** gives the source, which Plesk cannot install.

**Upgrading from a version with file, database or admin scanners:** those tools are no longer part of Stingy Scanner. Their scheduled tasks are removed on upgrade; your reputation results, history, settings and API keys stay. Data the removed tools left behind (for example quarantine and backups in `/var/lib/stingyscan`) is not touched and can be deleted by hand once you no longer need it.

To uninstall: `plesk bin extension --uninstall stingyscan`. Stored data stays in `/usr/local/psa/var/modules/stingyscan` until you remove that folder.

Release notes: [CHANGELOG.md](CHANGELOG.md). Privacy: [PRIVACY.md](PRIVACY.md).

## Trademarks

<sub>¹ Stingy Scanner is an independent product by Digizaal. It is **not affiliated with, endorsed or sponsored by** VirusTotal, Google, Gen Digital or WebPros. **VirusTotal**, **Google** and **Google Safe Browsing** are trademarks of Google LLC; **AVG** and **Avast** of Gen Digital Inc.; **Plesk** of WebPros International GmbH. Names and logos are used only to identify the services the extension works with. All other names are trademarks of their respective holders. Use of these services is subject to their own terms.</sub>

## License

Copyright © 2026 Dirk Zaal, trading as Digizaal. Free to install and use, exactly as published, on servers you manage. The source is public but not open source: changing, copying or redistributing it needs written permission. Full terms: [LICENSE](LICENSE).

Made by **Dirk Zaal**, [Digizaal](https://www.digizaal.nl), Amsterdam · Support: [digizaal.nl/stingy-scanner](https://www.digizaal.nl/stingy-scanner/#support)
