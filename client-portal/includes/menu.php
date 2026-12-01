<?php

if (!defined('ABSPATH')) {
    exit;
}

function cp_register_admin_menu()
{
    add_menu_page(
        __('Enterprise1979 Publisher Portal', 'client-portal'),
        __('Enterprise1979 Publisher Portal', 'client-portal'),
        // The whole portal is gated on the dedicated portal capability so that
        // accounts without portal access (subscribers/contributors) never see
        // the top-level menu at all.
        'cp_access_portal',
        'cp-dashboard',
        'cp_dashboard_page',
        'dashicons-media-document',
        58
    );

    add_submenu_page('cp-dashboard', __('Dashboard', 'client-portal'), __('Dashboard', 'client-portal'), 'cp_access_portal', 'cp-dashboard', 'cp_dashboard_page');
    // Articles is read-only for Manager, which holds cp_view_articles but not
    // the native edit_posts that the create/edit screens still require.
    add_submenu_page('cp-dashboard', __('Articles', 'client-portal'), __('Articles', 'client-portal'), 'cp_view_articles', 'cp-articles', 'cp_articles_page');
    // My Workspace is the Author's own-article workspace. It is a hidden screen
    // (parent null) reached from the custom portal sidebar; the callback itself
    // requires an Author portal account, so Manager, Editor and Owner keep
    // their existing library-only workspace. The route slug stays
    // `cp-my-articles` so existing links and access rules are unchanged.
    add_submenu_page(null, __('My Workspace', 'client-portal'), __('My Workspace', 'client-portal'), 'cp_view_articles', 'cp-my-articles', 'cp_my_articles_page');
    // Editor My Workspace is a separate editorial overview for Editor-role
    // accounts. Hidden screen (parent null); the callback enforces the
    // Editor-only access check.
    add_submenu_page(null, __('My Workspace', 'client-portal'), __('My Workspace', 'client-portal'), 'cp_view_articles', 'cp-editor-workspace', 'cp_editor_workspace_page');
    add_submenu_page(null, __('Create Article', 'client-portal'), __('Create Article', 'client-portal'), 'edit_posts', 'cp-article-create', 'cp_article_create_page');
    add_submenu_page(null, __('Edit Article', 'client-portal'), __('Edit Article', 'client-portal'), 'edit_posts', 'cp-article-edit', 'cp_article_edit_page');
    add_submenu_page(null, __('View Article', 'client-portal'), __('View Article', 'client-portal'), 'cp_view_articles', 'cp-article-view', 'cp_article_view_page');
    add_submenu_page('cp-dashboard', __('Categories', 'client-portal'), __('Categories', 'client-portal'), 'cp_manage_article_categories', 'cp-categories', 'cp_categories_page');
    // Pages / Edit Page are hidden screens (parent null) whose real gate is
    // cp_require_page_manager_access() / cp_user_can_edit_page() in their
    // callbacks: Manager and Administrator-level accounts both need to open
    // the list and the per-Page editor, while Home/About Us stay owner-only.
    // Add Page remains strictly cp_manage_pages.
    add_submenu_page(null, __('Pages', 'client-portal'), __('Pages', 'client-portal'), 'read', 'cp-pages', 'cp_pages_page');
    add_submenu_page(null, __('Add Page', 'client-portal'), __('Add Page', 'client-portal'), 'cp_manage_pages', 'cp-page-create', 'cp_page_create_page');
    add_submenu_page(null, __('Edit Page', 'client-portal'), __('Edit Page', 'client-portal'), 'read', 'cp-page-edit', 'cp_page_edit_page');
    add_submenu_page('cp-dashboard', __('Users', 'client-portal'), __('Users', 'client-portal'), 'cp_manage_accounts', 'cp-users', 'cp_users_page');
    add_submenu_page('cp-dashboard', __('Analytics', 'client-portal'), __('Analytics', 'client-portal'), 'cp_view_analytics', 'cp-analytics', 'cp_analytics_page');
    // Activity Logs is a separate destination because Manager may review logs
    // without holding the Owner-only site settings capability.
    add_submenu_page('cp-dashboard', __('Activity Logs', 'client-portal'), __('Activity Logs', 'client-portal'), 'cp_view_activity_logs', 'cp-activity', 'cp_activity_logs_page');
    add_submenu_page('cp-dashboard', __('Settings', 'client-portal'), __('Settings', 'client-portal'), 'cp_manage_portal_settings', 'cp-settings', 'cp_settings_page');
}

function cp_hide_default_admin_menus()
{
    if (!cp_is_portal_only_user()) {
        return;
    }

    global $menu;

    foreach ((array) $menu as $item) {
        $slug = isset($item[2]) ? $item[2] : '';
        if ('cp-dashboard' !== $slug) {
            remove_menu_page($slug);
        }
    }
}

function cp_portal_parent_menu($parent_file)
{
    if (in_array(cp_current_page(), ['cp-article-create', 'cp-article-edit', 'cp-article-view', 'cp-my-articles', 'cp-editor-workspace', 'cp-pages', 'cp-page-create', 'cp-page-edit'], true)) {
        return 'cp-dashboard';
    }

    return $parent_file;
}

function cp_portal_submenu_highlight($submenu_file)
{
    if (in_array(cp_current_page(), ['cp-article-create', 'cp-article-edit', 'cp-article-view'], true)) {
        return 'cp-articles';
    }

    // My Articles sits under the Articles section for accounts that have it.
    if ('cp-my-articles' === cp_current_page()) {
        return 'cp-my-articles';
    }

    // Editor My Workspace uses the same sidebar slot as the Author's.
    if ('cp-editor-workspace' === cp_current_page()) {
        return 'cp-editor-workspace';
    }

    // Pages is reached from the Categories screen (templates/categories.php's
    // "Pages" button) rather than its own sidebar entry, so highlight
    // Categories as the active section while managing Pages too.
    if (in_array(cp_current_page(), ['cp-pages', 'cp-page-create', 'cp-page-edit'], true)) {
        return 'cp-categories';
    }

    return $submenu_file;
}
