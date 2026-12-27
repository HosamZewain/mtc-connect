# Architecture and privacy boundaries

[Development](development.md) · [Testing](testing.md) · [Maintainers](maintainers.md)

DTC Connect is a server-rendered Laravel application. Browser requests enter through [public/index.php](../public/index.php). [Web routes](../routes/web.php) organize application endpoints into public, guest, account, applicant, browse, member and administration groups.

Middleware controls access to each route group, controllers enforce resource-level decisions, and Blade renders Arabic pages. Client scripts progressively enhance forms, dialogs, sharing, uploads and push notifications.

## Follow a request

```mermaid
flowchart LR
    Browser --> Entry[public/index.php]
    Entry --> Routes[Web routes]
    Routes --> Middleware[Route middleware]
    Middleware --> Controller
    Controller --> Rules[Domain helpers and models]
    Rules --> DB[(SQLite)]
    Controller --> Files[Private storage]
    Controller --> Views[Blade and local assets]
    Views --> Browser
    Controller --> Queue[After-commit jobs]
    Queue --> Push[Optional Web Push]
```

| Location                                                                                  | Responsibility                                                                                 |
| ----------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------- |
| [public/index.php](../public/index.php)                                                   | Application entry point                                                                        |
| [bootstrap/app.php](../bootstrap/app.php)                                                 | Host rules, middleware order, exception handling and sensitive form fields                     |
| [routes/web.php](../routes/web.php)                                                       | Route definitions, controller bindings, access groups, parameter constraints and rate limiting |
| [Member middleware](../app/Http/Middleware/Member.php) and [User](../app/Models/User.php) | Browsing eligibility, active accounts, staff status, blocks and audience checks                |
| [app/Http/Controllers](../app/Http/Controllers)                                           | Request handling, resource authorization and coordination of application operations            |
| [config/mtc.php](../config/mtc.php)                                                       | Terms, audiences, moderator capabilities, labels and integration options                       |
| [database/migrations](../database/migrations)                                             | Schema and initial directory terms. Keep term IDs stable when updating labels.                 |
| [app/Support](../app/Support) and [app/support.php](../app/support.php)                   | Search, validation, statistics, media, alerts and audit entries                                |
| [resources/views](../resources/views) and [public/assets](../public/assets)               | Blade, RTL styles and browser behavior. Admin pages have a dedicated shell.                    |
| [routes/console.php](../routes/console.php) and [app/Jobs](../app/Jobs)                   | Owner provisioning, scheduled tasks and queued notifications                                   |

## Route organization

Web routes are organized by access requirements rather than individual resources.

| Route group           | Middleware             | Responsibility                                                                                    |
| --------------------- | ---------------------- | ------------------------------------------------------------------------------------------------- |
| Public Routes         | Default web middleware | Landing page, public gallery, sitemap, shared profiles and public meetup covers                   |
| Guest Routes          | `guest`                | Login, registration, password recovery and LinkedIn authentication                                |
| Account Routes        | `Member:account`       | Logout, account status, verification and account settings                                         |
| Applicant Routes      | `Member:applicant`     | Profile editing, private file access, alerts and push notification management                     |
| Browse Routes         | `Member:browse`        | Member directory summaries, companies, opportunities, events and RSVP                             |
| Member Routes         | `Member`               | Member profiles, public sharing settings, portfolios, connections, reports and listing management |
| Administration Routes | `Member:staff`         | Membership reviews, moderation, configuration, event management and attendance exports            |

Route groups use controller grouping and URI prefixes to keep related endpoints together.

Numeric identifiers, sharing slugs, media slots and media versions are constrained at the routing layer where explicitly defined.

Sensitive or frequently repeated operations use dedicated rate limits, including authentication, profile publishing, connection requests, reports, listing submissions, push notifications and attendance exports.

Administrative routes use the `/admin` prefix. The optional administration page route must remain last to avoid intercepting more specific routes.

Route middleware establishes the initial access boundary. Controllers and domain helpers remain responsible for ownership checks, resource visibility and capability-specific authorization.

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

An account in `draft` and a row in `profile_drafts` describe different things. A newly registered person can have no saved edits. An active member can have a published profile and a separate encrypted draft.

Saving a tab changes the draft. Publishing checks the revision and applies the new profile and listings together.

New applicants normally go through review. Automatic admission applies to eligible first submissions and requires consent. Changing the setting leaves in-progress reviews intact.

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

