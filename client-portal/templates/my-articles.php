<?php

if (!defined('ABSPATH')) {
    exit;
}

$articles = isset($articles) && is_array($articles) ? $articles : [];
$filters = isset($filters) && is_array($filters) ? $filters : ['search' => '', 'status' => '', 'category' => 0];
$article_page = isset($article_page) ? max(1, absint($article_page)) : 1;
$article_total = isset($article_total) ? absint($article_total) : count($articles);
$article_start = isset($article_start) ? absint($article_start) : 0;
$article_end = isset($article_end) ? absint($article_end) : 0;
$article_max_pages = isset($article_max_pages) ? max(1, absint($article_max_pages)) : 1;
$article_per_page = isset($article_per_page) ? max(1, absint($article_per_page)) : 10;
$article_statuses = isset($article_statuses) && is_array($article_statuses) ? $article_statuses : [];
$article_filter_args = cp_my_articles_filter_args($filters);
$has_filters = '' !== $filters['search'] || '' !== $filters['status'] || $filters['category'];

if (0 === $article_total) {
    $article_count_text = $has_filters
        ? __('No articles match these filters', 'client-portal')
        : __('No articles yet', 'client-portal');
} else {
    $article_count_text = sprintf(
        /* translators: 1: first visible article number, 2: last visible article number, 3: total matching articles */
        __('Showing %1$s-%2$s of %3$s articles', 'client-portal'),
        number_format_i18n($article_start),
        number_format_i18n($article_end),
        number_format_i18n($article_total)
    );
}

$article_status_labels = [
    'publish' => __('Published', 'client-portal'),
    'draft' => __('Draft', 'client-portal'),
    'pending' => __('Pending Review', 'client-portal'),
    'private' => __('Private', 'client-portal'),
];
?>
<?php cp_render_admin_notice($notice); ?>
<div class="cp-page-heading">
    <div>
        <p class="cp-eyebrow"><?php esc_html_e('Content', 'client-portal'); ?></p>
        <h2><?php esc_html_e('My Articles', 'client-portal'); ?></h2>
        <p><?php esc_html_e('Every article written under your account, including unpublished drafts. This workspace is read-only.', 'client-portal'); ?></p>
    </div>
</div>
<section class="cp-card cp-filter-card">
    <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
        <input type="hidden" name="page" value="cp-my-articles">
        <div class="cp-filter-grid">
            <div><label class="form-label" for="cp-my-article-search"><?php esc_html_e('Search my articles', 'client-portal'); ?></label><div class="cp-input-icon"><i class="bi bi-search"></i><input class="form-control" id="cp-my-article-search" name="article_search" value="<?php echo esc_attr($filters['search']); ?>" placeholder="<?php esc_attr_e('Search by title or content', 'client-portal'); ?>"></div></div>
            <div><label class="form-label" for="cp-my-status-filter"><?php esc_html_e('Status', 'client-portal'); ?></label><select class="form-select" id="cp-my-status-filter" name="status"><option value=""><?php esc_html_e('All statuses', 'client-portal'); ?></option><?php foreach ($article_statuses as $article_status) : ?><option value="<?php echo esc_attr($article_status); ?>" <?php selected($filters['status'], $article_status); ?>><?php echo esc_html($article_status_labels[$article_status] ?? ucfirst($article_status)); ?></option><?php endforeach; ?></select></div>
            <div><label class="form-label" for="cp-my-category-filter"><?php esc_html_e('Category', 'client-portal'); ?></label><select class="form-select" id="cp-my-category-filter" name="category"><option value="0"><?php esc_html_e('All categories', 'client-portal'); ?></option><?php foreach ($categories as $category) : ?><option value="<?php echo esc_attr($category->term_id); ?>" <?php selected($filters['category'], $category->term_id); ?>><?php echo esc_html($category->name); ?></option><?php endforeach; ?></select></div>
            <div class="cp-filter-actions"><button class="btn btn-primary" type="submit"><?php esc_html_e('Apply Filters', 'client-portal'); ?></button><a class="btn btn-outline-secondary" href="<?php echo esc_url(cp_admin_url('cp-my-articles')); ?>"><?php esc_html_e('Reset', 'client-portal'); ?></a></div>
        </div>
    </form>
