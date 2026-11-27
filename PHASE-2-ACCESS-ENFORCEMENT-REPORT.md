# PHASE 2 — ACCESS ENFORCEMENT REPORT

Plugin: `client-portal` (Enterprise1979 Publisher Portal)
Repository: `TheEXpediater/publisher_site`
Baseline: Release 3.9.9 (unchanged)

> **Phase 2.1 correction applied.** Section J corrects the Phase 2 Author
> Article Library scoping (Authors were limited to published articles only),
> and supersedes the Author library statements in sections D, F, G, H, and I
> where they conflict.

---

## A. Git information

| Item | Value |
|---|---|
| Starting Phase 1 branch | `feature/phase-1-role-foundation` |
| Phase 1 implementation commit | `94f4141` |
| Phase 1 report commit | `dee4689` |
| Phase 2 working branch | `feature/phase-2-access-enforcement` (created from `feature/phase-1-role-foundation`) |
| Final implementation commit | `e03dc1c` — Enforce role-based access across the Publisher Portal |
| Phase 2.1 implementation commit | `1720d41` — Show Authors their own drafts in the Article Library |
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
| `client-portal/includes/helpers.php` | Role-scoped `cp_article_counts()` / `cp_dashboard_statistics()`; new `cp_can_edit_articles()`, `cp_article_library_is_view_only()`, `cp_article_library_is_author_scoped()`, `cp_author_article_library_statuses()`, `cp_can_edit_article_record()`, `cp_require_article_edit_permission()`, `cp_resolve_article_save_status()`; `cp_can_publish_directly()` no longer reads the deprecated setting; registered `cp-activity` as a portal page |
| `client-portal/includes/menu.php` | Admin menu/submenu capability map converted to the `cp_*` capabilities; top-level menu gated on `cp_access_portal`; new Activity Logs destination |
| `client-portal/templates/sidebar.php` | Sidebar links driven by `cp_*` capabilities; Activity Logs entry added |
| `client-portal/includes/dashboard.php` | Portal-capability gate; Author data scoped to own posts; Manager/Editor get the publication overview |
| `client-portal/templates/dashboard.php` | Author stat cards limited to own article numbers; "View all" uses `cp_view_articles` |
| `client-portal/includes/articles.php` | List page gated on `cp_view_articles`; Manager query returns all records without author scoping; Author query scoped by author ID across own published + draft + pending; article edit/save require the object-level record check; status always forced to draft when the account cannot publish; view-only and author-scoped flags passed to the template |
| `client-portal/templates/articles.php` | Create button hidden without `edit_posts`; Manager read-only messaging; Author library copy, own-articles status filter, and Edit/Publish actions driven by the record-level permissions |
| `client-portal/templates/article-builder.php` | Status control offers only the statuses the account may actually store (Draft only for Author; Draft/Published/Private for Editor and Owner) |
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

### Author — ownership scoped (corrected in Phase 2.1, see section J)

* The library is scoped by `author => current user ID` and returns that account's own published, draft, and pending articles. Another account's drafts and private posts are never returned, and the Author cannot widen the status filter beyond those three statuses.
* Dashboard counts and recent articles are scoped by `author => current user ID`; site-wide account and category totals are not computed or rendered.
* `cp_render_article_builder_page()` and `cp_save_article_builder_post()` require `cp_can_edit_article_record()`. WordPress resolves `edit_post` from `edit_posts` + ownership + `edit_published_posts`; Author lacks `edit_published_posts`, so both other authors' posts and its own published posts are refused, and the explicit status check restricts Author editing to `draft`/`pending`.
* On save, `cp_resolve_article_save_status()` forces `post_status = draft` for **any** account without `cp_can_publish_directly()`. A crafted `status=publish|future|private` cannot bypass it (and `future` was never a permitted input).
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

**Phase 2.1 Article Library harness — 42 assertions, 0 failures** (details and fixture in section J).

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
9. **Phase 2.1 correction** — the Author library now lists own drafts; see section J for the changed behaviour, the test results, and what is still unverified.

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
3. The Articles table lists that draft together with your own published articles, and only your own; the status filter offers All your articles / Draft / Published.
4. Re-open the draft from its Edit action and edit it → allowed; save → still a draft.
5. Try to open another author's article editor URL and your own **published** article editor URL → 403.
6. Open your own draft and submit a tampered `status=publish` (or `future`) POST → the saved status remains draft.
7. `admin.php?page=cp-analytics` → 403; trigger the analytics AJAX directly → 403 JSON error.
8. Categories, Users, Pages, Activity Logs, Settings → absent from the menu and 403 by URL.

---

## J. Phase 2.1 correction — Author Article Library access

### J.1 What was wrong

Phase 2 scoped the Author Article Library to published articles only, in two places:

