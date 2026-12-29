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
            <a class="nav-tab<?php echo $tab === $name ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url(c0dx_wln_settings_url($name)); ?>" <?php if ($tab === $name) : ?>aria-current="page"<?php endif; ?>><?php echo esc_html($label); ?></a>
        <?php endforeach; ?>
    </nav>
    <form method="post" action="options.php" id="c0dx-wln-settings">
        <?php settings_fields('c0dx_wln_settings'); ?>
        <input type="hidden" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[_section]" value="<?php echo esc_attr($tab); ?>">
        <?php if ($tab === 'appearance') : ?>
            <?php require C0DX_WLN_DIR . 'views/settings-appearance.php'; ?>
        <?php else : ?>
            <?php require C0DX_WLN_DIR . 'views/settings-general.php'; ?>
        <?php endif; ?>
        <div class="card c0dx-wln-card c0dx-wln-savebar">
            <?php submit_button(__('Save settings', 'c0dx-wp-longread-navigator'), 'primary', 'submit', false); ?>
            <span class="description"><?php esc_html_e('Only settings on this tab are saved.', 'c0dx-wp-longread-navigator'); ?></span>
        </div>
    </form>
    <?php if ($tab === 'general') : ?>
        <div class="c0dx-wln-grid c0dx-wln-maintenance">
            <?php C0DX_WLN_Updater::render_status(); ?>
            <section class="card c0dx-wln-card">
                <h2><?php esc_html_e('Reset settings', 'c0dx-wp-longread-navigator'); ?></h2>
                <p><?php esc_html_e('Restores all global settings, including appearance and the data retention option. Individual publication settings and content are not changed.', 'c0dx-wp-longread-navigator'); ?></p>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="c0dx-wln-card-bottom">
                    <input type="hidden" name="action" value="c0dx_wln_reset">
                    <?php wp_nonce_field('c0dx_wln_reset_settings'); ?>
                    <?php submit_button(__('Reset to defaults', 'c0dx-wp-longread-navigator'), 'secondary', 'submit', false); ?>
                </form>
            </section>
        </div>
    <?php endif; ?>
</div>
