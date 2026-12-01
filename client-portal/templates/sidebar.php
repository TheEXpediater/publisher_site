<?php

if (!defined('ABSPATH')) {
    exit;
}

/*
 * Portal navigation is driven entirely by the Phase 1 capabilities, never by
 * a role name or a native WordPress capability. Hiding a link is not the
 * security boundary - every destination re-checks the same capability on the
 * server - but the menu must not advertise modules the account cannot use.
 */
$pages = [
    'cp-dashboard' => ['label' => __('Dashboard', 'client-portal'), 'icon' => 'bi-grid-1x2-fill', 'capability' => 'cp_access_portal'],
    'cp-articles' => ['label' => __('Articles', 'client-portal'), 'icon' => 'bi-journal-text', 'capability' => 'cp_view_articles'],
    'cp-categories' => ['label' => __('Categories', 'client-portal'), 'icon' => 'bi-tags-fill', 'capability' => 'cp_manage_article_categories'],
    'cp-users' => ['label' => __('Users', 'client-portal'), 'icon' => 'bi-people-fill', 'capability' => 'cp_manage_accounts'],
    'cp-analytics' => ['label' => __('Analytics', 'client-portal'), 'icon' => 'bi-bar-chart-fill', 'capability' => 'cp_view_analytics'],
];

// Pages sits immediately above Activity Logs and Settings. Visibility stays
// on the existing page-manager access helper (never a role name).
if (function_exists('cp_can_access_page_manager') && cp_can_access_page_manager()) {
    $pages['cp-pages'] = ['label' => __('Pages', 'client-portal'), 'icon' => 'bi-file-earmark-text', 'capability' => 'read'];
}

$pages['cp-activity'] = ['label' => __('Activity Logs', 'client-portal'), 'icon' => 'bi-clock-history', 'capability' => 'cp_view_activity_logs'];
$pages['cp-settings'] = ['label' => __('Settings', 'client-portal'), 'icon' => 'bi-sliders', 'capability' => 'cp_manage_portal_settings'];
?>
<div class="cp-sidebar-brand">
    <span class="cp-brand-mark" aria-hidden="true">E</span>
    <span class="cp-brand-copy">
        <strong><?php esc_html_e('Enterprise1979', 'client-portal'); ?></strong>
        <small><?php esc_html_e('Publisher Portal', 'client-portal'); ?></small>
    </span>
    <button class="cp-sidebar-close" type="button" data-cp-sidebar-close aria-label="<?php esc_attr_e('Close navigation', 'client-portal'); ?>">
        <i class="bi bi-x-lg" aria-hidden="true"></i>
    </button>
</div>
<button class="cp-sidebar-collapse-toggle" type="button" data-cp-sidebar-collapse aria-controls="cp-sidebar" aria-expanded="true" aria-label="<?php esc_attr_e('Collapse navigation', 'client-portal'); ?>" title="<?php esc_attr_e('Collapse navigation', 'client-portal'); ?>">
    <i class="bi bi-chevron-left" aria-hidden="true"></i>
</button>
<p class="cp-nav-label"><?php esc_html_e('Workspace', 'client-portal'); ?></p>
<nav class="cp-sidebar-nav">
    <?php foreach ($pages as $slug => $item) : ?>
        <?php if (current_user_can($item['capability'])) : ?>
            <a class="cp-nav-link <?php echo esc_attr(cp_is_active_page($slug)); ?>" href="<?php echo esc_url(cp_admin_url($slug)); ?>" aria-current="<?php echo esc_attr(cp_is_active_page($slug) ? 'page' : 'false'); ?>" data-cp-nav-label="<?php echo esc_attr($item['label']); ?>" title="<?php echo esc_attr($item['label']); ?>">
                <i class="bi <?php echo esc_attr($item['icon']); ?>" aria-hidden="true"></i>
                <span><?php echo esc_html($item['label']); ?></span>
            </a>
        <?php endif; ?>

        <?php if ('cp-articles' === $slug && cp_can_access_editor_workspace()) : ?>
            <a class="cp-nav-link <?php echo esc_attr(cp_is_active_page('cp-editor-workspace')); ?>" href="<?php echo esc_url(cp_admin_url('cp-editor-workspace')); ?>" aria-current="<?php echo esc_attr(cp_is_active_page('cp-editor-workspace') ? 'page' : 'false'); ?>" data-cp-nav-label="<?php esc_attr_e('My Workspace', 'client-portal'); ?>" title="<?php esc_attr_e('My Workspace', 'client-portal'); ?>">
                <i class="bi bi-person-workspace" aria-hidden="true"></i>
                <span><?php esc_html_e('My Workspace', 'client-portal'); ?></span>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php if (cp_can_access_my_articles()) : ?>
        <?php /* The Author's own workspace: only the signed-in account's
           articles, including the drafts the shared library never shows them. */ ?>
        <a class="cp-nav-link <?php echo esc_attr(cp_is_active_page('cp-my-articles')); ?>" href="<?php echo esc_url(cp_admin_url('cp-my-articles')); ?>" aria-current="<?php echo esc_attr(cp_is_active_page('cp-my-articles') ? 'page' : 'false'); ?>" data-cp-nav-label="<?php esc_attr_e('My Workspace', 'client-portal'); ?>" title="<?php esc_attr_e('My Workspace', 'client-portal'); ?>">
            <i class="bi bi-person-workspace" aria-hidden="true"></i>
            <span><?php esc_html_e('My Workspace', 'client-portal'); ?></span>
        </a>
    <?php endif; ?>
</nav>
<div class="cp-sidebar-foot">
    <i class="bi bi-shield-check" aria-hidden="true"></i>
    <span><?php esc_html_e('Publication portal', 'client-portal'); ?></span>
</div>
