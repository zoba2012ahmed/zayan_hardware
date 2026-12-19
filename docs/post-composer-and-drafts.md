# Direct-publish post composer and draft retirement

## Active create experience
- Single-screen Arabic RTL composer; no wizard.
- Type selector defaults to help_request and offers knowledge_share plus work_showcase (the image-first “طاولتي” portfolio type).
- Help Request and Knowledge Sharing require a body. Work Showcase requires at least one image and allows an optional caption (up to 1000 characters); the server derives a safe internal title when the caption is empty.
- Body-only publishing is supported for Help Request and Knowledge Sharing. Device, steps, and images are optional for those types; Work Showcase requires images and makes its caption optional.
- Device is free-form. Steps are an optional ordered list stored in issues.steps_json.
- Multiple images can be previewed, replaced, or removed before submit. Upload validation and atomic private storage remain server-enforced.
- No audio recorder, draft editor, autosave, sync, revision polling, or IndexedDB persistence in the active create flow.
- Type switching changes copy/type only and leaves entered content intact. Work Showcase hides/disables the optional device/steps sections and does not appear in the general feed; it is listed separately in the profile “طاولتي” gallery.
- Help Request retains solution, repair-confirmation and reputation workflows. These are server-side restricted to help_request; Knowledge Sharing and Work Showcase cannot select or award a correct solution.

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
