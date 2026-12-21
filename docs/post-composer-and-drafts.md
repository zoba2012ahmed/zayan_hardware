# Direct-publish post composer and draft retirement

## Active create experience

## Current composer interaction (2026-12-21)
- The regular post type selector contains only «طلب مساعدة» and «مشاركة معلومة» and shows no explanatory subtitle under either choice.
- The optional device/component field is labeled by the section heading «اسم اللي شغال عليه» and uses the placeholder «مثال: iPhone 12 أو معالج Qualcomm».
- The regular composer header displays only «إنشاء منشور» in brand green; the «مشاركة فنية» eyebrow and explanatory subtitle below it are removed. The main body section is titled «العطل». Its textarea grows vertically as the member types; no redundant «التفاصيل» field label is displayed.
- The first optional step input appears automatically directly below the fault textarea inside the same cream-colored editor surface. There is no separate steps icon or add-step button: the last step row has a plus action to append another row, while earlier rows have a delete action. Enter also creates the next numbered input only after all existing steps contain text; the plus action follows the same rule and focuses the first empty step with a validation message. Deleting a row renumbers the rest. Each step remains a separate steps[] input. The existing controller accepts up to 30 steps, each up to 100 characters. The device name and regular fault description are also limited to 100 characters; the fault description must contain at least 10 characters. No character counters are displayed.
- The regular media area is titled «الصور»; clicking the heading or the square gallery icon opens the multiple-file picker. The first selected image is automatically marked «أساسية». Clicking any selected image opens actions for «معاينة»، «قص الصورة»، «حذف الصورة»، and «تعيين كأساسية». Full preview uses a separate dialog; crop uses the existing crop editor; delete removes the pending file; setting primary moves the image to first upload position and marks it «أساسية». If the primary image is deleted, the next image becomes primary automatically. The validated upload order is retained by the attachment write path. Only image MIME types are accepted; the eight-image cap and server-side MIME/size/dimension validation remain.
- The dedicated work_showcase / «طاولتي» flow retains its own image-first upload and optional caption UI.

- Single-screen Arabic RTL composer; no wizard.
- Type selector defaults to help_request and offers knowledge_share plus work_showcase (the image-first “طاولتي” portfolio type).
- Help Request and Knowledge Sharing require a body. Work Showcase requires at least one image and allows an optional caption (up to 1000 characters); the server derives a safe internal title when the caption is empty.
- Body-only publishing is supported for Help Request and Knowledge Sharing. Device, steps, and images are optional for those types; Work Showcase requires images and makes its caption optional.
- Device is free-form. Steps are an optional ordered list stored in issues.steps_json.
- Multiple images can be previewed, replaced, or removed before submit. Upload validation and atomic private storage remain server-enforced.
- No audio recorder, draft editor, autosave, sync, revision polling, or IndexedDB persistence in the active create flow.
- Type switching changes copy/type only and leaves entered content intact. Work Showcase hides/disables the optional device/steps sections and does not appear in the general feed; it is listed separately in the profile “طاولتي” gallery.
- Help Request retains solution, repair-confirmation and reputation workflows. These are server-side restricted to help_request; Knowledge Sharing and Work Showcase cannot select or award a correct solution.


### Unified main field and concise text limits (2026-12-21)
- The regular composer uses one main field wrapper for the device name, fault description, ordered steps and embedded photo/gallery area. These are visually separated subfields with a shared alignment, consistent width and responsive spacing.
- Device name: maximum 100 characters. Fault description: 10–100 characters. Each optional repair step: maximum 100 characters (up to 30 steps). No character counters are displayed.
- Client input limits are mirrored by server-side validation in `IssueController`; do not rely on browser maxlength alone.
- The separate work_showcase caption remains optional and retains its 1000-character limit. Input backgrounds use the warm cream page surface, with a subtle green focus border/ring. The submit row contains only the publish action, with no pre-publish helper sentence.


### Multi-image selection and primary image (2026-12-21)
- Clicking the media heading («الصور» in the regular composer or «صور العمل» in the workshop flow) and the gallery icon both open the same `multiple` file picker.
- The first selected image is the default primary image and is visibly marked «أساسية». Every image thumbnail opens the per-image action dialog: preview, crop, delete, or set as primary.
- Setting a new primary image moves it to index 0 in the upload FileList. Deleting index 0 naturally promotes the next selected image. Existing maximum of eight images and MIME/size/server validation remain unchanged.
- The browser picker may allow selecting several images in one operation; adding more later appends them while retaining the current primary unless the user explicitly changes it.


### Publish CTA and input focus treatment (2026-12-21)
- The submit row contains the publish/save button only; no helper sentence is shown beside it.
- The publish icon is sized independently from the label and enlarged for mobile, with a comfortable button height.
- The orange CTA uses the existing soft orange surface and accessible darker orange text tokens.
- Text inputs and textareas use the warm cream `--color-bg` surface (not white). Focus is shown with a quiet green border and soft green ring using semantic tokens.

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


## Composer interaction contract (2026-12-19)
- The publishing screen is a stable single-page flow.
- A compact sticky quick-navigation row jumps to the device, steps, and photos sections; device and steps remain visible by default and are never hidden behind a tab. It shows the type choice, device model, one user-authored details textarea, a visible multiline tested-steps textarea, and image upload in that order. No title input is shown.
- Each non-empty line in `steps_text` is converted server-side to one ordered step and persisted through the existing `steps_json` field. The post detail page renders those steps separately from the details body.
- The legacy title column remains populated with a neutral type label for schema compatibility. It is not a second user-authored field and must never repeat the first sentence of the details.
- Image previews provide a focused crop action. The crop dialog supports dragging and zooming, then only Back or Save Crop; the ordinary preview separately supports removing an image. The crop is client-side convenience only; server MIME, size, dimensions, and upload count checks remain authoritative.
- Workshop photo uploads are entered from the profile's «طاولتي» heading or its empty-state CTA and remain separate from regular help/knowledge posts.


