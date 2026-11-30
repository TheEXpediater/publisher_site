<?php

if (!defined('ABSPATH')) {
    exit;
}

$notice = isset($notice) ? $notice : null;

// The same reusable modal the Pages Manager opens from Edit; auto-opened
// here so a direct editor URL gets the identical Access Restricted message.
cp_render_page_access_modal(true);
?>
<div class="cp-page-heading">
    <div>
        <a class="cp-back-link" href="<?php echo esc_url(cp_admin_url('cp-pages')); ?>"><i class="bi bi-arrow-left"></i> <?php esc_html_e('Back to Pages', 'client-portal'); ?></a>
        <p class="cp-eyebrow"><?php esc_html_e('Enterprise1979 Page Builder', 'client-portal'); ?></p>
        <h2><?php echo esc_html(cp_page_access_denied_title()); ?></h2>
    </div>
</div>

<?php cp_render_admin_notice($notice); ?>

<section class="cp-card cp-page-access-denied-card">
    <span class="cp-page-access-denied-icon" aria-hidden="true"><i class="bi bi-shield-lock"></i></span>
    <h3><?php echo esc_html(cp_page_access_denied_title()); ?></h3>
    <p><?php echo esc_html(cp_page_access_denied_message()); ?></p>
    <a class="btn btn-primary" href="<?php echo esc_url(cp_admin_url('cp-pages')); ?>"><?php esc_html_e('Close', 'client-portal'); ?></a>
</section>
