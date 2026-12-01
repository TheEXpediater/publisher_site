<?php

if (!defined('ABSPATH')) {
    exit;
}

/*
 * Editor My Workspace - an editorial overview for Editor-role accounts.
 *
 * Unlike the Author's own-article workspace, this is not scoped to the
 * signed-in account. It surfaces Draft/Pending articles across all authors
 * so an Editor can review and work on them. Private records are never
 * exposed here.
 */

function cp_is_editor_portal_user($user = null)
{
    if (!$user instanceof WP_User) {
        $user = wp_get_current_user();
    }

    if (!$user instanceof WP_User || !$user->exists()) {
        return false;
    }

    $roles = (array) $user->roles;

    if (array_intersect(['administrator', 'publisher_manager'], $roles)) {
        // Managers/Administrators keep their existing library behaviour.
        return false;
    }

    return in_array('editor', $roles, true);
}

function cp_can_access_editor_workspace($user = null)
{
    if ($user instanceof WP_User) {
        return cp_is_editor_portal_user($user) && user_can($user, 'cp_view_articles');
    }

    if (!is_user_logged_in()) {
        return false;
    }

    return cp_is_editor_portal_user() && cp_current_user_can('cp_view_articles');
}

function cp_editor_workspace_statuses()
{
    return ['publish', 'draft', 'pending'];
}

function cp_editor_workspace_draft_statuses()
{
    return ['draft', 'pending'];
}

function cp_editor_workspace_per_page()
{
    return 10;
}

function cp_editor_workspace_filters()
{
    $status = sanitize_key(cp_get_value('status'));
    if (!in_array($status, cp_editor_workspace_draft_statuses(), true)) {
        $status = '';
    }

    return [
        'search' => sanitize_text_field(cp_get_value('article_search')),
        'status' => $status,
        'category' => absint(cp_get_value('category')),
    ];
}

function cp_editor_workspace_filter_args($filters)
{
    $args = [];

    if (!empty($filters['search'])) {
        $args['article_search'] = $filters['search'];
    }

    if (!empty($filters['status'])) {
        $args['status'] = $filters['status'];
    }

    if (!empty($filters['category'])) {
        $args['category'] = absint($filters['category']);
    }

    return $args;
}

function cp_current_editor_workspace_page()
{
    return max(1, absint(cp_get_value('article_page')));
}

function cp_editor_workspace_query_args($filters, $article_page = 1, $statuses = null, $per_page = null, $orderby = 'date', $order = 'DESC')
{
    if (null === $statuses) {
        $statuses = cp_editor_workspace_draft_statuses();
    }
    if (null === $per_page) {
        $per_page = cp_editor_workspace_per_page();
    }

    $args = [
        'post_type' => 'post',
        'posts_per_page' => $per_page,
        'paged' => max(1, absint($article_page)),
        'post_status' => $statuses,
        'orderby' => $orderby,
        'order' => $order,
        'ignore_sticky_posts' => true,
    ];

    if (!empty($filters['search'])) {
        $args['s'] = $filters['search'];
    }

    if (!empty($filters['status']) && in_array($filters['status'], cp_editor_workspace_draft_statuses(), true)) {
        $args['post_status'] = $filters['status'];
    }

    if (!empty($filters['category'])) {
        $args['cat'] = absint($filters['category']);
    }

    return $args;
}

function cp_editor_workspace_page()
{
    cp_require_portal_capability('cp_view_articles');

    if (!cp_can_access_editor_workspace()) {
        wp_die(
            esc_html__('You do not have permission to access this page.', 'client-portal'),
            '',
            ['response' => 403]
        );
    }

    $filters = cp_editor_workspace_filters();
    $article_page = cp_current_editor_workspace_page();

    // Latest Drafts: newest 5 drafts/pending across authors.
    $latest_drafts_query = new WP_Query(cp_editor_workspace_query_args($filters, 1, cp_editor_workspace_draft_statuses(), 5, 'date', 'DESC'));
    $latest_drafts = $latest_drafts_query->posts;

    // Latest Edits: most recently modified accessible articles.
    $latest_edits_query = new WP_Query(cp_editor_workspace_query_args($filters, 1, cp_editor_workspace_statuses(), 5, 'modified', 'DESC'));
    $latest_edits = $latest_edits_query->posts;

    // All Drafts: paginated main table.
    $all_query = new WP_Query(cp_editor_workspace_query_args($filters, $article_page));
    $max_pages = max(1, (int) $all_query->max_num_pages);

    if ($article_page > $max_pages) {
        wp_reset_postdata();
        $redirect_args = cp_editor_workspace_filter_args($filters);
        if ($max_pages > 1) {
            $redirect_args['article_page'] = $max_pages;
        }
        cp_redirect('cp-editor-workspace', $redirect_args);
    }

    $total_articles = (int) $all_query->found_posts;
    $article_count = count($all_query->posts);
    $article_start = $total_articles > 0 ? (($article_page - 1) * cp_editor_workspace_per_page()) + 1 : 0;
    $article_end = $total_articles > 0 ? min($article_start + $article_count - 1, $total_articles) : 0;

    cp_render_page('editor-workspace', [
        'page_title' => __('My Workspace', 'client-portal'),
        'categories' => get_categories(['hide_empty' => false]),
        'latest_drafts' => $latest_drafts,
        'latest_edits' => $latest_edits,
        'articles' => $all_query->posts,
        'filters' => $filters,
        'article_page' => $article_page,
        'article_per_page' => cp_editor_workspace_per_page(),
        'article_total' => $total_articles,
        'article_start' => $article_start,
        'article_end' => $article_end,
        'article_max_pages' => $max_pages,
        'article_statuses' => cp_editor_workspace_draft_statuses(),
        'notice' => cp_request_notice(),
    ]);

    wp_reset_postdata();
}