## Composer and workshop media interaction contract — 2026-12-19
- Regular help/knowledge composer navigation exposes all four content sections: device, details, tested steps, and photos. The form sequence remains type → device → details → steps → media.
- The dedicated «طاولتي» upload is image-first: required work photos and previews come before the optional caption. Its section numbers are unique and ordered.
- The picker reports the number of selected images and accessible validation feedback. It remains keyboard reachable with a visible focus indicator.
- Multi-select, crop, removal, maximum eight images, and existing client-side type/size feedback remain; server-side authorization, CSRF, rate limiting, MIME/size/dimension checks, private storage, and atomic persistence remain authoritative.


## Reference-matched composer layout — 2026-12-21
- The regular composer is presented as four numbered cards in this exact order: 01 post type, 02 «اسم اللي شغال عليه», 03 «التفاصيل والخطوات», and 04 photos.
- The device/model input remains the existing optional device_model field; only its visible label and placeholder are clarified. It can contain a handset, component, or board-related name.
- Details and multiline ordered steps share one visual card while retaining the existing description and steps_text field names and server parsing/persistence behavior.
- The workshop work_showcase flow remains separate and keeps its required-photo-first, optional-caption behavior.
- Styling uses the established green/cream visual language, responsive two-choice type selector, cream input surfaces, subtle card borders, and mobile two-column image previews. Existing image preview, crop, removal, upload limits, and server security are unchanged.
- Browser pixel comparison against the supplied reference and local XAMPP interaction acceptance remain owner-side verification items.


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


## Single-field composer layout (2026-12-21)
- In the regular post composer, the optional device/part name and required fault description are grouped into one main field directly below the post-type selector. Each input retains its own visible label and existing field name/validation contract.
- Repair steps remain inside the shared editor. The attachment preview grid follows the main field, keeping up to four thumbnails per row at desktop width and the responsive mobile layout.
- The top-right return control uses a plain directional arrow, not an external-link icon.


## Full composer visual alignment (2026-12-21)
- The composer uses a single consolidated component stylesheet with a shared centered content width, aligned header and form, consistent section padding, equal type cards, unified name/fault/steps editor, aligned counters and gallery control, and a responsive media grid.
- Desktop media layout uses four columns, medium screens three, and narrow screens two. Publish controls and media dialogs follow the same spacing, border, radius, and focus treatment.
- The regular form keeps the images area below the unified main field. Work Showcase remains image-first with an optional caption.
- Existing field names, JavaScript data hooks, upload limits, crop/menu behavior, CSRF, authorization, and server-side media validation are unchanged.


## Embedded media and fault subfield refinement (2026-12-21)
- The regular composer nests its media heading, gallery picker, live status and selected-image grid inside the main details card, after the repair description and step inputs.
- The fault description is styled as a distinct subfield inside the details card. The type selector heading has no section number, and the RTL header return arrow is positioned at the right edge and points right.
- The separate workshop flow remains image-first. Existing upload field names, JavaScript data hooks, file limits, crop/actions, CSRF and server-side validation remain unchanged.


## Details/media placement update (2026-12-21)
- Regular composer image selection, upload status and preview grid are nested inside the «تفاصيل المنشور» section, beneath the fault and repair-step inputs. The «العطل» field has its own visible subfield border/surface inside the main details card.
- Removed the numeric marker from the type selector heading. The return arrow is physically aligned to the right edge of the RTL header and points right.
- Workshop «طاولتي» keeps its separate image-first flow. Existing upload and form contracts remain unchanged.
- Focused verification passed: 14/14 source assertions, JavaScript syntax compilation and CSS brace-balance. Browser/mobile runtime and real upload persistence remain unverified.


## Composer field palette and counter cleanup (2026-12-21)
- Removed the regular details «02» badge and the detached regular photos section/«04» badge; the regular gallery remains embedded under details. The workshop media section remains separate and image-first without a displayed number.
- Removed visible description, step, workshop-caption and selected-image count counters. Existing max-length attributes, eight-image cap and validation messages remain active.
- Unified the field palette around the shared tokens: white section cards, ivory field groups, white inputs and workshop-green labels/focus accents.


## Composer header and mobile type choices (2026-12-21)
- Center the «إنشاء منشور» header independently from the right-edge return arrow.
- At widths up to 520px, render «طلب مساعدة» and «مشاركة معلومة» side-by-side in compact horizontal cards, with icon and label inline. Preserve accessible native radio inputs, focus indicators and selected styling.


### Responsive layout and publish action (2026-12-21)
- The composer is centered with a fluid width capped at 56rem. Tablet and mobile layouts use the available viewport width with safe inline gutters rather than a fixed desktop percentage.
- The publish action is a compact content-sized button, not a full-width bar. Its background, border, label and send icon use one consistent green treatment with a white foreground; the icon must not retain a contrasting accent color.
- At narrow widths, the type selector, step rows, fields and media grid must remain within the composer without horizontal overflow. Browser checks at desktop, tablet, and narrow mobile widths are required before runtime acceptance.