* `cp_article_list_filters()` overwrote the Author's status filter with `publish`.
* `cp_article_library_query_args()` replaced the Author `post_status` with `['publish']`.

The template mirrored this with a disabled "Published" filter and a hidden `status=publish` field (`$article_library_published_only`). Authors could therefore never see or reopen their own drafts, which contradicted the agreed policy.

### J.2 What changed (4 files, smallest possible change)

| File | Change |
|---|---|
| `client-portal/includes/helpers.php` | Replaced `cp_article_library_is_published_only()` with `cp_article_library_is_author_scoped()`; added `cp_author_article_library_statuses()` (`publish`, `draft`, `pending`), `cp_can_edit_article_record()` (object-level: `edit_post` + Author restricted to `draft`/`pending`), `cp_require_article_edit_permission()` (403 via `wp_die`), and `cp_resolve_article_save_status()` (status forcing extracted from the save path so the rule is directly testable) |
| `client-portal/includes/articles.php` | Author filter no longer forced to `publish` (unsupported statuses are dropped instead); author query scoped by `author => get_current_user_id()` with own published + draft + pending; both the edit screen and the save handler now use `cp_require_article_edit_permission()`; save status resolved by `cp_resolve_article_save_status()`; template flag renamed to `article_library_author_scoped` |
| `client-portal/templates/articles.php` | Author copy now describes the own-articles workspace; Author status filter is a real All / Draft / Published select instead of a disabled Published field; Edit uses the record-level check; Publish is additionally gated on `cp_can_publish_directly()` so Author never sees a publish control |
| `client-portal/templates/article-builder.php` | Private status option is only rendered for accounts that can actually store it (Author sees Draft only) |

Nothing else was touched: no Article Builder rewrite, no dashboard query change, no Manager/Editor/Owner policy change, no version bump, no ZIP, no push, no deployment.

### J.3 Resulting behaviour

