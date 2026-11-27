# PHASE 3 — STAGING RELEASE AND ROLE TEST REPORT

> **RELABELED — NOT AN EXECUTED STAGING TEST.**
> No Hostinger staging site was ever created, so this document records a
> *plan and package*, not test results. The 3.10.0 release was instead deployed
> directly to production under Phase 4 authorization.
> See **`PHASE-4-PRODUCTION-DEPLOYMENT-REPORT.md`** for what was actually
> deployed and verified.

Date: 2026-11-28
Status: **RELEASE PACKAGE PREPARED — STAGING NOT AVAILABLE, RUNTIME TESTS NOT RUN (SUPERSEDED BY PHASE 4 PRODUCTION DEPLOYMENT)**

No staging WordPress site exists on the Hostinger account, and this task was
restricted to Hostinger staging (no Docker, no local WordPress, no changes to
production). The plugin ZIP and release documentation are complete. Every
runtime, database, session, and browser test below is therefore **NOT RUN**,
not passed.

---

## A. Release branch and commit

| Item | Value |
|---|---|
| Repository | `TheEXpediater/publisher_site` |
| Development branch verified | `feature/phase-2-access-enforcement` |
| Phase 2 head before this task | `6979b22` |
| Release branch created | `release/staging-3.10.0` |
| Release branch base | `6979b22` |
| Release preparation commit | `c80a682` — `Release 3.10.0 staging candidate for role-based access control` |
| Report commit | The docs commit containing this file, on `release/staging-3.10.0` |
| Local release head | `c80a682` plus that docs commit |
| Pushed to GitHub | **No** — not authorized |
| Merged into `main` | **No** |
| Protected backup branch | `backup/hostinger-live-client-portal-3.9.9-20261127-2153` at `53c3fcb` — untouched |
| `main` / `origin/main` | `cb974c3` — untouched |

Verified history on the release branch:

```
(docs commit containing this report)
c80a682 Release 3.10.0 staging candidate for role-based access control
6979b22 docs: diagnose the Author Article Library screenshot as a stale deployment
1008385 docs: record the Phase 2.1 Author library correction
1720d41 Show Authors their own drafts in the Article Library
a24879c docs: record the Phase 2 access enforcement report
e03dc1c Enforce role-based access across the Publisher Portal
dee4689 docs: record the Phase 1 role foundation report
94f4141 Add Phase 1 portal role and capability foundation
cb974c3 Release 3.9.9: high-resolution category hero artwork
```

All expected commits (`94f4141`, `dee4689`, `e03dc1c`, `a24879c`, `1720d41`,
`1008385`, `6979b22`) are present. The only working-tree change carried into
this task was the pre-existing untracked `wallpaper-newsletter.jpg`, which was
left untracked and unmodified.

## B. Package

| Item | Value |
|---|---|
| File | `release-artifacts/client-portal-3.10.0.zip` |
| Size | 27,747,720 bytes (≈ 26.5 MiB) |
| SHA-256 | `52958da9336cc03d1191ad70184879dfac24d9c1692ef14dbaa0371e0d9b9860` |
| Files packaged | 92 |
| Root structure | `client-portal/` with `client-portal.php` directly inside |
| Nested `client-portal/client-portal/` | None |
| Plugin header version | `3.10.0` |
| `CP_VERSION` | `3.10.0` |
| Changelog entry | `3.10.0` present in `README-PORTAL-LOCK.txt` |
| Author draft-library correction (`1720d41`) | Present (`includes/articles.php` author query scoping) |
| `.git`, `.github`, logs, SQL dumps, ZIPs, dev harnesses | None included |
| Extract + `diff -rq` vs source | Clean — zero differences |

The ZIP is stored in the local `release-artifacts/` directory, which is
excluded from Git tracking. It is not committed.

## C. Staging environment

| Item | Result |
|---|---|
| Hostinger staging site found | **No** |
| Staging website URL | **None exists** |
| Staging WordPress path | **None exists** |
| Staging database | **None exists** |
| Isolation verified | Not applicable — no staging site |
| Created by this task | **No** — staging creation requires hPanel action with account credentials; production must not be used as a substitute |

Read-only evidence gathered through `ssh enterprise-live`:

