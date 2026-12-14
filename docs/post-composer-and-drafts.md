# Unified post composer and legacy draft retirement

## Active create experience
- Single-screen Arabic RTL composer; no wizard.
- Type selector defaults to help_request and offers knowledge_share.
- One required body field. The server derives the internal title from the first sentence for compatibility with existing schema and feed contracts; no separate title field is shown.
- Body-only publishing is supported. Device, steps, and images are optional.
- Device is free-form. Steps are an optional ordered list stored in the existing issues.steps_json column.
- Multiple images can be previewed, replaced, or removed before submit. Upload validation and atomic private storage remain server-enforced.
- No audio recorder or Markdown toolbar in this composer.
- Type switching changes copy/type only and leaves body, device, steps and selected images intact.
- Help Request retains correct-reply, repair-confirmation and reputation workflows. These are server-side restricted to help_request. Knowledge Sharing cannot select or award a correct solution.

## Draft and synchronization retirement
- The active composer performs no draft creation, save, load, restore, autosave, sync, revision polling or IndexedDB persistence.
- Wizard and draft HTTP routes are removed from the active route table.
- Legacy draft controller/model/service source, historical DB tables, rows and private files remain pending a separate dependency and retention review. This feature does not purge them.
- Published posts, replies, repair outcomes, reputation events, attachments and audit history are not deleted.

## Database
- Fresh installs include knowledge_share in issues.content_type.
- Existing installs use database/managed_migrations/021_knowledge_share_content_type.sql and its JSON manifest. Apply only through the managed CLI after a verified backup, reviewed target schema, and disposable-engine testing. Never run fresh_install.sql against an existing database.
- Existing steps_json is reused; no new steps table is needed.

## Security and acceptance
- Authentication, CSRF, per-user rate limits, MIME/size/dimension validation, private storage, transactional publish and file compensation remain server-side.
- Verify both post types, body-only posts, optional sections, multiple image upload/replace/remove, CSRF rejection, rate limiting, media rollback, and old post display/edit.
- No migration or live data operation is performed by this feature implementation.
