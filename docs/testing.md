# Testing a change

[Contribution guide](../CONTRIBUTING.md) · [Application map](architecture.md)

Use a local checkout with its own key and database. The PHPUnit configuration selects in-memory SQLite, an array session and cache, and a synchronous queue. An exported shell variable or cached production configuration can override test settings. Confirm your environment before running tests.

## Automated checks

```sh
composer validate --strict
composer check-platform-reqs
vendor/bin/phpunit
php artisan view:cache
php artisan view:clear
```

For a faster iteration, run a targeted check and then the full suite before opening a PR.

```sh
vendor/bin/phpunit --filter=event_contact_list
vendor/bin/phpunit --filter=profile_connections
vendor/bin/phpunit tests/Feature/SQLiteTest.php
```

[CommunityTest](../tests/Feature/CommunityTest.php) covers product behavior and permissions. [DemoContentTest](../tests/Feature/DemoContentTest.php) checks that a fresh contributor can explore sample records. [SQLiteTest](../tests/Feature/SQLiteTest.php) checks transaction behavior and redaction of database errors.

## Concurrent writes

On a Unix PHP CLI with `pcntl`, run the following from the repository root.

```sh
APP_ENV=testing php tests/sqlite-concurrency.php
```

The [test](../tests/sqlite-concurrency.php) starts eight processes on a disposable database. It expects 240 successful operations, zero lock failures, an integrity result of `true` and final counts of `[80,80,80]`. Exit code 2 indicates that a prerequisite or worker failed. It does not send traffic to the community website.

## Manual scenarios

| Change | Check locally |
| --- | --- |
| Profile or directory | Save one tab, leave, resume and publish. Compare the owner view, another active member, a draft account and a guest. Search with both Arabic spelling variants and English skills. |
| Visibility or connections | Hide a link, accept a request, block the other user and revisit the original URL. Verify the contact audience at each step. |
| Public sharing | Select a few fields, open the link in a signed-out browser, revoke it and check the same URL again. Inspect preview metadata for private content. Repeat with a meetup, a company and an opportunity, and open the `og:image` address with long, short, Arabic and mixed titles, and without a photo. |
| Events | Confirm, change to maybe, decline and remove an RSVP. Verify counts, optional waiting list, owner-only export and empty contact fields. |
| Company or opportunity | Submit an edit and compare the reviewer and reader views before and after approval. |
| Admin | Check a moderator with exactly one permission. Test the available actions, filtered pagination and the owner view separately. |
| PWA | Test in a secure local context. Check installation, offline navigation, cache invalidation and sign-out. Never send a test notification to real members. |

For UI changes, use a narrow phone viewport and a desktop viewport. Check tab order, focus indicators, long titles, empty states, validation errors, text wrapping and the direction of dates, phone numbers and email addresses.

CI runs [the same core checks](../.github/workflows/ci.yml) on GitHub-hosted runners. A missing or skipped job is not a passing run. Report the commands you actually ran and anything you could not verify.
