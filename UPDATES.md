### 2026-12-27 — Harden account-retention integration isolation

- **Type:** Security / Test isolation
- **Changes:** Added a strict CLI and `DB_NAME=zayan_fresh_install_test` guard; verified configured loopback host/port and actual connected database identity; replaced schema-changing fallback setup with read-only schema preflight.
- **Worker isolation:** `AccountRetentionService::run()` now accepts an optional request-ID allow-list. Existing default behavior is unchanged; the integration test supplies only its own request IDs and checks that a separate due request remains untouched.
- **Fixture safety:** Unique usernames/emails/phones/draft UUIDs/media UUIDs and trigger name; admin role restoration and rollback-sentinel cancellation are protected.
- **Verification:** Static source-contract review passed. PHP lint and owner-side integration execution remain pending. No DB test was run; no local database/filesystem was accessed. Actions not triggered.
- **Tracking:** `ACCOUNT-RETENTION-TEST-SAFETY-001`; draft PR #36: https://github.com/zoba2012ahmed/zayan_hardware/pull/36.
- **Operational boundary:** No account-retention CLI worker or cron is approved. Never run against `zayanhardware_db` or shared/production data.

### 2026-12-27 — Account-retention integration safety review

- **Type:** Security / Test isolation review
- **Finding:** Static review found that `tests/php/account-retention-integration.php` has no explicit disposable DB-name guard, adds columns/tables/constraints through DDL, and calls `AccountRetentionService::run(true, 100)` without limiting execution to its own fixture request IDs.
- **Impact:** The service selects every due pending deletion request in the connected database. Running the current test could anonymize unrelated due accounts. The test also leaves database fixtures behind and uses fixed draft/media UUIDs that collide on rerun.
- **Decision:** Test remains unrun and blocked. No DB/schema/filesystem changes were made. No account-retention worker, CLI entry point, or cron is approved.
- **Tracking:** `ACCOUNT-RETENTION-TEST-SAFETY-001` and `ACCOUNT-RETENTION-TEST-UNSAFE-001` in `PLAN.md`; branch `fix/account-retention-test-safety-20261227`.
- **Next:** Add a strict disposable DB guard, scope worker execution to test-owned request IDs, remove schema-mutating fallbacks, and make fixtures repeatable/cleanable before considering runtime verification.

## 2026-12-27 — Validate canonical issue content types before insert
- Updated the authorization and reply-tombstone integration fixtures from the obsolete `technical_post` value to the schema-supported `knowledge_share` value.
- Added an allow-list guard to `Issue::create()` for `help_request`, `knowledge_share`, and `work_showcase`; unsupported values now raise `DomainException('invalid_content_type')` before SQL execution.
- Added a negative integration assertion proving that the obsolete type is rejected at the model boundary.
- No database schema, route, or existing data was changed.
- Verification: implementation committed to a dedicated fix branch; PHP lint and disposable-database integration have not yet run on the owner's XAMPP environment. GitHub Actions were not triggered under the repository's Actions budget policy. Draft PR #35 targets `feat/post-details-full-experience-20261226` and remains unmerged: https://github.com/zoba2012ahmed/zayan_hardware/pull/35.

## 2026-12-27 — Fix PHP parse error in post details discussion
- Removed the orphaned duplicate nested-reply form and unmatched PHP closing directives from `app/views/issues/show.php`. Reply cards continue to render through the existing `reply-card.php` partial, which remains the single owner of per-reply actions and nested-reply forms.
- Preserved the top-level comment composer and discussion feed controls.
- Owner's pre-fix PHP syntax sweep pinpointed `unexpected token "endif"` at line 196. The CLI boot, public router policy and POST CSRF policy tests passed before the source correction (CSRF policy: 45 routes checked; 2 public POST routes allow-listed).
- Source correction committed as `ae5296909fc633ef625c6a0303ad77faba276636` on `feat/post-details-full-experience-20261226`, within draft PR #34. Post-fix PHP lint and local browser acceptance remain pending; no GitHub Actions workflow was triggered.

## 2026-12-27 — Repair forward database upgrade for post-details schema
- Added `database/updates/20261227_000000_post_details_engagement_schema.sql` to add the missing aggregate view/pinned-reply fields, per-reply outcome field, restore the missing canonical `issue_likes` table, and create the four post-details tables without deleting or rewriting existing rows.
- Updated `bin/db-update.php` so older non-empty schemas can proceed only when every missing canonical table/trigger is explicitly created by a pending forward update; unexpected objects or uncovered missing objects stop before DDL. Existing databases are never replayed from `fresh_install.sql`.
- The updater retains its private mysqldump-before-each-update and checksum ledger behavior.
- The owner's local database has 36 tables versus the 37-table base schema; `issue_likes` is missing. Both initial updater attempts stopped at the stale baseline check. The non-dry-run attempt can have created only the empty `schema_update_log` ledger before that check; no forward SQL ran. Updated the baseline to check only required parent tables and made the pending migration recreate `issue_likes` from the canonical definition.
- Verification: 16/16 focused source-contract assertions passed. Added a 16-check PHP regression script at `tests/php/database-update-forward-schema-policy.php`; it has not yet been executed. PHP lint, disposable MySQL/MariaDB migration, retry dry-run/apply, and browser/runtime acceptance remain unverified.

## 2026-12-27 — Preserve comment outcome changes in an owner-only audit trail
- Added the append-only `issue_reply_outcome_history` table to the canonical fresh-install schema, recording issue, comment, acting post owner, previous outcome, new outcome and timestamp.
- The owner-only outcome mutation locks the comment, writes the audit event and updates the current badge in one transaction. Repeating the same value creates no duplicate event.
- Added an owner-only «سجل تغييرات التقييم» disclosure under each comment's outcome controls; other members cannot retrieve the history through the model query.
- Extended disposable database integration assertions for initial assignment, changing a result, clearing it, actor attribution and no-op deduplication.
- Verification not yet run: PHP lint, JavaScript syntax, disposable MySQL/MariaDB integration and browser/mobile runtime. The schema change is fresh-install-only; do not run the full schema against an existing database.

## 2026-12-26 — Post details full-workspace foundation

- Created the dedicated stacked branch `feat/post-details-full-experience-20261226` from the open post-details PR #33 head; no existing branch or local workspace was overwritten.
- Converted the compact details view into a responsive main-column/sidebar workspace. On narrower screens the sidebar moves below the discussion; the narrow-phone layout becomes one column.
- Standardized visible post states to «نشط»، «قيد المتابعة»، «تم الحل»، and «مغلق»; added a copyable Post ID with clipboard fallback and visible confirmation.
- Added owner-only mutable per-comment outcome badges (نجح / لم ينجح / خطأ أو غير متعلق), independent of the single accepted/best-answer reference. Server-side model locking and ownership validation protect the write.
- Added the canonical fresh-install table `issue_status_history`; accepted-answer and manual closure transitions now record old/new status, actor, timestamp and reason. The owner can reopen a resolved post as «قيد المتابعة» without clearing the accepted-answer reference.
- Added focused integration assertions for owner-only outcome changes, outcome editing, accepted-answer retention after reopen, status-history persistence, comment search, and best-answer-first sorting.
- Added independent numbering for top-level comments, four agreed sort modes, search by comment/reply text or member name/username, and an invariant that pinned comments and the accepted answer remain at the top under every sort.
- Added Like/unlike for comments and replies using the existing unique reply_votes relation; the current member's state and count are shown, while liker names are queried only for the author of that comment/reply.
- Added a single pinned-reply reference. The post owner may pin any reply; moderators/admins may pin an administrative member's reply. Pinning replaces the previous pin, and the owner/admin can unpin.
- Added post likes, bookmarks, and independent follow/unfollow state with CSRF/rate-limited routes. Authors are automatically followers; followers are included in participant notifications for new comments, replies, and status changes.
- Added bounded 20-item AJAX discussion pages with a shared server-rendered reply partial, IntersectionObserver loading near the list end, manual fallback, stable offsets, deduplication, and continuous top-level comment numbering.
- Added 10-second polling for new comments/replies and issue status, a non-intrusive new-content indicator that does not move the reader automatically, and live refresh of view/like/comment/reply counters. Polling pauses while the browser tab is hidden.
- Added aggregate-only view counts and post engagement counters for likes, root comments, and replies. No view identities are stored. Added post action controls for like, comment, copy-link share, bookmark and follow.
- Verification: 35/35 focused source-contract assertions passed. The PHP integration test additions, PHP lint, JavaScript syntax, disposable database matrix, browser/mobile runtime and local XAMPP behavior have not been run. The repository's Actions quota/billing policy was read; no workflow was triggered because live billing allowance and spending budget were not verified.
- Database: only `database/fresh_install.sql` was changed; no database was accessed or modified. Existing databases must not receive the full fresh-install schema.
- Status: implementation is partial and remains IN PROGRESS; remaining scope includes internal community share delivery (the repository has no general messaging/conversation routes), the 3-day deleted-comment appeal and restoration workflow, mention autocomplete, richer media-primary/gallery/lightbox behavior, and remaining sidebar polish.
- Branch: `feat/post-details-full-experience-20261226`; draft stacked PR #34 https://github.com/zoba2012ahmed/zayan_hardware/pull/34 targeting PR #33's branch; not merged.

## 2026-12-23 — Compact post details, owner actions and persistent comments
- Replaced the separate diagnostic timeline and add/edit/delete diagnostic forms with one compact post card and a numbered «الفحوصات» list; removed the redundant post-result summary UI and old confirmation/reopen endpoints.
- Added a compact RTL top bar and post-title menu. Owners receive edit, manual close and delete actions; non-owners receive copy-link and report only. Mutations remain CSRF-protected and ownership is enforced in controller/model writes.
- Added a dedicated owner edit page for post text and numbered checks, persisting checks in the existing issues.steps_json column.
- Accepting a comment now immediately sets issues.status to resolved and pins the accepted comment. Manual «نجح الإصلاح» / «فشل الإصلاح» requires non-empty text and stores the exact solution/reason in issue_results before setting resolved / closed_unresolved.
- Kept the comment composer available for authenticated members after resolved or archived states. Comment and comment-edit endpoints enforce a single attachment; server validation checks detected MIME, matching filename extension and the existing 8 MiB cap. Plain @username references render as escaped profile links.
- Visitor reports are stored in the existing security_audit_logs table as issue_reported JSON details. No new tables/columns or SQL migration were required.
- Verification: 28/28 focused source assertions and a final 14/14 follow-up source pass passed. On commit 344b42f, GitHub Actions PHP syntax passed (run 51341094534), Graphify passed (run 51341094403), and database integration passed across MySQL 8.0, MariaDB 10.4.32 and MariaDB 10.11 (run 51341094411). The database failure was a stale assertion that contradicted always-open discussions; it was updated to verify a persisted follow-up reply after resolution. Browser/mobile interaction and actual upload persistence remain pending.
- Branch: feat/post-discussion-closure-20261223; draft PR #33 opened against the composer feature branch; not merged or deployed.

## 2026-12-21 — Responsive composer and single-tone compact publish button
- Changed the publish action to one consistent green treatment: button surface, border, label and icon now share the same semantic color family with white foreground contrast.
- Removed the full-width mobile button rule; the publish button now sizes to its label and icon on desktop, tablet and mobile.
- Replaced the narrow 50vw desktop composer with a centered fluid layout capped at 56rem, preserving available width on tablets and safe padding on narrow phones.
- Kept the composer form, type selector, fields, steps and media grid inside the responsive width without changing upload or publishing behavior.
- Verification: focused source assertions and CSS brace-balance are being run; browser visual acceptance across desktop/tablet/mobile remains pending.
- Branch: feat/post-composer-reference-layout-20261221; no PR created, not merged or deployed.

