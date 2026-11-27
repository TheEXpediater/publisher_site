# PHASE 1 — ROLE FOUNDATION REPORT

Plugin: `client-portal` (Enterprise1979 Publisher Portal)
Repository: `TheEXpediater/publisher_site`
Baseline: Release 3.9.9

---

## A. Git information

| Item | Value |
|---|---|
| Starting branch | `main` |
| Starting commit | `cb974c3` — Release 3.9.9: high-resolution category hero artwork |
| Protected backup branch | `backup/hostinger-live-client-portal-3.9.9-20261127-2153` @ `53c3fcb` — verified present, not modified |
| Phase 1 working branch | `feature/phase-1-role-foundation` (created from `main`) |
| Final implementation commit | `94f4141d593b485c6491b847e524bdf68b99e6b7` |
| Working tree | Clean apart from the pre-existing untracked `wallpaper-newsletter.jpg`, which is preserved |
| Push / merge / deploy | None. No remote branch exists for this work |

The baseline was confirmed to be the expected 3.9.9 source: plugin header `Version: 3.9.9`, `CP_VERSION` = `3.9.9`, and the live Hostinger plugin reports `3.9.9`. No pre-existing Phase 1 branch or Phase 1 code was found in the repository or the live role table (only `administrator`, `editor`, `author`, `contributor`, `subscriber`).

This report is committed as a follow-up documentation commit on the same branch; the implementation commit above is the final code commit.

---

## B. Actual implementation

### Roles

| Role | Slug | Status |
|---|---|---|
| Platform Owner | `administrator` | Native role retained, unmodified at the role level |
| Manager | `publisher_manager` | **New** custom role, display label exactly `Manager` |
| Editor | `editor` | Native role retained, no duplicate created |
| Author | `author` | Native role retained, no duplicate created |

The Owner is **not** the `administrator` role. The Owner is the account identified by the plugin's existing, verified mechanism `cp_is_wordpress_access_user()` (the configured `CP_WORDPRESS_ACCESS_EMAIL` address). A new thin helper `cp_is_protected_platform_owner()` gives that identity one canonical name. No new email, whitelist, or owner mechanism was invented.

### Capabilities registered

`cp_access_portal`, `cp_view_articles`, `cp_manage_accounts`, `cp_view_analytics`, `cp_view_activity_logs`, `cp_manage_article_categories`, `cp_manage_navigation`, `cp_manage_pages`, `cp_manage_portal_settings`.

No alternate spellings or competing capability names were introduced.

### Capability assignment

| Capability | Owner | Manager | Editor | Author |
|---|---|---|---|---|
| Portal access | Yes (filter) | Yes | Yes | Yes |
| View articles | Yes (filter) | Yes | Yes | Yes |
| Manage accounts | Yes (filter) | Yes | No | No |
| Analytics | Yes (filter) | Yes | Yes | No |
| Activity Logs | Yes (filter) | Yes | No | No |
| Article categories | Yes (filter) | Yes | Yes | No |
| Navigation | Yes (filter) | Yes | No | No |
| Pages | Yes (filter) | Yes | No | No |
| Portal settings | Yes (filter) | No | No | No |

“Yes (filter)” means the capability is granted at check time to the protected Owner by `user_has_cap`, **not** added to the global `administrator` role. This is deliberate: adding them to the role would hand them to every Administrator account, which the brief forbids.

Manager additionally holds only `read` and `upload_files` natively. `upload_files` is required for the portal Page Builder/Media Library to function for managed Pages; it grants no administration, article, page-editing, taxonomy, or user capability. Manager is explicitly denied `manage_options`, every plugin/theme capability, every user/role capability, every article capability, every page capability, and `manage_categories`/`assign_terms`/`edit_terms`/`delete_terms`.

### Centralized permission helpers

Created in `includes/roles.php`:

- `cp_is_protected_platform_owner()` — wraps the existing owner logic.
- `cp_can_assign_account_roles()` — may this account assign portal account roles.
- `cp_user_can_access_portal()` — portal access check.
- `cp_current_user_can()` / `cp_require_portal_capability()` — portal capability check and 403 denial.
- `cp_is_portal_capability()` — validates a capability name against the registry.
- `cp_role_exists()`, `cp_portal_roles_are_current()` — role/state inspection.

Extended in `includes/helpers.php`:

