<?php

/**
 * Publisher Portal role and capability foundation (Phase 1).
 *
 * This file owns:
 *  - the dedicated portal capability names;
 *  - the custom `publisher_manager` (Manager) role;
 *  - the portal capability assignment for the native Editor/Author roles;
 *  - the protected Platform Owner capability grant;
 *  - the versioned, idempotent capability migration (with backup/rollback).
 *
 * Phase 1 only prepares this foundation. It deliberately does NOT convert the
 * existing WordPress-capability checks in the article, category, navigation,
 * page, analytics, activity-log, settings, and user handlers. Those are Phase 2.
 *
 * The protected Platform Owner is identified through the plugin's existing,
 * verified owner logic (cp_is_wordpress_access_user(), driven by the configured
 * CP_WORDPRESS_ACCESS_EMAIL address). Portal capabilities are therefore never
 * added to the global `administrator` role, because doing so would hand them to
 * every Administrator account rather than only to the protected Owner.
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!defined('CP_CAPABILITY_SCHEMA_VERSION')) {
    define('CP_CAPABILITY_SCHEMA_VERSION', '1');
}

/**
 * The custom Manager role slug and its exact display label.
 */
function cp_manager_role_slug()
{
    return 'publisher_manager';
}

function cp_manager_role_label()
{
    return __('Manager', 'client-portal');
}

/**
 * Every dedicated portal capability, with a human-readable label.
 *
 * These names are the permanent capability vocabulary. Do not rename or
 * duplicate them; Phase 2 enforcement must reuse this list.
 */
function cp_portal_capability_labels()
{
    return [
        'cp_access_portal' => __('Access the Publisher Portal', 'client-portal'),
        'cp_view_articles' => __('View articles (read-only)', 'client-portal'),
        'cp_manage_accounts' => __('Manage user accounts', 'client-portal'),
        'cp_view_analytics' => __('View analytics', 'client-portal'),
        'cp_view_activity_logs' => __('View activity logs', 'client-portal'),
        'cp_manage_article_categories' => __('Manage article categories', 'client-portal'),
        'cp_manage_navigation' => __('Manage website navigation', 'client-portal'),
        'cp_manage_pages' => __('Manage website pages', 'client-portal'),
        'cp_manage_portal_settings' => __('Manage portal settings', 'client-portal'),
    ];
}

function cp_portal_capabilities()
{
    return array_keys(cp_portal_capability_labels());
}

function cp_is_portal_capability($capability)
{
    return is_string($capability) && in_array($capability, cp_portal_capabilities(), true);
}

/**
 * Portal capabilities for each managed role.
 *
 * The protected Platform Owner is intentionally absent: the Owner receives all
 * portal capabilities through cp_grant_platform_owner_portal_capabilities(),
 * never through a role definition.
 */
function cp_manager_portal_capabilities()
{
    return [
        'cp_access_portal',
        'cp_view_articles',
        'cp_manage_accounts',
        'cp_view_analytics',
        'cp_view_activity_logs',
        'cp_manage_article_categories',
        'cp_manage_navigation',
        'cp_manage_pages',
    ];
}

function cp_editor_portal_capabilities()
{
    return [
        'cp_access_portal',
        'cp_view_articles',
        'cp_view_analytics',
        'cp_manage_article_categories',
    ];
}

function cp_author_portal_capabilities()
{
    return [
        'cp_access_portal',
        'cp_view_articles',
    ];
}

/**
 * Native capabilities the Manager must never hold.
 *
 * Manager works through the portal. Its management permissions are the
 * cp_* capabilities above, so it is denied WordPress administration, plugin
 * and theme management, user/role administration, and every article, page,
 * and taxonomy editing capability.
 */
