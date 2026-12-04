# Official WordPress core integrity

Administrators can also run both checks immediately with **WordPress file review** in a Dashboard site panel. This POST action accepts only an authorized hosted domain and uses the existing privileged helper with a strict host lookup. It registers a neutral Scan Monitor task and caches its read-only result privately for 60 seconds. It never invents an antivirus clean/infected verdict. No automatic broad site scan is started by this button.


After a successful explicit local file scan (ClamAV/Maldet, Dr.Web or Sophos), StingyScan can compare the selected WordPress root with official WordPress.org core checksums. Reading existing Imunify findings does not run it. The comparison never loads WordPress or executes its PHP, and never cleans, replaces or deletes files.

## Identity and reference

`wp-includes/version.php` is read as bounded text. Only literal assignments to `$wp_version` and `$wp_local_package` are accepted; comments are ignored and dynamic or conflicting assignments fail closed. No locale assignment means the standard `en_US` package. Only stable numeric releases and syntactically valid locales are requested. These declarations select a reference; they do not prove which release a compromised installation originally had.

The request uses the fixed endpoint `https://api.wordpress.org/core/checksums/1.0/`, with only `version` and `locale`. HTTPS certificate checks remain on, redirects are off, connect/total timeouts are 3/6 seconds, and responses are capped at 2 MiB. No domain name, file contents, credentials or API keys are sent. The endpoint receives the server's IP and generic client user agent.

A root-private, release/locale-keyed cache under `/var/lib/stingyscan/wordpress-checksums` keeps successful references for 24 hours. Failures are cached for 15 minutes. A nonblocking per-reference lock avoids concurrent duplicate fetches. Invalid/symlinked/untrusted caches and malformed manifests are not accepted. The API's MD5 values are used to compare against the official baseline; SHA-256 is recorded for local evidence. This is not a digital signature or a replacement for antivirus scanning.

## Result

The expandable **WordPress core integrity** section distinguishes matching, changed, missing and uncheckable files, shows the declared release/locale and reference date, and lists nonmatching/uncheckable paths. It does not alter antivirus infection counts or VirusTotal verdicts. A missing `readme.html`, legitimate modification or outdated official baseline is a review observation, not proof of malware.

The manifest is strictly validated against traversal and secret configuration paths. Bundled `wp-content` entries are excluded because plugins/themes have independent lifecycles. Only listed core paths are compared. Additional unexpected files, plugins, themes, uploads, nested installations, custom content locations and filesystem history are not covered by this comparison. The companion [startup/upload check](wordpress-startup-audit.md) supplies separate observations for some of these locations.

Hashing is bounded by 10,000 entries, 1 GiB total, 64 MiB per file and 60 seconds. Hashing reads 1 MiB chunks rather than loading complete files into memory. The path and opened inode are checked before/after reading; symlinks are not followed. Unavailable references, unknown releases, unreadable/changed files, result truncation or reached limits produce **Partial coverage**, never a clean verdict. At most 300 nonmatching observations are displayed. No observations, or matching reference files, does not prove that the entire site is clean.

