# PHASE 4 — DIRECT PRODUCTION DEPLOYMENT REPORT

Publisher Portal (`client-portal`) **3.9.9 → 3.10.0**
Site: https://theenterprise1979.news/

Deployment performed: **2026-11-27 18:48 UTC** (server clock)
Report written: 2026-11-28
Status: **DEPLOYED AND VERIFIED AT THE FILE / DATABASE / CAPABILITY LEVEL. BROWSER UI SIGNOFF FOR MANAGER REMAINS PENDING (NO MANAGER ACCOUNT).**

---

## 1. Deployment summary

| Item | Value |
|---|---|
| Previous plugin version | `3.9.9` (active) |
| New plugin version | `3.10.0` (active) |
| WordPress root | `/home/u213726164/domains/theenterprise1979.news/public_html` |
| Plugin path | `.../wp-content/plugins/client-portal` |
| Release branch | `release/staging-3.10.0` (head `77ef9f7`) |
| Release ZIP | `release-artifacts/client-portal-3.10.0.zip` |
| ZIP SHA-256 (local == remote) | `52958da9336cc03d1191ad70184879dfac24d9c1692ef14dbaa0371e0d9b9860` |
| Deployment method | Upload → extract to temp → `php -l` all files → same-filesystem directory swap |
| Plugin slug / main file | `client-portal` / `client-portal.php` (unchanged) |
| Second plugin installation created | **No** |
| Pushed to GitHub | **No** (prohibited by the Phase 4 brief) |
| Merged into `main` | **No** |
| Protected backup branch | `backup/hostinger-live-client-portal-3.9.9-20261127-2153` at `53c3fcb` — untouched |

Environment at deployment: PHP 8.3.37, WordPress 7.0.9, MariaDB 11.8.9.
Free disk before and after: 7.7 TB.

---

## 2. Backup and recovery points

### 2.1 Full production backup — SUCCEEDED

Location: `/home/u213726164/backups/phase4-3.10.0-20261127-184546/`

| Artifact | Size | Verification |
|---|---|---|
| `database.sql` | 4,112,836 bytes | 30 `CREATE TABLE` statements; MariaDB dump footer `-- Dump completed on 2026-11-27 18:46:50` |
| `public_html-full.tar.gz` | 874,085,616 bytes (834 MB) | `gzip -t` OK; 22,093 entries; contains `public_html/wp-config.php` and 420 upload entries |
| `client-portal-3.9.9.zip` (release) | 27,747,720 bytes | SHA-256 matches release |
| `client-portal-3.9.9/` | 42 MB | `diff -rq` against live pre-swap tree: **identical** |
| `client-portal-3.9.9.md5` | 8.8 KB | Per-file MD5 inventory of the pre-deployment plugin (91 files) |
| `swap-out-client-portal-3.9.9/` | 42 MB | The exact directory removed during the swap |
| `verifyzip/` | — | Fresh extraction used for the final source-match check |

The archive covers the complete WordPress installation: core, themes, all plugins,
uploads (733 MB), `wp-config.php`, and configuration files.

### 2.2 Plugin-only rollback copy — SUCCEEDED

`/home/u213726164/backups/client-portal-3.9.9-pre-3.10.0/`
91 files, `diff -rq` against the live pre-swap directory: **identical**.
Version header in the copy: `3.9.9`. Retained after deployment.

> Note: `wp db export` on this host exits 255 with no message. The database dump
> was therefore produced with the native `mysqldump` using `MYSQL_PWD` (password
> never written to disk, argv, or report). `wp db size` / `wp db check` work.

---

## 3. Pre-deployment compatibility check

| Check | Result |
|---|---|
| PHP version | 8.3.37 |
| WordPress version | 7.0.9 |
| Plugin active before change | yes (`3.9.9`) |
| Plugin directory permissions | `755 u213726164:o1009531531` |
| Required files present | yes (91 files, full tree) |
| Database reachable | yes (`wp db size` = 7,880,704 B; `wp db check` OK) |
| Disk space | 7.7 TB free |
| Core / theme / unrelated plugin changes | none |
| PHP lint of the new build (42 files) | 42 OK, 0 errors, before the swap |

---

## 4. Deployment detail

1. ZIP uploaded to the backup directory; remote SHA-256 matched the expected value.
2. Extracted to `$BK/extract`; exactly one root `client-portal/`, 92 files, no `.git`.
3. Build verified: `Version: 3.10.0`, `CP_VERSION = '3.10.0'`, Author fix present (2 sites).
4. All 42 PHP files passed `php -l` on Hostinger.
5. Live `client-portal/` renamed out to `$BK/swap-out-client-portal-3.9.9`.
6. Extracted build renamed into `wp-content/plugins/client-portal` (same filesystem).
7. Permissions normalized (dirs 755, files 644).
8. Automatic restore path was armed but not required: the swap reported `SWAP_IN_OK`.
9. WordPress was never left with a missing or partially extracted plugin.

Final live-vs-ZIP comparison: 92 files hashed with SHA-256 on both sides —
**`LIVE_MATCHES_ZIP_EXACTLY`**.

