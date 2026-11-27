# PHASE 2 — ACCESS ENFORCEMENT REPORT

Plugin: `client-portal` (Enterprise1979 Publisher Portal)
Repository: `TheEXpediater/publisher_site`
Baseline: Release 3.9.9 (unchanged)

---

## A. Git information

| Item | Value |
|---|---|
| Starting Phase 1 branch | `feature/phase-1-role-foundation` |
| Phase 1 implementation commit | `94f4141` |
| Phase 1 report commit | `dee4689` |
| Phase 2 working branch | `feature/phase-2-access-enforcement` (created from `feature/phase-1-role-foundation`) |
| Final implementation commit | `e03dc1c` — Enforce role-based access across the Publisher Portal |
| Protected backup branch | `backup/hostinger-live-client-portal-3.9.9-20261127-2153` @ `53c3fcb` — verified present, not modified |
| Working tree | Clean apart from the pre-existing untracked `wallpaper-newsletter.jpg`, which is preserved |
| Push / merge / deploy | None. No remote branch for this work; production untouched apart from read-only commands |

Phase 1 was verified before any edit: `includes/roles.php` present with the nine capabilities, the Manager role definition, the Owner `user_has_cap` grant, the migration, the preview, and the centralized helpers. All helper signatures matched the Phase 1 report; no discrepancy was found.

---

## B. Role implementation

| Role | WordPress slug | Definition |
|---|---|---|
| Platform Owner | `administrator` (only the account matching `CP_WORDPRESS_ACCESS_EMAIL`) | Portal capabilities granted at check time via `user_has_cap`; unrestricted WordPress administration retained |
| Manager | `publisher_manager` | Custom role created in Phase 1; portal-only management |
| Editor | `editor` | Native role retained |
| Author | `author` | Native role retained, publish capabilities removed in Phase 1 |

No new role, capability, or permission architecture was introduced in Phase 2. The exact nine Phase 1 capabilities were reused:

`cp_access_portal`, `cp_view_articles`, `cp_manage_accounts`, `cp_view_analytics`, `cp_view_activity_logs`, `cp_manage_article_categories`, `cp_manage_navigation`, `cp_manage_pages`, `cp_manage_portal_settings`.

### Administrator versus Manager

* The **protected Owner** is the `administrator` account identified by the existing email mechanism. It receives every portal capability through `cp_grant_platform_owner_portal_capabilities()` and keeps full WordPress administration.
* A **non-Owner** `administrator` account receives **no** portal capabilities (the Phase 1 filter grants them only to the Owner) and is treated as a portal-only user by the pre-existing `cp_is_portal_only_user()` policy. This is the agreed model: Administrator equals the protected Owner.
* **Manager** is a real, separate WordPress role with `read` and `upload_files` only as native grants, plus its eight portal capabilities. It holds no `manage_options`, no plugin/theme/users/list-users capability, and no article, page, or taxonomy capability.

---

## C. Access matrix (implemented)

