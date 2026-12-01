<?php

if (!defined('ABSPATH')) {
    exit;
}

$latest_drafts = isset($latest_drafts) && is_array($latest_drafts) ? $latest_drafts : [];
$latest_edits = isset($latest_edits) && is_array($latest_edits) ? $latest_edits : [];
$articles = isset($articles) && is_array($articles) ? $articles : [];
$filters = isset($filters) && is_array($filters) ? $filters : ['search' => '', 'status' => '', 'category' => 0];
$article_page = isset($article_page) ? max(1, absint($article_page)) : 1;
$article_total = isset($article_total) ? absint($article_total) : count($articles);
$article_start = isset($article_start) ? absint($article_start) : 0;
$article_end = isset($article_end) ? absint($article_end) : 0;
$article_max_pages = isset($article_max_pages) ? max(1, absint($article_max_pages)) : 1;
$article_per_page = isset($article_per_page) ? max(1, absint($article_per_page)) : 10;
$article_statuses = isset($article_statuses) && is_array($article_statuses) ? $article_statuses : [];
$article_filter_args = cp_editor_workspace_filter_args($filters);
$has_filters = '' !== $filters['search'] || '' !== $filters['status'] || $filters['category'];

$can_create_article = current_user_can('edit_posts');
$can_publish_article = cp_can_publish_directly();
$can_delete_articles = current_user_can('delete_posts');

$article_status_labels = [
    'publish' => __('Published', 'client-portal'),
    'draft' => __('Draft', 'client-portal'),
    'pending' => __('Pending Review', 'client-portal'),
];

function cp_editor_workspace_author_name($article) {
    $name = get_the_author_meta('display_name', $article->post_author);
    return $name ? $name : __('Unknown author', 'client-portal');
}
?>
<?php cp_render_admin_notice($notice); ?>
<div class="cp-page-heading">
    <div>
        <p class="cp-eyebrow"><?php esc_html_e('Content', 'client-portal'); ?></p>
        <h2><?php esc_html_e('My Workspace', 'client-portal'); ?></h2>
        <p><?php esc_html_e('Editorial overview of drafts and recent edits across the publication.', 'client-portal'); ?></p>
    </div>
    <?php if ($can_create_article) : ?>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a class="btn btn-primary cp-create-article-button" href="<?php echo esc_url(cp_admin_url('cp-article-create')); ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> <?php esc_html_e('Create Article', 'client-portal'); ?></a>
        </div>
    <?php endif; ?>
</div>

<!-- Section 1: Latest Drafts -->
<section class="cp-card cp-table-card">
    <div class="cp-card-header"><div><h3><?php esc_html_e('Latest Drafts', 'client-portal'); ?></h3><p><?php esc_html_e('Most recently created or submitted drafts across all authors.', 'client-portal'); ?></p></div></div>
    <div class="table-responsive"><table class="cp-table table"><thead><tr><th><?php esc_html_e('Title', 'client-portal'); ?></th><th><?php esc_html_e('Author', 'client-portal'); ?></th><th><?php esc_html_e('Category', 'client-portal'); ?></th><th><?php esc_html_e('Status', 'client-portal'); ?></th><th><?php esc_html_e('Created', 'client-portal'); ?></th><th><?php esc_html_e('Modified', 'client-portal'); ?></th><th><?php esc_html_e('Actions', 'client-portal'); ?></th></tr></thead><tbody>
    <?php if ($latest_drafts) : foreach ($latest_drafts as $article) : $article_categories = get_the_category($article->ID); $can_edit_article = cp_can_edit_article_record($article); ?>
        <tr>
            <td><strong><?php echo esc_html($article->post_title ?: __('Untitled', 'client-portal')); ?></strong></td>
            <td><?php echo esc_html(cp_editor_workspace_author_name($article)); ?></td>
            <td><?php echo esc_html($article_categories ? $article_categories[0]->name : __('Uncategorized', 'client-portal')); ?></td>
            <td><span class="cp-badge cp-badge-<?php echo esc_attr(cp_status_badge_class($article->post_status)); ?>"><?php echo esc_html($article_status_labels[$article->post_status] ?? ucfirst($article->post_status)); ?></span></td>
            <td><?php echo esc_html(get_the_date('', $article)); ?></td>
            <td><?php echo esc_html(get_the_modified_date('', $article)); ?></td>
            <td><div class="cp-actions">
                <?php if ($can_edit_article) : ?><a class="btn btn-sm btn-outline-primary" href="<?php echo esc_url(cp_admin_url('cp-article-edit', ['id' => $article->ID])); ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a><?php endif; ?>
                <div class="dropdown">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <?php if ($can_edit_article) : ?><li><a class="dropdown-item" href="<?php echo esc_url(cp_admin_url('cp-article-view', ['id' => $article->ID])); ?>"><i class="bi bi-eye" aria-hidden="true"></i> <?php esc_html_e('Preview', 'client-portal'); ?></a></li><?php endif; ?>
                        <?php if ('draft' === $article->post_status && $can_publish_article && $can_edit_article) : ?>
                            <li><a class="dropdown-item" data-cp-confirm="<?php echo esc_attr__('Are you sure you want to publish this draft article?', 'client-portal'); ?>" href="<?php echo esc_url(wp_nonce_url(add_query_arg(['action' => 'cp_publish_article', 'id' => $article->ID], admin_url('admin-post.php')), 'cp_publish_article_' . $article->ID)); ?>"><i class="bi bi-send-check" aria-hidden="true"></i> <?php esc_html_e('Publish', 'client-portal'); ?></a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div></td>
        </tr>
    <?php endforeach; else : ?>
        <tr><td colspan="7" class="cp-empty-state"><?php esc_html_e('No draft articles yet.', 'client-portal'); ?></td></tr>
    <?php endif; ?>
    </tbody></table></div>
