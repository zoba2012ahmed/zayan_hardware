## 2026-12-27 — Canonical content-type validation
- Added model-boundary validation in `Issue::create()` for the three supported content types and a deterministic `invalid_content_type` domain error for unsupported values.
- Corrected authorization and reply-tombstone test fixtures to use `knowledge_share`; the authorization test now includes a negative assertion for the obsolete `technical_post` value.
- Dedicated branch: `fix/issue-content-type-validation-20261227`. No schema or local database was changed.
- PHP lint and disposable database integration are pending owner-side execution; no Actions workflow was triggered. Draft PR #35 targets `feat/post-details-full-experience-20261226` and remains unmerged: https://github.com/zoba2012ahmed/zayan_hardware/pull/35.

## 2026-12-27 — Correct post-details PHP parse error
- The owner's local PHP syntax sweep found an orphaned duplicate reply-card fragment in `app/views/issues/show.php`, producing an unmatched `endif` parse error at line 196.
- Removed the duplicated 13-line fragment. The discussion feed still includes `reply-card.php` once, and the top-level comment composer remains once after the feed.
- Correction is committed on `feat/post-details-full-experience-20261226` as `ae5296909fc633ef625c6a0303ad77faba276636`; draft PR #34 remains open and unmerged.
- Pre-fix CLI boot, router public-routes and CSRF policy checks passed; the CSRF test checked 45 routes with 2 public POST allow-listed. Re-run PHP lint after updating; post-fix runtime/browser acceptance is not yet established.

## 2026-12-27 — Existing database compatibility for post details
- The reported `Unknown column 'views_count'` is caused by the active branch being ahead of the local database schema.
- Added a forward-only update covering `issues.views_count`, `issues.pinned_reply_id`, `issue_replies.owner_outcome`, restoring the missing canonical `issue_likes` table, and the branch-added follower, bookmark, status-history, and outcome-history tables.
- Hardened the local updater to preflight missing/extra canonical tables and triggers against pending SQL before applying DDL; the existing private backup and checksum ledger remain mandatory.
- Owner-reported local inventory is 36 tables; the base schema contains 37, with `issue_likes` missing. Initial dry-run and apply stopped at the stale baseline check; apply may have created only the empty `schema_update_log` ledger before stopping, and did not run the forward SQL. Baseline now validates only required parent tables and the migration restores `issue_likes` idempotently.
- 16/16 source-contract assertions passed; a 16-check PHP regression script was added but not executed. The local retry, PHP lint, disposable database integration, and browser acceptance remain unverified.

## 2026-12-27 — Comment outcome audit trail
- Owner changes to a comment's «نجح / لم ينجح / خطأ» outcome now create append-only history containing the previous/new values, actor and timestamp. The state change and audit insert share one transaction; unchanged selections do not add duplicate history.
- The history is queryable only by the post owner and displayed in a per-comment disclosure. The canonical fresh-install schema adds `issue_reply_outcome_history`; no local database was accessed or modified.
- Added disposable database integration assertions. PHP/JS lint, database integration and browser/mobile acceptance remain unverified.

## 2026-12-26 — Current post-details feature branch

- Active extension branch: `feat/post-details-full-experience-20261226`, draft PR #34 based on the existing open PR #33 head `e952a7a3b5706b51225c256f0a7de38cb856149e`. It is stacked and unmerged; it is not deployed.
- Implemented foundation: responsive two-column details workspace with mobile stacking, current-state labels, copyable Post ID, owner-only mutable outcome badges for each comment, public status-history table and timeline, and owner reopen of resolved posts while preserving accepted_reply_id.
- Canonical fresh-install SQL now includes `issue_replies.owner_outcome` and `issue_status_history`. No live/local database was accessed or modified. Never execute `database/fresh_install.sql` against an existing database.
- 35/35 focused source-contract assertions passed. The added PHP integration test cases are not yet executed; PHP/JS lint, disposable database integration, browser/mobile runtime and local XAMPP acceptance remain unverified.
- Remaining P0 scope: internal community share delivery; internal community share delivery; best-answer edge cases; mention autocomplete/deduplicated notifications; 3-day deletion appeal and restoration; primary-media/gallery/lightbox; fuller sidebar and status-history edge coverage.
- GitHub Actions were not triggered because the current Actions billing allowance and spending budget could not be verified. Existing PR #33 CI evidence applies only to its historical exact commit, not this branch.

## 2026-12-23 — Post details and discussion flow redesign
- Post details now use a compact RTL card with a single-row back/status header, author/type/time metadata, tags, fault text and a short «الفحوصات» list.
- Removed the separate diagnostic updates timeline/forms and the old closure-result summary UI. Added a dedicated owner edit route/view for post text and ordered checks.
- Owner-only menu actions: edit, manual close and delete. Non-owner menu: copy link and report. Server-side owner checks and CSRF remain mandatory.
- Accepting a comment immediately marks the post resolved and pins that comment. Manual success/failure closure requires non-empty text and maps to existing issue_results plus resolved/closed_unresolved status values.
- Comment creation remains enabled after closure; comments support plain text, clickable @username profile links and at most one image/PDF attachment with server MIME/extension/size validation.
- No database migration is needed: all fields/tables already exist, and report records reuse security_audit_logs.details_json.
- Focused source verification: 28/28 assertions plus 14/14 final follow-up assertions passed. Draft PR #33 is open. On initial head 344b42f, PHP syntax and Graphify passed; the database matrix identified an obsolete assertion that rejected replies after resolution. The assertion has been corrected to match the requirement that discussion stays open after closure, and the corrected database matrix passed on MySQL 8.0, MariaDB 10.4.32 and MariaDB 10.11 (run 51341094411). PHP syntax (run 51341094534) and Graphify (run 51341094403) also passed on the corrected head. Browser interaction and actual upload persistence remain pending.

## 2026-12-21 — Responsive composer and compact single-tone publish action
- The publish button now uses one consistent green color treatment across its surface, border, text and icon; it is content-sized and no longer stretches across mobile screens.
- The composer now uses a centered fluid width capped at 56rem instead of a fixed half-viewport width, allowing tablets and smaller desktops to use the available space while retaining mobile gutters.
- Source-level responsive and color checks are pending; browser visual acceptance at desktop, tablet, and narrow mobile widths remains outstanding.

## 2026-12-21 — Composer desktop sizing and title spacing
- On wide screens the create-post content is centered at approximately 50vw, capped at 54rem; mobile remains full-width.
- Added breathing room below the shared site header before the create-post title and return arrow.
- Publish icon stroke now uses the same green semantic token as the gallery add icon; CTA surface remains soft orange.
- Browser desktop/mobile visual acceptance remains pending.

## 2026-12-21 — Global header separation
- The shared site header now has a subtle black shadow and faint neutral bottom edge across all authenticated pages, including create-post.
- The previous composer-only green treatment was removed to keep the header consistent between pages.
- Source/CSS checks are pending; browser/mobile visual review remains outstanding.

## 2026-12-21 — Publish and field visual refinement
- Removed the pre-publish helper sentence from the submit row.
- Publish icon/button are larger and aligned for mobile touch use; orange action surface is softened.
- Editable inputs use the same cream background as the help-request card/page and show a subtle green focus stroke/ring.
- Browser/mobile visual acceptance remains pending.

## 2026-12-21 — Multi-image picker and primary-image behavior
- Clicking the «الصور» heading opens the multiple-file picker; the square gallery icon remains available as an additional trigger.
- The first selected image is primary by default. Each thumbnail opens actions for preview, crop, delete and set as primary. Choosing a new primary moves it to the first upload position; removing the primary promotes the next image automatically.
- Existing upload validation and the eight-image cap remain. Browser/mobile interaction and actual persistence are pending.

## 2026-12-21 — Unified main composer field and concise input limits
- Regular composer now nests the device name, fault description, numbered repair steps and the photo picker/gallery inside one main field container, with consistent full-width subfield alignment and responsive spacing.
- Device name, fault description and each repair step are capped at 100 characters without counters; server validation mirrors these limits. Fault remains 10–100 characters. Workshop caption remains separately optional (up to 1000 characters).
- Focused source and syntax verification pending; local mobile-browser rendering and actual image upload persistence remain outstanding.

## 2026-12-21 — Composer header and mobile type layout
- The create-post heading is centered in the page header while the return arrow remains pinned to the right edge.
- On screens <=520px, the two post-type options render side-by-side as compact horizontal cards with inline icons and labels, avoiding tall stacked full-width choices.
- Desktop two-column behavior and native radio/keyboard selection remain unchanged. Verification: 10/10 focused source assertions and CSS brace-balance passed; local browser/mobile acceptance remains outstanding.

## 2026-12-21 — Composer palette and counter cleanup
- Regular «تفاصيل المنشور» and its embedded «الصور» area no longer show numeric section badges; the duplicate detached regular photos block has been removed. Workshop retains a separate image-first media block without a visible section number.
- All visible character counters and selected-image count text have been removed. Max-length constraints, image type/size/count checks and accessible validation/feedback remain.
- Field surfaces and controls use the shared semantic palette: white cards, ivory field groups, white inputs, workshop-green labels and focus accents. Verification: 13/13 focused source assertions, JavaScript syntax compilation and CSS brace-balance passed; PHP lint, browser/mobile runtime and upload persistence remain unverified.

