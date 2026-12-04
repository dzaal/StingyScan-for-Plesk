# WordPress startup and uploads observations

Administrators can also run both checks immediately with **WordPress file review** in a Dashboard site panel. This POST action accepts only an authorized hosted domain and uses the existing privileged helper with a strict host lookup. It registers a neutral Scan Monitor task and caches its read-only result privately for 60 seconds. It never invents an antivirus clean/infected verdict. No automatic broad site scan is started by this button.


This supplementary check runs automatically after a successful **explicit local file scan** (ClamAV/Maldet, Dr.Web or Sophos). Refreshing Imunify's existing results does not start it. It makes no HTTP requests and uses no provider/API credits. The site’s existing file-scan job and result are reused; the Scan Monitor can display its startup-check phase. Results are loaded only with the site’s detailed scanner result, not in every dashboard row at startup.

The file-scan result includes a separate expandable **WordPress startup and uploads check**. These are review observations and are never added to the antivirus engine’s infected-file count or VirusTotal verdict. There are deliberately no quarantine/delete buttons in this section.

## What is checked

The selected document root must contain conventional `wp-settings.php` and `wp-includes` markers. No WordPress file is included or executed.

- PHP-like filenames in `wp-content/uploads`, including double extensions such as `file.php.jpg`.
- PHP markers in bounded media files (JPEG, PNG, GIF, WebP and ICO). Incidental short `<?=` byte sequences entirely inside IDAT chunks of a structurally validated PNG (chunk bounds/order, header and CRCs, no trailing bytes) are suppressed. Full PHP tags, markers outside IDAT, and syntactically valid short-echo snippets remain reviewable. PHP snippets are tokenized for syntax only, never executed. This does not decode pixels or guarantee image safety; malformed structures and uncertain cases retain the observation.
- Top-level PHP must-use plugins and conventional WordPress drop-ins, such as `object-cache.php`. Ordinary cache/security plugins may use these legitimately.
- Active `auto_prepend_file`, `auto_append_file`, `extension` and `zend_extension` settings in root/content INI or `.htaccess` files and inspected upload subdirectories. Comment lines and disabled-looking values are ignored.
- PHP handler declarations in those `.htaccess` files.

Each observation contains only its relative path, reason, line number when relevant and SHA-256 of the fully read file. Contents, snippets, PHP configuration values and database credentials are not returned. No file or database changes occur.

## Coverage and limits

Each audit has maximum limits: 120,000 directory entries, 512 MiB of file contents, 8 MiB per file, 300 observations, upload recursion depth sixteen, and sixty seconds. Static configuration identity parsing remains capped at 128 KiB to bound PHP tokenization memory. Large files are reported as unchecked, not scanned via truncated evidence. Symlinks are skipped, including loops and links within the site. File paths and opened file identity are checked before/after reading. Restricted files, changed files, unreadable directories and exceeded limits give **Partial coverage**. An incomplete result is never a clean verdict.

This targets the selected document root and default WordPress content paths. Static detection of active custom `WP_CONTENT_DIR`, `WPMU_PLUGIN_DIR` or `UPLOADS` definitions records a coverage gap; it does not follow them. Nested WordPress roots, includes loaded from MU subdirectories, plugins/themes, parent directories, server PHP settings, account/system/Plesk jobs, running processes, database cron hooks are not covered by this supplementary check. Official core checksum verification is a separate companion check described in [WordPress core integrity](wordpress-core-integrity.md). Existing scanners retain their normal independent scope.

Review before acting. A top-level MU plugin, legitimate PHP handler or extension is not proof of compromise. Preserve independent backups and use existing explicit file actions only after confirming a suspicious file. Rescan after remediation. No observations means only that this bounded check made none.

## Design reference

The feature selection was informed by [WP-Sentinel’s feature list](https://github.com/HarbourBob/WP-Sentinel/blob/main/FEATURES.md) and [persistence guide](https://github.com/HarbourBob/WP-Sentinel/blob/main/documentation/PERSISTENCE.txt). StingyScan’s implementation is independently written in PHP/JavaScript and reuses its own workers, results and UI; no Sentinel source code was copied. This is not a WP-Sentinel integration or endorsement.

The companion official core-checksum comparison is now implemented separately. Plugin/theme reference checks, hash-based historical change inventories, vulnerability-feed integration and a site-specific post-incident checklist remain subsequent work.
