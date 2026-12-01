# Database scan preview — validation

Version: 2.24.76. Preview deployed only on Juno, with source hash guards and backups. No public release was published. The pending clean-site removal change was committed and pushed separately before this feature started.

Implemented: Tools card/page and `#/tools/dbscan`, per-site Check the database section, shared sequential manual scan queue with Stop, account-scoped result/list/scan endpoints, bounded read-only content classifier, stored results/site history, administrator allowlist, and Dutch translations. Phase two is documentation only in `docs/proposals/database-scan-server-wide.md`.

Validation:

- Changed PHP files pass syntax checks.
- All 17 PHP test scripts, 10 JavaScript test scripts and 11 Python unit tests pass.
- Classifier checks include encoded payloads, script redirects, JSON-LD/allowlisted embeds, hidden links, external hosts, DNS suffix boundaries and site-address mismatches.
- SQLite fixtures verify exclusions, no content changes, multisite checks, row/value/finding bounds and partial results. A PDO fixture verifies restoration of statement limits and streamed-query settings on success and failure.
- Endpoint fixtures verify POST requirements, account/external-site rejection, same-domain lock contention, result persistence, private summaries and error handling.
- The real result renderer is tested with hostile excerpts and metadata, using an independent HTML parser. Edit links stay on the permitted primary site. Bulk queue tests verify serial work, deduplication and continuation past errors.
- PHP renders the view in all five languages and each generated script parses. Headless Chrome checks the actual new markup, CSS and result renderer at 390, 768 and 1280px; tables scroll inside their cards without page overflow.
- Standard, legacy and Catalog packages build. Package identity, scanner class inclusion, Dutch catalog content and Catalog updater/statistics exclusions were verified.

Two pre-existing test fixtures were brought up to date: WordPress activity now supplies/tests post_modified_gmt and repaired text; the updater worker test uses a local ZIP fixture instead of depending on a historical GitHub download. No updater runtime behavior changed. The build script now handles BSD/macOS and GNU sed in-place arguments.

Existing translations that had only been stored in JSON were added to messages.tsv before rebuilding catalogs. Every prior translation was checked for preservation.

No new dependencies were added. Live WordPress databases were not scanned by the development checks; scan execution remains an explicit user action in the preview. The UI displays heuristic severity, not proof of infection, and limited/error scans do not receive a clean verdict. Multisite edit links are intentionally limited to the primary installation to avoid opening the wrong blog's post editor.
