# Profile, reputation, Workbench, and post-lifecycle design

## Confirmed product decisions

### Social profile
- Identity consists of avatar, display name, @username, biography, community rank, public interaction stars, and optional last activity.
- Community rank is assigned automatically from community points and can be hidden by its owner.
- Interaction stars are public and always use a 0–5 scale. A new member starts at 5 stars.
- Last activity can be disabled by the member.
- Social identity must not display technical skill-assessment scores as a substitute for interaction quality.

### Technical profile
- Keep specialization, supported devices, experience, workshop, and technical skill assessments in a separate technical section.
- The owner can edit technical details and choose whether the technical profile/specialization is public.
- Preserve assessment history and existing skill-rating records.

### Profile content areas
1. **My Posts:** only original posts authored by the member (help requests and knowledge shares).
2. **My Contributions:** accepted solutions and useful contributions only; do not duplicate all authored posts here.
3. **My Workbench:** a distinct gallery of actual work images. Descriptions are optional. Items are public by default and individually support hide/show, edit, and delete by their owner. Each visible item supports comments and likes.
4. **Technical Profile:** separate from social identity and from the interaction-star score.

The existing /workbench request-tracking dashboard must remain available. The image gallery is additive and must not replace request tracking.

### Account settings
Provide one organized settings destination for account identity, technical profile and visibility, privacy controls, private rating/points report, Workbench management, security/sessions, and account actions. Existing avatar and help-availability controls must remain functional.

## Reputation and interaction rating

### Separate concepts
- reputation_events remains the immutable community-points ledger and the source for automatic community rank.
- Interaction stars are a separate 0–5 signal for reliability, constructive participation, and follow-through. They must not reuse technical skill percentages or mutate historical point events.
- The public profile shows the current star score. Detailed event explanations, point history, overdue items, score trend, and next-rank progress are private to the account owner.

### Rating behavior
- Initial score: 5.0; hard bounds: 0.0–5.0.
- Positive events recover a previously reduced score toward 5.0; they never push it above 5.0.
- Negative events reduce the score gradually. Old events decay in influence so a member is not permanently defined by historic mistakes; recent behavior carries more weight.
- Use a dedicated auditable event ledger with unique source-event identifiers. Replays and duplicate notifications must not create duplicate score changes.
- Meaningful factors include timely replies, follow-up on authored requests, accepted useful solutions, and likes given/received at deliberately low differentiated weights.
- A member receives at most one qualifying comment-activity credit per original post, regardless of how many comments they add there. Discussion itself remains unrestricted.
- Penalize delayed follow-up only when an item actually requires the author's response. Do not penalize unanswered comments that are abusive, repetitive, informational-only, or otherwise do not require a reply; exclude paused and closed posts.
- Prevent reciprocal like farming and coordinated artificial activity from dominating the score. Apply per-source caps, eligibility checks, and idempotency.

### Private report
Show points gained/lost with reasons, qualifying overdue posts, rating trend, current automatic rank, and the remaining points to the next rank. Keep the public star display separate from the private explanation ledger.

## Post/reply lifecycle decisions

- Reply outcome labels: «يوجد خطأ»، «لم ينجح»، «نجح الحل»، «لم تتم التجربة».
- A reply's label is descriptive only. The post owner confirms actual repair success; only the existing owner-confirmed solution flow can resolve the issue and award its solution reward.
- The owner overflow menu supports edit, delete/soft-delete, pause/resume, and permitted status changes.
- Paused posts retain content/history but reject new replies, diagnostics, votes, and other interactions. The owner can resume them.
- Response activity is measured from the oldest reply that genuinely requires the owner's response: green when none are pending, yellow at 1 hour, red at 24 hours. Exclude closed/paused posts and non-actionable comments.
- Any reply-speed reward must be idempotent and resistant to self-replies, duplicate events, and farming.

## Existing source constraints verified