function cp_manager_forbidden_native_capabilities()
{
    return [
        // WordPress administration / site settings.
        'manage_options',
        'update_core',
        'update_plugins',
        'update_themes',
        'update_dashboard',
        'edit_dashboard',
        'export',
        'import',
        'unfiltered_html',
        'unfiltered_upload',
        'manage_links',
        'manage_widgets',
        'edit_theme_options',
        // Plugins and themes.
        'install_plugins',
        'activate_plugins',
        'edit_plugins',
        'delete_plugins',
        'switch_themes',
        'edit_themes',
        'delete_themes',
        // Users and roles.
        'list_users',
        'create_users',
        'edit_users',
        'delete_users',
        'promote_users',
        'remove_users',
        // Articles.
        'edit_posts',
        'publish_posts',
        'edit_others_posts',
        'edit_published_posts',
        'edit_private_posts',
        'delete_posts',
        'delete_published_posts',
        'delete_private_posts',
        'delete_others_posts',
        'read_private_posts',
        // Pages.
        'edit_pages',
        'publish_pages',
        'edit_others_pages',
        'edit_published_pages',
        'edit_private_pages',
        'delete_pages',
        'delete_published_pages',
        'delete_private_pages',
        'delete_others_pages',
        'read_private_pages',
        // Categories / taxonomy administration.
        'manage_categories',
        'assign_terms',
        'edit_terms',
        'delete_terms',
    ];
}

/**
 * Native capabilities the Author must not hold.
 *
 * Only the draft-creation/editing capabilities are retained, per the agreed
 * policy that Authors cannot publish or edit published articles.
 */
function cp_author_denied_native_capabilities()
{
    return [
        'publish_posts',
        'edit_published_posts',
        'delete_published_posts',
        'edit_others_posts',
        'delete_others_posts',
        'edit_private_posts',
        'delete_private_posts',
        'read_private_posts',
        'edit_pages',
        'publish_pages',
        'edit_others_pages',
        'delete_pages',
        'manage_categories',
    ];
}

/**
 * Native capabilities the Author keeps, ensured by the migration in case a
 * prior customisation removed them.
 */
function cp_author_required_native_capabilities()
{
    return [
        'read',
        'edit_posts',
        'delete_posts',
        'upload_files',
    ];
}

function cp_manager_required_native_capabilities()
{
    return [
        'read',
        'upload_files',
    ];
}

/**
 * The complete set of role capability changes this migration owns.
 *
 * Only capabilities listed here are ever added or removed. Unrelated
 * capabilities on native roles are left untouched.
 */
function cp_portal_role_capability_changes()
{
    return [
        cp_manager_role_slug() => [
            'add' => array_merge(
                cp_manager_portal_capabilities(),
                cp_manager_required_native_capabilities()
            ),
            'remove' => cp_manager_forbidden_native_capabilities(),
        ],
        'editor' => [
            'add' => cp_editor_portal_capabilities(),
            'remove' => [],
        ],
        'author' => [
            'add' => array_merge(
                cp_author_portal_capabilities(),
                cp_author_required_native_capabilities()
            ),
            'remove' => cp_author_denied_native_capabilities(),
        ],
    ];
}

function cp_capability_schema_option_key()
{
    return 'cp_portal_capability_schema_version';
}

function cp_role_capability_backup_option_key()
{
    return 'cp_portal_role_capability_backup';
}

/**
 * The protected Platform Owner.
 *
 * Wraps the plugin's existing, verified owner-identification logic so the rest
 * of the foundation has one canonical name for "the Owner". This does not
 * invent a new identity mechanism and must never be replaced with a role-name
 * or hardcoded-account check.
 */
function cp_is_protected_platform_owner($user = null)
{
    return cp_is_wordpress_access_user($user);
}

/**
 * Grant every portal capability to the protected Owner only.
 *
 * Implemented as a user_has_cap filter rather than add_cap() on the global
 * `administrator` role: other Administrator accounts must not inherit the
 * Owner's portal permissions.
 */