## 2026-12-21 — Embedded composer media and distinct fault field
- The regular post composer places the image picker, upload status and selected image grid inside the main «تفاصيل المنشور» card, beneath the fault description and repair steps. The workshop upload remains image-first.
- The fault description is visually separated as its own subfield within the main details card. The post-type heading has no numeric kicker; the right-edge header control is a standard right-pointing arrow.
- Existing media hooks, file field contract, limits, crop actions, CSRF and backend validation are preserved. Verification: 14/14 focused source assertions, JavaScript syntax compilation and CSS brace-balance passed; PHP lint, browser/mobile runtime and upload persistence remain unverified.

## 2026-12-21 — Full composer visual system rebuild
- The composer now uses one consolidated stylesheet rather than accumulated competing override blocks. Shared widths, section spacing, heading alignment, control heights, field surfaces, media cards, dialogs and responsive breakpoints are defined together.
- The regular form keeps the combined name/fault/steps editor and places images beneath it; the workshop upload retains its image-first flow and optional caption.
- Corrected nested description label markup. No routes, controllers, schema or backend upload/security contracts changed.
- Verification: 15/15 focused source assertions passed; JavaScript syntax compilation and CSS brace-balance checks passed; all 10 referenced semantic color tokens exist. PHP lint, local browser/mobile acceptance and upload persistence are not verified.

## 2026-12-21 — Green composer heading and unified fault editor
- The regular «إنشاء منشور» heading is brand green; the «مشاركة فنية» eyebrow and explanatory line below the heading are removed.
- The «إضافة خطوة» plus action and description counter now sit inside the same bordered editor surface as the «العطل» textarea. Numbered step rows remain below that toolbar within the same editor.
- Workshop upload explanatory copy is retained. No backend or schema changes. Focused checks and runtime verification are pending.

## 2026-12-21 — Compact photo picker and image action menu
- The small plus image picker sits beside the «الصور» heading.
- Clicking a selected image opens a menu for full preview, crop, delete, or set as primary.
- Primary selection moves the image to the first upload position and adds an «أساسية» marker; attachment persistence retains validated upload order.
- Thirteen focused source assertions passed. No schema, route, or controller changes. PHP/JS lint, browser/mobile interaction, and actual upload persistence remain unverified.

## 2026-12-21 — Numbered steps below the fault field
- The «الخطوات» button now appears directly below the «العطل» textarea, not beside the heading.
- Clicking it reveals a compact input with a visible green circular step number. Enter creates the next numbered input; deleting a step updates the remaining numbers.
- The existing steps[] server contract and limits are unchanged. Browser/runtime verification remains pending.

## 2026-12-21 — Simplified composer and dynamic step inputs
- Regular composer now offers only «طلب مساعدة» and «مشاركة معلومة» with no descriptive subtitles.
- Device field uses «مثال: iPhone 12 أو معالج Qualcomm» without a separate visible label.
- Section 03 is «العطل» with an auto-growing body field; the separate details label and always-visible steps textarea are removed.
- The green «الخطوات» control adds optional individual inputs; Enter creates the next step. Values use the existing steps[] request contract and controller bounds.
- Regular photo section is «الصور» with a plus-only image picker tile. Existing image preview/crop/remove and upload limits are preserved.
- Source changes and documentation are committed on feat/post-composer-reference-layout-20261221; 15 focused source assertions passed. PHP/JS lint, browser/mobile interaction, upload persistence, CI, and local XAMPP acceptance remain unverified. No route, controller, schema, or database change.

## 2026-12-21 — Reference-matched post composer layout
- New feature branch: feat/post-composer-reference-layout-20261221, based on PR #32 head f00ed0b7ae3502d8e8ef3a1e711940e8ab729eb8.
- Regular composer view is reorganized into four visual cards: type, «اسم اللي شغال عليه», details and steps, and photos. Device/details/steps form field names and server behavior are retained.
- Added responsive cream/green card and field styling. Workshop upload flow and image processing/security behavior are unchanged.
- Implementation and required documentation are committed on the feature branch; 15 focused source-preservation/layout assertions passed. PHP/JS lint, browser screenshot comparison, upload runtime, CI, and local XAMPP acceptance are not yet verified.
- The branch is not merged or deployed.

## 2026-12-19 — Composer and workshop photo flow refinement
- New review branch: `fix/composer-workshop-media-ux-20261219`, based on PR #31 head `e661d5db013033a9b1315f67298a2b6891d2964e`.
- Regular post creation now links directly to device, details, tested steps, and photos. The dedicated «طاولتي» upload is image-first, with the optional caption afterward and consistent numbering.
- Media selection reports the selected count/errors accessibly and exposes keyboard focus on the picker; crop, removal, multi-select, and the existing eight-image/client type-size checks remain.
- UI/JS/view source review only so far. PHP/JS lint, browser/mobile behavior, upload persistence, CI, and local XAMPP acceptance remain pending. No schema, route, controller, or database change.
- Draft PR #32: https://github.com/zoba2012ahmed/zayan_hardware/pull/32 (open, unmerged, stacked on PR #31). GitHub source assertions and complete PR diff review passed; PHP/JS lint, browser/mobile interaction, upload persistence, CI, and local XAMPP acceptance remain pending.

## 2026-12-19 — Profile specialization uses Apple and Android brand marks
- The «التخصص» chips now use inline Apple and Android brand silhouettes instead of generic device outlines. Existing specialization values, labels, conditional rendering, and server data remain unchanged.
- No schema, route, or authorization changes. Source review only; PHP lint and local browser rendering remain pending.
- Branch: fix/profile-specialization-brand-logos-20261219, stacked on PR #30.

## 2026-12-19 — Professional profile and composer refresh
- Active branch: `feat/professional-profile-composer-20261219` (based on the workshop CTA branch).
- Profile menu now uses an SVG icon; the workshop owner upload action is labeled and repeated in the empty state so the image-entry point is discoverable.
- Composer now has a stable type/device/details/steps/media order, quick links to device/steps/photos, one user-authored details field, an open multiline ordered-steps field, and a crop/back/save image flow.
- Existing DB schema and server-side upload/authentication safeguards are unchanged. Legacy title is an internal neutral type label, not a second user-authored field.
- GitHub source contract checks and PR diff review passed, including quick navigation and a 0-finding added-line whitespace scan. `node --check` on the branch JS source copy, `php -l` on the composer view copy, and the PHP multiline-step parser sample passed (all exit 0). Exact-head PHP syntax Actions run `50481736824`, Graphify run `50481736819`, and DB integration run `50481736834` all passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11. Browser/mobile runtime remains pending; this draft branch is not deployed.
- PR #30 (draft/open): https://github.com/zoba2012ahmed/zayan_hardware/pull/30.

## 2026-12-19 — Workshop add-photo action visibility
- The owner-only «طاولتي» action is now a clearly labeled «إضافة صورة» control with a plus icon instead of a plus-only glyph.
- It reuses the existing authenticated `work_showcase` composer; no database or upload-policy changes.
- GitHub source contract checks and PR diff review passed; PHP lint, browser/mobile runtime and CI are not verified.
- Standalone PR #29 was closed as superseded; the workshop CTA is included in PR #30: https://github.com/zoba2012ahmed/zayan_hardware/pull/30.

