<?php

if (!defined('ABSPATH')) {
    exit;
}

$article = isset($article) && $article instanceof WP_Post ? $article : null;
$article_blocks = isset($article_blocks) ? (string) $article_blocks : '';
$article_hero = isset($article_hero) && is_array($article_hero) ? $article_hero : [];
$article_categories = isset($article_categories) && is_array($article_categories) ? $article_categories : [];
$article_public_permalink = $article && 'publish' === $article->post_status ? get_permalink($article) : '';
?>
<?php cp_render_admin_notice(isset($notice) ? $notice : null); ?>
<div class="cp-page-heading">
    <div>
        <p class="cp-eyebrow"><?php esc_html_e('Article', 'client-portal'); ?></p>
        <h2><?php echo esc_html($article ? ($article->post_title ?: __('Untitled', 'client-portal')) : __('Article not found', 'client-portal')); ?></h2>
        <p><?php esc_html_e('Read-only article details. Article actions stay on the Articles screen.', 'client-portal'); ?></p>
    </div>
    <div class="cp-actions">
        <?php if ($article_public_permalink) : ?>
            <a class="btn btn-outline-secondary" href="<?php echo esc_url($article_public_permalink); ?>" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> <?php esc_html_e('Open on site', 'client-portal'); ?></a>
        <?php endif; ?>
        <a class="btn btn-outline-secondary" href="<?php echo esc_url(cp_admin_url('cp-articles')); ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i> <?php esc_html_e('Back to Articles', 'client-portal'); ?></a>
    </div>
</div>
<?php if ($article) : ?>
    <section class="cp-card cp-article-view-card">
        <div class="cp-article-view-meta">
            <span class="cp-badge cp-badge-<?php echo esc_attr(cp_status_badge_class($article->post_status)); ?>"><?php echo esc_html(ucfirst($article->post_status)); ?></span>
            <span><?php echo esc_html(cp_get_article_display_author($article)); ?></span>
            <span aria-hidden="true">&middot;</span>
            <time datetime="<?php echo esc_attr(get_the_date('c', $article)); ?>"><?php echo esc_html(get_the_date('', $article)); ?></time>
            <?php if (!empty($article_categories)) : ?>
                <span aria-hidden="true">&middot;</span>
                <span><?php echo esc_html($article_categories[0]->name); ?></span>
            <?php endif; ?>
        </div>
        <?php if (!empty($article_hero['preview_url'])) : ?>
            <div class="cp-article-view-hero"><img src="<?php echo esc_url($article_hero['preview_url']); ?>" alt="" loading="lazy" decoding="async"></div>
        <?php endif; ?>
        <div class="cp-article-view-content">
            <?php if ('' !== trim($article_blocks)) : ?>
                <?php echo wp_kses_post($article_blocks); ?>
            <?php else : ?>
                <p class="cp-empty-state"><?php esc_html_e('This article has no content blocks yet.', 'client-portal'); ?></p>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