function cp_grant_platform_owner_portal_capabilities($allcaps, $caps, $args, $user)
{
    if (!$user instanceof WP_User || empty($caps)) {
        return $allcaps;
    }

    $requested = array_intersect((array) $caps, cp_portal_capabilities());
    if (empty($requested)) {
        return $allcaps;
    }

    if (!cp_is_protected_platform_owner($user)) {
        return $allcaps;
    }

    foreach ($requested as $capability) {
        $allcaps[$capability] = true;
    }

    return $allcaps;
}
add_filter('user_has_cap', 'cp_grant_platform_owner_portal_capabilities', 10, 4);

/**
 * Can the given (or current) account access the Publisher Portal at all?
 */
function cp_user_can_access_portal($user = null)
{
    if (!$user instanceof WP_User) {
        $user = wp_get_current_user();
    }

    if (!$user instanceof WP_User || !$user->exists() || !is_user_logged_in()) {
        return false;
    }

    return user_can($user, 'cp_access_portal');
}

/**
 * Check a single portal capability for the current account.
 *
 * Thin, intentionally-named wrapper over current_user_can() so Phase 2 can
 * enforce portal permissions without duplicating cap-string literals.
 */
function cp_current_user_can($capability, ...$args)
{
    if (!cp_is_portal_capability($capability)) {
        return false;
    }

    return current_user_can($capability, ...$args);
}

/**
 * Require a portal capability, returning a 403 rather than silently hiding UI.
 */
function cp_require_portal_capability($capability, ...$args)
{
    if (!cp_current_user_can($capability, ...$args)) {
        wp_die(
            esc_html__('You do not have permission to access this page.', 'client-portal'),
            '',
            ['response' => 403]
        );
    }
}

/**
 * Whether a role exists and is a real registered WordPress role.
 */
function cp_role_exists($role)
{
    $role = sanitize_key($role);
    $wp_role = get_role($role);

    return $wp_role instanceof WP_Role && $wp_role->name === $role;
}

/**
 * Is the stored schema current, every managed role present, and every managed
 * capability in its intended state?
 *
 * This is the cheap, per-request guard that keeps the migration from writing
 * to the database on every page load. It also detects a deleted Manager role
 * or a manually altered capability so the migration can repair it safely.
 */
function cp_portal_roles_are_current()
{
    if (get_option(cp_capability_schema_option_key()) !== CP_CAPABILITY_SCHEMA_VERSION) {
        return false;
    }

    foreach (cp_portal_role_capability_changes() as $role_slug => $changes) {
        $role = get_role($role_slug);
        if (!$role instanceof WP_Role) {
            return false;
        }

        foreach ($changes['add'] as $capability) {
            if (empty($role->capabilities[$capability])) {
                return false;
            }
        }

        foreach ($changes['remove'] as $capability) {
            if (!empty($role->capabilities[$capability])) {
                return false;
            }
        }
    }

    return true;
}

/**
 * Record the pre-migration capability state once.
 *
 * Only the capabilities this migration owns are recorded, and only the first
 * time; re-running the migration must never overwrite the original values.
 */
function cp_record_role_capability_backup()
{
    if (false !== get_option(cp_role_capability_backup_option_key(), false)) {
        return false;
    }

    $backup = [
        'schema_version' => CP_CAPABILITY_SCHEMA_VERSION,
        'recorded_at' => time(),
        'manager_role_existed' => cp_role_exists(cp_manager_role_slug()),
        'roles' => [],
    ];

    foreach (cp_portal_role_capability_changes() as $role_slug => $changes) {
        $role = get_role($role_slug);
        if (!$role instanceof WP_Role) {
            continue;
        }

        $capabilities = array_unique(array_merge($changes['add'], $changes['remove']));
        foreach ($capabilities as $capability) {
            $backup['roles'][$role_slug][$capability] = !empty($role->capabilities[$capability]);
        }
    }

    return add_option(cp_role_capability_backup_option_key(), $backup, '', false);
}

