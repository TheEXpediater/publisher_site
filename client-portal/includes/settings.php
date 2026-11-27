<?php

if (!defined('ABSPATH')) {
    exit;
}

function cp_register_settings()
{
    register_setting('cp_portal_settings_group', 'cp_portal_settings', [
        'type' => 'array',
        'sanitize_callback' => 'cp_sanitize_settings',
        'default' => cp_settings(),
    ]);

    add_settings_section(
        'cp_portal_general',
        __('Publishing preferences', 'client-portal'),
        'cp_settings_section_callback',
        'cp-settings'
    );

    add_settings_field('cp_portal_title', __('Portal title', 'client-portal'), 'cp_portal_title_field', 'cp-settings', 'cp_portal_general');
    add_settings_field('cp_default_status', __('Default article status', 'client-portal'), 'cp_default_status_field', 'cp-settings', 'cp_portal_general');
    add_settings_field('cp_items_per_page', __('Items per page', 'client-portal'), 'cp_items_per_page_field', 'cp-settings', 'cp_portal_general');
    /*
     * The "Author publishing" control was removed in Phase 2. Author accounts
     * no longer hold publish_posts and cp_can_publish_directly() no longer
     * reads this setting, so the toggle could never do anything except imply
     * an ability the role policy forbids. The stored value is preserved (see
     * cp_sanitize_settings()) rather than migrated away.
     */
}

function cp_sanitize_settings($input)
{
    // Server-side authorisation for the settings mutation itself: a crafted
    // options.php request must not be able to write portal settings.
    if (!cp_current_user_can('cp_manage_portal_settings')) {
        return cp_settings();
    }

    $input = is_array($input) ? $input : [];
    $items_per_page = isset($input['items_per_page']) ? absint($input['items_per_page']) : 20;
    $existing = cp_settings();

    return [
        'portal_title' => isset($input['portal_title']) ? sanitize_text_field($input['portal_title']) : 'Enterprise1979 Publisher Portal',
        'default_status' => isset($input['default_status']) ? cp_sanitize_status($input['default_status']) : 'draft',
        'items_per_page' => min(100, max(5, $items_per_page)),
        // Deprecated and inert; preserved verbatim so no data is lost and the
        // value can never be re-enabled through the Settings screen.
        'allow_authors_publish' => empty($existing['allow_authors_publish']) ? 0 : 1,
    ];
}

function cp_settings_section_callback()
{
    echo '<p class="cp-settings-description">' . esc_html__('Control portal branding and the defaults used by the custom article manager.', 'client-portal') . '</p>';
}

function cp_portal_title_field()
{
    $settings = cp_settings();
    ?>
    <input class="form-control" type="text" id="cp-portal-title" name="cp_portal_settings[portal_title]" value="<?php echo esc_attr($settings['portal_title']); ?>" required>
    <?php
}

function cp_default_status_field()
{
    $settings = cp_settings();
    ?>
    <select class="form-select" id="cp-default-status" name="cp_portal_settings[default_status]">
        <option value="draft" <?php selected($settings['default_status'], 'draft'); ?>><?php esc_html_e('Draft', 'client-portal'); ?></option>
        <option value="publish" <?php selected($settings['default_status'], 'publish'); ?>><?php esc_html_e('Published', 'client-portal'); ?></option>
        <option value="private" <?php selected($settings['default_status'], 'private'); ?>><?php esc_html_e('Private', 'client-portal'); ?></option>
    </select>
    <?php
}

function cp_items_per_page_field()
{
    $settings = cp_settings();
    ?>
    <input class="form-control" type="number" id="cp-items-per-page" name="cp_portal_settings[items_per_page]" value="<?php echo esc_attr($settings['items_per_page']); ?>" min="5" max="100" step="1">
    <p class="cp-settings-description mt-2 mb-0"><?php esc_html_e('The Article Library is fixed at 10 articles per page; this setting remains available for other portal lists.', 'client-portal'); ?></p>
    <?php
}

function cp_settings_page()
{
    // Site-wide settings remain Owner-only.
    cp_require_portal_capability('cp_manage_portal_settings');

    $tab = sanitize_key(cp_get_value('tab', 'preferences'));
    if ('activity' === $tab) {
        // Activity Logs have their own capability, separate from settings.
        cp_require_portal_capability('cp_view_activity_logs');
    } else {
        $tab = 'preferences';
    }

    cp_render_settings_screen($tab, 'cp-settings', true);
}

/**
 * Activity Logs have their own portal destination so Manager can review them
 * without holding (or appearing to hold) the Owner-only settings capability.
 */
function cp_activity_logs_page()
{
    cp_require_portal_capability('cp_view_activity_logs');

    cp_render_settings_screen('activity', 'cp-activity', false);
}

/**
 * Shared renderer for the Settings (preferences) and Activity Logs screens.
 * $base_page is the physical portal screen the log links and pagination
 * resolve to, so the same template works for cp-settings and cp-activity.
 */
function cp_render_settings_screen($tab, $base_page, $can_manage_settings)
{
    $tab = in_array($tab, ['preferences', 'activity'], true) ? $tab : 'preferences';
    $base_page = sanitize_key($base_page);
    $is_settings_base = 'cp-settings' === $base_page;

    $data = [
        'page_title' => 'activity' === $tab ? __('Activity Logs', 'client-portal') : __('Settings', 'client-portal'),
        'active_tab' => $tab,
        'settings_base' => $base_page,
        'can_manage_settings' => (bool) $can_manage_settings,
    ];

    if ('activity' === $tab) {
        $filters = cp_activity_log_filters();
        $log_page = max(1, absint(cp_get_value('log_page', 1)));
        $log_data = cp_activity_log_query($filters, $log_page, 10);

        if ($log_page > $log_data['max_pages']) {
            $redirect_args = array_filter([
                'tab' => $is_settings_base ? 'activity' : '',
                'log_date_from' => $filters['date_from'],
                'log_date_to' => $filters['date_to'],
                'log_action' => $filters['action'],
                'log_page' => $log_data['max_pages'],
            ]);
            wp_safe_redirect(cp_admin_url($base_page, $redirect_args));
            exit;
        }

        $data['activity_filters'] = $filters;
        $data['activity_log'] = $log_data;
        $data['activity_actions'] = cp_activity_log_action_labels();
    }

    cp_render_page('settings', $data);
}
