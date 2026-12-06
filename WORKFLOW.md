# StingyScan for Plesk: contributor workflow

StingyScan (formerly VT Site Scanner) is a Plesk extension that checks the websites on a Plesk server. This file
explains how the repository is organised, how to build and test it, and how releases and updates work. The user
manual is [README.md](README.md); changes are listed in [CHANGELOG.md](CHANGELOG.md).

The code is source-available under the terms in [LICENSE](LICENSE): you may install and use it unmodified;
modification and redistribution need written permission. Bug reports and suggestions are welcome as GitHub issues.

## Layout

| Path | What |
|---|---|
| `META_INF/meta.xml` | extension id (`stingyscan`), version, Plesk requirements |
| `plib/controllers/IndexController.php` | every panel request (`?action=...`): JSON endpoints, permissions |
| `plib/views/scripts/index/index.php` | the user interface: one page with inline CSS and script |
| `plib/library/Vt*.php` | logic, one class per subject |
| `plib/library/*.js`, `htdocs/js/` | larger UI parts and translations for the browser |
| `plib/resources/` | framework registry, WordPress library data, YARA rules and other data files |
| `plib/locales/*.json`, `plib/locales/messages.tsv` | translations in 7 languages (en, nl, de, fr, es, it, tr) |
| `plib/scripts/` | Plesk scheduled tasks, post-install and pre-uninstall |
| `plib/hooks/`, `plib/library/Hook`, `plib/library/Task` | Plesk home card, buttons, notifications, background tasks |
| `sbin/site-scan` | root helper for everything that needs root; every argument is validated |
| `sbin/extension-update` | self-updater for GitHub installations |
| `tests/` | PHP tests (`*Test.php`), browser-logic tests (`test_*.cjs`, Node), Python tests |
| `tools/` | development helpers |
| `docs/` | guides per subject |
| `collector/` | the separate installation-statistics collector (not part of the extension package) |

### Data on a server

| Path | What |
|---|---|
| `/usr/local/psa/var/modules/stingyscan/data/` | panel data: settings, scan results, caches, approvals |
| `/var/lib/stingyscan/` | root data: quarantine, scan caches, backups made before cleaning |
| `/usr/local/psa/admin/plib/modules/stingyscan/` | installed code |

## Building and testing

```bash
bash build.sh            # dist/stingyscan-<version>.zip
bash build.sh legacy     # dist/virustotal-extension-<version>.zip (for old VT Site Scanner installations)
bash build.sh catalog    # dist/stingyscan-catalog-<version>.zip (Plesk Extensions Catalog edition)
```

- PHP tests: `php tests/<Name>Test.php`. JavaScript logic: `node tests/test_<name>.cjs`. Some tests need Linux
  (GD, POSIX permissions); run them on a Linux machine with Plesk's PHP.
- After UI changes, check the page script: extract the inline scripts of `index.php` and run `node --check`.
- Every visible text goes through the translation functions and needs all 7 languages, in the JSON files and in
  `messages.tsv`. Do not regenerate the JSON catalogs from the TSV; add strings to both by hand.
- Add a line to `CHANGELOG.md` under `## Unreleased` for each user-visible change.

Install a build on a test server with `plesk bin extension --upgrade dist/stingyscan-<version>.zip`.

## Releases

A pushed change of `<version>` in `META_INF/meta.xml` makes `.github/workflows/release.yml` publish release
`v<version>` with four assets:

| Release asset | Module id | Purpose |
|---|---|---|
| `stingyscan-<version>.zip` | `stingyscan` | versioned package |
| `stingyscan.zip` | `stingyscan` | stable name used by the updater |
| `virustotal-extension.zip` | `virustotal-extension` | in-place upgrade of the original VT Site Scanner |
| `stingyscan-catalog-<version>.zip` | `stingyscan` | Plesk Extensions Catalog edition |

If the release already exists the action does nothing; a corrected package needs a new version. Before
announcing, check that `releases/latest` shows the version and that each zip has the right module id and version.
`build.sh` refuses a package whose folder and metadata id differ.

## How updates work

- **GitHub edition**: the extension asks the GitHub API for the latest release (cached for 5 minutes), shows a
  banner, and the administrator's Install button downloads that version's asset and runs
  `plesk bin extension --upgrade`. Nothing is installed automatically.
- **Plesk Catalog edition**: no own updater and no installation statistics; Plesk offers the updates.
- Manual update as root:

```bash
plesk bin extension --upgrade-url https://github.com/dzaal/StingyScan-for-Plesk/releases/latest/download/stingyscan.zip
# original VT Site Scanner installations (module id virustotal-extension):
plesk bin extension --upgrade-url https://github.com/dzaal/StingyScan-for-Plesk/releases/latest/download/virustotal-extension.zip
```

## Deep links

Append these routes to the extension URL (`https://<server>:8443/modules/stingyscan/`): `#/dashboard`
(also `/infected`, `/suspicious`, `/clean`, `/queued`), `#/site/<domain>`, `#/statistics`, `#/tools`,
`#/tools/<tool>` (for example `vendors`, `pwned`, `adminwatch`, `orphan`, `dbscan`, `log`),
`#/tools/dbscan/<domain>`, `#/settings`, `#/settings/<section>`, `#/about`, `#/scan-monitor`.
Deep links respect the current account's permissions and never start a scan.

## Ground rules

- Never change, trash or restore content of a live website without the site owner's action; cleanup functions
  always show a preview and make a backup.
- Reputation sources that VirusTotal already includes are not added separately.
- Screenshots and examples use example domains, never real customer sites.