---

## 5. Database migration results

Migration runs on `plugins_loaded` (priority 11) through `cp_maybe_install_portal_roles()`
and is idempotent. It was triggered by the first post-deployment WordPress load.

| Check | Result |
|---|---|
| `cp_portal_capability_schema_version` | `1` |
| `cp_portal_role_capability_backup` | present |
| Backup payload | `schema_version=1`, `manager_role_existed=false`, editor and author native caps recorded |
| `publisher_manager` role | exists, label **Manager** |
| Editor role | present, native capabilities intact |
| Author role | present, native capabilities intact |
| Administrator role | separate; **no** `cp_*` capabilities added |
| Portal capabilities defined | 9 |
| Existing user-role assignments changed | **none** |
| Users deleted or created | **none** |

### Capability matrix as deployed

| Capability | Owner | Manager | Editor | Author |
|---|---|---|---|---|
| `cp_access_portal` | ✓ | ✓ | ✓ | ✓ |
| `cp_view_articles` | ✓ | ✓ | ✓ | ✓ |
| `cp_view_analytics` | ✓ | ✓ | ✓ | ✗ |
| `cp_manage_article_categories` | ✓ | ✓ | ✓ | ✗ |
| `cp_manage_accounts` | ✓ | ✓ | ✗ | ✗ |
| `cp_manage_navigation` | ✓ | ✓ | ✗ | ✗ |
| `cp_manage_pages` | ✓ | ✓ | ✗ | ✗ |
| `cp_view_activity_logs` | ✓ | ✓ | ✗ | ✗ |
| `edit_posts` / `publish_posts` | ✓/✓ | ✗/✗ | ✓/✓ | ✓/**✗** |

Manager additionally holds `read` and `upload_files` only — no `edit_posts`,
`publish_posts`, or `manage_options`.

---

## 6. Existing account role distribution

| Role | Count |
|---|---|
| Administrator | 3 |
| Editor | 2 |
| Author | 1 |
| Contributor | 0 |
| Subscriber | 0 |
| Manager (`publisher_manager`) | 0 |
| **Total users** | **6** |

Administrator accounts (IDs only, no emails):

| ID | Protected Owner | Portal access | Registered |
|---|---|---|---|
| 1 | yes | yes (all 8 portal capabilities) | 2026-06-25 |
| 4 | no | no | 2026-07-02 |
| 6 | no | no | 2026-07-28 |

**Owner review needed:** Administrator IDs 4 and 6 exist but hold no portal
capabilities. They were not modified. The Owner should decide whether either
should be granted portal access or assigned the Manager role.

---

## 7. Verification and smoke tests

### 7.1 Plugin identity — PASSED

- `wp plugin get client-portal --field=version` → `3.10.0`
- `wp plugin get client-portal --field=status` → `active`
- Single active `client-portal` entry; active plugin set:
  `elementor, client-portal, google-site-kit, astra-sites, wpforms-lite`.

### 7.2 HTTP health — PASSED (anonymous requests)

| URL | Result |
|---|---|
| `/` | 200 (147,960 bytes) |
| `/publisher-login/` | 200 |
| `/wp-login.php` | 200 |
| `/about-us/` | 200 |
| `/category/news/` | 301 → `/news/` → 200 (existing permalink structure) |

### 7.3 Platform Owner — capabilities PASSED, browser NOT RUN

`user_can()` against the protected Owner account returned true for all eight
portal capabilities, and it is the only Administrator with portal access.
No Owner password was available to this session, so the portal UI itself
(dashboard, users, articles, analytics, activity logs, categories, navigation,
pages, settings) was **not** clicked through in a browser. Recorded as **NOT RUN**.

### 7.4 Editor — capabilities PASSED, browser NOT RUN

Probed against the real Editor account: `cp_access_portal=1`,
`cp_view_articles=1`, `cp_view_analytics=1`, `cp_manage_article_categories=1`,
`cp_manage_accounts=0`, `cp_manage_navigation=0`, `cp_manage_pages=0`,
`cp_view_activity_logs=0`, `manage_options=0`. Browser walk: **NOT RUN**.

### 7.5 Manager — NOT RUN

No account holds `publisher_manager` (count 0). The brief forbids creating
production test accounts or reassigning roles, so no Manager browser test was
performed. The role and its capability set are confirmed registered.

### 7.6 Author — library logic PASSED, browser NOT RUN

Executed against the real Author account (ID 3) using the plugin's own
`cp_article_library_query_args()` and `WP_Query` under `wp_set_current_user()`:

| Check | Result |
|---|---|
| Author scoping active | yes |
| Query `author` argument | `3` (own ID) |
| Statuses | `publish, draft, pending` |
| Records returned | 2 |
| Own drafts | 1 |
| Own published | 1 |
| Other authors' records returned | **0** |
| Site-wide published articles | 36 |
| Tampered `status=publish` filter | still `author=3`, 0 other-author records |
| Own records across all statuses | 2 |

This is the direct verification of the reported bug: the library is now scoped
to the current user (2 own records) instead of exposing all 36 published
articles. Browser clicks (login, draft edit, published read-only) were
**NOT RUN** because no Author password was provided.

---

## 8. PHP errors and warnings

- No `PHP Fatal` entry references `client-portal`.
- One new fatal at 18:51:47 was caused by a **diagnostic** `wp eval` calling a
  non-existent helper (`cp_portal_page_url()`); it runs only inside WP-CLI and
  does not affect site requests.
- `_load_textdomain_just_in_time` notices: **pre-existing**. The identical
  `load_plugin_textdomain()` call exists at line 45 of the 3.9.9 backup.
- `wp_targeted_link_rel is deprecated` notices: **pre-existing**, from
  `article-builder.php`, which is unchanged in behavior and guarded by
  `function_exists()`. Not introduced by this release.
- `WP_DEBUG` / `WP_DEBUG_LOG` are enabled on production. This was the existing
  configuration; it was not changed by this deployment and is flagged for the
  Owner's later review.

---

## 9. Failed tests

None at the file, database, capability, or HTTP level.

## 10. Tests not run

| Test | Reason |
|---|---|
| Owner browser walk of every portal screen | No Owner password available; creating/resetting accounts not authorized |
| Editor login / create / edit / publish in browser | No Editor password available |
| Manager browser tests | No Manager account exists; creation prohibited |
| Author browser walk (draft edit, published read-only, denial screens) | No Author password available |
| Login limiter lockout drill | Requires interactive login attempts; not attempted to avoid locking a live account |

The login limiter file is deployed unchanged (`includes/login-rate-limit.php`,
8,951 bytes, 27 relevant references), so the 3.9.9 limiter behavior is preserved.

---

## 11. Final health

- Plugin `client-portal` 3.10.0 is **active**.
- Live plugin tree is byte-identical to the release ZIP.
- Site, login, publisher login, About page, and category archives respond normally.
- Database migration complete; schema version 1; backup option recorded.
- Existing users and role assignments unchanged.
- Rollback copies intact.

> Pre-existing inactive plugins `client-portal-backup-20260909-*` and
> `client-portal-backup-20260910-*` (versions 3.9.0–3.9.4) remain in
> `wp-content/plugins/`. They predate this deployment, are inactive, and were
> not created or removed here.

---

## 12. Exact rollback instructions

Work from `~/domains/theenterprise1979.news/public_html`.

**A. Role/capability rollback (plugin still loading correctly):**

```bash
wp eval 'cp_rollback_portal_role_changes();'
wp role list
wp cap list editor | grep '^cp_'
```

Then verify native Editor/Author capabilities are restored and the Manager role
is removed only if no account still uses it.

**B. Plugin file rollback (3.9.9):**

```bash
BK=~/backups/phase4-3.10.0-20261127-184546
cd ~/domains/theenterprise1979.news/public_html/wp-content/plugins
mv client-portal "$BK/client-portal-3.10.0-failed"
cp -a ~/backups/client-portal-3.9.9-pre-3.10.0 ./client-portal
cd ../..
wp plugin get client-portal --field=version   # expect 3.9.9
wp plugin get client-portal --field=status    # expect active
```

**C. Full-site restore (files + database):**

```bash
BK=~/backups/phase4-3.10.0-20261127-184546
cd ~/domains/theenterprise1979.news
tar -xzf "$BK/public_html-full.tar.gz"          # restores the whole tree
cd public_html
# Database import (credentials from wp-config, never echoed):
DB_NAME=$(wp config get DB_NAME); DB_USER=$(wp config get DB_USER); DB_HOST=$(wp config get DB_HOST)
export MYSQL_PWD=$(wp config get DB_PASSWORD)
mysql -h "$DB_HOST" -u "$DB_USER" "$DB_NAME" < "$BK/database.sql"
unset MYSQL_PWD
```

A full restore reverts files **and** database to 18:46 UTC on 2026-11-27,
including any articles, users, or other changes made after that point. Verify the
recovery point before restoring. Restoring only old plugin code does **not**
undo the database migration.

---

## 13. Answers to the required questions

| Question | Answer |
|---|---|
| Full website backup succeeded | **Yes** — DB (30 tables) + 834 MB full-tree archive, both verified |
| Plugin rollback copy succeeded | **Yes** — two identical 91-file 3.9.9 copies outside the web root |
| New plugin files installed | **Yes** — 92 files, exact ZIP match |
| WordPress migration ran | **Yes** — schema 1, backup option recorded, Manager role created |
| Version 3.10.0 and active | **Yes** |
| Owner access works | Capabilities verified by `user_can()`; browser **not run** |
| Editor access works | Capabilities verified by `user_can()`; browser **not run** |
| Manager tests | **Pending** — no Manager account exists |
| Author tests | Library scoping verified live via plugin query; browser **not run** |
| Production healthy | **Yes** — 200s on site/login/publisher login, no plugin fatals |
| Rollback copies available | **Yes** — full backup, 3.9.9 plugin copies, DB dump, release ZIP |
| Four-role testing passed | **Not claimed** — only capability and Author-query verification were performed |
