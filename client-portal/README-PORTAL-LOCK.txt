Enterprise1979 Publisher Portal 3.14.1

WordPress owner account
enterpriseenteng@gmail.com

Access rules
1. enterpriseenteng@gmail.com is the only account allowed to see the native WordPress admin interface.
2. Every other logged-in account stays inside the custom Publisher Portal, including other administrator accounts.
3. Portal-only accounts are redirected away from direct WordPress admin URLs.
4. Portal-only accounts see a full-screen custom shell with no WordPress sidebar, toolbar, footer, notices, Screen Options, or Help panel.
5. Portal-only accounts are redirected to the Publisher Portal after login.
6. The front-end WordPress toolbar is hidden for portal-only accounts.
7. The owner account keeps normal WordPress access for plugins, themes, updates, settings, and maintenance.

Installation
1. Back up the current plugin and database.
2. In Plugins, upload this ZIP and replace the existing client-portal folder when prompted.
3. Activate the plugin if WordPress deactivates it during replacement.
4. Sign out and test with a portal account in a private browser window.
5. Sign in as enterpriseenteng@gmail.com and confirm the normal WordPress admin remains visible.

Changing the WordPress owner account
Add this before the WordPress stop-editing line in wp-config.php:

define('CP_WORDPRESS_ACCESS_EMAIL', 'owner@example.com');

The constant overrides the built-in default email.


Version 3.6.2 landing-page card refinement
1. Removes the repeated category badge inside landing-page section cards.
2. Keeps the outer card size, border, padding, grid, and section spacing unchanged.
3. Enlarges card images with a stable 5:4 frame and proportional cropping.
4. Rebalances headline, metadata, excerpt, and Read More spacing.
5. Applies these changes only to category cards on the site landing page.
6. Existing shortcodes remain compatible and do not need replacement.

Version 3.6.3 landing-page refinement:
- Keeps featured story copy and Read More within the featured image height on desktop/tablet.
- Clamps long featured and card text with an ellipsis.
- Equalizes landing-page section card widths and heights.
- Keeps landing images cropped proportionally with object-fit: cover.
- No shortcode changes are required.

Version 3.6.4 featured-image refinement:
- Enlarges the landing-page featured image on wide desktop screens.
- Uses one consistent maximum frame of 380 by 285 pixels with a 4:3 ratio.
- Crops mixed source-image sizes proportionally through object-fit: cover.
- Keeps the featured text and Read More aligned within the same image height.
- Leaves landing cards, archives, article pages, portal screens, and shortcodes unchanged.


Version 3.6.5 landing-page excerpt refinement:
- Lets featured and category-card excerpts use the available copy height before showing an ellipsis.
- Keeps Read More inside the existing image-height boundary.
- Uses longer source excerpts only on the landing page.
- Leaves card sizes, image proportions, archives, article pages, portal screens, and shortcode syntax unchanged.


Version 3.6.6 landing-page responsive refinement:
- Stacks the featured image and article copy cleanly on narrow screens.
- Moves About Us below the featured story on tablet-sized screens.
- Removes fixed landing-card heights on smaller screens and preserves proportional 5:4 images.
- Keeps card titles, metadata, excerpts, and Read More within responsive card bounds.
- Replaces WordPress bracketed excerpt endings with plain three dots on landing-page featured and card excerpts.
- Leaves archive pages, single articles, portal screens, and shortcode syntax unchanged.

Version 3.7.0 article-builder refinement:
- Removed Table from the standalone Content Block menu. Existing table blocks remain supported for backward compatibility.
- Added a Google Docs-style table grid picker to the Paragraph toolbar.
- Replaced the Format dropdown with Font and Font Size controls.
- Added a clean white-page editing state with block controls shown on hover or focus.
- Added safe frontend support for paragraph fonts, font sizes, and inline tables.


Version 3.8.0 administration refinement:
- Adds a desktop collapse control for the custom portal sidebar. The compact state shows navigation icons and stays saved in the browser.
- Keeps the existing mobile slide-out navigation behavior.
- Replaces the Author Publishing switch with a clean, accessible toggle and expands the Preferences panel across the available content row.
- Adds an administrator-only Activity Logs tab under Settings.
- Records successful logins, logouts, article changes, category changes, user changes, settings changes, and homepage-feature changes.
- Adds date-range and action filters, pagination, and a details modal with the affected item and recorded changes.
- Creates the activity-log database table automatically during activation or the first request after an update.


Version 3.8.1 category and administration refinement:
- Keeps category archive article copy within the same height as its proportional 4:3 image on desktop.
- Clamps long category titles and excerpts while anchoring Read More inside the image-height boundary.
- Preserves natural stacked content flow on tablets and phones.
- Reduces the sidebar collapse control visibility until the sidebar or control is hovered or focused.
- Shows 10 activity-log records per page with the existing portal-style pagination.
- Does not require shortcode changes.


Version 3.8.2 published image ratio standardization:
- Renders published article, card, featured, category, related-story, other-story, and search images in an exact 1:1 square frame.
- Uses proportional center cropping with object-fit: cover.
- Applies the square ratio to the single-article hero and article-body image blocks.
- Leaves original Media Library files unchanged.
- Leaves portal administration, article data, queries, text, and non-image functions unchanged.


Version 3.8.3 single-article image sizing refinement:
- Reduces only the single-article featured/hero image to a maximum 700 x 700 px square on desktop.
- Keeps the single-article hero responsive and square on tablets and phones.
- Changes Related Stories thumbnails to the same compact square size used by standard article cards: 78 x 78 px, and 70 x 70 px on narrow phones.
- Leaves homepage, archive, category, search, other-story, article-body, portal administration, publishing logic, queries, and Media Library files unchanged.


Version 3.8.4 single-article Related Stories refinement:
- Moves Related Stories closer to the single-article hero by matching the main grid column to the 700 px hero width.
- Keeps the existing square Related Stories thumbnails unchanged.
- Limits Related Stories headlines to two lines with an ellipsis so text stays within the thumbnail row height.
- Keeps Related Stories copy constrained to the thumbnail height on desktop and phones.
- Leaves homepage cards, category archives, search results, other stories, article-body images, publishing logic, queries, and Media Library files unchanged.


Version 3.8.5 single-article alignment refinement:
- Shifts only the single-article breadcrumb, title/meta header, and article/Related Stories grid slightly to the right on desktop while retaining a clearly left-aligned editorial layout.
- Forces Related Stories thumbnails and their category/title copy to align from the top edge of each row, including rows with short titles.
- Preserves the existing two-line Related Stories title ellipsis and square thumbnail sizing.
- Leaves homepage cards, archives, search, other stories, article-body images, publishing logic, queries, and Media Library files unchanged.


3.8.6
- Added a portal-branded Forgot Password form on the existing publisher login route.
- Password reset requests use WordPress core retrieve_password() and its secure reset tokens.
- Added non-enumerating recovery confirmation and preserved native WordPress reset validation.
- No publishing, article, category, search, media, or front-end story layout logic changed.


3.8.7
- Updates Facebook links in the About Us page and homepage About Us content to https://www.facebook.com/theenterprisehau.
- Adds Full Screen / Exit Full Screen controls to Heading and Paragraph content blocks only.
- Adds an Article Details settings button with a modal editor for the title and excerpt.
- Keeps the WordPress post title and excerpt plain for compatibility while storing safe rich formatting separately for the single-article title and deck.
- Rebuilds Heading blocks as focused rich-text editors with a dedicated H1-H6 level control and formatting toolbar.
- Leaves image sizing, cards, categories, search, publishing permissions, and Media Library behavior unchanged.

3.8.7 Author Article Library refinement
- Author accounts can browse the complete published Article Library instead of seeing only their own posts.
- Draft and private stories remain hidden from Author accounts.
- The Article Library Actions column shows only View for Author accounts.
- Editor and Administrator Article Library behavior remains unchanged.
- Article creation and all unrelated portal features remain unchanged.

3.8.8 Publisher Portal navigation, logout, login-security, and footer refinement
- Replaces the primary navigation's separate "More" dropdown with an About Us dropdown: categories beyond the first 8 now live under About Us itself (About Us stays the fixed final item and still links straight to the About Us page).
- Adds real server-rendered active-navigation state (aria-current + a white underline) for the current category and About Us, replacing the previous permanently gold-colored About Us link. Determined from WordPress's own query context (the category's own frontend Page, the taxonomy archive as a defensive fallback, or a single article's primary category), never guessed client-side or by list position.
- Connects the site footer menu to the same category source, saved order, and typography as the header (includes/nav-menu.php), via the same pre_wp_nav_menu override already used for the header - so a category created, renamed, reordered, or deleted in the Category Manager never needs separate footer maintenance. Previously the footer's menu location had no menu assigned and rendered nothing tied to the plugin's categories.
- Adds a "View Menu" action to the Category Manager: a live preview of the real header/footer navigation, with an Edit Menu mode to drag-and-drop (or use accessible Move Up/Down controls) the category order and choose a shared navigation Font Family/Font Size from the same whitelist already used by the Article Builder. Saved order and typography persist via term-ID-based options so renaming a category never loses its position.
- Fixes the Publisher Portal logout landing on wp-login.php?loggedout=true instead of /publisher-login/: the logout link's requested redirect is now explicitly re-asserted via a scoped logout_redirect filter, independent of whatever was previously causing it to be dropped. Native WordPress/wp-login.php logout behavior elsewhere is unaffected.
- Adds a live, server-timestamp-driven lockout countdown to the Publisher Login screen (mm:ss) and disables the Sign In button for the duration - the existing server-side progressive rate limiting (includes/login-rate-limit.php) already rejected every attempt during a lockout, including a correct password; this only makes the already-enforced cooldown visible and accurate across refreshes.
- No changes to article creation/editing, Article Builder, categories CRUD, Media Library behavior, analytics, activity logs, or role/capability restrictions.

