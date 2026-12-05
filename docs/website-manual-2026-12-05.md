# Digizaal website manual update — 5 December 2026

Prepared the 2.26.0 additions to the Stingy Scanner manual on Juno's `/var/www/vhosts/digizaal.nl/wp2021` WordPress site. **Nothing is published yet.** The live manual pages are unchanged. The new text is in private preview pages for review.

## Private preview pages

Each preview is a full copy of the live page with the new text added. They are private (`post_status=private`), so only logged-in WordPress editors/administrators of digizaal.nl can open them. Parent page: 2867 (Stingy Scanner).

| Language | Live page | Preview page | Preview URL (logged in) |
|---|---|---|---|
| English | 2889 | 2973 | https://www.digizaal.nl/?page_id=2973 |
| Dutch | 2932 | 2974 | https://www.digizaal.nl/?page_id=2974 |
| German | 2933 | 2975 | https://www.digizaal.nl/?page_id=2975 |
| Spanish | 2934 | 2976 | https://www.digizaal.nl/?page_id=2976 |
| French | 2935 | 2977 | https://www.digizaal.nl/?page_id=2977 |

Titles end in “(preview 2.26)”; slugs are `documentation-preview-226-<lang>`. The language switcher inside a preview still links to the live pages, and the language helper (MU plugin) does not set the HTML language for the previews. That is expected.

## What changed in the text

Added in all five languages, using the interface’s own translated labels:

- **Start here:** the note “reading and scanning do not change website content” now names the one exception: cache malware remediation deletes confirmed malware in verified cache files by default.
- **Dashboard → Website overview:** new paragraph `#focused-panels` on focused panels (one site open at a time, other rows hidden, the clicked row stays in place), also for Malware File Scanner, Log file scanner and Database scan.
- **Dashboard → File scans and cleanup:** four new subsections: `#stingy-file-scanner` (built-in scanner, Tools → Malware File Scanner, Stingy CLEAN, Imunify’s stale entry after CLEAN, separate history events), `#cache-malware-remediation`, `#cleanup-processes` and `#file-ignore-list`.
- **Tools → Launcher:** list item for Malware File Scanner.
- **Tools → Database scan:** paragraph `#database-scan-list` on focused panels, the sortable Last scan column, filters reset on entry and the empty state with Clear filters.
- **Settings → Scanners and retention:** paragraph `#signature-sources` on the Stingy File scanner block, Extra signatures (Maldet, ClamAV hash databases) and the Signature sources column.
- **Reference → What leaves the server:** paragraph `#file-scanner-privacy`: the new features only use data on the server; a root-only audit log records automatic cache actions.

All existing images (17 per page: eight cartoons and nine screenshots), anchors, builder sections and the chapter/language menus are unchanged. No new images were added.

## Validation

- Before saving: builder blocks (`section`, `row`, `col`) balanced, image and `ux_image` counts unchanged, no duplicate IDs, every internal `#` link resolves, HTML tags balanced.
- Saved content of each preview is byte-identical to the prepared file.
- Rendered through WordPress (`the_content`): no raw shortcodes left, 17 images, all eight new anchors present, in all five previews.
- The five live pages still return HTTP 200, are unchanged in the database (hash equal to the backup) and do not contain the new anchors. The preview slug is not public (HTTP 404 when logged out).

## Backup

Root-only folder `/root/digizaal-stingy-manual-20261205-014846`: content, post record and metadata of pages 2889 and 2932–2935, `SHA256SUMS`, the `digizaal_stingy_manual_pages` option, a copy of the MU language helper and the public HTTP status before the work.

## What remains to publish

1. Review the five previews (logged in to WordPress on digizaal.nl).
2. When 2.26.0 is released, copy each preview’s content into its live page (2973 → 2889, 2974 → 2932, 2975 → 2933, 2976 → 2934, 2977 → 2935), keeping the live titles, slugs and parents. Then check the public pages and purge the page cache for those five URLs only.
3. Delete or keep the five private previews.
4. The online privacy page (https://www.digizaal.nl/stingy-scanner/privacy/) was not changed. Update it from `PRIVACY.md` if you want the new “Stingy File scanner, cache remediation, processes and ignore list” section there too.
5. News post 2853, menus and the language helper were not changed.
