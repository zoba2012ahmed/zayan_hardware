## 2026-12-27 — Account-retention integration safety remediation

- Branch: `fix/account-retention-test-safety-20261227`; draft PR #36 is stacked on PR #35 and is not merged.
- `tests/php/account-retention-integration.php` now requires CLI + explicit `DB_NAME=zayan_fresh_install_test`, then verifies configured DB name, loopback host, port 3306, and `SELECT DATABASE()`.
- Removed test fallback ALTER/CREATE TABLE/CHECK DDL; schema preflight is read-only. A uniquely named temporary trigger is retained for the injected rollback scenario and dropped in `finally`.
- `AccountRetentionService::run()` accepts an optional positive-integer request-ID allow-list. Default null behavior remains the normal all-due worker behavior; test calls all pass explicit fixture IDs and verify an unrelated due request remains pending.
- Fixture usernames/emails/phones and draft/media UUIDs are unique; admin roles are restored and rollback sentinel requests are cancelled. Synthetic fixture rows persist in the disposable test DB.
- Static source-contract review passed. PHP lint and owner-side integration runtime are pending; the test has not been executed.
- Do not run against `zayanhardware_db` or shared/production data. No CLI worker or cron is approved.

## 2026-12-27 — Canonical issue content-type guard
- Dedicated fix branch: `fix/issue-content-type-validation-20261227`, based on `feat/post-details-full-experience-20261226`.
- `Issue::create()` now explicitly permits only `help_request`, `knowledge_share`, and `work_showcase`; unsupported values throw `DomainException('invalid_content_type')` before SQL.
- Authorization and reply-tombstone fixtures now create `knowledge_share` posts. The authorization test also checks rejection of the obsolete `technical_post` value.
- Schema unchanged. PHP lint and disposable DB integration still require local verification; Actions were not triggered. Draft PR #35 targets `feat/post-details-full-experience-20261226`: https://github.com/zoba2012ahmed/zayan_hardware/pull/35; it is not merged.

## 2026-12-27 — Post-details view parse correction
- Owner's local syntax sweep found a PHP parse error in `app/views/issues/show.php` at line 196: a duplicated orphaned reply-card fragment remained after the discussion-feed loop.
- Removed the duplicate. `reply-card.php` remains the single renderer for reply cards and nested reply controls; the standalone top-level comment composer remains in `show.php`.
- Commit: `ae5296909fc633ef625c6a0303ad77faba276636` on `feat/post-details-full-experience-20261226`, draft PR #34. Post-fix PHP lint and browser/runtime verification are pending.
- Owner-side checks before this correction: CLI boot PASS, public routes PASS, POST CSRF policy PASS (45 routes; 2 allow-listed); database updater dry-run PASS with no pending updates and forward-schema policy 16/16 PASS.

## 2026-12-27 — Post-details local database schema drift

- The active post-details branch now includes a forward SQL update for the branch-introduced view count, pinned reply, owner outcome field, follower/bookmark/status-history/outcome-history schema.
- `bin/db-update.php` preflights missing and unexpected canonical tables/triggers against pending updates before applying DDL; backups and checksum ledger remain required.
- The owner's local database is not accessible through GitHub. No local DB or .env was read, and no migration was executed. Use the documented feature-branch dry-run/apply commands only after confirming local `DB_NAME=zayanhardware_db` and XAMPP identity.

## 2026-12-26 — Post details full-workspace extension

- Active branch: `feat/post-details-full-experience-20261226`, based on PR #33 head `e952a7a3b5706b51225c256f0a7de38cb856149e`; draft PR #34; not merged/deployed.
- Added a responsive details sidebar, copyable Post ID, owner-only mutable per-comment outcome badges, member-visible issue status history, owner reopen behavior that preserves the accepted-answer reference, numbered top-level comments, agreed sort modes/search, comment/reply likes with author-only liker names, owner/admin comment pinning, post likes/bookmarks/follow, aggregate view counts, follower notifications, bounded AJAX infinite-scroll discussion pages, and 10-second live polling for comments/status/counters with a non-intrusive new-content indicator.
- Added `issue_replies.owner_outcome` and `issue_status_history` to the canonical fresh-install schema. No local/live database was accessed or changed.
- 35/35 focused source-contract assertions passed. PHP/JS lint, DB integration, browser/mobile runtime and XAMPP acceptance are not verified. Actions were not triggered because live billing allowance/spending budget were not verified.
- Remaining scope is tracked in POST-DETAILS-FULL-001 in PLAN.md: internal community share delivery (no general chat/conversation routes exist yet), deleted-comment appeal/restoration within 3 days, mention autocomplete, and richer media-primary/gallery/lightbox behavior. Do not describe the whole feature as complete.



## Shared site-header separation
- The shared .app-header uses one subtle neutral bottom edge and soft black shadow from public/css/components.css on all authenticated pages, including the create-post page. There is no composer-only header override.


## Composer desktop layout refinement
- The create-post page uses a centered 50vw desktop width capped at 54rem, with full-width mobile behavior and extra top spacing below the shared header.
- The publish icon uses --color-primary to match the gallery add icon; the button surface remains soft orange.


## Responsive composer and publish action
- Composer width is fluid and centered with a 56rem maximum; it should not be constrained to 50vw on medium desktop/tablet widths.
- The publish action is a compact content-width green button. Its surface, border, text and send icon share one consistent treatment; do not make it full width on mobile.
- Desktop/tablet/mobile browser acceptance is still required; source checks alone do not establish runtime layout correctness.

## Post details and discussion closure (2026-12-23)
- Post detail page is app/views/issues/show.php; owner edit page is app/views/issues/edit.php. The top menu is role-aware: owners see edit/close/delete; non-owners see copy-link/report only.
- The separate diagnostic update timeline and legacy close/confirm/reopen UI/routes were removed. Keep legacy schema/model records intact for backward compatibility.
- Accepting a comment sets issues.accepted_reply_id and issues.status=resolved immediately. Manual close uses issue_results.was_repaired/final_cause and sets resolved or closed_unresolved.
- Comment creation stays available after resolution/archive; Issue::addReply only blocks soft-deleted posts. Each comment/comment edit is limited to one attachment; ContentEditorService validates MIME, extension and 8 MiB maximum.
- @username references are rendered as safe links using existing users.username; there is no mention table. Reports reuse security_audit_logs.details_json; no schema migration is needed.
- PHP/JS/DB runtime verification remains pending; Actions were not triggered because the repo's quota/spending policy requires an owner billing check.