References: [official WP-CLI checksum verification documentation](https://developer.wordpress.org/cli/commands/core/verify-checksums/) and the [official checksum endpoint](https://api.wordpress.org/core/checksums/1.0/). StingyScan implements its own bounded static comparison rather than running WP-CLI or tenant configuration.

## Review panel and previews

The white WordPress panel separates integrity observations from antivirus verdicts. Changed and missing core files appear with red count pills and open their details automatically. Startup observations have their own count. These observations do not change the VirusTotal verdict. Saved counts survive a Dashboard reload.

Core progress uses the actual number of manifest files checked, with a separate Scan Monitor task. The complete official core manifest is checked within the documented resource limits; a partial check is explicitly reported, never called clean. Full local antivirus scans retain their own verdict and include the WordPress checks.

Hovering or focusing the filename opens an administrator-only preview popup using a saved finding and its SHA-256. Paths are confined to the site, symlinks are refused and changed files require a new scan. The server reads at most 8 MiB; text shows at most 64 KiB. Configuration/secret files are excluded, except an evidence-bound `.user.ini` summary: line numbers and startup directive names are retained, only script basenames are shown, and other values, comments and directories are hidden. Small raster images are returned as local data. Larger camera photos (up to the 8 MiB read limit and 32 megapixels) are decoded only with sufficient PHP memory headroom, then reduced to a maximum 1280-pixel JPEG thumbnail. Output is capped at 2 MiB. No image is fetched through the public website; originals stay unchanged. HTML, SVG and PHP are shown as escaped text, never executed or embedded as a document. Missing, changed, unreadable or oversized files cannot be previewed. No website files are modified.

The WordPress review panel is inside **Check the files on the server**; its observations are included in that section’s red review count. Image previews offer **Image** and **Text / markers** tabs. The text tab highlights up to 12 exact PHP opening sequences with zero-based byte offsets and bounded surrounding bytes. Binary bytes are escaped as `\xNN`; literal backslashes are doubled. A marker alone is not proof of executable PHP or malware. If image rendering exceeds the safe limits, marker evidence remains available.

Tables show only File and Review; hashes remain internal evidence. The preview is a compact balloon anchored beside the filename (filename hover/focus), with an arrow toward its source. Image/Text tabs use selected-tab styling and arrow/Home/End keyboard navigation. PNG IDAT and baseline/progressive JPEG entropy ranges are checked structurally before incidental short `<?=` bytes can be ignored. Full PHP tags, valid short PHP snippets, compiler-halt sequences, markers in metadata/trailers and malformed structures remain reviewable. This is a conservative byte heuristic, not a proof that a file is safe; no PHP is executed and no image is decompressed by the marker classifier. Re-scan to replace historical findings.

Known plugin data is reported separately from the review count. SlimStat Browscap PHP files are recognised only by exact path and SHA-256 from the bundled registry pinned to https://github.com/slimstat/browscap-db/commit/521ca8cfbb429716cc17b97ca883c4b81b8cb641, with the plugin present. Changed/new files remain reviewable. The scanner makes no runtime request for this registry. Sucuri recognition is limited to known datastore filenames with the plugin present and a PHP block containing only `exit(0);` before inline data; extra executable tokens or PHP blocks remain flagged. Empty drop-ins are omitted. These are narrow heuristic-noise exceptions, not plugin vulnerability checks or antivirus exclusions.

A truncated PNG can have readable dimensions while its pixel decoder fails. The preview then shows an explicit damaged/incomplete warning and retains the marker tab. Bounded original raster data may be offered for the browser to try, but the scanner never rewrites or repairs the file.

The Dashboard WordPress row uses the same status pills as Database: yellow Suspicious for review findings, green Clean only after both checks complete without observations, and a neutral Partial coverage status for incomplete checks without findings. Old count-only summaries cannot imply Clean. Red Infected requires a recent completed antivirus result with a non-heuristic/non-PUA signature matching a file in the WordPress review and not already handled; a core checksum difference alone remains Suspicious.

Administrator-requested WordPress heuristic exclusions: every `.user.ini` and the exact `wp-content/maintenance.php` path are always ignored regardless of contents. This exception removes their review notifications; it does not whitelist other maintenance.php files or change antivirus scanning. Re-scan to refresh historical findings.

The exact WP Toolkit integration file `wp-content/mu-plugins/wp-toolkit.php` is also excluded from the heuristic review/count at the administrator’s request. Other MU-plugins are still checked, and antivirus scanning is unchanged.

A lone unary operator such as `+` or `~` following an incidental `<?=` marker in validated compressed pixels is not sufficient for a PHP warning: it must be followed by a plausible expression operand. Executable-looking operands, padded code and valid short PHP snippets remain reviewable. This rule is content-based and has no site or filename exceptions.

Dashboard reanalysis requests and actual nightly VT CRON targets enqueue this WordPress review independently of antivirus availability. Server-side manual-rescan fallback uses the same queue. External/non-WordPress sites are excluded by hosted-root/installation checks. Jobs are deduplicated per active domain, run serially with bounded subprocess timeouts, survive browser closure, and are rediscovered through account-scoped monitor metadata. Manual queued checks bypass the short result cache while still reusing official release manifests. Scan buttons share a busy spinner and disabled state; the Dashboard database panel’s scan button is placed at the top right. Scanning never repairs files automatically.

## Restore official core files

Administrators see a Plesk primary action when concrete changed/missing core files are present. Opening it performs a fresh read-only comparison and displays the exact version, locale and files. Select up to 100 files and press **Restore selected files** to confirm. The preview expires after ten minutes and can be consumed only once.

Only the official HTTPS release archive for that exact version/locale is used, with TLS verification and no redirects/fallback to a newer or English package. Selected archive entries must match the official manifest checksums. The ZIP is never extracted into the website. Symlinks and paths outside core are refused. All originals are backed up before the first replacement; the root identity and observed SHA-256 values are rechecked. Existing owner/group and mode are preserved; newly recreated files use the webroot owner and mode0644. Each replacement is atomic and verified. A normal failure rolls earlier replacements back when their hashes still match; a concurrent edit is never overwritten during rollback. Interrupted operations retain the backup manifest for recovery.

The action is limited to 100 files,8MiB per file,128MiB total original/staged data and an80MiB archive. Missing parent directories or incomplete reference checks require manual investigation/full reinstall. Extra unknown files are not deleted. An explicit restore is not a WordPress upgrade and does not guarantee removal of malware elsewhere. Successful repair queues a fresh read-only file/integrity scan. No automatic repair occurs during scheduled scans.

Backups remain under `/var/lib/stingyscan/core-repair-<id>` (root-only). To undo one as root, use the bundled guarded rollback helper, substituting the exact backup directory:

```bash
/usr/bin/python3 /usr/local/psa/admin/plib/modules/stingyscan/resources/wp-core-restore.py /var/lib/stingyscan/core-repair-<id> --rollback
```

Rollback restores the backed-up originals, including any previous malware/custom edits, and refuses files whose contents changed after repair. Keep backups private and check the site afterward.

### Duplicate observations and preview deletion

Startup observations for the same file and SHA-256 are grouped into one row, preserving each matching rule and line number. `.htaccess` preview shows only startup directives, safe script basenames and handler labels; credentials, other directives and absolute directories are withheld. Core evidence is not merged into startup observations.

An administrator can choose **Delete file** in a reviewed upload's preview and confirm removal. The existing private quarantine stores the file for restoration under the configured retention policy. The controller checks saved evidence, and the filesystem helper checks the copied bytes against the preview SHA-256 before unlinking the original. Changed files, symlinks, hard links and oversized preview deletions are refused. Core/startup/configuration files cannot use preview deletion; use core restoration or manual investigation instead. Removing a legitimate image/upload can affect the website. Every successful quarantine is recorded in the existing action log and site history; a fresh WordPress review follows.
