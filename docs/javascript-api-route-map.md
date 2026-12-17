# JavaScript-to-route dependency map

This map records active browser API calls and explicitly notes retired endpoints.

| Browser source | Request | PHP route | Authorization and validation |
|---|---|---|---|
| post-composer.js | Native multipart form submission | POST /issues/create | Authenticated; CSRF; per-user rate limit; body/type/steps validation; MIME/size/dimension checks; atomic private-media storage |
| drafts.js (legacy, inactive) | Historical draft delete form | No registered route | Retired; the legacy script/page is not part of the active create experience |

## Current composer behavior

- The composer is one server-rendered form. It does not use fetch/XHR for drafts, autosave, synchronization, revision polling, device catalog lookup, or model suggestions.
- The request includes the body, content type, optional free-form device text, optional steps[], and multiple attachments[] image files.
- Hidden optional sections are disabled at submit time, so inactive device/steps values are not sent.
- Image previews and replace/remove actions are client-side only; the server independently validates every uploaded file.

## Retired create-flow API surface

- GET /issues/create/details is no longer registered.
- /drafts and /drafts/* routes are no longer registered.
- Historical DraftController/PostDraft/DraftPublishingService source and DB tables are retained pending a complete dependency and data-retention review. Their presence in the repository does not mean the active composer uses them.