- /workbench currently calls Issue::workbench() and renders the member's help-request tracking dashboard. Preserve it.
- The profile currently mixes social identity with technical fields and skill assessments.
- reputation_events is the existing points ledger with unique event_key; preserve it and its history.
- reply_votes are helpful votes on replies, not general post likes.
- technician_profiles and user_device_specializations already hold technical-profile data; user_skill_ratings holds assessment-backed technical scores.
- The pre-feature canonical database had 36 tables and 29 triggers; PROFILE_REPUTATION_V1 adds five tables and three triggers (41 tables / 32 triggers total). `users.social_bio` is a fourth new user column. database/fresh_install.sql is the sole schema definition; numbered migrations and the managed migration runner are retired. The existing local database cannot be upgraded by replaying fresh-install SQL.
- Any new gallery, privacy, or interaction-rating persistence needs additive schema changes in the canonical SQL, integration tests on supported DB engines, and a reviewed safe upgrade procedure for the existing local database before issuing a one-command update.

## Security and preservation requirements

- All writes require CSRF, authentication, server-side ownership checks, input validation, rate limiting, and transactional consistency where multiple records/events are written.
- Workbench image uploads must use existing private-media validation/storage conventions. Public visibility must be enforced by the server, not only by hiding controls in the UI.
- Preserve existing technical posts, replies, attachments, skill assessments, reputation events, and audit history. No destructive migration or live database change is authorized by this design document.


## Implemented scoring mechanics (PROFILE_REPUTATION_V1)
- Public interaction score starts at 5.0 and is clamped to 0.0–5.0. The score is calculated from the event ledger as 5.0 plus the sum of each event's delta multiplied by an exponential 90-day decay factor. Recent behavior therefore weighs more; old negative events gradually lose influence.
- Positive event weights: owner-confirmed accepted solution +0.200; timely reply +0.050; owner follow-up on pending replies +0.050; one qualifying comment per member per original post +0.005; like given +0.005; like received +0.010.
- Negative event weight: an actionable owner response left pending for 24 hours -0.100. A scheduled CLI task records it once per oldest pending reply. A later owner follow-up can restore score.
- Like farming safeguards: a member cannot like their own content; reciprocal activity between the same two members has a 7-day cooldown; like-given credit is capped at five events per member per day; unlike actions reverse a previously recorded like bonus only when that bonus was actually issued.
- Comment safeguards: only one qualifying comment event per member per original post, regardless of comment count. Nested discussion remains unrestricted and comments that do not request owner response do not create response-delay penalties.
- Community rank thresholds currently configured as 0 / 10 / 30 / 75 / 150 community points for «عضو جديد»، «عضو مشارك»، «عضو متفاعل»، «عضو مميز»، «عضو مؤثر». These thresholds are provisional until product sign-off.
- The detailed score/points ledger and monthly event trend are private to the account owner. Public profiles show only the current 0–5 stars and (unless hidden) the automatic community rank.

## Final lifecycle clarifications
- Reply outcomes are changed only by the original post owner after testing. New replies always start as «لم تتم التجربة». «نجح الحل» can be selected only for the already accepted reply; this label alone does not resolve the issue or award the interaction-rating reward.
- The owner must then use the existing repair-confirmation action and provide the final cause and repair action. Only that owner-confirmed action resolves the issue and records the accepted-solution rating event.
- Pausing a post blocks new replies, diagnostics, votes, likes, reply-outcome changes, and repair confirmation. Resuming shifts each pending response timer forward by the full paused duration, so paused time does not create a yellow/red indicator or overdue penalty.
- Closing/resolving a post clears its pending-response flags. Nested discussion replies do not require a separate owner response; only qualifying top-level replies do.
- Original help posts have their own issue_likes records. Workbench items have their own likes/comments. Both like surfaces feed the same low-weight given/received rating events with reciprocal-pair cooldown, daily caps, and compensating events when a like is removed.
- A new reply/comment contributes at most one qualifying-comment event per member per original issue or Workbench item. Repeated comments remain allowed but do not multiply rating credit.

## Response-required comment policy
- A top-level help-request reply can explicitly indicate whether it needs a response from the post owner. The checkbox is checked by default for help-request replies; the author may uncheck it for informational-only contributions.
- Nested discussion replies do not start owner-response timers. The system never penalizes an owner for a reply that was not marked as requiring a response.
- The qualifying-comment score event is still limited to one per member per original post, even if the member posts repeatedly or chooses not to request a response.


## Account security settings
- The settings page includes a current-password-verified password change with a 12-character minimum and a confirmation field.
- Password changes increment `users.auth_version`, invalidating previously issued sessions, and require the member to sign in again.
- Members can explicitly revoke all sessions, including the current browser. Session enumeration is not available because this application does not maintain a per-device session registry.
