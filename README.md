<p align="center"><img src="public/assets/mark.svg" width="100" alt="MTC"></p>

# MTC Connect

MTC Connect helps members of **Mansoura Tech Community** find people to work with. A member can describe the help they offer, search in Arabic or English, request a connection, and meet other members at a local event.

[Community website](https://mtc.hosam.dev) · [Contribute](CONTRIBUTING.md) · [Architecture](docs/architecture.md) · [Report a security concern](SECURITY.md)

The interface is Arabic and right-to-left. The developer documentation is in English. This public repository accepts contributions through reviewed pull requests. A general license for the original project code is still undecided. See [usage and credits](NOTICE.md).

## Run your first meetup locally

Use **PHP 8.3**, Composer 2, SQLite, and the PHP extensions listed in [development setup](docs/development.md). Laravel 12 serves Blade views and plain CSS and JavaScript. You can edit browser assets directly without installing Node.js.

From a **fresh checkout** in a POSIX shell, run the following. Contributors can substitute their fork in the first command.

```sh
git clone https://github.com/HosamZewain/mtc-connect.git
cd mtc-connect
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan db:seed
php artisan mtc:owner admin@example.test
php artisan serve --host=127.0.0.1 --port=8043
```

Choose your own local password at the prompt. The seed creates fictional profiles and an upcoming meetup. Open [the local homepage](http://127.0.0.1:8043), sign in as `admin@example.test` and try these checks.

1. Search the member directory at `/people` for **لارافيل**. The demo software engineer should appear.
2. Open the demo meetup at `/events`. Check the confirmed count, then use `/admin/events` to open the attendance table and download a sample workbook.
3. Register a fictional member in a separate browser profile. Confirm an RSVP before publishing a profile. Open a member card to see how the access prompt changes after approval.

The owner and sample records are optional. There are no shared administrator passwords. Keep the generated `.env` private and preserve the app key across restarts.

## What you can work on

| Area | Behavior | Start here |
| --- | --- | --- |
| Discovery | Search people by name, title, skills, city, services or needs | [Search](app/Support/MemberSearch.php) |
| Profiles | Save tabs privately, publish revisions, manage visibility and portfolio items | [Profile editor](app/Http/Controllers/ProfileController.php) |
| Connections | Send a request with context and exchange contact details after acceptance | [Social actions](app/Http/Controllers/SocialController.php) |
| Companies and opportunities | Review proposals while keeping approved versions available | [Companies](app/Http/Controllers/CompaniesController.php) and [opportunities](app/Http/Controllers/OpportunitiesController.php) |
| Meetups | RSVP, manage capacity, and export confirmed attendees as Excel | [Events](app/Http/Controllers/EventsController.php) and [attendance](app/Http/Controllers/EventAttendanceController.php) |
| Administration | Review submissions, assign moderator permissions, and manage public content | [Admin](app/Http/Controllers/AdminController.php) |
| PWA | Install the app, show an offline fallback and send optional push notifications | [Service worker](public/sw.js) |

## Verify a change

Run these commands in a development checkout. The first command uses in-memory SQLite. The second uses a disposable SQLite file and requires the PHP CLI `pcntl` extension.

```sh
vendor/bin/phpunit
APP_ENV=testing php tests/sqlite-concurrency.php
```

The [CI workflow](.github/workflows/ci.yml) also checks dependency metadata, migrations, demo data, Blade compilation and JavaScript syntax. It has no production deployment step.

## Join the project

Start with [CONTRIBUTING.md](CONTRIBUTING.md). Fork the repository, create a focused branch and open a PR against `main`. Include a test and, for interface changes, screenshots with synthetic data at mobile and desktop widths. A maintainer reviews the change before merging.

| Guide | When to use it |
| --- | --- |
| [Development](docs/development.md) | Set up PHP, local accounts, optional services and troubleshooting |
| [Architecture](docs/architecture.md) | Trace a request, understand data ownership and check privacy boundaries |
| [Testing](docs/testing.md) | Choose a regression test and verify the experience for each role |
| [Maintainer guide](docs/maintainers.md) | Review pull requests and prepare a separate, controlled release |
| [Security](SECURITY.md) | Report a concern privately and keep real data out of contributions |
