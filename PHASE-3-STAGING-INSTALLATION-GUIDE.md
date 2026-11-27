# PHASE 3 — STAGING INSTALLATION GUIDE

Release: Enterprise1979 Publisher Portal **3.10.0**
Package: `release-artifacts/client-portal-3.10.0.zip`
SHA-256: `52958da9336cc03d1191ad70184879dfac24d9c1692ef14dbaa0371e0d9b9860`
Prepared: 2026-11-28

This guide creates and tests an **isolated Hostinger staging site**. It never
installs anything on production, never runs the role migration on the
production database, and never changes the protected Owner account.

---

## 0. Before you start

- **Hostinger plan:** Staging is plan-gated. It requires Business / Business
  WordPress / Cloud (or Agency) hosting. Entry-level plans show an upgrade
  prompt instead of a working Create staging button.
- **Not supported:** WordPress Multisite. This site is single-site.
- **Time:** Creating staging can take up to 15 minutes.
- **Production backup:** Confirm a recent Hostinger backup exists. Creating
  staging is read-only against production, but a backup is still required
  before any later production work.
- **Do not press “Push to live” / “Sync to production”** at any point in this
  test. That action overwrites the live site and is explicitly out of scope.
- Keep the ZIP checksum above; verify it before uploading.

Optional integrity check on the downloaded ZIP:

```bash
sha256sum client-portal-3.10.0.zip
# expected: 52958da9336cc03d1191ad70184879dfac24d9c1692ef14dbaa0371e0d9b9860
```

## 1. Create the staging site in hPanel

1. Sign in at <https://hpanel.hostinger.com>.
2. Open **Websites**.
3. Hover over `theenterprise1979.news` and click **Manage site**.
4. In the left sidebar open **WordPress → Staging**.
5. Click **Create staging**.
6. Enter a subdomain name, for example `staging-v310`, and click **Create**.
7. Wait up to 15 minutes until the environment appears in the staging list.
8. Click **Manage staging** next to it, then **Staging Admin Panel**.

Hostinger clones both files and database to a separate hosting slot and assigns
a staging URL, normally `staging-<hash>.theenterprise1979.news`.

Record these values (the test report needs them):

| Value | Fill in |
|---|---|
| Staging site URL | |
| Staging WordPress root | |
| Staging database name | |
| Staging DB table prefix | |
| hPanel staging created at | |

## 2. Verify isolation before installing anything

Do all of these on the **staging** site, never on production:

1. **Separate URL:** `wp option get home` and `wp option get siteurl` return the
   staging URL, not `https://theenterprise1979.news`.
2. **Separate files:** the staging WordPress root is a different directory from
   `~/domains/theenterprise1979.news/public_html`. From the staging SSH shell:
   `pwd` then `wp option get siteurl`.
3. **Separate database:** `wp config get DB_NAME` and `wp config get DB_HOST`
   differ from production. If you can inspect production read-only, compare the
   two values; never print passwords, salts, or the DB user.
4. **Production untouched:** before and after installation,
   `ssh enterprise-live 'cd ~/domains/theenterprise1979.news/public_html && wp plugin get client-portal --field=version'`
   must still return `3.9.9`.

If Hostinger's staging shell is not exposed, use **hPanel → Databases** and
**hPanel → File Manager** for the read-only checks.

### 2.1 Disable search indexing

Staging Admin Panel → **Settings → Reading** → tick
**Discourage search engines from indexing this site** → **Save Changes**.

Also confirm `wp option get blog_public` returns `0`:

```bash
wp option get blog_public   # expected: 0
```

### 2.2 Password-protect staging

Recommended so no visitor or crawler can reach the test site:

1. hPanel → **Websites → Manage site (staging) → Advanced → Password Protect
   Directories**.
2. Protect the staging site's public root.
3. Create a temporary username/password and store it outside Git.

If the plan exposes no such tool, keep the staging URL private and do not share
it. Do not add the staging URL to any public page.

### 2.3 Block outbound email

Staging must never email real users. If the staging site has file access, add
`wp-content/mu-plugins/cp-staging-mail-block.php`:

```php
<?php
/**
 * Plugin Name: Staging mail blocker
 * Description: Prevents all outbound email from this staging site.
 */
add_filter('pre_wp_mail', '__return_false', 1);
```

Create the `mu-plugins` directory if needed. Then verify:

```bash
wp eval 'var_dump(wp_mail("test@theenterprise1979.test", "staging test", "blocked"));'
# expected: bool(false)
```

If file access is unavailable, do not proceed with account creation by email;
create accounts with `wp user create` (no notification) instead.

### 2.4 Optional environment flag

If the staging clone's `wp-config.php` is editable, add above
`/* That's all, stop editing! */`:

