# Database scan: finding and evaluating spam

Open **Tools → Database scan**. Search for a domain, customer or database, then expand its row. Click **Scan**, or use a category's dropdown to scan the matching sites. Scan Monitor shows stages and counters; the site row shows a slim progress line. Opening the overview alone does not start a scan.

The list shows each database's **Total size** and a small **Cleanable** chart; both columns sort, and the search box also takes a size (`>100mb`, `<1gb`, `2gb`).

Opening a site closes any other open site and hides the other rows; closing it brings the list back without moving the row. Click **Last scan** to sort on the date of the latest database scan. Filters are reset each time you open Database scan; when nothing matches, the list names the active filters and offers **Clear filters**.

The native scanner reads database content for suspicious scripts, redirects and spam links, including WordPress comments and supported forum replies. These are review signals, not proof that the site is infected. VirusTotal reputation and database findings are separate results.

## Amstelglorie example

![Amstelglorie saved database scan: three spam forum replies, their database locations, highlighted viagra/cialis text, public-check results and Approve/TRASH controls](screenshots/database-scan-amstelglorie-spam.png)

*Documentation capture rendered with the scanner's findings component from an actual saved Amstelglorie report dated 2 December 2026. Three saved findings are shown; this is a selected report excerpt, not a fresh live scan or the complete finding list. No content was changed to produce it.*

These examples are **bbPress forum replies**, rather than rows in the WordPress comments table. They are stored in `amstelglorie_wp.DGUgl4N_posts`, field `post_content`, with record IDs **60443**, **60440** and **60439**. Their WordPress status is `reply · publish`. The scanner highlights pharmaceutical spam wording and links in the preview.

The public check says **Not observed**. That means its evidence was not found on the pages checked; it does not prove that the reply is inaccessible everywhere. A published record and a positive public exposure match are different facts.

## Review before taking action

1. Read **Where**: record ID, table, field, content type, status and available timestamps. Use **Edit in WordPress** to inspect the full record, or **View on site** when available.
2. Compare the signature with the excerpt and linked host. Legitimate embedded content and email-obfuscation scripts can need approval rather than removal. Highlighted words help inspection; a word alone is not a verdict.
3. Check exposure: **Online** means evidence matched checked public HTML; **Stored only** indicates content not normally public; **Not observed** means no match on checked pages; **Inconclusive** means exposure could not be established. Check the displayed public-check date.
4. Use **Search findings** to narrow the displayed records. The matching-record count describes the saved finding list, which can be capped; it is not the number of all database rows. Select individual checkboxes or **Select all findings** for the current matching set. Bulk controls appear above and below the table.
5. Choose **Approve** for a reviewed acceptable finding, or **TRASH** for unwanted eligible content. Approval records an exception for the exact finding; it does not publish or moderate a WordPress comment. Changed content and new findings need review again. Approved findings collapse into a green summary line.
6. After trashing, clear any relevant page cache and rescan to verify the result. Restore accidentally trashed content in WordPress before its configured Trash expiry.

**TRASH runs immediately.** It moves an eligible comment or reply into WordPress Trash; it is not a permanent wipe. Bulk Trash supports comments and supported forum replies. For a post/page or post-metadata finding, the individual action targets the whole post/page, including legitimate content. Only eligible saved findings in the primary live installation offer cleanup; disconnected databases remain read-only. Private backups and current-record checks protect cleanup, but they do not replace reviewing the selected records.

WordPress settings offer **DELETE**, not Trash. This removes the whole setting and can affect a plugin or layout. Protected configuration is refused, and setting deletion is not a bulk action.

## Database cleanup

Opening a site also runs the read-only **cleanup analysis**: the donut shows the share of the whole database that the current selection can remove, with an estimate per category and **Clean up · about X MB** above the folded settings. Categories cover old revisions (keep the newest 5 and anything younger than 30 days by default), old auto-drafts, posts in the Trash, pending/spam/trashed comments, pingbacks and trackbacks, metadata and taxonomy relationships without their item, expired transients, duplicate metadata and post-bound oEmbed caches. Spam comments are those WordPress itself marked as spam. Open a category's preview to see the rows before you choose.

**Clean up** asks for a confirmation of the exact selection and then runs as a Plesk background task in batches. Every row is checked again just before WordPress deletes it and each batch is backed up privately first. It can be stopped and resumed, shows in Scan Monitor and ends with a report per category. Rescan afterwards to refresh the findings and totals.