- `cp_allowed_roles()` — now aware of Manager and of who may assign which role; returns an empty list when the account may not assign roles at all.
- `cp_article_author_role_slugs()` — **new, deliberately separate** from `cp_allowed_roles()`, so adding Manager to the account allowlist cannot change article-author selection behaviour.
- `cp_is_valid_article_author_account()` / `cp_get_article_author_accounts()` switched to that separate list (behaviour unchanged).

Extended in `includes/users.php`:

- `cp_can_assign_role()` — server-side policy, not just dropdown filtering.

Reused, not replaced: `cp_is_wordpress_access_user()`, `cp_wordpress_access_email()`, `cp_require_capability()`, `cp_is_protected_owner_user()`, the existing activation hook and enqueue/bootstrap flow.

### Role assignment policy (server-side)

`cp_can_assign_role()` rejects any role not in the current actor's allowlist, and additionally requires the protected Owner (`promote_users`) for `administrator` and `publisher_manager`. A Manager can be offered/handle only Editor and Author. A non-Owner Administrator now receives no portal role choices at all, because portal capabilities — not `manage_options` — define portal authority.

---

## C. Migration

| Item | Value |
|---|---|
| Schema version | `1`, stored in option `cp_portal_capability_schema_version` (autoload off) |
| Change set | `cp_portal_role_capability_changes()` |
| Backup option | `cp_portal_role_capability_backup` (autoload off) |
| Trigger | `plugins_loaded` priority 11, plus the existing `cp_activate_plugin()` |
| Idempotence | `cp_portal_roles_are_current()` short-circuits before any write |

How it works:

1. If the stored version matches, every managed role exists, and every managed capability is in its intended state → return without writing. No per-request database writes.
2. Otherwise record the pre-migration state of only the capabilities this migration owns (first run only; never overwritten).
3. Create `publisher_manager` if missing, with the Manager capability set.
4. Apply the change set: add missing/expected capabilities, remove forbidden ones only where listed.
5. Store the schema version.

### Existing role capabilities changed

- **Manager (new role):** created with the Manager portal capabilities plus `read`, `upload_files`; forbidden native capabilities removed if any are found.
- **Editor:** portal capabilities added (`cp_access_portal`, `cp_view_articles`, `cp_view_analytics`, `cp_manage_article_categories`). No native Editor capability was removed.
- **Author:** portal capabilities added; native `publish_posts`, `edit_published_posts`, `delete_published_posts`, `edit_others_posts`, `delete_others_posts`, `edit_private_posts`, `delete_private_posts`, `read_private_posts`, `edit_pages`, `publish_pages`, `edit_others_pages`, `delete_pages`, and `manage_categories` removed if present; `read`, `edit_posts`, `delete_posts`, `upload_files` ensured.
- **Administrator:** no role-definition change at all.

### Restoring previous values

`cp_rollback_portal_role_changes()` restores each recorded capability to its prior granted/denied state, strips portal capabilities from the Manager role, and removes the schema option. The Manager role itself is removed only when it existed before the migration (`manager_role_existed` false) **and** no account holds it; when an account does hold it, the role is retained but its portal capabilities are stripped and `read`/`upload_files` are left so the account is not locked out.

Documented rollback procedure (not executed against production):

```
wp eval 'print_r(cp_rollback_portal_role_changes());'
```

### Accounts

- Accounts reviewed: **0**. No account was read, modified, reassigned, demoted, or promoted.
- Account counts were **not** gathered from production. `cp_capability_migration_preview()` is available for a read-only preview:

```
wp eval 'print_r(cp_capability_migration_preview());'
```

- It reports the protected Owner, other Administrators, Managers, Editors, Authors, and other roles, using login/role/counts only — no passwords, and no email address in the protected-owner block.
- Automatic activation performs role-definition changes only. It never assigns Manager to anyone, never converts Administrators, and never changes user meta.

---

## D. Changed files

| File | Change |
|---|---|
| `client-portal/includes/roles.php` | **New.** Capability registry, Manager role, Owner grant filter, migration/backup/rollback, preview, portal permission helpers |
| `client-portal/client-portal.php` | Loads `includes/roles.php` |
| `client-portal/includes/helpers.php` | Owner-aware `cp_allowed_roles()`, `cp_can_assign_account_roles()`, separate `cp_article_author_role_slugs()`, two call-site updates |
| `client-portal/includes/users.php` | Server-side `cp_can_assign_role()` policy |
| `client-portal/includes/custom-login.php` | Existing `cp_activate_plugin()` now also installs portal roles |
| `client-portal/templates/users.php` | “Manage administrators, managers, editors, and authors…” copy only |