</section>

<!-- Section 2: Latest Edits -->
<section class="cp-card cp-table-card">
    <div class="cp-card-header"><div><h3><?php esc_html_e('Latest Edits', 'client-portal'); ?></h3><p><?php esc_html_e('Most recently modified articles you can access.', 'client-portal'); ?></p></div></div>
    <div class="table-responsive"><table class="cp-table table"><thead><tr><th><?php esc_html_e('Title', 'client-portal'); ?></th><th><?php esc_html_e('Author', 'client-portal'); ?></th><th><?php esc_html_e('Status', 'client-portal'); ?></th><th><?php esc_html_e('Last Modified', 'client-portal'); ?></th><th><?php esc_html_e('Actions', 'client-portal'); ?></th></tr></thead><tbody>
    <?php if ($latest_edits) : foreach ($latest_edits as $article) : $can_edit_article = cp_can_edit_article_record($article); ?>
        <tr>
            <td><strong><?php echo esc_html($article->post_title ?: __('Untitled', 'client-portal')); ?></strong></td>
            <td><?php echo esc_html(cp_editor_workspace_author_name($article)); ?></td>
            <td><span class="cp-badge cp-badge-<?php echo esc_attr(cp_status_badge_class($article->post_status)); ?>"><?php echo esc_html($article_status_labels[$article->post_status] ?? ucfirst($article->post_status)); ?></span></td>
            <td><?php echo esc_html(get_the_modified_date('', $article)); ?></td>
            <td><div class="cp-actions">
                <?php if ($can_edit_article) : ?><a class="btn btn-sm btn-outline-primary" href="<?php echo esc_url(cp_admin_url('cp-article-edit', ['id' => $article->ID])); ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a><?php endif; ?>
                <?php if ('publish' === $article->post_status) : ?><a class="btn btn-sm btn-outline-secondary" href="<?php echo esc_url(get_permalink($article)); ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i></a><?php endif; ?>
            </div></td>
        </tr>
    <?php endforeach; else : ?>
        <tr><td colspan="5" class="cp-empty-state"><?php esc_html_e('No recently modified articles.', 'client-portal'); ?></td></tr>
    <?php endif; ?>
    </tbody></table></div>
</section>

<!-- Section 3: All Drafts -->
<section class="cp-card cp-filter-card">
    <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
        <input type="hidden" name="page" value="cp-editor-workspace">
        <div class="cp-filter-grid">
            <div><label class="form-label" for="cp-ew-search"><?php esc_html_e('Search articles', 'client-portal'); ?></label><div class="cp-input-icon"><i class="bi bi-search"></i><input class="form-control" id="cp-ew-search" name="article_search" value="<?php echo esc_attr($filters['search']); ?>" placeholder="<?php esc_attr_e('Search by title or content', 'client-portal'); ?>"></div></div>
            <div><label class="form-label" for="cp-ew-status"><?php esc_html_e('Status', 'client-portal'); ?></label><select class="form-select" id="cp-ew-status" name="status"><option value=""><?php esc_html_e('All drafts', 'client-portal'); ?></option><?php foreach ($article_statuses as $article_status) : ?><option value="<?php echo esc_attr($article_status); ?>" <?php selected($filters['status'], $article_status); ?>><?php echo esc_html($article_status_labels[$article_status] ?? ucfirst($article_status)); ?></option><?php endforeach; ?></select></div>
            <div><label class="form-label" for="cp-ew-category"><?php esc_html_e('Category', 'client-portal'); ?></label><select class="form-select" id="cp-ew-category" name="category"><option value="0"><?php esc_html_e('All categories', 'client-portal'); ?></option><?php foreach ($categories as $category) : ?><option value="<?php echo esc_attr($category->term_id); ?>" <?php selected($filters['category'], $category->term_id); ?>><?php echo esc_html($category->name); ?></option><?php endforeach; ?></select></div>
            <div class="cp-filter-actions"><button class="btn btn-primary" type="submit"><?php esc_html_e('Apply Filters', 'client-portal'); ?></button><a class="btn btn-outline-secondary" href="<?php echo esc_url(cp_admin_url('cp-editor-workspace')); ?>"><?php esc_html_e('Reset', 'client-portal'); ?></a></div>
        </div>
    </form>