/**
 * Apply the role capability changes.
 *
 * Returns a per-role list of what was actually written, so the migration is
 * auditable and repeated runs report an empty change set.
 */
function cp_apply_role_capability_changes()
{
    $report = [
        'added' => [],
        'removed' => [],
        'missing_roles' => [],
    ];

    foreach (cp_portal_role_capability_changes() as $role_slug => $changes) {
        $role = get_role($role_slug);
        if (!$role instanceof WP_Role) {
            $report['missing_roles'][] = $role_slug;
            continue;
        }

        foreach ($changes['add'] as $capability) {
            if (empty($role->capabilities[$capability])) {
                $role->add_cap($capability);
                $report['added'][$role_slug][] = $capability;
            }
        }

        foreach ($changes['remove'] as $capability) {
            if (!empty($role->capabilities[$capability])) {
                $role->remove_cap($capability);
                $report['removed'][$role_slug][] = $capability;
            }
        }
    }

    return $report;
}

/**
 * Install/repair the portal roles and capabilities.
 *
 * Idempotent: identical state produces no writes and reports `skipped`.
 * Never touches user accounts, user meta, passwords, or unrelated roles.
 */
function cp_install_portal_roles($force = false)
{
    $result = [
        'skipped' => false,
        'created_role' => false,
        'backup_recorded' => false,
        'schema_version' => CP_CAPABILITY_SCHEMA_VERSION,
        'added' => [],
        'removed' => [],
        'missing_roles' => [],
    ];

    if (!$force && cp_portal_roles_are_current()) {
        $result['skipped'] = true;
        return $result;
    }

    $result['backup_recorded'] = cp_record_role_capability_backup();

    if (!cp_role_exists(cp_manager_role_slug())) {
        // A newly created role already holds exactly the intended caps; any
        // forbidden native caps are then removed by the change pass below.
        add_role(
            cp_manager_role_slug(),
            cp_manager_role_label(),
            array_fill_keys(
                array_merge(
                    cp_manager_portal_capabilities(),
                    cp_manager_required_native_capabilities()
                ),
                true
            )
        );
        $result['created_role'] = true;
    }

    $changes = cp_apply_role_capability_changes();
    $result['added'] = $changes['added'];
    $result['removed'] = $changes['removed'];
    $result['missing_roles'] = $changes['missing_roles'];

    update_option(cp_capability_schema_option_key(), CP_CAPABILITY_SCHEMA_VERSION, false);

    return $result;
}

/**
 * Run the migration on normal plugin loads (not just activation), because an
 * already-active plugin never fires its activation hook when its files update.
 */
function cp_maybe_install_portal_roles()
{
    if (cp_portal_roles_are_current()) {
        return;
    }

    cp_install_portal_roles();
}
add_action('plugins_loaded', 'cp_maybe_install_portal_roles', 11);

/**
 * Restore the pre-migration capability state.
 *
 * Documented rollback path (see PHASE-1-ROLE-FOUNDATION-REPORT.md). Removes
 * the portal capabilities and restores native role capabilities from the
 * recorded backup. The Manager role itself is only removed when no account
 * still uses it, so rollback can never orphan a user's role.
 */
