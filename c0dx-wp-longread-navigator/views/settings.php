<?php

if (!defined('ABSPATH')) {
    exit;
}

    ?>
    <div class="wrap c0dx-wln-admin">
        <h1>c0dx: WP Longread Navigator</h1>
        <p><?php echo esc_html__('Controlled navigation for long articles based on manually marked anchors.', 'c0dx-wp-longread-navigator'); ?></p>
        <?php if (!empty($_GET['c0dx_wln_reset'])) : ?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html__('Settings have been reset.', 'c0dx-wp-longread-navigator'); ?></p></div>
        <?php endif; ?>
        <?php C0DX_WLN_Updater::render_status(); ?>
        <form method="post" action="options.php">
            <?php settings_fields('c0dx_wln_settings'); ?>
            <h2><?php echo esc_html__('General', 'c0dx-wp-longread-navigator'); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php echo esc_html__('Post types', 'c0dx-wp-longread-navigator'); ?></th>
                    <td>
                        <?php foreach ($post_types as $post_type) : ?>
                            <label class="c0dx-wln-check"><input type="checkbox" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[enabled_post_types][]" value="<?php echo esc_attr($post_type->name); ?>" <?php checked(in_array($post_type->name, $options['enabled_post_types'], true)); ?>> <?php echo esc_html($post_type->labels->singular_name); ?> <code><?php echo esc_html($post_type->name); ?></code></label><br>
                        <?php endforeach; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__('Default state', 'c0dx-wp-longread-navigator'); ?></th>
                    <td>
                        <select name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[default_state]">
                            <option value="manual" <?php selected($options['default_state'], 'manual'); ?>><?php echo esc_html__('Manual: enable per post', 'c0dx-wp-longread-navigator'); ?></option>
                            <option value="auto" <?php selected($options['default_state'], 'auto'); ?>><?php echo esc_html__('Automatic: enabled for selected post types', 'c0dx-wp-longread-navigator'); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__('Navigation title', 'c0dx-wp-longread-navigator'); ?></th>
                    <td><input type="text" class="regular-text" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[nav_title]" value="<?php echo esc_attr($options['nav_title']); ?>"></td>
                </tr>
            </table>

            <h2><?php echo esc_html__('Display', 'c0dx-wp-longread-navigator'); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php echo esc_html__('Desktop display', 'c0dx-wp-longread-navigator'); ?></th>
                    <td><?php c0dx_wln_select(C0DX_WLN_OPTION . '[desktop_display]', $options['desktop_display'], c0dx_wln_display_labels(false)); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__('Mobile display', 'c0dx-wp-longread-navigator'); ?></th>
                    <td><?php c0dx_wln_select(C0DX_WLN_OPTION . '[mobile_display]', $options['mobile_display'], c0dx_wln_mobile_labels(false)); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__('Experimental levels', 'c0dx-wp-longread-navigator'); ?></th>
                    <td><label><input type="checkbox" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[enable_levels]" value="1" <?php checked($options['enable_levels']); ?>> <?php echo esc_html__('Enable data-nav-level support', 'c0dx-wp-longread-navigator'); ?></label></td>
                </tr>
            </table>

            <h2><?php echo esc_html__('Behavior', 'c0dx-wp-longread-navigator'); ?></h2>
            <table class="form-table" role="presentation">
                <?php c0dx_wln_checkbox_row('smooth_scroll', __('Smooth scrolling', 'c0dx-wp-longread-navigator'), $options); ?>
                <?php c0dx_wln_checkbox_row('highlight_active', __('Highlight active section', 'c0dx-wp-longread-navigator'), $options); ?>
                <?php c0dx_wln_checkbox_row('update_hash_click', __('Update URL hash on click', 'c0dx-wp-longread-navigator'), $options); ?>
                <?php c0dx_wln_checkbox_row('update_hash_scroll', __('Update URL hash on scroll', 'c0dx-wp-longread-navigator'), $options); ?>
                <?php c0dx_wln_checkbox_row('close_mobile_click', __('Close mobile panel after click', 'c0dx-wp-longread-navigator'), $options); ?>
                <?php c0dx_wln_checkbox_row('include_admin_bar', __('Add WordPress admin bar height to offset', 'c0dx-wp-longread-navigator'), $options); ?>
                <tr><th scope="row"><?php echo esc_html__('Desktop scroll offset', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="0" max="500" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[scroll_offset]" value="<?php echo esc_attr($options['scroll_offset']); ?>"> px</td></tr>
                <tr><th scope="row"><?php echo esc_html__('Mobile scroll offset', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="0" max="500" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[mobile_scroll_offset]" value="<?php echo esc_attr($options['mobile_scroll_offset']); ?>"> px</td></tr>
            </table>

            <h2><?php echo esc_html__('Appearance', 'c0dx-wp-longread-navigator'); ?></h2>
            <table class="form-table" role="presentation">
                <?php foreach (array(
                    'bg_color' => __('Background', 'c0dx-wp-longread-navigator'),
                    'text_color' => __('Text', 'c0dx-wp-longread-navigator'),
                    'muted_color' => __('Muted text', 'c0dx-wp-longread-navigator'),
                    'active_color' => __('Active item', 'c0dx-wp-longread-navigator'),
                    'border_color' => __('Border', 'c0dx-wp-longread-navigator'),
                ) as $key => $label) : ?>
                    <tr><th scope="row"><?php echo esc_html($label); ?></th><td><input type="color" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($options[$key]); ?>"></td></tr>
                <?php endforeach; ?>
                <tr><th scope="row"><?php echo esc_html__('Panel width', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="180" max="520" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[width]" value="<?php echo esc_attr($options['width']); ?>"> px</td></tr>
                <tr><th scope="row"><?php echo esc_html__('Padding', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="0" max="80" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[padding]" value="<?php echo esc_attr($options['padding']); ?>"> px</td></tr>
                <tr><th scope="row"><?php echo esc_html__('Border radius', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="0" max="60" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[radius]" value="<?php echo esc_attr($options['radius']); ?>"> px</td></tr>
                <tr><th scope="row"><?php echo esc_html__('Font size', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="10" max="24" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[font_size]" value="<?php echo esc_attr($options['font_size']); ?>"> px</td></tr>
                <tr><th scope="row"><?php echo esc_html__('z-index', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="1" max="999999" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[z_index]" value="<?php echo esc_attr($options['z_index']); ?>"></td></tr>
                <tr><th scope="row"><?php echo esc_html__('Max item title length', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="20" max="200" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[max_title_length]" value="<?php echo esc_attr($options['max_title_length']); ?>"> <?php echo esc_html__('characters', 'c0dx-wp-longread-navigator'); ?></td></tr>
                <?php c0dx_wln_checkbox_row('truncate_items', __('Truncate long item titles', 'c0dx-wp-longread-navigator'), $options); ?>
                <?php c0dx_wln_checkbox_row('load_css', __('Load plugin CSS', 'c0dx-wp-longread-navigator'), $options); ?>
            </table>
            <h2><?php echo esc_html__('Data retention', 'c0dx-wp-longread-navigator'); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php echo esc_html__('Uninstall', 'c0dx-wp-longread-navigator'); ?></th>
                    <td>
                        <label><input type="checkbox" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[purge_on_uninstall]" value="1" <?php checked($options['purge_on_uninstall'], 1); ?>> <?php echo esc_html__('Delete plugin data when uninstalling the plugin', 'c0dx-wp-longread-navigator'); ?></label>
                        <p class="description"><?php echo esc_html__('By default, settings and per-post navigation settings are retained for reinstallation. Enabling this option permanently removes them on uninstall. Deactivation always retains data. Publication content, markup, anchors and shortcodes are never changed by uninstall.', 'c0dx-wp-longread-navigator'); ?></p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="c0dx-wln-reset-form">
            <input type="hidden" name="action" value="c0dx_wln_reset">
            <?php wp_nonce_field('c0dx_wln_reset_settings'); ?>
            <?php submit_button(__('Reset to defaults', 'c0dx-wp-longread-navigator'), 'secondary', 'submit', false); ?>
        </form>
    </div>
    <?php
