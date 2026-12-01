<?php

if (!defined('ABSPATH')) {
    exit;
}

$is_edit = 'edit' === $builder_mode;
$form_args = $is_edit && $page_post ? ['id' => $page_post->ID] : [];
$form_page = $is_edit ? 'cp-page-edit' : 'cp-page-create';
$save_label = $is_edit ? __('Save Changes', 'client-portal') : __('Create Page', 'client-portal');
$confirm_title = $is_edit ? __('Update Page', 'client-portal') : __('Create Page', 'client-portal');
$confirm_message = $is_edit ? __('Save these page changes?', 'client-portal') : __('Create this page?', 'client-portal');
$is_home = !empty($page_data['is_home']);
$is_about_parent = !empty($page_data['is_about_us_parent']);
$has_staff_grid = cp_page_has_staff_grid($blocks);
// Pages backed by one continuous Tiptap document (the Staff page, plus any
// Page marked by the page seed - Join the Publication) show Page Details /
// Page Content tabs instead of the block canvas. The Staff page additionally
// gets its dedicated Staff Grid tab; Join the Publication does not.
// Normal managed pages (create and edit) use the continuous Tiptap document
// editor. The Staff page keeps its extra Staff Grid tab; Home keeps its
// protected title-only behaviour and never enters document mode.
$document_mode = $is_edit && $page_post instanceof WP_Post
    ? !cp_page_is_home($page_post)
    : true;
$builder_intro = $has_staff_grid
    ? __('Update the page details, its introduction, and the publication staff.', 'client-portal')
    : ($document_mode ? __('Update the page details and its content.', 'client-portal') : __('Build a standalone institutional page one block at a time.', 'client-portal'));

// A document-editor Page's text is edited as one continuous document (Page
// Content) rather than as ordinary Heading/Rich Text blocks mixed in one
// canvas. Other managed Pages keep the existing block canvas untouched.
$staff_blocks = [];
$content_blocks = [];
foreach ($blocks as $block) {
    if ($has_staff_grid && isset($block['type']) && 'staff_grid' === $block['type']) {
        $staff_blocks[] = $block;
    } else {
        $content_blocks[] = $block;
    }
}

$staff_people = [];
$staff_sections = [];
foreach ($staff_blocks as $staff_block) {
    if (isset($staff_block['people']) && is_array($staff_block['people'])) {
        $staff_people = array_merge($staff_people, $staff_block['people']);
    }
    if (isset($staff_block['sections']) && is_array($staff_block['sections'])) {
        $staff_sections = array_merge($staff_sections, $staff_block['sections']);
    }
}
$staff_groups = cp_group_staff_members_with_sections($staff_people, $staff_sections);
$staff_section_count = count($staff_groups);
$staff_person_count = count($staff_people);

$content_document_html = $document_mode ? cp_page_content_document_html($content_blocks) : '';
$preserved_blocks = $document_mode ? cp_page_preserved_blocks($content_blocks) : [];
$font_choices = function_exists('cp_article_editor_font_families') ? cp_article_editor_font_families() : [];
$font_sizes = function_exists('cp_article_editor_font_sizes') ? cp_article_editor_font_sizes() : [];
?>
<?php cp_render_admin_notice($notice); ?>
<div class="cp-page-heading cp-builder-page-heading">
    <div>
        <a class="cp-back-link" href="<?php echo esc_url(cp_admin_url('cp-pages')); ?>"><i class="bi bi-arrow-left"></i> <?php esc_html_e('Back to Pages', 'client-portal'); ?></a>
        <p class="cp-eyebrow"><?php esc_html_e('Enterprise1979 Page Builder', 'client-portal'); ?></p>
        <h2><?php echo $is_edit ? esc_html__('Edit Page', 'client-portal') : esc_html__('Add Page', 'client-portal'); ?></h2>
        <p><?php echo esc_html($builder_intro); ?></p>
    </div>
    <div class="cp-page-heading-actions cp-builder-dirty-wrap">
        <span class="cp-unsaved-badge" data-cp-unsaved hidden><?php esc_html_e('Unsaved changes', 'client-portal'); ?></span>
    </div>
</div>