3.8.9 corrective hardening pass
- Adds a missing Remove Photo control to the User Manager's profile-photo picker (previously only Choose/Change existed, with no way to clear a photo back to the default WordPress avatar). Backed by a new cp_remove_user_profile_image() that clears the stored attachment and user meta.
- Wraps the profile-photo upload path (includes/users.php: cp_handle_profile_image_upload(), and its caller in cp_handle_user_save()) in try/catch(\Throwable), so any unexpected PHP error during upload/attachment/metadata handling now returns a normal Publisher Portal warning notice instead of a possible white-screen critical error. Direct source review found no reproducible fatal in this version's upload implementation (it already required the correct wp-admin/includes files and checked every WP API call for WP_Error/failure); this closes the gap between "no defect found by static review" and "cannot fatal," which static review alone cannot guarantee.
- Makes the footer navigation's Astra "footer_menu" placeholder menu assignment reversible: deactivating the plugin now unassigns that location if it still points at the plugin's own auto-managed placeholder menu, so a deactivated plugin doesn't leave an empty menu location wired into the live theme footer.
- No other behavioral changes; this pass is corrective verification of 3.8.8, not a rewrite.

3.8.10 login lockout duration correction
- Fixes the 3rd-failed-login lockout duration: it was 1 minute, which let a correct password through again well inside the required window. The 3rd consecutive failure now locks for 5 minutes.
- Escalation for repeated abuse past the first lock: 6 failures -> 30 minutes, 9 -> 3 hours, 12+ -> 24 hours (was 5 min / 30 min / 3 hours).
- No other change: identifier/IP keying, the separate IP-wide guard, generic non-enumerating error messages, transient-based persistence, nonce handling, and native/owner WordPress authentication are all unchanged.

3.8.11 live bug-fix pass
- Fixes "About Us" wrapping to a second row in the Category Manager's View Menu / Edit Menu preview: the header preview's flex row inherited the live header's flex-wrap: wrap, which is correct at full site width but wrapped in the modal's narrower preview area. Scoped entirely to the admin preview (assets/css/category-menu-editor.css) - forces one row and compacts item padding there only; the live frontend header (assets/css/frontend-navigation.css) is untouched.
- Adds a confirmation step before the menu editor's Save actually persists ("Save menu changes?"), reusing the portal's existing shared confirm dialog (assets/js/app.js gained a small additive cpConfirmAction() API alongside its existing declarative confirm triggers - nothing existing was changed). Cancel leaves Edit Menu mode with unsaved edits intact and sends no request.
- Adds a visible in-modal success/error notice after Save: a green "Menu updated successfully" (using the server's actual response, not assumed client state) or a red "Unable to save menu changes" - and the Save button is disabled for the duration of the request to prevent double submission.
- Login rate limiter: re-traced and source-simulated the full failure #1/#2/#3/locked-attempt/expiration/successful-login sequence against the current code; the 3rd-failure lock (and the same-response countdown) is already correct as of 3.8.10's duration fix. Added targeted debug-log breadcrumbs (includes/login-rate-limit.php, active only when WP_DEBUG is enabled) at the lock check, the failure-count bump, and a same-request lock-write readback verification, so if this remains invisible on a live install after deployment, the actual cause (e.g. a non-persistent object cache silently dropping the transient write) is diagnosable from the PHP error log instead of unobservable. No logic changed in this file beyond the added logging.

3.8.12 category + navigation UX pass
- Fixes a category rename (e.g. WordPress's original "Uncategorized" category renamed to something else) still showing the old name on its frontend category page: the mapped Page's own post_title was set once when the Page was first provisioned and never kept in sync on a later rename. cp_handle_category_save() now syncs the Page title (only the title - never the URL/slug) whenever a rename is detected. The category's term ID, its Page mapping, and every article already assigned to it were never affected by this bug (a rename never changes a term's ID or its post associations) - only the WordPress Page's own displayed title was stale.
- Corrects the header navigation's top-level item count: it was showing 8 categories plus About Us (9 total). The limit is now 7 direct categories + About Us = 8 top-level items total, via the single shared CP_NAV_MAX_VISIBLE_CATEGORIES constant (now 7, was 8) that every renderer (public header, admin preview, menu editor) already read from. Category #8 onward now correctly falls inside the About Us dropdown. The footer is unaffected - it was never subject to this cap and continues to show every active category in a flat row.
- Redesigns Edit Menu into separate Header and Footer tabs, each with its own live preview, Font Family/Font Size, and drag-or-arrow-button reordering - switching tabs preserves the other tab's unsaved edits, and one Save Changes action persists both. Header and footer now have independent saved order/typography (includes/nav-menu.php: new per-surface options), while both still resolve every item through the same "category" taxonomy term IDs - no category data is duplicated. Existing installs are migrated automatically: until a surface's own settings are explicitly saved, it falls back to reading the pre-existing shared order/typography, so nothing resets on upgrade.
- Centers both navigation previews in the Category Manager's View Menu / Edit Menu modal (scoped to the admin preview only; the live public header's own left-aligned-categories/right-pushed-About-Us layout is unchanged).
- Fixes the public footer navigation text rendering gray instead of white - scoped to the plugin's own footer nav (#cp-footer-navigation) so no other footer link on the site is affected; hover/focus/current states remain distinguishable.
- About Us dropdown active state: when a category inside the overflow dropdown (position 8+) is the current page, the toggle now shows a small indicator dot that a child section is active, without ever marking the About Us link itself as aria-current - that remains true only on the actual About Us page.
- Investigated the reported Category Manager "Edit shows Add Category" issue: traced templates/categories.php and assets/js/categories.js end to end (trigger click -> setEditMode() -> title/button text/field population) and found the existing implementation already sets Edit-mode text and populates existing name/slug/description/ID correctly, with no code path found that falls back to Add-mode text while editing. Left unchanged - no defect found to fix.

3.8.13 category confirmation dialog + login limiter diagnostics
- Fixes the category Add/Edit confirmation dialog showing a mismatched Add title and Add button label alongside a correctly Edit-worded message. Root cause: assets/js/categories.js's refreshConfirmMessage() only ever updated the dialog's message attribute (data-cp-confirm) based on the current mode; the title and button-label attributes (data-cp-confirm-title, data-cp-confirm-label) were left exactly as PHP rendered them on the initial page load - which is Add-mode text, since the page normally loads with no category being edited - and were never updated again when switching into Edit mode. All three attributes are now kept in sync with the actual add/edit state together.
- Login rate limiter: re-traced and re-simulated the full failure #1/#2/#3/locked-attempt/correct-password-while-locked/expiration/successful-login sequence once more; found no logic defect (identifier-key derivation is identical across the lock check, the failure increment, and the post-login clear; the 3rd failure produces and returns a lock exactly 300 seconds in the future within the same response). Added explicit lifecycle debug-log breadcrumbs across every branch of cp_process_custom_login() (WP_DEBUG-gated, includes/custom-login.php) - including the nonce-check and empty-credentials early-exit paths - so a live trace can show definitively whether a submission is even reaching the rate limiter at all (e.g. a page cache serving a stale/expired nonce to every visitor would look identical to "the limiter doesn't work" from the outside while never actually running it, and would now be visible as a distinct "REJECTED at nonce check" log line instead).
- No third-party security plugin added; the custom limiter is unchanged in its actual lockout logic.