No WordPress core, theme, frontend, article-builder, analytics integration, category, navigation, page, or dashboard code was otherwise changed. No new plugin, table, or dependency.

---

## E. Verification

### Passed

- **PHP syntax:** all six changed/new PHP files pass `php -l` on the live server's PHP 8.3.37 CLI (files piped over SSH stdin; nothing written to the server).
- **`git diff --check`:** clean, exit 0.
- **Duplicate definitions:** no new duplicate function names. The plugin's only duplicate definitions (`cp_activate_plugin`, `cp_deactivate_plugin`, `cp_register_login_query_var`) are pre-existing in `includes/login.php`, a file that `client-portal.php` never requires.
- **Executable role-logic harness (scenarios A–G):** all assertions pass. Executed on PHP 8.3 with in-memory stubs only (no WordPress, no database, no filesystem writes):
  - A. Fresh install: Manager created with the exact label and capability set; Manager holds no forbidden capability and nothing beyond the portal set + `read`/`upload_files`; Editor gains analytics/category portal caps only; Author loses publish/edit-published caps and keeps `read`/`edit_posts`/`delete_posts`/`upload_files`; Editor lacks pages/navigation/accounts/activity-log; Author lacks analytics/accounts.
  - B. Idempotence: second run reports `skipped`, zero capability writes, zero option writes, unchanged Author caps; a forced run does not overwrite the backup.
  - C. Self-healing: a manually removed Editor capability is detected and repaired; a deleted Manager role is detected and recreated with the correct label.
  - D. Owner grant: the Owner receives a requested portal capability; another Administrator does not; the Manager is not granted portal settings; owner identification is correct for all three accounts.
  - E. Preview: correct counts for Owner, other Administrators, Managers, Editors, Authors, other roles and total; no email exposed; no account mutated.
  - F. Rollback: unused Manager role removed; Author native publish capabilities restored; portal caps stripped from Author/Editor; Editor native caps preserved; schema option cleared.
  - G. Rollback with a Manager account present: role retained (never orphaned), portal capabilities stripped.
- **Executable allowlist/assignment harness:** all assertions pass — Owner may assign all four roles; Manager is offered and permitted only Editor/Author and is rejected server-side for Administrator/Manager; Editor/Author/non-Owner Administrator/logged-out receive no role choices; Manager holds no article, publishing, or `manage_options` capability; owner-only `cp_manage_portal_settings` is denied to Manager.

### Failed and fixed

- The rollback scenario initially left portal capabilities on an in-use Manager role. Fixed by stripping them in `cp_rollback_portal_role_changes()` while retaining the role; re-linted and the full harness re-ran green.

### Not run (no local WordPress, and deployment is out of scope)

- Real WordPress activation and first-run migration.
- Role appearance in the WordPress user-role selector.
- Owner workflow in a real portal session.
- Creation of Manager/Editor/Author accounts through the Users UI.
- Any live browser or admin-screen verification.

### Requires staging verification

1. Activation/first load creates `Manager` and the caps exactly as the harness models.
2. Editor/Author existing accounts behave as before apart from the intended Author publish restriction.
3. The protected Owner still reaches every portal screen.
4. Non-Owner Administrator accounts are not broken by the allowlist tightening (they now see no role choices).
5. Cache/object-cache behaviour of the two new options across a real request cycle.

---

## F. Phase 2 readiness — checks still to convert

These are the real checks that remain WordPress-native or role-name based and must move to the new capabilities in Phase 2.

**Portal menu and sidebar**

- `includes/menu.php` lines 9–29: Dashboard `read`, Articles/Add/Edit `edit_posts`, Categories `manage_categories`, Pages/Add/Edit `manage_options`, Users `list_users`, Analytics `read`, Settings `manage_options`.
- `templates/sidebar.php` lines 8–13: same capability map.

**Articles**

