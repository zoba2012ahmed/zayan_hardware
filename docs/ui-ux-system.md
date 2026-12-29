# UI/UX System Rules — Zayan Hardware

This document is the durable design-review checklist for new and revised product features. It records the concrete usability failures identified during the December 19, 2026 profile and publishing review so they are not repeated.

## Non-negotiable consistency rules

1. **One field, one purpose.** Do not ask for the same information in multiple fields or render the first sentence of a body as a duplicate title. If the legacy schema requires a title, derive a neutral type label or a deliberate short summary without copying the body verbatim.
2. **Primary task first.** The first required input for a workflow must be visible on entry. Do not hide essential fields behind optional toggles or tabs.
3. **Progressive, not fragmented.** Group inputs in the order people use them: device/context, details and attempted steps, media, final action. Avoid scattering one task across several controls.
4. **Stable visual grammar.** Reuse the same field height, label style, spacing scale, card radius, border, button hierarchy, icon size and mobile breakpoints. Do not invent a new style per page.
5. **Icons must be real and legible.** Prefer consistent inline SVG or the project's approved icon system. Do not use unsupported private-use glyphs, mixed emoji, or symbols that render as empty boxes.
6. **Media flow stays simple.** Selecting media must show clear previews and removal. Editing must expose only the actions needed for the task; photo crop should have a clear crop surface and exactly three actions: crop, back, save. The current avatar editor exposes crop/back/save only; verify its interaction and saved output before runtime-completion claims.
7. **Portfolio is not a post feed.** Workshop/portfolio uploads remain separate from ordinary help requests and knowledge shares. The owner must understand where the media will appear before saving.
8. **Mobile is a first-class layout.** Test narrow widths, RTL alignment, long Arabic text, large device names, keyboard focus, touch target size, sticky navigation overlap and bottom safe areas.
9. **Server validation is authoritative.** Client previews and validation improve usability only; preserve server-side authorization, CSRF, rate limiting, MIME, size and image-dimension checks.
10. **Review the complete journey.** Before calling a UI task done, inspect entry, validation failure, success, back navigation, empty state, populated state and mobile layout—not just the first screenshot.

## Recorded mistakes and prevention

| Mistake observed | Prevention rule |
|---|---|
| Device and steps were hidden behind extra buttons | Put the device field and details workflow directly in the page |
| The same opening sentence appeared as title and details | Keep one authored body; never duplicate its first sentence |
| Mixed emoji/private-use glyphs rendered inconsistently | Use inline SVG/project icon tokens |
| Image controls exposed replace/delete actions without a focused edit flow | Keep selection controls minimal; implement crop/back/save as one coherent editor |
| Profile, portfolio and composer spacing felt unrelated | Use shared card, field, spacing and responsive tokens |
| Workshop upload destination was not obvious enough | Label the destination and keep workshop upload separate |

## Acceptance checklist for every future feature

- [ ] Primary action and first required field are obvious without opening a menu.
- [ ] No duplicated data entry or repeated rendered content.
- [ ] Labels, helper text, errors and empty states are in Arabic and RTL-safe.
- [ ] Icons render consistently on Android and iOS browsers.
- [ ] Desktop and mobile spacing follow existing tokens.
- [ ] Loading, disabled, validation-error and success states are designed.
- [ ] Keyboard and touch interaction are usable.
- [ ] Server-side security and validation remain intact.
- [ ] The full journey has been source-reviewed and runtime-tested.
- [ ] Any mistake found is added to this document with a prevention rule.


## Additional regression lessons — 2026-12-19

| Observed failure | Permanent prevention rule |
|---|---|
| The workshop had an owner-only plus control, but the empty state did not explain where to add the first image. | Every empty portfolio state must contain its own explicit upload CTA, and the section heading must retain the same CTA when populated. |
| The composer accepted a device and body but did not expose the existing ordered-steps capability. | Render the device, one details field, and the ordered tested-steps field together on entry; never hide primary technical context behind optional tabs. |
| A legacy database title could be mistaken for a user-facing title and lead to duplicated content. | The composer has no title input. Keep the legacy title as a neutral internal type label and render the user-authored description exactly once. |
| The media entry point was not visually obvious, and advanced editing controls distracted from the task. | Use a single prominent image picker and a focused crop dialog with only drag/zoom, Back, and Save Crop. Keep removal as a separate preview action; do not add annotation/filter toolbars to publishing. |
| Menu and upload symbols used glyphs that looked inconsistent across devices. | Use consistent inline SVG icons with explicit dimensions, stroke, and accessible labels; never rely on font glyph alignment for primary actions. |
| The same UI rules were appended to unrelated stylesheets and could be overridden by later CSS files. | Put component-specific final styles in the component stylesheet loaded last, and review the complete stylesheet order before declaring the UI consistent. |



## Brand-specific specialization icons

- The profile «التخصص» row must use recognizable inline Apple and Android brand marks, not generic phone/robot placeholders, emoji, or externally loaded icon fonts.
- Keep the text labels (iPhone, Android) alongside the marks so meaning is never conveyed by a logo alone. Icons are decorative (aria-hidden) and inherit the chip text color.


