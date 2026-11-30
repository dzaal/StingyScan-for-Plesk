# Juno preview — 30 November 2026

Source snapshot of the approved Juno preview on top of 2.24.37. No version bump or release publication.

- Larger, wrapping dashboard badges; clockwise eased ring animations.
- Translated VirusTotal explanations and updated status button styling.
- Queue countdowns, priority controls, immediate removal, hover/move highlights and draggable Scan Monitor header with remembered position.
- Semantic health chart colors, demo backfill markings, thicker rolling average and clearer line labels.
- Home gadget links, hash routes for direct navigation and a filter for newly added sites in recent changes.
- Annotated queue controls illustration in `docs/images/scan-monitor-queue-controls.png`; generation prompt alongside it.

Validation: changed PHP files lint clean; locale JSON parses; all eight existing JavaScript test scripts pass; targeted queue, routing, drag and chart checks pass, including chart widths 320–1100px; standard package builds successfully.

The existing Python suite passes 9 of 11 tests. Both failures are in the unchanged updater worker tests, which attempt to download the old 1.22.2 release and return `Download failed (HTTP 0)` before reaching the Plesk stub. The updater worker was not changed in this preview.

## Later Juno snapshot (2.24.53)

Includes deployed changes beyond published release 2.24.50, automatic Imunify counts, persistent Scan Monitor visibility, and the category rescan budget refresh fix. The source version remains Juno's 2.24.53. The snapshot commit skips CI so it does not publish a new release.

Validation: changed PHP files lint clean; locale JSON parses; existing JavaScript regression scripts and new budget/Imunify count tests pass; monitor visibility tests cover queue completion, close, minimize, reload and reopening. The standard 2.24.53 package builds. Juno's read-only Imunify summary returned 391 hosted sites with no active detections at verification.