function cp_rollback_portal_role_changes()
{
    $backup = get_option(cp_role_capability_backup_option_key(), []);
    if (!is_array($backup) || empty($backup['roles'])) {
        return new WP_Error(
            'cp_no_role_backup',
            __('No role capability backup is available to restore.', 'client-portal')
        );
    }

    $restored = [];

    foreach ($backup['roles'] as $role_slug => $capabilities) {
        $role = get_role($role_slug);
        if (!$role instanceof WP_Role || !is_array($capabilities)) {
            continue;
        }

        foreach ($capabilities as $capability => $was_granted) {
            if ($was_granted) {
                $role->add_cap($capability);
            } else {
                $role->remove_cap($capability);
            }
        }

        $restored[$role_slug] = array_keys($capabilities);
    }

    $manager_removed = false;
    $manager_stripped = false;
    if (empty($backup['manager_role_existed']) && cp_role_exists(cp_manager_role_slug())) {
        $manager_users = get_users([
            'role' => cp_manager_role_slug(),
            'fields' => 'ID',
            'number' => 1,
        ]);

        if (empty($manager_users)) {
            remove_role(cp_manager_role_slug());
            $manager_removed = true;
        } else {
            /*
             * The role did not exist before the migration but an account now
             * holds it, so it must not be deleted. Strip the portal
             * capabilities this migration added, leaving the harmless native
             * `read`/`upload_files` grants so the account is not locked out of
             * WordPress entirely. Documented in the Phase 1 report.
             */
            $manager_role = get_role(cp_manager_role_slug());
            if ($manager_role instanceof WP_Role) {
                foreach (cp_portal_capabilities() as $capability) {
                    if (!empty($manager_role->capabilities[$capability])) {
                        $manager_role->remove_cap($capability);
                    }
                }
                $manager_stripped = true;
            }
        }
    }

    delete_option(cp_capability_schema_option_key());

    return [
        'restored' => $restored,
        'manager_role_removed' => $manager_removed,
        'manager_role_stripped' => $manager_stripped,
    ];
}

/**
 * Migration preview.
 *
 * Reports account counts by role and the protected Owner identity without
 * exposing passwords or unnecessary personal data. Deliberately does not
 * change any account: reassignment is a manual, Owner-approved operation.
 */
function cp_capability_migration_preview()
{
    $counts = count_users();
    $available = isset($counts['avail_roles']) && is_array($counts['avail_roles']) ? $counts['avail_roles'] : [];

    $owner = get_user_by('email', cp_wordpress_access_email());
    $owner_id = $owner instanceof WP_User ? absint($owner->ID) : 0;

    $administrators = isset($available['administrator']) ? absint($available['administrator']) : 0;
    $other_administrators = max(0, $administrators - ($owner_id && in_array('administrator', (array) $owner->roles, true) ? 1 : 0));

    $known_roles = ['administrator', 'publisher_manager', 'editor', 'author'];
    $other_roles = 0;
    foreach ($available as $role_slug => $total) {
        if (!in_array($role_slug, $known_roles, true)) {
            $other_roles += absint($total);
        }
    }

    $backup = get_option(cp_role_capability_backup_option_key(), []);

    return [
        'schema_version_current' => get_option(cp_capability_schema_option_key(), ''),
        'schema_version_target' => CP_CAPABILITY_SCHEMA_VERSION,
        'is_current' => cp_portal_roles_are_current(),
        'roles_present' => [
            'administrator' => cp_role_exists('administrator'),
            'publisher_manager' => cp_role_exists(cp_manager_role_slug()),
            'editor' => cp_role_exists('editor'),
            'author' => cp_role_exists('author'),
        ],
        'account_counts' => [
            'protected_owner' => $owner_id ? 1 : 0,
            'other_administrators' => $other_administrators,
            'managers' => isset($available['publisher_manager']) ? absint($available['publisher_manager']) : 0,
            'editors' => isset($available['editor']) ? absint($available['editor']) : 0,
            'authors' => isset($available['author']) ? absint($available['author']) : 0,
            'other_roles' => $other_roles,
            'total' => isset($counts['total_users']) ? absint($counts['total_users']) : 0,
        ],
        'protected_owner' => $owner_id
            ? [
                'id' => $owner_id,
                'user_login' => $owner->user_login,
                'role' => isset($owner->roles[0]) ? $owner->roles[0] : '',
            ]
            : null,
        'backup_recorded' => is_array($backup) && !empty($backup['recorded_at']),
        'backup_recorded_at' => is_array($backup) && !empty($backup['recorded_at']) ? absint($backup['recorded_at']) : 0,
    ];
}