## Additional regression lessons — composer and workshop media flow
| Observed failure | Permanent prevention rule |
|---|---|
| The regular composer quick navigation skipped the required details section. | Every primary composer section must have a matching quick-navigation destination, in the same order as the form. |
| The workshop photo form asked for a caption before the images and reused the same step number. | A portfolio upload is image-first; the optional caption follows the required media and every section number is unique. |
| A selected file count was not visible and the hidden picker had no reliable focus treatment. | Announce selected-image count and validation status, and keep the keyboard file-picker focus visibly associated with its upload zone. |


## Composer alignment regression rules — 2026-12-21
- A page header and its primary form must share the same centered width and alignment axis.
- Use one component stylesheet as the source of truth; do not stack repeated override blocks for the same composer selectors.
- Keep section padding, heading baselines, field heights, divider insets, counters, icon controls, and action buttons on a consistent spacing scale.
- Media grids must use predictable column counts at wide, medium, and narrow breakpoints; previews must never stretch or overflow their cards.
- Verify label nesting and semantic form markup as part of visual review, not only CSS appearance.


## Embedded composer media hierarchy (2026-12-21)
- In the regular composer, image selection, upload status and previews belong inside the main details card, below fault and repair-step inputs; avoid a second detached outer media card.
- Visually distinguish the fault subfield from the optional device-name field while keeping both within the main details surface.
- In RTL headers, verify the return arrow is physically on the right edge and its glyph points right; do not rely on DOM order assumptions alone.
- The post-type heading is unnumbered; section numbers are reserved for the ordered content stages, not the type selector.


## Composer details/media placement (2026-12-21)
- Keep the fault textarea as a distinct subfield within the main details card, not visually merged into the optional device-name input.
- Nest regular post media selection, upload status and preview grid inside the details card below fault and repair steps. Keep workshop portfolio media in its independent image-first section.
- The post-type heading is unnumbered. The RTL return arrow sits at the physical right edge and points right.


## Composer palette and counter restraint (2026-12-21)
- Use the shared cream canvas, white cards, ivory grouped fields and white input surfaces; reserve workshop green for labels, focus, selected states and key controls.
- Do not show character or selected-image counters in the composer unless the owner explicitly requests them. Preserve underlying max-length, file-count limits and accessible validation messages.
- Avoid duplicate detached media sections or numeric stage markers where the regular gallery is already embedded within details.


## Mobile post-type choices and centered page headings
- Keep primary page headings visually centered even when a back/exit control is present; position the control independently so it does not shift the title.
- On narrow mobile screens, two mutually exclusive post-type choices should remain compact side-by-side horizontal cards when their labels fit. Keep icon and label inline and preserve visible focus/selected states without horizontal overflow.


## Shared site-header separation
- Separate the shared site header from page content with a restrained neutral bottom edge and soft black shadow on every authenticated page, including create-post.
- Keep the treatment in the shared component stylesheet so pages do not drift into different header treatments.
- Preserve header menus, stacking, RTL alignment, responsive spacing and focus visibility.


## Create-post desktop sizing and publish icon
- On wide screens, keep the create-post page centered at approximately half the viewport width, capped at 54rem; preserve full-width mobile behavior.
- The publish icon uses the same semantic workshop-green color as the gallery add icon, while the publish CTA retains its soft-orange surface.
- Maintain visible vertical spacing between the shared site header and the create-post heading/return control.


## Responsive composer regression rule — 2026-12-21
- Do not use a fixed viewport percentage for a content form across all desktop sizes. Prefer a centered fluid container with a readable maximum width and responsive inline gutters.
- Primary actions inside forms should remain content-sized unless the workflow explicitly needs a full-width mobile CTA. Keep the button, label and icon in one coherent color treatment; avoid accidental two-tone styling.
- Verify the composer at wide desktop, compact laptop/tablet, and narrow mobile widths, including RTL text wrapping and horizontal-overflow checks.


## Icon-first action controls — 2026-12-29

- Use the same inline SVG stroke style and explicit dimensions for action icons within a page; do not mix emoji, text glyphs, private-use symbols, or externally loaded icon fonts.
- Icon-only controls must always include a concise Arabic `aria-label` and `title`. Do not remove accessible names when AJAX changes the state.
- Keep numeric counters visible beside icons. The metric meaning must remain available to screen readers.
- Use a minimum 40px touch target, clear focus-visible outline, semantic active/disabled/danger states, and reduced-motion support.
- Preserve visible text for content, section headings, status badges, menu choices, form labels, validation errors and destructive confirmations. Icon-only is for compact actions, not information users need to understand.
- Live feedback must be announced in a polite status region without replacing the control's icon.


## Social-feed interaction patterns (2026-12-29)

- Post, engagement and reply cards may use a familiar social-feed hierarchy: clear author identity, readable content, compact engagement metrics, and evenly spaced touch-friendly actions.
- Editing comments/replies should happen in the content's original position, with an explicit check-to-save and X-to-cancel pair. Avoid detached edit panels or modal dialogs for short text edits.
- Keep labels, status, technical metadata, and destructive explanations understandable; icon-only controls require Arabic accessible names and tooltips.
- Preserve RTL flow, visible focus, reduced-motion preferences, and minimum 40px interaction targets.


## Compact comment composer controls (2026-12-29)

- Compact comment/reply textareas should have a fixed height, disable native resizing, and scroll internally for long content.
- Use recognizable icon buttons for emoji selection and file attachment; keep the emoji picker accessible with expanded state, outside-click dismissal, and Escape support.
- Keep attachment previews and explicit remove controls visible after selection; hiding the native file input must not remove the accessible paperclip trigger.