<form class="cp-page-builder" id="cp-page-builder-form" method="post" action="<?php echo esc_url(cp_admin_url($form_page, $form_args)); ?>" data-builder-mode="<?php echo esc_attr($builder_mode); ?>"<?php if ($has_staff_grid) : ?> data-cp-staff-page="1"<?php endif; ?><?php if ($document_mode) : ?> data-cp-document-page="1"<?php endif; ?>>
    <?php wp_nonce_field('cp_save_page', 'cp_page_nonce'); ?>
    <input type="hidden" name="cp_page_builder_action" value="save">
    <input type="hidden" name="blocks_json" id="cp-page-blocks" value="">
    <?php if ($document_mode) : ?><input type="hidden" name="document_mode" value="1"><?php endif; ?>

    <?php if ($document_mode) : ?>
        <div class="cp-page-tabs" role="tablist" aria-label="<?php esc_attr_e('Page editor sections', 'client-portal'); ?>">
            <button type="button" class="cp-page-tab is-active" role="tab" id="cp-page-tab-details" aria-controls="cp-page-panel-details" aria-selected="true" data-cp-page-tab="details">
                <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                <span><?php esc_html_e('Page Details', 'client-portal'); ?></span>
            </button>
            <button type="button" class="cp-page-tab" role="tab" id="cp-page-tab-content" aria-controls="cp-page-panel-content" aria-selected="false" tabindex="-1" data-cp-page-tab="content">
                <i class="bi bi-text-paragraph" aria-hidden="true"></i>
                <span><?php esc_html_e('Page Content', 'client-portal'); ?></span>
            </button>
            <?php if ($has_staff_grid) : ?>
                <button type="button" class="cp-page-tab" role="tab" id="cp-page-tab-staff" aria-controls="cp-page-panel-staff" aria-selected="false" tabindex="-1" data-cp-page-tab="staff">
                    <i class="bi bi-people" aria-hidden="true"></i>
                    <span><?php esc_html_e('Staff Grid', 'client-portal'); ?></span>
                </button>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="cp-page-tab-panel" id="cp-page-panel-details" role="tabpanel"<?php if ($document_mode) : ?> aria-labelledby="cp-page-tab-details"<?php endif; ?> data-cp-page-panel="details">
        <section class="cp-card cp-builder-details">
            <div class="cp-card-header">
                <div><span class="cp-section-number">1</span><h3><?php esc_html_e('Page Details', 'client-portal'); ?></h3><p><?php esc_html_e('Set the title, URL, and visibility for this page.', 'client-portal'); ?></p></div>
            </div>
            <div class="cp-builder-section-body">
                <div class="row g-4">
                    <div class="col-lg-8">
                        <label class="form-label" for="cp-page-title"><?php esc_html_e('Page Name / Title', 'client-portal'); ?></label>
                        <input class="form-control form-control-lg" id="cp-page-title" name="title" value="<?php echo esc_attr($page_data['title']); ?>" data-cp-page-title required>
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label" for="cp-page-status"><?php esc_html_e('Status', 'client-portal'); ?></label>
                        <select class="form-select form-select-lg" id="cp-page-status" name="status" <?php disabled($is_home); ?>>
                            <option value="active" <?php selected($page_data['status'], 'active'); ?>><?php esc_html_e('Active', 'client-portal'); ?></option>
                            <option value="inactive" <?php selected($page_data['status'], 'inactive'); ?>><?php esc_html_e('Inactive', 'client-portal'); ?></option>
                        </select>
                        <?php if ($is_home) : ?><div class="form-text"><?php esc_html_e('The Home page is always active.', 'client-portal'); ?></div><?php endif; ?>
                    </div>
                    <?php if (!$is_home) : ?>
                    <div class="col-lg-8">
                        <label class="form-label" for="cp-page-slug"><?php esc_html_e('URL Slug', 'client-portal'); ?></label>
                        <input class="form-control" id="cp-page-slug" name="slug" value="<?php echo esc_attr($page_data['slug']); ?>" data-cp-page-slug placeholder="<?php esc_attr_e('auto-generated-from-title', 'client-portal'); ?>">
                        <div class="form-text"><?php esc_html_e('Leave blank to generate the slug from the page title.', 'client-portal'); ?></div>
                    </div>
                    <div class="col-lg-4">
                        <label class="form-label"><?php esc_html_e('Page URL', 'client-portal'); ?></label>
                        <div class="cp-permalink-preview" data-cp-permalink-preview><?php echo esc_html($page_data['permalink'] ?: cp_generate_page_permalink_preview($page_data['slug'] ?: $page_data['title'])); ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!$is_home && !$is_about_parent) : ?>
                    <div class="col-12">
                        <label class="cp-setting-toggle" for="cp-page-in-about-nav">
                            <input type="hidden" name="in_about_nav" value="0">
                            <input type="checkbox" role="switch" id="cp-page-in-about-nav" name="in_about_nav" value="1" <?php checked(!empty($page_data['in_about_nav'])); ?>>
                            <span class="cp-setting-toggle-track" aria-hidden="true"><span class="cp-setting-toggle-knob"></span></span>
                            <span class="cp-setting-toggle-copy">
                                <strong><?php esc_html_e('Show in About Us dropdown', 'client-portal'); ?></strong>
                                <small><?php esc_html_e('Only appears publicly while this page is Active.', 'client-portal'); ?></small>
                            </span>
                        </label>
                    </div>
                    <?php elseif ($is_about_parent) : ?>
                        <div class="col-12"><p class="form-text"><i class="bi bi-signpost-2-fill" aria-hidden="true"></i> <?php esc_html_e('This is the About Us navigation parent page.', 'client-portal'); ?></p></div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <?php if (!$document_mode) : ?>
            <section class="cp-card cp-builder-content-section">
                <div class="cp-card-header">
                    <div><span class="cp-section-number">2</span><h3><?php esc_html_e('Page Content', 'client-portal'); ?></h3><p><?php esc_html_e('Arrange headings, rich text, images, staff grids, and buttons in reading order.', 'client-portal'); ?></p></div>
                    <span class="cp-block-count"><strong data-cp-block-count><?php echo esc_html(count($content_blocks)); ?></strong> <?php esc_html_e('blocks', 'client-portal'); ?></span>
                </div>
                <div class="cp-builder-section-body">
                    <div class="cp-builder-empty" data-cp-builder-empty<?php if ($content_blocks) : ?> hidden<?php endif; ?>>
                        <i class="bi bi-layout-text-window-reverse"></i>
                        <strong><?php esc_html_e('This page is ready for its first block', 'client-portal'); ?></strong>
                        <span><?php esc_html_e('Choose a content type below to begin.', 'client-portal'); ?></span>
                    </div>
                    <div class="cp-builder-blocks" data-cp-block-list>
                        <?php foreach ($content_blocks as $index => $block) : cp_render_page_block_editor($block, $index); endforeach; ?>
                    </div>
                    <div class="cp-add-block" data-cp-add-block>
                        <button type="button" class="cp-add-block-trigger" data-cp-add-toggle aria-expanded="false" aria-controls="cp-add-block-options"><span class="cp-add-block-plus" aria-hidden="true"><i class="bi bi-plus-lg"></i></span><strong><?php esc_html_e('Add Block', 'client-portal'); ?></strong><small><?php esc_html_e('Choose a content type to add at the end of the page', 'client-portal'); ?></small></button>
                        <div class="cp-add-block-options" id="cp-add-block-options" data-cp-add-options role="group" aria-label="<?php esc_attr_e('Block types', 'client-portal'); ?>">
                            <?php cp_render_page_block_choices(); ?>
                        </div>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <?php if ($document_mode) : ?>
        <div class="cp-page-tab-panel" id="cp-page-panel-content" role="tabpanel" aria-labelledby="cp-page-tab-content" data-cp-page-panel="content" hidden>
            <section class="cp-card cp-builder-content-section cp-page-content-document">
                <div class="cp-card-header">
                    <div>
                        <span class="cp-section-number">2</span>
                        <h3><?php esc_html_e('Page Content', 'client-portal'); ?></h3>
                        <p><?php echo $has_staff_grid ? esc_html__('Write and format the introduction shown above the staff sections.', 'client-portal') : esc_html__('Write and format the page content. Changes are saved with the page.', 'client-portal'); ?></p>
                    </div>
                </div>
                <p class="cp-editor-alert" data-cp-editor-error role="alert" hidden></p>
                <p class="cp-editor-alert" data-cp-editor-fallback role="alert" hidden><?php esc_html_e('The visual editor could not start in this browser. The page text can still be edited and saved in the plain-text box below.', 'client-portal'); ?></p>
                <script type="application/json" id="cp-page-content-json"><?php echo wp_json_encode($content_document_html, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
                <input type="hidden" data-cp-content-initial value="<?php echo esc_attr($content_document_html); ?>">
                <input type="hidden" data-cp-preserved-blocks value="<?php echo esc_attr(wp_json_encode($preserved_blocks)); ?>">

                <div class="cp-editor-toolbar" data-cp-doc-toolbar role="toolbar" aria-label="<?php esc_attr_e('Page content formatting', 'client-portal'); ?>" hidden>
                    <div class="cp-toolbar-group">
                        <label class="cp-toolbar-label" for="cp-page-doc-block"><?php esc_html_e('Text style', 'client-portal'); ?></label>
                        <select class="cp-toolbar-select cp-toolbar-block" id="cp-page-doc-block" data-cp-doc-block>
                            <option value="paragraph"><?php esc_html_e('Normal text', 'client-portal'); ?></option>
                            <?php for ($heading_level = 1; $heading_level <= 6; $heading_level++) : ?>
                                <option value="<?php echo esc_attr($heading_level); ?>"><?php printf(esc_html__('Heading %d', 'client-portal'), absint($heading_level)); ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="cp-toolbar-separator" role="presentation"></div>
                    <div class="cp-toolbar-group">
                        <label class="cp-toolbar-label" for="cp-page-doc-font"><?php esc_html_e('Font family', 'client-portal'); ?></label>
                        <select class="cp-toolbar-select cp-toolbar-select-font" id="cp-page-doc-font" data-cp-doc-font>
                            <option value=""><?php esc_html_e('Default font', 'client-portal'); ?></option>
                            <?php foreach ($font_choices as $font_choice) : ?>
                                <option value="<?php echo esc_attr($font_choice); ?>" style="font-family: <?php echo esc_attr($font_choice); ?>;"><?php echo esc_html(strtok($font_choice, ',')); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cp-toolbar-group cp-toolbar-size-group">
                        <label class="cp-toolbar-label" for="cp-page-doc-size"><?php esc_html_e('Font size', 'client-portal'); ?></label>
                        <button type="button" class="cp-toolbar-button cp-size-step" data-cp-doc-size-step="-1" aria-label="<?php esc_attr_e('Decrease font size', 'client-portal'); ?>"><i class="bi bi-dash-lg" aria-hidden="true"></i></button>
                        <input type="text" class="cp-toolbar-size-input" id="cp-page-doc-size" data-cp-doc-size value="17" inputmode="numeric" autocomplete="off" maxlength="2" aria-label="<?php esc_attr_e('Font size in pixels', 'client-portal'); ?>">
                        <button type="button" class="cp-toolbar-button cp-size-step" data-cp-doc-size-step="1" aria-label="<?php esc_attr_e('Increase font size', 'client-portal'); ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                    </div>
                    <div class="cp-toolbar-separator" role="presentation"></div>
                    <div class="cp-toolbar-group">
                        <button type="button" class="cp-toolbar-button" data-cp-doc-cmd="bold" aria-label="<?php esc_attr_e('Bold', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-type-bold" aria-hidden="true"></i></button>
                        <button type="button" class="cp-toolbar-button" data-cp-doc-cmd="italic" aria-label="<?php esc_attr_e('Italic', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-type-italic" aria-hidden="true"></i></button>
                        <button type="button" class="cp-toolbar-button" data-cp-doc-cmd="underline" aria-label="<?php esc_attr_e('Underline', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-type-underline" aria-hidden="true"></i></button>
                    </div>
                    <div class="cp-toolbar-separator" role="presentation"></div>
                    <div class="cp-toolbar-group" role="group" aria-label="<?php esc_attr_e('Text alignment', 'client-portal'); ?>">
                        <button type="button" class="cp-toolbar-button" data-cp-doc-cmd="alignLeft" aria-label="<?php esc_attr_e('Align left', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-text-left" aria-hidden="true"></i></button>
                        <button type="button" class="cp-toolbar-button" data-cp-doc-cmd="alignCenter" aria-label="<?php esc_attr_e('Align centre', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-text-center" aria-hidden="true"></i></button>
                        <button type="button" class="cp-toolbar-button" data-cp-doc-cmd="alignRight" aria-label="<?php esc_attr_e('Align right', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-text-right" aria-hidden="true"></i></button>
                    </div>
                    <div class="cp-toolbar-separator" role="presentation"></div>
                    <div class="cp-toolbar-group">
                        <button type="button" class="cp-toolbar-button cp-toolbar-list" data-cp-doc-cmd="bulletList" aria-label="<?php esc_attr_e('Bulleted list', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-list-ul" aria-hidden="true"></i></button>
                        <button type="button" class="cp-toolbar-button cp-toolbar-list" data-cp-doc-cmd="orderedList" aria-label="<?php esc_attr_e('Numbered list', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-list-ol" aria-hidden="true"></i></button>
                        <button type="button" class="cp-toolbar-button" data-cp-doc-cmd="blockquote" aria-label="<?php esc_attr_e('Quote', 'client-portal'); ?>" aria-pressed="false"><i class="bi bi-quote" aria-hidden="true"></i></button>
                    </div>
                    <div class="cp-toolbar-separator" role="presentation"></div>
                    <div class="cp-toolbar-group">
                        <button type="button" class="cp-toolbar-button" data-cp-doc-cmd="link" aria-label="<?php esc_attr_e('Add link', 'client-portal'); ?>"><i class="bi bi-link-45deg" aria-hidden="true"></i></button>
                        <button type="button" class="cp-toolbar-button" data-cp-doc-cmd="unlink" aria-label="<?php esc_attr_e('Remove link', 'client-portal'); ?>" disabled><i class="bi bi-slash-circle" aria-hidden="true"></i></button>
                    </div>
                    <div class="cp-toolbar-separator" role="presentation"></div>
                    <div class="cp-toolbar-group">
                        <button type="button" class="cp-toolbar-button" data-cp-doc-cmd="undo" aria-label="<?php esc_attr_e('Undo', 'client-portal'); ?>"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i></button>
                        <button type="button" class="cp-toolbar-button" data-cp-doc-cmd="redo" aria-label="<?php esc_attr_e('Redo', 'client-portal'); ?>"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i></button>
                    </div>
                </div>

                <div class="cp-floating-popover cp-page-doc-link-popover" data-cp-doc-link role="dialog" aria-labelledby="cp-page-doc-link-title" hidden>
                    <h4 id="cp-page-doc-link-title" class="cp-popover-title"><?php esc_html_e('Link', 'client-portal'); ?></h4>
                    <label class="cp-visually-hidden-label" for="cp-page-doc-link-url"><?php esc_html_e('Link URL', 'client-portal'); ?></label>
                    <input type="text" class="cp-input cp-popover-input" id="cp-page-doc-link-url" data-cp-doc-link-url placeholder="<?php esc_attr_e('Paste a link', 'client-portal'); ?>" autocomplete="off">
                    <p class="cp-field-error" data-cp-doc-link-error hidden><?php esc_html_e('Enter a valid web address, email link or site path.', 'client-portal'); ?></p>
                    <div class="cp-popover-actions">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-cp-doc-link-cancel><?php esc_html_e('Cancel', 'client-portal'); ?></button>
                        <button type="button" class="btn btn-primary btn-sm" data-cp-doc-link-apply><?php esc_html_e('Apply', 'client-portal'); ?></button>
                    </div>
                </div>

                <div class="cp-doc-workspace">
                    <div class="cp-doc-sheet">
                        <div class="cp-doc-editor" id="cp-page-doc-editor" data-cp-content-document aria-label="<?php esc_attr_e('Page content', 'client-portal'); ?>"></div>
                        <label class="cp-visually-hidden-label" for="cp-page-doc-fallback"><?php esc_html_e('Page content (plain text)', 'client-portal'); ?></label>
                        <textarea class="cp-doc-draft" id="cp-page-doc-fallback" data-cp-content-fallback rows="14" hidden placeholder="<?php esc_attr_e('Write the page content...', 'client-portal'); ?>"></textarea>
                    </div>
                </div>
            </section>

            <?php
            // Non-text blocks the document cannot represent (currently only a
            // Button / CTA) are kept as-is in reading order on save. Their
            // settings stay editable here so a page's call-to-action link is
            // never silently locked inside hidden data.
            ?>
            <?php foreach ($preserved_blocks as $preserved_index => $preserved_block) : ?>
                <?php if (!is_array($preserved_block) || !isset($preserved_block['type']) || 'button' !== $preserved_block['type']) { continue; } ?>
                <section class="cp-card cp-preserved-button" data-cp-preserved-block data-cp-preserved-index="<?php echo esc_attr($preserved_index); ?>">
                    <div class="cp-card-header">
                        <div>
                            <h3><?php esc_html_e('Page Button', 'client-portal'); ?></h3>
                            <p><?php esc_html_e('The call-to-action button shown below the page content. It is kept separate from the document text.', 'client-portal'); ?></p>
                        </div>
                    </div>
                    <div class="cp-builder-section-body">
                        <div class="row g-4">
                            <div class="col-lg-5">
                                <label class="form-label" for="cp-preserved-<?php echo esc_attr($preserved_index); ?>-label"><?php esc_html_e('Button Label', 'client-portal'); ?></label>
                                <input class="form-control" id="cp-preserved-<?php echo esc_attr($preserved_index); ?>-label" type="text" data-cp-preserved-field="label" value="<?php echo esc_attr(isset($preserved_block['label']) ? $preserved_block['label'] : ''); ?>">
                            </div>
                            <div class="col-lg-5">
                                <label class="form-label" for="cp-preserved-<?php echo esc_attr($preserved_index); ?>-url"><?php esc_html_e('Link URL', 'client-portal'); ?></label>
                                <input class="form-control" id="cp-preserved-<?php echo esc_attr($preserved_index); ?>-url" type="url" data-cp-preserved-field="url" value="<?php echo esc_attr(isset($preserved_block['url']) ? $preserved_block['url'] : ''); ?>">
                            </div>
                            <div class="col-lg-2">
                                <label class="form-label" for="cp-preserved-<?php echo esc_attr($preserved_index); ?>-style"><?php esc_html_e('Style', 'client-portal'); ?></label>
                                <select class="form-select" id="cp-preserved-<?php echo esc_attr($preserved_index); ?>-style" data-cp-preserved-field="style">
                                    <?php foreach (cp_page_button_style_choices() as $style_key => $style_label) : ?>
                                        <option value="<?php echo esc_attr($style_key); ?>" <?php selected(isset($preserved_block['style']) ? $preserved_block['style'] : 'primary', $style_key); ?>><?php echo esc_html($style_label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>

        <?php if ($has_staff_grid) : ?>
        <div class="cp-page-tab-panel" id="cp-page-panel-staff" role="tabpanel" aria-labelledby="cp-page-tab-staff" data-cp-page-panel="staff" hidden>
            <section class="cp-card cp-page-staff-section">
                <div class="cp-card-header">
                    <div>
                        <span class="cp-section-number"><i class="bi bi-people" aria-hidden="true"></i></span>
                        <h3><?php esc_html_e('Staff Grid', 'client-portal'); ?></h3>
                        <p><?php esc_html_e('Manage the publication’s staff sections and individual profiles. Changes are saved with the page.', 'client-portal'); ?></p>
                    </div>
                    <div class="cp-staff-tab-tools">
                        <span class="cp-staff-tab-count"><strong data-cp-staff-total><?php echo esc_html(number_format_i18n($staff_person_count)); ?></strong> <?php esc_html_e('profiles', 'client-portal'); ?> &middot; <strong data-cp-staff-section-total><?php echo esc_html(number_format_i18n($staff_section_count)); ?></strong> <?php esc_html_e('sections', 'client-portal'); ?></span>
                        <button type="button" class="btn btn-primary" data-cp-add-section>
                            <i class="bi bi-plus-lg" aria-hidden="true"></i> <?php esc_html_e('Add Section', 'client-portal'); ?>
                        </button>
                        <div class="dropdown">
                            <button type="button" class="btn btn-outline-secondary cp-icon-only-btn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?php esc_attr_e('Staff Grid settings', 'client-portal'); ?>" title="<?php esc_attr_e('Staff Grid settings', 'client-portal'); ?>">
                                <i class="bi bi-gear-fill" aria-hidden="true"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li>
                                    <a class="dropdown-item" href="<?php echo esc_url($page_data['permalink'] ?: cp_admin_url('cp-pages')); ?>" target="_blank" rel="noopener noreferrer">
                                        <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> <?php esc_html_e('View Page', 'client-portal'); ?>
                                    </a>
                                </li>
                                <li>
                                    <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#cp-staff-rearrange-sections-modal">
                                        <i class="bi bi-arrows-move" aria-hidden="true"></i> <?php esc_html_e('Rearrange Sections', 'client-portal'); ?>
                                    </button>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
                <div class="cp-builder-section-body">
                    <div data-cp-block data-cp-staff-block data-block-type="staff_grid">
                        <div class="cp-staff-editor" data-cp-staff-editor>
                            <?php foreach ($staff_groups as $group_label => $members) : ?>
                                <?php echo cp_render_staff_section_editor($group_label, $members); // Escaped inside the renderer. ?>
                            <?php endforeach; ?>
                            <p class="cp-staff-editor-empty" data-cp-staff-empty<?php if ($staff_section_count > 0) : ?> hidden<?php endif; ?>><?php esc_html_e('This staff grid has no sections yet. Choose Add Section to begin.', 'client-portal'); ?></p>
                        </div>
                    </div>
                    <div class="cp-staff-add-section-bottom" data-cp-staff-add-section-bottom>
                        <hr class="cp-staff-add-section-divider">
                        <button type="button" class="cp-staff-add-section-plus" data-cp-add-section aria-label="<?php esc_attr_e('Add Section', 'client-portal'); ?>" title="<?php esc_attr_e('Add Section', 'client-portal'); ?>">
                            <i class="bi bi-plus-lg" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
            </section>
        </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="cp-builder-action-bar">
        <div><strong><?php echo esc_html($save_label); ?></strong><span><?php esc_html_e('Review your page before saving.', 'client-portal'); ?></span></div>
        <div>
            <a class="btn btn-outline-secondary" href="<?php echo esc_url(cp_admin_url('cp-pages')); ?>"><?php esc_html_e('Cancel', 'client-portal'); ?></a>
            <button
                class="btn btn-primary btn-lg"
                type="submit"
                data-cp-confirm="<?php echo esc_attr($confirm_message); ?>"
                data-cp-confirm-title="<?php echo esc_attr($confirm_title); ?>"
                data-cp-confirm-label="<?php echo esc_attr($save_label); ?>"
            ><i class="bi bi-check2-circle"></i> <?php echo esc_html($save_label); ?></button>
        </div>
    </div>
</form>

<?php if ($has_staff_grid) : ?>
<div class="modal fade cp-modal cp-staff-profile-modal" id="cp-staff-profile-modal" tabindex="-1" aria-labelledby="cp-staff-profile-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <p class="cp-eyebrow mb-1"><?php esc_html_e('Staff Profile', 'client-portal'); ?></p>
                    <h2 class="modal-title" id="cp-staff-profile-modal-title"><?php esc_html_e('Profile Information', 'client-portal'); ?></h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e('Close', 'client-portal'); ?>"></button>
            </div>
            <div class="modal-body">
                <div class="cp-staff-modal-grid">
                    <div class="cp-staff-modal-portrait">
                        <div class="cp-staff-modal-preview" data-cp-staff-modal-preview>
                            <span class="cp-staff-portrait-placeholder" aria-hidden="true"><svg viewBox="0 0 24 24" focusable="false"><path d="M12 12c2.76 0 5-2.24 5-5s-2.24-5-5-5-5 2.24-5 5 2.24 5 5 5Zm0 2c-4.42 0-8 2.24-8 5v2h16v-2c0-2.76-3.58-5-8-5Z"/></svg></span>
                        </div>
                        <p class="cp-staff-modal-source" data-cp-staff-modal-source><?php esc_html_e('No profile image selected', 'client-portal'); ?></p>
                        <div class="cp-staff-modal-image-actions">
                            <button type="button" class="btn btn-outline-secondary btn-sm" data-cp-staff-modal-select><i class="bi bi-images" aria-hidden="true"></i> <span data-cp-staff-modal-select-label><?php esc_html_e('Select Image', 'client-portal'); ?></span></button>
                            <button type="button" class="btn btn-outline-danger btn-sm" data-cp-staff-modal-remove hidden><i class="bi bi-x-lg" aria-hidden="true"></i> <?php esc_html_e('Remove', 'client-portal'); ?></button>
                        </div>
                        <div class="form-text"><?php esc_html_e('Profile images and existing artwork both count. The name and position stay stored even when the artwork already shows them.', 'client-portal'); ?></div>
                    </div>
                    <div class="cp-staff-modal-fields">
                        <div class="cp-field">
                            <label class="form-label" for="cp-staff-modal-name"><?php esc_html_e('Name', 'client-portal'); ?></label>
                            <input class="form-control" id="cp-staff-modal-name" data-cp-staff-modal-field="name" autocomplete="off">
                            <p class="cp-staff-modal-error" data-cp-staff-modal-error hidden><?php esc_html_e('Enter the staff member’s name.', 'client-portal'); ?></p>
                        </div>
                        <div class="cp-field">
                            <label class="form-label" for="cp-staff-modal-position"><?php esc_html_e('Position', 'client-portal'); ?></label>
                            <input class="form-control" id="cp-staff-modal-position" data-cp-staff-modal-field="position" autocomplete="off" placeholder="<?php esc_attr_e('e.g. Editor-in-Chief', 'client-portal'); ?>">
                        </div>
                        <div class="cp-field">
                            <label class="form-label" for="cp-staff-modal-group"><?php esc_html_e('Section / Group', 'client-portal'); ?></label>
                            <select class="form-select" id="cp-staff-modal-group" data-cp-staff-modal-field="group"></select>
                        </div>
                        <div class="cp-field">
                            <label class="form-label" for="cp-staff-modal-alt"><?php esc_html_e('Alt Text', 'client-portal'); ?></label>
                            <input class="form-control" id="cp-staff-modal-alt" data-cp-staff-modal-field="alt" autocomplete="off">
                            <div class="form-text"><?php esc_html_e('Read by screen readers. Leave blank to use “Name, Position”.', 'client-portal'); ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php esc_html_e('Cancel', 'client-portal'); ?></button>
                <button type="button" class="btn btn-primary" data-cp-staff-modal-save><i class="bi bi-check2" aria-hidden="true"></i> <?php esc_html_e('Save Profile', 'client-portal'); ?></button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade cp-modal cp-staff-section-modal" id="cp-staff-section-modal" tabindex="-1" aria-labelledby="cp-staff-section-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <p class="cp-eyebrow mb-1"><?php esc_html_e('Staff Grid', 'client-portal'); ?></p>
                    <h2 class="modal-title" id="cp-staff-section-modal-title"><?php esc_html_e('Add Staff Section', 'client-portal'); ?></h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e('Close', 'client-portal'); ?>"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="cp-staff-section-name"><?php esc_html_e('Section Name', 'client-portal'); ?></label>
                <input class="form-control" id="cp-staff-section-name" data-cp-staff-section-name autocomplete="off" placeholder="<?php esc_attr_e('e.g. Managerial Staff', 'client-portal'); ?>">
                <p class="cp-staff-modal-error" data-cp-staff-section-error hidden><?php esc_html_e('Enter a section name that is not already used.', 'client-portal'); ?></p>
                <div class="form-text"><?php esc_html_e('A new section starts empty. Add its first profile from the section’s three-dot menu.', 'client-portal'); ?></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php esc_html_e('Cancel', 'client-portal'); ?></button>
                <button type="button" class="btn btn-primary" data-cp-staff-section-create><i class="bi bi-plus-lg" aria-hidden="true"></i> <?php esc_html_e('Add Section', 'client-portal'); ?></button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade cp-modal cp-staff-rearrange-sections-modal" id="cp-staff-rearrange-sections-modal" tabindex="-1" aria-labelledby="cp-staff-rearrange-sections-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <p class="cp-eyebrow mb-1"><?php esc_html_e('Staff Grid', 'client-portal'); ?></p>
                    <h2 class="modal-title" id="cp-staff-rearrange-sections-modal-title"><?php esc_html_e('Rearrange Staff Sections', 'client-portal'); ?></h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php esc_attr_e('Close', 'client-portal'); ?>"></button>
            </div>
            <div class="modal-body">
                <p class="cp-menu-editor-body-help"><?php esc_html_e('Drag the sections to change the order in which they appear on the Staff page.', 'client-portal'); ?></p>
                <ul class="cp-menu-editor-list" data-cp-staff-rearrange-list role="list"></ul>
                <p class="cp-menu-editor-empty" data-cp-staff-rearrange-empty hidden><?php esc_html_e('No sections yet.', 'client-portal'); ?></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php esc_html_e('Cancel', 'client-portal'); ?></button>
                <button type="button" class="btn btn-primary" data-cp-staff-rearrange-apply><i class="bi bi-check-lg" aria-hidden="true"></i> <?php esc_html_e('Apply Order', 'client-portal'); ?></button>
            </div>
        </div>
    </div>
</div>

<template data-cp-staff-section-template><?php echo cp_render_staff_section_editor('', []); // Escaped inside the renderer. ?></template>
<?php endif; ?>

<?php if (!$document_mode) : ?>
<div class="cp-block-chooser" data-cp-block-chooser role="dialog" aria-labelledby="cp-block-chooser-title" hidden>
    <div class="cp-block-chooser-head">
        <strong id="cp-block-chooser-title" data-cp-chooser-title><?php esc_html_e('Insert block', 'client-portal'); ?></strong>
        <button type="button" class="cp-icon-button" data-cp-chooser-close title="<?php esc_attr_e('Close', 'client-portal'); ?>" aria-label="<?php esc_attr_e('Close', 'client-portal'); ?>"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </div>
    <div class="cp-block-chooser-options"><?php cp_render_page_block_choices(); ?></div>
</div>

<div class="cp-block-menu" data-cp-block-menu role="menu" aria-label="<?php esc_attr_e('Block actions', 'client-portal'); ?>" hidden>
    <button type="button" role="menuitem" tabindex="-1" data-cp-menu-action="focus"><i class="bi bi-cursor-text" aria-hidden="true"></i><span><?php esc_html_e('Edit / Focus', 'client-portal'); ?></span></button>
    <button type="button" role="menuitem" tabindex="-1" data-cp-menu-action="fullscreen"><i class="bi bi-arrows-fullscreen" aria-hidden="true"></i><span data-cp-menu-fullscreen-label><?php esc_html_e('Full Screen', 'client-portal'); ?></span></button>
    <div class="cp-block-menu-separator" role="separator"></div>
    <button type="button" role="menuitem" tabindex="-1" data-cp-menu-action="insert-above"><i class="bi bi-arrow-bar-up" aria-hidden="true"></i><span><?php esc_html_e('Insert Block Above', 'client-portal'); ?></span></button>
    <button type="button" role="menuitem" tabindex="-1" data-cp-menu-action="insert-below"><i class="bi bi-arrow-bar-down" aria-hidden="true"></i><span><?php esc_html_e('Insert Block Below', 'client-portal'); ?></span></button>
    <div class="cp-block-menu-separator" role="separator"></div>
    <button type="button" role="menuitem" tabindex="-1" data-cp-menu-action="duplicate"><i class="bi bi-copy" aria-hidden="true"></i><span><?php esc_html_e('Duplicate', 'client-portal'); ?></span></button>
    <button type="button" role="menuitem" tabindex="-1" data-cp-menu-action="move-up"><i class="bi bi-arrow-up" aria-hidden="true"></i><span><?php esc_html_e('Move Up', 'client-portal'); ?></span></button>
    <button type="button" role="menuitem" tabindex="-1" data-cp-menu-action="move-down"><i class="bi bi-arrow-down" aria-hidden="true"></i><span><?php esc_html_e('Move Down', 'client-portal'); ?></span></button>
    <div class="cp-block-menu-separator" role="separator"></div>
    <button type="button" role="menuitem" tabindex="-1" class="is-danger" data-cp-menu-action="delete"><i class="bi bi-trash" aria-hidden="true"></i><span><?php esc_html_e('Delete', 'client-portal'); ?></span></button>
</div>

<?php // Blank copies of each block (and of one Staff card) rendered by the same PHP as saved blocks, so blocks added in the browser match them exactly. ?>
<?php foreach (array_keys(cp_page_block_types()) as $template_type) : ?>
<template data-cp-block-template="<?php echo esc_attr($template_type); ?>"><?php cp_render_page_block_editor(cp_page_default_block($template_type), -1, '__CPID__'); ?></template>
<?php endforeach; ?>
<template data-cp-staff-person-template><?php cp_render_page_staff_member_editor([], 0); ?></template>
<?php endif; ?>

<?php if ($has_staff_grid) : ?>
<template data-cp-staff-person-template><?php cp_render_page_staff_member_editor([], 0); ?></template>
<?php endif; ?>