| Requirement | Implementation |
|---|---|
| Author list scoped to own user ID | `$query_args['author'] = get_current_user_id()` |
| Own published + own drafts visible | `cp_author_article_library_statuses()` = `publish`, `draft`, `pending` (pending included because the portal's draft workflow can surface it; the portal itself never creates it) |
| Never another account's private/unpublished posts | Author ID scoping is combined with a status allowlist; `private` is not in the Author allowlist and a crafted `status=private` filter is dropped |
| Edit own drafts only | `cp_can_edit_article_record()`: `edit_post` (Author lacks `edit_others_posts` and `edit_published_posts`) plus explicit `draft`/`pending` status check |
| No editing of own published articles | Meta cap `edit_post` fails for Author on published posts, and the status check fails even if the capability set were widened |
| No publish/schedule | `cp_resolve_article_save_status()` returns `draft` for any account without `cp_can_publish_directly()`; `cp_sanitize_status()` maps `future` to `draft`. The list Publish action and `cp_handle_article_publish()` remain capability-gated |
| No ownership change | Existing `cp_resolve_article_author_selection()` keeps the current owner for accounts that cannot assign authors; unchanged |
| Direct URL / AJAX bypass blocked | Both the edit screen and the save handler call `cp_require_article_edit_permission()` server-side before any data is read or written |
| Manager unchanged | Manager still has no `edit_posts`, so the library stays view-only and every record-level check returns false |
| Editor / Owner unchanged | Both keep `edit_posts`/`publish_posts`/`edit_others_posts`; the record check returns true and publish status is preserved |

### J.4 Tests actually run

**Static:**

* `php -l` (PHP 8.3 CLI over SSH, files piped on stdin, nothing written to the server) on all four changed files: no syntax errors.
* `git diff --check`: exit 0.
* Diff review: only the four files above; the untracked `wallpaper-newsletter.jpg` is untouched.

**Executable harness (42 assertions, 0 failures).** In-memory stubs for `WP_User`, `WP_Post`, `WP_Query`, `WP_Error` plus WordPress functions; the real `includes/helpers.php` and `includes/articles.php` were concatenated after the stubs and the assertions appended, then run with the server's PHP CLI. The `WP_Query` stub applies the generated query args to a fixture set so the list result itself is asserted, and `current_user_can('edit_post')` is stubbed to emulate WordPress `map_meta_cap` for the Phase 1 capability set.

Fixture: `101` Author A draft, `102` Author A published, `105` Author A pending, `103` Author B draft, `104` Author B private, `106` Author B draft.

| # | Assertion | Result |
|---|---|---|
| 1 | Author A sees own draft (101), published (102) and pending (105) | pass |
| 2 | Author A sees only those three — no 103, 104, 106 | pass |
| 3 | Author query carries `author = 1` and statuses `publish/draft/pending` | pass |
| 4 | Author A can edit own draft (101) and own pending article (105) | pass |
| 5 | Author A cannot edit own published article (102) | pass |
| 6 | Author A cannot edit Author B draft (103) | pass |
| 7 | Direct editor URL for Author B draft raises the 403 path | pass |
| 8 | Submitted `publish`, `future`, `private` are all stored as `draft`; `draft` stays `draft` | pass |
| 9 | Author `status=private` filter is dropped; `status=draft` filter is kept | pass |
| 10 | Author draft filter returns only 101; published filter returns only 102 | pass |
| 11 | Manager: library view-only, `cp_can_edit_articles()` false, no record editable, direct editor URL refused, query not author-scoped, sees all records | pass |
| 12 | Editor: not view-only, not author-scoped, can edit another account's published article and draft, publish preserved, `future` falls back to `draft`, sees all records | pass |
| 13 | Owner (administrator): not view-only, can edit published articles, publish preserved, sees all records | pass |

### J.5 Still not verified

* No real WordPress request cycle, session, or browser test was run (no local WordPress runtime, deployment out of scope). The list behaviour was asserted against the generated query args in the harness, not against a live database.
* WordPress's own `wp_update_post` write path was not executed; the harness verified the authorization decisions that guard it.
* Staging checks to run before release: sign in as an Author, confirm the draft appears in the table, edit and save it, confirm another author's draft ID and a published ID both return 403, and confirm a tampered `status=publish` POST leaves the article as a draft.

## K. Phase 2.2 — Author Article Library screenshot diagnosis

No PHP, template, JavaScript, or CSS change was made in this phase. The screenshot is explained entirely by a **deployment mismatch**, not by a defect in commit `1720d41`.

### K.1 Root cause

The screenshot was produced by **Hostinger production**, not by this working branch. The live `client-portal` plugin is still the pre-Phase-1 build (version 3.9.9, commit `cb974c3` baseline). It therefore contains none of the Phase 1, Phase 2, or Phase 2.1 work, and it renders exactly the interface in the screenshot.

The "published catalogue / view-only" description and the locked Published filter are the **pre-existing 3.9.9 behaviour**, not leftover state from a failing fix.

### K.2 Evidence that production is stale

Live plugin: `3.9.9`, status `active`, at `~/domains/theenterprise1979.news/public_html/wp-content/plugins/client-portal`.

`templates/articles.php`, `includes/articles.php` and `includes/helpers.php` were downloaded from the live plugin and compared (CRLF-insensitive) against `git show cb974c3:…`. Result: **0 differing lines in all three files**. Production is byte-for-byte the `cb974c3` baseline.

Phase 2 / 2.1 markers present on the live plugin: **none**.

| Symbol | Local branch | Live plugin |
|---|---|---|
| `cp_article_library_is_author_scoped()` | present | absent |
| `cp_author_article_library_statuses()` | present | absent |
| `cp_can_edit_article_record()` | present | absent |
| `cp_require_article_edit_permission()` | present | absent |
| `cp_resolve_article_save_status()` | present | absent |
| `cp_article_library_is_view_only()` | present (Manager only) | absent |
| `cp_can_edit_articles()` | present | absent |

The live code that produced the screenshot:

```php
// includes/articles.php (live, 3.9.9)
function cp_article_list_filters()
{
    // Authors use the Article Library as a read-only catalogue of published stories.
    $status = cp_is_author_portal_user()
        ? 'publish'
        : cp_sanitize_status(cp_get_value('status'), '');
    ...
}
```

```php
// includes/articles.php (live, 3.9.9)
if (cp_is_author_portal_user()) {
    // Show the complete published library to Authors without exposing drafts/private stories.
    $query_args['post_status'] = ['publish'];   // no author scoping
}
```

```php
// templates/articles.php (live, 3.9.9)
<input type="hidden" name="status" value="publish">
<select class="form-select" id="cp-status-filter" disabled><option>Published</option></select>
...
<p><?php echo esc_html($article_library_view_only ? __('Browse the published Article Library. Article actions are view-only for Author accounts.') : ...); ?></p>
```

Those three lines account for every symptom reported: the exact description text, the locked Published filter, the global catalogue, and the absence of the author's own draft.

### K.3 Production data corroborates the screenshot

Read-only WP-CLI counts on production:

| Record set | Count |
|---|---|
| Published posts | 36 |
| Distinct authors of those 36 | 5 |
| Total drafts | 2 |
| Drafts owned by user 3 (the only `author`-role account) | 1 |
| Published posts owned by user 3 | 1 |

36 published posts from 5 different authors is exactly the "Article Library: 36 articles, records belonging to multiple different authors" in the screenshot.

### K.4 Author role detection

Production has exactly one account holding the `author` role (`ID 3`), with `roles = ["author"]` only — no secondary role, so the higher-editorial-role exclusion in `cp_is_author_portal_user()` does not apply and multi-role misdetection is ruled out. Under the Phase 2.1 code this account resolves to Author-scoped: it would see **2** articles (its own 1 draft + 1 published), not 36.

### K.5 The old Published default is not a cache problem

Because the updated files are not present on the server at all, PHP OPcache, object cache, Hostinger page cache, and browser cache are not implicated. There is nothing newer to cache. No cache was cleared and no production configuration was touched.

### K.6 Local branch behaviour (static verification)

Verified by reading the working-branch source:

| Requirement | Local implementation | Result |
|---|---|---|
| Default filter is All My Articles | author select first option value `""`, label "All your articles"; no hidden `status` input | pass |
| Filter options are All / Draft / Published | author-scoped select renders exactly those three | pass |
| Default is not `status=publish` | `cp_article_list_filters()` only sanitizes the requested status and drops unsupported values | pass |
| Author query scoped by user ID | `$query_args['author'] = get_current_user_id()` set unconditionally in the author-scoped branch | pass |
| Default statuses include own drafts | `post_status` defaults to `cp_author_article_library_statuses()` = `publish`, `draft`, `pending` | pass |
| Other authors' drafts cannot leak | `author` is taken from the session, never from the request; no request parameter can override it | pass |
| Search/category filters keep ownership | `author` is applied after `s`/`cat` are set | pass |
| Edit only own drafts | `cp_can_edit_article_record()` = `current_user_can('edit_post', $id)` + status in `draft`/`pending` | pass |
| Published own article is read-only | status check denies non-draft/pending | pass |
| Publish/Schedule hidden for Author | `$can_publish_article = cp_can_publish_directly()` → false for Author | pass |
| Direct-URL save refused | `cp_require_article_edit_permission()` in the edit page and the save handler | pass |
| Count reflects permitted records only | `article_total` comes from the scoped `WP_Query` | pass |

### K.7 Tests actually run in this phase

| Check | Result |
|---|---|
| `git status` / branch confirmation | clean apart from the pre-existing untracked `wallpaper-newsletter.jpg`; branch `feature/phase-2-access-enforcement` |
| `git cat-file -t 1720d41` | `commit` — present in the working branch |
| Live plugin version/status | `3.9.9`, `active` |
| Live-vs-`cb974c3` diff of the three article files | 0 differing lines (stale deployment proven) |
| `php -l` on `templates/articles.php`, `includes/articles.php`, `includes/helpers.php`, `templates/article-builder.php` (server PHP CLI) | no syntax errors |
| `git diff --check` | exit 0 |

Not run, and not claimable: any browser or live-WordPress render of the corrected Author library, because the corrected code is not installed anywhere that has a WordPress runtime.

### K.8 Remaining staging tests

After the branch is released and deployed, on a staging or production install carrying `1720d41`:

1. Sign in as the `author`-role account and confirm the page reads "Your own articles only…" and shows **2** articles (1 draft, 1 published), not 36.
2. Confirm the Status dropdown is enabled, defaults to "All your articles", and offers Draft and Published.
3. Select Draft → only the author's draft; select Published → only the author's published article.
4. Rename/append `&author=<other id>` and `&status=publish` to the URL and confirm the result set does not change ownership.
5. Open the author's draft via Edit and save it; confirm it stays a draft.
6. Attempt the published article's edit URL and another author's draft ID; both must return 403.
7. Repeat in reverse with a second author account.
8. Confirm an Editor still sees all 36 records with edit controls.

### K.9 Branch and commits

Branch: `feature/phase-2-access-enforcement`. Code commits unchanged: `94f4141`, `dee4689`, `e03dc1c`, `a24879c`, `1720d41`; report commits `a24879c` and `1008385`. This phase adds only documentation — no history was reset or rewritten.

### K.10 Production and backup safety

* Production files: not modified; only read (`cat`, `grep`, `md5sum`, `wp plugin get`, `wp post list --format=count`, `wp user list`).
* Production database: no users, roles, posts, or options changed.
* Protected Owner account: untouched.
* `main` and `origin/main`: still `cb974c3`.
* Backup branch `backup/hostinger-live-client-portal-3.9.9-20261127-2153`: still `53c3fcb`, untouched.
* Nothing pushed, nothing deployed.

### K.11 Observation for the next change (not applied)

`cp_author_article_library_statuses()` includes `pending`, but `pending` is produced nowhere in the plugin — no code path stores it and `cp_resolve_article_save_status()` forces `draft` for Authors. The dropdown already matches the required All / Draft / Published set. Trimming `pending` from the list would make the code match Section 5 of the brief exactly; it is left in place here because this phase was scoped to diagnosis and no behaviour depends on it.

