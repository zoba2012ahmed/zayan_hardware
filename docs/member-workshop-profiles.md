# Member profiles, workshop portfolio and five-star reputation

## Product behavior

- The public profile identifies the technician's technical specialization and keeps verified skill assessments distinct from community reputation.
- The profile's overall community reputation uses a system-calculated five-star scale, defaults to 5/5, and is displayed publicly. It is driven by verified positive and negative events, not peer-submitted star reviews.
- Only verified system events may change the score. Positive events can restore a score reduced by penalties; the score is capped at 5 and cannot exceed the maximum.
- The profile's contribution summary focuses on accepted/approved repair solutions. Ordinary replies, unresolved suggestions, and self-reported claims are not counted as confirmed solutions.
- Reputation points remain backed by the append-only reputation event ledger. Profile display must not rewrite or delete historic events.

## “طاولتي” workshop portfolio

- This is a distinct image-first portfolio, not a help request or knowledge-sharing article.
- A work entry may contain one or more validated images and an optional short caption; an explanatory paragraph is not mandatory.
- Entries are displayed in a separate profile section and retain their own comments and likes.
- Only the owner may create, edit, or hide their entries. Hiding must preserve records and referenced media according to the repository retention rules.
- Uploads must use the established private-media validation, storage, compensation and authorization patterns. Never place private uploads under the public document root.
- Comments and likes require authenticated users, CSRF validation, object-level authorization, and rate limiting. A user cannot like their own entry if the product rules prohibit self-engagement.

## Five-star reputation policy

- The default score is 5/5 and the public display always uses five stars.
- The score is system-calculated from verified positive and negative reputation events, with a hard range of 0–5.
- The owner has not yet approved the exact weight of each positive/negative event. Keep the weighting explicit and centrally defined; do not silently invent weights.
- Skill assessment scores (currently represented on a 0–100 scale) remain a separate verified-skill metric and must not be converted into community stars.

## Data and security

- The canonical schema source is `database/fresh_install.sql`; there is no incremental migration runner.
- Any new tables must use foreign keys and indexes appropriate to profile listing and per-member uniqueness.
- Preserve historical posts, replies, technical results, attachments, edit history, and reputation events. Prefer soft hiding where moderation/owner actions require removal from normal display.
- Public profile visibility does not imply public filesystem access. Media delivery must pass through an authorized controller and canonical-path/MIME checks.

## Acceptance and verification

- Verify image-only portfolio publishing, multiple images, optional caption, per-entry comments and likes, duplicate-like/rating prevention, self-rating rejection, rating updates, profile visibility, and owner-only controls.
- Verify accepted-solution counts and reputation aggregation against synthetic fixtures.
- Run PHP syntax checks, focused PHP integration tests, and the disposable fresh-install DB matrix. Mobile/browser acceptance on the owner's XAMPP instance remains a separate gate.