- `includes/articles.php` 21 (`delete_post`), 205/255/349 (`edit_posts`), 264/353 (`edit_post`), 61 (`edit_post` + `cp_can_publish_directly`), 196 (`edit_others_posts`).
- `templates/articles.php` 65–67 (`edit_post`, `delete_post`), plus the draft-only/publish rules.
- `includes/helpers.php` 678 (`cp_can_publish_directly`, `publish_posts`), 697 (`cp_can_manage_homepage_feature`, `publish_posts` + `edit_others_posts`), 823 (`cp_can_assign_article_author`, `edit_others_posts`).
- Author ownership/scoping is not yet enforced at query or save time.

**Analytics**

- `includes/analytics.php` 22 (`read`), `includes/analytics-google.php` 408 (`read`) and AJAX 451. Replace with `cp_view_analytics`; the nonce check at 404 stays.

**Categories / navigation / pages**

- `includes/categories.php` 134, 380, 417 (`manage_categories`) → `cp_manage_article_categories`.
- `includes/nav-menu.php` 277 (`manage_categories`) and AJAX 312 → `cp_manage_navigation`.
- `includes/pages.php` 27 (`manage_options`) and AJAX 352 → `cp_manage_pages`.

**Users**

- `includes/users.php` 246/361 (`edit_user`), 265 (`create_users`), 365 (`delete_user`), 392 (`list_users`) → `cp_manage_accounts`, with target-account validation (Owner and Manager targets) in Phase 2.
- `templates/users.php` `current_user_can('create_users')` gating.

**Settings and Activity Logs**

- `includes/settings.php` 93 (`manage_options`) → `cp_manage_portal_settings`.
- The Activity Logs section currently lives inside Settings (`templates/settings.php` 79–183) under the settings capability. It needs its own `cp_view_activity_logs` boundary and endpoint protection.

**WordPress administration routing**

- `includes/helpers.php` `cp_restrict_portal_admin_access()` uses the email-based `cp_is_portal_only_user()` policy, not capabilities. It already redirects every non-Owner away from `wp-admin` except `admin-ajax.php`, `admin-post.php`, `async-upload.php`, `options.php`, and portal pages. Phase 2 must decide how the Manager role relates to this policy and document it; it was intentionally left unchanged here.

**AJAX endpoints to review**

- `cp_analytics_google_data`, `cp_save_nav_menu`, `cp_save_about_nav_order`, `cp_search_homepage_feature_articles`, `cp_set_homepage_featured_article`, `cp_clear_homepage_featured_article`.

---

## G. Remaining risks and limitations

1. **No enforcement yet, by design.** Registering the capabilities changes no one's current access. Authors still reach screens their role now formally denies until Phase 2 converts the checks; conversely Manager cannot yet use any portal module.
2. **`allow_authors_publish` is now effectively inert for Authors.** `cp_can_publish_directly()` requires `publish_posts`, which the Author role no longer holds, so the portal setting cannot re-enable author publishing. This is the direct consequence of the mandated Author capability removal. Phase 2 should either retire the setting or re-express it as a dedicated capability; this report records the conflict rather than silently changing the setting.
3. **Non-Owner Administrator accounts lose portal role-assignment choices** (and would lose nothing else). This follows from “Administrator — protected Owner only”. If any such account exists in production, that behaviour change should be confirmed before deployment.
4. **Manager cannot manage accounts until Phase 2**, because `cp_handle_user_save()` still requires native `create_users`/`edit_user`. The capability and allowlist are prepared; the endpoint conversion is intentionally deferred.
5. **Automatic repair is opinionated:** if an administrator manually removes one of the managed capabilities from Editor/Author/Manager, the next load restores it. This is intentional self-healing but should be known.
6. **`upload_files` for Manager** is the only native grant beyond `read`. It is required for Media Library use in the Page Builder. If product policy forbids it, Manager’s Page Builder image features will need a Phase 2 alternative.
7. **Rollback is code-only**; it has never been executed against production and will not be until explicitly authorized.
8. **Version left at 3.9.9.** No version bump, ZIP rebuild, or changelog update was performed because this phase is not packaged or deployed. Release versioning remains pending.
9. **Runtime verification gap:** every check above is static or harness-based. No real WordPress instance executed the migration.

---

## Deployment status

Not deployed. Not pushed. Not merged. The protected backup branch is unchanged. Production received only read-only commands (`pwd`, `wp core version`, `wp plugin get … --version`, `wp role list`, `php -l` over stdin, and the harness piped to `php` with no filesystem or database access).