## 2026-12-21 — Composer desktop width, publish icon and header spacing
- Matched the publish icon stroke to the gallery add icon's workshop-green semantic color while preserving the soft-orange publish button.
- Constrained the create-post page to approximately half the viewport on desktop (maximum 54rem) and kept the mobile layout full-width.
- Added vertical breathing room between the shared header and the centered create-post title/return arrow.
- Verification: focused source assertions and CSS brace-balance pending; browser desktop/mobile visual acceptance remains outstanding.
- Branch: feat/post-composer-reference-layout-20261221; no PR created, not merged or deployed.

## 2026-12-21 — Global subtle black header shadow
- Applied one restrained neutral bottom edge and soft black shadow to the shared site header across all authenticated pages, including the create-post page.
- Removed the composer-only green header override so the header now has consistent separation everywhere.
- No header markup, menu behavior, navigation, routes or backend behavior changed.
- Verification: focused source assertions and CSS brace-balance are being run; browser/mobile visual confirmation remains pending.
- Branch: feat/post-composer-reference-layout-20261221; no PR created, not merged or deployed.

## 2026-12-21 — Green separation between site header and composer
- Added a composer-scoped separator beneath the shared site header: a subtle workshop-green border and a soft green shadow to distinguish the header from the page without changing other screens.
- Uses the existing green border token and a restrained green shadow; RTL and mobile layout remain unaffected.
- Verification: focused source assertions and CSS brace-balance passed; browser visual confirmation remains pending.
- Branch: feat/post-composer-reference-layout-20261221; no PR created, not merged or deployed.

## 2026-12-21 — Clean publish footer and softer field interaction colors
- Removed the helper sentence beside the publish action («راجع المحتوى والمرفقات قبل النشر» and the workshop equivalent).
- Increased publish icon size and button height on mobile, keeping the icon aligned with the publish label.
- Softened the orange publish CTA using the existing accessible soft-orange and orange-text tokens.
- Changed device, fault, repair-step and workshop-caption input backgrounds to the warm cream `--color-bg`; focused fields now receive a light green border and soft green ring.
- Verification: focused source assertions and CSS structure checks pending; browser/mobile visual review remains outstanding.
- Branch: feat/post-composer-reference-layout-20261221; no PR created, not merged or deployed.

## 2026-12-21 — Multi-image picker and primary-image actions
- Made the «الصور» / «صور العمل» heading itself an accessible trigger for the existing multi-file image picker; the picker continues to accept multiple files in one selection.
- The first selected image is automatically marked «أساسية». Clicking any image opens its action dialog with preview, crop, delete and set-as-primary actions; setting primary moves it to first upload order. Deleting the primary automatically promotes the next image by position.
- Kept the existing eight-image cap, accepted MIME types, size checks, crop workflow and server-side attachment validation unchanged.
- Verification: focused source assertions and syntax checks pending; browser/mobile picker behavior and actual upload persistence remain unverified.
- Branch: feat/post-composer-reference-layout-20261221; no PR created, not merged or deployed.

## 2026-12-21 — Unify composer subfields and set 100-character limits
- Moved the regular photo picker, upload status and image grid inside the same main editor wrapper as the device name, fault description and repair steps.
- Standardized the four subfields to full-width aligned panels with consistent borders, padding, backgrounds and responsive step-row columns.
- Removed any step counter behavior; each step input now has a 100-character maximum. The device name and regular fault description are also capped at 100 characters with no visible counters.
- Added matching server-side enforcement for the regular description (10–100 characters), device name (100 characters), and each step (100 characters). The separate workshop caption remains optional and capped at 1000 characters.
- Existing form names, image menu/crop/delete/primary actions, CSRF, authorization, rate limiting and media validation remain unchanged.
- Verification: source assertions and syntax checks are pending; browser/mobile rendering and actual upload persistence are not yet verified.
- Branch: feat/post-composer-reference-layout-20261221; no PR created, not merged or deployed.

## 2026-12-21 — Centered composer heading and compact mobile type choices
- Centered «إنشاء منشور» within the page header independently of the right-edge return arrow.
- At mobile widths up to 520px, «طلب مساعدة» and «مشاركة معلومة» now appear as compact side-by-side horizontal cards; icons and labels sit inline rather than stacking as tall full-width cards.
- Preserved the two-column desktop layout, radio inputs, keyboard focus and selected-state styling. Verification: 10/10 focused source assertions and CSS brace-balance passed; browser/mobile runtime remains unverified.

## 2026-12-21 — Composer field palette and counter cleanup
- Removed the «02» badge from «تفاصيل المنشور» and removed the detached regular photos section carrying «04»; regular photos remain embedded under details as one gallery area.
- Removed description and repair-step character counters, workshop caption counter, and selected-image count text. Input max lengths, eight-image cap, and validation feedback remain enforced.
- Harmonized card and field surfaces with the shared cream/ivory/white tokens, green labels and selected/focus states; refined step and gallery controls.
- Verification: 13/13 focused source assertions passed; JavaScript syntax compilation and CSS brace-balance passed. PHP lint, browser/mobile rendering and real upload persistence remain unverified.

## 2026-12-21 — Details field and embedded media refinement
- Moved the regular composer image picker, live upload status, and image preview grid inside «تفاصيل المنشور», below the fault and repair steps. The workshop upload remains image-first in its own section.
- Styled «العطل» as a distinct subfield within the main details card, rather than blending its border/surface with the device-name field.
- Removed the numeric kicker from «نوع المنشور» and positioned a standard right-pointing arrow at the right edge of the RTL page header.
- Existing file input name, media data hooks, upload limits, crop/actions, CSRF and backend validation are preserved.
- Verification: 14/14 focused source assertions passed; JavaScript syntax compilation and CSS brace-balance checks passed. PHP lint, browser/mobile rendering and upload persistence remain unverified.

## 2026-12-21 — Full composer layout and alignment rebuild
- Replaced the accumulated overlapping composer stylesheet with one organized RTL component system using the shared brand tokens.
- Standardized the centered page/header/form width, section padding and heading alignment, equal type cards, unified name/fault/steps editor, consistent control heights, and predictable vertical spacing.
- Rebuilt the responsive image grid (four columns on wide layouts, three on medium, two on narrow screens), aligned the publish action, and restyled the media action/preview/crop dialogs.
- Corrected malformed nested description-label markup while preserving form names, JavaScript hooks, upload controls, CSRF and server-side validation contracts.
- Verification: 15/15 focused source assertions passed; JavaScript syntax compilation and CSS brace-balance checks passed; all 10 referenced semantic color tokens exist. PHP lint, browser/mobile rendering and actual upload persistence remain unverified.
- Branch: feat/post-composer-reference-layout-20261221; not merged or deployed.

## 2026-12-21 — Simplify composer heading and integrate repair steps
- Removed the «مشاركة فنية» eyebrow and the explanatory sentence under «إنشاء منشور» from the regular composer header; the main heading now uses the brand green. The separate «طاولتي» upload retains its own explanatory sentence.
- Integrated the simple plus «إضافة خطوة» control and character count into the same bordered editor as the «العطل» textarea, so the description and optional steps read as one unit.
- Numbered step inputs and Enter-to-add behavior remain unchanged. No backend, schema, route, or controller changes.
- Focused source assertions are pending; PHP/JS lint and browser/mobile runtime remain unverified.
- Branch: feat/post-composer-reference-layout-20261221; not merged or deployed.

## 2026-12-21 — Compact image picker and per-image actions
- Moved the image-add plus control beside the «الصور» heading and reduced it to a compact square button.
- Clicking a selected image opens an action sheet with «معاينة»، «قص الصورة»، «حذف الصورة»، and «تعيين كأساسية».
- Full preview opens in its own dialog; crop reuses the existing crop editor; delete removes the selected pending upload.
- Setting a primary image moves it to the first upload position and marks it «أساسية». The existing upload pipeline persists attachments in validated upload order; no schema/controller change was introduced.
- Existing eight-image limit and client/server MIME, size, dimension checks remain. Thirteen focused source assertions passed. PHP/JS lint and browser/mobile upload runtime are not yet run.
- Branch: feat/post-composer-reference-layout-20261221; not merged or deployed.

## 2026-12-21 — Place and number optional repair steps
- Moved the «الخطوات» action from the fault heading to directly below the fault description field.
- Clicking the action creates a compact step input below the button. Every step displays a visible sequential number in a green circular marker.
- Pressing Enter in a step creates the next numbered input; removing a step renumbers the remaining inputs.
- The existing optional steps[] submission contract and limits (30 steps, 2000 characters each) remain unchanged.
- Source assertions are being rerun. PHP/JS lint and browser/mobile runtime remain pending; no database or controller changes.

## 2026-12-21 — Simplify composer and add on-demand technical steps
- Reduced post-type choices to the two existing options without explanatory subtitles.
- Removed the device field label and set the example to «مثال: iPhone 12 أو معالج Qualcomm».
- Renamed the regular body section to «العطل», removed the redundant details label and permanently visible steps textarea, and made the body textarea auto-grow as text is entered.
- Added a green «الخطوات» action that creates optional individual step fields; pressing Enter in a step creates the next field. Inputs submit through the existing steps[] controller contract (maximum 30 steps, 2000 characters each).
- Changed the regular photo picker to a compact plus-only tile and renamed its section to «الصور». Existing image-only acceptance, preview/crop/remove, and eight-image cap remain.
- Database/routes/controllers are unchanged. Fifteen focused source assertions passed. PHP/JS lint, browser/mobile interaction, upload persistence, CI, and local XAMPP acceptance have not been run.
- Branch: feat/post-composer-reference-layout-20261221; not merged or deployed.

## 2026-12-21 — Match the post composer to the supplied four-section reference
- Reorganized the regular create-post view into four numbered cards: post type, «اسم اللي شغال عليه», «التفاصيل والخطوات», and photos.
- Kept the existing device_model, description, and steps_text names and their current backend contracts; details and ordered steps now share one visual card.
- Added a mobile-first cream/green visual layer with compact type choices, consistent card/field styling, and a two-column mobile photo preview grid.
- Existing workshop upload flow, crop/preview/remove behavior, image limits, CSRF, authorization, and server validation were left unchanged.
- Verification: 15 focused source assertions passed for four-section order, exact Arabic label, section grouping, retained field names, workshop branch, crop controls, accepted image types, eight-image cap, and responsive CSS. PHP lint, JS lint, browser rendering, screenshot pixel comparison, upload runtime, and CI have not yet been run.
- Branch: feat/post-composer-reference-layout-20261221, stacked on PR #32 head; PR creation pending.

