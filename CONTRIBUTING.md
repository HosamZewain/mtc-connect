# Contributing to MTC Connect

Welcome to the Mansoura Tech Community codebase. A small, reproducible bug report, a clearer Arabic label, or a focused regression test can be a good first contribution.

## Before you start

1. Read [the project notice](NOTICE.md) and [community guidelines](CODE_OF_CONDUCT.md). The original project has no public license yet. Contribute work you have the right to submit.
2. Search existing [issues](https://github.com/HosamZewain/mtc-connect/issues) and [pull requests](https://github.com/HosamZewain/mtc-connect/pulls). Discuss larger features, migrations, new dependencies or permission changes before implementation.
3. Use the [private reporting channel](SECURITY.md) for security concerns. Use synthetic data for examples, logs and screenshots.

## From a fork to a pull request

Fork [HosamZewain/mtc-connect](https://github.com/HosamZewain/mtc-connect) on GitHub. Replace `YOUR-USERNAME` with your GitHub login.

```sh
git clone https://github.com/YOUR-USERNAME/mtc-connect.git
cd mtc-connect
git remote add upstream https://github.com/HosamZewain/mtc-connect.git
git fetch upstream
git switch -c fix/meetup-date-wrap upstream/main
```

Follow [local setup](README.md#run-your-first-meetup-locally) starting at `composer install`. Keep each PR focused on a single user-visible result. Add or update a regression test when the behavior changes.

```sh
vendor/bin/phpunit
git diff --check
git status --short
```

Review your changes, stage only the intended files, then inspect the staged patch. This example assumes you changed the event view.

```sh
git add resources/views/events/show.blade.php
git diff --cached
git commit -m "Keep meetup dates readable on narrow screens"
git push -u origin HEAD
```

Open a pull request from your branch to **HosamZewain/mtc-connect → main**. Complete the template, link the issue and explain how a reviewer can reproduce the result. A draft PR is welcome for early feedback.

## What reviewers check

- **PHP** — Match the existing Laravel conventions. Use `vendor/bin/pint` on changed PHP files. Keep validation and authorization on the server.
- **Frontend** — Maintain Arabic RTL layout, keyboard access and legible mixed Arabic and English content. Use logical CSS properties and `bdi` for mixed-direction text. Reuse the icons in `resources/icons`.
- **Privacy** — Test an allowed user and a denied user. Check hidden profiles, blocked connections, drafts, downloads and public metadata when relevant.
- **Data** — Add migrations for schema changes and describe their impact. Preserve existing member data and taxonomy IDs. Keep transactions short.
- **Assets** — Update the version of any changed browser asset in the templates. Review the service worker cache list when a precached asset changes.
- **Tests** — Follow the [testing guide](docs/testing.md). For UI work, include mobile and desktop evidence using fictional data.
- **Dependencies** — Explain new packages, include the lockfile and confirm the license allows the proposed use.

## After submission

A maintainer reviews the diff and CI results. Push follow-up commits to the same branch and reply to open comments. A maintainer can request changes or decline the proposal. Accepted contributions are merged through GitHub. Production deployment is a separate maintainer decision.

You never need production credentials to submit a PR. Do not include local databases, exports, uploads, credentials, logs, or private conversation screenshots.
