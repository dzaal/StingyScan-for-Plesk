# Cache malware remediation

Setting: `cache_malware_action` = `delete` (default, also for installations without the key) | `quarantine` | `off`.
Scanning of cache folders is never switched off by this setting.

## Flow

`sbin/site-scan` runs `cache_remediate()` after every finished file scan (ClamAV, Maldet, Imunify results, Dr.Web,
Sophos, Stingy File scanner; manual and scheduled). Decisions are made by `plib/library/VtCacheRemediation.php`
(pure logic, tested in `tests/CacheRemediationTest.php`); root only supplies file-system adapters.
The ignore list (`VtFileIgnore`) is applied first, so ignored files are never remediated. Findings that are already
handled or approved are skipped.

For each detection:

1. Classify the path against the registry. A cache folder counts only when its full path components match, the
   application markers exist in the folder above it (nested installations work) and the cache plugin is installed.
   A parent folder named `cache`, `caches`, `.cache`, `_cache`, `page-cache` or `page_cache` is enough on its own
   (`by_name`), also for recognised but unverified plugins and for files the plugin does not normally write; entries
   marked operationally important (Laravel `bootstrap/cache`) are excluded. `tmp`, `temp`, `compiled`, `templates_c`
   never authorise an action.
2. The file must match the plugin's own naming for generated files. Protected names (`.htaccess`, `index.php`,
   `wp-config.php`, …), backup files and session/upload/backup folders are never touched.
3. Only confirmed detections: native rules `encoded-hidden-iframe`, `abusech-reference` and exact hash matches (`maldet-hash`, `clamav-hash`); engine signatures that
   are not heuristic (`Heuristics.`, `PUA.`, `Suspicious`, Maldet `{SA}`, …).
4. Delete or quarantine. Delete keeps no copy of the file. Executable files (`.php`, `.phtml`, `.phar`, `.inc`, `.cgi`, `.pl`, `.py`, `.sh`) are
   quarantined even in Delete mode (`override` in the audit record).

## File-system safety

The Python helper in `site-scan` walks from `/var/www/vhosts` folder by folder with `O_NOFOLLOW`, refuses links,
hard links (`st_nlink > 1`), non-regular files and files not owned by the subscription's system user, hashes the
open descriptor and only unlinks when the fingerprint still matches the scanned one and the name still points at
the same inode, size and times. File names are passed as arguments, never through a shell. A global lock prevents
concurrent remediation. If any check fails the file is left alone and the reason is shown.

## Records

- Scan result: `cache` on each cache detection (provider, status, reason, override, recurring), `cache_remediation`
  totals, `cache_recurring`. Native findings that were removed move to `cache_handled`; other engines keep them in
  `found` with `handled` and `action`.
- Audit: `/var/lib/stingyscan/cache-remediation-audit.jsonl` (root only, 0600, not rotated), one JSON line per
  attempted or failed operation with the fields `ts`, `domain`, `subscription`, `file` (relative path), `framework`,
  `provider`, `signature`, `engine`, `confidence`, `sha256`, `size`, `mode`, `action`, `override`, `ok`, `error`,
  `qid`, `recurring` and `processes`.
- Site history: `cache_deleted`, `cache_quarantined`, `cache_failed` events; native detections also as `found`.
- Quarantine: the existing `/var/lib/stingyscan/quarantine/` with its retention; metadata adds `cache` and `auto`.
  Restore never overwrites a regenerated file.

## Recurrence and limits

State: `/var/lib/stingyscan/cache-remediation-state.json`. Same provider + signature remediated before within 30
days = recurring: warning, and (for engines other than the native scanner) one targeted native rescan per day.
Three automatic remediations in seven days: stop and leave it for review. At most 100 actions per scan; at most
three failed attempts per file version.

## Registry evidence (2026-12-05)

Automatic remediation is enabled only where the cache folder and file naming were verified in installed source:
WP Rocket (`cache/wp-rocket`, `min`, `busting`), WP Super Cache (`supercache`), WP-Optimize (`wpo-cache`,
`wpo-minify`), Autoptimize, Breeze minification, Joomla file cache (`cache`, `administrator/cache`), Laravel
(`storage/framework/cache/data`, `storage/framework/views`). Every other listed path is detection-only.
Wotan: `share/imagecache`, `share/tmp` and `js/facelift/cache` exist, but no code writing them was found, so none is
registered. LiteSpeed's `wp-content/litespeed` holds plugin state and logs, so it is detection-only.
Custom WordPress content folders (`WP_CONTENT_DIR`) are not resolved yet: such caches are reported only.

## Processes during cleanup

Setting `cleanup_stop_processes` = `report` (default) | `stop` | `off`; applies to Stingy File scanner CLEAN,
Quarantine (including WordPress upload quarantine) and automatic cache remediation. Imunify's own cleanups follow
Imunify's `MALWARE_CLEANUP.stop_process_on_cleanup`.

Right before the file action, the helper's `procs` operation walks `/proc` for processes whose real, effective,
saved and file-system user IDs all equal the file owner (never below UID 1000), and that run the file (executable,
or the file as a script argument) or hold it open (`/proc/<pid>/fd`, compared by device and inode). Kernel threads,
web servers, PHP-FPM/LSPHP, panel, mail, database, cron and SSH processes are never listed or stopped. In `stop` mode
at most 5 processes are killed (`SIGKILL`) per cleanup, each after re-checking its owner and start time (no PID
reuse). Every process is written to the site history (`process_stopped` / `process_would_stop`) and the StingyScan
log; cache remediation also keeps them in the audit record. Tested in `tests/test_cleanup_processes.py` (Linux).
