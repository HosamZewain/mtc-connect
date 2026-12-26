# Architecture and privacy boundaries

[Development](development.md) · [Testing](testing.md) · [Maintainers](maintainers.md)

DTC Connect is a server-rendered Laravel application. Browser requests enter through [public/index.php](../public/index.php). [Web routes](../routes/web.php) attach middleware, controllers enforce resource-level decisions, and Blade renders Arabic pages. The client scripts progressively enhance forms, dialogs, sharing, uploads and push notifications.

## Follow a request

```mermaid
flowchart LR
    Browser --> Routes[Web routes]
    Routes --> Access[Session and membership checks]
    Access --> Controller
    Controller --> Rules[Domain helpers and models]
    Rules --> DB[(SQLite)]
    Controller --> Files[Private storage]
    Controller --> Views[Blade and local assets]
    Views --> Browser
    Controller --> Queue[After-commit jobs]
    Queue --> Push[Optional Web Push]
```

| Location | Responsibility |
| --- | --- |
| [bootstrap/app.php](../bootstrap/app.php) | Host rules, middleware order, exception handling and sensitive form fields |
| [Member middleware](../app/Http/Middleware/Member.php) and [User](../app/Models/User.php) | Browsing eligibility, active accounts, staff status, blocks and audience checks |
| [config/mtc.php](../config/mtc.php) | Terms, audiences, moderator capabilities, labels and integration options |
| [database/migrations](../database/migrations) | Schema and initial directory terms. Keep term IDs stable when updating labels. |
| [app/Support](../app/Support) and [app/support.php](../app/support.php) | Search, validation, statistics, media, alerts and audit entries |
| [resources/views](../resources/views) and [public/assets](../public/assets) | Blade, RTL styles and browser behavior. Admin pages have a dedicated shell. |
| [routes/console.php](../routes/console.php) and [app/Jobs](../app/Jobs) | Owner provisioning, scheduled tasks and queued notifications |

## Account lifecycle

```mermaid
stateDiagram-v2
    [*] --> draft : Registration
    draft --> pending : Submit for review
    draft --> active : Automatic admission with consent
    pending --> revise : Request changes
    revise --> pending : Resubmit
    pending --> active : Approve
    pending --> rejected : Reject
    active --> suspended : Suspend
    suspended --> active : Restore
```

An account in `draft` and a row in `profile_drafts` describe different things. A newly registered person can have no saved edits. An active member can have a published profile and a separate encrypted draft. Saving a tab changes the draft. Publishing checks the revision and applies the new profile and listings together. New applicants normally go through review. Automatic admission applies to eligible first submissions and requires consent. Changing the setting leaves in-progress reviews intact.

| Viewer | Access |
| --- | --- |
| Guest | Public site content, all published events including venues, details, sanitized covers and confirmed totals and opt-in public profile fields |
| Draft, pending or revision requested | Directory summaries, company and opportunity browsing, meetup details and RSVP. Profile editing follows the account state. |
| Active member | Eligible member profiles and community interactions subject to visibility, blocks, audience and ownership checks |
| Moderator | Individual capabilities granted by the owner. Registration management does not grant access to the attendance contact export. |
| Super Admin | Administrative permissions, moderator grants and confirmed attendee contact exports |
| Suspended account | New login blocked and community access restricted |

## Domain rules to preserve

### Identity and sharing

- [Profile](../app/Http/Controllers/Profile.php) verifies each revision before replacing saved data. Keep uploads private and discard staged files if a stale revision is rejected.
- [Directory](../app/Http/Controllers/Directory.php) and [MemberSearch](../app/Support/MemberSearch.php) apply visibility and search rules. Fold Arabic variants consistently and exclude private or paused listings.
- Home pages sample up to six members per visit. Guest samples require explicit public homepage consent. The directory shows 24 members per page, newest membership first by default. A text query defaults to relevance across names, titles, tags, location, bio and eligible listings. Explicit sorting overrides that default. Activity uses the latest recorded visit. Random directory pages carry a shared seed in pagination links.
- [PublicProfile](../app/Support/PublicProfile.php) builds an explicit set of selected fields. A member's full record, CV, private needs and draft data must stay out of public pages, metadata and sitemaps. Public sharing and search indexing are separate choices. The final publishing step preselects a public profile for new applicants who can review individual fields or choose members only and preserves the current audience on quick edits. A manual application carries a temporary public opt-in until the membership decision. Approval activates it, while rejection or a revision request clears it. Every enabled public link includes confirmed registrations, published companies with logos, open opportunity summaries and member-visible work. Legacy links resolve these same sections at read time without changing stored field selections, indexing or homepage promotion. Public image requests recheck the current published logo or work audience and return a re-encoded image.
- [Social](../app/Http/Controllers/Social.php) handles connection decisions, blocks and reports. The accepted relationship affects contact visibility. Evaluate blocks in both directions.

### Moderation and meetups

Companies and opportunities have pending and published representations. Reviews can approve an edit, request revisions or reject it. Readers should continue to see the approved version while a replacement is under review.

[Events](../app/Http/Controllers/Events.php) allows one RSVP per user and event. Only `confirmed` counts toward capacity and the contact export. `maybe`, `declined` and `waiting` are distinct. The homepage preview flag controls featuring only. Guests cannot RSVP or see names. Anyone who can open a published meetup can download its calendar file, which contains only the public title, description, times and place. The calendar menu is a [third-party widget](../public/assets/add-to-calendar) served from this site without external requests. Update its script, Arabic file and license together. Signed-in viewers with event access can RSVP, switch between response totals and see confirmed names. Registration requires a job title and a mobile number, including after LinkedIn sign-in. Existing accounts can fill missing fields on the event page before confirming or joining the queue. They can also update an existing reservation without losing their place. Declining, changing to maybe and cancelling remain available without those fields. Only active members see profile links and the names on new maybe or declined replies submitted with the visibility notice. Earlier private replies count toward totals only. The waiting list requires registration management permission. Members can see their own waiting entries on their profiles. Visitors to member profiles see confirmed registrations only. If capacity opens before the start, promotion respects queue order. A past meetup on a profile reflects a confirmation retained through the end of the event. It is not a physical check-in.

[EventAttendance](../app/Http/Controllers/EventAttendance.php) restricts the contact table and download to the active owner. A contact email takes precedence over the account email. Missing phone numbers and job titles remain empty in the workbook. [AttendanceWorkbook](../app/Support/AttendanceWorkbook.php) writes text cells, preserving phone prefixes. Keep downloads private, uncached and audited.

### Storage and concurrency

The database contains application records, queues, cache and sessions by default. SQLite serializes writers. On PHP 8.3, [the connector](../app/Database/ImmediateSQLiteConnector.php) handles immediate transactions to reserve a writer before reading a snapshot. Keep file processing outside the writer reservation, recheck mutable state in the transaction and queue external work after commit. Cover transaction changes with the concurrency test.

Uploads live on the local private disk. Controllers authorize file requests. A static storage link would skip those checks. The [service worker](../public/sw.js) caches a short list of static assets and uses an offline fallback for navigation. Keep authenticated HTML, Excel exports, CVs and private media out of the offline cache.
