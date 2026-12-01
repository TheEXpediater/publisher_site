<?php

if (!defined('ABSPATH')) {
    exit;
}

/*
 * Create Article workspace.
 *
 * This template intentionally does not reuse templates/article-builder.php:
 * the shared builder stays the Edit Article experience, while Create Article
 * is the new two-stage (Details / Write) workspace. The submitted field names,
 * nonce, save action and server-side handler are unchanged.
 */

$hero_image = isset($article_data['hero_image']) && is_array($article_data['hero_image'])
    ? wp_parse_args(
        $article_data['hero_image'],
        [
            'source' => 'none',
            'attachment_id' => 0,
            'url' => '',
            'preview_url' => '',
        ]
    )
    : ['source' => 'none', 'attachment_id' => 0, 'url' => '', 'preview_url' => ''];

$hero_source = in_array($hero_image['source'], ['media', 'url', 'none'], true) ? $hero_image['source'] : 'none';

$homepage_feature = isset($article_data['homepage_feature']) && is_array($article_data['homepage_feature'])
    ? wp_parse_args(
        $article_data['homepage_feature'],
        [
            'can_manage' => false,
            'is_featured' => false,
            'current_id' => 0,
            'current_title' => '',
        ]
    )
    : [
        'can_manage' => false,
        'is_featured' => false,
        'current_id' => 0,
        'current_title' => '',
    ];

$can_manage_homepage_feature = !empty($homepage_feature['can_manage']);
$is_homepage_featured = !empty($homepage_feature['is_featured']);
$current_homepage_feature_title = sanitize_text_field((string) $homepage_feature['current_title']);

$author = isset($article_data['author']) && is_array($article_data['author'])
    ? wp_parse_args(
        $article_data['author'],
        [
            'mode' => 'account',
            'user_id' => get_current_user_id(),
            'custom' => '',
            'display_name' => wp_get_current_user()->display_name,
            'can_edit' => false,
        ]
    )
    : cp_get_article_author_editor_data($article);

$author_accounts = isset($author_accounts) && is_array($author_accounts) ? $author_accounts : [];
$author_mode = 'custom' === $author['mode'] ? 'custom' : 'account';
$author_user_id = absint($author['user_id']);
$author_custom = cp_sanitize_article_custom_author($author['custom']);
$author_display_name = sanitize_text_field((string) $author['display_name']);
$can_edit_author = !empty($author['can_edit']);
$author_avatar = 'account' === $author_mode && $author_user_id ? get_avatar($author_user_id, 44, '', $author_display_name) : '';

$status = cp_sanitize_status($article_data['status']);
$selected_category = absint($article_data['category']);

/*
 * Create Article and Edit Article share this workspace. The only differences
 * are the form target, the labels, and the preloaded document body.
 */
$editor_mode = isset($editor_mode) && 'edit' === $editor_mode ? 'edit' : 'create';
$is_edit_mode = 'edit' === $editor_mode;
$editor_article_id = isset($editor_article_id) ? absint($editor_article_id) : 0;
$editor_article_modified = isset($editor_article_modified) ? (string) $editor_article_modified : '';
$editor_content = isset($editor_content) ? (string) $editor_content : '';
$form_action = $is_edit_mode
    ? cp_admin_url('cp-article-edit', ['id' => $editor_article_id])
    : cp_admin_url('cp-article-create');