```php
define('WP_ENVIRONMENT_TYPE', 'staging');
```

This is a WordPress core constant and does not change plugin behaviour.

## 3. Install client-portal 3.10.0 on staging

This is an **update to the existing plugin**. The installation directory must
remain `wp-content/plugins/client-portal/`.

1. Staging Admin Panel → **Plugins → Add New → Upload Plugin**.
2. Choose `client-portal-3.10.0.zip`.
3. Click **Install Now**.
4. When WordPress offers **Replace current with uploaded**, accept it. This
   keeps one plugin directory and does not create a duplicate.
5. If WordPress deactivates the plugin during replacement, click
   **Activate Plugin**.

Do **not**:

- rename the folder,
- upload it as a second plugin,
- delete the existing plugin first,
- use hPanel's “Push to live”.

### 3.1 Installation checks

```bash
wp plugin get client-portal --field=version    # expected: 3.10.0
wp plugin get client-portal --field=status     # expected: active
wp plugin list --field=name | grep -c '^client-portal$'   # expected: 1
```

Also confirm in the browser:

- `/publisher-login/` loads with the Enterprise styling.
- Portal Dashboard loads with no PHP warning/fatal.
- **Plugins** screen shows exactly one `client-portal` entry at 3.10.0.

If a fatal error occurs, stop and send the PHP error log; do not patch files on
the server.

## 4. Verify the role migration

The migration runs automatically on activation and on `plugins_loaded`. There is
no separate button. Verify it:

```bash
# Schema version (expected: 1)
wp option get cp_portal_capability_schema_version

# Backup/rollback record exists
wp option get cp_portal_role_capability_backup --format=json

# Manager role exists and is separate from Administrator
wp role list --fields=role,name

# Manager capabilities (expected: read, upload_files + the eight cp_* grants)
wp cap list publisher_manager

# No portal capability leaked onto the global administrator role
wp cap list administrator | grep '^cp_' || echo "OK: no cp_* on administrator"

# Editor / Author / Owner accounts untouched
wp user list --fields=ID,user_login,roles
```

Expected, from the packaged code:

- `publisher_manager` exists with label `Manager`.
- Manager has `read`, `upload_files`, and `cp_access_portal`,
  `cp_view_articles`, `cp_manage_accounts`, `cp_view_analytics`,
  `cp_view_activity_logs`, `cp_manage_article_categories`,
  `cp_manage_navigation`, `cp_manage_pages`.
- Manager does **not** have `manage_options`, `edit_posts`, `publish_posts`,
  `edit_pages`, `manage_categories`, `list_users`, `create_users`, or any
  plugin/theme capability.
- Editor has `cp_view_analytics`; Author does not.
- Author has no `publish_posts` / `edit_published_posts`.
- Administrator role has no `cp_*` capability; the protected Owner receives
  them at check time.

Idempotence check (must write nothing):

```bash
wp option get cp_portal_capability_schema_version      # still 1
wp eval 'var_dump(cp_portal_roles_are_current());'      # expected: bool(true)
```

Rollback reference (do not run unless the migration is wrong):

```bash
wp eval 'print_r(cp_rollback_portal_role_changes());'
```

Read-only migration preview:

```bash
wp eval 'print_r(cp_capability_migration_preview());'
```

## 5. Create staging test accounts

Use the staging database only. Generate passwords locally and keep them out of
Git, changelogs, and tracked reports.

```bash
# Generate and display a temporary password; copy it to your private notes.
openssl rand -base64 18

wp user create stage-manager  stage-manager@theenterprise1979.test  --role=publisher_manager --user_pass='<generated>'
wp user create stage-editor   stage-editor@theenterprise1979.test   --role=editor            --user_pass='<generated>'
wp user create stage-author-a stage-author-a@theenterprise1979.test --role=author            --user_pass='<generated>'
wp user create stage-author-b stage-author-b@theenterprise1979.test --role=author            --user_pass='<generated>'
```

`wp user create` sends no notification email by default.

The protected Owner already exists in the staging clone: it is the account
matching the plugin's configured `CP_WORDPRESS_ACCESS_EMAIL`
(default `enterpriseenteng@gmail.com`). **Do not modify it.** If the clone's
Owner account is missing, stop and report it rather than creating a new
“owner”; the Owner identity is defined by that email, not by a new account.

## 6. Create the four test articles

Use the portal UI where possible so the real save path is exercised. With
WP-CLI, the equivalent fixtures are:

```bash
A=$(wp user get stage-author-a --field=ID)
B=$(wp user get stage-author-b --field=ID)

wp post create --post_type=post --post_status=draft   --post_author="$A" --post_title='Sample Draft A'     --post_content='Author A draft fixture.'
wp post create --post_type=post --post_status=publish --post_author="$A" --post_title='Sample Published A' --post_content='Author A published fixture.'
wp post create --post_type=post --post_status=draft   --post_author="$B" --post_title='Sample Draft B'     --post_content='Author B draft fixture.'
wp post create --post_type=post --post_status=publish --post_author="$B" --post_title='Sample Published B' --post_content='Author B published fixture.'
```

