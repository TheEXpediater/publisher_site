<?php

if (!defined('ABSPATH')) {
    exit;
}

/*
 * Editor My Workspace - a single unified article table for Editor-role accounts.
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
    if (!in_array($status, cp_editor_workspace_statuses(), true)) {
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

function cp_editor_workspace_group_ids($filters, $status)
{
    $args = [
        'post_type' => 'post',
        'posts_per_page' => -1,
        'fields' => 'ids',
        'post_status' => $status,
        'orderby' => 'modified',
        'order' => 'DESC',
        'ignore_sticky_posts' => true,
    ];

    if (!empty($filters['search'])) {
        $args['s'] = $filters['search'];
    }

    if (!empty($filters['category'])) {
        $args['cat'] = absint($filters['category']);
    }

    $query = new WP_Query($args);
    $ids = $query->posts;
    wp_reset_postdata();

    return is_array($ids) ? array_values($ids) : [];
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
    $per_page = cp_editor_workspace_per_page();

    // Build the unified ordered ID list: Drafts first, then Pending, then
    // Published, each group ordered by most recent modification.
    $ordered_ids = [];
    if (!empty($filters['status'])) {
        $ordered_ids = cp_editor_workspace_group_ids($filters, $filters['status']);
    } else {
        $ordered_ids = array_merge(
            cp_editor_workspace_group_ids($filters, 'draft'),
            cp_editor_workspace_group_ids($filters, 'pending'),
            cp_editor_workspace_group_ids($filters, 'publish')
        );
    }

    $total_articles = count($ordered_ids);
    $max_pages = max(1, (int) ceil($total_articles / $per_page));

    if ($article_page > $max_pages) {
        $redirect_args = cp_editor_workspace_filter_args($filters);
        if ($max_pages > 1) {
            $redirect_args['article_page'] = $max_pages;
        }
        cp_redirect('cp-editor-workspace', $redirect_args);
    }

    $offset = ($article_page - 1) * $per_page;
    $page_ids = array_slice($ordered_ids, $offset, $per_page);

    $articles = [];
    if (!empty($page_ids)) {
        $q = new WP_Query([
            'post_type' => 'post',
            'post__in' => $page_ids,
            'orderby' => 'post__in',
            'posts_per_page' => count($page_ids),
            'ignore_sticky_posts' => true,
        ]);
        $articles = $q->posts;
        wp_reset_postdata();
    }

    $article_count = count($articles);
    $article_start = $total_articles > 0 ? $offset + 1 : 0;
    $article_end = $total_articles > 0 ? min($offset + $article_count, $total_articles) : 0;

    cp_render_page('editor-workspace', [
        'page_title' => __('My Workspace', 'client-portal'),
        'categories' => get_categories(['hide_empty' => false]),
        'articles' => $articles,
        'filters' => $filters,
        'article_page' => $article_page,
        'article_per_page' => $per_page,
        'article_total' => $total_articles,
        'article_start' => $article_start,
        'article_end' => $article_end,
        'article_max_pages' => $max_pages,
        'article_statuses' => cp_editor_workspace_statuses(),
        'notice' => cp_request_notice(),
    ]);
}