## 2026-12-19 — Private runtime directories ignored at directory level
- Git now ignores `storage/logs/`, `storage/cache/`, and `storage/private/` as whole directories rather than traversing their contents.
- No local filesystem permissions, ACLs, files, or private data were changed. Exact PR #27 head passed PHP/security, Graphify, and database integration CI; local `git status` confirmation remains pending.
- Branch: `fix/composer-edit-validation-20261219` (PR #27).

## 2026-12-19 — Workshop upload optional caption restored
- The dedicated «طاولتي» upload screen now includes an optional description/caption field (maximum 1000 characters) alongside the required image selection.
- Caption submission reuses the existing work_showcase description path; no database or endpoint changes.
- Source contract checks passed. PHP/security, Graphify, and database integration passed on exact PR #27 head `2f98508533f0b5983271a28ef8b3c6252fc4fdc7` (runs `50478830685`, `50478830686`, `50478830721`; MySQL 8.0, MariaDB 10.4.32, MariaDB 10.11). Local browser/upload acceptance remains pending.
- Branch: `fix/composer-edit-validation-20261219` (PR #27).

## 2026-12-19 — Post edit validation parity fix
- The title-free create composer accepts a body from 10 characters; the edit endpoint now uses the same 10-character minimum instead of rejecting 10–19 character content.
- The maximum description and measurements limits and all existing authorization/CSRF/rate-limit checks are unchanged.
- Source-level parity reviewed. PHP/security, Graphify, and database integration passed on exact PR #27 head `2f98508533f0b5983271a28ef8b3c6252fc4fdc7` (runs `50478830685`, `50478830686`, `50478830721`; MySQL 8.0, MariaDB 10.4.32, MariaDB 10.11). Local browser editing remains pending.
- Branch: `fix/composer-edit-validation-20261219`.

## 2026-12-19 — Unified profile, workshop and post composer UX
- The composer now presents the device field immediately, one combined details/steps field, and a separate image area below.
- The feed and post detail render one user-authored body without a separate title; legacy title storage uses neutral labels for compatibility.
- Profile/workshop and composer styles now share responsive card, spacing, field and action patterns; device chips use inline SVG icons.
- Image picker preview/removal is simplified. The profile-photo editor exposes crop/back/save controls; crop interaction and saved-image verification remain pending.
- Exact PR #26 head `0995f0072394a2e2328d01e9b9f413df8a8a4c4a` passed PHP syntax, Graphify, and fresh-install database integration workflows. Local browser/mobile and upload/crop runtime remain unverified.
- Branch: feat/unified-mobile-profile-composer-ux-20261219.

## 2026-12-19 — Profile identity and device-specialization refinement
- Removed pencil shortcut and technician role badge.
- Avatar, display name, username and biography align in one identity header; profile details and skill ratings are merged into the same card.
- «التخصص» shows iPhone and/or Android icon chips based on saved device-specialization records. Technical level was removed.
- Join date moved into the owner three-dot menu.
- Source review only; PHP lint, browser/mobile runtime, and exact-head CI pending.
- Branch: feat/profile-header-specialization-cleanup-20261219; PR pending.

## 2026-12-19 — Profile details and dedicated workshop-photo flow
- Profile information is visible in a responsive structured section, including available technician specializations, device focus, level, experience, workshop, join date, and skill ratings.
- Owner pencil and vertical three-dot menu sit beside the profile page title.
- «طاولتي» now has a title and plus-only add control. The plus opens a dedicated work-photo/caption form; regular «إنشاء منشور» exposes only help request and knowledge share.
- The composer recognizes the hidden work-showcase type, validation errors retain the dedicated form, and successful workshop uploads return to the profile.
- Graphify passed on PR #24 head `d59ab03b2a482d2da5845e13ef424163a501de0a`; PHP syntax and database integration were in progress at last check. All three workflows passed on code-equivalent PR #23 head `3ce3cbd839a22cb201c5206c966dfdcd4b870c97`. Browser runtime not run.
- Branch: feat/profile-details-and-separate-workshop-upload-20261219-r2; PR #24 open: https://github.com/zoba2012ahmed/zayan_hardware/pull/24.

## 2026-12-19 — Assistant-first owner workflow
- AGENTS.md and the reusable AI start prompt now require the assistant to inspect and execute all accessible work before asking the owner for local commands or diagnostics.
- Normal owner handoff is limited to updating the local XAMPP checkout and testing; genuine external blockers and unverified states must be stated accurately.
- Branch: docs/assistant-first-execution-20261219; PR pending.

## 2026-12-19 — Compact profile and workshop-photo entry
- Compact profile header with pencil shortcut to account/profile settings and three-dot owner menu.
- Workshop portfolio remains separate; its + action preselects work_showcase in the composer.
- Source review only; PHP/JS lint, browser runtime and CI remain pending.
- Branch: feat/minimal-profile-workshop-entry-20261219; PR #21 open: https://github.com/zoba2012ahmed/zayan_hardware/pull/21.

## 2026-12-19 — Create-post composer JavaScript loading fix
- The authenticated app layout now includes the existing deferred `post-composer.js` module.
- This restores initialization for post-type selection, optional device/steps controls, and the live description character counter on the create-post view.
- Source inspection only; browser interaction and local runtime verification remain pending.
- Branch: `fix/composer-js-not-loading-20261219`; PR pending review.

## 2026-12-19 — Profile compatibility guard for missing reputation_events.score_delta
- The profile model now checks the selected database for reputation_events.score_delta before calculating the five-star score.
- If the column is missing, the public profile still renders; reputation is labeled temporarily unavailable, not misrepresented as 0/5. Moderator violation writes are guarded with a controlled domain error.
- No database object is created or modified. Canonical schema remains database/fresh_install.sql; local schema repair is still pending.
- Branch: fix/profile-reputation-schema-drift-20261219. Source review only; PHP lint, disposable DB integration, CI and local browser runtime pending.

## 2026-12-19 — Profile compatibility guard for missing issue_likes
- Added a guarded profile/workshop read path so a missing `issue_likes` table no longer causes the public profile query to fail.
- Workshop images/comments and reputation, points and approved-solution statistics remain available; like metrics and controls are explicitly marked unavailable while the table is absent.
- The guard does not create or modify database objects. The canonical table definition remains in `database/fresh_install.sql`; local schema repair is still pending and cannot be performed through GitHub alone.
- Branch: `fix/profile-missing-issue-likes-20261219`; draft PR #17 is open against `feat/local-database-update-20261218` (latest commit `b352b96f62a4fe3694d4639c1709a42be83321d7`). Source review only; PHP lint, DB integration, browser runtime and CI are pending.
- Next: verify the changed PHP and view against disposable schemas with and without `issue_likes`, then review/open the PR.

## 2026-12-19 — Workshop image fixture corrected; focused DB verification pending
- PR #15 (Issue::feed() PHP parse-error fix) was squash-merged into feat/local-database-update-20261218 as 7d4995ba7f2b2e2c886d148549130b2360f9b777.
- PR #16's workshop image fixture now uses a real minimal PNG with matching .png / image/png / png metadata. The production ImageUploadPolicy was not weakened or changed.
- Owner verified PHP lint for tests/php/content-write-integration.php (exit 0), ImageUploadPolicy::inspect() accepted the PNG (1x1; exit 0), and git diff --check passed (exit 0).
- The initial PR #16 CI results are not valid evidence for the corrected fixture: jobs ran against the pre-PR-15 base and stopped on the unrelated Issue::feed() parse error before reaching the image case.
- Focused integration against disposable zayan_fresh_install_test remains pending. No CI rerun was triggered because Actions spending budget is unverified; no database or production environment was changed.
- Next: run the focused integration on the synchronized PR #16 branch, then merge only after review and verification.

## 2026-12-19 — Issue feed PHP parse-error fix in verification

- A focused fix branch fix/issue-feed-parse-error-20261219-r2 was created from feat/local-database-update-20261218 at a4ae8c4e0c692a1cdcd1ae1700abd4fa6a3a1120.
- Issue::feed() now uses a double-quoted outer PHP SQL string so the SQL literal 'work_showcase' remains inside the query. The exclusion filter and bounded LIMIT logic are unchanged.
- PHP lint, diff checks, and runtime behavior remain pending; do not call this runtime-verified or deployed.
- No database, migration, or filesystem operation was performed. The fix is intended for review into feat/local-database-update-20261218, not directly into main.

## 2026-12-18 — Local XAMPP update workflow proposal

- Intended source of truth: GitHub `main` contains application code, the canonical `database/fresh_install.sql`, and reviewed forward SQL files under `database/updates/`.
- The live database remains local to XAMPP and is named `zayanhardware_db`; GitHub is not a database host.
- PR #11 consolidates the member/workshop profile feature and the local database updater proposal. It is draft/open and not merged.
- The updater now targets only `zayanhardware_db`, verifies XAMPP identity, and compares the exact 37-table / 29-trigger inventory parsed from the canonical schema. It takes a backup before each pending forward update.
- Release gates still open: PHP lint, updater regression tests, disposable MySQL/MariaDB integration, backup/restore verification, and owner-local XAMPP/browser checks. No local database or filesystem reset has been performed by the GitHub integration.
- Next: add and run focused updater tests on disposable databases, inspect the full PR diff, then merge only after all checks pass.

## 2026-12-18 — Local integration checkpoint and retention-test correction

- Owner verified the local checkout at `/opt/lampp/htdocs/zayan_community`, branch `feat/member-workshop-profiles-20261218`, tracking the matching origin branch.
- Owner explicitly authorized the reset of the local experimental DB; `127.0.0.1:3306/zayanhardware_db` was dropped/recreated and `database/fresh_install.sql` imported. Verification reported 37 tables. This was a local development DB only; no hosted/shared/production DB or private media was targeted.
- Owner ran `bin/test-local-db.sh`: PHP syntax, JavaScript syntax, fresh schema, Git whitespace, repository and MariaDB basic checks passed. Integration tests 1–9 passed; test 10 (`account-retention-integration.php`) failed at an absolute table-count assertion after correctly receiving the expected cross-conversation rejection.
- GitHub branch correction commit `3e0b4e5f1f64b613b990b65c7847797a9a05fe9b` changes that regression to capture the existing `help_request_attachments` count before the rejected operation and assert the count remains unchanged. This avoids assuming the whole table contains exactly one row.
- PLAN and UPDATES record the diagnosis. The corrected test and complete integration suite have **not yet been rerun**. No fix, full-suite pass, browser/mobile acceptance, PR, merge, or deployment is claimed.
- Local working tree currently contains owner-local modifications/untracked files observed by `git status`; they were not overwritten or copied to GitHub.
- Next: pull the GitHub correction without overwriting local changes, rerun `bin/test-local-db.sh`, then proceed to browser/mobile acceptance if the suite passes.

## 2026-12-18 — Local experimental database reset authorization reconfirmed

- Owner explicitly authorizes dropping/replacing the current pre-launch local experimental database and creating a fresh one from the canonical `database/fresh_install.sql`; preserving old experimental rows is not required.
- Before execution, verify the exact local project path, active DB host/port, and `DB_NAME` without exposing credentials. Stop if the target is ambiguous or is not the local experimental database. This does not authorize touching hosted/shared/production data or future customer records.
- Policy recorded in `AGENTS.md`, `database/FRESH_INSTALL.md`, `docs/MIGRATION_READINESS.md`, and `PLAN.md`. This is authorization only; no local DB operation has yet been performed.

## 2026-12-18 — Member workshop profile feature started

- PR #8 is confirmed merged into `main` as `d1707300b60f0668a9ca6ebc0982411a27149c9b`; the prior handoff's “open/draft” status was stale.
- Created feature branch `feat/member-workshop-profiles-20261218` from `main`.
- Added `PROFILE-WORKSHOP-001` to `PLAN.md` and created `docs/member-workshop-profiles.md` covering the photo-first “طاولتي” portfolio, comments/likes, public five-star rating, accepted-solution contributions, and append-only reputation display.
- Implemented the first source slice: `work_showcase` is an image-first post type with optional caption, reuses the existing atomic private-media pipeline and discussion comments, is excluded from the general feed, and appears in a separate profile “طاولتي” gallery. Added per-member likes with self-like rejection, public image access limited to showcase attachments, public technical specializations, approved-solution/points/like statistics, and the new `issue_likes` table in `database/fresh_install.sql` plus CI table inventory.
- Added regression cases to `tests/php/content-write-integration.php`; they are not yet executed. No Actions run was triggered because current Actions usage and spending-budget status could not be verified. Local XAMPP/mobile runtime remains inaccessible.
- Owner confirmed and source implementation now applies the 0–5 reputation policy: start at 0, +0.1 per approved confirmed repair solution, −0.5 per active moderator/admin-confirmed violation, clamp to 0–5, and no effect from unconfirmed reports. The score is derived from `reputation_events.score_delta` and displayed publicly as five stars plus a numeric value. Skill-assessment percentages remain separate.
- Added a CSRF-protected, rate-limited moderator/admin violation action with transactional role/target checks, duplicate-reason protection and an audit log; added regression cases for baseline, actual approved-solution awards, deductions, duplicate prevention, authorization, audit, recovery and clamping. Tests are not run.
- Follow-up review confirmed the reputation ledger and audit columns match the canonical schema, the moderator fixture explicitly uses the moderator role, and decimal assertions were hardened with a tolerance. PHP lint, disposable-database integration, CI, and mobile runtime are still unverified. Next: run the full PHP integration suite against `zayan_fresh_install_test` in a disposable environment; do not use the live XAMPP database or trigger Actions until the spending budget is confirmed.

## 2026-12-14 — Final greenfield schema CI verification

- Final verified source commit: `39325d680bd3de5fdd565940d9f93d3d25b1e04e` on `feat/simplified-help-composer-20261214`.
- PHP syntax passed (run `49201991954`).
- Graphify passed (run `49201991857`).
- Database fresh-install integration passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11 (run `49201991882`; all three jobs succeeded).
- Canonical schema: 36 tables, 29 triggers; CI expected inventory matches exactly. No incremental migration files/runner/ledger, draft tables, or unused audio recording assets remain.
- XAMPP local database, `.env`, and private media remain untouched; exact local target verification and browser acceptance are still required.

## 2026-12-14 — Retire incremental SQL and migration runner

- Active branch: `feat/simplified-help-composer-20261214`; PR #8 remains draft/open/unmerged.
- Owner confirms greenfield pre-launch state and authorizes a local XAMPP reset after exact database/path/storage verification.
- Database architecture is being consolidated to one canonical schema, `database/fresh_install.sql`; numbered migration files, migration ledger, managed runner, and browser migration viewer are retired from the active tree.
- The fresh-install schema currently has 36 application tables after removing the unused migration ledger; draft tables are absent and issue types are help_request/knowledge_share.
- CI passed the previous 37-table baseline at commit `65b0c6b7c2ae384629509ba98ea5bd864044dd56`. The 36-table post-retirement schema has not yet been tested; do not reuse the earlier green result as proof.
- No local XAMPP database, `.env`, or private storage was accessed or changed.

## 2026-12-14 — Final greenfield schema verification

- Verified source commit: `65b0c6b7c2ae384629509ba98ea5bd864044dd56` on `feat/simplified-help-composer-20261214`.
- PHP syntax: passed (run `49200497956`).
- Graphify: passed (run `49200497935`).
- Database fresh-install matrix: passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11 (run `49200497890`; all three jobs successful).
- CI databases were disposable. XAMPP local database/filesystem reset and browser acceptance remain pending; no owner-local data was changed.

## 2026-12-14 — Greenfield schema CI verification

- Final verified source commit: `2f9abc57da0b29f070c358a7a5c7059d2310f05b` on `feat/simplified-help-composer-20261214`.
- PHP syntax check passed: run `49200344278`.
- Graphify dependency graph passed: run `49200344251`.
- Database fresh-install integration passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11: run `49200344325` (all three jobs successful).
- Initial DB test run identified an outdated negative-case fixture; it was corrected to use knowledge_share, and the complete matrix passed on the subsequent commit.
- CI databases were disposable synthetic instances. XAMPP local DB/filesystem reset and browser acceptance remain pending; no owner-local data was changed.

## 2026-12-14 — Greenfield database implementation in progress

- On `feat/simplified-help-composer-20261214`, the canonical fresh-install schema has been simplified to remove draft persistence tables (`post_drafts`, `post_draft_media`) and the obsolete draft-user FK.
- The fresh-install content type enum now exposes only `help_request` and `knowledge_share`.
- Removed unrouted draft-only controller/model/publishing service, view, JS, and draft-specific integration tests. CI no longer runs the retired draft publishing tests or old incremental-upgrade test sequence; it asserts the clean schema has no draft tables and uses the canonical disposable schema for remaining checks.
- Published issue/reply/diagnostic/repair, account/security, personal-help, device catalog, rate limiting, and private attachment/recovery structures remain in the baseline.
- Historical migration SQL is retained temporarily pending a full reference audit; no migration SQL is used for a clean installation.
- No SQL engine or local XAMPP access is available through GitHub. Changes are source-only; CI/runtime status remains unverified.
- Next: finish the dependency audit, remove any obsolete migration/runner paths that have no remaining runtime consumers, and verify on disposable MySQL/MariaDB before local XAMPP reset.

## 2026-12-14 — Greenfield reset decision (supersedes archive-only proposal)

- Owner confirms Zayan Hardware is pre-launch and contains no real user information. All old local development DB contents and uploaded files are explicitly disposable and may be deleted.
- Owner authorizes radical schema changes and retirement/deletion of obsolete SQL/migration files after dependency review. The target architecture must retain one canonical fresh-install schema that can create the complete database from zero.
- This decision applies to the local XAMPP development environment only; it is not blanket authorization for any future production/customer database.
- The earlier `docs/DATABASE_CLEAN_START.md` archive-first recommendation is superseded and must be rewritten to describe the approved local reset. No DB or filesystem operation has yet been performed.
- Active tasks: `RESET-ENV-001` and `DB-RESET-ARCH-001`. GitHub source review only; local XAMPP access remains unavailable through GitHub.

## 2026-12-14 — Clean-start environment request

- Owner requests a complete clean application starting state, including old DB information and uploaded files.
- Repository policy protects published technical history and referenced private media from physical deletion. Planned approach: verified archive of the old DB and media, new uniquely named empty schema from `database/fresh_install.sql`, and a separately provisioned empty active-media root. The old environment remains available for rollback.
- Added `docs/DATABASE_CLEAN_START.md`. No database, migration, private-media directory, local `.env`, or deployment was changed; no backups were created or verified.
- `RESET-ENV-001` is BLOCKED until the actual host, DB target, backup/restore, and storage root are verified.
## 2026-12-14 — Unified direct-publish composer in progress

- Active branch: feat/simplified-help-composer-20261214.
- The create screen is a single RTL composer with Help Request default and Knowledge Sharing, one body field, optional device and steps, multi-image preview/replace/remove, and direct publishing.
- The server derives an internal title from the body, stores optional steps in issues.steps_json, accepts free-form device text, and uses the existing transactional private-media pipeline.
- Draft save/load/sync and wizard routes are removed from the active route table; the new composer JavaScript does not use IndexedDB or autosave. Legacy draft classes, tables, historical rows and private files remain untouched pending retirement review.
- Added knowledge_share directly to the canonical fresh-install schema; the temporary managed migration 021 was removed because clean installs use the canonical schema. No database was modified.
- Feed, issue detail, and My Posts labels now recognize Knowledge Sharing. Help Request repair acceptance and reputation remain type-restricted server-side.
- Verification: node --check on a copy of the composer JS exited 0; php -l on a copy of the view and isolated copies of changed PHP methods exited 0. No full repository lint, automated tests, DB integration, browser/device testing, CI, or deployment verification has been run.
- Next: full-checkout verification and dependency audit of legacy draft classes/files; then owner review of the draft PR before merge.
## 2026-12-14 — Unified direct-publish composer in progress

- Active branch: feat/simplified-help-composer-20261214.
- The create screen is now a single RTL composer with Help Request default and Knowledge Sharing, one body field, optional device and steps, multi-image preview/replace/remove, and direct publishing.
- The server derives an internal title from the body, stores optional steps in issues.steps_json, accepts free-form device text, and uses the existing transactional private-media pipeline.
- Draft save/load/sync and wizard routes are removed from the active route table; the new composer JavaScript does not use IndexedDB or autosave. Legacy draft classes, tables, historical rows and private files remain untouched pending retirement review.
- Added knowledge_share to the fresh-install enum and a managed migration with manifest. No migration has been executed and no database was modified.
- Feed and issue display labels are updated for Knowledge Sharing. Help Request repair acceptance and reputation remain type-restricted server-side.
- Verification: no PHP/JS lint, focused automated tests, DB integration, browser/device testing, CI, or deployment verification has been run.
- Next: inspect all changed files and type-dependent flows, add regression tests, validate the managed migration on disposable MySQL/MariaDB, then open a review PR.
## 2026-11-04 — Two-stage issue creation wizard merged

- PR #5 merged into target `main`: https://github.com/zoba2012ahmed/zayan_hardware/pull/5.
- Merge commit: `f09273c84ca58def4538bde210aef945f7599559`; feature branch: `feat/issue-create-two-stage-wizard`; corrective view commit: `2c4ee2c76cbc72fb9d3a32f3a90d7275f2e1c0b2`.
- Stage 1 (`GET /issues/create`): title, written/audio details, and image/video attachments. Stage 2 (`GET /issues/create/details?draft=<uuid>`): post type, device/manufacturer, help category, tested steps, and final publish.
- Stage 2 enforces authentication, owner-scoped draft lookup, and server-side validation of Stage 1 content. Draft revision/media sync and the existing atomic publishing pipeline are reused.
- Static review found and corrected the tested-steps section being nested in the Stage 1 wrapper; it now renders within Stage 2.
- No schema or migration change. No tests, lint, browser checks, backups, database operations, migrations, Actions, or deployment were performed. Runtime/browser/mobile behavior remains unverified pending owner testing.
- Next: update the local checkout from `origin/main` and test the two-stage flow on the local site.

## 2026-11-03 — Editor toolbar merged

- PR #4 squash-merged into `main`: https://github.com/zoba2012ahmed/zayan_hardware/pull/4.
- Merge commit: `ba1ad2e91d929dad049ab0f61f50aab4f312ba6f`.
- Merged the RTL CodeMirror Markdown toolbar, line-aware editing/list behavior, generated bundle, and composer documentation.
- PR #3 closed without merging. No parallel open PR remains for this feature.
- No tests, backups, DB changes, migrations, deployment, or local filesystem operations were performed.
- The existing database configuration and data were left untouched. Local runtime and browser behavior remain unverified.
- Next: reconcile the local checkout against merged `main` while preserving uncommitted local work.

## 2026-11-03 — Editor toolbar consolidated into one draft PR

- Consolidated the CodeMirror Markdown toolbar and line-aware editor behavior in draft PR #4: https://github.com/zoba2012ahmed/zayan_hardware/pull/4.
- Active branch: `feat/post-editor-line-toolbar-20261103`; PR branch: `feat/post-editor-line-toolbar-20261103` (editor bundle implementation commit: `9f89dc300e53d33a4a2d6e71529f04e7404b6f70`); base: `main` at `bcf98d5dc8251c6daccc40f30374001752db3a1a`.
- Closed the older divergent PR #3 without merging; PR #4 is the only active PR for this feature.
- No tests or backups were run. No database, migration, deployment, or local filesystem operation was performed.
- The owner previously built the bundle and ran syntax/build checks before commit `9f89dc3`; no additional verification is claimed.
- Audio recorder/WAV trim behavior, draft system, and managed migration runner remain in the same repository baseline.
- Next: owner review of draft PR #4; merge only with explicit owner approval.

## 2026-11-03 — Post-details Markdown toolbar work in progress

- Created branch `feat/post-editor-line-toolbar-20261103` from target `main` at `bcf98d5dc8251c6daccc40f30374001752db3a1a`.
- Added RTL toolbar controls for bold, italic, heading, lists, quote, inline code, code block, and divider; active states are synchronized with the current CodeMirror line.
- Added line-aware Enter handling for bold, italic, and inline-code spans, and improved selection/cursor behavior for inline and block formatting.
- The current main audio recorder UI and WAV trim controls are preserved; no database, migration, or private-media changes were made.
- Generated bundle rebuild, syntax checks, focused regression tests, browser/mobile acceptance, and draft save/reload remain pending. No CI was triggered and no merge/deployment occurred.
- Next: build `public/js/post-details-editor.bundle.js` from `public/js/post-details-editor.entry.js`, review exact diff, and complete focused/browser acceptance before merge.

## 2026-11-03 — Managed migration runner implemented (runtime unverified)

- Added CLI-only `bin/managed-migrate.php` with `inspect`, `status`, `adopt`, and `apply`.
- Target database is selected with `--database=NAME` and is not hard-coded to `zayanhardware_db`; host/port/user/password remain in private `.env`. The runner supports MySQL 8.0+ and MariaDB 10.4+.
- Existing non-empty databases without a ledger can be adopted only after separate verified backup/restore and schema/data review, exact fingerprint confirmation, and explicit target confirmation. Adoption creates only a baseline ledger and operation-audit table.
- Forward execution is restricted to managed SQL files with JSON manifests, dependencies, pre/postcondition checks, checksums, advisory lock, increasing sequence, and failure-state/audit recording. Historical 000–020 and fresh-install SQL are excluded. Browser diagnostics remain read-only.
- Tests were not run per owner instruction. No lint or runtime verification is claimed. No DB was created, adopted, modified, or migrated; no migration SQL was executed.
- Latest implementation/doc commits are on `main`; task MIG-OPEN-001 is IN REVIEW pending owner runtime use and log review.

## 2026-11-03 — Managed migration portability task opened

- Owner requested direct work on `zoba2012ahmed/zayan_hardware:main` and explicitly asked that tests not be run for this task.
- Baseline `main` head before task documentation: `770211c2c2849b0b00e144d0e5f4ae623973a382`.
- Task MIG-OPEN-001 is active in `PLAN.md`: make the CLI migration workflow target any explicitly selected MySQL/MariaDB database and safely adopt compatible existing installations using schema evidence rather than guessed migration history.
- Current state confirmed from source/docs: admin database commands are read-only; managed runner is not implemented; historical migrations 000–019 must not be replayed as a generic queue; migration 020 requires a verified schema-at-019 target; fresh-install SQL is for a new empty database only.
- No source implementation has been changed yet. No database, ledger, local `.env`, or user data has been modified. No migration has been executed. Tests intentionally not run per owner instruction.
- Next: inspect the complete fresh-install ledger definition and all migration prerequisites, then implement the CLI runner and schema-aware adoption path. A target must still be explicitly identified and confirmed before execution; "any database" means configurable targeting, not blind SQL against unknown schemas.

## 2026-11-03 — Full project snapshot merged and verified on target main

- Working repository: `zoba2012ahmed/zayan_hardware`; upstream provenance: `abdelhamidzayansocial-wq/ZayanHardwareWebsite` commit `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e`.
- PR #1 merged successfully: https://github.com/zoba2012ahmed/zayan_hardware/pull/1. Target main merge commit: `f187904361df51cd9e9d589b1acd228b81cb63d0`.
- Final tree: 278 entries / 231 blobs. No `.env`, private uploads, logs, or private media were imported; only storage/upload `.htaccess` guards are tracked.
- PR-head checks all passed: PHP `41582709936`, Graphify `41582709881`, database matrix `41582709948`.
- Post-merge checks all passed on exact target main SHA: PHP `41582836947`, Graphify `41582836873`, database matrix `41582836974`. Matrix passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11.
- All three existing GitHub Actions workflows remain present and unchanged from upstream. No workflow was deleted or disabled.
- No local `.env`, local database, private media, or owner filesystem was accessed. No migration was applied and no deployment/browser/device acceptance is claimed.
- Target `main` is not branch-protected; no protection settings were changed.


## 2026-11-03 — Repository diff and exact-main verification

- Canonical connected repository confirmed as `abdelhamidzayansocial-wq/ZayanHardwareWebsite`; current `main` head is `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e` (PR #52). Older `zayanfordesign` references in historical handoff notes are superseded.
- Compared complete Git trees with `zoba2012ahmed/zayan_hardware`: primary has 278 tree entries / 231 blobs; comparison has 128 / 108. Every comparison blob exists in primary; no comparison-only file exists; primary has 123 unique blobs; only shared file with a different blob SHA is README.md. No source files were copied or deleted.
- Exact current main SHA passed PHP syntax/regression workflow [41577446468](https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/actions/runs/41577446468), Graphify workflow [41577446626](https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/actions/runs/41577446626), and DB integration workflow [41577446614](https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/actions/runs/41577446614). DB matrix passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11; each engine ran audio publish/metadata/rollback integration successfully.
- Reviewed `AudioWavPolicy`, its standalone test, the audio publish integration test, fresh-install schema, migration 020, managed-migration README, and migration-readiness policy. Migration 020 is correctly located in `database/migrations/` until the managed runner is ready; it is intended for a verified schema-at-019 upgrade. It was not applied to any live database.
- The standalone WAV policy test passed in an isolated local harness. It is not currently a step in the PHP workflow; tracked as CI-AUDIO-001 for a future batched PR after Actions allowance is confirmed.
- No workflow YAML was changed, no Actions rerun/dispatch was triggered, no source migration or deployment was performed, and no owner/local/live database was accessed. Browser/device acceptance remains pending.
- Verification work is documented on branch `audit/verify-main-audio-20261103`; no PR was opened pending Actions billing/allowance confirmation.

## 2026-11-02 — PR #49 merged: canonical DB defaults and project plan

- PR #49 merged into `main` as `5d1dcf841db9c1a2fd9af2415bb3d3ea98512f36`.
- The tracked application fallback, `.env.example`, fresh-install instructions, and backup/restore example now use `zayanhardware_db`; `AI_CONTEXT.md` identifies `zayanfordesign/ZayanHardwareWebsite` as canonical. `PLAN.md` with all 12 required sections is now on `main`.
- Static source review found the workflow's `zayan_fresh_install_test` is a disposable CI database name, not the application default. Historical backup naming and schema fingerprint strings remain unchanged intentionally.
- No local `.env`, database, files, or private media were accessed. No PHP/tests/Actions/local runtime checks were run. Actual local DB identity/connectivity and complete source-wide audit remain unverified.
- Audio Stage 2 source was integrated into `main` through PR #51 (`7437b190335dc4bffba3d6a542b0372a4e85dbca`) on 2026-11-03; GitHub also marks source PR #48 merged via merge commit `ee66711032ebbf3dbc1d1ee2ecab25268a41f87b`. Browser/device acceptance, audio draft conflict/pending-delete recovery, focused tests on the merged baseline, and migration-placement review remain outstanding. No database migration or deployment was performed.

## 2026-11-02 — Repository and database-name consolidation

- Owner confirmed the canonical GitHub repository is `zayanfordesign/ZayanHardwareWebsite`; the official local project folder is `/opt/lampp/htdocs/zayan_hardware`.
- Working branch: `chore/repository-db-name-consolidation`, created from `main` baseline `0d9a2f15645055d958adf583de284c97634d1eb7`.
- The branch sets `config/database.php`'s default DB name and `.env.example` to `zayanhardware_db`, and aligns fresh-install and backup/restore examples. `AI_CONTEXT.md` now names the canonical repository. `PLAN.md` is established as the project task source of truth.
- Not verified: full-tree active DB-name audit, local `.env`, actual database existence/schema, local folder inventory, private media, backups, or local checkout divergence.
- Draft PR #49 is open: https://github.com/zayanfordesign/ZayanHardwareWebsite/pull/49; latest GitHub check reports mergeable=true. No merge was attempted.
- No local directories were moved/deleted; no DB was created/renamed/migrated/written; no tests or Actions were run. This work is on an unmerged feature branch and is not deployed.

## 2026-11-02 — Line-level formatting state in the post composer

- Live Preview now hides Markdown formatting markers on both active and inactive lines; formatted text remains styled while the source markers stay invisible.
- The toolbar reflects the current line's detected style through active button state and `aria-pressed` (bold, heading, bullet, numbered list, quote, inline code, code block, divider).
- Enter starts a plain line after ordinary formatted text, heading, quote, or inline formatting. Bold/inline-code wrappers are closed before the new line when Enter is pressed inside their content.
- Enter continues bullet lists and increments numbered lists; Enter on an empty list item exits the list.
- List continuation preserves the list marker but does not carry bold/inline-code styling into the next item.
- Verification: source review only. The editor bundle still needs a local `npm run build:editor`; browser/mobile behavior and save/render round-trip are not yet verified. No GitHub Actions were triggered.
- Status: implemented on `feat/line-style-toolbar-state`; not merged or deployed.

## 2026-11-02 — Global mobile pinch-to-zoom restriction

- Added `maximum-scale=1` and `user-scalable=no` to the shared viewport declaration in `app/views/layouts/head.php`; both authenticated and guest layouts include it, covering all application pages.
- This is a browser viewport hint, not an absolute guarantee: some browsers or accessibility settings may still permit zoom. Mobile browser runtime verification is pending.
- No JavaScript gesture interception, CSS touch-action lockout, routes, database, or technical content changed.
- Implemented on `feat/disable-mobile-pinch-zoom`; not merged or deployed. GitHub Actions were not triggered.

## 2026-11-01 — Bounded admin terminal batches

- New branch: `feat/admin-terminal-batch-safe`, based on the live `main` head inspected for this task.
- The browser diagnostic console accepts at most 8 separate allowlisted commands per batch (300 characters each, 1,800 total), limits usage to 10 batches per minute, bounds combined output, and retains CSRF, active-admin revalidation, audit logging, and existing path/secret protections.
- No shell interpreter or arbitrary command execution is introduced. `sudo` and `su` are rejected by the web endpoint.
- Privileged operations are documented for direct SSH TTY sessions over Tailscale; sudo passwords never pass through the PHP app. Host SSH, Tailscale ACL, firewall, account, and sudoers configuration are unchanged.
- Added a focused source-policy test and wired it into the PHP workflow. Exact implementation commit `bf6950a395adc33849f5cff2237050e7246d9bcf` passed the PHP workflow (including the terminal policy test), Graphify, and all three disposable database engines. PR #44 was merged into `main` as `32a73406a19620d81b763920aca5b0423629283a`. Browser/mobile runtime and direct SSH/Tailscale host configuration remain unverified; deployment has not been performed.

## 2026-11-01 — Brand identity implementation and self-review

- Created isolated branch `brand/cream-green-identity` from the authoritative `main`.
- Applied the cream/ivory + workshop-green palette to shared tokens, CTAs, public/onboarding screens, post composer, issue discussion, PWA guide, browser/PWA theme metadata, and launcher artwork.
- Added `docs/BRAND_IDENTITY.md` as the canonical palette and usage guide.
- Self-review added accessible foreground variants for orange actions, higher-contrast muted text, and centralized semantic status colors. All eight layout-loaded CSS files were checked for balanced braces and the targeted legacy palette values; this is source-level verification only.
- No database, routes, technical content, or private media were changed.
- PHP/JS tests, CI, browser/mobile runtime, merge, and deployment remain pending. The branch must not be treated as the live `main` or local XAMPP state.

## 2026-11-01 — Migration readiness preflight

- PR #38 merged read-only database diagnostics into main as `fbc78e69534f97f5ace9a370af549eeb940f7064`.
- Follow-up branch `feat/migration-readiness-preflight` adds read-only `db preflight`, which detects duplicate historical sequence prefixes and reports whether the selected database has a migration ledger or an unknown existing baseline.
- Historical migration files are not a safe execution queue: two files share prefix 002, and the consolidated fresh-install SQL is only for an empty database.
- No migration runner or SQL execution has been enabled. Existing-database adoption still requires a verified backup/restore, schema comparison, and explicit baseline approval.
- Verification for the follow-up branch is pending; no owner database or private media was changed.

## 2026-11-01 — Admin database diagnostics feature branch

- Added read-only `db status`, `db tables`, and `db migration <filename.sql>` commands to the admin diagnostic console on `feat/admin-database-migration-diagnostics`.
- Applied migration state is reported as UNKNOWN when no supported ledger exists; no SQL execution or migration application is provided.
- Source review only so far; PHP/CI/browser/runtime checks are pending. No database was modified.
- See [Admin database diagnostics](ADMIN_DATABASE_DIAGNOSTICS.md).

# Zayan Hardware — Current Project State

> **Last updated:** 2026-11-01. Always recheck live GitHub refs, local checkout, database, and deployment before acting.

## 1. Current goal and delivery plan

The owner approved completing the stabilization program, integrating the accumulated feature work, and consolidating development on one authoritative `main` branch.

- **Phase 1 — Foundation and operations:** automated CI passed and the release baseline was merged into `main`. Owner-machine database and private-media acceptance remain pending.
- **Phase 2 — Security and Graphify:** automated security baseline passed and was merged into `main`. The broader manual security review remains open.
- **Phase 3 — UI, PWA, cross-device acceptance:** not started; browser/mobile acceptance and final readiness remain future work.

The full scope and acceptance criteria are in [COMPLETION_PLAN.md](COMPLETION_PLAN.md). A merge into `main` is a development baseline, not a deployment or production-readiness claim.

## 2. GitHub and release state

- PR [#17](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/pull/17) merged into `main` on 2026-10-31. Merge commit: `94ad4e077de6d0698ca1f2dad138a9fa9ada62cf`.
- PR [#18](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/pull/18) merged into `main` on 2026-10-31. Merge commit: `dadddde53f394a0fe353b575ec13dbeb85749f6e`.
- PR [#19](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/pull/19) merged into `main` on 2026-10-31. Merge commit: `bf871bba8de078588a0d17778ed4520199188f96` (skill-test input and answer-exposure hardening).
- Superseded PRs #13, #14, and #15 were closed after reviewing their changes; a live GitHub search currently reports no open pull requests or open issues. A fresh branch search on 2026-11-01 returned 26 branch refs, including `main` and `brand/cream-green-identity`; therefore, the earlier branch-cleanup completion statement is not currently accurate. Do not delete historical refs without reviewing their contents and confirming the intended cleanup scope.
- **Authoritative development branch:** `main`. The Phase 2 code-integration merge commit is `dadddde53f394a0fe353b575ec13dbeb85749f6e`; subsequent commits on `main` are documentation updates. Current exact-head CI on `53d24bb038b656c05d7c0aaea4fb460b1cb15ed5`: PHP [41240801476](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41240801476), Graphify [41240801444](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41240801444), and database matrix [41240801466](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41240801466) all passed. Resolve the live `main` head before new work.
- The merged work includes the accumulated product features, Phase 1 reliability work, and the Phase 2 session/CSRF/object-authorization baseline. It has not been deployed.
- `main` remains the authoritative development branch. The live branch search currently shows 26 refs in total; `brand/cream-green-identity` is the isolated brand-work branch, while the other refs require individual review before any cleanup. Future feature work should branch from the latest `main`.
- The owner's local Kali checkout remains on `local/audit-update-20261031` at `46960cf9efb33b2b0affa503d5e832725bdba4b4`, with modified and untracked files. It is not synchronized with `main`. Preserve those files; do not run the updater, reset, clean, or pull until a safe local reconciliation plan is prepared.
- No merge above is evidence of deployment, live database migration, or production acceptance.

## 3. Product boundaries and data preservation

Zayan Hardware is an Arabic-first, RTL technical community for mobile-phone hardware repair, board-level diagnosis, measurements, schematics, and repair outcomes.

- Keep the existing PHP MVC architecture: Core → Controllers → Services / Models → Views.
- Do not add CRM/customer-management or mobile software-repair scope without owner approval.
- Never physically delete technical posts, replies, diagnostic updates, repair results, schematics, attachments, edit history, reputation, or approved help knowledge as part of normal account/content operations.
- Preserve stable technical attribution and user IDs. Account retention must follow the documented anonymization/preservation policy, not physical user deletion.
- Destructive database/filesystem operations require explicit approval, a verified backup, and a rollback plan.

## 4. Phase 1 — current checklist

| Work item | Current evidence | Status |
|---|---|---|
| Single-file fresh install | `database/fresh_install.sql` passed the complete fresh-install and integration suite on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11. | CI verified on exact `main` head `53d24bb`; run [41240801466](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41240801466) |
| MySQL/MariaDB matrix | All 3 matrix jobs completed successfully, including the complete integration suite | CI verified |
| Core content write/media recovery | Issue/reply media writes, draft publish outcomes, symlink containment, personal-help media, authorization and reply tombstones passed | CI verified on all 3 engines |
| Public/private route and upload checks | Public/private route policy, image upload policy and PHP/JS syntax suites passed | CI verified |
| Exception log redaction | Authorization/Cookie/Bearer/query/session-ID redaction, four log channels, JSON validity, and retention regression passed | CI verified |
| Access/security/audit channels | Real HTTP request/shutdown logging passed; Apache `daemon` successfully created log files locally and new files inherited `other::---` | CI and local ACL verified |
| Disposable backup/restore comparison | Backup → gzip/checksum → restore into a new schema → compare tables/views/columns/indexes/FKs/checks/triggers/routines/events/row counts passed on all 3 engines | CI verified |
| Owner's full database backup/restore comparison | No full backup archive was found in the project-directory inventory; external backup locations were not inspected | Pending; requires locating a real backup and restoring only to a separate test database |
| Private-media backup and sample restore | No private-media archive was found in the project-directory inventory; external backup locations were not inspected | Pending; requires a separate archive and isolated sample restore |
| Pending storage recovery reconciliation | Durable records exist; a read-only/manual triage runbook is now documented; no general automatic worker exists | Procedure documented; reconciliation pending |
| Read-only schema comparator | CLI check plus full schema-object and row-count comparison during restore passed on all 3 engines | CI verified |
| Phase 1 release-candidate CI verification | PHP, Graphify, and 3-engine database workflows all passed on `4bf013f81fc71bc32f8b221fefc1c778d00419d8` | All CI gates passed; local backup/media acceptance pending |

## 5. Existing technical documentation

- [Architecture and dependency map](architecture-code-map.md)
- [Single-file fresh database installation](../database/FRESH_INSTALL.md) · [SQL schema](../database/fresh_install.sql)
- [Database backup, restore, and comparison runbook](DATABASE_BACKUP_RESTORE.md)
- [Storage recovery triage](STORAGE_RECOVERY_RUNBOOK.md)
- [Content system implementation](content-system-implementation.md)
- [Content migrations](content-system-migrations.md)
- [Security hardening](security-hardening.md)
- [Account retention](account-retention.md)
- [Post composer and drafts](post-composer-and-drafts.md)
- [Profiles and personal help](profiles-personal-help.md)
- [Graphify guide](graphify.md)
- [System rebuild audit snapshot](system-rebuild-audit.md)

Documentation is a map, not proof. Inspect the actual code and live database state relevant to the change.

## 6. Verification boundaries and local work

- Phase 1 automated verification passed on the release candidate before its merge into `main`; Phase 2 added migration 019 and passed the same MySQL/MariaDB integration matrix.
- CI backup/restore tests use disposable databases. They do not prove that the owner's own backup archive exists or can be restored.
- The project-directory inventory did not identify a full database backup or private-media archive. Their presence in another disk, backup service, or external directory remains unknown.
- No owner database restore, live migration, or private-media restore has been performed as part of this work. Never restore into the source database.
- Apache log directory ACL and inheritance were verified locally: `daemon` can create files and newly created files inherit `other::---`.
- Local Git changes and dated environment notes are recorded in [AI_CONTEXT.md](../AI_CONTEXT.md); recheck before acting.

## 7. Latest Phase 1 implementation checkpoint

The Phase 1 release candidate passed all workflows on head `4bf013f81fc71bc32f8b221fefc1c778d00419d8`:
- [PHP syntax/security workflow](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238247509) — passed.
- [Graphify workflow](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238247478) — passed.
- [Database integration matrix](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238247686) — passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11.

The gate covered PHP/JS syntax, CLI boot, public-route and CSRF policy, rate limiting, draft rollback, upload policy, HTTP access logging, exception redaction, Graphify determinism, clean migrations 000–018, content/media recovery integration, and disposable backup → gzip/checksum → restore → schema-object/row-count comparison.

Graphify snapshot: 151 files, 72 routes, 168 SQL query fragments, 15 JavaScript API call sites (10 statically linked; 5 dynamic/unresolved), 698 nodes, and 1,637 edges. See [Graphify guide](graphify.md).

Owner database backup restore and private-media sample restore remain pending. The Apache log ACL was subsequently verified locally; no live database or private-media tree was modified.

## 8. Phase 2 — current security work

**Merged development baseline:** PR #18, merge commit `dadddde53f394a0fe353b575ec13dbeb85749f6e`.  
**Exact tested Phase 2 head:** `c23dde25f2bee53068c85e775ca56fa93f52e0a9`.

Implemented and CI-verified:
- Generic login errors for invalid credentials and suspended accounts; blocked-account attempts consume the same IP/identifier rate-limit buckets.
- Migration 019 adds `users.auth_version`; password reset, account status/reactivation, role changes, deletion requests, and final identity anonymization revoke older sessions.
- Login/session version binding and conditional password rehash prevent stale sessions and old-password login races.
- Automated CSRF policy scans all 49 declared POST routes and enforces the public POST allow-list (`/login`, `/register`).
- Admin updater route uses CSRF, per-user rate limiting, active-admin revalidation, fixed command arguments, audit events, and a shared lifecycle lock.
- Object-level regression tests reject cross-user technical-post/reply/diagnostic writes, unauthorized acceptance on another member's help request, and nonparticipant access/writes to private-help requests and attachments.
- Graphify and JavaScript API route documentation were updated.

**Exact-head CI:**
- [PHP syntax/security](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238382181) — passed.
- [Graphify](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238382162) — passed.
- [Database integration](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238382193) — passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11, including migration 019.

**Additional merged security follow-up:** PR #19 merged into `main` as `bf871bba8de078588a0d17778ed4520199188f96`. Exact tested head `d58282608187d5cbd5af59c66c332b2a7394b20e` passed [database integration](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41239306049), [PHP syntax](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41239306080), and [Graphify](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41239306068). Skill-test authoring/input bounds, inactive-domain checks, public answer redaction, and bounded attempt-history persistence are now covered by a disposable-DB integration test.

**Still open:** exhaustive object-level authorization review across every route/state transition; broader application-wide SQL/input-validation and output-encoding review (skill-test-specific validation is implemented); remaining upload/private-file edge cases; storage-recovery reconciliation and notification retry behavior; host-level updater/sudoers review. The CSRF static test is not proof of exhaustive authorization.

Account anonymization has no approved CLI entry point or cron worker. A 30-day deadline does not mean automatic anonymization. Do not recreate the removed CLI or schedule it without separate review and explicit approval.

Phase 2's automated baseline is merged; the broader manual security review is not marked complete.

## 9. Local runtime findings (2026-10-31)

The owner verified the following on Kali/XAMPP:
- Apache workers run as `daemon`.
- The `storage/logs` access/default ACL was tightened to remove `other` access while retaining `daemon` write access. Two real create-file tests as `daemon` succeeded; new files inherited `other::---`.
- The daemon sudo policy permits only `/usr/bin/bash /home/a/bin/zayan-hardware-update.sh` as user `a`. The external script is mode `0700`, owned by `a:a`, and requires a clean `main` worktree.
- The local checkout remains on `local/audit-update-20261031` with a modified `.htaccess` and untracked `.htaccess.before-rewrite-fix`, `composer.lock`, Python cache directories, `update.sh`, and `zayan_hardware_audit.sql`. Do not run the updater, pull, reset, clean, or switch branches until these files are preserved and reconciled.
- The local project-directory backup inventory found no full database or private-media backup archive. Do not improvise a restore or use the live database as a target.

**Verified:** Apache log confidentiality and write access. **Not verified:** owner database restore, private-media restore, host updater execution, or hosted deployment.

## 10. Working rules for all three phases

1. Follow the relevant scope and pass criteria in [COMPLETION_PLAN.md](COMPLETION_PLAN.md); do not broaden each phase into an unbounded audit.
2. Inspect branch, commit, and `git status` before editing. Preserve modified and untracked local files.
3. Use disposable synthetic databases for CI and isolate any restore test in a newly named database.
4. Run focused regression tests for every fix, then the broader phase gate.
5. Update [UPDATES.md](../UPDATES.md), this file, and the relevant feature/runbook/architecture documents with verified facts.
6. At the end of each phase, report passed checks, failed checks, blocked local checks, changed files, and the next phase.

Do not mark a phase complete while its acceptance criteria remain unverified.


## 2026-10-31 — Object-level authorization regression expansion

- Extended `tests/php/issue-authorization-integration.php` to reject cross-user edits and soft-deletes of technical posts, edits/deletes of another author's replies, unauthorized diagnostic creation/edit/delete, and accepting a solution on another member's help request. Existing moderator/admin result-review and self-vote protections remain covered.
- Extended `tests/php/help-request-media-integration.php` to verify requester/helper access to private request and attachment metadata, reject a nonparticipant, and reject a nonparticipant attachment write.
- These are focused model/service integration cases, not a claim that every POST route has exhaustive end-to-end authorization coverage. The remaining route-by-route authorization review stays open until all handlers and state transitions are reconciled.


## Composer interaction refinement — 2026-12-21
- The first optional repair-step row is rendered automatically beneath the fault description inside the same cream-colored editor surface; the separate add-step button is removed.
- The final step row shows a plus action to append the next row, while earlier rows show delete actions. Existing ordered `steps[]` submission, 30-row cap, and 2,000-character limit remain.
- The image picker is a larger square plus tile positioned immediately below the «الصور» heading.
- Source-level verification is pending; browser/mobile runtime and upload persistence remain unverified.

- Step sequencing guard: the plus action and Enter cannot append another repair step while any existing step is blank/whitespace-only; the first empty field is focused and displays a validation message.


### Composer refinement — name, gallery shortcut and step character counts (2026-12-21)
- Kept «الاسم» in its own section above «العطل»; it is not embedded in the fault editor.
- In the regular composer, moved the image picker to a compact gallery icon beside the description character counter. The separate «طاولتي» workshop flow keeps its own plus image picker.
- Added a live `current / 2000` character counter to every numbered repair-step input; it updates as the user types. The 2,000-character input limit remains enforced, and adding a new step still requires the current steps to contain text.
- Source-level checks and JavaScript syntax verification passed; browser/mobile rendering and real upload persistence remain unverified.


### Composer header and publish action refinement (2026-12-21)
- Removed the visible «الرجوع للمنشورات» text and retained a compact icon-only exit link with an accessible Arabic label and title. The icon is an outward/open-exit arrow.
- Moved the «إنشاء منشور» heading to the first position at the top of the composer header.
- Simplified the regular publish button label to «نشر» and paired it with a send/publish icon. The workshop-specific «حفظ في طاولتي» action remains unchanged; JavaScript updates the label span without removing the icon.
- Source assertions and JavaScript syntax verification passed; visual browser/mobile acceptance remains pending.


## Composer layout consolidation — 2026-12-21
- The active composer branch combines the optional device/part name and fault description in one main field directly under the post-type selector, with one section marker. The attachments grid remains immediately below this main field.
- The top-right exit control uses a plain arrow rather than an external-link/open-exit symbol.
- Focused source verification passed (12/12 assertions plus JavaScript syntax compilation). Local browser/mobile acceptance and actual upload persistence are not verified.


## 2026-12-27 — Content-write rollback test isolation

A read-only diagnostic of the disposable local database `zayan_fresh_install_test` found one pre-existing pending `commit_outcome_unknown` recovery task (ID 2, aggregate issue 11). The ContentWrite integration test previously asserted that the entire table contained zero pending ambiguous-commit tasks after a confirmed rollback. That global assertion incorrectly failed in the presence of historical recovery data.

The test now captures the pending-task count before the injected confirmed-rollback scenario and asserts that the count is unchanged afterward. Existing recovery records are intentionally preserved. The updated test still requires local execution; no test pass or runtime fix is claimed yet.


## 2026-12-27 — ContentWrite reputation fixture isolation

A read-only diagnostic found 71 accumulated reputation events for the shared integration admin user (70 positive test fixture events and one violation event), yielding a 6.50 score. The integration test incorrectly reused that account while asserting a zero-star baseline. The test now creates a uniquely named synthetic owner for each run and uses its new ID, preserving existing admin reputation history. Runtime verification remains pending.


### ContentWrite runtime verification — 2026-12-27

The owner executed `php -l tests/php/content-write-integration.php` successfully and ran the test against `zayan_fresh_install_test`. Result: `Content-write integration passed: atomic writes, private media recovery, workshop publishing and likes.`, exit code 0. The test emits non-blocking logger write warnings; logger filesystem access remains separate technical debt. The test's per-run synthetic owner username was shortened to comply with `users.username VARCHAR(20)`.


### Focused verification batch — 2026-12-27

Owner runtime results: 13/13 focused integration and policy tests passed with exit code 0. Coverage included issue authorization, reply tombstones, device catalog, help-request media, auth session version, admin roster, rate limiter, upload policy, logging redaction/access, POST CSRF policy (45 routes), and public router policy. Help-request media emitted non-blocking logger write warnings. Account-retention integration remains unrun pending safety review. GitHub Actions were not triggered.


### Account-retention integration safety review — 2026-12-27

Static review of `tests/php/account-retention-integration.php` found a P0 test-isolation risk. The test has no explicit disposable database guard, performs schema-changing DDL/fallback object creation, and calls the global retention worker with a broad limit. `AccountRetentionService::run(true, 100)` selects all due pending deletion requests in the connected database, not only the test fixture. This could anonymize unrelated due accounts if the test is run against a database containing them. The test also leaves fixture rows and uses fixed draft/media UUIDs that conflict on reruns.

The test was not executed; no database, schema, or filesystem changes were made. Keep account-retention execution disabled. Remediation is tracked in `ACCOUNT-RETENTION-TEST-SAFETY-001`; no CLI worker or cron is approved.


### Account-retention integration isolation update — 2026-12-27

The account-retention test and service now include source-level safety changes: CLI/DB-name/loopback/port/actual-database guards, read-only schema preflight instead of fallback ALTER/CREATE TABLE/CHECK DDL, and an optional request-ID allow-list on the service. Every integration test worker call is scoped to its own fixture ID; a separate due request is asserted untouched. Fixture usernames/emails/phones and UUIDs are unique; the temporary rollback trigger is uniquely named; existing admin roles are restored and the rollback sentinel is cancelled.

Static source-contract checks passed. PHP lint and owner-side execution against `zayan_fresh_install_test` are still pending. The test has not been run. Synthetic database fixtures persist in the disposable test database; never run this test against `zayanhardware_db`, shared, or production data. No CLI worker or cron is approved.