</section>
<section class="cp-card cp-table-card">
    <div class="cp-card-header"><div><h3><?php esc_html_e('My Articles', 'client-portal'); ?></h3><p><?php echo esc_html($article_count_text); ?></p></div></div>
    <div class="table-responsive"><table class="cp-table table"><thead><tr><th><?php esc_html_e('Title', 'client-portal'); ?></th><th><?php esc_html_e('Status', 'client-portal'); ?></th><th><?php esc_html_e('Category', 'client-portal'); ?></th><th><?php esc_html_e('Date', 'client-portal'); ?></th><th><?php esc_html_e('Actions', 'client-portal'); ?></th></tr></thead><tbody>
    <?php if ($articles) : foreach ($articles as $article) : $article_categories = get_the_category($article->ID); ?>
        <tr><td><strong><?php echo esc_html($article->post_title ?: __('Untitled', 'client-portal')); ?></strong></td><td><span class="cp-badge cp-badge-<?php echo esc_attr(cp_status_badge_class($article->post_status)); ?>"><?php echo esc_html($article_status_labels[$article->post_status] ?? ucfirst($article->post_status)); ?></span></td><td><?php echo esc_html($article_categories ? $article_categories[0]->name : __('Uncategorized', 'client-portal')); ?></td><td><?php echo esc_html(get_the_date('', $article)); ?></td><td><div class="cp-actions">
            <?php if ('publish' === $article->post_status) : ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?php echo esc_url(get_permalink($article)); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php esc_attr_e('View published article', 'client-portal'); ?>" title="<?php esc_attr_e('View', 'client-portal'); ?>"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> <?php esc_html_e('View', 'client-portal'); ?></a>
            <?php else : ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?php echo esc_url(cp_admin_url('cp-article-view', ['id' => $article->ID])); ?>" aria-label="<?php esc_attr_e('Preview article', 'client-portal'); ?>" title="<?php esc_attr_e('Preview', 'client-portal'); ?>"><i class="bi bi-eye" aria-hidden="true"></i> <?php esc_html_e('Preview', 'client-portal'); ?></a>
            <?php endif; ?>
        </div></td></tr>
    <?php endforeach; else : ?>
        <tr><td colspan="5" class="cp-empty-state">
            <?php if ($has_filters) : ?>
                <?php esc_html_e('No articles of yours match these filters. Try clearing them.', 'client-portal'); ?>
            <?php else : ?>
                <?php esc_html_e('You have not written any articles yet. Articles you create will appear here, including drafts.', 'client-portal'); ?>
            <?php endif; ?>
        </td></tr>
    <?php endif; ?>
    </tbody></table></div>
    <?php if ($article_max_pages > 1) : ?>
        <?php
        $large_number = 999999999;
        $pagination_args = array_merge(['page' => 'cp-my-articles'], $article_filter_args, ['article_page' => $large_number]);
        $pagination_base = str_replace((string) $large_number, '%#%', add_query_arg($pagination_args, admin_url('admin.php')));
        $pagination_links = paginate_links([
            'base' => $pagination_base,
            'format' => '',
            'current' => $article_page,
            'total' => $article_max_pages,
            'type' => 'array',
            'prev_text' => __('Previous', 'client-portal'),
            'next_text' => __('Next', 'client-portal'),
        ]);
        ?>
        <?php if (!empty($pagination_links)) : ?>
            <nav class="cp-table-pagination" aria-label="<?php esc_attr_e('My Articles pagination', 'client-portal'); ?>">
                <ul class="cp-pagination-list">
                    <?php foreach ($pagination_links as $pagination_link) : ?>
                        <?php
                        $pagination_link = str_replace('class="page-numbers current"', 'class="page-numbers current cp-pagination-current"', $pagination_link);
                        $pagination_link = str_replace('class="page-numbers"', 'class="page-numbers cp-pagination-link"', $pagination_link);
                        $pagination_link = str_replace('class="prev page-numbers"', 'class="prev page-numbers cp-pagination-link"', $pagination_link);
                        $pagination_link = str_replace('class="next page-numbers"', 'class="next page-numbers cp-pagination-link"', $pagination_link);
                        ?>
                        <li><?php echo wp_kses_post($pagination_link); ?></li>
                    <?php endforeach; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
