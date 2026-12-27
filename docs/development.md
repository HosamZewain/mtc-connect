# Development setup

[Back to the project](../README.md) · [Test guide](testing.md)

## Requirements

Use PHP 8.3 CLI and Composer 2. The lockfile targets PHP 8.3. SQLite must support JSON functions. Laravel also uses a connection-specific PHP function for Arabic text matching. Changing the database driver requires additional work.

- Enable PDO SQLite, GD, ZIP, mbstring, cURL, OpenSSL, fileinfo, tokenizer and the standard PHP XML extensions including DOM, SimpleXML and XMLWriter. BCMath or GMP helps with Web Push. Imagick is optional for image previews.
- Enable `pcntl` on Unix for the concurrency check. On Windows use WSL for the POSIX commands below.
- Make `storage/`, `bootstrap/cache/` and `database/` writable by your local PHP process. Keep the development server bound to loopback.
- CSS, JavaScript, Cairo fonts and icons ship with the source. Node.js is optional for local JavaScript syntax checks.

Follow the [fresh checkout commands](../README.md#run-your-first-meetup-locally), then verify your environment.

```sh
php -v
php --ini
composer check-platform-reqs
php artisan migrate:status
php artisan route:list --except-vendor
```

To resume work, run `composer install` if the lockfile changed, `php artisan migrate` for new migrations, then `composer dev`. Keep your existing key. Replacing it makes encrypted drafts and other encrypted attributes unreadable.

## Local data and accounts

Migrations create the base taxonomy. The optional [seeder](../database/seeders/DatabaseSeeder.php) adds two fictional profiles, a company, an opportunity and a meetup with a confirmed attendee. It only runs in local or testing environments. If either demo email already exists, it skips the dataset. The sample profiles have random passwords.

Create one hidden, active owner on the local database with `php artisan mtc:owner admin@example.test`. The address must be unused. This command prompts for a password and refuses to create a second owner. The website role and GitHub repository permissions are independent.

For everyday member testing, register through `/register` using a name, an address under `example.test`, an adult date of birth, a job title and a valid test mobile number. In `/profile`, check the prefilled details and enter a bio and at least one offer or need. An offer needs a compensation choice. A fictional US example is `+12025550102`. Do not contact any number used in a fixture. Finish the publication step and approve the submission at `/admin/members` in the owner session. Use two browser profiles to keep the sessions separate.

## Environment settings

The [example file](../.env.example) is sufficient for basic development. After changing configuration, run `php artisan config:clear` and restart any long-running worker.

| Setting | Local behavior |
| --- | --- |
| `APP_URL` | Defaults to `http://127.0.0.1:8043`. Match the browser URL when testing generated links. Production trusts the configured hostname and uses HTTPS. |
| `APP_ENV` and `APP_DEBUG` | Local development uses `local` and disables detailed errors by default. Inspect logs privately. |
| `APP_KEY` | Generate once for each installation. Never copy a key from another environment. |
| `DB_CONNECTION` | Use `sqlite`. Omit `DB_DATABASE` for the default file or supply an absolute path to a private local file. |
| `SESSION_DRIVER`, `CACHE_STORE` and `QUEUE_CONNECTION` | Database-backed locally. Initial migrations create the required tables. |
| `SESSION_SECURE_COOKIE` | False for local HTTP. Enable on HTTPS outside local development. |
| `MAIL_MAILER` | `log` writes development mail to `storage/logs/laravel.log`. Password reset links in this log are private. |
| `MTC_REGISTRATION` | Controls new applications. The membership approval mode is a separate admin setting. |
| `LINKEDIN_CLIENT_ID` and `LINKEDIN_CLIENT_SECRET` | Leave blank for email login only. An optional OpenID app needs a callback at `APP_URL/linkedin/callback`. |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY` and `VAPID_SUBJECT` | Leave keys blank for ordinary local work. For push testing, use a dedicated test pair and your own contact URI. |

## Background tasks

The application uses the Africa/Cairo timezone. To exercise jobs or scheduled reminders, start these processes in separate terminals and stop them when finished.

```sh
php artisan queue:work --tries=3
php artisan schedule:work
```

`php artisan schedule:list` shows the hourly connection expiry task. Pending requests receive a reminder after seven days and expire after fourteen days. Test notification delivery only on devices you control. Automated push tests use an isolated HTTP transport.

## Troubleshooting

| Symptom | First check |
| --- | --- |
| Missing app key | On a brand new local installation, create `.env` and run `php artisan key:generate` once. |
| SQLite cannot open the database | Check that the file exists, that its directory is writable and that no external `DB_DATABASE` overrides the local path. |
| Login keeps returning to the form | Use one hostname throughout, confirm session migrations ran and check the Secure cookie setting for local HTTP. |
| Profile edit is absent in the directory | Reopen the review tab and publish. Check approval status and the hidden setting. |
| Old styles or scripts | Check the asset version in the Blade template and the static file list in `public/sw.js`. Clear site data only for your development origin. |
| Upload fails | Check PHP upload and POST limits, GD support, the form rules and private storage permissions. |
| Owner command refuses the email | A local owner may already exist or the email may belong to an ordinary account. Use a new local database for a separate installation. |
