# Member profiles, workshop portfolio and five-star reputation

## Product behavior

- The public profile identifies the technician's technical specialization and keeps verified skill assessments distinct from community reputation.
- The profile's overall community reputation uses a system-calculated five-star scale, defaults to 0/5, and is displayed publicly. It is driven by verified positive and negative events, not peer-submitted star reviews.
- Only verified system events may change the score. Positive events can restore a score reduced by penalties; the score is capped at 5 and cannot exceed the maximum.
- The profile's contribution summary focuses on accepted/approved repair solutions. Ordinary replies, unresolved suggestions, and self-reported claims are not counted as confirmed solutions.
- Reputation points remain backed by the append-only reputation event ledger. Profile display must not rewrite or delete historic events.

## “طاولتي” workshop portfolio

- This is a distinct image-first portfolio, not a help request or knowledge-sharing article.
- A work entry is represented by the `work_showcase` content type and may contain one or more validated images and an optional short caption; an explanatory paragraph is not mandatory.
- Entries are displayed in a separate profile section, excluded from the general feed, and retain their own comments through the existing issue discussion flow and likes through the `issue_likes` ledger.
- Only the owner may create or hide their entries. Hiding must preserve records and referenced media according to the repository retention rules. The existing post owner controls remain the authority for hide operations.
- Uploads must use the established private-media validation, storage, compensation and authorization patterns. Never place private uploads under the public document root.
- Comments require authenticated users through the existing issue discussion flow. Likes require authentication, CSRF validation, object-level type checks, per-user rate limiting, and a unique per-user record. A user cannot like their own entry.

## Five-star reputation policy

- The default score is 0/5 and the public display always uses five stars with a numeric value.
- Each moderator/admin-confirmed approved repair solution adds +0.1; each moderator/admin-confirmed violation subtracts 0.5. The score is clamped to 0–5.
- Unconfirmed reports do not affect reputation. A violation requires an authenticated active moderator/admin, CSRF protection, rate limiting, a 10–255 character reason, and an append-only audit record. Re-submitting the same normalized reason for the same member is idempotently rejected to prevent accidental duplicate deductions; include distinct incident context in each reason.
- The append-only `reputation_events.score_delta` ledger is the sole source of the star score; the existing integer `points` ledger remains separate.
- Skill assessment scores (currently represented on a 0–100 scale) remain a separate verified-skill metric and must not be converted into community stars.

## Data and security

- The canonical schema source is `database/fresh_install.sql`; there is no incremental migration runner.
- The new `issue_likes` table uses a composite primary key and foreign keys. The issue content enum includes `work_showcase` in the canonical schema.
- Preserve historical posts, replies, technical results, attachments, edit history, and reputation events. Prefer soft hiding where moderation/owner actions require removal from normal display.
- Public profile visibility does not imply public filesystem access. Media delivery must pass through an authorized controller and canonical-path/MIME checks.

## Acceptance and verification

- Verify image-only portfolio publishing, multiple images, optional caption, per-entry comments and likes, duplicate-like prevention, self-like rejection, profile visibility, and owner-only controls.
- Verify accepted-solution counts, zero baseline, +0.1 approved-solution increments, −0.5 confirmed violations, unauthorized-actor rejection, audit logging, and 0–5 clamping against synthetic fixtures.
- Run PHP syntax checks, focused PHP integration tests, and the disposable fresh-install DB matrix. Mobile/browser acceptance on the owner's XAMPP instance remains a separate gate.
