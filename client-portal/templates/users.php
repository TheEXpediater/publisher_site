<?php

if (!defined('ABSPATH')) {
    exit;
}

$editing_user = isset($editing_user) ? $editing_user : null;
$can_create = current_user_can('create_users');
?>
<div class="cp-page-heading"><div><p class="cp-eyebrow"><?php esc_html_e('Team', 'client-portal'); ?></p><h2><?php esc_html_e('User Manager', 'client-portal'); ?></h2><p><?php esc_html_e('Manage administrators, editors, and authors with editorial roles.', 'client-portal'); ?></p></div><?php if ($can_create) : ?><button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#cp-user-modal"><i class="bi bi-person-plus" aria-hidden="true"></i> <?php esc_html_e('Add User', 'client-portal'); ?></button><?php endif; ?></div>
<?php cp_render_notice($notice); ?>
<section class="cp-card cp-table-card"><div class="cp-card-header"><div><h3><?php esc_html_e('Portal Users', 'client-portal'); ?></h3><p><?php echo esc_html(sprintf(_n('%s portal account', '%s portal accounts', count($users), 'client-portal'), number_format_i18n(count($users)))); ?></p></div></div><div class="table-responsive"><table class="cp-table table"><thead><tr><th><?php esc_html_e('Avatar', 'client-portal'); ?></th><th><?php esc_html_e('Username', 'client-portal'); ?></th><th><?php esc_html_e('Email', 'client-portal'); ?></th><th><?php esc_html_e('Role', 'client-portal'); ?></th><th><?php esc_html_e('Status', 'client-portal'); ?></th><th><?php esc_html_e('Actions', 'client-portal'); ?></th></tr></thead><tbody>
<?php if ($users) : foreach ($users as $user) : $primary_role = isset($user->roles[0]) ? $user->roles[0] : ''; $is_owner_row = cp_is_protected_owner_user($user); ?>
    <tr><td><span class="cp-table-avatar"><?php echo wp_kses_post(cp_get_user_avatar_html($user->ID, 42)); ?></span></td><td><strong><?php echo esc_html($user->user_login); ?></strong><small class="cp-table-subtitle"><?php echo esc_html($user->display_name); ?></small></td><td><?php echo esc_html($user->user_email); ?></td><td><span class="cp-role-badge"><?php echo $is_owner_row ? esc_html__('Owner', 'client-portal') : esc_html(isset(wp_roles()->role_names[$primary_role]) ? translate_user_role(wp_roles()->role_names[$primary_role]) : __('No role', 'client-portal')); ?></span></td><td><span class="cp-badge cp-badge-<?php echo 0 === (int) $user->user_status ? 'success' : 'warning'; ?>"><?php echo 0 === (int) $user->user_status ? esc_html__('Active', 'client-portal') : esc_html__('Pending', 'client-portal'); ?></span></td><td><?php if ($is_owner_row) : ?><span class="cp-badge cp-badge-secondary" title="<?php esc_attr_e('This owner account is protected and cannot be modified from the publisher portal.', 'client-portal'); ?>"><i class="bi bi-shield-lock" aria-hidden="true"></i> <?php esc_html_e('Protected', 'client-portal'); ?></span><?php else : ?><div class="cp-actions">
        <?php if (current_user_can('edit_user', $user->ID)) : ?><a class="btn btn-sm btn-outline-primary" href="<?php echo esc_url(wp_nonce_url(cp_admin_url('cp-users', ['action' => 'edit', 'id' => $user->ID]), 'cp_edit_user_' . $user->ID)); ?>"><i class="bi bi-pencil"></i><span><?php esc_html_e('Edit', 'client-portal'); ?></span></a><?php endif; ?>
        <?php if ($user->ID !== get_current_user_id() && current_user_can('delete_user', $user->ID)) : ?><a class="btn btn-sm btn-outline-danger" data-cp-confirm="<?php echo esc_attr__('Delete this user permanently?', 'client-portal'); ?>" data-cp-confirm-title="<?php echo esc_attr__('Delete user', 'client-portal'); ?>" data-cp-confirm-label="<?php echo esc_attr__('Delete', 'client-portal'); ?>" data-cp-confirm-tone="danger" href="<?php echo esc_url(wp_nonce_url(cp_admin_url('cp-users', ['action' => 'delete', 'id' => $user->ID]), 'cp_delete_user_' . $user->ID)); ?>"><i class="bi bi-trash"></i><span><?php esc_html_e('Delete', 'client-portal'); ?></span></a><?php endif; ?>
    </div><?php endif; ?></td></tr>