## 2026-12-19 — Reorder post composer and workshop photo upload
- Added the missing «التفاصيل» quick-navigation target to the regular composer and aligned the four navigation links with device, details, steps, and photos.
- Reordered the dedicated «طاولتي» flow to select and preview required work photos first, followed by the optional caption; corrected the section numbering.
- Added accessible selected-image count/error feedback, a visible keyboard focus treatment for the photo picker, and corrected cropped-image filename extension handling.
- Kept multiple selection, preview, crop, removal, eight-image limit, accepted MIME types, and existing server-side upload/security enforcement unchanged. No schema, route, controller, or database changes.
- GitHub source assertions passed and the complete PR #32 diff was reviewed. PHP/JS lint, browser/mobile interaction, upload persistence, and CI have not been run on this branch.
- Branch: fix/composer-workshop-media-ux-20261219 (based on PR #31 head).

## 2026-12-19 — Use Apple and Android brand marks in profile specialization
- Replaced generic device/robot outline drawings in the profile «التخصص» chips with recognizable inline Apple and Android brand marks; no emoji or external icon font dependency.
- Kept the existing saved specialization conditions, labels, and Arabic/RTL layout unchanged. Brand marks inherit text color and use consistent 1.25rem sizing.
- Source-level replacement and diff review; browser rendering remains pending. No database, route, or authorization changes.
- Branch: fix/profile-specialization-brand-logos-20261219 (stacked on PR #30).

## 2026-12-19 — Professional profile and title-free composer refresh
- Reorganized the composer into a stable RTL sequence: post type, quick links for device/steps/photos, device, one details field, open multiline tested-steps field, and image upload.
- Added a focused per-image crop dialog with drag/zoom, back, and save-crop actions; removed unrelated image-annotation editing from this flow.
- Made the workshop upload entry explicit in both the profile heading and empty state; replaced the vertical-menu glyph with inline SVG.
- Server converts each non-empty `steps_text` line to the existing ordered steps array; no schema/database change. Existing server authorization, CSRF, rate limits, and upload validation remain in place.
- GitHub source contract checks and PR diff review passed, including device/steps/photos quick navigation; added-line whitespace scan returned 0 findings. `node --check` on the branch JS source copy and `php -l` on the composer view copy passed (exit 0); the PHP multiline-step parser sample passed (exit 0). Exact-head GitHub Actions run on `581cbf8b9e4f625da008854598c9ea4c2c1c54a5`: PHP syntax run `50481736824` passed; Graphify run `50481736819` passed; DB fresh-install integration run `50481736834` passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11. Browser/mobile runtime remains pending.
- Branch: `feat/professional-profile-composer-20261219`; PR #30 (draft/open): https://github.com/zoba2012ahmed/zayan_hardware/pull/30.

## 2026-12-19 — Make the «طاولتي» add-photo action visible
- Replaced the plus-only owner link with a prominent plus icon and visible «إضافة صورة» label.
- Kept the action restricted to the profile owner and linked it to the existing `work_showcase` upload composer; backend validation and authorization are unchanged.
- GitHub source contract checks and PR diff review passed; PHP lint, browser/mobile runtime and CI have not been run.
- The standalone PR #29 was closed as superseded; its code is included in PR #30: https://github.com/zoba2012ahmed/zayan_hardware/pull/30.

## 2026-12-19 — Ignore private storage directories at their roots
- **Type:** Infrastructure / Git hygiene
- **Summary:** Changed Git ignore rules to ignore the private logs, cache, and storage directories themselves, avoiding unnecessary traversal of runtime-only directories.
- **Code areas:** `.gitignore`.
- **Database:** None.
- **Safety:** No file, permission, ACL, owner, or private storage content was changed; public upload protection rules remain unchanged.
- **Verification:** Ignore-pattern source review; exact PR #27 head `2f98508533f0b5983271a28ef8b3c6252fc4fdc7` passed PHP/security, Graphify, and database integration CI. Local `git status` confirmation remains pending because the local filesystem is not accessible through GitHub.
- **Documentation:** `PLAN.md` · `docs/CURRENT_STATE.md`.
- **Status:** Implemented on `fix/composer-edit-validation-20261219` (PR #27); local confirmation pending.

## 2026-12-19 — Restore optional caption input for workshop uploads
- **Type:** Bug fix / UI
- **Summary:** Added the missing optional caption field to the dedicated «طاولتي» upload form and clarified that GIF images are accepted by the picker.
- **Code areas:** `app/views/issues/create.php`.
- **Database:** None.
- **Safety:** Reuses the existing authenticated work_showcase endpoint, server-side upload validation, 1000-character description limit, and required-image rule.
- **Verification:** Source contract checks passed for the caption field, counter, optional-caption server policy, and required image. PHP syntax/security, Graphify, and fresh-install database integration passed on exact PR #27 head `2f98508533f0b5983271a28ef8b3c6252fc4fdc7` (runs `50478830685`, `50478830686`, `50478830721`; MySQL 8.0, MariaDB 10.4.32 and 10.11). Local browser/upload runtime remains pending.
- **Documentation:** `PLAN.md` · `docs/CURRENT_STATE.md`.
- **Status:** Implemented and CI-verified on `fix/composer-edit-validation-20261219` (PR #27 open, unmerged); local browser/upload runtime remains pending.

## 2026-12-19 — Align title-free post edit validation
- **Type:** Bug fix / Composer
- **Summary:** Matched the edit endpoint's minimum description length to the title-free create composer (10 characters) and removed the obsolete title reference from its validation error.
- **Code areas:** `app/controllers/IssueController.php`.
- **Database:** None.
- **Safety:** Existing authentication, CSRF, rate limiting, ownership enforcement, and maximum-length checks are unchanged.
- **Verification:** Source contract checks confirm create/edit minimum-length parity. PHP syntax/security, Graphify, and fresh-install database integration passed on exact PR #27 head `2f98508533f0b5983271a28ef8b3c6252fc4fdc7` (runs `50478830685`, `50478830686`, `50478830721`; MySQL 8.0, MariaDB 10.4.32 and 10.11). Local browser edit behavior remains pending.
- **Documentation:** `PLAN.md` · `docs/CURRENT_STATE.md`.
- **Status:** Implemented and CI-verified on `fix/composer-edit-validation-20261219` (PR #27 open, unmerged); local browser runtime remains pending.

## 2026-12-19 — Unified profile, workshop and post composer UX (in review)
- Reorganized the composer into a consistent card flow: post type, always-visible device name, one details/steps text field, then image selection and publish.
- Removed separate optional device/steps toggles and the separate step-row UI; diagnostic details and attempted steps are now entered together in one guided field.
- Removed the separate title from feed cards, post detail and post editing; legacy database title values are now neutral labels so the opening sentence is never duplicated.
- Simplified image selection to preview and remove; retained server-side upload validation. The avatar editor now presents crop, back, and save actions; browser interaction and persisted-image verification remain pending.
- Added responsive composer/profile/workshop layout rules and replaced broken profile device glyphs with inline SVG icons.
- No schema changes. On exact PR #26 head `0995f0072394a2e2328d01e9b9f413df8a8a4c4a`, PHP syntax, Graphify, and fresh-install database integration workflows all completed successfully. Browser/mobile runtime remains pending.
- Branch: `feat/unified-mobile-profile-composer-ux-20261219`.

## 2026-12-19 — Profile identity and device-specialization refinement
- **Type:** UI refinement
- **Summary:** Removed the profile pencil shortcut and role badge; aligned avatar, name, username and biography; merged profile details and skills into the same card; replaced technical level with iPhone/Android specialization chips; moved join date into the owner three-dot menu.
- **Files:** app/views/profile/show.php, app/controllers/ProfileController.php, public/css/pages.css.
- **Database:** None.
- **Verification:** GitHub source review only. PHP lint, browser/mobile runtime, and exact-head CI pending.
- **Git:** Branch feat/profile-header-specialization-cleanup-20261219; PR pending.
- **Status:** Implemented in branch; runtime verification pending.

## 2026-12-19 — Restore profile details and separate workshop photo uploads
- **Type:** UI / Feature refinement
- **Summary:** Restored technician details and available skill ratings in a clean responsive profile section; moved owner pencil and vertical three-dot actions beside the profile title; reduced «طاولتي» to its title and a plus-only action; created a dedicated work-photo/caption form and removed work_showcase from the regular two-option post composer. The composer recognizes the hidden workshop type, keeps validation errors on the dedicated form, and returns successful uploads to the profile.
- **Files:** app/views/profile/show.php, app/views/issues/create.php, app/controllers/IssueController.php, public/js/post-composer.js, public/css/pages.css.
- **Database:** None.
- **Verification:** Graphify passed on PR #24 head `d59ab03b2a482d2da5845e13ef424163a501de0a`; PHP syntax and database integration were in progress at last check. All three workflows passed on code-equivalent PR #23 head `3ce3cbd839a22cb201c5206c966dfdcd4b870c97`. Browser runtime not run.
- **Git:** Branch feat/profile-details-and-separate-workshop-upload-20261219-r2; PR #24 open: https://github.com/zoba2012ahmed/zayan_hardware/pull/24.
- **Status:** Implemented in branch; local runtime verification pending.

## 2026-12-19 — Assistant-first execution workflow
- **Type:** Project process / contributor policy
- **Summary:** Made it mandatory to inspect and use available tools before asking the owner for commands or diagnostics, continue through all assistant-accessible delivery steps, and hand off only local update/runtime acceptance when blocked from testing locally.
- **Files:** AGENTS.md, docs/AI_START_PROMPT.md, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md.
- **Verification:** Reviewed policy consistency; no application test applicable.
- **Git:** Branch docs/assistant-first-execution-20261219; PR pending.
- **Status:** Implemented in branch; review pending.

## 2026-12-19 — Compact profile and dedicated workshop-photo entry
- **Type:** UI / Feature
- **Summary:** Simplified the profile to a concise identity header, grouped owner tools under ⋮, added a pencil shortcut, and made the workshop + action preselect work_showcase.
- **Files:** app/views/profile/show.php, app/controllers/IssueController.php, app/views/issues/create.php, public/css/pages.css.
- **Database:** None.
- **Verification:** Source review only; PHP/JS lint, automated tests, browser runtime and CI not run.
- **Git:** Branch feat/minimal-profile-workshop-entry-20261219; PR #21 open: https://github.com/zoba2012ahmed/zayan_hardware/pull/21.
- **Status:** Implemented in branch; runtime verification pending.

## 2026-12-19 — Restore JavaScript initialization on the create-post page
- **Type:** Bug fix / UI
- **Summary:** The authenticated app layout now loads the existing deferred `post-composer.js` module. The create-post page already exposes its data hooks, but the module was never included, so type-selection cards, optional-section buttons and the live character counter remained inert.
- **Files:** `app/views/layouts/app.php`, `public/js/post-composer.js` (existing; no code change).
- **Database:** None.
- **Verification:** Source inspection confirmed the missing script include and matching DOM hooks. JavaScript syntax and browser interaction tests have not been run; local runtime is not accessible.
- **Git:** Branch `fix/composer-js-not-loading-20261219`; PR pending.
- **Status:** Implemented in source; runtime verification pending.

## 2026-12-19 — Keep profiles available when reputation score column is missing
- **Type:** Bug fix / Runtime compatibility
- **Summary:** The profile query now checks whether the selected database contains reputation_events.score_delta before referencing it. If absent, the profile remains readable and shows reputation as temporarily unavailable instead of fabricating a 0/5 score.
- **Safety:** Reputation-violation writes are rejected with a controlled domain error while the score column is absent. No schema is altered and no SQL update is run by a web request.
- **Files:** app/models/Issue.php, app/views/profile/show.php.
- **Verification:** Source review only. PHP lint, disposable database regression, CI and local browser runtime remain pending. No local database was accessed or changed.
- **Git:** Branch fix/profile-reputation-schema-drift-20261219; PR pending.
- **Limitation:** This compatibility guard does not add score_delta or restore reputation scoring. The canonical definition remains in database/fresh_install.sql.

## 2026-12-19 — Prevent profile failure when issue_likes is missing
- **Type:** Bug fix / Runtime compatibility
- **Summary:** Public profile and workshop gallery reads now check whether the selected database contains the canonical `issue_likes` table before issuing like-related SQL. If it is absent, profiles, workshop images, comments and non-like statistics remain readable; like controls are suppressed with an explicit status note.
- **Safety:** Like writes reject with a controlled domain error when the table is absent. No table is created, no data is changed, and no migration or backup is run by a web request.
- **Files:** `app/models/Issue.php`, `app/views/profile/show.php`.
- **Verification:** Source review only. PHP lint, database-backed regression tests, browser/runtime checks and CI have not been run. No local XAMPP database was accessed or changed.
- **Git:** Branch `fix/profile-missing-issue-likes-20261219`; draft PR #17: https://github.com/zoba2012ahmed/zayan_hardware/pull/17. Latest commit: `b352b96f62a4fe3694d4639c1709a42be83321d7`.
- **Limitation:** This prevents the profile crash but does not recreate `issue_likes`; actual likes remain unavailable until the local schema is repaired separately.

## 2026-12-19 — Workshop image integration fixture correction
- **Type:** Test fixture correction
- **Root cause:** The workshop integration test previously wrote plain text to a .jpg file while declaring image/jpeg. ImageUploadPolicy correctly rejected it as image_invalid.
- **Correction:** Generate a real minimal 1x1 PNG and align filename, MIME, and extension (.png, image/png, png). Production validation was not changed.
- **Verification:** Owner confirmed PHP lint passed (exit 0), ImageUploadPolicy::inspect() accepted the PNG and returned width=1, height=1, pixels=1 (exit 0), and git diff --check passed (exit 0). The focused disposable-database integration remains pending.
- **CI:** The initial PR #16 workflow ran on the old base and failed on the unrelated Issue::feed() parse error before reaching this fixture. PR #15 has since been merged into feat/local-database-update-20261218 as 7d4995ba7f2b2e2c886d148549130b2360f9b777. No Actions rerun was triggered because spending budget remains unverified.
- **Git:** PR #16; branch test/fix-workshop-image-fixture-20261219. This branch is synchronized with the merged PR #15 base before further verification.

## 2026-12-19 — Fix Issue feed PHP string quoting

- **Type:** Bug fix / PHP syntax
- **Summary:** Corrected the outer PHP string delimiter in Issue::feed() so the SQL literal 'work_showcase' no longer terminates the PHP string early.
- **Behavior:** The SQL exclusion for work_showcase, the 1–100 limit clamp, query ordering, and result handling are unchanged.
- **Files:** app/models/Issue.php, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md.
- **Branch/commit:** fix/issue-feed-parse-error-20261219-r2; see the PR for the exact head commit.
- **Verification:** PHP lint and git diff --check have not yet been run. No database operation or CI run was performed.
- **Status:** Implemented; verification pending. This focused branch targets feat/local-database-update-20261218, not main.

## 2026-12-18 — Local XAMPP updater hardening proposal

- Restricted `bin/db-update.php` to the canonical local application database `zayanhardware_db`; it rejects other database names and still verifies the XAMPP basedir/datadir.
- Added exact schema inventory validation based on the canonical SQL: 37 application tables and 29 triggers. The internal `schema_update_log` ledger is excluded from the application-table comparison.
- Updated fresh-install, migration-readiness, updater, and README documentation to describe GitHub as the source of schema/forward SQL and XAMPP as the local database runtime.
- Added PR #11 to consolidate this work toward `main`: https://github.com/zoba2012ahmed/zayan_hardware/pull/11.
- Verification: source files were read back from GitHub and the canonical SQL was parsed to confirm 37 unique table declarations and 29 unique trigger declarations. PHP lint, updater regression tests, disposable MySQL/MariaDB integration, XAMPP execution, and backup/restore tests have NOT been run. Do not use the updater yet.

## 2026-12-18 — Correct account-retention attachment regression assertion

- **Type:** Test / Documentation
- **Summary:** Corrected the cross-conversation attachment regression so it compares the attachment-row count before and after the rejected association, instead of assuming the entire table contains exactly one row. The production `HelpRequest::addAttachment()` implementation already uses a constrained `INSERT … SELECT` and raises `attachment_message_mismatch` when no matching conversation/message row can be inserted.
- **Code areas:** `tests/php/account-retention-integration.php`.
- **Database:** No schema change. The owner separately reset only the authorized local experimental database `127.0.0.1:3306/zayanhardware_db` from `database/fresh_install.sql`; the import verification reported 37 tables.
- **Safety:** No production/shared database or private media was touched. Existing owner-local working-tree modifications were preserved and not copied to GitHub.
- **Verification:** Owner's local run of `bin/test-local-db.sh` reported basic PHP/JS/schema checks passing and integration tests 1–9 passing; test 10 failed on the absolute count assertion. The corrected regression and full suite have not yet been rerun. No full-suite pass is claimed.
- **Git:** Commit `3e0b4e5f1f64b613b990b65c7847797a9a05fe9b` on `feat/member-workshop-profiles-20261218`.
- **Documentation:** `PLAN.md` and `docs/CURRENT_STATE.md`.
- **Status:** Regression correction committed on the feature branch; pending local rerun. No PR, merge, or deployment.

## 2026-12-18 — Owner authorization: replace the local experimental database

- The owner explicitly reconfirmed that the current pre-launch local experimental database may be dropped/replaced and recreated from `database/fresh_install.sql`; preserving its old experimental rows is not required.
- Mandatory execution guard: immediately before any destructive command, verify the exact local project path, DB host/port, and active `DB_NAME`; proceed only when it is confirmed to be the intended local experimental database. Stop on ambiguity or any hosted/shared/production target.
- Updated `AGENTS.md`, `database/FRESH_INSTALL.md`, `docs/MIGRATION_READINESS.md`, and `PLAN.md`. No database has been dropped or created by this documentation change.

### 2026-12-18 — Implement zero-based five-star community reputation

- **Type:** Feature / Security / Tests / Documentation
- **Summary:** Implemented the owner-confirmed 0–5 community reputation score: new accounts start at 0; each approved confirmed repair solution adds 0.1; each active moderator/admin-confirmed violation deducts 0.5; the score is clamped to 0–5. Unconfirmed reports do not change reputation.
- **Implementation:** Added `reputation_events.score_delta` to the canonical fresh-install schema, award +0.10 atomically with the existing approved-solution event, aggregate the clamped score in public profile statistics, and display five stars plus the exact numeric score. Added a CSRF-protected, rate-limited moderation POST action with role/target checks, reason validation, transactional event insertion and security audit logging. Skill-test scores remain separate.
- **Tests:** Added synthetic integration coverage for zero baseline, confirmed deduction, duplicate-submission rejection, audit record, self-target and non-moderator rejection, actual approved-result +0.1 award, positive recovery and score cap. Tests have not been executed. Hardened the new decimal-score assertions to use a 0.001 tolerance rather than strict float equality.
- **Safety:** No peer-rating endpoint, public report-to-deduction path, or automatic penalty for unconfirmed reports. No live DB, local XAMPP files, or uploads changed.
- **Git:** Branch `feat/member-workshop-profiles-20261218`; latest source commit `0f8db7da29a23db19e957022835cae8f287f077f`; no PR or merge.
- **Verification:** No PHP lint, integration test, CI, or mobile runtime check executed. GitHub Actions remain deferred until the spending budget can be verified.

### 2026-12-18 — Start member workshop profile and five-star reputation work

- **Type:** Feature / Planning / Documentation
- **Summary:** Confirmed PR #8 is merged into `main` as `d1707300b60f0668a9ca6ebc0982411a27149c9b` and started the follow-up profile/workshop feature. Implemented the image-first `work_showcase` type, optional caption, separate “طاولتي” profile gallery, comments through existing discussions, likes, public specialization labels, and profile contribution/points/like statistics.
- **Code areas:** `config/routes.php`, `app/controllers/IssueController.php`, `app/controllers/ProfileController.php`, `app/models/Issue.php`, `app/models/User.php`, `app/views/issues/create.php`, `app/views/issues/show.php`, `app/views/profile/show.php`, `app/views/my-posts/index.php`, `public/js/post-composer.js`, `public/css/pages.css`, `database/fresh_install.sql`, `.github/workflows/database-migrations.yml`, `tests/php/content-write-integration.php`, security/profile docs and `PLAN.md`.
- **Database:** Added `issue_likes` and `work_showcase` to the canonical fresh-install schema; updated the disposable CI table inventory. No live database was changed.
- **Safety:** Workshop images reuse the validated transactional private-media pipeline. Guest media access is limited to image attachments belonging to `work_showcase` entries. Likes require authentication, CSRF, rate limiting, and reject self-likes. No local XAMPP database, `.env`, filesystem, private uploads, or deployment was accessed or changed.
- **Verification:** Regression cases were added but not executed. No Actions run was triggered because current Actions usage/spending-budget status could not be verified. Local browser/mobile behavior remains unverified.
- **Documentation:** `docs/member-workshop-profiles.md`, `docs/profiles-personal-help.md`, `docs/SECURITY_POST_ROUTE_MATRIX.md`, `PLAN.md`, `docs/CURRENT_STATE.md`.
- **Status:** Source implementation is in progress on `feat/member-workshop-profiles-20261218`. The public calculated five-star score is still pending owner confirmation of positive/negative event weights; no peer-rating system was introduced.

## 2026-12-14 — Final greenfield database and composer verification

- Final verified source commit: `39325d680bd3de5fdd565940d9f93d3d25b1e04e` on `feat/simplified-help-composer-20261214`.
- PHP syntax passed (run `49201991954`); Graphify passed (run `49201991857`); fresh-install database integration passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11 (run `49201991882`; all matrix jobs succeeded).
- Canonical SQL has 36 tables and 29 triggers; CI's expected table/trigger inventories match exactly. Removed all numbered incremental SQL, managed runner/ledger, migration-file viewer, draft persistence, and unused audio recorder/WAV policy assets.
- `database/fresh_install.sql` is the sole schema source. Local XAMPP DB, `.env`, and media storage remain untouched pending exact target confirmation.

## 2026-12-14 — Consolidate database lifecycle to one fresh-install schema

- Removed the unused migration ledger from the canonical SQL schema and CI assertions.
- Retired the admin diagnostic migration-file viewer and ledger/sequence preflight logic; `db status`, `db tables`, and `db preflight` remain read-only and identify non-empty targets.
- Replaced migration lifecycle documentation with a single-schema fresh-install policy and corrected `database/FRESH_INSTALL.md` to provide the actual setup steps.
- Removed all numbered incremental SQL files, the managed migration runner and managed migration documentation. `database/fresh_install.sql` is the sole canonical schema source.
- No XAMPP DB/filesystem access or local data deletion occurred.

## 2026-12-14 — Final greenfield schema CI verification

- Verified source commit: `65b0c6b7c2ae384629509ba98ea5bd864044dd56`.
- PHP syntax check: passed, run `49200497956`.
- Graphify dependency graph: passed, run `49200497935`.
- Database fresh-install integration: passed, run `49200497890`; MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11 all succeeded.
- Earlier DB run found a stale negative-case fixture; the test was corrected to create a knowledge_share and assert diagnostic updates are rejected. The final matrix passed.
- CI used disposable synthetic databases only. No XAMPP/local DB, local filesystem, browser, or deployment was accessed. No owner-local data or media was deleted.

## 2026-12-14 — Greenfield schema verification results

- The first DB integration run on `f99bcb09b2d2411b06d9345ba20ca7699de52a8b` failed in `content-write-integration.php`: after restricting the enum, the negative diagnostic test still used a help_request fixture. Updated the test to create a knowledge_share fixture and verify that diagnostic updates are rejected for it.
- Final commit tested: `2f9abc57da0b29f070c358a7a5c7059d2310f05b`.
- PHP syntax check passed (run `49200344278`). Graphify dependency graph passed (run `49200344251`). Database fresh-install integration passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11 (run `49200344325`; all three matrix jobs succeeded).
- CI executed only against disposable synthetic databases. No XAMPP/local DB, local filesystem, browser, or deployment was accessed. No local data or media was deleted.

## 2026-12-14 — Greenfield schema cleanup: retire draft persistence

- Reviewed the canonical fresh-install schema (39 tables) and found draft persistence still present despite the direct-publish composer removing all draft routes and autosave behavior.
- Removed `post_drafts` and `post_draft_media` from `database/fresh_install.sql`, including the draft-account retention FK. Kept the published-content tables, attachment metadata, private storage recovery records, rate limiting, authentication/security, personal-help, and device catalog structures.
- Restricted the fresh-install `issues.content_type` enum to the two active product types: `help_request` and `knowledge_share`.
- Removed obsolete draft publishing/media-recovery integration steps and historical upgrade-path test steps from the fresh-install CI workflow; moved the remaining rate-limiter integration checks to the canonical fresh-install disposable database. Added an assertion that draft tables are absent.
- Deleted the unrouted draft controller/model/publishing service, draft view/JS, and three draft-only integration tests. The old numbered SQL migration directory is retained temporarily as historical evidence pending a complete reference audit; it is not used to create new installations.
- Static checks performed through GitHub source inspection only. No SQL engine, PHP interpreter, browser, XAMPP database, or local filesystem was available; no runtime tests or database reset were performed.
- Commits: `111397e` (schema), `6bc0a0b` (CI alignment), `2dbe8bc` (composer docs), `fe9fd13` (CI absence assertion), plus draft-code removals.

## 2026-12-14 — Owner authorizes greenfield local reset and legacy SQL retirement

- Owner clarified that Zayan Hardware is still under construction, contains no real user information, and that all old local development database contents and uploaded files may be discarded.
- This explicitly supersedes the earlier archive-only recommendation for the XAMPP development environment. The clean-start target is a rebuilt local schema and storage root, not preservation of old local content.
- Owner also authorizes breaking schema changes and deletion of obsolete SQL/migration files after dependency review. Keep one canonical fresh-install schema; do not delete every schema definition needed to create a new database.
- Scope is local development only. No authorization is inferred for any future production/customer environment.
- GitHub source/docs updated to track `RESET-ENV-001` and `DB-RESET-ARCH-001`. No XAMPP database or filesystem was accessed or modified; no SQL was executed and no files were deleted.

## 2026-12-14 — Clean-start database and media environment planned

- Owner confirmed that all existing application information and uploaded files may be treated as old and a clean starting state is desired.
- Repository policy currently prohibits physically deleting published technical knowledge, replies, diagnostic history, repair outcomes, attachments, edit history, reputation, audit history, and referenced private media. The safe implementation is a separately named empty database and isolated empty active-media root, with the old database/media preserved in a checksum-verified sealed archive for rollback.
- Added `docs/DATABASE_CLEAN_START.md` with backup/restore, fresh-schema provisioning, media isolation, admin bootstrap, verification, and rollback steps.
- No live DB or filesystem access is available in this workflow. No backup, DB creation, migration, file deletion, storage switch, or deployment was performed.
- Task `RESET-ENV-001` is BLOCKED pending operator access, verified DB + private-media backup/restore, and exact target/storage confirmation.
## 2026-12-14 — Unified direct-publish composer implementation

- Rebuilt the issue creation page as one RTL composer with Help Request selected by default and Knowledge Sharing as the second type.
- Removed the separate title field; the server derives the internal title from the first sentence of the body to retain existing feed and database contracts.
- Added optional free-form device details and optional ordered steps stored in the existing issues.steps_json column.
- Added multi-image selection, previews, per-image replace/remove, and direct submission. Audio, Markdown toolbar, wizard, draft autosave, IndexedDB persistence, and draft revision sync are no longer part of the active composer.
- Removed the wizard details route and draft routes from config/routes.php. Legacy draft classes/tables/files remain in the repository for dependency and retention review; no draft data or private files were deleted.
- Added knowledge_share to the canonical fresh-install content-type enum. No incremental migration is required for the clean XAMPP baseline. Correct-solution/reputation actions remain restricted to help_request by server-side domain checks.
- Updated feed, issue detail, My Posts labels, architecture map, security route matrix, JavaScript route map, project state, and feature specification.
- Verification: node --check on a local copy of the new composer JS: exit 0. php -l on a local copy of the new create view: exit 0. php -l on isolated copies of the new controller methods and Issue::create method: exit 0. These are syntax-only checks of copied code, not a full repository lint. No automated tests, DB integration, browser/device acceptance, CI, migration execution, or deployment verification was run.
- Branch: feat/simplified-help-composer-20261214.

## 2026-11-04 — Merge two-stage server-rendered issue creation wizard

- Reviewed all 9 changed files in PR #5 and identified a Stage 2 layout defect: tested steps were nested under the Stage 1 wrapper. Moved the section into the Stage 2 wrapper before merge (fix commit `2c4ee2c76cbc72fb9d3a32f3a90d7275f2e1c0b2`).
- Squash-merged PR #5 into `main`: https://github.com/zoba2012ahmed/zayan_hardware/pull/5. Merge commit: `f09273c84ca58def4538bde210aef945f7599559`.
- Stage 1: title, written/audio details, image/video attachments. Stage 2: post type, device/manufacturer, help category, tested steps, and final publish. Stage 2 is a separate authenticated PHP route and validates the owner-scoped draft and required Stage 1 content.
- Updated PLAN.md and CURRENT_STATE.md to record source merge. No schema/migration changes.
- Verification: static GitHub source/diff review only. No tests, lint, browser checks, backups, database operations, migrations, Actions, or deployment were run, per owner instruction. Runtime behavior remains pending owner testing after local update.

## 2026-11-03 — Start two-stage server-rendered issue creation wizard

- Created isolated branch `feat/issue-create-two-stage-wizard` from target `main` at `30642379e77beb5d9aa341d679310e620bad3f6a`.
- Added a dedicated server route for Stage 2 (`/issues/create/details`) and server-side ownership/content validation before that page is rendered.
- Split the composer presentation: Stage 1 contains title, written/audio details, and attachments; Stage 2 contains post type, device/manufacturer, help category, and tested steps.
- Added a registration-style responsive stepper, a previous-stage link, and a continue action that synchronizes the existing revisioned server draft and media before navigating to Stage 2.
- Reused the existing private media, image-editor, audio-trim, revision-conflict, and atomic publish services. No database schema or migration changes.
- Static source review only. No tests, backups, database operations, migrations, browser checks, or deployment were performed, per owner instruction. Stage transition, media restoration, audio, and final publish remain runtime-unverified.
- Work remains on the feature branch and is not merged or deployed. Owner review is required before merge.

## 2026-11-03 — Editor toolbar merged into main

- Squash-merged PR #4 into `main`: https://github.com/zoba2012ahmed/zayan_hardware/pull/4.
- Merge commit: `ba1ad2e91d929dad049ab0f61f50aab4f312ba6f`; feature branch: `feat/post-editor-line-toolbar-20261103`.
- The merged change includes the RTL Markdown toolbar, line-aware CodeMirror formatting/list behavior, generated editor bundle, and related composer documentation.
- PR #3 was closed without merging; PR #4 is merged. There is one active mainline for this feature.
- No tests, backups, database operations, migrations, deployment, or local filesystem operations were performed, per owner instruction.
- Existing database configuration/data were not changed. Runtime behavior and local checkout synchronization remain unverified.

## 2026-11-03 — Consolidate editor toolbar work into one pull request

- Opened draft PR #4: https://github.com/zoba2012ahmed/zayan_hardware/pull/4 from `feat/post-editor-line-toolbar-20261103` to `main`.
- PR #4 contains the consolidated toolbar implementation and generated bundle feature implementation commit `9f89dc300e53d33a4a2d6e71529f04e7404b6f70`, latest PR head is tracked live on GitHub; 14 commits, 9 changed files.
- Closed the older, divergent PR #3 without merging; PR #4 is now the single active pull request for this feature.
- No tests, backups, database operations, migrations, deployment, or local filesystem changes were performed, per owner instruction.
- The owner previously built the editor bundle and ran syntax/build checks before committing `9f89dc3`; no new verification is claimed for this consolidation.
- PR #4 remains draft and unmerged pending owner approval. Browser/device behavior and draft save/reload remain unverified.

## 2026-11-03 — Restore and harden the post-details Markdown toolbar

- Created isolated branch `feat/post-editor-line-toolbar-20261103` from target `main` at `bcf98d5dc8251c6daccc40f30374001752db3a1a`.
- Added an RTL formatting toolbar for bold, italic, headings, bulleted/numbered lists, quotes, inline code, code blocks, and dividers; active toolbar states follow the editor cursor line.
- Incorporated line-aware Enter handling for bold, italic, and inline-code text, preserving list continuation without carrying inline formatting onto the next line.
- Improved inline formatting at an empty cursor and block formatting across selected lines; retained CodeMirror/textarea synchronization and draft integration.
- Preserved the current main audio UI and recorder behavior, including microphone selection, input-level indication, and actual WAV trim acceptance. No audio, migration, database, or private-media files were removed or changed.
- Updated the post-composer behavior specification and PLAN.md. The generated editor bundle still needs to be rebuilt from the entry source.
- Verification: not run in this implementation step. Build, JS/PHP syntax checks, focused regression tests, browser/mobile behavior, and draft save/reload remain pending. No CI workflow was triggered; Actions allowance was not rechecked.
- Status: source and documentation changes are on the isolated feature branch only; not merged or deployed.

## 2026-11-03 — Add CLI managed migration runner

- Added `bin/managed-migrate.php` with read-only `inspect` / `status`, explicit existing-schema `adopt`, and forward-only `apply` commands.
- Target database selection is configurable through `--database=NAME` on the configured MySQL/MariaDB server; mutating commands require exact `--confirm-database`, operator backup attestation/reference, and adoption additionally requires the reviewed current schema fingerprint.
- Existing non-empty databases can receive a separately marked baseline only after the operator has completed backup/restore, schema/data comparison, and explicit fingerprint review. Adoption creates only the ledger and operation-audit tables; it does not infer or backfill historical migrations.
- The runner executes only `database/managed_migrations/*.sql` with matching JSON manifests, pre/postcondition scalar checks, dependency declarations, SHA-256 checksums, increasing sequence enforcement, per-database advisory locking, and persistent applying/applied/failed plus operation-audit records. Failed DDL is not retried automatically.
- Historical `database/migrations/000–020` and `database/fresh_install.sql` are never executed by the runner. The web admin diagnostic console remains read-only; this is a trusted CLI/SSH operation only.
- Updated migration readiness, managed migration, and admin diagnostic documentation. Task tracked as MIG-OPEN-001 in `PLAN.md`.
- Verification: tests were intentionally not run per owner instruction. No lint, DB execution, browser, or runtime verification is claimed. No database or user data has been modified; no migration has been executed.
- Implementation is committed directly to `main` as requested; final review/runtime acceptance is pending.

## 2026-11-03 — Start managed migration portability work

- Owner explicitly requested direct work on `zoba2012ahmed/zayan_hardware:main`, without running tests.
- Confirmed target `main` head before this documentation commit: `770211c2c2849b0b00e144d0e5f4ae623973a382`.
- Read the repository README, contributor rules, AI context, current-state handoff, architecture map, database diagnostics, fresh-install, backup/restore, migration-readiness, managed-migration policy, and the current admin diagnostic implementation.
- Confirmed the current browser database console is read-only; historical migrations 000–019 are not a safe execution queue; migration 020 is only valid for a verified schema-at-019 upgrade; the managed migration directory currently contains policy documentation but no runner.
- Logged MIG-OPEN-001 in PLAN.md: make the CLI migration workflow portable across explicitly selected DB names and support compatible existing installations through schema-aware adoption.
- No application code, database, migration ledger, local environment, or user data has been changed. No migration has been executed. No tests were run, as requested.
- Safety boundary: target selection can be database-agnostic, but execution against an unknown/incompatible schema or unconfirmed target will not be made unconditional.

## 2026-11-03 — Complete repository sync merged and verified

- Merged PR #1 into `zoba2012ahmed/zayan_hardware:main`: https://github.com/zoba2012ahmed/zayan_hardware/pull/1.
- Merge commit: `f187904361df51cd9e9d589b1acd228b81cb63d0`. Imported upstream snapshot `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e` while preserving target history.
- Verified final tree contains 231 blobs / 278 entries; no target-only paths were lost. No `.env`, runtime uploads, logs, private media, or database contents are in the repository.
- All three Actions workflows were preserved byte-for-byte. PR-head checks passed: PHP `41582709936`, Graphify `41582709881`, database `41582709948`.
- Post-merge exact-main checks passed: PHP `41582836947`, Graphify `41582836873`, database `41582836974`. Database matrix: MySQL 8.0, MariaDB 10.4.32, MariaDB 10.11.
- No live/local database was queried or modified; no migration or deployment was performed. Browser/device acceptance and local checkout reconciliation remain pending.
- `main` remains unprotected; branch rules were not changed.


## 2026-11-03 — Repository diff, audio verification, and Actions preservation

- Compared complete Git trees for `abdelhamidzayansocial-wq/ZayanHardwareWebsite` and `zoba2012ahmed/zayan_hardware`. The second repository has no unique file blobs; all 108 of its blobs are present in the primary repository. The primary has 123 unique blobs; only README.md differs among shared files. No source was copied or removed.
- Verified current primary `main` SHA `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e`: PHP workflow [41577446468](https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/actions/runs/41577446468), Graphify [41577446626](https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/actions/runs/41577446626), and database integration [41577446614](https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/actions/runs/41577446614) all completed successfully.
- The database matrix passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11. Each engine executed `tests/php/draft-audio-publish-integration.php` successfully, covering audio publish metadata, original/rendered media separation, duration mismatch rejection, and rollback preservation.
- Reviewed the standalone `tests/php/audio-wav-policy.php` and `AudioWavPolicy`; an isolated local harness passed valid WAV, invalid RIFF, odd-chunk padding, duplicate chunks, invalid format, duration, trailing bytes, and oversize cases. This standalone test is not yet wired into `php-lint.yml`; tracked as CI-AUDIO-001.
- Confirmed migration 020 is correctly kept in `database/migrations/` until the managed CLI runner is ready. It is not to be replayed on fresh installs or applied to an existing database without a verified schema-at-019 preflight and backup.
- Canonical repository handoff corrected to `abdelhamidzayansocial-wq/ZayanHardwareWebsite`; old `zayanfordesign` references are historical/stale.
- Preserved all GitHub Actions workflows and matrices. No reruns, dispatches, workflow edits, paid usage, migrations, deployments, or live DB operations were performed. Browser/device acceptance remains outstanding.
- Documentation branch: `audit/verify-main-audio-20261103`; PR intentionally not opened until Actions allowance/billing status is confirmed.

## 2026-11-03 — Merge Audio Stage 2 into main

- Integrated audio recording, decoded-source trimming to mono 16 kHz PCM16 WAV, private original/rendered media separation, server-side WAV validation, draft persistence/recovery, and publish/rollback changes from PR #48.
- Direct merge of PR #48 was blocked by conflicts after PR #49 advanced `main`. Created `integration/audio-feature-merge-20261103` with current `main` as first parent and audio feature head as second parent; preserved PR #49 canonical database defaults and omitted duplicate lowercase `plan.md`.
- PR #51 merged into `main` as `7437b190335dc4bffba3d6a542b0372a4e85dbca`. GitHub also marks PR #48 merged through integration commit `ee66711032ebbf3dbc1d1ee2ecab25268a41f87b`.
- 19 files changed, including audio recorder/composer, PHP publishing and WAV policy, schema, migration, docs, tests, and `PLAN.md`.
- Verification: merge response and main/PR state were checked. No tests, GitHub Actions, browser/device acceptance, database integration runs, database migrations, or deployment were performed for the merged baseline. Historical PR #48 CI results predate this merge and are not evidence for it.
- Follow-up: reconcile migration 020 placement with `database/managed_migrations/` policy; run focused PHP/JS and disposable-DB tests; complete browser/device and draft conflict/pending-delete acceptance.

## 2026-11-02 — Merge canonical database configuration and project plan

- Reviewed PR #49's eight-file diff and key runtime/setup references. Confirmed `config/database.php`, `.env.example`, fresh-install instructions, backup/restore examples, and canonical repository handoff.
- Found `zayan_fresh_install_test` only as an isolated disposable database name in the database-migrations workflow; it is intentionally distinct from the owner-confirmed application DB name. Historical fingerprint strings and backup filenames were not rewritten.
- Merged PR #49 into `main` using squash merge. Merge commit: `5d1dcf841db9c1a2fd9af2415bb3d3ea98512f36`.
- Verification: GitHub merge response confirmed success and `main` ref now points to the merge commit. No PHP lint, automated tests, local DB connectivity check, or GitHub Actions were run. Local `.env` and live database were not accessed or changed. Full tracked-tree DB-name audit and local runtime confirmation remain open.

## 2026-11-02 — Repository and database-name consolidation (in progress)

- Owner confirmed `zayanfordesign/ZayanHardwareWebsite` as the canonical GitHub repository and `/opt/lampp/htdocs/zayan_hardware` as the official local project folder.
- Created isolated branch `chore/repository-db-name-consolidation` from `main` at `0d9a2f15645055d958adf583de284c97634d1eb7`.
- Changed the application DB fallback in `config/database.php` and `DB_NAME` in `.env.example` to `zayanhardware_db`. Updated the fresh-install and backup/restore command examples to the same name.
- Corrected the canonical repository reference in `AI_CONTEXT.md` and created `PLAN.md` with the required 12 sections and tracked consolidation tasks.
- Verification: GitHub source edits only. PHP/tests/database checks and GitHub Actions were not run. The owner's local `.env`, database, and filesystem were not accessed or changed.
- Opened draft PR #49: https://github.com/zayanfordesign/ZayanHardwareWebsite/pull/49. latest GitHub check reports mergeable=true; no merge was attempted.
- Remaining: audit every active DB-name reference; inspect and reconcile local zayanv1/zayanv2/backup/temp folders; archive only after verified reconciliation. This branch is not merged or deployed.

## 2026-11-02 — Line-level formatting state in the post composer

- Live Preview now hides Markdown formatting markers on both active and inactive lines; formatted text remains styled while the source markers stay invisible.
- The toolbar reflects the current line's detected style through active button state and `aria-pressed` (bold, heading, bullet, numbered list, quote, inline code, code block, divider).
- Enter starts a plain line after ordinary formatted text, heading, quote, or inline formatting. Bold/inline-code wrappers are closed before the new line when Enter is pressed inside their content.
- Enter continues bullet lists and increments numbered lists; Enter on an empty list item exits the list.
- List continuation preserves the list marker but does not carry bold/inline-code styling into the next item.
- Verification: source review only. The editor bundle still needs a local `npm run build:editor`; browser/mobile behavior and save/render round-trip are not yet verified. No GitHub Actions were triggered.
- Status: implemented on `feat/line-style-toolbar-state`; not merged or deployed.

## 2026-11-02 — Disable mobile pinch-to-zoom globally

- Updated the shared `app/views/layouts/head.php` viewport declaration with `maximum-scale=1` and `user-scalable=no`.
- Because both authenticated and guest layouts include this shared head, the setting applies across all application pages, including login and registration.
- No JavaScript zoom-blocking listeners, CSS touch restrictions, routes, database, or user content were changed.
- Verification: source-level change only; browser/mobile Safari and Android runtime behavior has not been tested. Browser accessibility settings may override viewport zoom restrictions.
- Status: implemented on `feat/disable-mobile-pinch-zoom`; not merged or deployed. GitHub Actions were not triggered due to the current usage-cost restriction.

## 2026-11-01 — Bounded multi-command admin diagnostics and SSH privilege boundary

- Added up to 8 separate allowlisted commands per batch (300 characters per line, 1,800 total), 10 batches/minute, bounded output, CSRF, active-admin revalidation, and audit events.
- No shell interpreter, arbitrary command execution, file mutation, package installation, `sudo`, or `su` is available in the web console.
- Documented direct SSH over Tailscale for sudo operations; the password remains in the SSH TTY and never enters PHP.
- Added `tests/php/admin-terminal-policy.php` and wired it into PHP CI. After fixing PHP exception-name escaping, terminal output newlines, and literal test markers, exact implementation commit `bf6950a395adc33849f5cff2237050e7246d9bcf` passed PHP syntax + focused policy tests, Graphify, and the full MySQL 8.0 / MariaDB 10.4.32 / MariaDB 10.11 integration matrix. Browser/mobile runtime and host SSH setup remain unverified.
- No schema, routes, user content, uploads, or host SSH/Tailscale/sudoers settings changed. Merged into `main` via PR #44 (merge commit `32a73406a19620d81b763920aca5b0423629283a`); deployment has not been performed.

## 2026-11-01 — Establish Zayan Hardware cream-and-green brand identity

- **Type:** UI / Design system / PWA / Documentation
- **Summary:** Introduced the warm cream and ivory foundation with workshop green as the primary brand color, orange for the strongest calls to action, and cyan/yellow/purple as restrained category accents.
- **Implementation:** Centralized semantic palette tokens in `public/css/tokens.css`; migrated primary page, component, technical discussion, responsive focus, and PWA guide accents away from the legacy blue theme. Updated browser/PWA theme colors and launcher icons.
- **Documentation:** Added [Brand Identity](docs/BRAND_IDENTITY.md) and linked it from README and the AI handoff.
- **Scope:** Styling, browser theme metadata, and PWA artwork only. No routes, database schema, technical posts, attachments, or application behavior intentionally changed.
- **Verification:** Source edits committed on `brand/cream-green-identity`. Static source review remains in progress; PHP/JS tests, CI, browser/mobile runtime, and deployment have not been run or claimed.
- **Status:** Implemented on an isolated branch; not merged or deployed.

## 2026-11-01 — Establish managed migration ledger baseline for fresh installs

- **Type:** Database / Migration safety / CI / Documentation
- **Summary:** Added the managed migration ledger schema and an explicit fresh-install baseline marker. The marker is created only by the consolidated empty-database install and is never inferred for existing installations.
- **Code areas:** `database/fresh_install.sql`, `.github/workflows/database-migrations.yml`, `app/controllers/AdminTerminalController.php`, `docs/MIGRATION_READINESS.md`.
- **Database:** Fresh installs gain `app_migration_ledger`; no existing database was accessed or changed. Historical migrations 000–019 remain untouched.
- **Safety:** The admin preflight validates the ledger structure, exact baseline identity/checksum, and unresolved execution states using read-only queries. Existing databases without the managed ledger remain blocked.
- **Verification:** Pending PR CI on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11; no live database or private media was used.
- **Status:** Implemented on an isolated feature branch; awaiting CI and review.

## 2026-11-01 — Read-only migration readiness preflight

- **Type:** Database / Admin diagnostics / Safety / Documentation
- **Implementation:** Added `db preflight` to the restricted admin console. It reports the selected database and server, detects duplicate three-digit historical migration prefixes, checks for a supported ledger, and distinguishes an empty database from an existing database with unknown migration history.
- **Safety:** Preflight is read-only. It does not execute SQL, create/backfill a ledger, infer applied migrations, or authorize replaying historical SQL. The browser console remains non-executing.
- **Historical finding:** The legacy migration directory contains duplicate `002` filenames. The consolidated `database/fresh_install.sql` is for a newly created empty database only; historical files 000–019 are not an automatic execution queue.
- **Documentation:** [Migration readiness and safe upgrade policy](docs/MIGRATION_READINESS.md).
- **Verification:** Source review only; PHP lint, automated tests, CI, and browser/runtime checks are pending. No owner database or private media was accessed or modified.

## 2026-11-01 — Read-only database and migration diagnostics in admin console

- **Type:** Database / Admin diagnostics / Security / Documentation
- **Summary:** Added database inspection commands to the restricted administrator console: `db status`, `db tables`, and `db migration <filename.sql>`.
- **Behavior:** Reports the connected database/server, numbered migration files, table/view names, and recorded migration filenames only if a supported `schema_migrations` ledger exists. When no ledger exists, applied state is explicitly UNKNOWN rather than guessed.
- **Safety:** All commands are read-only. No SQL input, migration execution, ledger creation/backfill, schema mutation, or fresh-install execution is exposed through the browser.
- **Verification:** Source review only at this point. PHP lint, automated tests, CI, and browser/runtime checks have not yet been run for this feature.
- **Documentation:** [Admin database diagnostics](docs/ADMIN_DATABASE_DIAGNOSTICS.md).
- **Status:** Implemented on feature branch; pending review and verification. No database was accessed or modified during implementation.

## 2026-11-01 — Simplify the logged-out header help navigation

- **Type:** UI / Navigation / Accessibility
- **Summary:** Replaced the guest header's expandable help/policies dropdown with a direct **مركز المساعدة** link.
- **Header:** The logged-out public header now contains only the brand, direct Help Center link, and sign-in link. The slide-down menu, secondary help/report links, and duplicate policies/privacy header link were removed.
- **Policies:** The existing policies/privacy link remains in the guest footer and the site's other policy entry points; no policy page or route was removed.
- **Verification:** Source-level change only. PHP/JS syntax checks and browser/mobile runtime checks have not yet been run for this branch.
- **Status:** Implemented on a feature branch; merge and deployment status are tracked by PR #26.

## 2026-10-31 — Single-file fresh database schema and GitHub cleanup

- **Type:** Database / CI / Repository hygiene / Documentation
- **Fresh install:** Added `database/fresh_install.sql`, a single SQL entry point consolidating the complete schema represented by migrations 000–019. The duplicate terms-table migration is omitted; first-admin auto-promotion is removed from the new-install path and remains an explicit guarded owner CLI operation after registration.
- **CI:** Updated the database integration workflow to execute the consolidated SQL file on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11, then run the existing schema-object, foreign-key, retention-trigger, bootstrap, and feature integration checks. Exact-head results are pending.
- **Documentation:** Updated `database/FRESH_INSTALL.md`, README, current state, and completion plan. The numbered migrations remain as historical incremental migration records and must not be replayed on top of the new consolidated schema.
- **GitHub hygiene:** Confirmed zero open PRs and zero open issues. Added a one-time path-scoped Actions workflow targeting only the 26 reviewed superseded branch refs; it preserves `main`. Branch deletion is pending workflow completion and live-ref verification.
- **Safety:** No live database, media tree, or deployment was changed. The consolidated SQL is for a newly created empty database only.
- **Status:** Implemented on `main`; branch cleanup completed and live verification shows only `main`. The complete single-file fresh-install and integration matrix passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11 (run [41240801466](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41240801466)). PHP and Graphify also passed on the same exact `main` head.
  
# Zayan Hardware — Update Log
## 2026-11-01 — Brand identity self-review and accessibility pass

- **Type:** UI / Brand system / Accessibility
- **Review:** Rechecked the complete stylesheet set loaded by the shared layout, including the post composer, discussion view, PWA guide, registration wizard, public header, and shared components.
- **Corrections:** Migrated remaining legacy blue/gray fallbacks and status colors to semantic brand tokens; aligned composer warnings and media overlays; fixed the sign-in action so its hover state remains legible; centralized success, warning, danger, and neutral surfaces.
- **Contrast:** Added accessible CTA foreground and orange-text variants. The supplied orange #D75421 uses near-black text on the CTA surface; the darker hover orange #B94418 uses white text. Muted text now uses #6B6D65 while the supplied decorative gray remains available as --color-brand-gray.
- **Static checks:** Reviewed all eight CSS files loaded by the shared layout; brace counts balance and the targeted legacy palette values are absent from those files. No PHP/JS test suite, CI workflow, browser rendering, mobile/PWA acceptance, or deployment was run in this review.
- **Status:** Changes remain isolated on brand/cream-green-identity; no PR was opened and main was not changed.


## 2026-10-31 — Skill-test input and answer-exposure hardening

- **Type:** Security / Tests / CI
- **Summary:** Recovered the unmerged skill-test validation work and rebased it cleanly on the consolidated `main` baseline.
- **Implementation:** Admin-authored JSON is capped at 256 KiB and normalized to a whitelist; questions/options/correct-answer keys are bounded and cross-validated. Public skill-test DTOs expose only question/options/index. Stored question structures are validated before use; inactive skill domains cannot display or accept attempts. Unknown, oversized, and non-string answers are normalized to empty before scoring and persistence.
- **Tests:** Added `tests/php/skill-test-input-integration.php` to the disposable MySQL/MariaDB integration workflow. It checks answer redaction, malformed question lists, oversized unknown answers, bounded attempt history, and inactive-domain rejection.
- **Merge:** PR #19 merged into `main` as `bf871bba8de078588a0d17778ed4520199188f96`.
- **Verification:** Exact head `d58282608187d5cbd5af59c66c332b2a7394b20e`: [database matrix 41239306049](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41239306049), [PHP syntax 41239306080](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41239306080), and [Graphify 41239306068](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41239306068) all passed.
- **Safety:** No migration, owner database, existing attempt, or skill rating was changed. Test fixtures run only in `zayan_fresh_install_test`.
- **Status:** Merged and CI-verified; broader application-wide input/output security review remains open.


## 2026-10-31 — Consolidate the development baseline on main

- **Type:** Integration / Security / Database / Documentation
- **Summary:** Merged the accumulated product feature stack plus Phase 1 reliability and Phase 2 session/CSRF security baselines into the single authoritative `main` branch.
- **Code areas:** Profiles/avatars, personal help and private attachments, drafts/audio/image composer, device catalog, technical content preservation, migrations 000–019, session invalidation, admin updater hardening, Graphify, CI workflows, tests, and release documentation.
- **Database:** Migration 019 is included and CI-tested on disposable MySQL/MariaDB databases. It has not been applied to the owner's local database.
- **Safety:** PR #17 merged as `94ad4e077de6d0698ca1f2dad138a9fa9ada62cf`; PR #18 merged as `dadddde53f394a0fe353b575ec13dbeb85749f6e`. No live database, private-media tree, or hosted deployment was modified. The account-anonymization CLI remains removed; no worker or cron is approved.
- **Verification:** Phase 1 head `4bf013f81fc71bc32f8b221fefc1c778d00419d8`: [PHP 41238247509](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238247509), [Graphify 41238247478](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238247478), [database matrix 41238247686](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238247686) all passed. Phase 2 head `c23dde25f2bee53068c85e775ca56fa93f52e0a9`: [PHP 41238382181](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238382181), [Graphify 41238382162](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238382162), [database matrix 41238382193](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238382193) all passed.
- **Remaining gates:** Owner database backup restore, private-media sample restore, exhaustive manual authorization/SQL/XSS/upload/recovery review, browser/mobile/PWA acceptance, and deployment are not complete. The local Kali worktree remains dirty and must be reconciled without discarding its files.
- **Status:** Unified development baseline merged into `main`; not deployed and not yet declared production-ready.



## 2026-10-31 — Phase 1 CI reverified after authorization regression additions

- **Type:** Tests / Security / Database / Documentation
- **Summary:** Re-ran the complete Phase 1 workflow set on the latest branch head after adding object-level authorization regression coverage for technical posts, replies, diagnostic updates, and private-help participants. All current-head workflows completed successfully.
- **Code areas:** `tests/php/issue-authorization-integration.php`; `tests/php/help-request-media-integration.php`; existing Phase 1 PHP, logging, database migration, backup/restore, and Graphify workflows.
- **Database:** No owner database was changed. Fresh-install migrations 000–018 and disposable backup → gzip/checksum → restore → schema-object/row-count comparison passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11.
- **Safety:** CI used disposable databases and temporary storage only. It did not restore or modify the owner's database, private media, or deployment.
- **Verification:** Current Phase 1 head `c35c71f39d0702178d8dc9aad041d247b29c29b1`: [PHP workflow 41238036009](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238036009) passed; [Graphify workflow 41238036104](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238036104) passed; [database matrix 41238036402](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41238036402) passed all three engines. Graphify scanned 151 files, found 72 routes and 698 nodes/1,637 edges; 5 dynamic JavaScript API call sites remain unresolved by static matching and are documented for manual review.
- **Remaining blockers:** Owner-machine database restore, separate private-media backup/sample restore, real Apache `daemon` log-write permissions, and browser/PWA runtime checks are not proven by CI.
- **Documentation:** [Current state](docs/CURRENT_STATE.md) · [Completion plan](docs/COMPLETION_PLAN.md) · [Graphify guide](docs/graphify.md) · [AI handoff](AI_CONTEXT.md).
- **Status:** Phase 1 automated CI gate passed on the current head; Phase 1 remains open pending owner-machine acceptance. PR #17 remains a draft targeting `main`; no merge or deployment is claimed.

## 2026-10-31 — Phase 2 exact-head CI passed; local Apache/updater checks recorded

- **Type:** Verification / Security / Infrastructure / Documentation
- **Summary:** Verified the three Phase 2 workflows on exact commit `889dd99c74824674789a138bfc7dd3b9dd30444e`; recorded local Apache log-directory and updater-policy findings.
- **Code areas:** Documentation only in this checkpoint; no application code or local machine files changed.
- **Database:** No migration applied to the owner's local database. Migration 019 remains part of the branch's tested fresh-install/integration workflow only.
- **Safety:** All three exact-head workflows passed: [PHP syntax/security](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41222933680), [Graphify](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41222933760), and [database migration integration](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41222933686). Locally, Apache runs as `daemon`, but `storage/logs` is `root:root 0775` and daemon cannot write to the directory; existing log files are `daemon:daemon 0660`. The daemon sudoers rule is limited to the fixed updater script as user `a`. The script must not be run against the current dirty non-main checkout.
- **Verification:** Exact-head CI passed. Local log-directory write failure and updater policy were verified by owner-run read-only commands. No permissions, sudoers, database, files, or local Git state were changed.
- **Documentation:** [Current state](docs/CURRENT_STATE.md) · [Completion plan](docs/COMPLETION_PLAN.md) · [POST route security matrix](docs/SECURITY_POST_ROUTE_MATRIX.md).
- **Status:** Phase 2 CI-verified at the recorded commit; Phase 2 security review and local acceptance remain open.

---

## 2026-10-31 — Phase 2 starts: session revocation and POST CSRF matrix

- **Type:** Security / Authentication / Tests / Documentation / Database
- **Summary:** Hardened login information disclosure, made account/password/role lifecycle transitions revoke previous sessions, closed the in-flight stale-password rehash race, protected the admin updater, and added automated CSRF/authorization regression gates.
- **Code areas:** `AuthService`, `AuthController`, `User`, `AdminUserController`, `AccountController`, `AccountRetentionService`, `AdminUpdateController`, `RateLimiter`, migration `019_session_version_invalidation.sql`, session/login/account-policy/admin-update/POST-CSRF tests, Graphify JavaScript route map, and PHP/database workflows.
- **Database:** Migration 019 adds `users.auth_version` (default 1). It is included in the fresh-install sequence and disposable database workflow. It has **not** been applied to the owner's local database.
- **Safety:** Public login errors do not disclose suspended-account status. Password reset, suspension/ban/reactivation, role change, deletion request, and identity anonymization increment the auth version. Old sessions remain invalid after reactivation; an in-flight old-password login cannot overwrite a newer password hash. Existing sessions without the version must sign in again after the migration is deployed.
- **Verification:** Earlier Phase 2 CI runs passed the PHP/Graphify/database baseline through migration 019, but later commits added admin-update hardening, generic login error checks, and account state/role session invalidation. The latest exact-head workflows are pending. Do not mark the newest changes tested until all current-head jobs pass.
- **Documentation:** [Completion plan](docs/COMPLETION_PLAN.md) · [Current state](docs/CURRENT_STATE.md) · [POST route security matrix](docs/SECURITY_POST_ROUTE_MATRIX.md) · [Security hardening](docs/security-hardening.md) · [JavaScript route map](docs/javascript-api-route-map.md).
- **Status:** Implemented on `phase2/security-graphify-20261031`; tests pending; not merged to `main` or deployed.

---

## 2026-10-31 — Phase 1 CI gate passed on MySQL/MariaDB matrix

- **Type:** Tests / Database / Logging / Infrastructure
- **Summary:** Completed the first full Phase 1 automated verification after the repository became public. Added an isolated real-HTTP access-log regression test; corrected the standalone Bearer redaction boundary after its test exposed a regex match against an event label.
- **Code areas:** `tests/php/logging-http-access.php`; `tests/php/logging-exception-redaction.php`; `app/core/App.php`; `.github/workflows/php-lint.yml`; `bin/compare-database-schema.php`; `.github/workflows/database-migrations.yml`.
- **Database:** No migration applied to the owner's database. Fresh-install migrations 000–018 and disposable backup/restore/metadata/row-count comparison passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11.
- **Safety:** CI used disposable synthetic databases and temporary storage roots. No live database, private-media tree, or deployment was modified. Technical-content retention, media recovery, and account-anonymization integration tests passed in the database matrix.
- **Verification:** Commit `5723fb26f02d14a0d66cc5db43093a8fd1a08aab`: PHP workflow [41219585375](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41219585375) passed; Graphify workflow [41219585292](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41219585292) passed; database matrix [41219585295](https://github.com/abdelhamidzayan/ZayanHardwareWebsite/actions/runs/41219585295) passed all three engines and all steps. The local owner database restore, separate private-media archive/sample restore, and actual Apache `daemon` permissions remain unverified.
- **Documentation:** [Completion plan](docs/COMPLETION_PLAN.md) · [Current state](docs/CURRENT_STATE.md) · [Backup/restore runbook](docs/DATABASE_BACKUP_RESTORE.md) · [Storage recovery triage](docs/STORAGE_RECOVERY_RUNBOOK.md).
- **Status:** Phase 1 automated CI gate passed; owner-machine acceptance remains pending. PR #17 remains a draft; nothing is merged to `main` or deployed.

---

## 2026-10-31 — Phase 1: backup/restore gate, schema comparator, and logging hardening

- **Type:** Database / Infrastructure / Security / Tests / Documentation
- **Summary:** Added a read-only schema/row-count comparison CLI, expanded log redaction for Authorization/Cookie headers, bearer/query tokens, and session IDs, plus retention coverage, added a disposable backup/restore/checksum/compare step to the three-engine migration workflow, and documented safe triage for pending storage recovery tasks.
- **Code areas:** `bin/compare-database-schema.php`; `app/core/App.php`; `tests/php/logging-exception-redaction.php`; `.github/workflows/database-migrations.yml`.
- **Database:** No migration added or applied by this checkpoint. The GitHub workflow creates a new disposable restore-test schema for each CI job; it does not target the owner's database.
- **Safety:** Comparator uses read-only information_schema queries and SELECT row counts. Restore flow creates a new target and intentionally does not overwrite an existing database. Raw Authorization/Cookie headers, bearer values, access/refresh/id/general token values are redacted before log output.
- **Verification:** GitHub source files and workflow configuration were fetched and reviewed. PHP lint, isolated log test, database restore matrix, and runtime checks have **not yet been executed** on this branch. The previous PR #16 CI runs executed zero steps due to exhausted Actions minutes; recheck usage before triggering new runs.
- **Documentation:** [Completion plan](docs/COMPLETION_PLAN.md) · [Current state](docs/CURRENT_STATE.md) · [Backup/restore runbook](docs/DATABASE_BACKUP_RESTORE.md) · [Storage recovery triage](docs/STORAGE_RECOVERY_RUNBOOK.md) · [README](README.md).
- **Status:** Implemented on `phase1/foundation-reliability-20261031`; not yet test-verified, merged, or deployed.

---

## 2026-10-31 — Start the three-phase completion program

- **Type:** Project planning / Infrastructure
- **Summary:** Established three controlled completion phases: (1) database, data integrity, and operational reliability; (2) security, account lifecycle, and Graphify/dependency integrity; (3) UI, PWA, cross-device acceptance, and final readiness. Phase 1 is now active.
- **Code areas:** Documentation and verification workflow only at this checkpoint.
- **Database:** No migration was applied and no live database was modified.
- **Safety:** PR #16 was confirmed merged into `audit/content-retention-consistency` at `098442813eb5a55e96d5fff27ce127f9b5f08591`; this did not merge to `main` or deploy. Phase 1 is isolated on `phase1/foundation-reliability-20261031`.
- **Verification:** GitHub API confirmed PR #16 merged and the current workflow configuration. The latest recorded CI runs on the merged PR head executed zero steps because the included Actions minutes were exhausted. No current-head application test is claimed as passing.
- **Documentation:** [Three-phase completion plan](docs/COMPLETION_PLAN.md) · [Current state](docs/CURRENT_STATE.md).
- **Status:** Plan documented; Phase 1 in progress. Not a release or deployment.

---

This is the chronological record of meaningful project changes. New entries go **at the top**, newest first.

### 2026-12-21 — Auto-integrate repair steps and enlarge image picker

- **Type:** UI / Documentation
- **Summary:** The repair-step editor now appears automatically beneath the fault description inside the same cream-colored field surface. The final step row carries a plus action to append the next step; earlier rows carry delete actions. A new step cannot be added while any existing step is blank or whitespace-only; the first empty field receives focus and a validation message. The separate add-step control is removed. The image picker is a larger square plus tile directly below the «الصور» heading.
- **Code areas:** `app/views/issues/create.php`, `public/js/post-composer.js`, `public/css/post-composer.css`.
- **Database:** None.
- **Safety:** Existing `steps[]` request field, 30-step cap, 2,000-character per-step limit, image validation, upload ordering, and server-side authorization remain unchanged.
- **Verification:** Source-level assertions and JavaScript syntax check pending; browser/mobile interaction and upload persistence have not been run.
- **Documentation:** [Post composer](docs/post-composer-and-drafts.md) · [Current state](docs/CURRENT_STATE.md) · [Architecture map](docs/architecture-code-map.md).
- **Status:** Implemented on feature branch; not merged or deployed.



## Rules for keeping this log useful

- Record completed features, behavior changes, important bug fixes, schema changes, security changes, and meaningful infrastructure changes.
- Keep entries factual and concise. Do not list every command, temporary experiment, or routine formatting change.
- Mention the affected code areas and link the relevant feature/design/migration document.
- State database impact explicitly: none, migration added, migration applied to a named environment, or not verified. A migration file existing does not mean it has been applied.
- Record tests by their actual result. Separate implemented, locally tested, CI-tested, runtime-verified, and deployed.
- Never describe a draft PR as merged, a branch as deployed, or an unrun test as passing.
- Do not include secrets, credentials, private member data, raw logs, or backup contents.

## Entry format

Use this format for future updates:

### YYYY-MM-DD — Feature or change title

- **Type:** Feature / Fix / Security / Database / UI / Infrastructure / Documentation
- **Summary:** What changed and why.
- **Code areas:** Main files, services, controllers, models, routes, views, or assets affected.
- **Database:** Migration/table/index/FK impact, or `None`.
- **Safety:** Authorization, privacy, content-retention, upload, or other relevant considerations.
- **Verification:** Exact tests/checks run and their results. Clearly list anything not run.
- **Documentation:** Links to updated feature, architecture, or setup documents.
- **Status:** Implemented / Tested / Runtime-verified / CI-verified / Deployed — only the states supported by evidence.

---

## 2026-10-31 — Establish AI handoff and feature documentation workflow

- **Type:** Documentation
- **Summary:** Added a consistent handoff path so future developers and AI assistants can understand the existing project before changing it. Established this update log and a concise current-state page, plus a reusable AI start prompt.
- **Code areas:** Documentation only. No PHP, JavaScript, CSS, SQL, migration, or runtime behavior changed in this entry.
- **Database:** None.
- **Safety:** Existing data-preservation, branch-safety, and contributor rules remain authoritative in `AGENTS.md`.
- **Verification:** Documentation links and paths were checked against the repository tree on this branch. No application tests were required because application code was not changed.
- **Documentation:** [AI context](AI_CONTEXT.md) · [Current state](docs/CURRENT_STATE.md) · [AI start prompt](docs/AI_START_PROMPT.md) · [Architecture map](docs/architecture-code-map.md).
- **Status:** Documentation files added/updated on branch `docs/ai-handoff-and-feature-log-20261031`. This is not a merge to `main`, not a deployment, and not an application-code release.

- 2026-10-31: Verified Apache log directory ACL locally. Removed `other` access from the log directory access/default ACL and `permission-test.log`; two create-file tests as `daemon` succeeded and new files inherited `other::---`. No ownership or broad mode changes.


## 2026-10-31 — Object-level authorization regression expansion

- Extended `tests/php/issue-authorization-integration.php` to reject cross-user edits and soft-deletes of technical posts, edits/deletes of another author's replies, unauthorized diagnostic creation/edit/delete, and accepting a solution on another member's help request. Existing moderator/admin result-review and self-vote protections remain covered.
- Extended `tests/php/help-request-media-integration.php` to verify requester/helper access to private request and attachment metadata, reject a nonparticipant, and reject a nonparticipant attachment write.
- These are focused model/service integration cases, not a claim that every POST route has exhaustive end-to-end authorization coverage. The remaining route-by-route authorization review stays open until all handlers and state transitions are reconciled.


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


### Composer single-field consolidation — 2026-12-21
- Replaced the separate «الاسم» and «العطل» cards with one main «تفاصيل المنشور» field directly below the post-type selector. The optional device/part name and fault description are clearly labeled within the same shared surface and use one section marker.
- Kept the image attachment section directly beneath the main field so selected image previews appear below the complete name/fault/steps editor.
- Changed the top-right exit control from an external-link glyph to a plain directional arrow while retaining its accessible Arabic label and destination.
- Verification: 12/12 focused source assertions passed and JavaScript syntax compilation passed. Browser/mobile rendering and upload persistence remain unverified.


### 2026-12-27 — Isolate confirmed-rollback recovery assertion

- **Type:** Fix / Testing
- **Summary:** Changed the ContentWrite integration test to compare pending ambiguous-commit recovery-task counts before and after the confirmed-rollback scenario. This prevents historical recovery records from causing a false failure while still detecting a task created by the scenario.
- **Code areas:** `tests/php/content-write-integration.php`.
- **Database:** None. Existing recovery records are preserved.
- **Safety:** No recovery task is deleted, modified, or marked complete; the ambiguous-commit scenario continues to verify its task by the exact issue aggregate ID.
- **Verification:** Read-only inspection of `zayan_fresh_install_test` found one pre-existing pending task (ID 2, issue 11). Updated test has not yet been run locally; GitHub Actions were not triggered.
- **Documentation:** `PLAN.md` · `docs/CURRENT_STATE.md`.
- **Status:** Test correction prepared on `fix/issue-content-type-validation-20261227`; runtime verification pending.


### 2026-12-27 — Isolate ContentWrite reputation fixtures

- **Type:** Fix / Testing
- **Summary:** ContentWrite integration now creates a uniquely named synthetic owner per run rather than reusing integration_admin (user ID 1). This keeps the initial zero-reputation assertion deterministic and prevents test runs from accumulating reputation events on the shared admin fixture.
- **Evidence:** Read-only inspection found 71 existing events for user 1 (70 positive test fixtures and one confirmed-violation fixture), with a net reputation score of 6.50.
- **Data safety:** Existing users and reputation events are preserved; the test uses a fresh user ID for its reputation scenarios.
- **Verification:** PHP lint and ContentWrite integration rerun are pending on the owner machine. GitHub Actions were not triggered.
- **Status:** Prepared on `fix/issue-content-type-validation-20261227`; PR #35 remains draft.


### 2026-12-27 — ContentWrite integration verified

- **Verification:** Owner reported PHP lint passed for `tests/php/content-write-integration.php`.
- **Integration result:** `Content-write integration passed: atomic writes, private media recovery, workshop publishing and likes.` Exit code: 0.
- **Fixture correction:** The synthetic owner username now fits the schema's `VARCHAR(20)` limit (`cw_` plus 16 random hexadecimal characters).
- **Warning:** The application logger still reports that it cannot write `storage/logs/app-2026-12-27.log`; the integration test nevertheless completed successfully. Logger permissions remain a separate investigation.
- **GitHub Actions:** Not triggered.


### 2026-12-27 — Focused integration and policy batch passed

- **Result:** Owner ran 13 tests against `zayan_fresh_install_test`; all 13 returned exit code 0.
- **Coverage:** Issue authorization, reply tombstones, device catalog moderation, personal-help media transactions/recovery, auth session invalidation, admin roster invariants, rate limiting/API consistency, upload validation, log redaction, HTTP access logging, POST CSRF policy (45 routes), and public route policy.
- **Warnings:** Help-request media test emitted logger file-write warnings, but completed successfully. Logger filesystem access remains a separate issue.
- **Excluded:** Account-retention integration was not run pending isolated review of its schema/data mutations.
- **CI:** GitHub Actions not triggered.