| Portal section | Owner | Manager | Editor | Author |
|---|---|---|---|---|
| Dashboard | Yes | Yes (publication overview) | Yes (publication overview) | Yes (own articles/drafts only) |
| Articles list | Full | **Read-only, all records** | Full | Own + published catalogue only |
| Article create/edit | Yes | **No** (403) | Yes (incl. others' and published) | Own unpublished drafts only |
| Users | Yes | Yes (Editor/Author targets only) | No | No |
| Categories | Yes | Yes | Yes | No |
| Navigation (Menu Editor) | Yes | Yes | No | No |
| Pages / Page Builder | Yes | Yes | No | No |
| Analytics (+ Google AJAX) | Yes | Yes | Yes | No |
| Activity Logs | Yes | Yes | No | No |
| Site Settings | Yes | No | No | No |
| Plugins / Themes | Yes | No | No | No |
| Unrestricted WP admin | Yes | No | No | No |

Native capabilities now appear only where they genuinely describe an object-level action (`edit_post`, `delete_post`) or article authoring (`edit_posts` for create/edit screens). No portal module is gated by `manage_options`, `manage_categories`, or `list_users` any more.

---

## D. Files modified

| File | Purpose |
|---|---|
| `client-portal/includes/helpers.php` | Role-scoped `cp_article_counts()` / `cp_dashboard_statistics()`; new `cp_can_edit_articles()`, `cp_article_library_is_view_only()`, `cp_article_library_is_published_only()`; `cp_can_publish_directly()` no longer reads the deprecated setting; registered `cp-activity` as a portal page |
| `client-portal/includes/menu.php` | Admin menu/submenu capability map converted to the `cp_*` capabilities; top-level menu gated on `cp_access_portal`; new Activity Logs destination |
| `client-portal/templates/sidebar.php` | Sidebar links driven by `cp_*` capabilities; Activity Logs entry added |
| `client-portal/includes/dashboard.php` | Portal-capability gate; Author data scoped to own posts; Manager/Editor get the publication overview |
| `client-portal/templates/dashboard.php` | Author stat cards limited to own article numbers; "View all" uses `cp_view_articles` |
| `client-portal/includes/articles.php` | List page gated on `cp_view_articles`; Manager query returns all records without author scoping; status always forced to draft when the account cannot publish; view-only flags passed to the template |
| `client-portal/templates/articles.php` | Create button hidden without `edit_posts`; Manager read-only messaging; published-only status handling separated from read-only |
| `client-portal/includes/analytics.php` | Page requires `cp_view_analytics` |
| `client-portal/includes/analytics-google.php` | Google Analytics/Search Console AJAX requires `cp_view_analytics` |
| `client-portal/includes/categories.php` | Three category handlers require `cp_manage_article_categories` |
| `client-portal/templates/categories.php` | Menu Editor (View Menu button + modal) removed for accounts without `cp_manage_navigation` |
| `client-portal/includes/nav-menu.php` | Navigation save AJAX requires `cp_manage_navigation` |
| `client-portal/includes/pages.php` | `cp_can_manage_pages()` now checks `cp_manage_pages` instead of `manage_options` |
| `client-portal/includes/settings.php` | Settings requires `cp_manage_portal_settings`; new `cp_activity_logs_page()` on `cp_view_activity_logs`; shared renderer; obsolete "Author publishing" control removed; settings sanitize hardened |
| `client-portal/templates/settings.php` | Tabs render per capability; log form/pagination follow the hosting portal screen |
| `client-portal/includes/users.php` | Users page requires `cp_manage_accounts`; new `cp_can_manage_account()` / `cp_can_delete_account()` target policy used by save/edit/delete |
| `client-portal/templates/users.php` | Add/Edit/Delete controls use the same portal target policy |

No WordPress core, theme, frontend, login-rate-limit, article-renderer, page-builder, page-seed, or navigation-rendering file was modified.

---

## E. Endpoint security audit

Every entry point below validates a nonce (where the action is a mutation), a server-side capability, and — for article/account targets — an object-level ownership/target check. Nonce checks are pre-existing and unchanged; the "was" column shows the Phase 1 authorization, the "now" column the Phase 2 authorization.

### Portal screens (page callbacks)

| Screen | Was | Now | Nonce |
|---|---|---|---|
| `cp-dashboard` | `read` | `cp_access_portal` | n/a (read) |
| `cp-articles` | `edit_posts` | `cp_view_articles` (+ read-only when no `edit_posts`) | n/a (read) |
| `cp-article-create`, `cp-article-edit` | `edit_posts` | `edit_posts` + `edit_post` for the target | save form |
| `cp-categories` | `manage_categories` | `cp_manage_article_categories` | edit/delete |
| `cp-pages`, `cp-page-create`, `cp-page-edit` | `manage_options` | `cp_manage_pages` | save/trash/move |
| `cp-users` | `list_users` | `cp_manage_accounts` | save/edit/delete |
| `cp-analytics` | `read` | `cp_view_analytics` | n/a (read) |
| `cp-activity` (new) | — | `cp_view_activity_logs` | n/a (read) |
| `cp-settings` | `manage_options` | `cp_manage_portal_settings` (activity tab additionally `cp_view_activity_logs`) | options.php + settings nonce |

### Mutations and AJAX

| Endpoint | Operation | Required capability | Object check | Nonce |
|---|---|---|---|---|
| `admin_init` → `cp_process_article_admin_actions` (save) | create/update article | `edit_posts` + `edit_post` | target post type author | `cp_article_builder_nonce` |
| `cp-articles` `action=delete` | permanent article delete | `delete_post` | post-level | `cp_delete_article_{id}` |
| `admin_post_cp_publish_article` | draft → publish | `edit_post` + `cp_can_publish_directly()` | post-level | `cp_publish_article_{id}` |
| `admin_init` → category save | create/update category | `cp_manage_article_categories` | term | `cp_save_category` |
| `cp-categories` edit/delete | edit/delete category | `cp_manage_article_categories` | term + article-relationship guard | `cp_{action}_category_{id}` |
| `admin_init` → page save | create/update managed Page | `cp_manage_pages` | Page + Home protection | `cp_save_page` |
| `cp-pages` `action=delete` | trash Page | `cp_manage_pages` | Home/About parent protected | `cp_delete_page_{id}` |
| `cp-pages` `move_about_nav` | reorder About pages | `cp_manage_pages` | eligible managed Pages | `cp_move_about_nav_{id}` |
| `wp_ajax_cp_save_about_nav_order` | reorder About nav | `cp_manage_pages` | eligible managed Pages | `cp_save_about_nav_order` |
| `wp_ajax_cp_save_nav_menu` | header/footer order + typography | `cp_manage_navigation` | active categories | `cp_save_nav_menu` |
| `wp_ajax_cp_analytics_google_data` | GA/GSC report data | `cp_view_analytics` | n/a | `cp_analytics_google_data` |
| `wp_ajax_cp_search_homepage_feature_articles` | search published articles | `cp_can_manage_homepage_feature()` | published Enterprise articles | `cp_homepage_feature_picker` |
| `wp_ajax_cp_set/clear_homepage_featured_article` | set/clear homepage feature | `cp_can_manage_homepage_feature()` | published Enterprise articles | `cp_homepage_feature_picker` |
| `admin_post_cp_set/clear_homepage_featured_article` | set/clear homepage feature | `cp_can_manage_homepage_feature()` | published Enterprise articles | `cp_homepage_feature_nonce` |
| `admin_init` → user save | create/update account | `cp_manage_accounts` + `cp_can_assign_role()` | `cp_can_manage_account()` target policy | `cp_user_nonce` |
| `cp-users` edit/delete | edit/delete account | `cp_manage_accounts` | `cp_can_manage_account()` / `cp_can_delete_account()` | `cp_{action}_user_{id}` |
| `options.php` → `cp_sanitize_settings` | write portal settings | `cp_manage_portal_settings` (inside the sanitizer too) | n/a | options.php `settings_fields()` |

`cp_can_manage_homepage_feature()` still requires `publish_posts` + `edit_others_posts` and the administrator/editor role pair, so Manager, Author, and non-editor accounts are denied both the controls and the endpoints.

---

## F. Article permission verification

### Manager — read-only

* `cp_articles_page()` requires `cp_view_articles`; Manager holds it and does not hold `edit_posts`.
* `cp_article_library_query_args()` no longer scopes the list to the current author for Manager, so it sees every article record; the template renders `Create Article`, Edit, Publish, and Delete only when `cp_can_edit_articles()` / `current_user_can('edit_post'|'delete_post')` allow it, all of which are false for Manager.
* `cp_render_article_builder_page()` and `cp_save_article_builder_post()` both require native `edit_posts`, so a direct URL or crafted POST is refused with a 403.
* `cp_handle_article_publish()`, article delete, and the homepage-feature handlers are all capability-gated independently of the UI.

### Editor — full editorial access

Editor keeps `edit_posts`, `publish_posts`, `edit_others_posts`, `edit_published_posts`, so it can create, edit others' articles, and publish. Its portal additions are analytics and category management. It is denied users, navigation, pages, activity logs, and settings.

### Author — ownership scoped

* Library is forced to `post_status = publish` for the aggregate catalogue (existing behaviour), so no other author's drafts or private posts are exposed.
* Dashboard counts and recent articles are scoped by `author => current user ID`; site-wide account and category totals are not computed or rendered.
* `cp_render_article_builder_page()` requires `edit_post` on the target post. WordPress resolves that meta capability from `edit_posts` + ownership + `edit_published_posts`; Author lacks `edit_published_posts`, so both other authors' posts and its own published posts are refused.
* On save, `cp_save_article_builder_post()` now forces `post_status = draft` for **any** account without `cp_can_publish_directly()`. A crafted `status=publish|future|private` cannot bypass it (and `future` was never a permitted input).
* `cp_resolve_article_author_selection()` keeps the existing author for accounts that cannot reassign authorship, so Author cannot take over another author's byline.
* Analytics and its Google data AJAX are denied by capability.

---

## G. Test results

### Passed (static)

* **PHP syntax** — `php -l` (PHP 8.3.37 CLI on the live server, files piped over SSH stdin; nothing written to the server) on all 17 changed files: no syntax errors.
* **`git diff --check`** — exit 0.
* **Duplicate definitions** — no new duplicate function names. The only duplicates found are the pre-existing dead definitions in `includes/login.php` (`cp_activate_plugin`, `cp_deactivate_plugin`, `cp_register_login_query_var`), a file `client-portal.php` never requires.
* **Capability presence** — all nine Phase 1 capability strings are present and used across the portal; no alternate spelling introduced.
* **No duplicate role registration** — no `add_role()` call was added in Phase 2; only Phase 1's guarded install remains.

### Passed (executable harness, in-memory stubs, no WordPress/DB/filesystem)

**Role/authorization harness — 68 assertions, 0 failures:**

* Owner: portal access, settings, article edit/publish, page management, Administrator-account management, cannot edit the protected Owner, can assign Administrator/Manager/Editor.
* Manager: portal access; view articles but not edit; library view-only but not published-only; cannot publish; can manage accounts, analytics, activity logs, categories, navigation, pages; denied settings, homepage feature, `manage_options`, `edit_posts`; may edit Editor/Author targets; may not edit Administrator, other Manager, own account, or the Owner; cannot delete self but may delete an Author; may assign Editor/Author but not Administrator/Manager.
* Editor: portal access, article edit/publish, analytics, categories; denied accounts, navigation, pages, activity logs, settings; no role choices.
* Author: portal access, own articles, article editing (draft workflow), published-only library; denied publish, analytics, accounts, categories, navigation, pages, activity logs, settings, homepage feature, role choices, account targets; dashboard scoped to own 2 articles / 1 draft with zero account and category totals.
* Non-Owner Administrator: no portal access, no portal page management, no portal settings, not the protected Owner.
* Site-wide dashboard still reports all 5 fixture articles (scoping is not global).

**Routing harness — 6 assertions, 0 failures:** the Owner is not portal-only (keeps wp-admin); Manager/Editor/Author are portal-only; `cp-activity` and `cp-settings` are registered portal pages.

### Not run

* A real WordPress request cycle, real login/session tests, and browser verification. No local WordPress runtime exists and deployment is out of scope, so **no login, browser, or live admin behaviour is claimed as verified**.
* Real `wp_update_post`/`wp_insert_post` permission interaction (the harness exercised the authorization decisions, not WordPress's write path).

### Requires staging verification

1. Manager sign-in: sidebar shows Dashboard/Articles/Categories/Users/Analytics/Activity Logs only; Articles lists all records with no action buttons; `/wp-admin/` redirects to the portal.
2. Manager Users screen lists accounts but offers no Edit/Delete on Administrator/Manager/Owner rows.
3. Editor: Settings, Activity Logs, Users, Pages, and the Menu Editor are absent and their URLs return 403.
4. Author: Analytics URL and the `cp_analytics_google_data` AJAX return 403; own draft save stays a draft even with a tampered `status` field.
5. Owner: every portal screen and full wp-admin still work; Settings Preferences tab still saves.
6. `allow_authors_publish` toggle no longer appears; an existing stored `1` neither breaks nor enables publishing.

---

## H. Remaining issues and deferred work

1. **`allow_authors_publish` is deprecated, not deleted.** The control is gone and `cp_can_publish_directly()` ignores the value, but the stored option is preserved (per the "preserve stored data" requirement) and still appears in the activity-log change labels. A future release may migrate it away.
2. **Non-Owner Administrator accounts have no portal access** (pre-existing email-based portal-only policy). This is consistent with "Administrator = protected Owner", but it is a real behavioural fact that should be confirmed against production accounts before release.
3. **Manager may delete Editor/Author accounts.** Deletion already existed; the brief says not to add account deletion, so it was retained and narrowed to non-privileged targets. If the product intent is that Manager can create/edit but never delete, `cp_can_delete_account()` should simply return false for non-Owner actors.
4. **Manager keeps native `upload_files`** for Page Builder/Media Library (Phase 1 decision). It grants no administration capability.
5. **Manager sees draft/private article metadata** (title, status, author, date) in the list. This is the intended read-only review access; it does not expose article bodies or editor screens.
6. **WordPress admin restriction remains email-based** (`cp_is_portal_only_user()`), not capability-based, and `options.php` / `async-upload.php` remain reachable endpoints. Both retain their own WordPress capability checks; settings writes are additionally guarded inside `cp_sanitize_settings()`.
7. **Version left at 3.9.9.** No version bump, ZIP rebuild, changelog update, push, or deployment was performed, per the final git rules.
8. **No runtime verification** — see G.

---

## I. Manual test guide

Preparation: have one account per role (Owner, Manager, Editor, Author). Manager/Editor/Author accounts must not use the Owner email.

**Owner**
1. Sign in → WordPress admin available; open the portal from the admin menu.
2. Visit Dashboard, Articles, Categories, Pages, Users, Analytics, Activity Logs, Settings — all load.
3. Settings → Preferences → change "Items per page", save, confirm success.
4. Users → edit an Editor; Users → create an Author.
5. Confirm Settings no longer lists "Allow authors to publish directly".

**Manager**
1. Sign in → land in the portal; `/wp-admin/` redirects to Dashboard.
2. Sidebar shows Dashboard, Articles, Categories, Users, Analytics, Activity Logs — no Settings, no Pages link in the sidebar.
3. Open Articles: all article records and statuses visible; no Create button, no Edit/Publish/Delete actions.
4. Open an article editor URL directly (`admin.php?page=cp-article-edit&id=<id>`) → "You do not have permission…" (403).
5. Open Analytics → data loads; open Activity Logs → logs load.
6. Open `admin.php?page=cp-settings` → 403.
7. Users: Edit/Delete visible only on Editor/Author rows; none on your own row, other Manager rows, Administrator rows, or the Owner.
8. Attempt to submit a user form with `role=administrator` → "You cannot assign the selected role."

**Editor**
1. Sign in → portal only.
2. Create an article, save as draft, then publish it from the list.
3. Edit another author's draft.
4. Categories: create/edit a category; confirm the "View Menu" button and Menu Editor are absent.
5. `admin.php?page=cp-settings`, `page=cp-activity`, `page=cp-users`, `page=cp-pages` → 403.
6. Analytics loads.

**Author**
1. Sign in → portal only; Dashboard shows only your own article/draft numbers (no Users/Categories cards).
2. Create an article, save → success notice, but the item remains a draft.
3. Re-open the draft and edit it → allowed.
4. Try to open another author's article editor URL and your own **published** article editor URL → 403.
5. Open a published article's id with a tampered `status=publish` POST → saved content remains a draft.
6. `admin.php?page=cp-analytics` → 403; trigger the analytics AJAX directly → 403 JSON error.
7. Categories, Users, Pages, Activity Logs, Settings → absent from the menu and 403 by URL.
