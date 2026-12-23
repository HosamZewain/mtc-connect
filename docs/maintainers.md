# Maintainer guide

## Review a pull request

1. Read the issue, affected roles and proposed behavior. Check the base branch and the full diff, including generated files and dependency changes.
2. Review changes to workflows, Composer scripts, application bootstrap, storage, exports and authorization before executing contributor code. Use an isolated checkout without personal credentials or deployment access.
3. Check the **Laravel tests** result on the current revision. Use the [manual scenarios](testing.md#manual-scenarios) for the touched feature. Record any release steps and rollback considerations.
4. Request changes for unresolved problems. After the author pushes changes, check the latest diff and the current CI run.
5. Resolve discussions, approve and merge the reviewed revision. Keep a reference to the merged commit for release tracking.

## Repository controls

- [CODEOWNERS](../.github/CODEOWNERS) requests the maintainer on changes. Configure [branch protection](https://docs.github.com/en/repositories/configuring-branches-and-merges-in-your-repository/managing-protected-branches/about-protected-branches) on `main` to require a PR, current checks, resolved conversations and an approving code owner. Reject force pushes and deletion.
- A PR author cannot approve their own changes. If a single maintainer owns the repository, plan for an additional trusted reviewer before enforcing approval on the owner's own work. Never give write access merely to accept a contribution.
- Use [private vulnerability reporting](https://docs.github.com/en/code-security/how-tos/report-and-fix-vulnerabilities/report-privately). Verify repository settings after ownership changes.
- CI uses `pull_request`, read-only repository contents and a disposable database. Keep production secrets and self-hosted infrastructure out of fork workflows. Follow [GitHub Actions security guidance](https://docs.github.com/en/actions/reference/security/secure-use).
- Keep the [project notice](../NOTICE.md) and dependency notices current. A license change requires a separate owner decision.

## Release checklist

A merge does not deploy this website. Only the service operator should perform release work.

- Record the release commit, compare it with the running application and review configuration differences. Production-specific paths and deployment scripts stay outside this repository.
- Test the release in a disposable environment. Review any migrations against a synthetic database with existing rows.
- Take a consistent SQLite backup and verify restoration in a separate location. Protect the application key, private uploads, environment settings and rollback copy. Never attach them to GitHub.
- Serve only `public/`, set an HTTPS `APP_URL`, use secure cookies, turn debugging off and keep file permissions narrow. Apply the production web server's security headers.
- Install locked production dependencies, apply reviewed migrations, refresh framework caches and restart long-running workers as appropriate. Do not run demo seeders or regenerate a deployed app key.
- Check public navigation, login and permissions, the scheduler, queue, asset versions and application logs. Verify a private action with an authorized test account. Stop and investigate unexpected errors.
- If a rollback is needed, check schema compatibility before reverting code. Protect any data written since the backup. Never restore an older database over current member activity without an explicit recovery plan.
