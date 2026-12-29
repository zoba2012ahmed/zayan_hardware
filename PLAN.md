# Zayan Hardware — Project Plan

> Single source of truth for project status, active work, backlog, bugs, decisions, verification, and next priority. Updated: 2026-12-27.
> Active post-details extension branch: `feat/post-details-full-experience-20261226` (stacked on PR #33; responsive details/sidebar, Post ID copy, owner-only outcome badges, status history/reopen, numbered comments, sorting/search, comment likes/private liker lists, owner/admin pinning, post likes/bookmarks/follow, aggregate engagement stats, AJAX infinite-scroll pagination, live comment/status polling, and new-comment indicator added; full scope remains in progress).
> Post details/discussion refinement: `feat/post-discussion-closure-20261223` (compact RTL details, owner menu/edit/delete/closure, accepted/manual solution, visitor report/copy, always-open comments, safe @mentions and one attachment; verification pending).
> Post composer refinement: `feat/post-composer-reference-layout-20261221` (unified name/fault/steps/gallery field, 100-character concise inputs, multi-image selection with primary-image actions, centered heading, compact mobile type choices, softened publish CTA and green focus treatment; local browser review pending).
> Composer and workshop media UX refinement: `fix/composer-workshop-media-ux-20261219` (image-first «طاولتي» upload, complete composer quick navigation, accessible selected-image feedback; review pending).
> Profile compatibility fixes: `fix/profile-missing-issue-likes-20261219` and `fix/profile-reputation-schema-drift-20261219` (review pending; no local DB change).
> Composer interaction fix: `fix/composer-js-not-loading-20261219` (missing deferred script include in authenticated layout; review pending).
> Focused bug-fix branch: fix/issue-feed-parse-error-20261219-r2, based on feat/local-database-update-20261218 at a4ae8c4e0c692a1cdcd1ae1700abd4fa6a3a1120.
> Active feature branch: `feat/local-database-update-20261218` (local DB updater work; based on `feat/member-workshop-profiles-20261218`); PR #8 was merged into `main` as `d1707300b60f0668a9ca6ebc0982411a27149c9b`.
> Working repository: `zoba2012ahmed/zayan_hardware`; default branch: `main`. Upstream snapshot: `abdelhamidzaysocial-wq/ZayanHardwareWebsite` at `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e`. Target baseline before sync: `7ec6c4844df85be07573e29e10debba557871880`; synchronized target main: `f187904361df51cd9e9d589b1acd228b81cb63d0` (PR #1); task documentation head: `0ace3e315ad520ea68955f9bce3203a0d9460b5e`.

## 1. Project Overview

- Product: Zayan Hardware — Arabic-first RTL technical community for mobile hardware repair, board-level diagnosis, measurements, schematics, and repair outcomes.
- Stack: PHP 8.2+ MVC, MySQL/MariaDB, vanilla JavaScript/CSS, PWA/Web Push.
- Public document root: `public/`.
- Product boundaries: no CRM/customer management or mobile software-repair scope without explicit owner approval.
- Development-data lifecycle (owner decision, reconfirmed 2026-12-18): the current local XAMPP database is experimental/pre-launch; the owner explicitly authorizes dropping/replacing its existing contents and creating a fresh database from `database/fresh_install.sql`. Preserving old experimental rows is not required. Before execution, verify exact local project path, DB host/port, and active `DB_NAME`; stop if the target is ambiguous or not the local experimental database. This authorization never applies to hosted/shared/production databases or future customer data.

## 2. Current Architecture

- Request flow: `public/index.php` → Core bootstrap/router → Controllers → Services/Models → PDO database → Views.
- Route declarations: `config/routes.php`.
- Runtime configuration: `config/database.php` reads `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` through `App::env()`.
- Canonical intended database name: `zayanhardware_db`.
- Environment template: `.env.example`; real `.env` is local/private and must never be committed or exposed.
- Private uploads/logs remain outside `public/`; the branch includes a controlled CLI-only forward updater for the local XAMPP database; each pending SQL update is backed up and checksum-recorded. The canonical fresh-install schema is imported only into a new empty database.
- Fresh install: `database/fresh_install.sql` only against a newly created empty database. Existing-database adoption requires backup, isolated restore, schema comparison, and explicit reviewed plan.

## 3. Current Project Status

- The full post-details extension is in progress on `feat/post-details-full-experience-20261226`, based on PR #33 head `e952a7a3b5706b51225c256f0a7de38cb856149e`; it is not merged or deployed. The initial implementation adds a responsive sidebar, copyable Post ID, owner-only comment outcome badges, public status history, and owner reopen behavior.
- PR #8 was merged into `main` as `d1707300b60f0668a9ca6ebc0982411a27149c9b`. The merged baseline has the single direct-publish composer, no draft persistence, no incremental SQL/migration runner/ledger, and one 36-table canonical fresh-install schema. New profile/workshop work is isolated on `feat/member-workshop-profiles-20261218`.
- PR #49 (`chore/repository-db-name-consolidation`) was squash-merged on 2026-11-02. It sets the DB default and sample environment to `zayanhardware_db`, aligns fresh-install and backup/restore examples, corrects the canonical repository reference, and adds this plan.
- Merge is source-control completion only; local `.env`, actual DB existence/connectivity, and local workspace state remain unverified.
- Owner's local checkout and folders under `/opt/lampp/htdocs/` are not accessible through the current GitHub connection. Local workspace inventory, data reconciliation, and archive/removal remain unverified and unperformed.
- No local XAMPP database has been changed by the GitHub updater work. Owner explicitly reconfirmed on 2026-12-18 that the current experimental local database may be dropped and recreated; exact target verification is still a mandatory precondition. The current feature branch's PHP, Graphify, and fresh-install database CI results are recorded under DB-RESET-ARCH-001; local browser/runtime acceptance remains pending.

## 4. Active Tasks

### POST-DETAIL-MODAL-001 — Open feed post details in a social-style modal

- **ID:** POST-DETAIL-MODAL-001
- **Title:** Open a post and its full discussion in a responsive popup from the feed
- **Description:** Make the post text and comment-count entry points open the existing complete post-details experience in a focused modal over the community feed. Keep the standalone details URL available, and reuse the current server-rendered details page in a same-origin iframe so comments, replies, attachments, emoji, likes, edit/delete, moderation, polling, and CSRF-protected forms retain their existing behavior inside the popup.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:**
  - Clicking the post excerpt text or comment count opens a native accessible dialog; ordinary author/profile/audio interactions remain independent.
  - The modal is centered and bounded on desktop and full-screen on narrow mobile screens, with a clear close control and Escape support.
  - The existing details page loads inside the modal without duplicate site header/navigation; its full discussion, composer, media viewer, and existing controls remain available.
  - Existing details URLs continue to work as standalone pages and links/forms inside the iframe remain in the popup context.
  - Closing the modal stops its iframe activity; opening a different post loads the requested post without stale discussion state.
  - No route, database, schema, authorization, CSRF, or upload-policy changes.
- **Dependencies:** POST-DETAILS-FULL-001, POST-DETAILS-ICON-FIRST-UX-001, existing issue details page and social feed card.
- **Affected Files:** app/views/partials/issue-card.php, app/views/feed/index.php, public/js/post-modal.js, public/css/issue-discussion.css, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, docs/post-details-discussion.md, AI_CONTEXT.md.
- **Test Results:** Focused source-contract checks and JS syntax checks pending; PHP lint and owner-side desktop/mobile XAMPP browser acceptance pending. No database/schema changes; GitHub Actions not triggered.
- **Commit/PR:** Branch feat/facebook-style-post-modal-20261229, based on feat/comment-composer-fixed-toolbar-20261229; PR creation pending.
- **Implementation Notes:** The modal embeds the existing same-origin details route rather than duplicating its large PHP view or reimplementing its AJAX and security-sensitive interactions. The parent feed only owns modal open/close; all post actions remain served by the existing details application.

### COMMENT-COMPOSER-FIXED-TOOLBAR-001 — Fixed comment composer and icon toolbar

- **ID:** COMMENT-COMPOSER-FIXED-TOOLBAR-001
- **Title:** Simplify comment/reply composer with fixed field and icon controls
- **Description:** Replace emoji glyph controls with clear smile and paperclip SVG icons, keep emoji selection in an accessible picker, open the existing file chooser from the attachment icon, and keep compact comment/reply textareas at a fixed height without a resize handle.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:**
  - Compact comment/reply fields have a fixed height, no resize handle, and internal scrolling for longer text.
  - Emoji and attachment controls are clear SVG icon buttons with Arabic accessible names and tooltips.
  - Emoji picker opens/closes from the smile button, inserts at the caret, updates aria-expanded, closes on outside click, and supports Escape.
  - Paperclip opens the existing attachment picker; selected media preview and remove behavior remain available.
  - Existing attachment limits, content tokens, CSRF, form actions, validation, and upload policy remain unchanged.
  - Desktop/mobile RTL layouts keep touch-friendly controls and do not cause the textarea to grow.
- **Dependencies:** POST-DETAILS-SOCIAL-UX-001.
- **Affected Files:** `app/views/partials/content-editor.php`, `public/js/content-editor.js`, `public/css/issue-discussion.css`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`, `docs/post-details-discussion.md`, `docs/ui-ux-system.md`, `AI_CONTEXT.md`.
- **Test Results:** Focused source-contract assertions pending. PHP lint, JavaScript syntax, and owner-side desktop/mobile browser acceptance pending. GitHub Actions not triggered.
- **Commit/PR:** Branch `feat/comment-composer-fixed-toolbar-20261229`, based on `feat/facebook-style-post-interactions-20261229`; draft PR #39 https://github.com/zoba2012ahmed/zayan_hardware/pull/39; not merged.
- **Implementation Notes:** Scope is the compact editor used by post-detail comment/reply forms and inline reply editing. Full post-creation editor remains unchanged. The native file input is visually hidden but remains programmatically activated by the paperclip control; existing preview/removal logic is retained.


### POST-DETAILS-SOCIAL-UX-001 — Familiar social-feed interactions and inline reply editing

- **ID:** POST-DETAILS-SOCIAL-UX-001
- **Title:** Refine post details into a familiar social-feed experience
- **Description:** Make the post card, engagement row, and discussion easier to scan and interact with using familiar social-network interaction patterns while retaining Zayan Hardware's technical identity and existing capabilities. Replace the separate expanding reply-edit panel with in-place editing at the original reply text position.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:**
  - Post, engagement, and reply cards share a consistent compact visual hierarchy, soft separation, and touch-friendly action rows.
  - A member's own editable comment/reply switches its existing body area into an inline editor; no detached/new panel or dialog is opened.
  - The inline editor provides an icon-only check action to submit and an X action to cancel; cancel restores the original rendered body without submitting.
  - Existing edit endpoint, CSRF token, server-side ownership/status checks, edit-window policy, attachment editor, content validation, and history behavior remain unchanged.
  - The same inline-edit behavior works for initially rendered replies and replies added by pagination/live polling through delegated event handling.
  - RTL desktop and mobile layouts remain overflow-safe and maintain usable touch targets.
- **Dependencies:** POST-DETAILS-ICON-FIRST-UX-001 and POST-DETAILS-FULL-001.
- **Affected Files:** `app/views/issues/reply-card.php`, `public/js/issue-discussion.js`, `public/css/issue-discussion.css`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`, `docs/post-details-discussion.md`, `docs/ui-ux-system.md`, `AI_CONTEXT.md`.
- **Test Results:** Implementation committed to the feature branch. PHP lint, JavaScript syntax, source-contract regression checks, and owner-side browser/mobile acceptance have not yet been run. GitHub Actions were not triggered.
- **Commit/PR:** Branch `feat/facebook-style-post-interactions-20261229`, based on `feat/post-details-icon-first-ux-20261229`; draft PR #38 https://github.com/zoba2012ahmed/zayan_hardware/pull/38; not merged.
- **Implementation Notes:** Inline editing is scoped to comments/replies. Main post editing still uses the existing dedicated edit workflow because it includes structured technical fields and attachment management; do not silently change that workflow in this slice. The UI borrows familiar interaction patterns without copying Facebook branding/assets or weakening technical-context labels.


### POST-DETAILS-ICON-FIRST-UX-001 — Refresh post details with icon-first interactions

- **ID:** POST-DETAILS-ICON-FIRST-UX-001
- **Title:** Make post details and discussion controls icon-first and easier to use
- **Description:** Replace text-heavy interaction controls on the post details page with a consistent inline-SVG icon system. Improve action hierarchy, touch targets, feedback, focus visibility, responsive layout, and screen-reader naming while preserving all existing routes, forms, data attributes, authorization and AJAX behavior.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:**
  - Post like, comment jump, share, bookmark, follow, copy ID, search, sort, pagination, reply, comment-like, pin, accept, edit, delete, outcome-save, report, dialog confirm/cancel, and image-viewer actions use consistent inline SVG icon controls rather than visible action words.
  - Every icon-only control has an Arabic `aria-label` and `title`; dynamic like/follow/bookmark state updates accessible names without replacing the SVG.
  - Counters remain visible beside recognizable icons; their semantic labels remain available to assistive technology.
  - Copy, pagination error/success, polling, and AJAX updates preserve icon markup and announce feedback through live regions/accessible names.
  - Touch targets are at least 40px, visible keyboard focus remains, hover/active/disabled states use semantic tokens, and reduced-motion preferences are respected.
  - RTL desktop/tablet/mobile layouts remain overflow-safe; discussion composer and action rows remain compact.
  - Existing CSRF fields, POST endpoints, authorization boundaries, sort/search values, pagination selectors, and fallback form behavior are unchanged.
- **Dependencies:** Existing post details branch `feat/post-details-full-experience-20261226`, inline SVG conventions and semantic UI tokens.
- **Affected Files:** `app/views/issues/show.php`, `app/views/issues/reply-card.php`, `public/css/issue-discussion.css`, `public/js/issue-discussion.js`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`, `docs/post-details-discussion.md`, `docs/ui-ux-system.md`, `AI_CONTEXT.md`.
- **Test Results:** 18/18 initial focused source-contract assertions and 14/14 final regression assertions passed. The final pass checked 37 icon-only controls for Arabic accessible names/tooltips, all four dialog-close controls, social/reply action icon coverage, AJAX SVG preservation, CSS brace balance, touch targets, focus/reduced-motion, RTL image navigation, and all 12 PLAN sections. PHP lint, JavaScript syntax validation, and browser interaction/responsive XAMPP acceptance have not been run in the owner's environment.
- **Commit/PR:** Branch `feat/post-details-icon-first-ux-20261229`, based on `feat/post-details-full-experience-20261226`; draft PR #37 https://github.com/zoba2012ahmed/zayan_hardware/pull/37; not merged.
- **Implementation Notes:** Use local inline SVG only (no external icon font, emoji, or private-use glyphs). Keep visible text for content, headings, statuses, menu choices, form labels, validation and destructive explanations; icon-only applies to compact action controls, not information users need to understand.


### POST-DETAILS-FULL-001 — Complete the post details experience
- **ID:** POST-DETAILS-FULL-001
- **Title:** Turn post details into the complete issue follow-up workspace
- **Description:** Extend the current compact post details/discussion branch into the complete, shareable issue workspace agreed with the owner. Preserve the existing PHP MVC architecture, green RTL design system, security boundaries, and published content.
- **Priority:** P0
- **State:** IN PROGRESS
- **Acceptance Criteria:**
  - Standalone direct-link page retains the global header/navigation; desktop uses a main content column plus contextual sidebar; mobile collapses to one column with contextual panels below.
  - Post header shows author/avatar, publish date/time, state, available device/manufacturer/model/OS metadata only, and copyable Post ID. Main content remains a concise unified body with inline media, primary image cover, gallery and mixed-media lightbox.
  - Statistics show views, likes, comments and replies; views are aggregate-only. Like, comment, share and bookmark controls reflect current state. Sharing supports copying the URL and sending a link inside the community without an embedded preview.
  - Post follow is independent from like/bookmark; author follows automatically; followers receive deduplicated notifications for new comments/replies and important status changes.
  - Discussion supports numbered comments and one reply level, sorting (newest, oldest, most liked, best answers first), search across comments/replies, AJAX infinite scroll, live updates without refresh, and a new-comments indicator that never moves the reader automatically.
  - Owner can assign each comment/reply one mutable outcome badge: successful, unsuccessful, or unrelated/incorrect. Multiple comments may be successful; only one accepted/best answer exists at a time. Owner alone assigns these badges; administrative moderation remains separate. Every actual badge change (including clearing) is recorded with previous/new values, actor and timestamp in an owner-only audit history; no-op updates are deduplicated.
  - Owner can pin one comment; administrators can pin an administrative notice/comment. Best answer is uniquely accepted, resolves the issue, and reopening changes state to in-progress while retaining the accepted-answer audit history.
  - Every status transition records old/new state, actor, timestamp and optional reason; history is visible to members. Reopen, close, edit, delete, pin, best-answer, and outcome changes use server-side authorization and audit-safe persistence.
  - Comment/reply edit window is 15 minutes for its author; deletion remains available to its author, owner moderation and admins according to the already agreed policy. Tombstones preserve discussion context and replies.
  - Mentions autocomplete @username, notify the mentioned member once per mention event, and link to the profile. Comment/reply Like is the only reaction; names are visible only to the content author, counts to others.
  - Deleted-comment appeal can be submitted by its author within 3 days, with reason and attachments; only administration reviews it. Accepted appeal restores the same record in its original position with its existing replies/reactions and records the restoration.
  - Existing post-edit rules, media ownership, attachment safety, CSRF, rate limits, private storage, and notification deduplication remain enforced server-side.
  - Page is responsive and uses AJAX/lazy loading; updates are live without full reload. Use the existing runtime stack and avoid unnecessary external dependencies.
- **Dependencies:** Existing post details PR #33, composer reference-layout branch, issue/reply/attachment/result/notification services, canonical database/fresh_install.sql, shared layout and UI tokens.
- **Affected Files:** config/routes.php, app/controllers/IssueController.php, app/models/Issue.php, relevant services, app/views/issues/show.php, app/views/issues/reply-card.php, app/views/issues/replies-fragment.php, app/views/partials/*, public/js/issue-discussion.js, public/css/issue-discussion.css, database/fresh_install.sql, focused PHP integration tests, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, docs/architecture-code-map.md, docs/SECURITY_POST_ROUTE_MATRIX.md, docs/post-details-discussion.md, AI_CONTEXT.md.
- **Test Results:** 35/35 focused source-contract assertions passed for the initial extension. Added a new append-only owner outcome audit table and integration assertions for initial assignment, changed outcome, clearing, actor attribution and no-op deduplication; these new assertions have not yet been executed. PHP lint, JS syntax, disposable DB integration, browser/mobile runtime, and local XAMPP acceptance remain unverified. PHP lint, JS syntax, disposable DB integration, browser/mobile runtime, and local XAMPP acceptance remain unverified. PR #33's historical CI applies only to its earlier exact head and does not verify this branch.
- **Commit/PR:** Branch feat/post-details-full-experience-20261226; draft stacked PR #34 https://github.com/zoba2012ahmed/zayan_hardware/pull/34 targeting feat/post-discussion-closure-20261223; not merged.
- **Implementation Notes:** Existing PR #33 already supplies compact details, owner actions, direct accepted-answer resolution, manual success/failure closure, always-open discussion, safe mention links and one attachment per comment. Do not regress these. The owner-approved 3-day deleted-comment appeal window is a fixed requirement. Do not claim live WebSocket infrastructure; implement using a transport supported by the current stack and document its polling/reconnect behavior if WebSockets are unavailable.

### POST-DETAILS-DISCUSSION-CLOSURE-001 — Compact post details and unify discussion/closure flows
- **ID:** POST-DETAILS-DISCUSSION-CLOSURE-001
- **Title:** Replace diagnostic timeline with a compact post and always-open comment discussion
- **Description:** Remove the separate diagnostic timeline/forms and closure-summary UI; add an owner-only top menu, owner edit page for body/numbered checks, immediate accepted-comment solution, mandatory manual success/failure closure, visitor copy/report actions, and a compact RTL mobile layout. Keep comments open after resolved/archived states and support safe @mentions plus one validated attachment per comment.
- **Priority:** P0
- **State:** IN REVIEW
- **Acceptance Criteria:** Owner-only edit/close/delete/accept actions are enforced in UI and server/model; visitors see only copy-link/report; accepting a comment sets status resolved and pins it; manual success requires non-empty solution text and stores it in issue_results before setting resolved; manual failure requires a non-empty reason and sets closed_unresolved; comments can be created in open/resolved/archived states; each comment accepts at most one image/PDF with server MIME, extension and 8 MiB checks; @username renders as an escaped profile link; obsolete diagnostic and closure-summary routes/UI are removed; existing bottom navigation and schema compatibility are preserved.
- **Dependencies:** Existing issue/reply/attachment/result/audit tables, CSRF and private media services.
- **Affected Files:** config/routes.php, app/controllers/IssueController.php, app/models/Issue.php, app/services/ContentWriteService.php, app/services/ContentEditorService.php, app/views/issues/show.php, app/views/issues/edit.php, app/views/partials/content-editor.php, public/css/issue-discussion.css, public/js/issue-discussion.js, tests/php/issue-authorization-integration.php, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, docs/architecture-code-map.md, docs/SECURITY_POST_ROUTE_MATRIX.md, docs/post-details-discussion.md, AI_CONTEXT.md.
- **Test Results:** 28/28 focused source assertions and 14/14 final follow-up source assertions passed. GitHub Actions on final code/test commit `a35766281f3e547b78f6b666ff958bd921975fe8`: PHP syntax passed (run 51341094534); Graphify passed (run 51341094403); database fresh-install integration passed (run 51341094411) across MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11. The database test initially exposed a stale assertion rejecting replies after resolution; corrected it to verify successful follow-up reply persistence, then all three database matrix jobs passed.
- **Commit/PR:** Branch feat/post-discussion-closure-20261223; draft PR #33 https://github.com/zoba2012ahmed/zayan_hardware/pull/33; not merged or deployed.
- **Implementation Notes:** Reuses issues.status, issues.accepted_reply_id, issues.steps_json, issue_replies, issue_attachments, issue_results and security_audit_logs. No schema migration or new table/column is required. Report entries use security_audit_logs.details_json; @mentions are profile links derived from existing users.username.


### COMPOSER-RESPONSIVE-SINGLE-TONE-CTA-001 — Make composer responsive and compact the publish action
- **ID:** COMPOSER-RESPONSIVE-SINGLE-TONE-CTA-001
- **Title:** Use a single-color compact publish button and fluid composer sizing
- **Description:** Remove the two-tone appearance from the publish action and prevent it from stretching across the screen. Replace the fixed half-viewport desktop sizing with a fluid centered layout that uses available width on tablets and phones and a readable maximum width on large screens.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** Publish button, label and icon share one green color treatment with sufficient contrast; button width follows its content and never expands to the full row; composer is centered with a maximum width of 56rem, uses available width on intermediate screens, and preserves safe horizontal padding on narrow screens; type cards, fields, steps and image grid remain shrink-safe and RTL compatible.
- **Dependencies:** Existing composer structure, semantic brand tokens and shared responsive layout.
- **Affected Files:** public/css/post-composer.css, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, docs/post-composer-and-drafts.md, docs/ui-ux-system.md, AI_CONTEXT.md.
- **Test Results:** 8/8 focused source assertions passed: fluid centered max-width, single green CTA treatment, matching icon foreground, content-sized button, compact mobile sizing, narrow-phone gutters, no later conflicting CTA rule, and balanced CSS braces. Browser desktop/tablet/mobile acceptance remains pending.
- **Commit/PR:** Branch feat/post-composer-reference-layout-20261221; no PR created; not merged.
- **Implementation Notes:** Uses the existing --color-primary token for the full CTA, currentColor for the SVG, content-sized flex button sizing, and a fluid 56rem max-width composer.



### COMPOSER-PUBLISH-DESKTOP-WIDTH-AND-SPACING-001 — Refine publish icon and desktop composer width
- **ID:** COMPOSER-PUBLISH-DESKTOP-WIDTH-AND-SPACING-001
- **Title:** Match publish icon color to gallery add icon and compact desktop composer layout
- **Description:** Give the publish icon the same workshop-green color as the gallery add icon; constrain the create-post content to approximately half the viewport on wide screens; add clear vertical breathing room between the shared header and the centered create-post title/return arrow.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** Publish icon uses the same semantic green as the gallery add icon without changing the soft-orange CTA/text; desktop composer is centered and approximately 50vw wide, capped at 54rem; mobile layout remains full-width and responsive; the title and return arrow have visible separation from the site header.
- **Dependencies:** Shared header and existing responsive composer layout.
- **Affected Files:** public/css/post-composer.css, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, docs/ui-ux-system.md, AI_CONTEXT.md.
- **Test Results:** Focused source assertions and CSS brace-balance pending; browser desktop/mobile visual review remains pending.
- **Commit/PR:** Branch feat/post-composer-reference-layout-20261221; no PR created; not merged.
- **Implementation Notes:** Uses --color-primary for the publish SVG, 50vw desktop width capped at 54rem, and increased top padding; existing mobile width rules are preserved.


### HEADER-GLOBAL-SOFT-SHADOW-001 — Add a subtle shared header shadow on every page
- **ID:** HEADER-GLOBAL-SOFT-SHADOW-001
- **Title:** Apply a light black shadow below the shared site header globally
- **Description:** Give the shared authenticated site header a subtle neutral divider and soft black shadow on every page, including create-post, using one global component rule.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** Every page using the shared app header shows a restrained black shadow and faint neutral bottom edge; create-post uses the same treatment with no green page-specific override; header content, menus, stacking, RTL and mobile layout remain unchanged.
- **Dependencies:** Shared authenticated app shell and component stylesheet.
- **Affected Files:** public/css/components.css, public/css/post-composer.css, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, docs/ui-ux-system.md, AI_CONTEXT.md.
- **Test Results:** 10/10 focused source assertions passed: global header rule, neutral divider, removal of composer-only override, shared treatment reference, PLAN/UPDATES/CURRENT_STATE/UI-UX/AI handoff documentation, and CSS brace balance. Browser/mobile visual verification remains pending.
- **Commit/PR:** Branch feat/post-composer-reference-layout-20261221; no PR created; not merged.
- **Implementation Notes:** One global .app > .app-header rule in components.css applies the same restrained rgba(0,0,0,.085) shadow on all pages; removed the previous composer-only green treatment.


### COMPOSER-PUBLISH-AND-FIELD-PALETTE-001 — Refine publish CTA and input focus palette
- **ID:** COMPOSER-PUBLISH-AND-FIELD-PALETTE-001
- **Title:** Remove submit helper copy and soften CTA/field focus colors
- **Description:** Keep the publish row focused on the publish action only; increase the publish icon's mobile touch size; soften the orange CTA; use the same warm cream background as the help-request surface for text fields; show a subtle green focus stroke on every composer text field.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** No pre-submit helper sentence appears; publish icon scales up on mobile; orange CTA uses a lighter soft-orange surface; device, fault, step and workshop-caption inputs use the page/help-request cream surface rather than white; focus on each text field shows a subtle green border/ring; existing field limits and validation are unchanged.
- **Dependencies:** Existing composer submit row, semantic token palette and field controls.
- **Affected Files:** `app/views/issues/create.php`, `public/css/post-composer.css`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`, `AI_CONTEXT.md`.
- **Test Results:** Focused source assertions confirm helper copy absent, mobile icon sizing, soft-orange token use, cream input backgrounds and green focus stroke. CSS brace balance passed. Browser/mobile visual acceptance remains unverified.
- **Commit/PR:** Branch `feat/post-composer-reference-layout-20261221`; no PR created; not merged.
- **Implementation Notes:** Use existing semantic tokens `--color-cta-soft`, `--color-cta-text`, `--color-bg`, `--color-primary-border` and `--color-primary-soft`; do not change global brand tokens.
 

### COMPOSER-CLEAN-CTA-FIELD-FOCUS-001 — Clean publish footer and refine field focus colors
- **ID:** COMPOSER-CLEAN-CTA-FIELD-FOCUS-001
- **Title:** Remove pre-publish helper copy and refine mobile publish button and field states
- **Description:** Remove the «راجع المحتوى والمرفقات قبل النشر» / workshop helper sentence next to the submit button. Give the publish icon a clear, balanced size on mobile. Lighten the orange CTA surface and apply a subtle green focus stroke to text fields. Field backgrounds should match the warm cream page / help-request card background rather than white.
- **Priority:** P1
- **State:** IN PROGRESS
- **Acceptance Criteria:** No pre-publish helper copy appears in submit row; publish icon is larger and aligned with its label on mobile with adequate touch target; orange CTA uses a softer semantic orange surface with readable text; device, fault, steps and workshop caption inputs use `--color-bg` instead of white; focused inputs show a subtle green border/ring; existing field limits, validation, submit behavior and mobile layout remain unchanged.
- **Dependencies:** Current composer styles and shared semantic tokens.
- **Affected Files:** `app/views/issues/create.php`, `public/css/post-composer.css`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`, `docs/post-composer-and-drafts.md`, `AI_CONTEXT.md`.
- **Test Results:** Pending focused source assertions and CSS structure check. Browser/mobile appearance and keyboard interaction remain unverified.
- **Commit/PR:** Branch `feat/post-composer-reference-layout-20261221`; no PR created; not merged.
- **Implementation Notes:** Use existing `--color-cta-soft`, `--color-cta-text`, `--color-bg`, `--color-primary-border`, and `--color-primary-soft` tokens; do not alter global palette tokens.


### COMPOSER-MULTI-IMAGE-PICKER-PRIMARY-001 — Multi-image selection and primary-image actions
- **ID:** COMPOSER-MULTI-IMAGE-PICKER-PRIMARY-001
- **Title:** Make the photo heading open multi-select and keep primary-image actions clear
- **Description:** Clicking the photo section heading or gallery icon opens the existing multiple-file picker. The first selected image is primary by default. Clicking any thumbnail opens preview, crop, delete and set-as-primary actions.
- **Priority:** P0
- **State:** IN REVIEW
- **Acceptance Criteria:** Both heading and gallery icon open the same multiple-file picker; multiple images can be selected in one picker operation; first selected image is visibly marked «أساسية»; every image opens its action dialog; setting primary moves it to first upload order; deleting primary promotes the next image; existing 8-image/MIME/size/server validation and upload field contract remain unchanged.
- **Dependencies:** Existing post-composer media picker, thumbnail rendering and crop/action dialogs.
- **Affected Files:** `app/views/issues/create.php`, `public/js/post-composer.js`, `public/css/post-composer.css`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`, `docs/post-composer-and-drafts.md`, `AI_CONTEXT.md`.
- **Test Results:** 16/16 focused source assertions passed: heading and gallery triggers, `multiple` input, image thumbnail action menu, preview/crop/delete/set-primary handlers, primary-first reorder, deletion promotion by array order, eight-image cap, MIME/size checks, attachment field preservation and documentation. CSS braces balanced. JavaScript syntax and PHP lint not executed in this environment; browser/mobile file-picker behavior and actual upload persistence remain unverified.
- **Commit/PR:** Branch `feat/post-composer-reference-layout-20261221`; no PR created; not merged.
- **Implementation Notes:** Reuse the existing `attachments[]` multiple input and existing primary-first FileList ordering; do not introduce new endpoints or schema changes.


### COMPOSER-UNIFIED-MAIN-FIELD-100-CHARS-001 — Unify composer fields and enforce concise text limits
- **ID:** COMPOSER-UNIFIED-MAIN-FIELD-100-CHARS-001
- **Title:** Place device, fault, repair steps and photos in one aligned main field
- **Description:** Make the regular composer read as one coherent main field: device name, fault description, optional numbered repair steps and the photo picker/gallery are equally aligned subfields within the same outer surface. Remove the step character counter and cap the device name, fault description and each repair step at 100 characters without displaying counters. Keep the workshop caption policy separate.
- **Priority:** P0
- **State:** IN PROGRESS
- **Acceptance Criteria:** The regular composer contains one main field wrapper holding the device field, fault field, step list and photo/gallery section; each subfield has consistent full width, border, spacing and RTL alignment; image picker, status and thumbnails remain functional; no step counter is rendered; device, fault and each step have a 100-character client limit; the server independently enforces the same 100-character limits; fault retains its 10-character minimum; workshop caption remains optional and capped at 1000 characters; existing CSRF, authorization, rate limiting, image validation and attachment ordering remain unchanged.
- **Dependencies:** Existing regular composer view, post-composer.js, IssueController validation and media hooks.
- **Affected Files:** `app/views/issues/create.php`, `public/js/post-composer.js`, `public/css/post-composer.css`, `app/controllers/IssueController.php`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`, `docs/post-composer-and-drafts.md`, `AI_CONTEXT.md`.
- **Test Results:** 14 focused source assertions passed, including nested media structure, client/server 100-character limits, counter removal, workshop caption preservation, existing media hooks and balanced CSS braces. PHP/JavaScript syntax checks, browser/mobile layout, real upload persistence and CI have not yet run.
- **Commit/PR:** Current branch `feat/post-composer-reference-layout-20261221`; PR not created; not merged.
- **Implementation Notes:** Keep existing form names (`device_model`, `description`, `steps[]`, `attachments[]`) and existing image action/crop behavior. Workshop flow remains separate.
 

### COMPOSER-HEADER-MOBILE-TYPE-LAYOUT-001 — Center title and compact mobile type cards
- **ID:** COMPOSER-HEADER-MOBILE-TYPE-LAYOUT-001
- **Title:** Center the create-post heading and render type choices horizontally on mobile
- **Description:** Center «إنشاء منشور» in the page header while preserving the right-edge return arrow. On narrow mobile widths, show «طلب مساعدة» and «مشاركة معلومة» as compact side-by-side horizontal cards with inline icons and labels instead of full-width stacked cards.
- **Priority:** P1
- **State:** IN PROGRESS
- **Acceptance Criteria:** The create-post title is horizontally centered at desktop and mobile widths; the return arrow remains at the physical right edge and does not overlap the title; at widths <=520px the two type choices remain in a two-column row, with icon and text arranged horizontally; cards fit narrow 320px screens without horizontal overflow; desktop layout remains two columns; radio inputs, keyboard focus and selected states remain functional.
- **Dependencies:** Current composer visual hierarchy.
- **Affected Files:** public/css/post-composer.css, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, docs/post-composer-and-drafts.md, docs/ui-ux-system.md.
- **Test Results:** 10/10 focused source assertions passed; CSS brace-balance passed. Browser/mobile runtime remains pending.
- **Commit/PR:** feat/post-composer-reference-layout-20261221; no PR created; not merged.
- **Implementation Notes:** Header centering is independent of the back control through absolute positioning; mobile type cards use a 2-column grid and compact inline icon/label alignment.


### COMPOSER-FIELD-PALETTE-COUNTERS-002 — Refine field palette and remove numbering/counters
- **ID:** COMPOSER-FIELD-PALETTE-COUNTERS-002
- **Title:** Harmonize composer field colors and remove visible section/counter clutter
- **Description:** Remove the regular details section number and detached regular photos section (including its 04 label); keep the embedded photos group under details. Remove description and step character counters, workshop caption counter, and selected-image count text while retaining validation feedback and upload limits. Harmonize field/card surfaces and green accents with the brand tokens.
- **Priority:** P0
- **State:** IN PROGRESS
- **Acceptance Criteria:** Regular details and photos have no numeric section badges; only one regular media section exists and remains inside details; no visible character/image count counters remain; image validation errors and primary-image feedback remain; workshop remains image-first with its own media section and no character counter; fields use consistent token-based cream/ivory/white surfaces, green labels and focus states; existing form names, upload hooks, limits, CSRF and server validation are unchanged.
- **Dependencies:** Embedded media composer refinement.
- **Affected Files:** app/views/issues/create.php, public/css/post-composer.css, public/js/post-composer.js, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, docs/post-composer-and-drafts.md, docs/ui-ux-system.md.
- **Test Results:** 13/13 focused source assertions passed; JavaScript syntax compilation passed; CSS brace-balance passed. PHP lint, browser/mobile and real upload persistence remain pending.
- **Commit/PR:** feat/post-composer-reference-layout-20261221; no PR created; not merged.
- **Implementation Notes:** Keep max-length attributes and server-side upload limits; remove display-only counters, not validation or limits.


### COMPOSER-DETAILS-MEDIA-REFINEMENT-001 — Refine details hierarchy and embed media
- **ID:** COMPOSER-DETAILS-MEDIA-REFINEMENT-001
- **Title:** Place media inside post details and refine right-side navigation and type heading
- **Description:** Move the regular post image picker/status/previews inside the details section below the fault/steps editor, style the fault as a distinct subfield within the main details surface, remove the post-type numeric kicker, and position a standard right-pointing return arrow at the right edge in RTL.
- **Priority:** P0
- **State:** IN PROGRESS
- **Acceptance Criteria:** Right-edge arrow points right; type heading has no numeric kicker; fault description is a visually separate subfield within the details card; regular composer media picker/status/grid are nested inside details below the fault and steps; workshop upload remains image-first and separate; each file input and media list remains unique per conditional flow; existing JS selectors, upload contract, CSRF and server-side validation are preserved.
- **Dependencies:** Existing composer visual hierarchy and media handling.
- **Affected Files:** app/views/issues/create.php, public/css/post-composer.css, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, docs/post-composer-and-drafts.md, docs/ui-ux-system.md.
- **Test Results:** 14/14 focused source assertions passed; JavaScript syntax compilation passed; CSS brace-balance check passed. PHP lint, browser/mobile and actual upload persistence remain pending.
- **Commit/PR:** feat/post-composer-reference-layout-20261221; no PR created; not merged.
- **Implementation Notes:** Only regular composer media is nested; preserve workshop flow and all data-media-* hooks.


### COMPOSER-VISUAL-HIERARCHY-001 — Rebuild composer alignment and visual rhythm
- **ID:** COMPOSER-VISUAL-HIERARCHY-001
- **Title:** Rebuild the post composer page layout for consistent alignment and spacing
- **Description:** Replace accumulated conflicting composer CSS with one coherent RTL component stylesheet, correct the nested description label markup, and establish consistent page width, section rhythm, field alignment, media grid, dialogs, and responsive behavior.
- **Priority:** P0
- **State:** IN PROGRESS
- **Acceptance Criteria:** Header and form share one centered content width; heading and return arrow align consistently; type cards have equal geometry; the combined name/fault/steps field has aligned labels, inputs, dividers and toolbar; image previews use a stable responsive grid; submit action aligns with supporting text on desktop and spans the form on mobile; workshop upload and all media dialogs retain their existing interactions; keyboard focus, RTL and reduced-motion behavior remain usable; no backend contracts or security checks change.
- **Dependencies:** Existing post-composer view, JavaScript selectors, upload pipeline and brand tokens.
- **Affected Files:** app/views/issues/create.php, public/css/post-composer.css, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, docs/post-composer-and-drafts.md, docs/ui-ux-system.md.
- **Test Results:** 15/15 focused GitHub source assertions passed; `new Function(post-composer.js)` syntax compilation passed; CSS brace-balance check passed; all 10 referenced semantic color tokens were confirmed in `tokens.css`. PHP lint, browser/mobile runtime and upload persistence remain pending owner acceptance.
- **Commit/PR:** Branch feat/post-composer-reference-layout-20261221; no PR created; not merged.
- **Implementation Notes:** Preserve all existing form names, CSRF, media limits, server validation, crop/menu selectors and workshop-specific behavior. Do not alter routes, controllers, schema or upload authorization.


### POST-COMPOSER-REFERENCE-LAYOUT-001 — Refine the post composer interaction
- **ID:** POST-COMPOSER-REFERENCE-LAYOUT-001
- **Title:** Simplify the post composer and image management
- **Description:** Keep the two post types without explanatory subtitles; simplify the create-page heading; combine «الاسم» and «العطل» inside one main composer field directly below the post-type selector, with a single section marker; automatically show the first numbered repair-step field inside the same cream fault editor; put a plus action beside the last step and delete actions beside earlier steps; show a gallery icon beside the description character count; display a live character counter for every repair step; remove the «الرجوع للمنشورات» text while retaining an icon-only outward exit link; place the create heading first at the top; show «نشر» with a publish/send icon for regular posts; open an image action menu on image click.
- **Priority:** P0
- **State:** IN PROGRESS
- **Acceptance Criteria:** Only «طلب مساعدة» and «مشاركة معلومة» are visible with no subtitles; regular create heading «إنشاء منشور» is green with no eyebrow or descriptive subtitle; the main composer field directly below the post-type selector contains the optional «الاسم» input, «العطل» description, repair steps and photo gallery as aligned subfields under one shared surface; the «العطل» description grows with text inside the combined main field; the first optional numbered step appears automatically below the fault description inside the same cream field surface; the last step has a plus action to append another and earlier steps have delete actions; adding a step is blocked until every existing step has non-whitespace text, with focus and validation feedback on the first empty step; the regular composer shows a gallery icon beside the description character count that opens the image picker; the workshop upload retains its dedicated plus picker; the create heading appears at the top above an icon-only exit link; the regular publish action is labeled «نشر» with a send icon; each repair step has a 100-character maximum with no visible character counter; selecting an image opens actions «معاينة»، «قص الصورة»، «حذف الصورة»، «تعيين كأساسية»; primary selection moves that image to first upload position so the existing attachment ordering displays it first; the eight-image cap, MIME/size/dimension server validation, crop, deletion-before-submit, CSRF, authorization, and private storage remain unchanged.
- **Dependencies:** Existing create-post view, post-composer.js, ContentWriteService attachment insertion order, Issue attachment ordering, and PR #32 parent branch.
- **Affected Files:** app/views/issues/create.php, public/js/post-composer.js, public/css/post-composer.css, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, docs/post-composer-and-drafts.md, docs/architecture-code-map.md.
- **Test Results:** 13 focused GitHub source assertions passed for image management. 11 focused GitHub source assertions passed for the prior refinement. Latest update adds automatic first-step rendering, last-row plus/other-row delete controls, shared cream field background, and prevents adding another step until all existing steps contain text. Follow-up update separates the «الاسم» heading, moves the regular composer gallery picker beside the description counter, retains the workshop picker, and adds live per-step `current / 2000` counters; the latest pass moves the title above the icon-only exit link and simplifies the regular publish action to «نشر» with a send icon; focused source assertions and JavaScript syntax check passed. The single-field consolidation follow-up passed 12/12 focused source assertions and JavaScript syntax compilation. PHP/JS lint, browser/mobile interaction, upload persistence and CI have not been run; local XAMPP acceptance is pending.
- **Commit/PR:** Branch feat/post-composer-reference-layout-20261221; draft PR #38 https://github.com/zoba2012ahmed/zayan_hardware/pull/38; not merged; stacked on fix/composer-workshop-media-ux-20261219.
- **Implementation Notes:** No schema, route, or controller changes. The selected primary image is moved to index zero in the browser's upload FileList; ContentWriteService persists attachments in validated upload order, and attachment reads order by sort_order then id.
### COMPOSER-WORKSHOP-MEDIA-UX-001 — Clarify post creation and workshop photo upload flow
- **ID:** COMPOSER-WORKSHOP-MEDIA-UX-001
- **Title:** Reorder and clarify the post composer and «طاولتي» photo upload experience
- **Description:** Make the regular post workflow read in a clear device → details → tested steps → media sequence, expose every primary section in quick navigation, and make the workshop upload image-first with an optional caption afterward. Improve selected-image feedback and keyboard focus visibility without changing upload policy.
- **Priority:** P0
- **State:** IN REVIEW
- **Acceptance Criteria:** Regular composer quick navigation links to device, details, steps, and photos; section order and numbering are consistent; workshop upload starts with required photos and then optional caption with unique numbering; multiple image previews, crop, remove, and the eight-image limit remain available; selected-image count and validation feedback are announced accessibly; file picker is keyboard-focusable with visible focus; server authorization, CSRF, rate limits, MIME/size/dimension validation, private storage, and atomic writes remain unchanged.
- **Dependencies:** Existing authenticated IssueController create flow, work_showcase route, private attachment pipeline, and post-composer.js.
- **Affected Files:** app/views/issues/create.php, public/js/post-composer.js, public/css/post-composer.css, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, docs/post-composer-and-drafts.md, docs/ui-ux-system.md.
- **Test Results:** GitHub source assertions verified details navigation target, image-first workshop section order, unique 01/02 workshop numbering, selected-image status handling, accessible focus styling, unchanged file type/size/count checks, and crop filename extension handling. Full PHP/JS lint, browser/mobile interaction, upload persistence, and CI have not been run on this branch.
- **Commit/PR:** Branch `fix/composer-workshop-media-ux-20261219`; draft PR #32: https://github.com/zoba2012ahmed/zayan_hardware/pull/32.
- **Implementation Notes:** UI and client-feedback changes only. No schema, route, controller, storage, or server validation changes. Existing server-side enforcement remains authoritative.

### PROFILE-SPECIALIZATION-BRAND-LOGOS-001 — Replace profile specialization symbols with brand logos
- **ID:** PROFILE-SPECIALIZATION-BRAND-LOGOS-001
- **Title:** Show Apple and Android brand marks in profile specialization chips
- **Description:** Replace generic device/robot outline icons in the profile «التخصص» row with recognizable inline Apple and Android brand marks; never use emoji or external font dependencies.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** iPhone specialization displays an Apple mark; Android specialization displays the Android robot mark; both retain existing conditional visibility, labels, RTL layout, accessible hidden-icon treatment, and consistent sizing.
- **Dependencies:** Existing profile device_types values (iphone, android).
- **Affected Files:** app/views/profile/show.php, public/css/pages.css, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, docs/ui-ux-system.md.
- **Test Results:** GitHub source assertions passed for both brand marks, existing iPhone/Android conditions, no emoji placeholders, currentColor CSS, and documentation; PR diff reviewed. PHP lint and local browser rendering remain pending. No database or route changes.
- **Commit/PR:** Branch fix/profile-specialization-brand-logos-20261219; PR pending.
- **Implementation Notes:** Inline SVG brand silhouettes inherit currentColor; no external assets or icon-font requests.


### PROFESSIONAL-COMPOSER-PROFILE-001 — Professional profile and title-free composer
- **ID:** PROFESSIONAL-COMPOSER-PROFILE-001
- **Title:** Rebuild the profile, workshop entry, and structured post composer as one consistent RTL experience
- **Description:** Make profile ownership actions and workshop upload entry unmistakable; provide a clear empty-state upload action; standardize composer field order and styling; retain a single user-authored details field with no visible title field; collect optional ordered repair steps from one multiline input; provide a focused image crop/back/save flow without annotation or decorative editing tools.
- **Priority:** P0
- **State:** IN REVIEW
- **Acceptance Criteria:** Profile menu and workshop controls use consistent SVG icons and responsive spacing; owner can add work photos from the workshop heading and empty state; non-owners cannot see upload controls; composer always presents device, details, ordered steps, and media in a stable order with quick navigation links to device, steps, and photos; steps are stored as ordered entries and rendered separately; no user-entered title is requested or duplicated in details; image previews can be cropped, returned from without changing the original, and saved as a cropped upload; server-side auth, CSRF, rate limiting, upload validation, and storage transaction remain unchanged.
- **Dependencies:** Existing work_showcase route, IssueController createIssue flow, issues.steps_json, private attachment storage, and profile ownership state.
- **Affected Files:** app/views/profile/show.php, app/views/issues/create.php, app/views/partials/issue-card.php (reviewed; existing body-only excerpt retained), app/controllers/IssueController.php, public/js/post-composer.js, public/css/pages.css, public/css/post-composer.css, docs/ui-ux-system.md, docs/post-composer-and-drafts.md, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md.
- **Test Results:** GitHub source contract checks and PR diff review passed for both composer modes, one details/caption field per mode, no title input, visible device/steps, device/steps/photos quick navigation, server steps parsing, crop/back/save behavior, SVG profile/menu actions, empty-state workshop CTA, body-only feed excerpt, shared form styles, and regression documentation; added-line whitespace scan passed (0 findings). `node --check` on the branch JS source copy passed (exit 0); `php -l` on the composer view copy passed (exit 0); a PHP multiline-step parser sample passed (exit 0). Latest exact-head GitHub Actions run on `581cbf8b9e4f625da008854598c9ea4c2c1c54a5`: PHP syntax run `50481736824` success; Graphify run `50481736819` success; DB fresh-install integration run `50481736834` success on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11 (all 3 matrix jobs passed). Browser/mobile runtime remains pending.
- **Commit/PR:** PR #30 (draft/open): https://github.com/zoba2012ahmed/zayan_hardware/pull/30.
- **Implementation Notes:** No schema or database changes. The existing legacy title column continues to receive a neutral content-type label only; user-authored text remains in description and is rendered once. Multiline `steps_text` is converted server-side into the existing ordered steps array.

### WORKSHOP-ADD-PHOTO-CTA-001 — Make the workshop photo action unmistakable
- **ID:** WORKSHOP-ADD-PHOTO-CTA-001
- **Title:** Restore a clearly visible add-photo action in «طاولتي»
- **Description:** Replace the ambiguous plus-only workshop link with an accessible plus icon and visible «إضافة صورة» label. Keep it owner-only and route it to the existing authenticated work_showcase composer.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** The profile owner sees a prominent, keyboard-focusable «إضافة صورة» action beside «طاولتي»; activating it opens `/issues/create?type=work_showcase`; non-owners do not receive the upload action; no upload authorization, CSRF, rate-limit, or image-validation rule is weakened.
- **Dependencies:** Existing profile ownership check and work_showcase composer.
- **Affected Files:** app/views/profile/show.php, public/css/pages.css, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md.
- **Test Results:** GitHub source checks and PR diff review passed for the owner/session guard, visible Arabic label, SVG upload icon, work_showcase destination, responsive/focus styles, and empty-state CTA. Included in PR #30; exact-head PHP syntax, Graphify, and MySQL 8.0/MariaDB 10.4.32/MariaDB 10.11 CI passed. Browser/mobile runtime remains pending.
- **Commit/PR:** Included in PR #30 (draft/open): https://github.com/zoba2012ahmed/zayan_hardware/pull/30; standalone PR #29 closed as superseded.
- **Implementation Notes:** UI-only change; reuses the existing upload route and server-side enforcement. No database changes.

### PROFILE-HEADER-REFINEMENT-003 — Consolidate profile identity and device specialization
- **ID:** PROFILE-HEADER-REFINEMENT-003
- **Title:** Remove pencil and merge profile identity with clean specialization details
- **Description:** Remove the pencil shortcut; align avatar, display name, username and biography as one identity row; merge technician details into the same profile card; replace technical level with device specialization chips for iPhone, Android, or both; remove the role badge and move join date into the owner three-dot menu.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** No pencil shortcut or «معلومات الفني» role badge; avatar/name/username/bio align as one header; device specialization is clearly labeled «التخصص» with iPhone and/or Android icon chips; technical level and join date are absent from profile details; join date appears inside the owner menu; all profile details and skills share one coherent card; mobile layout remains responsive.
- **Dependencies:** Existing normalized device_specializations data and profile view.
- **Affected Files:** app/views/profile/show.php, app/controllers/ProfileController.php, public/css/pages.css, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md.
- **Test Results:** GitHub source review only. PHP lint, browser/mobile runtime, and CI for this exact head pending.
- **Commit/PR:** Pending PR creation.
- **Implementation Notes:** Uses existing profile device-specialization records; no database changes or schema assumptions added.


### PROFILE-REFINEMENT-002 — Restore profile details and isolate workshop uploads
- **ID:** PROFILE-REFINEMENT-002
- **Title:** Organized profile details and a dedicated workshop-photo flow
- **Description:** Restore all public technician profile fields in a clean responsive information section; move owner quick actions beside the profile page title; reduce the workshop section heading to «طاولتي» and a plus-only action; separate workshop photo submission from regular post creation.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** Public profile shows biography, specializations, device focus, technical level, experience, workshop, join date, and available skill ratings in an organized layout; owner has pencil and vertical three-dot menu beside page title; workshop header contains only title and plus icon; plus opens a dedicated photo/caption form; regular create-post page offers exactly two types (help request and knowledge share); workshop type is not selectable in regular composer; backend upload validation, CSRF and image constraints remain enforced.
- **Dependencies:** Existing profile data, workshopPosts query, work_showcase write validation, and composer upload handling.
- **Affected Files:** app/views/profile/show.php, app/views/issues/create.php, app/controllers/IssueController.php, public/js/post-composer.js, public/css/pages.css, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md.
- **Test Results:** Graphify passed on PR #24 head `d59ab03b2a482d2da5845e13ef424163a501de0a`; PHP syntax and database integration were in progress at last check. PHP, Graphify, and database workflows passed on code-equivalent PR #23 head `3ce3cbd839a22cb201c5206c966dfdcd4b870c97`. Browser runtime not run.
- **Commit/PR:** PR #24 (open): https://github.com/zoba2012ahmed/zayan_hardware/pull/24.
- **Implementation Notes:** Dedicated workshop form posts to the existing authenticated controller and retains server-side work_showcase validation; its hidden type is recognized by the composer script, validation errors retain the dedicated form, and successful uploads return to the member profile. No database changes.


### ASSISTANT-FIRST-EXECUTION-001 — Make assistant-first delivery mandatory
- **ID:** ASSISTANT-FIRST-EXECUTION-001
- **Title:** Complete all assistant-accessible work before owner handoff
- **Description:** Codify the owner's workflow rule: inspect and act through available tools first, finish implementation/review/verification/documentation/PR work where possible, then hand off only the exact local update command and runtime test.
- **Priority:** P0
- **State:** IN REVIEW
- **Acceptance Criteria:** AGENTS.md and reusable AI start prompt state assistant-first execution; no unnecessary owner diagnostics; genuine blockers are disclosed without bypassing safeguards; PLAN/UPDATES/current state track the rule.
- **Dependencies:** GitHub tool access and repository permissions.
- **Affected Files:** AGENTS.md, docs/AI_START_PROMPT.md, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md.
- **Test Results:** Documentation/source review; no application runtime test applicable.
- **Commit/PR:** Branch docs/assistant-first-execution-20261219; PR pending.
- **Implementation Notes:** This policy does not override security, backup, approval, branch, or data-preservation controls.


### PROFILE-COMPACT-PORTFOLIO-001 — Simplify profile and workshop-photo entry
- **ID:** PROFILE-COMPACT-PORTFOLIO-001
- **Title:** Compact profile with owner menu and dedicated workshop entry
- **Description:** Replace the long profile dashboard with a concise identity header, pencil shortcut to settings, and one three-dot menu for owner tools. The workshop + action opens the composer with work_showcase preselected.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** Concise identity header; owner settings/actions grouped under ⋮; pencil opens settings; work photos remain in the dedicated workshop gallery; + preselects work_showcase.
- **Dependencies:** Existing profile settings, work_showcase type, and workshopPosts query.
- **Affected Files:** app/views/profile/show.php, app/controllers/IssueController.php, app/views/issues/create.php, public/css/pages.css, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md.
- **Test Results:** GitHub source review only. PHP/JS lint, automated tests, browser runtime and CI not run.
- **Commit/PR:** PR #21 (open): https://github.com/zoba2012ahmed/zayan_hardware/pull/21. Head: 09335f97a3c13d8b48b2ae4ea642be2fec8445a6.
- **Implementation Notes:** Existing authenticated composer, CSRF and upload validation reused; no DB changes.


### COMPOSER-JS-INIT-001 — Restore interactive behavior on the create-post page
- **ID:** COMPOSER-JS-INIT-001
- **Title:** Load the post composer JavaScript on authenticated pages
- **Description:** Ensure the authenticated app layout loads `public/js/post-composer.js` so the title-free composer initializes post-type selection, image previews/removal, and the live character counter.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** The deferred composer module is present in the authenticated app layout; selecting post types updates the selected card and field rules; typing updates the live character count; pages without a composer remain unaffected. Browser interaction acceptance remains a separate runtime gate.
- **Dependencies:** Authenticated app layout and existing post-composer module.
- **Affected Files:** app/views/layouts/app.php, public/js/post-composer.js, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md.
- **Test Results:** Source inspection confirms the deferred script include and matching data attributes. PHP syntax, JavaScript syntax, Graphify, and fresh-install integration passed on PR #26 head `0995f0072394a2e2328d01e9b9f413df8a8a4c4a`; browser runtime remains pending.
- **Commit/PR:** Included in PR #26: https://github.com/zoba2012ahmed/zayan_hardware/pull/26.
- **Implementation Notes:** The shared deferred script exits immediately on pages without `[data-post-composer]`. No dependency or database changes.

### COMPOSER-EDIT-VALIDATION-001 — Align post edit length validation with composer
- **ID:** COMPOSER-EDIT-VALIDATION-001
- **Title:** Allow the same minimum body length when editing and creating a post
- **Description:** The title-free composer accepts descriptions from 10 characters, but the edit endpoint previously rejected descriptions shorter than 20 characters. Align server-side edit validation with the create form and remove the obsolete title wording from its validation error.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** A 10–19 character body accepted by the create flow is not rejected solely for being shorter than 20 characters during edit; the maximum description and measurements limits remain unchanged; authentication, CSRF, rate limiting and ownership checks remain intact.
- **Dependencies:** Existing title-free composer and IssueController edit flow.
- **Affected Files:** app/controllers/IssueController.php, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md.
- **Test Results:** GitHub Actions passed on exact head `2f98508533f0b5983271a28ef8b3c6252fc4fdc7`: PHP syntax/security run `50478830685`, Graphify run `50478830686`, and fresh-install database integration run `50478830721` across MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11. Local browser edit flow remains pending.
- **Commit/PR:** PR #27: https://github.com/zoba2012ahmed/zayan_hardware/pull/27.
- **Implementation Notes:** Changed only the minimum description length from 20 to 10 and corrected the Arabic error message. No schema or database changes.

### PROFILE-REPUTATION-DEGRADED-001 — Keep profiles available when reputation score column is missing
- **ID:** PROFILE-REPUTATION-DEGRADED-001
- **Title:** Degrade profile reputation display safely during schema drift
- **Description:** The local profile request failed because reputation_events.score_delta is absent. Detect the column in the selected database and keep profile reads available without reporting an invented zero score.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** Profile statistics do not reference score_delta when the column is absent; reputation is explicitly unavailable rather than shown as 0/5; reputation-violation writes fail in a controlled way; canonical fresh-install schema remains unchanged.
- **Dependencies:** Existing reputation_events table and canonical score_delta definition in database/fresh_install.sql; actual local schema repair remains separate.
- **Affected Files:** app/models/Issue.php, app/views/profile/show.php, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, AI_CONTEXT.md.
- **Test Results:** Source-level changes reviewed; PHP lint, disposable-database regression, CI and local browser runtime remain pending. No local DB was accessed or changed.
- **Commit/PR:** Branch `fix/profile-reputation-schema-drift-20261219`; draft PR #38 https://github.com/zoba2012ahmed/zayan_hardware/pull/38; not merged.
- **Implementation Notes:** Column availability is checked through information_schema.COLUMNS scoped to DATABASE(). No SQL schema mutation or automatic repair is performed.

### PROFILE-LIKES-DEGRADED-001 — Keep profiles available when issue_likes is missing
- **ID:** PROFILE-LIKES-DEGRADED-001
- **Title:** Keep profile and workshop reads available during known schema drift
- **Description:** Prevent the public profile route from failing when the local database is missing the canonical issue_likes table; retain workshop images, comments, reputation and contribution statistics while explicitly marking like counts/actions unavailable.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** Profile statistics and workshop gallery queries do not reference issue_likes when the table is absent; missing likes are not represented as functioning; like writes fail with a controlled domain error; normal behavior is unchanged when the table exists.
- **Dependencies:** Canonical issue_likes definition remains in database/fresh_install.sql; local schema repair remains a separate database operation.
- **Affected Files:** app/models/Issue.php, app/views/profile/show.php, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, AI_CONTEXT.md.
- **Test Results:** Source-level review only; PHP lint, database-backed regression tests, CI and browser runtime are pending. No local database was modified.
- **Commit/PR:** Branch `fix/profile-missing-issue-likes-20261219`; PR #17 (draft/open): https://github.com/zoba2012ahmed/zayan_hardware/pull/17. Latest commit: `b352b96f62a4fe3694d4639c1709a42be83321d7`.
- **Implementation Notes:** Runtime table detection is scoped to the currently selected database via information_schema. Profile and gallery reads degrade without querying a missing table. This is a compatibility guard, not a schema repair.

### TEST-WORKSHOP-IMAGE-001 — Use a valid image in content-write integration fixture
- **ID:** TEST-WORKSHOP-IMAGE-001
- **Title:** Use a valid image in content-write integration fixture
- **Description:** Correct the image-first workshop integration fixture, which previously wrote plain text to a .jpg file while declaring image/jpeg. The production image policy correctly rejected the invalid fixture.
- **Priority:** P1
- **State:** IN PROGRESS
- **Acceptance Criteria:**
  - Generate a real, decodable image fixture in the integration test.
  - Keep the fixture filename, declared MIME type, and extension consistent.
  - Preserve production image validation; do not weaken or bypass ImageUploadPolicy.
  - Run PHP lint and the focused integration test against a disposable zayan_fresh_install_test database; record exact exit codes.
- **Dependencies:** Disposable test database with the canonical fresh-install schema and the required fixture owner.
- **Affected Files:** tests/php/content-write-integration.php, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md.
- **Test Results:** Owner ran /opt/lampp/bin/php -l tests/php/content-write-integration.php successfully (exit 0). The exact 1x1 PNG was accepted by App\\Services\\ImageUploadPolicy::inspect() and returned width=1, height=1, pixels=1 (exit 0). git diff --check passed (exit 0). Focused database integration and full MySQL/MariaDB CI matrix remain NOT RUN / pending; prior PR #16 CI ran against the pre-PR-15 base and failed on the unrelated Issue::feed() PHP parse error before reaching this fixture.
- **Commit/PR:** Branch test/fix-workshop-image-fixture-20261219; original implementation commit 6af6f97360115725780e88ff86ceee6c4af3b97e; PR #16.
- **Implementation Notes:** Replaced the fake JPEG with a minimal valid 1x1 PNG and aligned .png / image/png / png metadata. Production validation remains unchanged. PR #15 was merged into this same base branch as 7d4995ba7f2b2e2c886d148549130b2360f9b777; this task branch is being synchronized with that base.


### DB-UPDATE-LOCAL-001 — Guarded local XAMPP schema updater
- **Description:** Provide one repository-managed local command that initializes and updates the canonical XAMPP application database from GitHub-controlled schema and forward SQL files.
- **Priority:** P1
- **State:** IN PROGRESS
- **Acceptance Criteria:**
  - Keep `database/fresh_install.sql` as the sole clean-install schema and `database/updates/*.sql` as immutable forward-only updates.
  - Permit only `zayanhardware_db` on the verified local XAMPP MariaDB instance; refuse system databases, all other database names, and remote/non-XAMPP servers.
  - Import the canonical schema only into a missing or empty target; never drop, truncate, or replay fresh-install SQL over a non-empty database.
  - Verify the exact canonical application-table and trigger inventories, not a minimum table count or a small sample of tables.
  - Back up before every pending update, record update ID and SHA-256 checksum, and reject modified previously applied updates.
  - Add automated coverage for dry-run, target/server refusal, clean bootstrap, schema mismatch, backup failure, checksum drift, and repeat execution.
  - Provide one documented local update command only after lint and disposable MySQL/MariaDB integration tests pass.
- **Dependencies:** Exact local XAMPP target verification, canonical schema review, and updater integration tests.
- **Affected Files:** `bin/db-update.php`, `database/fresh_install.sql`, `database/updates/README.md`, `database/FRESH_INSTALL.md`, `docs/LOCAL_DATABASE_UPDATE.md`, `docs/MIGRATION_READINESS.md`, `bin/update-local.sh`, `PLAN.md`, updater tests.
- **Test Results:** Source updated to allow only `zayanhardware_db` and compare exact 37-table / 29-trigger inventories parsed from the current canonical schema. These are source-level checks only; PHP lint, automated updater tests, disposable MySQL/MariaDB integration, XAMPP execution, and backup/restore verification remain NOT RUN.
- **Commit/PR:** `feat/local-database-update-20261218`; PR #11 (draft, open): https://github.com/zoba2012ahmed/zayan_hardware/pull/11. Latest updater target-guard commit: `12c557b905b3ac4c0e5c28fba484eb422b994d4c`; local update-script safety fix: `d66dac4caa315ccd06e608d83e3f32f2320bcee8`.
- **Implementation Notes:** CLI-only; verifies XAMPP basedir/datadir, uses a private temporary MySQL option file, takes private mysqldump backups, and checksum-pins updates. `bin/update-local.sh` now invokes the verified XAMPP PHP binary for both dry-run and apply, and requires the operator to type the exact database name before applying updates. This remains a review candidate and must not be run against the application database until all release gates pass.

### PROFILE-WORKSHOP-001 — Member profiles, workshop portfolio, ratings and reputation display
- **Description:** Extend the existing public member profile with a distinct “طاولتي” workshop portfolio for image-first work samples, comments and likes; expose the member's technical specialization publicly; introduce a consistent public, system-calculated five-star reputation score; and present contributions/reputation according to the owner's confirmed profile decisions.
- **Priority:** P1
- **State:** IN PROGRESS
- **Acceptance Criteria:**
  - Preserve the current PHP MVC boundaries and existing profile, personal-help, posts, skills and reputation behavior.
  - “طاولتي” is separate from help requests and knowledge-sharing posts; work entries can be image-first without mandatory explanatory text, support multiple validated images, and show a caption only when supplied.
  - Members can comment on and like work entries; server-side authentication, CSRF, ownership checks, rate limits, safe media handling and data-retention protections apply.
  - The profile publicly shows the member's technical specialization and a system-calculated 0–5 star reputation score, defaulting to 0 and responding to verified positive/negative events (+0.1 per approved solution, −0.5 per moderator/admin-confirmed violation; clamp to 0–5). Unconfirmed reports have no score impact. This is not a peer-submitted rating system. Keep assessment-backed 0–100 skill ratings separate.
  - Contributions shown on the profile focus on accepted/approved solutions, not raw reply volume. Existing skill-assessment percentages remain a separate skill-verification concept and are not silently converted to stars.
  - Reputation/points display follows the confirmed “both” setting; do not delete or rewrite historical reputation events.
  - Update the canonical fresh-install schema and disposable DB CI inventory/integration tests; no incremental migration runner is reintroduced.
  - Update profile/workshop docs, UPDATES.md and CURRENT_STATE.md; retain old completed/cancelled task history.
- **Dependencies:** Inspect existing profile controller/model/view, issue/reply/media pipelines, skill assessment model, reputation ledger, route security matrix, schema triggers and CI workflow. Owner confirmed the score policy on 2026-12-18: start at 0/5, +0.1 per approved solution, −0.5 per confirmed moderator/admin violation, clamp to 0–5, and ignore unconfirmed reports. Do not conflate skill test scores with community reputation.
- **Affected Files:** PLAN.md, UPDATES.md, AI_CONTEXT.md, docs/CURRENT_STATE.md, docs/architecture-code-map.md, docs/post-composer-and-drafts.md, docs/profiles-personal-help.md, docs/SECURITY_POST_ROUTE_MATRIX.md, docs/member-workshop-profiles.md, config/routes.php, app/controllers/ProfileController.php, app/controllers/IssueController.php, app/models/User.php, app/models/Issue.php, app/views/issues/create.php, app/views/issues/show.php, app/views/profile/show.php, app/views/my-posts/index.php, public/js/post-composer.js, public/css/pages.css, database/fresh_install.sql, .github/workflows/database-migrations.yml, tests/php/content-write-integration.php, tests/php/router-public-routes.php.
- **Test Results:** Owner ran `bin/test-local-db.sh` locally on 2026-12-18: PHP/JS syntax and schema checks passed; 9/10 integration tests passed, while `account-retention-integration.php` failed because its cross-conversation attachment assertion compared the entire table count to the hard-coded value `1`. The model's `addAttachment()` uses an INSERT…SELECT constrained to the same request/message and throws `attachment_message_mismatch` when no row is inserted. Updated the regression to capture the attachment-row count immediately before the rejected operation and assert it remains unchanged, so unrelated/pre-existing fixture rows do not cause a false failure. **The corrected test has not yet been rerun**; no full-suite pass is claimed. New Actions runs remain deferred because current Actions usage/spending-budget status cannot be verified. Browser/mobile acceptance remains pending.
- **Commit/PR:** Branch `feat/member-workshop-profiles-20261218`, latest source commit `0f8db7da29a23db19e957022835cae8f287f077f`, based on `main` at `d1707300b60f0668a9ca6ebc0982411a27149c9b`; no PR opened yet.
- **Implementation Notes:** Source implementation now includes the `work_showcase` post type, optional caption/image-required publishing through the existing transactional media pipeline, profile-only portfolio listing, public image delivery restricted to showcase attachments, comments via existing issue discussions, per-member likes, public technical specializations, accepted-solution counts and reputation points. The five-star reputation ledger uses `reputation_events.score_delta`: +0.10 for each approved confirmed repair solution, −0.50 for a moderator/admin-confirmed violation, starting at 0 and clamped to 0–5. A CSRF-protected, rate-limited moderation route validates active moderator/admin role and target account in the transaction and writes a security audit event. Added `issue_likes` to the canonical schema and CI inventory. Confirmed owner decisions: public reputation display, five-star scale, accepted-solution contributions, and points visibility on profile surfaces. Owner-confirmed reputation policy: 0/5 starting score, +0.1 per approved solution, −0.5 per moderator/admin-confirmed violation, clamped to 0–5; unconfirmed reports do not affect the score. No peer-rating system was introduced. Existing assessment-backed 0–100 skill ratings remain distinct. “طاولتي” is not part of the general feed.


### MIG-OPEN-001 — Managed migration runner (retired by greenfield decision)
- **Description:** Historical request for a managed migration runner; superseded by the later greenfield decision to remove incremental migrations entirely.
- **Priority:** P1
- **State:** CANCELLED
- **Acceptance Criteria:** Superseded. The project uses one canonical fresh-install schema; no incremental migration runner or ledger is retained.
- **Dependencies:** None; superseded by the owner's greenfield schema decision.
- **Affected Files:** Historical implementation retained in Git history; active schema lifecycle docs.
- **Test Results:** Retired by source review; no migration runner remains in the active tree.
- **Commit/PR:** Superseded on `feat/simplified-help-composer-20261214`, PR #8.
- **Implementation Notes:** The runner, ledger, manifests, and incremental SQL files were removed from the active branch after confirming fresh installs use only `database/fresh_install.sql`. The old implementation remains recoverable in Git history.


### AUD-INT-001 — Integrate audio recording, real trimming, and publishing
- **Description:** Historical audio-recording composer work, superseded by the approved single-composer design that does not record or upload new audio.
- **Priority:** P1
- **State:** CANCELLED
- **Acceptance Criteria:** No audio recorder, WAV upload policy, or audio recording UI exists in the active composer. Existing published audio playback is retained only for compatibility.
- **Dependencies:** None; the composer requirements explicitly exclude audio recording.
- **Affected Files:** Removed `app/services/AudioWavPolicy.php`, `public/js/audio-recorder.js`, and `tests/php/audio-wav-policy.php`; `app/views/issues/show.php` and legacy issue audio metadata retained for published playback.
- **Test Results (verified 2026-11-03):** Exact current `main` SHA `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e` passed all three GitHub Actions workflows: PHP syntax check (run `41577446468`), Graphify dependency graph (run `41577446626`), and database fresh-install integration (run `41577446614`). All three database matrix jobs passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11; each ran `draft-audio-publish-integration.php` successfully, including audio publish metadata and rollback. PHP lint, all configured PHP regression steps, JS syntax, Graphify unit/generation/determinism checks also passed. The standalone `tests/php/audio-wav-policy.php` was not included in either workflow; its validation coverage was separately reviewed and exercised in an isolated local harness. Browser/device, real microphone permissions, and live-database behavior remain unverified.
- **Commit/PR:** Integration merge commit `ee66711032ebbf3dbc1d1ee2ecab25268a41f87b`; PR #51 merged into `main` as `7437b190335dc4bffba3d6a542b0372a4e85dbca`; source PR #48 also marked merged.
- **Implementation Notes:** The direct-publish composer does not load audio recording assets. Removed the now-unreferenced WAV validation service, recorder JavaScript, and standalone WAV policy test. Legacy audio playback and metadata remain for already-published content compatibility; no new audio is accepted by the composer.


### CONS-DB-001 — Canonicalize database name in tracked configuration
- **Description:** Use `zayanhardware_db` as the only active default in application DB configuration and the sample environment; align setup/backup documentation.
- **Priority:** P1
- **State:** COMPLETED (source changes merged; runtime unverified)
- **Acceptance Criteria:** `config/database.php` fallback is `zayanhardware_db`; `.env.example` uses the same value; fresh-install and backup/restore examples use the same name; no secret is committed. Local runtime/database confirmation remains separately tracked.
- **Dependencies:** Owner confirmation of canonical repository and DB name (confirmed 2026-11-02).
- **Affected Files:** `config/database.php`, `.env.example`, `database/FRESH_INSTALL.md`, `docs/DATABASE_BACKUP_RESTORE.md`.
- **Test Results:** No PHP lint, automated tests, database integration tests, local runtime checks, or Actions were run. Static review confirmed the updated defaults and setup docs; a disposable CI DB name `zayan_fresh_install_test` remains intentionally separate. Actual local DB existence/configuration is not verified.
- **Commit/PR:** PR #49 merged into `main` as `5d1dcf841db9c1a2fd9af2415bb3d3ea98512f36`: https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/pull/49.
- **Implementation Notes:** Existing local `.env` is intentionally not modified by a GitHub source change. Do not rename/create/migrate a live DB as part of this task.

### CONS-LOCAL-001 — Reconcile local workspaces into the official checkout
- **Description:** Inventory `zayan_hardware`, zayanv1/zayanv2, backups, temporary workspaces, Git status, local branches, and untracked/modified files; compare unique changes and integrate only reviewed files.
- **Priority:** P1
- **State:** BLOCKED
- **Acceptance Criteria:** Full read-only inventory completed; preserve every owner change and private artifact; produce a path-by-path reconciliation manifest; integrate only reviewed unique work; verify diffs; retain a recoverable archive before any cleanup; official folder remains `/opt/lampp/htdocs/zayan_hardware`.
- **Dependencies:** Read/write access to the owner's local filesystem through an authorized Work/Computer Use session.
- **Affected Files:** Local workspaces and Git metadata; exact paths pending inventory.
- **Test Results:** Not run; local filesystem is not exposed to this session.
- **Commit/PR:** None.
- **Implementation Notes:** No folder has been moved, renamed, archived, or deleted. No `git reset`, `git clean`, force push, or overwrite is permitted.

### CONS-PLAN-001 — Maintain project plan as source of truth
- **Description:** Establish this 12-section plan and keep task lifecycle records current.
- **Priority:** P1
- **State:** IN PROGRESS
- **Acceptance Criteria:** All required sections exist; every active task includes required fields; completed/cancelled history is retained.
- **Dependencies:** None.
- **Affected Files:** `PLAN.md`.
- **Test Results:** Structural source review pending after commit.
- **Commit/PR:** Plan maintenance remains ongoing; PR #49 was merged into `main` as `5d1dcf841db9c1a2fd9af2415bb3d3ea98512f36`. This audit update is isolated on `audit/verify-main-audio-20261103`.
- **Implementation Notes:** This file is the authoritative project task ledger.

### RESET-ENV-001 — Rebuild the local development environment from a clean baseline
- **Description:** Owner confirms the application is pre-launch, contains no real user information, and explicitly authorizes discarding all old local database contents and uploaded files. Rebuild the XAMPP database and private upload storage from a clean baseline. This authorization applies only to the confirmed local development environment, not any future production/customer environment.
- **Priority:** P1
- **State:** BLOCKED
- **Acceptance Criteria:** Confirm XAMPP local DB identity and project path; inspect schema, foreign keys, triggers, storage references, and migrations; establish one authoritative fresh-install schema; retire obsolete migration SQL and legacy structures only after dependency review; reset the confirmed local database and user-upload storage; bootstrap the first administrator through the guarded CLI; verify registration, login, both post types, image upload, and private-media authorization.
- **Dependencies:** Read/write access to the owner's XAMPP filesystem and MySQL; confirmed project path and database identity; source-level schema/storage dependency review.
- **Affected Files:** docs/DATABASE_CLEAN_START.md, database tree, DB models/services, local .env (DB_NAME only; secrets remain private), and local private-upload storage.
- **Test Results:** GitHub source/doc review only. No XAMPP database or filesystem operation has been performed.
- **Commit/PR:** Branch feat/simplified-help-composer-20261214; PR #8 remains open and draft.
- **Implementation Notes:** Old local development data and uploaded files are explicitly disposable. The clean reset must be target-guarded and must not affect source files, application assets, logs, or secrets. Keep one canonical schema source; do not blindly delete all SQL.

### CI-AUDIO-001 — Add standalone WAV policy test to PHP workflow
- **Description:** Add `tests/php/audio-wav-policy.php` to `.github/workflows/php-lint.yml` so RIFF chunk, padding, format, size, and duration validation remains a first-class CI regression check.
- **Priority:** P2
- **State:** PENDING
- **Acceptance Criteria:** Add one workflow step; preserve all existing jobs, triggers, matrix, and concurrency; verify the test passes on a final PR SHA after Actions budget/reset is confirmed.
- **Dependencies:** Confirm available Actions minutes/reset date or explicit paid-usage authorization.
- **Affected Files:** `.github/workflows/php-lint.yml`, `PLAN.md`.
- **Test Results:** The test passed in an isolated local harness; it is not currently invoked by the PHP workflow. Current main PHP and database workflows passed on SHA `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e`.
- **Commit/PR:** None.
- **Implementation Notes:** Do not trigger new PR workflows until Actions budget status is confirmed. Do not disable or delete any workflow.


### CONS-DB-002 — Audit all tracked database-name references
- **Description:** Search the complete tracked tree for active connection strings, environment defaults, setup scripts, examples, test configuration, and documentation that may still target legacy DB names.
- **Priority:** P1
- **State:** PENDING
- **Acceptance Criteria:** Categorize each match as active configuration, test fixture, historical record, or explanatory text; active config and connection commands use `zayanhardware_db`; historical evidence is not silently rewritten.
- **Dependencies:** Full Git tree/source search and local environment inspection.
- **Affected Files:** All DB/config/env-related tracked files, exact list pending.
- **Test Results:** Not run.
- **Commit/PR:** None.
- **Implementation Notes:** Initial focused updates cover the primary config and setup/backup examples; a complete source-wide audit remains outstanding.

### CONS-LOCAL-002 — Verify local DB target and application connectivity
- **Description:** Inspect local environment using redacted output and read-only DB identity/status checks; confirm the configured DB exists and matches the application schema.
- **Priority:** P1
- **State:** BLOCKED
- **Acceptance Criteria:** Confirm host/port/database identity without exposing credentials; verify schema/tables and migration status read-only; no live writes or migration execution.
- **Dependencies:** Local runtime and database access.
- **Affected Files:** Local `.env`, `config/database.php`, database metadata.
- **Test Results:** Not run.
- **Commit/PR:** None.
- **Implementation Notes:** Never rename, create, drop, migrate, or overwrite the live database without a separate reviewed plan and explicit approval.

### CONS-LOCAL-003 — Archive redundant workspaces safely
- **Description:** After reconciliation, archive redundant folders and verify the archive before considering removal.
- **Priority:** P2
- **State:** BLOCKED
- **Acceptance Criteria:** Every candidate folder has a reviewed inventory; archive is readable and checksum-verified; official checkout is complete; no unique changes or private media are lost; owner explicitly approves final deletion.
- **Dependencies:** CONS-LOCAL-001 and verified local archive destination.
- **Affected Files:** Local directories only, exact list pending.
- **Test Results:** Not run.
- **Commit/PR:** None.
- **Implementation Notes:** Do not delete folders during initial inventory or reconciliation.


### GIT-IGNORE-PRIVATE-STORAGE-001 — Ignore private runtime directories as directories
- **ID:** GIT-IGNORE-PRIVATE-STORAGE-001
- **Title:** Prevent Git status from traversing private runtime storage
- **Description:** Ignore the private logs, cache, and upload directories themselves instead of only their contents, so Git does not attempt to traverse inaccessible runtime directories during status checks.
- **Priority:** P2
- **State:** IN REVIEW
- **Acceptance Criteria:** Git ignore rules cover storage/logs, storage/cache, and storage/private directories; tracked application source and the public uploads .htaccess remain unaffected; no permissions or filesystem contents are changed.
- **Dependencies:** Existing private storage layout and Git ignore policy.
- **Affected Files:** .gitignore, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md.
- **Test Results:** Pattern source review confirms directory-level ignore rules. The same exact-head PHP/security, Graphify, and database integration workflows passed; local `git status` confirmation remains pending owner verification.
- **Commit/PR:** PR #27: https://github.com/zoba2012ahmed/zayan_hardware/pull/27.
- **Implementation Notes:** This prevents Git traversal warnings; it does not alter Apache/PHP filesystem permissions or log access.

### WORKSHOP-CAPTION-001 — Expose the optional caption on workshop uploads
- **ID:** WORKSHOP-CAPTION-001
- **Title:** Let members add an optional caption while uploading workshop photos
- **Description:** The dedicated work_showcase form described an optional caption in its page heading, but its description field was hidden by the regular-post-only branch. Render an optional caption field in the workshop flow and keep it separate from the help/knowledge composer.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** Workshop upload shows an optional description field with a 1000-character limit; the field is submitted as description and stored through the existing work_showcase path; at least one image remains mandatory; regular post form still has one details field and no title; server-side image validation and authorization remain unchanged.
- **Dependencies:** Existing work_showcase create endpoint and post-composer module.
- **Affected Files:** app/views/issues/create.php, public/js/post-composer.js, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md.
- **Test Results:** Source contract checks confirm the field/counter, 1000-character server limit, required image, and optional-body handling. GitHub Actions passed on exact head `2f98508533f0b5983271a28ef8b3c6252fc4fdc7`: PHP syntax/security run `50478830685`, Graphify run `50478830686`, and fresh-install database integration run `50478830721` across MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11. Local browser/upload runtime remains pending.
- **Commit/PR:** PR #27: https://github.com/zoba2012ahmed/zayan_hardware/pull/27.
- **Implementation Notes:** Reuses the existing description input contract; no new endpoint, schema, or database change.

### UI-UX-CONSISTENCY-004 — Unify profile, workshop and post-composer experience
- **ID:** UI-UX-CONSISTENCY-004
- **Title:** Establish a consistent mobile-first profile and publishing experience
- **Description:** Rework the profile, «طاولتي», and post composer around one field/card/icon/layout system; make device entry immediate; keep one user-authored details field so the first sentence is not copied into the visible post title; simplify image selection and workshop upload.
- **Priority:** P0
- **State:** IN REVIEW
- **Acceptance Criteria:** Device field is immediately visible; one details field carries the user's description and tested steps; title is not separately requested or duplicated from the first sentence; images are selected in a dedicated section below details; work-showcase images remain isolated to «طاولتي»; profile and workshop cards use consistent responsive spacing; device icons are legible vector icons; no schema changes; crop editor is reduced to crop/back/save only after its existing flow is inspected and regression-tested.
- **Dependencies:** Existing IssueController createIssue pipeline, ContentEditorService upload validation, profile/workshop data, existing avatar/photo editor implementation.
- **Affected Files:** app/controllers/IssueController.php, app/views/issues/create.php, app/views/issues/show.php, app/views/partials/issue-card.php, app/views/pages/settings.php, app/views/profile/show.php, public/js/post-composer.js, public/js/avatar-crop.js, public/css/post-composer.css, public/css/pages.css, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md, docs/ui-ux-system.md.
- **Test Results:** GitHub source review completed; PR #26 head `0995f0072394a2e2328d01e9b9f413df8a8a4c4a` passed PHP syntax, Graphify, and fresh-install DB integration. Follow-up composer fixes on PR #27 head `2f98508533f0b5983271a28ef8b3c6252fc4fdc7` passed all three workflows. Browser/mobile interaction and upload/crop runtime remain pending. No database changes.
- **Commit/PR:** PR #26: https://github.com/zoba2012ahmed/zayan_hardware/pull/26.
- **Implementation Notes:** The legacy title column receives a neutral content-type label while the full user-authored text remains in description; this avoids duplicating the opening sentence as both title and body. Device field is rendered open by default. Steps are entered naturally in the single details field. Existing server-side CSRF, rate limiting, MIME, size and image-dimension validation remain authoritative. Composer image previews support removal; the avatar editor was simplified to crop/back/save. Runtime interaction and output verification remain pending.

## 5. Backlog

- No additional backlog items are approved beyond the active tasks. Keep future feature requests and defects here with the required task fields; do not create parallel task ledgers.

## 6. Bugs & Technical Debt

### DB-UPDATER-INVENTORY-ORDER-001 — Normalize canonical inventory ordering
- **ID:** DB-UPDATER-INVENTORY-ORDER-001
- **Title:** Prevent false canonical schema mismatches caused by database collation ordering
- **Description:** Sort actual table and trigger inventories in PHP before strict comparison with the sorted canonical inventories.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** Identical table/trigger sets pass verification regardless of information_schema collation order; genuinely missing or extra objects still fail.
- **Dependencies:** Existing local forward updater and canonical fresh-install schema.
- **Affected Files:** bin/db-update.php, tests/php/database-update-forward-schema-policy.php, PLAN.md.
- **Test Results:** Regression assertion added; execution pending on the owner's local checkout. Local DB inventory reported 41/41 tables and 29/29 triggers with no missing or extra objects.
- **Commit/PR:** Branch feat/post-details-full-experience-20261226; stacked PR #34; not merged.
- **Implementation Notes:** Normalize actual table and trigger arrays using sort(..., SORT_STRING) before strict equality checks.


### DB-SCHEMA-POST-001 — Upgrade existing local database for post-details schema
- **ID:** DB-SCHEMA-POST-001
- **Title:** Apply the post-details engagement schema to an existing local database
- **Description:** The active post-details branch reads aggregate views and writes outcome/status/follow data, but an older local schema lacks `issues.views_count` and other branch-introduced objects. Add a checksum-pinned forward SQL update and make the local updater safely recognize missing canonical objects supplied by pending updates.
- **Priority:** P0
- **State:** IN PROGRESS
- **Acceptance Criteria:** Preserve all existing rows; add `issues.views_count`, `issues.pinned_reply_id`, `issue_replies.owner_outcome`, restore the missing `issue_likes` table, and add the four post-details tables; take a private mysqldump backup before applying; dry-run lists the update; updater rejects missing objects not covered by pending SQL and rejects unexpected tables/triggers; final canonical table/trigger inventory passes.
- **Dependencies:** Active branch `feat/post-details-full-experience-20261226`; local XAMPP MariaDB, `.env` target verification, mysqldump backup.
- **Affected Files:** `database/updates/20261227_000000_post_details_engagement_schema.sql`, `bin/db-update.php`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`, `docs/LOCAL_DATABASE_UPDATE.md`, `docs/MIGRATION_READINESS.md`, `AI_CONTEXT.md`, `tests/php/database-update-forward-schema-policy.php`.
- **Test Results:** The initial dry-run/apply stopped at a stale baseline requirement for `issue_likes`; the baseline was corrected and the forward update now restores that table idempotently. Owner subsequently recreated the local experimental database and verified 42 tables and 29 triggers, with both `fresh_install_v1` and `20261227_000000_post_details_engagement_schema` recorded in `schema_update_log`. `bin/db-update.php --dry-run` passed with no pending updates (exit 0); `tests/php/database-update-forward-schema-policy.php` passed 16/16 checks (exit 0). Disposable MySQL/MariaDB integration and full application runtime verification remain pending.
- **Commit/PR:** Active branch `feat/post-details-full-experience-20261226`; draft PR #34; not merged.
- **Implementation Notes:** Never replay `database/fresh_install.sql` against this non-empty database. The updater must validate that every missing canonical table/trigger is created by a pending update before applying DDL. The local 36-table database is one table short of the 37-table base schema (`issue_likes` missing); the pending update now restores it and creates the four post-details tables.

### POST-DETAILS-SHOW-PARSE-001 — Remove duplicated reply-card markup from issue details
- **ID:** POST-DETAILS-SHOW-PARSE-001
- **Title:** Remove duplicated reply-card markup from issue details
- **Description:** The end of the discussion feed in `app/views/issues/show.php` contained a second, orphaned copy of the nested-reply form and closing PHP control structures already owned by `app/views/issues/reply-card.php`. This caused a PHP parse error at line 196 and interrupted rendering of the details page.
- **Priority:** P0
- **State:** IN REVIEW
- **Acceptance Criteria:** `php -l app/views/issues/show.php` passes; the discussion feed still renders each reply through the existing `reply-card.php` partial; the top-level comment composer remains present exactly once; focused regression checks pass.
- **Dependencies:** None.
- **Affected Files:** `app/views/issues/show.php`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`, `AI_CONTEXT.md`.
- **Test Results:** Before the correction, owner-side PHP lint reported `unexpected token "endif", expecting end of file` at line 196. The duplicated 13-line fragment was removed by source review and the original partial include and single top-level composer were confirmed in the updated source. Post-fix local PHP lint is pending owner update; CLI boot, public-router policy, and POST CSRF policy passed before the fix (CSRF: 45 routes checked; 2 public POST routes allow-listed).
- **Commit/PR:** Commit `ae5296909fc633ef625c6a0303ad77faba276636` on `feat/post-details-full-experience-20261226`; included in draft PR #34; not merged.
- **Implementation Notes:** Reply rendering and nested reply controls remain exclusively in `reply-card.php`. Only the orphaned duplicate fragment was removed; the standalone comment composer and surrounding discussion controls were retained.

### PHP-FEED-QUOTE-001 — Fix Issue feed SQL string parse error
- **ID:** PHP-FEED-QUOTE-001
- **Title:** Fix Issue feed SQL string parse error
- **Description:** Issue::feed() used a PHP single-quoted string containing the SQL literal 'work_showcase', causing a PHP parse error. Change only the outer PHP SQL string delimiter while preserving the SQL filter and bounded LIMIT behavior.
- **Priority:** P1
- **State:** IN PROGRESS
- **Acceptance Criteria:** php -l app/models/Issue.php passes; git diff --check passes; source review confirms the work_showcase exclusion and 1–100 LIMIT clamp are unchanged; no database operation is required.
- **Dependencies:** None.
- **Affected Files:** app/models/Issue.php, PLAN.md, UPDATES.md, docs/CURRENT_STATE.md.
- **Test Results:** Not yet run. PHP lint and local diff checks are pending.
- **Commit/PR:** Branch fix/issue-feed-parse-error-20261219-r2; PR pending.
- **Implementation Notes:** Based on feature branch head a4ae8c4e0c692a1cdcd1ae1700abd4fa6a3a1120. No database, migrations, or unrelated source files changed.


- **DB-name drift:** Tracked default and sample environment previously used `zayan_hardware`; primary defaults were changed on the current branch, but full-tree/local audit remains pending.
- **Repository metadata drift:** `AI_CONTEXT.md` previously named a different GitHub owner; corrected to the owner-confirmed canonical repository on this branch.
- **Local/GitHub divergence:** Historical handoff says local checkout is on `local/audit-update-20261031` with modified/untracked files. Re-verify before any local Git operation.
- **Backup/media assurance:** Historical backup path/hash is not proof of current existence or successful restore; private-media backup remains unverified.

## 7. New Ideas & Feature Requests

### DB-RESET-ARCH-001 — Establish a greenfield database and retire legacy SQL paths
- **Description:** Reassess the schema as a pre-launch greenfield product. Keep one canonical fresh-install schema, identify and retire obsolete historical SQL/migration paths, and remove unused draft/audio-era schema only after tracing every runtime/test dependency. The owner authorizes breaking changes and deletion of obsolete local development data; preserve required application tables and security constraints.
- **Priority:** P1
- **State:** IN REVIEW
- **Acceptance Criteria:** Inventory SQL files, tables, triggers, FKs, migration ledger, model queries, test fixtures, and setup references; retain one schema source; make fresh install deterministic on supported MySQL/MariaDB; remove proven-dead draft schema/code and all incremental migration paths; update docs/CI; validate on disposable DB engines. XAMPP runtime acceptance remains a separate blocked operator step.
- **Dependencies:** Read-only source/schema inventory and full source checkout; local XAMPP access for runtime verification.
- **Affected Files:** `database/**`, `bin/managed-migrate.php`, DB models/services, setup docs, tests, CI workflows, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`.
- **Test Results:** Final verified source commit `39325d680bd3de5fdd565940d9f93d3d25b1e04e`: PHP syntax passed (run `49201991954`); Graphify passed (run `49201991857`); fresh-install database integration passed on MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11 (run `49201991882`, all three matrix jobs successful). Static inventory: 36 SQL tables match 36 CI expected tables; 29 triggers match 29 CI expected triggers; no numbered migration SQL, managed runner, migration ledger, draft schema, or unused audio recorder/WAV policy assets remain. XAMPP runtime/reset remains unverified.
- **Commit/PR:** `feat/simplified-help-composer-20261214`, final verified source commit `39325d680bd3de5fdd565940d9f93d3d25b1e04e`; draft PR #8 remains open and unmerged.
- **Implementation Notes:** Removed `post_drafts` and `post_draft_media` from the canonical fresh-install schema; removed their retention FK and the obsolete draft publish/media recovery integration steps from the CI workflow. Deleted the now-unrouted draft controller/model/publishing service, draft view, draft JS, and draft-specific integration tests. Removed all 22 numbered migration SQL files, managed migration directory, migration runner, migration ledger, migration-file viewer, and stale migration docs. Removed unused audio recorder JS, WAV policy service, and standalone WAV test; legacy published audio playback remains read-only. `database/fresh_install.sql` is the sole canonical schema source.



### COMPOSER-HELP-001 — Rebuild the post creation and publishing architecture
- **Description:** Treat this as a greenfield redesign of the create/publish flow: replace the current multi-stage composer and draft-centric architecture with a direct, single-screen composer. Breaking changes to obsolete create-flow internals are allowed after dependency review; preserve published content and unrelated workflows. A compact post-type selector at the top defaults to `help_request` and also offers `knowledge_share`. The same composer structure is retained for both types; only labels, placeholders, helper copy, and type-specific outcome/reputation behavior change.
- **Priority:** P1
- **State:** IN PROGRESS
- **Acceptance Criteria:**
  - One unified writing surface; no visible title field, wizard stages, or mandatory device/category/steps/media fields. A short problem/explanation alone is sufficient to submit, subject to safe server-side length and abuse validation.
  - Remove draft functionality from the post-creation experience entirely: no draft creation, draft save/load/restore, autosave, synchronization, revision polling, or draft-related UI/state in the new composer. Publishing is direct from the single composer.
  - Audit all draft/synchronization code dependencies before removing shared code. Remove obsolete draft-only routes/services/assets only when confirmed unused by editing, publishing, or other workflows. Do not break existing published-post editing or secure media handling.
  - The owner authorizes a radical create-flow redesign and says current information is not important. Owner explicitly authorizes deleting old local-development content and uploaded media because the project is pre-launch and has no real user information. This authorization applies only to the confirmed XAMPP development target. Draft-only runtime code and schema are being retired from the new baseline; historical incremental SQL is being reviewed separately.
  - The type selector is visible at the top, defaults to Help Request, and can switch to Knowledge Sharing without clearing the body, selected device, steps, or images.
  - Device and Steps are toggleable composer sections: first click selects/shows the section; clicking again deselects/hides it. Both are optional and their content remains safe while the user edits the post type or other sections.
  - The image control supports multiple images. Each selected image is previewed in an organized attachment area and can be individually removed or replaced before publishing. No audio recording in this composer.
  - Steps are optional and rendered as an editable ordered list within the same composer, not as a separate wizard page or mandatory field.
  - Placeholder and helper text adapt to Help Request versus Knowledge Sharing without changing the overall layout.
  - Help Request retains the existing correct-solution selection and associated points/reputation behavior. Knowledge Sharing does not expose a correct-solution selector and does not award points for selecting a correct solution.
  - Backend authorization, CSRF, rate limiting, upload MIME/size/path validation, private storage, safe rendering, and existing content-history/data-preservation guarantees remain enforced server-side.
  - Keep the published-post discussion, edit, attachment, repair, reputation, personal-help, and account/security workflows. Remove obsolete draft persistence from the clean baseline and runtime. The owner authorizes discarding old local XAMPP development data/media only after confirming the exact local target; this does not authorize deleting any future production/customer data. Add `knowledge_share` directly to the canonical fresh-install schema; no incremental migration is needed for the clean baseline.
- **Dependencies:** Review current routes, IssueController validation, ContentWriteService, upload/edit services, schema constraints, correct-solution/reputation logic, and existing composer assets. Confirm draft-only classes, routes, tests, and schema have no active consumers before removal. Confirm the final type-specific copy and compatibility behavior before implementation.
- **Affected Files:** `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`, `docs/post-composer-and-drafts.md`, `app/controllers/IssueController.php`, `app/controllers/FeedController.php`, `app/models/Issue.php`, `app/services/ContentWriteService.php`, `app/views/issues/create.php`, `app/views/issues/show.php`, `app/views/my-posts/index.php`, `public/js/post-composer.js`, `public/css/post-composer.css`, `config/routes.php`, `database/fresh_install.sql`, `.github/workflows/database-migrations.yml`, and focused integration tests.
- **Test Results:** `node --check` on a local copy of the new composer JS exited 0; `php -l` on a local copy of the new create view exited 0; `php -l` on isolated copies of the new controller methods and Issue::create method exited 0. These are syntax-only checks of copied snippets, not a full checkout lint. No automated tests, disposable DB integration, browser/device acceptance, CI, or migration execution has been performed.
- **Commit/PR:** Branch `feat/simplified-help-composer-20261214`; draft PR #8: https://github.com/zoba2012ahmed/zayan_hardware/pull/8; not merged.
- **Implementation Notes:** Owner explicitly authorizes radical architectural/UI changes within the create/publish feature and discarding pre-launch local XAMPP data/media. Draft-only controller/model/publishing service, view, JS, tests, and fresh-install tables are removed. Historical incremental SQL remains temporarily as a non-install archive while references are audited. Keep published-post read/edit, replies, repair outcomes, reputation, personal-help, security, and private-media authorization behavior. Device and Steps controls use selected/unselected toggle states. Multiple image previews must support per-image removal/replacement. Type switching changes copy and type-specific solution/points behavior, not the composer structure. Do not restore the previous title field, rich-text B/H toolbar, audio recording, mandatory category/device requirements, autosave, or wizard flow unless the owner explicitly revises this specification.

- Future workspace automation should generate a reconciliation manifest and checksum-verified archive before any cleanup.

## 8. Completed Tasks

### UI-ISSUE-WIZARD-001 — Split issue creation into two server-backed stages

- **Description:** Replace the single long issue composer with two distinct PHP-rendered pages using the registration wizard visual language. Stage 1 contains the title, written/audio details, and image/video attachments. Stage 2 contains post type, device/manufacturer, help category, tested steps, and final publish.
- **Priority:** P1
- **State:** COMPLETED (implementation merged; runtime acceptance pending)
- **Acceptance Criteria:** Implemented distinct authenticated server routes and URLs; Stage 1 validates and synchronizes the revisioned draft and media before continuing; Stage 2 loads only the current user's draft and validates Stage 1 title/details; Previous/continue navigation retains the same draft; existing CSRF, draft ownership, revision checks, upload policy, audio/image editing, and atomic publishing paths are reused; responsive RTL stepper added. Browser/mobile and end-to-end acceptance remain pending owner runtime testing.
- **Dependencies:** Existing revisioned PostDraft system, private draft-media routes, composer JS/editor/audio modules, device catalog, and DraftPublishingService.
- **Affected Files:** `config/routes.php`, `app/controllers/IssueController.php`, `app/views/issues/create.php`, `public/js/post-composer.js`, `public/css/post-composer.css`, `docs/post-composer-and-drafts.md`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`.
- **Test Results:** Static review of all 9 changed files and PR diff only. No tests, lint, browser checks, backups, database operations, migrations, or Actions were run per owner instruction. Runtime stage transition, media/audio recovery, and publish behavior remain unverified.
- **Commit/PR:** PR #5 squash-merged into `main`: https://github.com/zoba2012ahmed/zayan_hardware/pull/5. Merge commit `f09273c84ca58def4538bde210aef945f7599559`; feature head `2c4ee2c76cbc72fb9d3a32f3a90d7275f2e1c0b2`; corrective view commit `2c4ee2c76cbc72fb9d3a32f3a90d7275f2e1c0b2`.
- **Implementation Notes:** Fixed a source-review finding before merge: the tested-steps section was nested inside the Stage 1 wrapper and therefore hidden in Stage 2; it now sits inside Stage 2. No schema change or migration. Merge is source-control completion only; local runtime/deployment are not implied.

### UI-POST-EDITOR-002 — Restore and harden the post-details Markdown toolbar
- **Description:** Add the RTL CodeMirror formatting toolbar and line-aware editing behavior while preserving audio recording/WAV trimming, drafts, and managed migrations in the same application repository.
- **Priority:** P2
- **State:** COMPLETED
- **Acceptance Criteria:** Toolbar actions cover bold, italic, heading, bullet/numbered lists, quote, inline code, code block, and divider; active states track the cursor line; inline and block formatting and list continuation are implemented; textarea/draft synchronization is retained; generated bundle is committed; documentation is updated; changes are merged into the single `main` branch.
- **Dependencies:** No database work; owner explicitly instructed no tests and no backup.
- **Affected Files:** `app/views/issues/create.php`, `public/css/post-composer.css`, `public/js/post-composer.js`, `public/js/post-details-editor.entry.js`, `public/js/post-details-editor.bundle.js`, `docs/post-composer-and-drafts.md`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`.
- **Test Results:** No tests, browser checks, or backups were run, per owner instruction. The owner had previously run the bundle build and syntax checks before commit `9f89dc3`; no new verification is claimed. Draft save/reload and desktop/mobile behavior remain unverified.
- **Commit/PR:** PR #4 squash-merged into `main`: https://github.com/zoba2012ahmed/zayan_hardware/pull/4. Merge commit `ba1ad2e91d929dad049ab0f61f50aab4f312ba6f`; feature branch head `303f6986ceef021f70665619ab089ea1b5ff0bef`. PR #3 was closed without merging.
- **Implementation Notes:** One repository and one existing database configuration remain in place. No database was created, modified, or migrated; no backup, tests, deployment, or local filesystem operation was performed. Source-control merge only; local runtime and database state remain unverified.


### SYNC-REPO-001 — Import and validate the complete upstream project snapshot
- **Description:** Synchronize the full PHP MVC application, documentation, database schema/migrations, tests, tooling, and GitHub Actions workflows from the verified upstream main snapshot into this repository while preserving target history and adapting repository identity/handoff documentation.
- **Priority:** P1
- **State:** COMPLETED
- **Acceptance Criteria:** All 231 upstream blobs are represented at matching paths/content in the target snapshot; no target-only tracked files are silently discarded; all three workflow files are present and unchanged from upstream; README/AI_CONTEXT/PLAN/CURRENT_STATE identify this repository as the working target; no secrets, `.env`, runtime uploads, logs, or private user data are introduced; target PR is reviewed and target-main CI is verified before claiming ready.
- **Dependencies:** Target GitHub write access; review of target-main baseline; Actions usage allowance for target CI.
- **Affected Files:** Full tracked source tree; `.github/workflows/*`; `README.md`, `AI_CONTEXT.md`, `PLAN.md`, `UPDATES.md`, `docs/CURRENT_STATE.md`.
- **Test Results:** Upstream exact commit `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e` passed PHP workflow run `41577446468`, Graphify `41577446626`, and DB matrix `41577446614` (MySQL 8.0, MariaDB 10.4.32, 10.11). Target PR #1 checks passed on `a2f134815c297a1354daaa997487f450357c4320`: PHP run `41582709936`, Graphify `41582709881`, DB matrix `41582709948`. After merge, target `main` commit `f187904361df51cd9e9d589b1acd228b81cb63d0` passed PHP run `41582836947`, Graphify `41582836873`, and DB matrix `41582836974`.
- **Commit/PR:** Branch `sync/full-project-from-upstream-20261103`; PR #1 merged: https://github.com/zoba2012ahmed/zayan_hardware/pull/1. Merge commit `f187904361df51cd9e9d589b1acd228b81cb63d0`.
- **Implementation Notes:** Target baseline SHA `7ec6c4844df85be07573e29e10debba557871880`; upstream snapshot SHA above. Preserved target Git history; no force-push or direct-main update. All 231 blobs / 278 tree entries are present on target main. No target-only paths existed before synchronization. All three workflow files match upstream byte-for-byte. Historical PR links in imported docs refer to the upstream repository unless explicitly stated otherwise.

### AUDIT-REPO-DIFF-001 — Compare both connected GitHub repositories and verify current main
- **Description:** Compare the connected primary repository with `zoba2012ahmed/zayan_hardware`, preserve all source, and verify the merged audio feature and CI evidence.
- **Priority:** P1
- **State:** COMPLETED
- **Acceptance Criteria:** Compare complete Git trees and blob SHAs; identify unique files; verify current main Actions; review audio migration policy; record exact test evidence without triggering unnecessary CI.
- **Dependencies:** Read access to both connected GitHub repositories.
- **Affected Files:** Documentation only; no product source or workflow YAML changed.
- **Test Results:** Primary tree 278 entries / 231 blobs; comparison tree 128 entries / 108 blobs. All 108 comparison blobs exist in primary; zero comparison-only files; 123 primary-only blobs; only README.md differs among shared file blobs. Current main SHA `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e` passed PHP, Graphify, and database integration workflows; three DB engines passed, including audio publish/rollback integration. Isolated WAV policy test harness passed; no live DB or browser/device test performed.
- **Commit/PR:** Documentation record on `audit/verify-main-audio-20261103`; no PR opened because Actions billing allowance could not be verified.
- **Implementation Notes:** No files were copied from the comparison repository because it contained no unique blobs. No source branches were deleted, no migrations were applied, and no workflows were modified or manually rerun.


- **CONS-DB-001 (partial source implementation, 2026-11-02):** Updated `config/database.php`, `.env.example`, `database/FRESH_INSTALL.md`, and `docs/DATABASE_BACKUP_RESTORE.md` to use `zayanhardware_db`. Verification remains pending; do not mark runtime connectivity as complete.
- **Repository identity correction (2026-11-02; superseded 2026-11-03):** `AI_CONTEXT.md` was updated to `zayanfordesign/ZayanHardwareWebsite` based on the then-recorded owner confirmation. The connected repository, merged PR history, and current canonical target were re-verified on 2026-11-03 as `abdelhamidzayansocial-wq/ZayanHardwareWebsite`; the earlier identity is historical and superseded.

## 9. Technical Decisions

- Canonical GitHub repository: `abdelhamidzayansocial-wq/ZayanHardwareWebsite` (verified against the connected GitHub account and merged PR history on 2026-11-03). Historical references to `zayanfordesign/ZayanHardwareWebsite` are stale and superseded.
- Active local checkout observed on 2026-12-18: `/opt/lampp/htdocs/zayan_community`. Reconfirm the path after the clean reinstall before any destructive operation.
- Canonical database name requested by owner: `zayanhardware_db`.
- Default Git workflow is a dedicated feature branch. For MIG-OPEN-001 only, the owner explicitly overrode that rule and requested direct commits to `main`; do not generalize this one-task override to future work.
- Never overwrite owner-local changes or delete workspace folders before inventory, reconciliation, and verified archive.
- Keep secrets in local environment only; commit only safe templates.
- Owner request (2026-12-18): GitHub `main` is the source of truth for code, canonical schema, and forward SQL updates; the live database remains local to XAMPP. The local updater is restricted to `zayanhardware_db`, requires exact XAMPP identity, and is non-destructive. No updater is considered ready until automated tests and disposable database integration pass.
- Owner-approved local experimental DB replacement is allowed only after exact target verification; no destructive operations against hosted/shared/production data.

## 10. Testing & Verification

- **2026-12-29 icon-first post details:** 18/18 initial source-contract assertions and 14/14 final regression assertions passed; all 37 icon-only controls have Arabic accessible names/tooltips. PHP lint, JavaScript syntax validation, browser interaction and responsive XAMPP acceptance remain pending; GitHub Actions not triggered.

- **DB-SCHEMA-POST-001 (2026-12-27):** Forward-only, backup-gated schema update is recorded in the local experimental database. Owner verified 42 tables, 29 triggers, both schema-ledger entries, and updater dry-run PASS with no pending updates (exit 0). The focused forward-schema policy test passed 16/16 (exit 0). Disposable DB integration remains pending.
- **POST-DETAILS-SHOW-PARSE-001 (2026-12-27):** Owner-side PHP lint exposed an orphaned duplicate reply-card fragment in `app/views/issues/show.php` (parse error at line 196). Removed the duplicate from the existing branch; the `reply-card.php` include and single comment composer remain. Pre-fix CLI boot, router and CSRF checks passed (45 routes; 2 allow-listed). Post-fix PHP lint and complete syntax sweep are pending.

- Final verified source commit for the greenfield schema retirement: `39325d680bd3de5fdd565940d9f93d3d25b1e04e`.
- PHP syntax check passed: GitHub Actions run `49201991954`.
- Graphify dependency graph passed: GitHub Actions run `49201991857`.
- Fresh-install database integration passed: run `49201991882`; MySQL 8.0, MariaDB 10.4.32, and MariaDB 10.11 all succeeded.
- Static source inventory confirmed 36 CREATE TABLE statements match the 36 CI expected tables and all 29 expected triggers are present. No incremental migration paths, migration ledger, draft tables, or unused recorder assets remain.
- Main baseline verification above applies only to its recorded 36-table commit. The current post-details branch adds issue_status_history, issue_bookmarks, issue_followers and issue_reply_outcome_history plus owner_outcome, pinned_reply_id and views_count. The new branch has no PHP lint, JavaScript syntax, automated integration, local XAMPP, backup/restore, or browser verification yet. No local database or filesystem reset has been performed.
- CI usage policy: read `docs/github-actions-policy.md`; do not trigger repeated runs solely for documentation changes.

## 11. GitHub References

- PR #37: https://github.com/zoba2012ahmed/zayan_hardware/pull/37 — draft icon-first post-details UX, stacked on PR #34; not merged.

- Repository: https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite
- Target main before synchronization: `7ec6c4844df85be07573e29e10debba557871880`.
- Target main after synchronization: `f187904361df51cd9e9d589b1acd228b81cb63d0`.
- Working branch: `chore/repository-db-name-consolidation`
- PR #49: https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/pull/49 — merged as `5d1dcf841db9c1a2fd9af2415bb3d3ea98512f36`.
- PR #51: https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/pull/51 — audio integration merged as `7437b190335dc4bffba3d6a542b0372a4e85dbca`.
- PR #52: https://github.com/abdelhamidzayansocial-wq/ZayanHardwareWebsite/pull/52 — documentation follow-up merged as `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e`.
- PR #34: https://github.com/zoba2012ahmed/zayan_hardware/pull/34 — draft stacked post-details foundation, based on feat/post-discussion-closure-20261223; not merged.
- Current verification runs on `7baee0a19fc2147d8b7a46bc4b4d7717db776e0e`: PHP `41577446468`, Graphify `41577446626`, database matrix `41577446614`.
- PR #48 (audio recording/trimming): source was integrated on `integration/audio-feature-merge-20261103` as merge commit `ee66711032ebbf3dbc1d1ee2ecab25268a41f87b`. PR #51 merged the integration branch into `main` as `7437b190335dc4bffba3d6a542b0372a4e85dbca` on 2026-11-03. GitHub also marks source PR #48 merged through the second parent commit `ee66711032ebbf3dbc1d1ee2ecab25268a41f87b`.

## 12. Next Priority

Next priority: owner-side desktop/mobile acceptance for POST-DETAIL-MODAL-001, including modal open/close, comment and reply interactions, attachment/emoji controls, and direct-link fallback.

Next priority: owner-side PHP lint, JavaScript syntax validation, and desktop/mobile browser acceptance for POST-DETAILS-ICON-FIRST-UX-001. Keep PR #34 and the icon-first UX PR draft/unmerged until focused and runtime verification is complete.