3.9.0 Pages + About Us + Staff feature release
- Adds a new Page Manager (includes/pages.php, templates/pages.php), reached via a "Pages" button next to the existing Category Manager controls, restricted to the manage_options capability. Manages real WordPress Pages - never a parallel/custom page system - with Active/Inactive mapped to publish/draft, a compact View link, and Edit/Delete (Trash) actions. The Home page (resolved from the site's actual show_on_front/page_on_front configuration) is always listed first and can never be deleted from this screen; the configured About Us parent page is protected from deletion while it remains the navigation parent.
- Adds a small, purpose-built Page Builder (includes/page-builder.php, templates/page-builder.php, assets/js/page-builder.js) for standalone institutional pages: Heading, Rich Text, Image, Staff Grid, Button/CTA, and Divider/Spacer blocks, with drag-and-drop plus keyboard Move Up/Down reordering, duplicate/remove, Media Library image selection, and the same Save-confirmation pattern already used elsewhere in the portal. Reuses the Article Builder's existing rich-text sanitizers and font whitelist rather than introducing a second content-sanitization stack; only whitelisted HTML/typography is ever persisted.
- About Us is now explicitly a WordPress Page (never a category taxonomy term) with its own designated "parent" option; managed child Pages (Staff, Join the Publication) can be flagged to appear in the About Us dropdown with their own saved order, editable via Move Up/Down controls in the Page Manager table.
- The header's About Us dropdown now shows two clearly separated groups when needed - "Pages" (managed Pages such as Staff/Join) and "More Sections" (category position 8+, the existing overflow behavior, fully preserved) - sourced from two independent lists (Page IDs vs. category term IDs) that are never merged into one ambiguous data source. Active-state detection now also recognizes a managed Page as the current item without ever falsely marking About Us itself as current.
- Seeds (idempotently - safe to run repeatedly, never duplicates) the initial About Us content from "ABOUT US - THE ENTERPRISE.docx" (About the Publication, Brief History) and a new Join the Publication page (Membership Requirements and Procedures, with the actual supplied Google Form as its CTA button) from the same document, and a new Staff page seeded from "MASTERLIST WITH PORTRAITS OF ENTENG.docx" (26 people across Editorial Board, Editorial Staff, and Reportorial Staff, grouped per the project's own authoritative breakdown). No portraits were supplied, so every staff card renders a neutral decorative placeholder until an administrator uploads a real one.
- The Staff Grid renders in responsive rows of up to six cards (assets/css/frontend-pages.css): 1-3 people keep a normal capped width and center as a group rather than stretching; 4-6 use an even grid that fills the section width so cards enlarge as the row fills; a trailing partial row is always centered. Entirely data-driven from the saved people list - no hardcoded names, counts, or per-person coordinates.
- The existing About Us WordPress Page (previously rendering a non-functional `[enterprise_maintenance]` shortcode via a leftover Elementor configuration) is taken over by the new Page Builder on first run; its Elementor-specific and page-builder-layout post meta is cleared only the first time it's migrated, and only for this one page - Elementor itself, and every other page on the site, is untouched.
- No changes to category CRUD, article CRUD/Article Builder, the login limiter, logout redirect, password reset, user avatars, or analytics.

3.8.14 login rate limiter architecture fix (proven via live SSH diagnostics)
- Fixes the actual proven root cause of the login limiter never visibly locking out on the live site: the failure counter was keyed by normalized-login + REMOTE_ADDR together, and REMOTE_ADDR was observed to change between consecutive requests from the same real visitor on the live Hostinger runtime - silently resetting the counter to 1 before it ever reached 3.
- Splits the limiter into two fully independent tracks: an ACCOUNT limiter keyed only by the canonical account being attempted (never the client address, so it now counts correctly regardless of address instability), and the existing SOURCE/IP guard kept as a separate defense-in-depth limiter. A login is blocked if either is active; the more restrictive expiration is shown.
- Canonicalizes the account key: whether the admin types their username or their email, both now resolve (via get_user_by(), used only internally to derive the limiter key - never exposed in any response) to the same WordPress user ID, so alternating between username and email no longer resets the count. An identifier that matches no account still gets its own stable key, so the limiter works the same way against guessed/fake usernames.
- Account keys are now HMAC-SHA256'd with WordPress's own auth salt (wp_salt()) rather than a plain hash, so a key can't be precomputed from a guessed email address without server-side secrets.
- Renamed the internal key-generation functions for clarity (cp_login_rate_limit_identifier_key() -> cp_login_rate_limit_account_key(), cp_login_rate_limit_ip_key() -> cp_login_rate_limit_source_key()); the public functions custom-login.php calls (cp_login_rate_limit_is_locked(), cp_login_rate_limit_record_failure(), cp_login_rate_limit_clear()) kept the same names and behavior contract.
- Removed the verbose per-request lifecycle diagnostics added in 3.8.13/3.8.13's follow-ups now that the live root cause is proven and fixed; retained only production-appropriate logging (an account lock being created, and a request being blocked by an active lock), gated behind WP_DEBUG as before.
- Verified live on the production Hostinger environment via SSH (deployed, then tested with 3 deliberately wrong-password submissions against the real owner account, cleared afterward): account fail count went 1 -> 2 -> 3 across requests made from this session's own network path (independent of the live site's original REMOTE_ADDR instability), the 3rd failure produced a lock exactly 300 seconds out (data-cp-lockout-until returned in that same response), and a 4th request during the lock was confirmed blocked before wp_signon() (fails count stayed at 3, the existing lock timestamp was preserved unchanged) via both the HTTP response and direct wp-cli transient inspection.

3.9.1 Pages admin + About Us UI hotfix pass (live bug-fix, proven via SSH diagnostics)
- Fixes the Pages admin screen (cp-pages) rendering completely blank. Root cause, proven live via wp eval: the template file was named "pages", and WordPress core's own sanitize_file_name() silently rewrites any bare filename matching a registered MIME-type extension - "pages" collides with the built-in application/vnd.apple.pages (Apple Pages) type - to "unnamed-file.pages", which cp_render_template() then can't find, triggering a wp_die() with no visible cause. Renamed templates/pages.php to templates/page-manager.php (a name that does not collide with any registered MIME extension) and updated cp_pages_page() (includes/pages.php) to render it; no other change to the Page Manager's logic, markup, or capability check.
- Fixes the About Us/Join the Publication CTA button rendering invisible (no background, no visible text). Root cause, proven live via curl: frontend-pages.css styles the CTA (and the rest of the managed-page layout) entirely through the --enterprise-brand/-ink/-serif/-sans custom properties defined in frontend.css, but frontend.css was never enqueued on a plain managed Page (only on the category-archive/article shortcodes) - so every var(--enterprise-*) reference silently fell back to nothing rather than erroring. cp_enqueue_frontend_page_styles() (includes/page-builder.php) now enqueues frontend.css as an explicit dependency of frontend-pages.css.
- Removes the "Pages" group label above the managed-Page links inside the About Us dropdown (includes/frontend-navigation.php) per updated design direction - the Pages (Staff, Join the Publication, etc.) now list directly under About Us with no heading; the "More Sections" label for overflow categories (position 8+) is unchanged and still only ever appears when an overflow category actually exists.
- Adds Header/Footer tabs to View Menu mode in the Category Manager's navigation-preview modal (templates/categories.php, assets/js/categories.js), matching the tab pattern already used by Edit Menu mode (same .cp-menu-editor-tab/-tab-panel markup, role="tablist"/role="tab"/aria-selected semantics, Header shown by default) - replacing the previous stacked header-then-footer scrolling layout so only one preview is visible at a time.
- Fixes the About Us dropdown being clipped inside the View/Edit Menu preview: .cp-menu-editor-preview (assets/css/category-menu-editor.css) had overflow-x: auto with overflow-y left unset, which per the CSS spec forces the y-axis to also compute as auto - clipping the dropdown, an absolutely-positioned element that extends below the preview box, into a scrolled region the moment it opened. Changed to overflow: visible; the header-fits-on-one-row fix from 3.8.11 (flex-wrap: nowrap + compacted item padding) already makes the previous horizontal-scroll safety net unnecessary at this modal's width.
- No changes to category CRUD, article CRUD/Article Builder, the login limiter, logout redirect, user system, or analytics.

3.9.2 Pages + navigation live QA fix (proven via SSH diagnostics)
- Fixes a legacy "About Us" category term (ID 26, slug about-us, 0 attached posts - confirmed via direct database inspection before any change) left over from the pre-Pages-feature architecture, still showing in the Category Manager table. Added an exact-slug reserved-identity check (cp_is_reserved_about_us_category(), includes/categories.php) that excludes it from the Category Manager's listing/count and from every navigation category source (includes/nav-menu.php), and rejects any attempt to create or rename a category to the reserved "about-us" identity with an explicit error ("About Us is managed as a Page and cannot be created as an article category.") rather than silently renaming or allowing the conflict. The orphaned term itself (verified zero article associations via a direct term_relationships query) was then removed via WordPress's own taxonomy API after recording its data, per the zero-posts-safe-to-remove case; live article categories/counts are otherwise completely untouched.
- Fixes the About Us Page's Active/Inactive status not actually controlling public visibility: setting it Inactive (draft) correctly wrote post_status=draft, but the header/footer nav renderers (includes/frontend-navigation.php) never checked it before printing the About Us link and its whole dropdown. Added cp_about_us_is_publicly_visible() (true only when the resolved About Us Page is actually post_status=publish) and gated the entire About Us top-level item - link, toggle, and dropdown (managed Pages and overflow categories alike) - on it in both cp_render_primary_navigation_markup() and cp_render_footer_navigation_markup(). Reactivating it (publish) immediately restores the item on the next page load, since this reads the Page's real status directly rather than a separate cached flag. Child-Page (Staff, Join, etc.) status filtering was re-verified and was already correct - cp_get_about_nav_pages() already re-queries post_status=publish for every ID on each render rather than trusting the stored order array's membership alone.
- Removes the redundant Astra theme-generated page title/heading (e.g. a floating "Staff" above the Page Builder's own "Our Staff" heading) from every plugin-managed Page. Traced to Astra's own documented per-post "Disable Title" integration point (the "site-post-title" post meta, set to "disabled" - wp-content/themes/astra/inc/metabox/class-astra-meta-boxes.php on this install; no Astra filter override, no theme file edited, no Elementor involved). Added cp_suppress_theme_page_title() (includes/pages.php), called from the Page Manager's save path for every future managed Page, and from the idempotent seed migration (includes/page-seed.php, seed version bumped 1 -> 2 to apply this retroactively to the already-existing About Us/Staff/Join the Publication pages without re-seeding their content). Unrelated WordPress Pages are completely unaffected - the meta is only ever set for a Page this plugin actually manages.
- View Menu preview links (Categories -> View Menu, both Header and Footer tabs) no longer navigate away from the Publisher Portal when clicked - a single delegated click-interceptor scoped to .cp-menu-editor-preview elements inside the modal (assets/js/categories.js) stops any link activation there, while the About Us dropdown toggle button (not a link) keeps working exactly as before. Reordered View Menu's content so the actual navigation preview is featured first, with the explanatory helper text moved below it as subdued text rather than displacing the preview - Header/Footer tabs, single-preview-at-a-time behavior, and the dropdown-clipping fix from 3.9.1 are all unchanged.
- Adds a Settings gear next to the Page Manager's heading (Manage Pages), opening a new "About Us Navigation" modal: a live preview of the About Us dropdown plus a Page Order list supporting drag-and-drop and keyboard Move Up/Down (assets/js/page-manager.js, reusing the Category Menu Editor's own .cp-menu-editor-item/-move-btn interaction chrome for a consistent feel), a confirmation step before saving ("Update About Us Navigation - Save this page arrangement?"), and success/failure feedback from the actual server response. Only active (published), About-Us-flagged managed child Pages are shown as draggable; any currently Inactive one is listed separately and clearly marked as not publicly visible, and an inline notice appears if About Us itself is currently Inactive. Persists to the existing cp_about_pages_order option by Page ID only (cp_save_about_nav_order(), includes/pages.php), validated server-side against real current eligibility on every save - never trusting submitted IDs blindly, and never losing a currently-Inactive Page's stored position just because it wasn't part of the draggable submission.
- No changes to category CRUD, article CRUD/Article Builder, the login limiter, logout redirect, user system, or analytics.

3.9.3 Responsive navigation + admin sidebar restoration + Pages/Analytics UI fix
- Fixes the public desktop header wrapping "About Us" onto a second row. Two root causes, both in assets/css/frontend-navigation.css: .cp-primary-nav-menu had flex-wrap: wrap (the direct cause), and even switching that to nowrap alone would have only produced horizontal overflow instead, because a flex item's default min-width is its own unshrunk content width - added min-width: 0 down the .cp-primary-nav-inner/-menu chain so the row can actually shrink. Added graduated compact tiers (1366/1200/1024/900px) that progressively tighten gap/padding/letter-spacing (and, only at the tightest two tiers, a small calc()-based font-size reduction, floored at 11px) so all 7 categories + About Us keep fitting on one row as width narrows, switching to the existing hamburger drawer only at max-width: 782px - never before. The administrator's saved Menu Editor font size/family (includes/nav-menu.php) is read via var(--cp-nav-font-size) exactly as before and is never overwritten - the compact tiers only scale the rendered size down via calc(), and the true mobile tier (782px) explicitly resets back to the full saved size once the row is no longer width-constrained. The public footer (.cp-footer-nav-menu, already flex-wrap: wrap + centered) is untouched - wrapping there remains intentional.
- Fixes the public mobile hamburger menu rendering as an unstyled, flat list with no About Us submenu. Root cause, found via live markup inspection: Astra's Header Builder renders its small-screen row through a completely separate theme_location ("mobile_menu", class-astra-mobile-menu-component.php) from the desktop row ("primary") that this plugin's cp_replace_primary_wp_nav_menu() was already intercepting - since no WordPress menu was ever assigned to "mobile_menu", Astra's has_nav_menu() check failed before wp_nav_menu() was even called, so the filter never ran and Astra fell back to a raw wp_page_menu() listing of every published Page instead. Added cp_ensure_mobile_menu_location_assigned() (includes/nav-menu.php, mirroring the existing cp_ensure_footer_menu_location_assigned() pattern from 3.8.8) to assign an auto-managed placeholder menu there, and extended cp_replace_primary_wp_nav_menu() to intercept "mobile_menu" too, rendering the exact same cp_render_primary_navigation_markup() output (dark navy, white uppercase text, accessible About Us submenu with Staff/Join and no "Pages" heading) already used for desktop - now parameterized to accept a per-instance element-ID prefix so the two simultaneously-rendered copies (Astra keeps both in the DOM at all times, toggling visibility by viewport width) never collide on duplicate IDs. assets/js/frontend-navigation.js now wires every .cp-primary-nav instance on the page instead of assuming exactly one.
- Restores the Publisher Portal admin sidebar to a persistent, always-visible desktop layout. Root cause: a max-width: 1080px media query (assets/css/style.css) converted the sidebar into a position: fixed, translateX(-100%)-hidden drawer behind a hamburger toggle - 1080px is well within ordinary laptop/browser-window widths, so the "mobile drawer" was actually triggering on normal desktop use. Moved that entire drawer/hamburger mechanism (and its matching isDesktop() check in assets/js/app.js's sidebar-collapse feature) down to max-width: 782px, matching WordPress's own admin-bar mobile breakpoint already used elsewhere in this same stylesheet - above that width the sidebar's normal sticky/always-visible rule applies unmodified, exactly as before this regression. No sidebar markup, visual styling (dark navy background, brand mark, active-item highlight, icons), or the small-screen drawer mechanism itself were changed - only the width at which it activates. The desktop-only "collapse sidebar to icons" convenience feature is unaffected and still only available above the same breakpoint.
- Moves the "About Us Navigation Settings" gear (added in 3.9.2) from the Pages screen's top-level heading into the Managed Pages card's own header, right-aligned next to its title - the card header's existing flex/space-between layout places it correctly with no new CSS. The gear's behavior, target modal, and everything inside it (drag order, Move Up/Down, live preview, Save/Cancel, confirmation, status filtering) are completely unchanged.
- Removes the "Latest Articles" table from the Publisher Portal Analytics screen (templates/analytics.php) per updated design direction - along with its now-orphaned data query (the latest_posts key in cp_get_analytics_data(), includes/analytics.php). The stat cards above it and every Google Site Kit traffic/search section below it are unchanged and now simply follow on in the normal page flow with no added empty space, since removing a normal-flow section needs no compensating layout change. cp_status_badge_class()/cp_get_article_display_author() (still used by the Articles and Dashboard screens) were left untouched.
- No changes to the login limiter, logout, Page Builder, Staff data, Article CRUD, Categories, or Site Kit analytics data collection.

3.9.4 Public mobile navigation + Join CTA visibility fix
- Fixes the public mobile navigation not actually opening when the hamburger was tapped. Root cause, found via Astra theme source inspection: Astra's own mobile-menu click handler (astraNavMenuToggle(), wp-content/themes/astra/assets/js/frontend.js) looks for an element carrying the class "main-header-bar-navigation" to toggle open/closed - that class is normally added automatically by wp_nav_menu()'s own container-wrapping step (class-astra-mobile-menu-component.php passes container_class => "main-header-bar-navigation"), but this plugin's pre_wp_nav_menu filter short-circuits wp_nav_menu() entirely for the "mobile_menu" theme_location (added in 3.9.3), which skips that wrapping step along with the rest of the function - so the class never existed in this plugin's output, Astra's handler found nothing and silently did nothing (an early type-check guard returns before touching any state), and the tap appeared completely unresponsive. cp_replace_primary_wp_nav_menu() (includes/frontend-navigation.php) now wraps its "mobile_menu" output in that one required class; everything else Astra's own toggle already does (adding .ast-main-header-nav-open to <body>, which is what its own CSS actually keys off to reveal .ast-mobile-header-content) then works completely unmodified - no new toggle system was built.
- Fixes the public mobile hamburger icon rendering blue/default instead of white. Root cause: Astra's own native mobile-menu trigger (#masthead .main-header-menu-toggle - a separate element from this plugin's own nav markup entirely) renders its icon with fill: var(--ast-global-color-0), this site's Astra Global Color 0 (#0170B9, a blue) by default - unrelated to any of this plugin's own navy/white navigation colors. The header bar's own background was already the correct Enterprise navy. Added a small, precisely-scoped override (assets/css/frontend-navigation.css, #masthead .mobile-menu-toggle-icon .ast-mobile-svg) using an ID-anchored selector to win specificity without !important - touches only this exact header trigger icon, never any other icon/link/button on the site.
- Fixes the public mobile menu (once actually opened) rendering with no custom Enterprise styling and no working About Us submenu. This plugin's nav markup (the same cp_render_primary_navigation_markup() output used on desktop, added in 3.9.3) was already present inside Astra's mobile slot, but its own internal collapse mechanism (.cp-primary-nav-toggle / .is-collapsible / .is-open) was fighting Astra's own outer toggle - unreachable until Astra's toggle had already revealed the container, so the actual item list stayed hidden behind a second, effectively invisible internal toggle rather than being handed straight to the visitor. Added an ancestor-scoped rule set (.ast-builder-menu-mobile .cp-primary-nav-*) that makes this specific instance always render as a plain, fully visible, dark-navy/white-text vertical list - Astra's own already-working outer toggle is the only show/hide control needed. The About Us submenu toggle (a separate, always-attached click handler, unrelated to the outer collapse mechanism) needed no changes and continues to expose Staff/Join the Publication with no visible "Pages" heading, exactly as on desktop.
- Fixes the Join the Publication / About Us application CTA button text not reading clearly. Strengthened the existing color: #fff rule (unchanged in substance) with explicit :link/:visited/:hover/:focus/:active coverage and a marginally more specific selector (.cp-page-button-block a.cp-page-cta.cp-page-cta-primary, assets/css/frontend-pages.css) as a defensive margin against Astra's generic anchor-color rules and the browser's own default :visited link color, either of which could otherwise compete with a single-class selector - scoped to this exact managed-Page CTA class combination only, never a global anchor-color change. Added a visible white focus outline. The application URL, its target="_blank"/rel="noopener noreferrer" attributes, and the outline-style CTA variant (used for teaser buttons) are all unchanged.
- No changes to the Publisher Portal admin sidebar, desktop admin layout, Pages architecture, Staff data, Analytics, login, logout, users, Article CRUD, Category CRUD, or the public desktop header/footer.

3.9.5 Public mobile two-tap bug fix + category delete fix
- Fixes the public mobile navigation still requiring two taps: Astra's own hamburger opened the drawer, but the actual nav links stayed hidden behind a second, nested "MENU" button before appearing. Root cause: 3.9.4 tried to make the mobile-slot copy of this plugin's nav always-visible via an ancestor-scoped CSS rule (.ast-builder-menu-mobile .cp-primary-nav-menu), but that rule used only 2 class selectors while the pre-existing ".cp-primary-nav.is-collapsible .cp-primary-nav-menu { display: none }" rule (assets/css/frontend-navigation.css, inside its own max-width: 782px tier) uses 3 - a real phone viewport is always <=782px, exactly where that higher-specificity rule wins, silently reintroducing the second-tap bug on every actual phone despite testing "correctly" reasoning about it. The authoritative fix is in assets/js/frontend-navigation.js: initNavigation() now skips adding the .is-collapsible class (and its own initMobileToggle() wiring) entirely for the copy of the nav rendered inside .ast-builder-menu-mobile, so the CSS rules gated behind that class never match for this instance regardless of viewport or specificity - Astra's own already-working outer hamburger remains the sole toggle. The CSS's ancestor-scoped rules were also strengthened (folding ".cp-primary-nav.is-collapsible" into the selector, raising them to 4 class selectors) as a second, defensive specificity layer in case that class is ever re-added by a future change. The About Us submenu toggle, unrelated to this collapse mechanism, needed no changes.
- Fixes the Category Manager permanently refusing to delete a genuinely empty (0 real article relationships, in any post status) category. Root cause, proven live via WP-CLI: the category in question (term_id 1, originally WordPress's own default "Uncategorized" term, renamed "New") is still configured as the site's WordPress-level default_category option - WordPress core's own wp_delete_term() silently refuses to delete whichever category is currently the site default, returning a falsy 0 (not a WP_Error) regardless of its actual article count or this plugin's own Active/Inactive status. This has nothing to do with article count or Active/Inactive - it is WordPress's own unrelated "there must always be a fallback category for new posts" guarantee, and portal-only accounts never see the native Settings -> Writing screen where an administrator would normally reassign it. cp_reassign_default_category_away_from() (includes/categories.php) now automatically moves the site default to a different existing category (preferring the most-used still-Active one, never a newly created or hardcoded-by-name category) immediately before a delete attempt against the current default, so the delete can then proceed normally through the exact same wp_delete_term() call as before.
- Also added cp_category_has_any_article_relationship() (includes/categories.php), a real wp_term_relationships query (joined to wp_posts, checking every post status - published, draft, pending, private, future, and trashed) that now runs before every category delete, replacing reliance on the term's own cached count column - which, per WordPress's default update_count_callback for the "category" taxonomy, only ever counts published posts, so a category holding only draft/private/trashed articles could previously have misreported as empty. A category's mapped frontend Page (post_type "page", stored separately via term meta) was already excluded from ever counting as an article association by this same query's own post_type filter, and is never itself deleted - only the category term's own reference to it, which is removed automatically as part of WordPress's normal term-meta cleanup when the term is deleted.
- Verified the Join the Publication application CTA's stored Page Builder block data (_cp_page_blocks, post ID 776) already contains the exact required Google Forms URL byte-for-byte (confirmed via direct hex comparison) - no stored data or rendering change was needed. The About Us page's own CTA correctly continues to link internally to /join-the-publication/ as its teaser, per the established architecture.
- No changes to the Publisher Portal admin sidebar, desktop public navigation, Pages architecture, Staff data, Analytics, login, logout, users, Article CRUD, or unrelated Category Manager behavior.

3.9.6 Staff complete-artwork cards
- Ships the supplied Staff artwork as trusted plugin assets (assets/images/staff/, 26 complete SVG cards with portrait, name, and position baked in). Each file was mapped to its person by visually reading the name printed on the rendered card, never by its numeric source filename; the one supplied file that is a "reportorial staff" section graphic rather than a person was not assigned. Files are referenced by key only, so saved data can never point at an arbitrary path, and WordPress's SVG upload restrictions are unchanged.
- Public Staff cards are now image only: the uploaded Media Library image if one is selected, otherwise the bundled artwork, otherwise the neutral placeholder. The visible name and position text under each card was removed, because the artwork already shows them. Name, position, section, and alt text stay stored and editable, and every card carries alt text (default "Name, Position") for assistive technology.
- Artwork is shown whole at its natural aspect ratio: no circular frame and no cover-cropping. Card size follows the number of people in that row (1 = largest through 6 = smallest; a trailing partial row uses its own count and is centered). The grid uses a wider centered band than the 860px text column so six-card rows stay legible, and on tablets and phones it wraps to 3, 2, and then 1 cards per line with no horizontal overflow.
- Page Builder Staff editor: keeps Name, Position, Section / Group, Alt text, Upload / Select, Remove, Move Up/Down, and Remove Person, and adds a "Bundled Artwork" selector. The preview shows the artwork whole (not circle-cropped) using the same priority as the public page, with an Uploaded image / Bundled artwork / Placeholder label.
- Fixes the Staff placeholder silhouette never appearing: wp_kses_post() was stripping its inline SVG, which left an empty circle.
- Seed v3 (idempotent): links each existing Staff record to its artwork by accent- and case-insensitive name, filling only an empty artwork reference, and upgrades alt text only where it was still the old name-only default. No people or Pages are added, removed, or reordered.
- No changes to the login limiter, navigation, categories, articles, users, analytics, or other Page Builder blocks.

3.9.7 Managed Page Builder editor repair
- Fixes Heading and Rich Text blocks showing raw HTML (for example "<p>...</p>") in plain textareas. Root cause: assets/js/page-builder.js passed its TinyMCE options to wp.editor.initialize() as a flat object, but WordPress only starts TinyMCE when they are nested under a "tinymce" key (wp-admin/js/editor.js: "if ( window.tinymce && settings.tinymce )"), so no editor was ever created. The settings now use the same {mediaButtons, quicktags, tinymce} shape as the Article Builder.
- Fixes + Add Block doing nothing. Root cause: the shared builder CSS only shows the block list when its container has the cp-add-block-open class, but the Page Builder toggled the hidden attribute instead. It now toggles that class (with aria-expanded).
- Visual editing: Rich Text has Font Family, Font Size, Bold, Italic, Underline, Strikethrough, Text Color (fixed publication palette), Clear Formatting, alignment, bulleted/numbered lists, Link/Unlink, and Undo/Redo. Headings keep H1-H6 and add Font Family, Font Size, Bold, Italic, Underline, alignment, and Undo/Redo. Fonts reuse the Article Builder whitelist; the editors accept only the HTML the existing sanitizers keep. Heading alignment is stored as a whitelisted block attribute and rendered as a cp-align-* class; Rich Text alignment uses the cp-align-* classes the sanitizer already allows (styled on the public page in frontend-pages.css).
- Block insertion: Add Block and a new Insert Block chooser show icon, name, and description for each type. Blocks can be inserted below any block (small + on its bottom edge) or above/below from the block menu. New blocks are copies of server-rendered templates, so they match saved blocks exactly.
- Block toolbar: Move Up, Move Down, Duplicate, Full Screen (Heading/Rich Text), More, and Delete, with tooltips and accessible labels. Delete asks for confirmation. Dragging now starts only from the grip handle, so text in block fields stays selectable.
- Context menu: right-clicking a block's header opens Edit / Focus, Full Screen, Insert Above/Below, Duplicate, Move Up/Down, and Delete. Escape and clicking outside close it, arrow keys move between items, and Tab leaves it. The same menu opens from the More button for keyboard and touch users. Right-click inside text fields and the editor is not intercepted.
- Editor lifecycle: each editor has a unique ID and is never initialized twice. Content is synced back before save, duplication, moves, drags, and deletion; moved/dragged blocks have their editor removed and re-created so unsaved text is kept; deleted blocks remove their editor. If the editor cannot load, the block shows a visible notice and stays editable.
- Image, Button, and Divider blocks: image preview with Select/Replace and Remove; a live button preview and clearer URL help; Divider spacing as Small/Medium/Large choices.
- Existing pages are compatible without migration: About Us, Join the Publication, and Staff load into the visual editor and, saved without changes, store byte-identical block data and render identical public HTML.
- No changes to the Staff public rendering, Article Builder, categories, navigation, login limiter, or authentication.

3.9.8 Category archive wallpaper hero
- Replaces the stacked public category header (navy name strip, "Enterprise1979 Publication" eyebrow, large duplicate category title, and the description on the white background below it) with one full-width hero banner directly under the site navigation and directly above the article list. The category name now appears exactly once, and the term description sits centered inside the banner under it. A category with no description shows only the centered title.
- The title and description still come from the current WordPress category term, so every category Page uses the same template with nothing hardcoded per category. Uppercase is CSS only; saved term names are unchanged.
- The banner uses the bundled assets/images/wallpaper-newsletter.jpg (moved into the plugin; it did not exist in the Media Library or uploads) under a ::before overlay of the existing --enterprise-brand navy at 86%, so the wallpaper stays subtly visible and the white text is never faded. About 168px tall on desktop when the copy fits, and it grows with longer descriptions and on phones instead of clipping.
- The hero is boxed inside the category Page's Elementor container, so it breaks out to the viewport width (100vw), and the content wrapper clips the few pixels a desktop scrollbar adds, so there is no horizontal scrolling. The existing category-page wrapper reset now also covers Elementor's container top padding, so the hero sits flush under the navigation.
- The inactive-category maintenance notice uses the same hero (title only), via the shared cp_render_category_archive_hero() in includes/frontend-shortcodes.php.
- No changes to the global header/navigation, category article cards, queries, pagination, sorting, homepage, single articles, search, standalone Pages, Staff, About Us, Page Builder, login, or analytics.

3.9.9 Category hero high-resolution artwork
- Replaces the category hero wallpaper, a 1080x1920 portrait photo that looked soft once stretched across a full-width banner, with original artwork made for The Enterprise: assets/images/category-hero-editorial.webp (3840x1080 WebP). It shows overlapping newspaper sheets in midnight navy and indigo, with fine printed-column texture, halftone pictures, rules, fold creases, and paper grain. It has no readable words, headlines, logos, or marks. The centre behind the title is deliberately calm and the detail sits toward the left and right edges.
- The source is 3840px wide, so standard and 2x desktop screens only ever scale it down and 4K shows it at 1:1. It is never enlarged at common widths.
- The navy overlay above the image (still a separate ::before layer under the text) goes from 86% to 45% of --enterprise-brand, because the new artwork is already navy and 86% hid its detail. The title and description still measure at least 12:1 contrast against the brightest background pixels behind them.
- The new filename gives a new image URL and frontend.css keeps its file-modified-time version, so browsers fetch the new background instead of a cached old one. The old wallpaper-newsletter.jpg is no longer referenced and is removed from the plugin package.
- No changes to the hero markup, layout, height, responsive rules, dynamic category title/description, navigation, article listings, or any other page.

3.10.0 Role-based access control release (staging candidate)
- Adds a real, separate Manager role (publisher_manager) alongside the existing native Editor, Author, and protected Platform Owner. Manager is a portal role only: it holds read and upload_files natively, and is explicitly denied WordPress administration, plugin/theme management, user/role administration, and every article, Page, and taxonomy editing capability.
- Centralises portal authorisation in nine dedicated capabilities (cp_access_portal, cp_view_articles, cp_manage_accounts, cp_view_analytics, cp_view_activity_logs, cp_manage_article_categories, cp_manage_navigation, cp_manage_pages, cp_manage_portal_settings). The protected Owner is granted them at check time, so they are never added to the global administrator role.
- Adds a versioned, idempotent capability migration with a recorded backup option and a rollback routine. It changes role definitions only: no existing account is read, reassigned, promoted, or demoted.
- Moves every portal screen and mutation from broad WordPress capabilities to the matching portal capability, with object-level ownership/target checks kept where they already existed. Hiding a menu item is never treated as authorisation; direct URLs, crafted POSTs, and AJAX calls are refused with an authorisation failure.
- Manager: Dashboard, read-only Articles list (all records, no Edit/Publish/Delete), Users (Editor/Author targets only, never Administrators, Managers, or the protected Owner), Categories, Navigation, Pages, Analytics, and Activity Logs. No Site Settings, no plugin/theme management, no unrestricted WordPress admin.
- Editor: view all permitted articles, create and edit articles including other users' drafts and published articles, publish, upload media, manage article categories, and view Analytics. No account management, no Activity Logs, no Navigation, no Pages, no Site Settings.
- Author: create articles and upload media; the Articles list defaults to "All My Articles" and is scoped server-side to the signed-in author, showing their own drafts and published articles only. Authors can edit their own unpublished drafts, cannot edit their own published articles, cannot edit anyone else's, and cannot publish or schedule. A tampered author parameter cannot widen the scope.
- Activity Logs are separated from Site Settings: Manager and Owner can view them, Editor and Author cannot. Site Settings remains Owner-only.
- User-management targets are enforced server-side: Manager can create and manage Editor and Author accounts only, cannot create Administrators or other Managers, cannot change the protected Owner, and cannot change their own privileges.
- WordPress administration remains restricted to the protected Owner; all other accounts stay inside the Publisher Portal.
- Article, Category, Page Builder, Staff, navigation, analytics data, login limiter, logout, password reset, and frontend rendering behaviour are otherwise unchanged.
- Verification status for this staging candidate: PHP syntax checks, diff checks, and an executable role-logic harness pass. Real WordPress staging tests (role migration, login sessions, Author ownership, direct-URL/AJAX authorisation, browser screenshots) have not yet been run, and this build has not been deployed to production.

3.10.1 Role-based dashboard and article visibility
- Removes the "Only editors and administrators may select the homepage featured article." denial message from the dashboard. Accounts without the existing featured-article permission now simply see the current featured article and its details, with no Change/Clear controls and no apology text. The picker markup, AJAX handlers, admin-post handlers, nonce checks, and cp_can_manage_homepage_feature() are unchanged, so the server remains the authority for every featured-article action.
- The dashboard overview is now site-wide for every portal role, including Author: total, published, and draft counts, account and category totals, and the latest five articles across the publication. Authors receive these read-only; they hold no mutation controls on the overview.
- Authors now read the global Article page: the query no longer forces author = current user, so every author's articles appear with their real titles, status, author, category, and date. Authors are read-only there - Create Article, Edit, Publish, and Delete controls are not rendered, and the status filter now matches the global All statuses list.
- Adds a read-only article detail screen (cp-article-view) so any portal role can open a draft or private article from the listing. It shows title, status, author, date, category, hero image, and rendered blocks, with no save/edit actions. Published rows keep their existing public View link; every other row links to this screen.
- No change to role definitions, capability grants, ownership checks, article save/publish/delete handlers, or direct-request authorisation: Authors still cannot publish, cannot edit published articles, and cannot edit another account's article, and those rules continue to be enforced server-side rather than by hidden controls.
- No change to Categories, Pages, Page Builder, Staff, navigation, Analytics, Activity Logs, Users, Settings, login limiter, or any public frontend rendering.

3.12.0 Shared Create/Edit article document editor
- Edit Article now renders the same Details/Write workspace and Tiptap document editor as Create Article; templates/article-edit.php and assets/js/article-builder.js are no longer loaded on that screen. Create and Edit share assets/js/article-create.js, which reads its mode from the page.
- Edit Article preloads the stored Article blocks as editor HTML through cp_article_blocks_to_editor_html(), so legacy heading, paragraph, image, video and table blocks keep their text, media and structure instead of being dropped. A legacy table caption is kept as an italic paragraph because the editor's table extension has no caption slot.
- Adds font-family and font-size dropdowns backed by a server-side allowlist (cp_article_editor_font_families()) and a strict inline CSS sanitizer. Unlisted fonts, oversized sizes, and properties such as background/url are stripped on save; stored fonts, sizes and alignment therefore render on the public article and are restored when the article is reopened.
- Adds visible left/centre/right/justify alignment buttons with active states, and an Insert menu containing a real 3x3 table with a header row plus table row/column/delete commands when the cursor is in a table. Tables serialize into the existing `table` block contract (caption, has_header, rows) and render through the existing frontend table styles.
- Empty paragraphs are now valid article content: an author can leave blank lines between sections, they survive save/reopen, and they render as a real spacer paragraph instead of collapsing. An article containing only blank paragraphs is still rejected.
- Toolbar icons are larger with clearer hover/active/disabled states; the toolbar wraps instead of scrolling horizontally on narrow screens.
- Successful Create and Edit saves still redirect to Article Library with the existing created/updated notice. A failed save keeps the author on the editor page and restores the unsaved document from session storage, keyed to the article and its stored revision so a successful save cannot resurrect a stale copy.
- No changes to article storage, permissions, nonces, publish/approval workflow, Categories, Pages, Page Builder, Staff, navigation, homepage, login limiter, or the public article layout beyond the added spacing/alignment CSS.

3.13.0 Document-style article editor layout and colour tools
- Removes the redundant "Write Article" heading and its subtitle from the Write tab; the toolbar is now the first element of the writing workspace.
- The formatting toolbar spans the full width of the grey writing workspace directly under the Details/Write tabs instead of being capped at the 840px page width. The white document page stays centred at its existing maximum width underneath it.
- The block-style dropdown now reads "Normal text" for paragraphs; heading options and the stored block schema are unchanged.
- Replaces the named font-size categories with a numeric size control (typed value plus decrease/increase buttons, 8-72px). Values are still stored as px and sanitised by the existing inline style allowlist.
- Adds text colour and highlight controls with compact floating palettes, active swatch feedback and reset actions. Highlight is stored as an allowlisted background-color on the existing text-style span, so no new storage format is introduced; the sanitizer only accepts the palette's own highlight values.
- The link and video interfaces are now small floating popovers anchored to the selection (or their toolbar button), clamped to the viewport, closing on Escape and outside clicks. They no longer insert a panel into the document flow, so the page never reflows while the author is writing.
- Toolbar controls are grouped into typography, text formatting, paragraph formatting and insertion/editing blocks with separators and consistent button sizes.
- No changes to article storage, permissions, nonces, save handlers, library redirects, draft recovery, tables, media insertion, Categories, Pages, Page Builder, Staff, navigation, homepage, login limiter, or the public article layout.

3.13.1 Document editor colour tools and popover corrections
- Registers Tiptap's Color and BackgroundColor extensions in the shared editor bundle. The 3.13.0 colour and highlight palettes called setColor()/setBackgroundColor() commands that the bundle never installed, so picking a swatch raised "chain.setColor is not a function". Both palettes now apply, reset and persist colours and highlights.
- The video URL popover now anchors to its own toolbar button instead of the current caret, so it always opens in the same place above the document.
- No change to the editor markup, article storage format, inline style allowlists, permissions, nonces, save handlers, or the public article layout.

3.14.1 Staff Grid editing and rearrangement
- Replaces the nonfunctional Staff section Edit menu item with Rearrange, keeps Add Profile, and adds Delete Section.
- Rearrangement mode enables card dragging within the same group, keeps Move Left/Move Right keyboard controls, shows a Rearrangement mode indicator and Done button, and preserves order in working state until Save.
- Add Profile inserts exactly one blank card at the end of the selected group with an empty silhouette and opens the existing profile modal; Cancel removes the unsaved card.
- The whole profile card is clickable to open its profile modal, with hover Edit control, drag guard to avoid opening after a drag, and delete control with name-specific confirmation.
- Page Details, Content, and Staff Grid are separate cards; Staff Grid shows profile/section counts with an Edit Staff Grid action that opens the dedicated Staff Grid tab, plus a Back to Page Details control. Tabs preserve unsaved changes.
- No changes to the 26 production Staff records, page IDs, public Staff design, Create Article editor, or unrelated modules.

3.15.0 Pages Manager table and three-tab Staff editor
- Rebuilds the Pages Manager as an Article Library-style table (Page, URL / Slug, Status, Navigation, Actions), removing the card grid, the "WordPress Page #ID" badges, and the per-card up/down arrows.
- Each row now uses the same three-dot dropdown as the Article Library: View, Edit, and Delete only for unprotected pages. Home and the About Us parent remain protected.
- The Staff page (ID 778) is now edited in exactly three tabs: Page Details, Page Content, and Staff Grid. Other managed Pages (About Us, Join the Publication) keep the existing block editor.
- Page Content is one continuous Tiptap document using the shared Create Article editor bundle, preloaded from the page's existing Heading and Rich Text blocks. Saving converts it back into the same page block data, so the public Staff page is unchanged.
- Staff Grid is a standalone workspace, no longer a generic content block: no block toolbar, move buttons, duplicate, block delete, insert-block menu, or a second Staff Grid block.
- Section three-dot menus keep Rearrange, Add Profile, and Delete Section. Add Section opens a small modal for a new empty section with duplicate-name validation. Every profile card has its own always-available Delete action with a name-specific confirmation.
- Page Details, Page Content, and Staff Grid share one Save Changes action; tab switching preserves unsaved work.
- No changes to the 26 production Staff records, page IDs, attachment references, public Staff layout, About Us/Join content, article editor, or login security.

3.15.1 Staff Grid delete control on every profile
- Fixes the Staff Grid profile X control: section initialization was hiding every delete button as part of leaving Rearrangement mode, so only newly added unsaved cards kept their X.
- The X is now always rendered and always visible on every saved and new profile card in every section, with no Rearrange step required, while drag handles and Move Left/Right stay tied to Rearrangement mode.
- X keeps its name-specific aria-label and title (updated on rename), stops event propagation, and deletes only that profile after confirmation; the removal persists only on Save Changes and never deletes the media attachment.
- No changes to page content, the 26 production Staff records, public Staff layout, Pages Manager, article editor, or login security.

3.16.0 Staff Grid header, section insertion, and section ordering
- Removes the permanent Staff Grid information bar above the sections; the guidance now appears only as a temporary portal toast when an individual section's Rearrange action enters rearrangement mode (auto-dismissed after four seconds).
- Replaces the standalone View Page link with a compact settings gear dropdown containing View Page (the real permalink, new tab) and Rearrange Sections.
- Adds a bottom-centered circular plus control below the final section; it and the header Add Section button open the same Add Staff Section modal, and a created section scrolls into view.
- Adds a Rearrange Staff Sections modal modeled on the About Us Navigation modal (drag rows plus accessible Up/Down) that reorders whole sections without touching profiles inside them; the order is applied to the editor and persists only through Save Changes.
- Stores an explicit Staff Grid `sections` list alongside `people` so an empty section survives Save Changes; legacy data without `sections` still derives the list from profile groups in their existing order.
- Preserves all 26 production profiles, their always-visible X delete controls, profile rearrangement, Add/Delete Section, the three-tab editor, Tiptap Page Content, and the Pages Manager table.

3.17.0 Join the Publication document editor and protected-page permissions
- Join the Publication (ID 776) now uses the same continuous Tiptap Page Content editor as the Staff page: two tabs only (Page Details and Page Content), no block-by-block Heading/Rich Text cards and no Staff Grid tab. It reuses the shared Create Article editor bundle, toolbar, and typography, and keeps one page-level Save Changes.
- Existing Join content is preloaded in reading order from its stored blocks: headings and paragraphs keep their formatting, links, lists, and alignment; dividers become horizontal rules inside the document so they keep their position, and the Google Forms button is preserved and re-appended on save. The stored blocks are untouched until an administrator saves the page.
- The page seed (now version 4) marks Join the Publication as a document-editor Page idempotently. It only writes the editing-mode marker, never content, and never creates a Page or a Staff Grid section.
- Adds one authoritative edit check, cp_user_can_edit_page(), used by the Pages Manager Edit action, the editor route (before rendering), the Save Changes handler, and every page save/AJAX path. A nonce alone never authorizes an edit.
- Home (ID 6) and About Us (ID 261) are now genuinely owner-only: only the protected Platform Owner may edit them. Managers and other Administrators are denied, the editable form is never rendered for them, and a denied save returns an error without touching content.
- Join the Publication and Staff remain editable by the Manager role and Administrator-level accounts; lower roles (Author, Editor) are denied. WordPress post authorship is not used for any of these decisions.
- The Pages Manager keeps its table, three-dot menu, Protected badges, View Page, ordering, gear settings, Add Page, and page IDs/slugs. Edit on a Page the account cannot edit opens one reusable Access Restricted modal ("You do not have access to this page.") instead of navigating; a direct editor URL renders the same message.
- Add Page, Delete, and About Us navigation ordering remain restricted to the Page Manager capability, and their controls are not shown to Administrator-level accounts that cannot use them.
- No changes to the 26 Staff records, public Staff artwork, About Us content, homepage, article editor, category system, or login limiter.
3.17.1 Author My Articles workspace and Article Library privacy
- Adds My Articles, the Author's own workspace: a read-only Article Library-style table listing only the signed-in account's posts (Published, Draft, Pending Review, Private), with search, status and category filters, pagination, and a per-row View (published) or Preview (unpublished) action.
- Ownership comes from the current session (get_current_user_id()) and the real post relationship (post_author), so every Author account sees its own articles and never another account's. No user ID, article ID or account name is hardcoded.
- Shows a clear empty state when the account has no articles, and a distinct message when filters match nothing.
- My Articles appears in the portal sidebar for Author accounts only, and is a hidden screen for everyone else; the callback returns 403 for non-Author accounts, so Manager, Editor and Owner workspaces are unchanged.
- Fixes an Article Library/Author privacy gap: the shared library no longer returns other accounts' draft or private posts to an Author. Authors keep the publication-wide listing but are clamped to Published records by cp_article_library_visible_statuses(); a crafted or stale status filter is clamped by cp_article_library_resolve_statuses(). The Dashboard recent-article list uses the same rule.
- Authors remain read-only everywhere: no Edit, Delete, Publish or management controls appear, and the existing server-side checks in the article handlers are unchanged.
- No change to Pages Manager access, page editing permissions, Staff editing, page content or IDs, the article editor, categories, public pages, navigation, homepage or the login limiter.
3.17.2 My Workspace and Google Docs-style image placement
- Renames the Author's own workspace from My Articles to My Workspace everywhere it is shown: sidebar link, page heading, browser/page title, empty state and pagination label. The internal route stays cp-my-articles, so existing links and the Author-only access rule are unchanged.
- Adds a Create Article primary action to My Workspace. It opens the existing cp-article-create workspace, is shown only to accounts holding edit_posts, and grants no new capability.
- Replaces the limited View/Preview row actions with the Article Library action set: Edit (cp_can_edit_article_record()), View for published articles, Preview for the author's own unpublished records, Publish for a draft when the account may publish, and Delete only for roles the existing policy authorizes. The server-side handlers and ownership checks are untouched, so an Author still cannot edit a published article or another account's work.
- Adds image placement controls to the shared Create/Edit Article editor. Selecting an image opens a small toolbar with Align Left, Align Centre and Align Right plus a layout menu (In line, Wrap text, Break text); a newly inserted image starts left-aligned in the text flow instead of being forced to the centre.
- Placement is stored as the allowlisted image block keys align and layout and rendered as cp-image-align-* / cp-image-layout-* classes, so it survives save, reopening a draft, the Edit Article canvas and public article rendering. Images saved before this release have neither key and keep their original full-width appearance.
- Behind text and In front of text are deliberately not exposed: they need absolute freeform positioning that the structured document model (and WordPress sanitization) cannot store or edit safely.
- No change to the permission system, Staff profiles and artwork, Join the Publication, the Pages Manager, categories, navigation, homepage, or the login limiter.
3.17.3 Editorial workflow cleanup, image drag-resize, and portal-only author wording
- Removes WordPress Private from the portal's editorial workflow. The status controls on Create Article and the legacy Article Builder now offer Draft and Published only, the Article Library status filter no longer lists Private, My Workspace no longer lists or filters Private, and the portal Settings default-status option no longer offers it. cp_sanitize_status() rejects `private`, so a crafted or stale request can never move a story into it.
- Existing Private records are preserved untouched: none are deleted, converted, published, or reauthored. Private remains a valid WordPress status, the Article Library's privileged listing (Manager, Editor, Owner) still reads it through cp_article_library_visible_statuses(), and the normal WordPress admin is unchanged. Production currently holds zero Private articles.
- Adds Google Docs-style drag resizing to the shared Create/Edit Article editor. Selecting an image shows a selection outline and four corner handles; dragging a corner grows or shrinks the picture with the original aspect ratio preserved, clamped between 80px and the available column width.
- The chosen width is stored as a validated integer image-block key (`width`), so it survives serialization, block sanitization, database storage, draft reopening, Edit Article, preview, and publishing. Renders use an inline pixel width with `height: auto` and `max-width: 100%`, so the published article respects the chosen size without causing horizontal overflow on mobile. Articles saved before this release carry no width and render exactly as before.
- Resizing never resets alignment or layout: Align Left/Centre/Right, In line, Wrap text and Break text all keep working, and each completed drag is a single undo step. Handles are editor-only DOM and are never written into the article HTML.
- Replaces WordPress-specific wording in the Author field with portal terminology ("Linked to a portal author profile", "Portal author"), and rewrites the typed-author notes so they no longer mention WordPress accounts. The underlying author-to-user mapping, post_author assignments, ownership checks and public bylines are unchanged.
- No change to the permission system, Staff profiles and artwork, Join the Publication, the Pages Manager, categories, navigation, homepage, or the login limiter.

Version 3.17.4 Pages sidebar reorganization and continuous Tiptap page editor:
- Moves the Pages entry above Activity Logs and Settings in the portal sidebar.
- Removes the redundant Pages button from Category Manager.
- Makes normal managed Pages use the continuous Tiptap document editor (two tabs) for create and edit.
- Preserves Staff three-tab behaviour, Join page content/CTA, Home/About protection.
- Extends page image blocks with alignment, layout, and drag-resized width support.

Version 3.17.5 Add Page owner-only:
- Restricts creating new Pages to the protected Platform Owner.
- Hides Add Page for non-owners and renders the reusable Access Restricted modal on direct Create Page URLs.
- Rejects unauthorized page-creation POST requests before any database change.
- Preserves all existing Page Manager, page editing, Home/About Us, Join, Staff, and navigation behavior.

Version 3.17.6 Add Page immediate restriction:
- Keeps Add Page visible to Page Manager users.
- Non-owner clicks open the Access Restricted modal immediately and do not navigate to Create Page.
- Server-side route and save protections remain in place.

Version 3.17.7 User creation/profile photo fix:
- Made cp_profile_image_allowed_mimes() argument optional so direct MIME validation no longer throws ArgumentCountError.
- Manager can create Author/Editor accounts with or without profile photos.

Version 3.17.8 Portal header profile avatar fix:
- Portal topbar now uses cp_get_user_avatar_html() for the logged-in user, matching the User Management table avatar source.
- Custom profile image attachment is validated as an image before rendering.
- CSS ensures the header/table avatars are circular, fixed 42px, and use object-fit: cover without distortion.
- Fallback to the existing WordPress/Gravatar avatar remains when no custom profile image is set.

Version 3.17.9 Editor analytics access, Editor My Workspace, and Analytics UI:
- Site Kit report requests now execute as the connected platform owner when an authorized portal user is not individually connected, so Editors receive real analytics data.
- Added a separate Editor My Workspace route and sidebar entry immediately after Articles, with Latest Drafts, Latest Edits, and paginated All Drafts across authors.
- Analytics dashboard spacing refinements and Top Content pagination (10 rows per page) with accurate totals.

Version 3.17.10 Editor My Workspace consolidation:
- Replaced the three separate Latest Drafts/Latest Edits/All Drafts tables with one unified article table.
- Unified table includes Draft, Pending Review, and Published articles across all authors.
- Default ordering: Drafts first, then Pending, then Published, each group by most recent modification.
- Single three-dot Actions menu per row; removed separate Edit pencil button.
- Preserved search, status, category filters and 10-per-page pagination.

Version 3.17.11 Profile images excluded from Hero Image picker:
- Profile uploads now mark attachment with _cp_profile_image = 1.
- Idempotent migration marks existing profile attachments.
- Hero Image picker passes cp_exclude_profile and server filter excludes marked attachments.
- Other media pickers unaffected.

Version 3.17.12 Profile exclusion request compatibility fix:
- Server filter now reads cp_exclude_profile from original $_REQUEST with wp_unslash and requires value 1.
- Preserves normal media query behavior when flag absent.

Version 3.17.13 Complete article image picker profile exclusion and Pages Manager cleanup:
- Tiptap Insert Image picker in Create/Edit Article now sets cp_exclude_profile, so profile-only attachments no longer appear while writing articles.
- Legacy Article Builder image block picker now sets cp_exclude_profile as well.
- Renamed the server filter to cp_filter_profile_images_from_article_pickers to reflect that it serves every article picker; the query flag handling itself is unchanged and still tolerates WordPress core stripping the custom argument.
- Page Content (managed Page builder) picker intentionally keeps its previous Media Library behavior.
- Removed the redundant Back to Categories button from the Pages Manager heading; Pages keeps its own sidebar entry and the heading retains Add Page.
