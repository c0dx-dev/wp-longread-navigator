<?php
if (!defined('ABSPATH')) {
    exit;
}
$tabs = array(
    'general' => __('General', 'c0dx-wp-longread-navigator'),
    'appearance' => __('Appearance', 'c0dx-wp-longread-navigator'),
);
?>
<div class="wrap c0dx-wln-admin">
    <header class="c0dx-wln-header">
        <div class="c0dx-wln-spread">
            <h1>c0dx: WP Longread Navigator</h1>
            <span class="description">v<?php echo esc_html(C0DX_WLN_VERSION); ?></span>
        </div>
        <p class="description"><?php esc_html_e('Controlled navigation for long articles based on manually marked anchors.', 'c0dx-wp-longread-navigator'); ?></p>
        <div class="c0dx-wln-spread c0dx-wln-header-tools">
            <?php require C0DX_WLN_DIR . 'views/help.php'; ?>
            <div class="c0dx-wln-actions c0dx-wln-links">
                <a href="https://github.com/c0dx-dev/wp-longread-navigator" target="_blank" rel="noopener noreferrer">GitHub</a>
                <span aria-hidden="true">·</span>
                <a href="https://c0dx.ru/" target="_blank" rel="noopener noreferrer">c0dx.ru</a>
            </div>
        </div>
    </header>
    <?php settings_errors(); ?>
    <?php if (isset($_GET['c0dx_wln_reset']) && $_GET['c0dx_wln_reset'] === '1') : ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Settings have been reset.', 'c0dx-wp-longread-navigator'); ?></p></div>
    <?php endif; ?>
    <nav class="nav-tab-wrapper c0dx-wln-tabs" aria-label="<?php esc_attr_e('Plugin settings', 'c0dx-wp-longread-navigator'); ?>">
        <?php foreach ($tabs as $name => $label) : ?>
            <a aria-controls="c0dx-wln-<?php echo esc_attr($name); ?>" class="nav-tab<?php echo $tab === $name ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url(c0dx_wln_settings_url($name)); ?>" <?php if ($tab === $name) : ?>aria-current="page"<?php endif; ?>><?php echo esc_html($label); ?></a>
        <?php endforeach; ?>
    </nav>
    <form method="post" action="options.php" id="c0dx-wln-settings">
        <?php settings_fields('c0dx_wln_settings'); ?>
        <div id="c0dx-wln-general" data-panel="general">
            <?php require C0DX_WLN_DIR . 'views/settings-general.php'; ?>
        </div>
        <div id="c0dx-wln-appearance" data-panel="appearance">
            <?php require C0DX_WLN_DIR . 'views/settings-appearance.php'; ?>
        </div>
        <div class="card c0dx-wln-savebar">
            <?php submit_button(__('Save settings', 'c0dx-wp-longread-navigator'), 'primary', 'submit', false); ?>
            <span class="description"><?php esc_html_e('Changes on both tabs are saved.', 'c0dx-wp-longread-navigator'); ?></span>
            <output role="status" aria-live="polite"></output>
        </div>
    </form>
    <form method="post" id="c0dx-wln-reset" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="c0dx_wln_reset">
        <?php wp_nonce_field('c0dx_wln_reset_settings', 'c0dx_wln_reset_nonce', false); ?>
    </form>
</div>
