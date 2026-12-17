# Direct-publish post composer and draft retirement

## Active create experience
- Single-screen Arabic RTL composer; no wizard.
- Type selector defaults to help_request and offers knowledge_share.
- One required body field. The server derives the internal title from the first sentence for compatibility with the issue record.
- Body-only publishing is supported. Device, steps, and images are optional.
- Device is free-form. Steps are an optional ordered list stored in issues.steps_json.
- Multiple images can be previewed, replaced, or removed before submit. Upload validation and atomic private storage remain server-enforced.
- No audio recorder, draft editor, autosave, sync, revision polling, or IndexedDB persistence in the active create flow.
- Type switching changes copy/type only and leaves entered content intact.
- Help Request retains solution, repair-confirmation and reputation workflows. These are server-side restricted to help_request; Knowledge Sharing cannot select or award a correct solution.

## Draft retirement
- Draft and wizard HTTP routes are not registered.
- The fresh-install schema no longer creates post_drafts or post_draft_media.
- Draft-only controller/model/publishing code is not part of the active request path. Incremental migration files and runner have been removed; no migration execution path exists.
- Leaving a composer before publishing does not persist its content.

## Database baseline
- database/fresh_install.sql is the single canonical schema source for a new empty database.
- It supports only the current content types: help_request and knowledge_share.
- It keeps the device catalog, private attachment metadata, storage recovery records, rate limits, authentication/security tables, personal-help workflows, and the existing discussion/repair lifecycle.
- The numbered database/migrations directory and managed migration infrastructure are removed. Never replay historical SQL.
- No migration is required for a new local install. Existing local development databases may be recreated after confirming the exact XAMPP target.

## Security and acceptance
- Authentication, CSRF, per-user rate limits, MIME/size/dimension validation, private storage, transactional publish and file compensation remain server-enforced.
- Verify both post types, body-only posts, optional sections, multiple image upload/replace/remove, CSRF rejection, rate limiting, media rollback, and old published-post rendering.
- The CI fresh-install workflow asserts that legacy draft tables are absent.