Assign them to a normal article category if the portal requires one.

## 7. Test sequence

Sign out and sign in as each account in turn. Use a private/incognito window per
account so sessions do not overlap.

### 7.1 Owner

WordPress admin opens; all portal sections including Site Settings and Activity
Logs; create/edit/publish articles; Categories, Navigation, Pages; create
Manager/Editor/Author accounts; Analytics.

### 7.2 Manager

Portal opens; WordPress admin refused. Dashboard, read-only Articles (no Create,
Edit, Publish, Delete), Users limited to Editor/Author targets, Categories,
Navigation, Pages, Analytics, Activity Logs. Site Settings refused. Direct
`/wp-admin/plugins.php` and `/wp-admin/themes.php` refused.

### 7.3 Editor

Portal opens; can create and edit articles including other users' drafts and
published articles; can publish; can upload media; Categories; Analytics.
No Users, no Activity Logs, no Navigation, no Pages, no Site Settings.

### 7.4 Author

Portal opens; can create articles and upload media. Articles page defaults to
**All My Articles** and lists only that author's own records. No Analytics, no
Activity Logs, no Users, Categories, Navigation, Pages, or Settings.

### 7.5 Author ownership (highest priority)

As `stage-author-a`:

1. Articles page shows exactly **Sample Draft A** and **Sample Published A**.
2. It does **not** show Sample Draft B or Sample Published B.
3. Filter **Draft** → only Sample Draft A. Filter **Published** → only Sample
   Published A.
4. Edit Sample Draft A, change the title, save; the change persists and the
   status is still Draft.
5. Paste Sample Draft B's edit URL → refused.
6. Try to edit Sample Published A → refused (no edit control, and the URL is
   refused).
7. Submit `status=publish` and `status=future` on a draft → rejected or forced
   back to Draft.
8. Change the `author` parameter / post author ID in the request → the record
   must not become editable and ownership must not change.
9. Repeat steps 1–8 as `stage-author-b`.

## 8. Direct URL and AJAX tests

While signed in as each restricted account, request these directly and confirm a
403 or an equivalent permission page — not a working screen:

- `/wp-admin/admin.php?page=cp-analytics`
- `/wp-admin/admin.php?page=cp-activity`
- `/wp-admin/admin.php?page=cp-users`
- `/wp-admin/admin.php?page=cp-categories`
- `/wp-admin/admin.php?page=cp-pages`
- `/wp-admin/admin.php?page=cp-settings`
- `/wp-admin/admin.php?page=cp-article-create`
- `/wp-admin/admin-ajax.php?action=cp_analytics_google_data`
- `/wp-admin/admin-ajax.php?action=cp_save_nav_menu`
- `/wp-admin/admin-ajax.php?action=cp_save_about_nav_order`
- `/wp-admin/post-new.php` (Author/Manager as applicable)

For mutations, also submit the form/AJAX with a valid nonce but a forbidden
capability. The expected result is still denial: a nonce is not authorization.

## 9. Browser capture list

Capture these once the above passes:

1. Manager dashboard.
2. Manager read-only Articles page.
3. Editor Analytics page.
4. Author Articles page showing own draft and published article.
5. Author Analytics access denial.
6. Manager Settings access denial.
7. Owner unrestricted dashboard.

Store screenshots outside the Git working tree, or in an ignored local folder.
Do not commit them.

## 10. Cleanup and preservation

- Keep the staging site for manual review; do not delete it.
- Keep the test accounts and fixtures until the user authorizes cleanup.
- Never sync staging back to production.
- To change a temporary password later:
  `wp user update <login> --user_pass='<new>'`.
- If staging must be removed later, remove it from **hPanel → WordPress →
  Staging** only; never delete the production site.

## 11. Rollback

On staging only:

1. Restore the previous plugin files from the staging backup or re-upload the
   3.9.9 package.
2. If role definitions need reverting:
   `wp eval 'print_r(cp_rollback_portal_role_changes());'`
3. Confirm `wp option get cp_portal_capability_schema_version` is empty and
   `wp role list` no longer shows an unintended Manager role (the role is
   retained if an account still holds it, with its portal capabilities
   stripped).

## 12. What must not happen

- No install, activation, migration, or file change on
  `theenterprise1979.news`.
- No “Push to live”.
- No production user, role, or Owner changes.
- No production backup/restore operations.
- No staging database sync to production.
- No passwords, salts, tokens, or DB credentials in Git or in the test report.