- Hostinger home: `/home/u213726164`
- Domains present: `/home/u213726164/domains/theenterprise1979.news` only
- `wp-config.php` found under exactly one host: the production domain
- No directory matching `*staging*` anywhere under the home directory
- No DNS record for `staging.theenterprise1979.news` or
  `stage.theenterprise1979.news` (NXDOMAIN)
- Production plugin remains `client-portal` **3.9.9**, status **active**

Docker was not used. Any Docker processes started during initial environment
probing were terminated before release work continued, and no container or
local WordPress installation was created.

## D. Installation on staging

**NOT RUN.** No staging site exists. The updated plugin was not installed
anywhere, and production was not modified.

Planned checks (to run once staging exists):

- Plugin version reports `3.10.0`.
- Plugin active, no fatal error, no duplicate `client-portal` install.
- Existing portal screens load.
- Existing tables/options intact.

## E. Role migration

**NOT RUN.** The migration executes on `plugins_loaded` and on activation, so
it has not executed against any database in this task.

Expected state, from `includes/roles.php` (source inspection, not runtime):

| Item | Value |
|---|---|
| Schema version | `1` in option `cp_portal_capability_schema_version` (autoload off) |
| Backup option | `cp_portal_role_capability_backup` (autoload off) |
| Idempotence | `cp_portal_roles_are_current()` short-circuit before any write |
| Account reassignment | None — role definitions only |
| Rollback | `cp_rollback_portal_role_changes()` |
| Read-only preview | `cp_capability_migration_preview()` |

Runtime verification still required: Manager role registered, Manager distinct
from Administrator, Editor/Author intact, Owner intact, migration option stored,
second run makes no writes, backup option present.

## F. Final role capability matrix (intended, from code)

`Yes (filter)` = granted to the protected Owner at capability-check time via
`user_has_cap`, never added to the global `administrator` role.

| Capability / area | Owner | Manager | Editor | Author |
|---|---|---|---|---|
| Portal access (`cp_access_portal`) | Yes (filter) | Yes | Yes | Yes |
| View articles (`cp_view_articles`) | Yes (filter) | Yes | Yes | Yes |
| Manage accounts (`cp_manage_accounts`) | Yes (filter) | Yes | No | No |
| Analytics (`cp_view_analytics`) | Yes (filter) | Yes | Yes | No |
| Activity Logs (`cp_view_activity_logs`) | Yes (filter) | Yes | No | No |
| Article categories (`cp_manage_article_categories`) | Yes (filter) | Yes | Yes | No |
| Navigation (`cp_manage_navigation`) | Yes (filter) | Yes | No | No |
| Pages (`cp_manage_pages`) | Yes (filter) | Yes | No | No |
| Portal settings (`cp_manage_portal_settings`) | Yes (filter) | No | No | No |
| Unrestricted WordPress admin | Yes | No | No | No |
| Create/edit/publish articles (native) | Yes | No | Yes | Drafts only |
| Plugins/themes | Yes | No | No | No |

Manager native grants: `read`, `upload_files` only.

**Runtime verification of this matrix: NOT RUN.**

## G. Test accounts

**None created.** No staging database exists, and creating accounts on
production is forbidden.

Planned accounts (for the staging run):

| Login | Role | Email |
|---|---|---|
| (protected Owner) | `administrator` | configured `CP_WORDPRESS_ACCESS_EMAIL` |
| `stage-manager` | `publisher_manager` | `stage-manager@theenterprise1979.test` |
| `stage-editor` | `editor` | `stage-editor@theenterprise1979.test` |
| `stage-author-a` | `author` | `stage-author-a@theenterprise1979.test` |
| `stage-author-b` | `author` | `stage-author-b@theenterprise1979.test` |

Passwords must be generated on staging and stored outside Git. None exist yet.

## H. Test article fixtures

**None created.** No staging database exists.

Planned fixtures: Sample Draft A (Author A, draft), Sample Published A
(Author A, publish), Sample Draft B (Author B, draft), Sample Published B
(Author B, publish).

## I. Role behaviour tests

**NOT RUN.** All four role walks (Owner, Manager, Editor, Author) require a
running WordPress installation with the plugin active.

Static evidence only, carried over from `PHASE-2-ACCESS-ENFORCEMENT-REPORT.md`
and re-checked in the packaged source:

- Portal screens are gated on the `cp_*` capabilities, not on `manage_options`,
  `manage_categories`, or `list_users`.