$workspace_title = $is_edit_mode ? __('Edit Article', 'client-portal') : __('Create Article', 'client-portal');
$initial_save_label = $is_edit_mode ? __('Save Changes', 'client-portal') : (cp_can_publish_directly() ? __('Save Article', 'client-portal') : __('Save Draft', 'client-portal'));
$font_choices = function_exists('cp_article_editor_font_families') ? cp_article_editor_font_families() : [];
$text_color_choices = function_exists('cp_article_editor_text_colors') ? cp_article_editor_text_colors() : [];
$highlight_choices = function_exists('cp_article_editor_highlight_colors') ? cp_article_editor_highlight_colors() : [];
?>
<?php cp_render_admin_notice($notice); ?>
<div class="cp-create-article" data-cp-create-root data-cp-mode="<?php echo esc_attr($editor_mode); ?>" data-cp-article-id="<?php echo esc_attr($editor_article_id); ?>" data-cp-article-modified="<?php echo esc_attr($editor_article_modified); ?>">
    <form class="cp-create-form" id="cp-create-article-form" method="post" action="<?php echo esc_url($form_action); ?>" novalidate>
        <?php wp_nonce_field('cp_save_article_builder', 'cp_article_builder_nonce'); ?>
        <input type="hidden" name="cp_article_builder_action" value="save">
        <input type="hidden" name="cp_article_blocks" id="cp-article-blocks" value="">

        <header class="cp-create-head">
            <div class="cp-create-head-text">
                <nav class="cp-create-breadcrumb" aria-label="<?php esc_attr_e('Breadcrumb', 'client-portal'); ?>">
                    <a href="<?php echo esc_url(cp_admin_url('cp-articles')); ?>"><?php esc_html_e('Articles', 'client-portal'); ?></a>
                    <span aria-hidden="true">/</span>
                    <span aria-current="page"><?php echo esc_html($workspace_title); ?></span>
                </nav>
                <div class="cp-create-title-row">
                    <h2><?php echo esc_html($workspace_title); ?></h2>
                    <span class="cp-save-state" data-cp-save-state data-state="unsaved"><?php esc_html_e('Unsaved', 'client-portal'); ?></span>
                </div>
            </div>
            <div class="cp-create-head-actions">
                <a class="btn btn-outline-secondary" href="<?php echo esc_url(cp_admin_url('cp-articles')); ?>"><?php esc_html_e('Cancel', 'client-portal'); ?></a>
                <button type="submit" class="btn btn-primary cp-save-button" data-cp-save-button>
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <span data-cp-save-label><?php echo esc_html($initial_save_label); ?></span>
                </button>
            </div>
        </header>

        <div class="cp-create-tabs" role="tablist" aria-label="<?php esc_attr_e('Create article steps', 'client-portal'); ?>">
            <button type="button" class="cp-create-tab is-active" role="tab" id="cp-create-tab-details" aria-controls="cp-create-panel-details" aria-selected="true" data-cp-tab="details">
                <span class="cp-create-tab-index" aria-hidden="true">1</span>
                <span><?php esc_html_e('Details', 'client-portal'); ?></span>
            </button>
            <button type="button" class="cp-create-tab" role="tab" id="cp-create-tab-write" aria-controls="cp-create-panel-write" aria-selected="false" tabindex="-1" data-cp-tab="write">
                <span class="cp-create-tab-index" aria-hidden="true">2</span>
                <span><?php esc_html_e('Write', 'client-portal'); ?></span>
            </button>
        </div>

        <section class="cp-create-panel cp-details-panel" id="cp-create-panel-details" role="tabpanel" aria-labelledby="cp-create-tab-details" tabindex="0" data-cp-panel="details">
            <div class="cp-details-grid">
                <div class="cp-details-main">
                    <h3 class="cp-details-heading"><?php esc_html_e('Article Details', 'client-portal'); ?></h3>
                    <p class="cp-details-subheading"><?php esc_html_e('Add the basic information about your article.', 'client-portal'); ?></p>

                    <div class="cp-field">
                        <label class="cp-label" for="cp-builder-title"><?php esc_html_e('Article title', 'client-portal'); ?></label>
                        <input type="text" class="cp-input cp-input-title" id="cp-builder-title" name="title" value="<?php echo esc_attr($article_data['title']); ?>" placeholder="<?php esc_attr_e('Enter your article headline...', 'client-portal'); ?>" required autocomplete="off" aria-describedby="cp-title-error">
                        <p class="cp-field-error" id="cp-title-error" data-cp-error-for="title" hidden><?php esc_html_e('Enter an article title before saving.', 'client-portal'); ?></p>
                    </div>

                    <div class="cp-field">
                        <label class="cp-label" for="cp-builder-excerpt"><?php esc_html_e('Excerpt', 'client-portal'); ?></label>
                        <textarea class="cp-input cp-textarea" id="cp-builder-excerpt" name="excerpt" rows="5" placeholder="<?php esc_attr_e('Write a short introduction to your article...', 'client-portal'); ?>"><?php echo esc_textarea($article_data['excerpt']); ?></textarea>
                        <div class="cp-field-foot">
                            <span><?php esc_html_e('A plain summary used on article cards and listings.', 'client-portal'); ?></span>
                            <span class="cp-field-count" data-cp-excerpt-count aria-live="polite"></span>
                        </div>
                    </div>

                    <div class="cp-field-row">
                        <div class="cp-field">
                            <label class="cp-label" for="cp-builder-category"><?php esc_html_e('Category', 'client-portal'); ?></label>
                            <select class="cp-input cp-select" id="cp-builder-category" name="category">
                                <option value="0"><?php esc_html_e('Uncategorized', 'client-portal'); ?></option>
                                <?php foreach ($categories as $category) : ?>
                                    <option value="<?php echo esc_attr($category->term_id); ?>" <?php selected($selected_category, $category->term_id); ?>><?php echo esc_html($category->name); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="cp-field">
                            <label class="cp-label" for="cp-builder-status"><?php esc_html_e('Status', 'client-portal'); ?></label>
                            <select class="cp-input cp-select" id="cp-builder-status" name="status" data-cp-status>
                                <option value="draft" <?php selected($status, 'draft'); ?>><?php esc_html_e('Draft', 'client-portal'); ?></option>
                                <?php if (cp_can_publish_directly()) : ?>
                                    <option value="publish" <?php selected($status, 'publish'); ?>><?php esc_html_e('Published', 'client-portal'); ?></option>
                                    <option value="private" <?php selected($status, 'private'); ?>><?php esc_html_e('Private', 'client-portal'); ?></option>
                                <?php endif; ?>
                            </select>
                            <p class="cp-field-help">
                                <?php
                                echo cp_can_publish_directly()
                                    ? esc_html__('Publishing puts this article on the public site immediately.', 'client-portal')
                                    : esc_html__('Your account can save drafts. An editor reviews and publishes them.', 'client-portal');
                                ?>
                            </p>
                        </div>
                    </div>
                </div>

                <aside class="cp-details-side">
                    <div class="cp-side-card" data-cp-hero-image data-hero-source="<?php echo esc_attr($hero_source); ?>">
                        <div class="cp-side-card-head">
                            <h3><?php esc_html_e('Hero image', 'client-portal'); ?></h3>
                            <span class="cp-side-card-hint" tabindex="0" title="<?php esc_attr_e('Used on article cards and category listings.', 'client-portal'); ?>"><i class="bi bi-info-circle" aria-hidden="true"></i><span class="cp-visually-hidden-label"><?php esc_html_e('Used on article cards and category listings.', 'client-portal'); ?></span></span>
                        </div>
                        <div class="cp-hero-preview" data-cp-hero-preview<?php if ('' === (string) $hero_image['preview_url']) : ?> hidden<?php endif; ?>>
                            <?php if ('' !== (string) $hero_image['preview_url']) : ?>
                                <img src="<?php echo esc_url($hero_image['preview_url']); ?>" alt="">
                            <?php endif; ?>
                        </div>
                        <p class="cp-hero-empty" data-cp-hero-empty<?php if ('' !== (string) $hero_image['preview_url']) : ?> hidden<?php endif; ?>><?php esc_html_e('No hero image selected.', 'client-portal'); ?></p>

                        <div class="cp-segmented" role="group" aria-label="<?php esc_attr_e('Hero image source', 'client-portal'); ?>">
                            <label><input type="radio" name="hero_image_source" value="media" data-cp-hero-source <?php checked($hero_source, 'media'); ?>> <span><?php esc_html_e('Media', 'client-portal'); ?></span></label>
                            <label><input type="radio" name="hero_image_source" value="url" data-cp-hero-source <?php checked($hero_source, 'url'); ?>> <span><?php esc_html_e('URL', 'client-portal'); ?></span></label>
                            <label><input type="radio" name="hero_image_source" value="none" data-cp-hero-source <?php checked($hero_source, 'none'); ?>> <span><?php esc_html_e('None', 'client-portal'); ?></span></label>
                        </div>

                        <input type="hidden" name="hero_attachment_id" value="<?php echo esc_attr($hero_image['attachment_id']); ?>" data-cp-hero-attachment>

                        <div class="cp-hero-media" data-cp-hero-media<?php if ('media' !== $hero_source) : ?> hidden<?php endif; ?>>
                            <button type="button" class="btn btn-outline-primary btn-sm cp-hero-select" data-cp-hero-select>
                                <i class="bi bi-images" aria-hidden="true"></i>
                                <span data-cp-hero-select-label><?php echo esc_html((int) $hero_image['attachment_id'] > 0 ? __('Replace image', 'client-portal') : __('Select image', 'client-portal')); ?></span>
                            </button>
                        </div>

                        <div class="cp-hero-url" data-cp-hero-url-panel<?php if ('url' !== $hero_source) : ?> hidden<?php endif; ?>>
                            <label class="cp-label" for="cp-hero-image-url"><?php esc_html_e('Image URL', 'client-portal'); ?></label>
                            <input type="url" class="cp-input" id="cp-hero-image-url" name="hero_image_url" value="<?php echo esc_attr($hero_image['url']); ?>" data-cp-hero-url placeholder="https://" aria-describedby="cp-hero-error">
                        </div>

                        <button type="button" class="cp-link-button" data-cp-hero-remove<?php if ('none' === $hero_source) : ?> hidden<?php endif; ?>><?php esc_html_e('Remove image', 'client-portal'); ?></button>
                        <p class="cp-field-error" id="cp-hero-error" data-cp-error-for="hero" hidden></p>
                    </div>

                    <?php if ($can_manage_homepage_feature) : ?>
                        <div class="cp-side-card">
                            <input type="hidden" name="homepage_featured_article" value="0">
                            <label class="cp-feature-toggle" for="cp-homepage-featured-article">
                                <input type="checkbox" role="switch" aria-checked="<?php echo esc_attr($is_homepage_featured ? 'true' : 'false'); ?>" id="cp-homepage-featured-article" name="homepage_featured_article" value="1" data-cp-homepage-feature <?php checked($is_homepage_featured); ?>>
                                <span class="cp-feature-toggle-track" aria-hidden="true"><span class="cp-feature-toggle-knob"></span></span>
                                <span class="cp-feature-toggle-label"><?php esc_html_e('Homepage feature', 'client-portal'); ?></span>
                            </label>
                            <p class="cp-feature-help"><?php esc_html_e('Show this article as the main story on the homepage.', 'client-portal'); ?></p>
                            <?php if ($is_homepage_featured) : ?>
                                <span class="cp-feature-badge"><?php esc_html_e('Currently featured', 'client-portal'); ?></span>
                            <?php elseif ('' !== $current_homepage_feature_title) : ?>
                                <?php /* translators: %s: Current landing-page featured article title. */ ?>
                                <p class="cp-feature-current"><?php printf(esc_html__('Current: %s', 'client-portal'), esc_html($current_homepage_feature_title)); ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="cp-side-card cp-author-card" data-cp-author-field>
                        <h3><?php esc_html_e('Author', 'client-portal'); ?></h3>
                        <div class="cp-author-row">
                            <span class="cp-author-avatar" aria-hidden="true">
                                <?php if ('' !== $author_avatar) : ?>
                                    <?php echo wp_kses_post($author_avatar); ?>
                                <?php else : ?>
                                    <i class="bi bi-person"></i>
                                <?php endif; ?>
                            </span>
                            <div class="cp-author-identity">
                                <strong data-cp-author-display-text><?php echo esc_html($author_display_name); ?></strong>
                                <small data-cp-author-help><?php echo esc_html('custom' === $author_mode ? __('Typed author name', 'client-portal') : __('Linked to a WordPress account', 'client-portal')); ?></small>
                            </div>
                            <button type="button" class="cp-link-button" data-cp-author-edit <?php disabled(!$can_edit_author); ?> title="<?php echo esc_attr($can_edit_author ? __('Change the article author', 'client-portal') : __('Only editors and administrators may change the author.', 'client-portal')); ?>"><?php esc_html_e('Change', 'client-portal'); ?></button>
                        </div>
                        <input type="hidden" name="article_author_mode" value="<?php echo esc_attr($author_mode); ?>" data-cp-author-mode>
                        <input type="hidden" name="article_author_user_id" value="<?php echo esc_attr($author_user_id); ?>" data-cp-author-user-id>
                        <input type="hidden" name="article_author_custom" value="<?php echo esc_attr($author_custom); ?>" data-cp-author-custom>
                        <input type="hidden" data-cp-author-display value="<?php echo esc_attr($author_display_name); ?>">
                    </div>
                </aside>
            </div>
        </section>

        <section class="cp-create-panel cp-write-panel" id="cp-create-panel-write" role="tabpanel" aria-labelledby="cp-create-tab-write" tabindex="0" data-cp-panel="write" hidden>
            <p class="cp-editor-alert" data-cp-editor-error role="alert" hidden></p>
            <p class="cp-editor-alert" data-cp-editor-fallback role="alert" hidden><?php esc_html_e('The visual editor could not start in this browser. Your text can still be written and saved in the plain-text area below.', 'client-portal'); ?></p>
            <div class="cp-editor-alert" data-cp-restore-banner role="status" hidden>
                <span><?php esc_html_e('Your previous unsaved copy was restored.', 'client-portal'); ?></span>
                <button type="button" class="cp-link-button" data-cp-discard-restore><?php esc_html_e('Discard', 'client-portal'); ?></button>
            </div>

            <div class="cp-editor-toolbar" data-cp-toolbar role="toolbar" aria-label="<?php esc_attr_e('Article formatting', 'client-portal'); ?>" aria-controls="cp-doc-editor" hidden>
                <div class="cp-toolbar-group">
                    <label class="cp-toolbar-label" for="cp-toolbar-block"><?php esc_html_e('Text style', 'client-portal'); ?></label>
                    <select class="cp-toolbar-select cp-toolbar-block" id="cp-toolbar-block" data-cp-cmd="block" data-cp-tooltip="<?php esc_attr_e('Text style', 'client-portal'); ?>">
                        <option value="paragraph"><?php esc_html_e('Normal text', 'client-portal'); ?></option>
                        <?php for ($heading_level = 1; $heading_level <= 6; $heading_level++) : ?>
                            <?php /* translators: %d: heading level. */ ?>
                            <option value="<?php echo esc_attr($heading_level); ?>"><?php printf(esc_html__('Heading %d', 'client-portal'), absint($heading_level)); ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="cp-toolbar-separator" role="presentation"></div>
                <div class="cp-toolbar-group">
                    <label class="cp-toolbar-label" for="cp-toolbar-font"><?php esc_html_e('Font family', 'client-portal'); ?></label>
                    <select class="cp-toolbar-select cp-toolbar-select-font" id="cp-toolbar-font" data-cp-font-select data-cp-tooltip="<?php esc_attr_e('Font family', 'client-portal'); ?>">
                        <option value=""><?php esc_html_e('Default font', 'client-portal'); ?></option>
                        <?php foreach ($font_choices as $font_choice) : ?>
                            <option value="<?php echo esc_attr($font_choice); ?>" style="font-family: <?php echo esc_attr($font_choice); ?>;"><?php echo esc_html(strtok($font_choice, ',')); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="cp-toolbar-group cp-toolbar-size-group">
                    <label class="cp-toolbar-label" for="cp-toolbar-size"><?php esc_html_e('Font size', 'client-portal'); ?></label>
                    <button type="button" class="cp-toolbar-button cp-size-step" data-cp-size-step="-1" aria-label="<?php esc_attr_e('Decrease font size', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Decrease font size', 'client-portal'); ?>"><i class="bi bi-dash-lg" aria-hidden="true"></i></button>
                    <input type="text" class="cp-toolbar-size-input" id="cp-toolbar-size" data-cp-size-input value="17" inputmode="numeric" autocomplete="off" maxlength="2" aria-label="<?php esc_attr_e('Font size in pixels', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Font size', 'client-portal'); ?>">
                    <button type="button" class="cp-toolbar-button cp-size-step" data-cp-size-step="1" aria-label="<?php esc_attr_e('Increase font size', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Increase font size', 'client-portal'); ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                </div>
                <div class="cp-toolbar-separator" role="presentation"></div>
                <div class="cp-toolbar-group">
                    <button type="button" class="cp-toolbar-button" data-cp-cmd="bold" aria-label="<?php esc_attr_e('Bold', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Bold', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-type-bold" aria-hidden="true"></i></button>
                    <button type="button" class="cp-toolbar-button" data-cp-cmd="italic" aria-label="<?php esc_attr_e('Italic', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Italic', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-type-italic" aria-hidden="true"></i></button>
                    <button type="button" class="cp-toolbar-button" data-cp-cmd="underline" aria-label="<?php esc_attr_e('Underline', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Underline', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-type-underline" aria-hidden="true"></i></button>
                </div>
                <div class="cp-toolbar-group">
                    <div class="cp-toolbar-popover-wrap">
                        <button type="button" class="cp-toolbar-button cp-color-button" data-cp-color-button aria-haspopup="true" aria-expanded="false" aria-controls="cp-color-palette" aria-label="<?php esc_attr_e('Text color', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Text color', 'client-portal'); ?>">
                            <span class="cp-color-glyph" aria-hidden="true">A<span class="cp-color-bar" data-cp-color-swatch></span></span>
                        </button>
                        <div class="cp-toolbar-popover cp-palette-popover" id="cp-color-palette" data-cp-color-palette role="group" aria-label="<?php esc_attr_e('Text color', 'client-portal'); ?>" hidden>
                            <p class="cp-popover-title"><?php esc_html_e('Text color', 'client-portal'); ?></p>
                            <div class="cp-palette-grid">
                                <?php foreach ($text_color_choices as $color_value => $color_label) : ?>
                                    <button type="button" class="cp-palette-swatch" data-cp-color="<?php echo esc_attr($color_value); ?>" style="background: <?php echo esc_attr($color_value); ?>;" title="<?php echo esc_attr($color_label); ?>" aria-label="<?php echo esc_attr($color_label); ?>" aria-pressed="false"></button>
                                <?php endforeach; ?>
                                <button type="button" class="cp-palette-swatch cp-palette-reset" data-cp-color="" title="<?php esc_attr_e('Reset to default', 'client-portal'); ?>" aria-label="<?php esc_attr_e('Reset to default text color', 'client-portal'); ?>"><i class="bi bi-slash-circle" aria-hidden="true"></i></button>
                            </div>
                        </div>
                    </div>
                    <div class="cp-toolbar-popover-wrap">
                        <button type="button" class="cp-toolbar-button cp-highlight-button" data-cp-highlight-button aria-haspopup="true" aria-expanded="false" aria-controls="cp-highlight-palette" aria-label="<?php esc_attr_e('Highlight color', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Highlight color', 'client-portal'); ?>">
                            <span class="cp-highlight-glyph" aria-hidden="true"><i class="bi bi-highlighter"></i><span class="cp-highlight-bar" data-cp-highlight-swatch></span></span>
                        </button>
                        <div class="cp-toolbar-popover cp-palette-popover" id="cp-highlight-palette" data-cp-highlight-palette role="group" aria-label="<?php esc_attr_e('Highlight color', 'client-portal'); ?>" hidden>
                            <p class="cp-popover-title"><?php esc_html_e('Highlight', 'client-portal'); ?></p>
                            <div class="cp-palette-grid">
                                <?php foreach ($highlight_choices as $highlight_value => $highlight_label) : ?>
                                    <button type="button" class="cp-palette-swatch" data-cp-highlight="<?php echo esc_attr($highlight_value); ?>" style="background: <?php echo esc_attr($highlight_value); ?>;" title="<?php echo esc_attr($highlight_label); ?>" aria-label="<?php echo esc_attr($highlight_label); ?>" aria-pressed="false"></button>
                                <?php endforeach; ?>
                                <button type="button" class="cp-palette-swatch cp-palette-reset" data-cp-highlight="" title="<?php esc_attr_e('Remove highlight', 'client-portal'); ?>" aria-label="<?php esc_attr_e('Remove highlight', 'client-portal'); ?>"><i class="bi bi-slash-circle" aria-hidden="true"></i></button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="cp-toolbar-separator" role="presentation"></div>
                <div class="cp-toolbar-group" role="group" aria-label="<?php esc_attr_e('Text alignment', 'client-portal'); ?>">
                    <button type="button" class="cp-toolbar-button" data-cp-cmd="alignLeft" aria-label="<?php esc_attr_e('Align left', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Align left', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-text-left" aria-hidden="true"></i></button>
                    <button type="button" class="cp-toolbar-button" data-cp-cmd="alignCenter" aria-label="<?php esc_attr_e('Align centre', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Align centre', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-text-center" aria-hidden="true"></i></button>
                    <button type="button" class="cp-toolbar-button" data-cp-cmd="alignRight" aria-label="<?php esc_attr_e('Align right', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Align right', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-text-right" aria-hidden="true"></i></button>
                    <button type="button" class="cp-toolbar-button" data-cp-cmd="alignJustify" aria-label="<?php esc_attr_e('Justify', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Justify', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-justify" aria-hidden="true"></i></button>
                </div>
                <div class="cp-toolbar-separator" role="presentation"></div>
                <div class="cp-toolbar-group">
                    <button type="button" class="cp-toolbar-button cp-toolbar-list" data-cp-cmd="bulletList" aria-label="<?php esc_attr_e('Bulleted list', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Bulleted list', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-list-ul" aria-hidden="true"></i></button>
                    <button type="button" class="cp-toolbar-button cp-toolbar-list" data-cp-cmd="orderedList" aria-label="<?php esc_attr_e('Numbered list', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Numbered list', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-list-ol" aria-hidden="true"></i></button>
                    <button type="button" class="cp-toolbar-button" data-cp-cmd="blockquote" aria-label="<?php esc_attr_e('Quote', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Quote', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-quote" aria-hidden="true"></i></button>
                </div>
                <div class="cp-toolbar-separator" role="presentation"></div>
                <div class="cp-toolbar-group">
                    <button type="button" class="cp-toolbar-button" data-cp-cmd="link" aria-label="<?php esc_attr_e('Add link', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Add link', 'client-portal'); ?>"><i class="bi bi-link-45deg" aria-hidden="true"></i></button>
                    <button type="button" class="cp-toolbar-button" data-cp-cmd="unlink" aria-label="<?php esc_attr_e('Remove link', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Remove link', 'client-portal'); ?>" disabled><i class="bi bi-slash-circle" aria-hidden="true"></i></button>
                </div>
                <div class="cp-toolbar-separator" role="presentation"></div>
                <div class="cp-toolbar-group">
                    <button type="button" class="cp-toolbar-button" data-cp-cmd="image" aria-label="<?php esc_attr_e('Insert image', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Insert image', 'client-portal'); ?>"><i class="bi bi-image" aria-hidden="true"></i></button>
                    <button type="button" class="cp-toolbar-button" data-cp-cmd="video" aria-label="<?php esc_attr_e('Insert video', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Insert video', 'client-portal'); ?>"><i class="bi bi-play-circle" aria-hidden="true"></i></button>
                </div>
                <div class="cp-toolbar-separator" role="presentation"></div>
                <div class="cp-toolbar-group cp-insert-group">
                    <button type="button" class="cp-toolbar-button cp-toolbar-button-wide" data-cp-insert-toggle aria-expanded="false" aria-haspopup="true" aria-controls="cp-insert-menu" data-cp-tooltip="<?php esc_attr_e('Insert elements', 'client-portal'); ?>">
                        <i class="bi bi-plus-square" aria-hidden="true"></i>
                        <span><?php esc_html_e('Insert', 'client-portal'); ?></span>
                        <i class="bi bi-chevron-down cp-toolbar-chevron" aria-hidden="true"></i>
                    </button>
                    <div class="cp-insert-menu" id="cp-insert-menu" data-cp-insert-menu hidden>
                        <button type="button" class="cp-insert-menu-item" data-cp-insert-command="table">
                            <i class="bi bi-table" aria-hidden="true"></i>
                            <span><strong><?php esc_html_e('Table', 'client-portal'); ?></strong><small><?php esc_html_e('Insert a 3 × 3 table with a header row.', 'client-portal'); ?></small></span>
                        </button>
                        <button type="button" class="cp-insert-menu-item" data-cp-insert-command="horizontalRule">
                            <i class="bi bi-dash-lg" aria-hidden="true"></i>
                            <span><strong><?php esc_html_e('Divider', 'client-portal'); ?></strong><small><?php esc_html_e('Separate two sections with a horizontal rule.', 'client-portal'); ?></small></span>
                        </button>
                        <div class="cp-insert-menu-section" data-cp-table-tools hidden>
                            <p class="cp-insert-menu-label"><?php esc_html_e('Current table', 'client-portal'); ?></p>
                            <div class="cp-insert-menu-grid">
                                <button type="button" class="cp-insert-menu-small" data-cp-table-command="addRowAfter"><?php esc_html_e('Add row', 'client-portal'); ?></button>
                                <button type="button" class="cp-insert-menu-small" data-cp-table-command="addColumnAfter"><?php esc_html_e('Add column', 'client-portal'); ?></button>
                                <button type="button" class="cp-insert-menu-small" data-cp-table-command="deleteRow"><?php esc_html_e('Delete row', 'client-portal'); ?></button>
                                <button type="button" class="cp-insert-menu-small" data-cp-table-command="deleteColumn"><?php esc_html_e('Delete column', 'client-portal'); ?></button>
                                <button type="button" class="cp-insert-menu-small cp-insert-menu-danger" data-cp-table-command="deleteTable"><?php esc_html_e('Delete table', 'client-portal'); ?></button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="cp-toolbar-separator" role="presentation"></div>
                <div class="cp-toolbar-group">
                    <button type="button" class="cp-toolbar-button" data-cp-cmd="undo" aria-label="<?php esc_attr_e('Undo', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Undo', 'client-portal'); ?>"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i></button>
                    <button type="button" class="cp-toolbar-button" data-cp-cmd="redo" aria-label="<?php esc_attr_e('Redo', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Redo', 'client-portal'); ?>"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i></button>
                </div>
            </div>

            <div class="cp-image-toolbar" data-cp-image-toolbar role="toolbar" aria-label="<?php esc_attr_e('Image layout', 'client-portal'); ?>" hidden>
                <div class="cp-image-toolbar-group" role="group" aria-label="<?php esc_attr_e('Align image', 'client-portal'); ?>">
                    <button type="button" class="cp-toolbar-button" data-cp-image-align="left" aria-pressed="false" aria-label="<?php esc_attr_e('Align image left', 'client-portal'); ?>" title="<?php esc_attr_e('Align image left', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Align left', 'client-portal'); ?>"><i class="bi bi-align-start" aria-hidden="true"></i></button>
                    <button type="button" class="cp-toolbar-button" data-cp-image-align="center" aria-pressed="false" aria-label="<?php esc_attr_e('Align image centre', 'client-portal'); ?>" title="<?php esc_attr_e('Align image centre', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Align centre', 'client-portal'); ?>"><i class="bi bi-align-center" aria-hidden="true"></i></button>
                    <button type="button" class="cp-toolbar-button" data-cp-image-align="right" aria-pressed="false" aria-label="<?php esc_attr_e('Align image right', 'client-portal'); ?>" title="<?php esc_attr_e('Align image right', 'client-portal'); ?>" data-cp-tooltip="<?php esc_attr_e('Align right', 'client-portal'); ?>"><i class="bi bi-align-end" aria-hidden="true"></i></button>
                </div>
                <span class="cp-image-toolbar-separator" role="presentation"></span>
                <div class="cp-image-toolbar-group">
                    <label class="cp-visually-hidden-label" for="cp-image-layout"><?php esc_html_e('Image layout', 'client-portal'); ?></label>
                    <select class="cp-toolbar-select cp-image-layout-select" id="cp-image-layout" data-cp-image-layout title="<?php esc_attr_e('Image layout', 'client-portal'); ?>">
                        <option value="inline"><?php esc_html_e('In line', 'client-portal'); ?></option>
                        <option value="wrap"><?php esc_html_e('Wrap text', 'client-portal'); ?></option>
                        <option value="break"><?php esc_html_e('Break text', 'client-portal'); ?></option>
                    </select>
                </div>
            </div>

            <div class="cp-floating-popover" data-cp-link-dialog role="dialog" aria-labelledby="cp-link-dialog-title" hidden>
                <h4 id="cp-link-dialog-title" class="cp-popover-title"><?php esc_html_e('Link', 'client-portal'); ?></h4>
                <label class="cp-visually-hidden-label" for="cp-link-url"><?php esc_html_e('Link URL', 'client-portal'); ?></label>
                <input type="text" class="cp-input cp-popover-input" id="cp-link-url" data-cp-link-url placeholder="<?php esc_attr_e('Paste a link', 'client-portal'); ?>" autocomplete="off" aria-describedby="cp-link-help">
                <p class="cp-field-error" data-cp-link-error hidden><?php esc_html_e('Enter a valid web address, email link or site path.', 'client-portal'); ?></p>
                <p class="cp-popover-help" id="cp-link-help"><?php esc_html_e('Press Enter to apply. Use a full web address, an email (mailto:) or a path starting with /.', 'client-portal'); ?></p>
                <div class="cp-popover-actions">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-cp-link-cancel><?php esc_html_e('Cancel', 'client-portal'); ?></button>
                    <button type="button" class="btn btn-primary btn-sm" data-cp-link-apply><?php esc_html_e('Apply', 'client-portal'); ?></button>
                </div>
            </div>

            <div class="cp-floating-popover" data-cp-video-dialog role="dialog" aria-labelledby="cp-video-dialog-title" hidden>
                <h4 id="cp-video-dialog-title" class="cp-popover-title"><?php esc_html_e('Insert video', 'client-portal'); ?></h4>
                <label class="cp-visually-hidden-label" for="cp-video-url"><?php esc_html_e('Video URL', 'client-portal'); ?></label>
                <input type="text" class="cp-input cp-popover-input" id="cp-video-url" data-cp-video-url placeholder="<?php esc_attr_e('Paste a video link', 'client-portal'); ?>" autocomplete="off" aria-describedby="cp-video-help">
                <p class="cp-field-error" data-cp-video-error hidden><?php esc_html_e('Enter a valid video URL.', 'client-portal'); ?></p>
                <p class="cp-popover-help" id="cp-video-help"><?php esc_html_e('Press Enter to insert. YouTube, Vimeo or direct video URLs are supported.', 'client-portal'); ?></p>
                <div class="cp-popover-actions">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-cp-video-cancel><?php esc_html_e('Cancel', 'client-portal'); ?></button>
                    <button type="button" class="btn btn-primary btn-sm" data-cp-video-apply><?php esc_html_e('Insert video', 'client-portal'); ?></button>
                </div>
            </div>

            <?php /* Preloaded document body, escaped through wp_json_encode(). */ ?>
            <script type="application/json" data-cp-editor-content><?php echo wp_json_encode($editor_content, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>

            <div class="cp-doc-workspace">
                <div class="cp-doc-sheet">
                    <div class="cp-doc-editor" id="cp-doc-editor" data-cp-editor aria-label="<?php esc_attr_e('Article body', 'client-portal'); ?>"></div>
                    <label class="cp-visually-hidden-label" for="cp-doc-draft"><?php esc_html_e('Article body (plain text)', 'client-portal'); ?></label>
                    <textarea class="cp-doc-draft" id="cp-doc-draft" data-cp-doc-draft rows="18" placeholder="<?php esc_attr_e('Start writing your story...', 'client-portal'); ?>"></textarea>
                </div>
            </div>
            <p class="cp-field-error" data-cp-error-for="blocks" hidden><?php esc_html_e('Write the article body before saving.', 'client-portal'); ?></p>
        </section>

        <div class="cp-create-footer">
            <span class="cp-create-footer-hint"><?php esc_html_e('Nothing is published until you save with a Published status.', 'client-portal'); ?></span>
            <a class="btn btn-outline-secondary" href="<?php echo esc_url(cp_admin_url('cp-articles')); ?>"><?php esc_html_e('Cancel', 'client-portal'); ?></a>
        </div>
    </form>

    <?php if ($can_edit_author) : ?>
        <div class="modal fade cp-modal" id="cp-author-choice-modal" tabindex="-1" aria-labelledby="cp-author-choice-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                <div class="modal-header"><div><p class="cp-eyebrow mb-1"><?php esc_html_e('Article Author', 'client-portal'); ?></p><h2 class="modal-title" id="cp-author-choice-title"><?php esc_html_e('Choose Author Method', 'client-portal'); ?></h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e('Close', 'client-portal'); ?>"></button></div>
                <div class="modal-body"><div class="cp-author-choice-grid">
                    <button type="button" class="cp-author-choice-card" data-cp-author-open-accounts><i class="bi bi-people" aria-hidden="true"></i><strong><?php esc_html_e('Select from Accounts', 'client-portal'); ?></strong><span><?php esc_html_e('Choose an existing author, editor, or administrator account.', 'client-portal'); ?></span></button>
                    <button type="button" class="cp-author-choice-card" data-cp-author-open-custom><i class="bi bi-input-cursor-text" aria-hidden="true"></i><strong><?php esc_html_e('Type Author', 'client-portal'); ?></strong><span><?php esc_html_e('Enter one or more display names as free text.', 'client-portal'); ?></span></button>
                </div></div>
            </div></div>
        </div>
        <div class="modal fade cp-modal" id="cp-author-accounts-modal" tabindex="-1" aria-labelledby="cp-author-accounts-title" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
                <div class="modal-header"><div><p class="cp-eyebrow mb-1"><?php esc_html_e('Account Author', 'client-portal'); ?></p><h2 class="modal-title" id="cp-author-accounts-title"><?php esc_html_e('Select an Account', 'client-portal'); ?></h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e('Close', 'client-portal'); ?>"></button></div>
                <div class="modal-body"><div class="table-responsive"><table class="table cp-author-account-table"><thead><tr><th><?php esc_html_e('Name', 'client-portal'); ?></th><th><?php esc_html_e('Role', 'client-portal'); ?></th><th class="text-end"><?php esc_html_e('Action', 'client-portal'); ?></th></tr></thead><tbody>
                <?php if ($author_accounts) : ?>
                    <?php foreach ($author_accounts as $author_account) : ?>
                        <tr><td><strong><?php echo esc_html($author_account['name']); ?></strong></td><td><?php echo esc_html($author_account['role']); ?></td><td class="text-end"><button type="button" class="btn btn-sm btn-outline-primary" data-cp-author-select-account data-author-id="<?php echo esc_attr($author_account['id']); ?>" data-author-name="<?php echo esc_attr($author_account['name']); ?>" data-author-role="<?php echo esc_attr($author_account['role']); ?>"><?php esc_html_e('Select', 'client-portal'); ?></button></td></tr>
                    <?php endforeach; ?>
                <?php else : ?>
                    <tr><td colspan="3" class="cp-empty-state"><?php esc_html_e('No eligible publishing accounts were found.', 'client-portal'); ?></td></tr>
                <?php endif; ?>
                </tbody></table></div></div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php esc_html_e('Cancel', 'client-portal'); ?></button></div>
            </div></div>
        </div>
        <div class="modal fade cp-modal" id="cp-author-custom-modal" tabindex="-1" aria-labelledby="cp-author-custom-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                <div class="modal-header"><div><p class="cp-eyebrow mb-1"><?php esc_html_e('Custom Author', 'client-portal'); ?></p><h2 class="modal-title" id="cp-author-custom-title"><?php esc_html_e('Type Author Name', 'client-portal'); ?></h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e('Close', 'client-portal'); ?>"></button></div>
                <div class="modal-body">
                    <label class="cp-label" for="cp-author-custom-input"><?php esc_html_e('Author display name', 'client-portal'); ?></label>
                    <input type="text" class="cp-input" id="cp-author-custom-input" maxlength="200" value="<?php echo esc_attr($author_custom); ?>" placeholder="<?php esc_attr_e('Example: Alvin Paul Soriano | Liza Asdasd', 'client-portal'); ?>" data-cp-author-custom-input>
                    <div class="cp-field-error" data-cp-author-custom-error hidden><?php esc_html_e('Enter an author name.', 'client-portal'); ?></div>
                    <div class="cp-author-warning"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span><?php esc_html_e('A typed author is display-only and may not have a WordPress account, profile, or login access.', 'client-portal'); ?></span></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php esc_html_e('Cancel', 'client-portal'); ?></button><button type="button" class="btn btn-primary" data-cp-author-review-custom><?php esc_html_e('Review Author', 'client-portal'); ?></button></div>
            </div></div>
        </div>
        <div class="modal fade cp-modal" id="cp-author-confirm-modal" tabindex="-1" aria-labelledby="cp-author-confirm-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                <div class="modal-header"><div><p class="cp-eyebrow mb-1"><?php esc_html_e('Confirmation', 'client-portal'); ?></p><h2 class="modal-title" id="cp-author-confirm-title"><?php esc_html_e('Confirm Author Change', 'client-portal'); ?></h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e('Close', 'client-portal'); ?>"></button></div>
                <div class="modal-body"><dl class="cp-confirm-summary"><div><dt><?php esc_html_e('Author type', 'client-portal'); ?></dt><dd data-cp-author-confirm-type></dd></div><div><dt><?php esc_html_e('Author name', 'client-portal'); ?></dt><dd data-cp-author-confirm-name></dd></div><div data-cp-author-confirm-role-row><dt><?php esc_html_e('Account role', 'client-portal'); ?></dt><dd data-cp-author-confirm-role></dd></div></dl><div class="cp-author-warning" data-cp-author-confirm-warning hidden><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span><?php esc_html_e('This name will appear as the author, but it will not create or link a WordPress account.', 'client-portal'); ?></span></div></div>
                <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php esc_html_e('Cancel', 'client-portal'); ?></button><button type="button" class="btn btn-primary" data-cp-author-confirm-apply><i class="bi bi-check2" aria-hidden="true"></i> <?php esc_html_e('Confirm Author', 'client-portal'); ?></button></div>
            </div></div>
        </div>
    <?php endif; ?>

    <div class="modal fade cp-modal" id="cp-confirm-article-modal" tabindex="-1" aria-labelledby="cp-confirm-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
            <div class="modal-header"><div><p class="cp-eyebrow mb-1"><?php esc_html_e('Final Review', 'client-portal'); ?></p><h2 class="modal-title" id="cp-confirm-title"><?php echo esc_html($is_edit_mode ? __('Confirm Article Update', 'client-portal') : __('Confirm Article Creation', 'client-portal')); ?></h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e('Close', 'client-portal'); ?>"></button></div>
            <div class="modal-body">
                <div class="cp-author-warning" data-cp-hero-warning hidden><i class="bi bi-exclamation-triangle" aria-hidden="true"></i><span><?php esc_html_e('This article does not have a hero image. It can still be saved, but article cards will use a placeholder image.', 'client-portal'); ?></span></div>
                <dl class="cp-confirm-summary">
                    <div><dt><?php esc_html_e('Title', 'client-portal'); ?></dt><dd data-cp-summary-title></dd></div>
                    <div><dt><?php esc_html_e('Status', 'client-portal'); ?></dt><dd data-cp-summary-status></dd></div>
                    <div><dt><?php esc_html_e('Category', 'client-portal'); ?></dt><dd data-cp-summary-category></dd></div>
                    <div><dt><?php esc_html_e('Author', 'client-portal'); ?></dt><dd data-cp-summary-author></dd></div>
                    <?php if ($can_manage_homepage_feature) : ?>
                        <div><dt><?php esc_html_e('Homepage feature', 'client-portal'); ?></dt><dd data-cp-summary-homepage-feature><?php esc_html_e('No', 'client-portal'); ?></dd></div>
                    <?php endif; ?>
                    <div><dt><?php esc_html_e('Article body', 'client-portal'); ?></dt><dd data-cp-summary-body></dd></div>
                </dl>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php esc_html_e('Cancel', 'client-portal'); ?></button><button type="button" class="btn btn-primary" data-cp-confirm-save><i class="bi bi-check2" aria-hidden="true"></i> <?php echo esc_html($is_edit_mode ? __('Confirm and Save', 'client-portal') : __('Confirm and Create', 'client-portal')); ?></button></div>
        </div></div>
    </div>
</div>
