<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="card c0dx-wln-card c0dx-wln-update-status">
    <h2><?php esc_html_e('Plugin updates', 'c0dx-wp-longread-navigator'); ?></h2>
    <p class="c0dx-wln-update-state c0dx-wln-update-state--<?php echo esc_attr($status['state']); ?>" role="status"><?php echo esc_html(self::status_message($status)); ?></p>
    <p class="description"><?php esc_html_e('Last check', 'c0dx-wp-longread-navigator'); ?>:
        <?php echo esc_html($status['checked_at'] ? wp_date(get_option('date_format') . ' ' . get_option('time_format'), $status['checked_at']) : __('No data', 'c0dx-wp-longread-navigator')); ?></p>
    <p class="c0dx-wln-card-bottom c0dx-wln-actions"><a class="button" href="<?php echo esc_url(self::check_url('settings')); ?>"><?php esc_html_e('Check for updates', 'c0dx-wp-longread-navigator'); ?></a>
        <?php $update_url = self::native_update_url($status); ?>
        <?php if ($update_url !== '') : ?>
            <a class="button button-primary" id="c0dx-wln-update-now" href="<?php echo esc_url($update_url); ?>"><?php esc_html_e('Update now', 'c0dx-wp-longread-navigator'); ?></a>
        <?php endif; ?>
        <a href="<?php echo esc_url(self::URI . '/releases'); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('GitHub releases', 'c0dx-wp-longread-navigator'); ?></a>
    </p>
</div>
