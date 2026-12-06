# Stingy File scanner: signature sources

Settings → File scanners → **Extra signatures** (`native_maldet`, `native_clamav`; both default off).
Code: `plib/library/VtNativeSignatures.php`, tested in `tests/NativeSignaturesTest.php`.

## What is used

| Source | Files | Kind | Finding rule |
|---|---|---|---|
| Maldet | `/usr/local/maldetect/sigs/md5v2.dat`, `sha256v2.dat`, `custom.md5.dat` | `hash:size:name` | `maldet-hash` |
| Maldet | `hex.dat`, `custom.hex.dat` | `hex:name` byte sequences (at least 6 bytes) | `maldet-hex` |
| ClamAV | `/var/lib/clamav/*.hdb`, `*.hsb` | MD5 / SHA-1 / SHA-256 with size or `*` | `clamav-hash` |

Not used (they need the ClamAV engine, which the ClamAV scanner already runs): `main`/`daily`/`bytecode` `.cvd`/`.cld`,
`.ndb` with offsets and wildcards, `.ldb`, `.cdb`, YARA. Mail-only ClamAV lists (names containing spam, junk, scam,
phish) are skipped. With Maldet on, ClamAV's `rfxn.hdb` (Maldet's own copy) is skipped.

## Like ClamAV

- Empty files never match (several hash lists contain the hash of an empty file).
- Hashes in ClamAV's allowlists (`*.fp`, `*.sfp`) never match, for both sources.
- Signature names in `*.ign` / `*.ign2` are dropped, for both sources.

## How it runs

- The root worker (`sbin/site-scan`, `native_policy()`) loads the index when a source is on. The index is compiled into
  `native-signatures.bin` in the root-only data folder and rebuilt when a source file's size or date changes
  (about 0.5 s for ~121,000 hashes and 2,200 byte patterns).
- Hashes are grouped by file size, so most files need no hashing beyond the SHA-256 the scanner already computes.
- Byte patterns are compiled into prefix-tree regular expressions (a few dozen), so the cost hardly grows with the
  number of patterns. Measured on a production Plesk server: 75 MB of WordPress core in 5.3 s, 0 hits.
- The index revision is part of the scanner's `threat_revision`, so a signature update re-inspects cached files.
- Only files the scanner already reads are matched (PHP, JavaScript, HTML, templates, SVG).

## Confidence

Exact hash matches count as confirmed (cache remediation may act on them). Byte-pattern matches are shown for review.
Known false-positive sources are handled by the allowlist rules above; use the Ignore list for tools you use on purpose
(for example `ntunnel_mysql.php`, which InterServer's hash list flags).

## Freshness column

Settings → File scanners shows a **Signature sources** column with the last update of abuse.ch (URLhaus/ThreatFox
download), Maldet (signature version date) and ClamAV (newest database). Green / orange / red thresholds:

| Source | Green up to | Orange up to | Then red |
|---|---|---|---|
| abuse.ch | 2 hours | 24 hours | older |
| Maldet | 36 hours | 7 days | older |
| ClamAV | 36 hours | 3 days | older |