**How the data is stored** shows the database by kind of content; after the analysis the removable part is a hatched slice of its own, and the largest slices have a callout. Hover a slice, callout or legend row to highlight the matching one.

## Database information and limitations

The right column summarizes the database, table prefix and available table, estimated-row and size totals, separately from rows checked. **Open in Plesk**, when available, opens the authorized subscription's database management screen. Older saved scans can lack these totals until rescanned.

**Long values truncated** means only a bounded part of long field values was inspected. **Row limit reached** means that scan stopped at its configured table-row limit. Neither message means cleanup failed. A capped finding list limits displayed evidence even when counters include additional matches. Read all notes before treating a result as complete.

Live configured WordPress sites are checked automatically each server day. Disconnected/orphan databases and sites without a live configuration remain manual. Orphan targets are labelled **Not connected to a website**: their content can be inspected and they get the same cleanup analysis, chart and *Cleanable* figure, but online exposure and cleanup are unavailable. **Clean up** and **Trash all comment findings** are disabled with the reason: cleaning up runs through a website's WordPress installation, and an orphan has none. Remove an orphan you no longer need through Plesk instead.

## Tools → Frameworks (hosting platforms)

The current menu name is **Tools → Frameworks**. It groups actual website installations by detected CMS, framework or application, with a compact site list and favicons where available. Search by domain or framework, choose a framework in the selector, and use **Refresh list** to reload the inventory. Framework links in the Statistics chart open the corresponding group here.

A framework logo identifies software, not its security or current hosting location. Website filesystem detection and database-schema application detection are independent: an orphan WordPress database does not make a domain a live WordPress installation. Secondary applications and detection evidence are available in framework tooltips.

On the Dashboard, inspect the hosting/DNS explanation and HTTP status separately. **Hosted elsewhere** means public DNS points elsewhere; a local copy may be inactive. A successful **200** response reports HTTP availability, not that the responding site is hosted on this server. Proxy/CDN cases need their own hosting verification evidence. DNS and HTTP errors should be investigated independently of malware findings.

For technical detection rules, scope and caching, see [Framework detection](framework-detection.md). For cleanup protections and scanning limits, see [Database scan in the README](../README.md#database-scan).

## Orphan databases in 2.25.0

Tools → Orphan databases shows one full-width operational list. It excludes databases referenced by the server-wide WordPress/CMS configuration inventory or cached framework associations, including old table prefixes inside a database still in use. If the usage inventory is unavailable, the database is not presented as verified unused. This is based on recognized configurations, not a guarantee that an unknown custom application has no connection. Review before removing anything.

Search matches the stored WordPress site title and home URL, domain, database, table prefix and subscription. Each WordPress installation has its own displayed prefix; multiple installations can share one database. Table counts and sizes refer to that installation’s prefix. Existing content scan, backup and Plesk controls remain available according to permissions. Unused databases can retain personal data, old credentials or unencrypted passwords; keep a private backup of needed data and remove unused databases through Plesk.

### Contact-form spam stored by Flamingo

Flamingo stores contact-form submissions as `flamingo_inbound` posts and related post metadata, rather than ordinary WordPress comments. Database Scanner labels these explicitly. Selecting a submission, its metadata or both enables **TRASH**; multiple findings for one submission count as one Trash operation. The existing guarded post action saves a private backup and uses WordPress Trash. Homepage, child-page, configuration and changed-content protections remain in place. No action runs until selected by the operator. **Trash all comment findings** processes WordPress comments and forum replies and does not clean Flamingo submissions.

**Select all findings** selects only unapproved visible records. An approved finding also protects other findings for the same comment or form submission from bulk selection. Individual selection remains available for an explicit exception. All top, table-header and bottom selection controls use the same eligibility rules.

**Clean form spam (N)** is shown when the visible findings include unapproved Flamingo spam messages. It processes those distinct submissions using the same guarded Trash action and private backups, with a separate Scan Monitor task and totals. It respects the finding search and scanner approvals; it does not search beyond the saved finding list. Sites without comment findings do not show **Trash all comment findings**. It runs as a Plesk background task: it keeps going when the page is refreshed or closed, the page picks up its progress when the site is opened again, and **Stop** stops after the current batch. Form submissions and their metadata are not WordPress comments.
