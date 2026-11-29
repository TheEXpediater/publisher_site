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

// With a Staff Grid present, the editor splits into Page Details (page
// settings + the heading/introduction blocks) and a visual Staff Grid tab.
// Staff Grid blocks are rendered into their own container; everything else
// stays in the normal block canvas. Serialization reads both containers in
// order (assets/js/page-builder.js allBlocks()), so the saved block list is
// unchanged.
$staff_blocks = [];
$content_blocks = [];
foreach ($blocks as $block) {
    if ($has_staff_grid && isset($block['type']) && 'staff_grid' === $block['type']) {
        $staff_blocks[] = $block;
    } else {
        $content_blocks[] = $block;
    }
}
?>
<?php cp_render_admin_notice($notice); ?>
<div class="cp-page-heading cp-builder-page-heading">
    <div>
        <a class="cp-back-link" href="<?php echo esc_url(cp_admin_url('cp-pages')); ?>"><i class="bi bi-arrow-left"></i> <?php esc_html_e('Back to Pages', 'client-portal'); ?></a>
        <p class="cp-eyebrow"><?php esc_html_e('Enterprise1979 Page Builder', 'client-portal'); ?></p>
        <h2><?php echo $is_edit ? esc_html__('Edit Page', 'client-portal') : esc_html__('Add Page', 'client-portal'); ?></h2>
        <p><?php echo $has_staff_grid ? esc_html__('Update the page details, then manage the publication staff visually.', 'client-portal') : esc_html__('Build a standalone institutional page one block at a time.', 'client-portal'); ?></p>
    </div>
    <div class="cp-page-heading-actions cp-builder-dirty-wrap">
        <span class="cp-unsaved-badge" data-cp-unsaved hidden><?php esc_html_e('Unsaved changes', 'client-portal'); ?></span>
    </div>
</div>

<form class="cp-page-builder" id="cp-page-builder-form" method="post" action="<?php echo esc_url(cp_admin_url($form_page, $form_args)); ?>" data-builder-mode="<?php echo esc_attr($builder_mode); ?>">
    <?php wp_nonce_field('cp_save_page', 'cp_page_nonce'); ?>
    <input type="hidden" name="cp_page_builder_action" value="save">
    <input type="hidden" name="blocks_json" id="cp-page-blocks" value="">

    <?php if ($has_staff_grid) : ?>
        <div class="cp-page-tabs" role="tablist" aria-label="<?php esc_attr_e('Page editor sections', 'client-portal'); ?>">
            <button type="button" class="cp-page-tab is-active" role="tab" id="cp-page-tab-details" aria-controls="cp-page-panel-details" aria-selected="true" data-cp-page-tab="details">
                <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                <span><?php esc_html_e('Page Details', 'client-portal'); ?></span>
            </button>
            <button type="button" class="cp-page-tab" role="tab" id="cp-page-tab-staff" aria-controls="cp-page-panel-staff" aria-selected="false" tabindex="-1" data-cp-page-tab="staff">
                <i class="bi bi-people" aria-hidden="true"></i>
                <span><?php esc_html_e('Staff Grid', 'client-portal'); ?></span>
            </button>
        </div>
    <?php endif; ?>

    <div class="cp-page-tab-panel" id="cp-page-panel-details" role="tabpanel" aria-labelledby="cp-page-tab-details" data-cp-page-panel="details">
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

        <section class="cp-card cp-builder-content-section">
            <div class="cp-card-header">
                <div><span class="cp-section-number">2</span><h3><?php echo $has_staff_grid ? esc_html__('Page Introduction', 'client-portal') : esc_html__('Page Content', 'client-portal'); ?></h3><p><?php echo $has_staff_grid ? esc_html__('The heading and introduction shown above the staff sections.', 'client-portal') : esc_html__('Arrange headings, rich text, images, staff grids, and buttons in reading order.', 'client-portal'); ?></p></div>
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

        <?php if ($has_staff_grid) : ?>
            <?php
            $staff_person_count = 0;
            $staff_section_count = 0;
            if (!empty($staff_blocks)) {
                foreach ($staff_blocks as $staff_block) {
                    if (isset($staff_block['people']) && is_array($staff_block['people'])) {
                        $staff_person_count += count($staff_block['people']);
                    }
                }
                $first_staff_people = isset($staff_blocks[0]['people']) && is_array($staff_blocks[0]['people']) ? $staff_blocks[0]['people'] : [];
                $staff_section_count = count(cp_group_staff_members($first_staff_people));
            }
            ?>
            <section class="cp-card cp-builder-staff-summary" data-cp-staff-summary>
                <div class="cp-card-header">
                    <div><span class="cp-section-number"><i class="bi bi-people" aria-hidden="true"></i></span><h3><?php esc_html_e('Staff Grid', 'client-portal'); ?></h3><p><?php esc_html_e('The publication staff exactly as visitors see them.', 'client-portal'); ?></p></div>
                    <button type="button" class="btn btn-outline-primary" data-cp-open-staff-tab><i class="bi bi-pencil" aria-hidden="true"></i> <?php esc_html_e('Edit Staff Grid', 'client-portal'); ?></button>
                </div>
                <div class="cp-builder-section-body">
                    <p class="form-text mb-0"><strong data-cp-staff-summary-count><?php echo esc_html($staff_person_count); ?></strong> <?php esc_html_e('profiles', 'client-portal'); ?> &middot; <strong><?php echo esc_html($staff_section_count); ?></strong> <?php esc_html_e('sections', 'client-portal'); ?></p>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <?php if ($has_staff_grid) : ?>
        <div class="cp-page-tab-panel" id="cp-page-panel-staff" role="tabpanel" aria-labelledby="cp-page-tab-staff" data-cp-page-panel="staff" hidden>
            <section class="cp-card cp-page-staff-section">
                <div class="cp-card-header">
                    <div>
                        <span class="cp-section-number"><i class="bi bi-people" aria-hidden="true"></i></span>
                        <h3><?php esc_html_e('Staff Grid', 'client-portal'); ?></h3>
                        <p><?php esc_html_e('The publication staff exactly as visitors see them. Changes are saved with the page.', 'client-portal'); ?></p>
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-cp-open-details-tab><i class="bi bi-arrow-left" aria-hidden="true"></i> <?php esc_html_e('Back to Page Details', 'client-portal'); ?></button>
                    <a class="cp-page-preview-link" href="<?php echo esc_url($page_data['permalink'] ?: cp_admin_url('cp-pages')); ?>" target="_blank" rel="noopener noreferrer">
                        <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> <?php esc_html_e('View Page', 'client-portal'); ?>
                    </a>
                </div>
                <div class="cp-builder-section-body">
                    <div class="cp-page-staff-blocks" data-cp-staff-block-list>
                        <?php foreach ($staff_blocks as $staff_index => $block) : cp_render_page_block_editor($block, count($content_blocks) + $staff_index); endforeach; ?>
                    </div>
                </div>
            </section>
        </div>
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
<?php endif; ?>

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