<?php endforeach; else : ?><tr><td colspan="6" class="cp-empty-state"><?php esc_html_e('No users found.', 'client-portal'); ?></td></tr><?php endif; ?>
</tbody></table></div></section>
<?php if ($can_create || $editing_user) : ?>
<div class="modal fade cp-modal" id="cp-user-modal" tabindex="-1" aria-labelledby="cp-user-modal-title" aria-hidden="true" data-cp-open="<?php echo esc_attr($editing_user ? '1' : '0'); ?>"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="post" action="<?php echo esc_url(cp_admin_url('cp-users')); ?>" enctype="multipart/form-data">
    <?php wp_nonce_field('cp_save_user', 'cp_user_nonce'); ?><input type="hidden" name="cp_user_action" value="save"><input type="hidden" name="user_id" value="<?php echo esc_attr($editing_user ? $editing_user->ID : 0); ?>">
    <div class="modal-header"><div><p class="cp-eyebrow mb-1"><?php esc_html_e('Account', 'client-portal'); ?></p><h2 class="modal-title" id="cp-user-modal-title"><?php echo $editing_user ? esc_html__('Edit User', 'client-portal') : esc_html__('Add User', 'client-portal'); ?></h2></div><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="<?php esc_attr_e('Close', 'client-portal'); ?>"></button></div>
    <div class="modal-body">
    <div class="mb-3 cp-profile-photo-field">
        <label class="form-label d-block"><?php esc_html_e('Profile Photo', 'client-portal'); ?></label>
        <div class="cp-profile-photo-picker">
            <span class="cp-profile-photo-preview" data-cp-profile-photo-preview>
                <?php if ($editing_user && cp_get_user_profile_image_id($editing_user->ID)) : ?>
                    <?php echo wp_kses_post(cp_get_user_avatar_html($editing_user->ID, 96)); ?>
                <?php else : ?>
                    <span class="cp-profile-photo-placeholder" aria-hidden="true"><i class="bi bi-person"></i></span>
                <?php endif; ?>
            </span>
            <div class="cp-profile-photo-controls">
                <input type="hidden" name="remove_profile_image" value="0" data-cp-remove-profile-image>
                <label class="btn btn-sm btn-outline-secondary" for="cp-user-profile-image">
                    <i class="bi bi-camera" aria-hidden="true"></i>
                    <?php echo $editing_user ? esc_html__('Change Profile Photo', 'client-portal') : esc_html__('Choose Profile Photo', 'client-portal'); ?>
                </label>
                <input class="visually-hidden" type="file" id="cp-user-profile-image" name="profile_image" accept="image/jpeg,image/png,image/webp" data-cp-profile-photo-input>
                <?php if ($editing_user && cp_get_user_profile_image_id($editing_user->ID)) : ?>
                    <button type="button" class="btn btn-sm btn-outline-danger" data-cp-remove-profile-photo>
                        <i class="bi bi-trash" aria-hidden="true"></i>
                        <?php esc_html_e('Remove Photo', 'client-portal'); ?>
                    </button>
                <?php endif; ?>
                <span class="cp-profile-photo-filename" data-cp-profile-photo-filename><?php esc_html_e('No photo selected', 'client-portal'); ?></span>
                <div class="form-text"><?php esc_html_e('JPG, PNG, or WebP. Max 3MB.', 'client-portal'); ?></div>
            </div>
        </div>
    </div>
    <div class="mb-3"><label class="form-label" for="cp-display-name"><?php esc_html_e('Display name', 'client-portal'); ?></label><input class="form-control" id="cp-display-name" name="display_name" value="<?php echo esc_attr($editing_user ? $editing_user->display_name : ''); ?>" required></div>
    <?php if (!$editing_user) : ?><div class="mb-3"><label class="form-label" for="cp-username"><?php esc_html_e('Username', 'client-portal'); ?></label><input class="form-control" id="cp-username" name="username" autocomplete="off" required></div><?php else : ?><div class="mb-3"><label class="form-label"><?php esc_html_e('Username', 'client-portal'); ?></label><input class="form-control" value="<?php echo esc_attr($editing_user->user_login); ?>" disabled><div class="form-text"><?php esc_html_e('Portal account usernames cannot be changed.', 'client-portal'); ?></div></div><?php endif; ?>
    <div class="mb-3"><label class="form-label" for="cp-user-email"><?php esc_html_e('Email', 'client-portal'); ?></label><input class="form-control" id="cp-user-email" name="email" type="email" value="<?php echo esc_attr($editing_user ? $editing_user->user_email : ''); ?>" required></div>
    <div class="mb-3"><label class="form-label" for="cp-user-role"><?php esc_html_e('Role', 'client-portal'); ?></label><select class="form-select" id="cp-user-role" name="role"><?php foreach ($available_roles as $role => $label) : ?><option value="<?php echo esc_attr($role); ?>" <?php selected($editing_user ? ($editing_user->roles[0] ?? 'author') : 'author', $role); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></div>
    <div><label class="form-label" for="cp-user-password"><?php echo $editing_user ? esc_html__('New password (optional)', 'client-portal') : esc_html__('Password', 'client-portal'); ?></label><input class="form-control" id="cp-user-password" name="password" type="password" autocomplete="new-password"<?php if (!$editing_user) : ?> required<?php endif; ?>></div></div>
    <div class="modal-footer"><a class="btn btn-outline-secondary" href="<?php echo esc_url(cp_admin_url('cp-users')); ?>"><?php esc_html_e('Cancel', 'client-portal'); ?></a><button class="btn btn-primary" type="submit"><?php echo $editing_user ? esc_html__('Update User', 'client-portal') : esc_html__('Create User', 'client-portal'); ?></button></div>
</form></div></div></div>
<?php endif; ?>