- [AccountController](../app/Http/Controllers/AccountController.php) handles authentication, registration, password recovery, LinkedIn authentication, account status and settings.
- [ProfileController](../app/Http/Controllers/ProfileController.php) verifies each revision before replacing saved data. Keep uploads private and discard staged files if a stale revision is rejected.
- [DirectoryController](../app/Http/Controllers/DirectoryController.php) and [MemberSearch](../app/Support/MemberSearch.php) apply visibility and search rules. Fold Arabic variants consistently and exclude private or paused listings.
- Home pages sample up to six members per visit. Guest samples require explicit public homepage consent. The directory shows 24 members per page, newest membership first by default. A text query defaults to relevance across names, titles, tags, location, bio and eligible listings. Explicit sorting overrides that default. Activity uses the latest recorded visit. Random directory pages carry a shared seed in pagination links.
- [SharingController](../app/Http/Controllers/SharingController.php) handles public profile routes, generated sharing images, sitemap generation and sharing preferences.
- [PublicProfile](../app/Support/PublicProfile.php) builds an explicit set of selected fields. A member's full record, CV, private needs and draft data must stay out of public pages, metadata and sitemaps. Public sharing and search indexing are separate choices. The final publishing step preselects a public profile for new applicants who can review individual fields or choose members only and preserves the current audience on quick edits. A manual application carries a temporary public opt-in until the membership decision. Approval activates it, while rejection or a revision request clears it. Every enabled public link includes confirmed registrations, published companies with logos, open opportunity summaries and member-visible work. Legacy links resolve these same sections at read time without changing stored field selections, indexing or homepage promotion. Public image requests recheck the current published logo or work audience and return a re-encoded image.
- [PortfolioController](../app/Http/Controllers/PortfolioController.php) handles portfolio browsing, editing and associated media requests.
- [SocialController](../app/Http/Controllers/SocialController.php) handles connections, blocks, reports, alerts and push notification management. The accepted relationship affects contact visibility. Evaluate blocks in both directions.

### Moderation and meetups

[CompaniesController](../app/Http/Controllers/CompaniesController.php) and [OpportunitiesController](../app/Http/Controllers/OpportunitiesController.php) manage company and opportunity browsing, submissions, updates and moderation decisions.

Companies and opportunities have pending and published representations. Reviews can approve an edit, request revisions or reject it. Readers should continue to see the approved version while a replacement is under review.

[AdminController](../app/Http/Controllers/AdminController.php) handles administrative pages, membership reviews, membership admission settings, awards, reports, directory terms, badges, content, gallery, access configuration and news.

[EventsController](../app/Http/Controllers/EventsController.php) handles event browsing, covers, RSVP, administrative editing and moderation decisions.

The application allows one RSVP per user and event. Only `confirmed` counts toward capacity and the contact export. `maybe`, `declined` and `waiting` are distinct.

The homepage preview flag controls featuring only. Guests cannot RSVP or see names. Signed-in viewers with event access can RSVP, switch between response totals and see confirmed names.

Registration requires a job title and a mobile number, including after LinkedIn sign-in. Existing accounts can fill missing fields on the event page before confirming or joining the queue. They can also update an existing reservation without losing their place. Declining, changing to maybe and cancelling remain available without those fields.

Only active members see profile links and the names on new maybe or declined replies submitted with the visibility notice. Earlier private replies count toward totals only.

The waiting list requires registration management permission. Members can see their own waiting entries on their profiles. Visitors to member profiles see confirmed registrations only.

If capacity opens before the start, promotion respects queue order. A past meetup on a profile reflects a confirmation retained through the end of the event. It is not a physical check-in.

[EventAttendanceController](../app/Http/Controllers/EventAttendanceController.php) restricts the contact table and download to the active owner.

Although attendance routes belong to the administration route group, staff middleware alone must not grant access to attendance contact information.

A contact email takes precedence over the account email. Missing phone numbers and job titles remain empty in the workbook.

[AttendanceWorkbook](../app/Support/AttendanceWorkbook.php) writes text cells, preserving phone prefixes. Keep downloads private, uncached and audited.

### Storage and concurrency

The database contains application records, queues, cache and sessions by default.

SQLite serializes writers. On PHP 8.3, [the connector](../app/Database/ImmediateSQLiteConnector.php) handles immediate transactions to reserve a writer before reading a snapshot.

Keep file processing outside the writer reservation, recheck mutable state in the transaction and queue external work after commit. Cover transaction changes with the concurrency test.

Uploads live on the local private disk. Controllers authorize file requests. A static storage link would skip those checks.

The [service worker](../public/sw.js) caches a short list of static assets and uses an offline fallback for navigation.

Keep authenticated HTML, Excel exports, CVs and private media out of the offline cache.