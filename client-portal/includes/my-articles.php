<?php

if (!defined('ABSPATH')) {
    exit;
}

/*
 * My Workspace - the Author's own articles.
 *
 * The shared Article Library stays a publication-wide, read-only listing for
 * Author accounts. This workspace is the opposite: it is scoped to the
 * signed-in account's own posts by authorship, so an Author can find the
 * work they started without the library exposing anyone else's drafts.
 *
 * The visible label is "My Workspace"; the internal route stays
 * `cp-my-articles` so existing links and capability checks keep working.
 *
 * Ownership is resolved from the current session (get_current_user_id()),
 * never from a request parameter and never from a hardcoded user ID.
 */

/**
 * Post statuses the Author's own workspace may show.
 *
 * These are the author's own records only, so unpublished work is included.
 * `trash` and `auto-draft` are deliberately excluded, and so is WordPress
 * `private`: it left the portal's editorial workflow (Draft, Pending Review,
 * Published) and must not resurface as an Author workspace filter.
 */
function cp_my_articles_statuses()
{
    return ['publish', 'draft', 'pending'];
}

/**
 * Whether the current account has an own-article workspace.
 *
 * Only Author-role portal accounts do: Manager, Editor and Owner already
 * browse every article record in the Article Library, so giving them a second
 * own-only list would only duplicate that screen.
 */
function cp_can_access_my_articles($user = null)
{
    if ($user instanceof WP_User) {
        $roles = (array) $user->roles;
        return in_array('author', $roles, true);
    }

    if (!is_user_logged_in()) {
        return false;
    }

    return cp_is_author_portal_user() && cp_current_user_can('cp_view_articles');
}

function cp_my_articles_per_page()
{
    return 10;
}

function cp_my_articles_filters()
{
    $status = sanitize_key(cp_get_value('status'));
    if (!in_array($status, cp_my_articles_statuses(), true)) {
        $status = '';
    }

    return [
        'search' => sanitize_text_field(cp_get_value('article_search')),
        'status' => $status,
        'category' => absint(cp_get_value('category')),
    ];
}

function cp_my_articles_filter_args($filters)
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

function cp_current_my_articles_page()
{
    return max(1, absint(cp_get_value('article_page')));
}

/**
 * The workspace query.
 *
 * `author` is always the current account. A status filter can only ever
 * narrow this list to one of the account's own statuses; it can never widen
 * it to another account.
 */
function cp_my_articles_query_args($filters, $article_page = 1)
{
    return [
        'post_type' => 'post',
        'author' => get_current_user_id(),
        'posts_per_page' => cp_my_articles_per_page(),
        'paged' => max(1, absint($article_page)),
        'post_status' => !empty($filters['status']) && in_array($filters['status'], cp_my_articles_statuses(), true)
            ? $filters['status']
            : cp_my_articles_statuses(),
        'orderby' => 'date',
        'order' => 'DESC',
        's' => !empty($filters['search']) ? $filters['search'] : '',
        'ignore_sticky_posts' => true,
    ] + (!empty($filters['category']) ? ['cat' => absint($filters['category'])] : []);
}

function cp_my_articles_page()
{
    cp_require_portal_capability('cp_view_articles');

    if (!cp_can_access_my_articles()) {
        wp_die(
            esc_html__('You do not have permission to access this page.', 'client-portal'),
            '',
            ['response' => 403]
        );
    }

    $filters = cp_my_articles_filters();
    $article_page = cp_current_my_articles_page();
    $article_query = new WP_Query(cp_my_articles_query_args($filters, $article_page));
    $max_pages = max(1, (int) $article_query->max_num_pages);

    if ($article_page > $max_pages) {
        wp_reset_postdata();
        $redirect_args = cp_my_articles_filter_args($filters);
        if ($max_pages > 1) {
            $redirect_args['article_page'] = $max_pages;
        }
        cp_redirect('cp-my-articles', $redirect_args);
    }

    $total_articles = (int) $article_query->found_posts;
    $article_count = count($article_query->posts);
    $article_start = $total_articles > 0 ? (($article_page - 1) * cp_my_articles_per_page()) + 1 : 0;
    $article_end = $total_articles > 0 ? min($article_start + $article_count - 1, $total_articles) : 0;

    cp_render_page('my-articles', [
        'page_title' => __('My Workspace', 'client-portal'),
        'categories' => get_categories(['hide_empty' => false]),
        'articles' => $article_query->posts,
        'filters' => $filters,
        'article_page' => $article_page,
        'article_per_page' => cp_my_articles_per_page(),
        'article_total' => $total_articles,
        'article_start' => $article_start,
        'article_end' => $article_end,
        'article_max_pages' => $max_pages,
        'article_statuses' => cp_my_articles_statuses(),
        'notice' => cp_request_notice(),
    ]);
    wp_reset_postdata();
}