- Article save/edit require native `edit_posts` plus an object-level `edit_post`
  check, and force Draft when the account cannot publish.
- Manager's library query is unscoped but read-only; create/edit/publish/delete
  controls are capability-driven and its direct requests are refused.
- Author's library query adds `$query_args['author'] = get_current_user_id()`
  from the session, never from the request.
- Activity Logs is a separate portal screen on `cp_view_activity_logs`.
- User save/edit/delete use `cp_can_manage_account()` /
  `cp_can_delete_account()` target policy.

## J. Author draft-library test (highest priority)

**NOT RUN.**

Not yet demonstrated in any WordPress session:

- Default filter is `All My Articles`.
- Author A sees Sample Draft A and Sample Published A only.
- Author A does not see Sample Draft B or Sample Published B.
- Draft filter shows only Sample Draft A; Published filter only Sample Published A.
- Editing Sample Draft A persists while status stays Draft.
- Changing the article ID to Sample Draft B is refused.
- Editing Sample Published A is refused.
- Submitting `status=publish`, `status=future`, or a modified author ID is
  rejected or safely forced to Draft.
- The same ownership test passes for Author B.

The packaged code implements the intended behaviour, but code review is not a
substitute for this test.

## K. Direct URL and AJAX authorization tests

**NOT RUN.** No endpoints were exercised against a running WordPress site.

Planned targets: Analytics page and Google Analytics/Search Console AJAX,
Activity Logs, Users page and create/role-assignment endpoints, article
create/save/edit/delete/publish, category create/update, navigation save, Page
create/edit, and settings updates. Expected: 403 or equivalent permission
failure; nonces never substitute for capability checks.

## L. Browser tests and screenshots

**NOT RUN.** No browser session against staging was possible.

Screenshots 1–7 from the brief do not exist. Do not treat any screenshot as
captured.

## M. Validation actually performed

| Check | Result |
|---|---|
| Git status/branch/commit verification | **Passed** |
| Phase 1 and Phase 2 reports read | **Passed** |
| Plugin source inspected | **Passed** |
| Version synchronized in header, `CP_VERSION`, changelog, ZIP name | **Passed** |
| `php -l` on all 42 plugin PHP files (Hostinger PHP CLI via stdin, nothing written) | **Passed — 42 OK, 0 failures** |
| `git diff --check` | **Passed — exit 0** |
| JavaScript syntax (`node --check`) | **Not applicable — no `.js` file changed in this release** |
| ZIP opens, correct root, no nested copy, required files present | **Passed** |
| ZIP extract vs source `diff -rq` | **Passed — clean** |
| ZIP SHA-256 recorded | **Passed** |
| WordPress plugin activation | **NOT RUN** |
| Database migration | **NOT RUN** |
| Role capability runtime checks | **NOT RUN** |
| Login/session tests | **NOT RUN** |
| Author ownership tests | **NOT RUN** |
| Direct URL/AJAX tests | **NOT RUN** |
| Browser console checks | **NOT RUN** |

## N. Failed tests

None executed. No test failed; the runtime suite is blocked, not passing.

## O. Remaining issues and blockers

1. **No Hostinger staging site exists.** It must be created in hPanel. This is
   the sole blocker to every remaining test. Steps are in
   `PHASE-3-STAGING-INSTALLATION-GUIDE.md`.
2. **Staging must not be created by overwriting production.** Use Hostinger's
   own staging feature so the database and files are copied to a separate host.
3. The release branch is local only (`release/staging-3.10.0`). Pushing requires
   explicit authorization.
4. Author ownership, Manager read-only enforcement, Activity Logs separation,
   and all direct-URL/AJAX denials remain unverified at runtime.
5. The Phase 2 report's open product questions remain open: whether a Manager
   may delete Editor/Author accounts, and whether the three non-Owner
   Administrator accounts should have portal access at all.

## P. Production status and deployment recommendation

| Item | Value |
|---|---|
| Production version before/after this task | `3.9.9` / `3.9.9` |
| Production plugin status | `active` |
| Production files changed | **None** |
| Production database changed | **None** |
| Production users/roles changed | **None** |
| Backup branch changed | **No** |

Recommendation: **do not deploy to production.** Create Hostinger staging, run
the full test plan in the installation guide, and only then request a separate
production deployment authorization.
