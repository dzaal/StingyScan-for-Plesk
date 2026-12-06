# Proposal: nightly WordPress database content monitoring

Status: partially implemented in preview 2.24.129. Live WordPress sites now receive a daily native scan through a separate five-minute catch-up task, with shared manual locks, compact Dashboard status and Scan Monitor progress. Disconnected targets remain manual. The configurable nightly budget, additional notification policy and other ideas below remain proposals, not enabled features.

## Nightly rotation

Add a separate low-priority worker registered through the same scheduler mechanism as `background_scan.php`. Default to a 30-minute nightly time budget, configurable by the administrator. Persist a cursor over live, permitted WordPress installations, and resume the next night. Re-resolve the live configuration before each scan, skip deleted sites, and acquire the same non-blocking per-domain lock as manual scans. A separate worker avoids exhausting the VirusTotal scan's time budget. Enable this feature explicitly in Settings.

## Incremental reads and weekly full passes

Read posts newer than the previous watermark using `post_modified_gmt`, with a short overlapping window and stable ID ordering. Compare SQL-computed `MD5(option_value)` and postmeta hashes with a local previous snapshot, then retrieve bounded content only for changed rows. Hashes are change detectors, not security authentication. Persist cursor/watermarks only after successful table reads, account for deleted rows, and do not advance past timeouts. Run a full pass weekly because metadata timestamps are incomplete and edits can bypass WordPress. Batch hash queries by primary key so large tables cannot monopolize the server.

## Baselines, approvals and notifications

Store external script/iframe hosts and hashes of injection-prone carriers, including `widget_*`, `theme_mods_*`, WPCode / Insert Headers and Footers / Head & Footer Code options. The first complete scan establishes a baseline; it does not declare existing content safe. Later passes create events for new hosts and changed carriers, retaining the underlying high-severity findings regardless of approval. Add an explicit per-site **Approve host** action, scoped to the site's authorized administrator, with an audit entry and a reversible approval record. Avoid turning a site approval into a global allowlist entry. Deduplicate e-mail and Plesk notifications through `VtNotifier` and `VtPanelNotify`; incomplete/error scans generate operational notices rather than clean results.

## Cross-site correlation

Aggregate newly observed unknown hosts across installations during a bounded period, like `VtAdminWatch::crossSite()`. Show the number of affected sites and first/last observation times above the tool table. Apply current-account permissions before presenting site names or counts; a customer must not learn about other subscriptions. A shared unknown host is a campaign lead, not proof: legitimate agencies and CDN rollouts also affect several sites.

## Reputation requests

Only new unknown hosts should be eligible for Google Safe Browsing checks, and VirusTotal domain reports only when quota remains. Use existing key sharing, throttling and edition settings, and cache each successful result for 30 days. Errors must not become negative verdicts. Do not send database excerpts, URLs containing credentials/query secrets, or customer data. Document the host disclosure and require the administrator to opt in.

## Optional cloaked-redirect probe

An independent opt-in setting could fetch the homepage as a normal browser, Googlebot and mobile user agent, plus a request with `Referer: https://www.google.com/`. Compare final URL/host and bounded response fingerprints. SEO redirects can target only search visitors, but legitimate mobile/CDN behavior also differs. Use strict time, redirect and body-size limits. This is an SSRF boundary: accept only the verified public website, reject private/link-local/metadata addresses at every hop, pin validated DNS results, and send no cookies or credentials. Do not execute returned JavaScript. Keep these probes separate from read-only database findings and honor rate limits.

## Optional ClamAV dump review

Reuse `site-scan dump` for a live database, with a root-owned temporary location, hard size/time limits and guaranteed deletion. An administrator may opt into custom `.ndb` JavaScript signatures shipped with the extension. Validate them against a representative benign corpus before enabling them: developer examples and encoded but legitimate scripts are common. Keep these findings separate from the PHP content classifier, and never write a dump into a public document root. This option reads database content but writes a temporary artifact, so document it explicitly.

## Load and safety

Run with `nice`/`ionice`, one site at a time, retaining statement limits and per-table row/value caps. Respect the shared manual-scan lock; a scheduled run skips a busy site. Bound both stored baselines and excerpts, recover interrupted runs, and record every pass and skipped/error site in the Scan log. No scan performs content changes. Baselines and approvals live in extension storage, and uninstallation/retention policies must cover them. Test account isolation, lock contention, partial scans, oversized values and malicious excerpts before rollout.

## UI and rollout

Add a **Last nightly pass** line, progress, queued/skipped/error counts, a new-events counter and a Dashboard alert consistent with Admin changes. Show a site-level diff with first-seen timestamps and explicit **Approve host** controls. Keep manual Scan available and show exactly which tables were covered. An initial administrator-only pilot on the test server should establish false-positive rates and runtime before enabling customer access or making background scans the default. Preserve Catalog/GitHub edition differences; neither edition should acquire an independent updater through this feature.