</section>

<section class="cp-card cp-table-card">
    <div class="cp-card-header"><div><h3><?php esc_html_e('All Drafts', 'client-portal'); ?></h3><p><?php
        if (0 === $article_total) {
            echo esc_html($has_filters ? __('No articles match these filters', 'client-portal') : __('No draft articles yet', 'client-portal'));
        } else {
            printf(esc_html__('Showing %1$s-%2$s of %3$s articles', 'client-portal'), number_format_i18n($article_start), number_format_i18n($article_end), number_format_i18n($article_total));
        }
    ?></p></div></div>
    <div class="table-responsive"><table class="cp-table table"><thead><tr><th><?php esc_html_e('Title', 'client-portal'); ?></th><th><?php esc_html_e('Author', 'client-portal'); ?></th><th><?php esc_html_e('Category', 'client-portal'); ?></th><th><?php esc_html_e('Status', 'client-portal'); ?></th><th><?php esc_html_e('Created', 'client-portal'); ?></th><th><?php esc_html_e('Modified', 'client-portal'); ?></th><th><?php esc_html_e('Actions', 'client-portal'); ?></th></tr></thead><tbody>
    <?php if ($articles) : foreach ($articles as $article) : $article_categories = get_the_category($article->ID); $can_edit_article = cp_can_edit_article_record($article); ?>
        <tr>
            <td><strong><?php echo esc_html($article->post_title ?: __('Untitled', 'client-portal')); ?></strong></td>
            <td><?php echo esc_html(cp_editor_workspace_author_name($article)); ?></td>
            <td><?php echo esc_html($article_categories ? $article_categories[0]->name : __('Uncategorized', 'client-portal')); ?></td>
            <td><span class="cp-badge cp-badge-<?php echo esc_attr(cp_status_badge_class($article->post_status)); ?>"><?php echo esc_html($article_status_labels[$article->post_status] ?? ucfirst($article->post_status)); ?></span></td>
            <td><?php echo esc_html(get_the_date('', $article)); ?></td>
            <td><?php echo esc_html(get_the_modified_date('', $article)); ?></td>
            <td><div class="cp-actions">
                <?php if ($can_edit_article) : ?><a class="btn btn-sm btn-outline-primary" href="<?php echo esc_url(cp_admin_url('cp-article-edit', ['id' => $article->ID])); ?>"><i class="bi bi-pencil" aria-hidden="true"></i></a><?php endif; ?>
                <div class="dropdown">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-three-dots-vertical" aria-hidden="true"></i></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <?php if ('publish' === $article->post_status) : ?>
                            <li><a class="dropdown-item" href="<?php echo esc_url(get_permalink($article)); ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> <?php esc_html_e('View', 'client-portal'); ?></a></li>
                        <?php else : ?>
                            <li><a class="dropdown-item" href="<?php echo esc_url(cp_admin_url('cp-article-view', ['id' => $article->ID])); ?>"><i class="bi bi-eye" aria-hidden="true"></i> <?php esc_html_e('Preview', 'client-portal'); ?></a></li>
                        <?php endif; ?>
                        <?php if (in_array($article->post_status, ['draft', 'pending'], true) && $can_publish_article && $can_edit_article) : ?>
                            <li><a class="dropdown-item" data-cp-confirm="<?php echo esc_attr__('Are you sure you want to publish this draft article?', 'client-portal'); ?>" href="<?php echo esc_url(wp_nonce_url(add_query_arg(['action' => 'cp_publish_article', 'id' => $article->ID], admin_url('admin-post.php')), 'cp_publish_article_' . $article->ID)); ?>"><i class="bi bi-send-check" aria-hidden="true"></i> <?php esc_html_e('Publish', 'client-portal'); ?></a></li>
                        <?php endif; ?>
                        <?php if ($can_delete_articles && current_user_can('delete_post', $article->ID)) : ?>
                            <li><a class="dropdown-item text-danger" data-cp-confirm="<?php echo esc_attr__('Are you sure you want to delete this article?', 'client-portal'); ?>" data-cp-confirm-tone="danger" href="<?php echo esc_url(wp_nonce_url(add_query_arg(['action' => 'delete', 'id' => $article->ID], cp_admin_url('cp-articles')), 'cp_delete_article_' . $article->ID)); ?>"><i class="bi bi-trash" aria-hidden="true"></i> <?php esc_html_e('Delete', 'client-portal'); ?></a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div></td>
        </tr>
    <?php endforeach; else : ?>
        <tr><td colspan="7" class="cp-empty-state"><?php esc_html_e('No draft articles match these filters.', 'client-portal'); ?></td></tr>
    <?php endif; ?>
    </tbody></table></div>
    <?php if ($article_max_pages > 1) : ?>
        <?php
        $large_number = 999999999;
        $pagination_args = array_merge(['page' => 'cp-editor-workspace'], $article_filter_args, ['article_page' => $large_number]);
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
            <nav class="cp-table-pagination" aria-label="<?php esc_attr_e('Editor workspace pagination', 'client-portal'); ?>">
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
