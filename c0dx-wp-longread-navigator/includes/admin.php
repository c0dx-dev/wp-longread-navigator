<?php

if (!defined('ABSPATH')) {
    exit;
}

function c0dx_wln_settings_url($tab = 'general') {
    $url = admin_url('admin.php?page=c0dx-wp-longread-navigator');
    return $tab === 'appearance' ? add_query_arg('tab', 'appearance', $url) : $url;
}

function c0dx_wln_settings_tab() {
    return isset($_GET['tab']) && $_GET['tab'] === 'appearance' ? 'appearance' : 'general';
}

function c0dx_wln_plugin_action_links($links) {
    if (!current_user_can('manage_options')) {
        return $links;
    }
    $settings_link = '<a href="' . esc_url(c0dx_wln_settings_url()) . '">' . esc_html__('Settings', 'c0dx-wp-longread-navigator') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}

function c0dx_wln_register_settings() {
    register_setting('c0dx_wln_settings', C0DX_WLN_OPTION, array(
        'type' => 'array',
        'sanitize_callback' => 'c0dx_wln_sanitize_settings_submission',
        'default' => c0dx_wln_defaults(),
    ));
}

function c0dx_wln_admin_menu() {
    add_menu_page(
        __('c0dx: WP Longread Navigator', 'c0dx-wp-longread-navigator'),
        __('c0dx Longread Nav', 'c0dx-wp-longread-navigator'),
        'manage_options',
        'c0dx-wp-longread-navigator',
        'c0dx_wln_settings_page',
        'dashicons-list-view',
        81
    );
}

function c0dx_wln_reset_settings() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Insufficient permissions.', 'c0dx-wp-longread-navigator'));
    }
    check_admin_referer('c0dx_wln_reset_settings');
    update_option(C0DX_WLN_OPTION, c0dx_wln_defaults());
    wp_safe_redirect(add_query_arg('c0dx_wln_reset', '1', c0dx_wln_settings_url()));
    exit;
}

function c0dx_wln_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $options = c0dx_wln_get_options();
    $post_types = get_post_types(array('public' => true), 'objects');
    $tab = c0dx_wln_settings_tab();
    require C0DX_WLN_DIR . 'views/settings.php';
}

function c0dx_wln_select($name, $value, $items, $id = '') {
    echo '<select name="' . esc_attr($name) . '" id="' . esc_attr($id ?: $name) . '">';
    foreach ($items as $key => $label) {
        echo '<option value="' . esc_attr($key) . '" ' . selected($value, $key, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select>';
}

function c0dx_wln_field_id($key) {
    return 'c0dx-wln-' . $key;
}

function c0dx_wln_field_name($key) {
    return C0DX_WLN_OPTION . '[' . $key . ']';
}

function c0dx_wln_field_description($description) {
    if ($description !== '') {
        echo '<p class="description">' . esc_html($description) . '</p>';
    }
}

function c0dx_wln_checkbox_row($key, $label, $options, $description = '') {
    ?>
    <div class="c0dx-wln-field c0dx-wln-field--check">
        <label for="<?php echo esc_attr(c0dx_wln_field_id($key)); ?>">
            <input id="<?php echo esc_attr(c0dx_wln_field_id($key)); ?>" type="checkbox" name="<?php echo esc_attr(c0dx_wln_field_name($key)); ?>" value="1" <?php checked(!empty($options[$key]), true); ?>>
            <?php echo esc_html($label); ?>
        </label>
        <?php c0dx_wln_field_description($description); ?>
    </div>
    <?php
}

function c0dx_wln_number_row($key, $label, $options, $min, $max, $unit = '', $description = '') {
    ?>
    <div class="c0dx-wln-field">
        <label for="<?php echo esc_attr(c0dx_wln_field_id($key)); ?>"><?php echo esc_html($label); ?></label>
        <div class="c0dx-wln-control"><input id="<?php echo esc_attr(c0dx_wln_field_id($key)); ?>" type="number" min="<?php echo esc_attr($min); ?>" max="<?php echo esc_attr($max); ?>" step="1" name="<?php echo esc_attr(c0dx_wln_field_name($key)); ?>" value="<?php echo esc_attr($options[$key]); ?>"> <?php echo esc_html($unit); ?></div>
        <?php c0dx_wln_field_description($description); ?>
    </div>
    <?php
}

function c0dx_wln_select_row($key, $label, $options, $items, $description = '') {
    ?>
    <div class="c0dx-wln-field">
        <label for="<?php echo esc_attr(c0dx_wln_field_id($key)); ?>"><?php echo esc_html($label); ?></label>
        <?php c0dx_wln_select(c0dx_wln_field_name($key), $options[$key], $items, c0dx_wln_field_id($key)); ?>
        <?php c0dx_wln_field_description($description); ?>
    </div>
    <?php
}

function c0dx_wln_display_labels($with_inherit = true) {
    $labels = array(
        'before' => __('Before content', 'c0dx-wp-longread-navigator'),
        'inside' => __('Inside content, after first paragraph', 'c0dx-wp-longread-navigator'),
        'after' => __('After content', 'c0dx-wp-longread-navigator'),
        'fixed_left' => __('Fixed left', 'c0dx-wp-longread-navigator'),
        'fixed_right' => __('Fixed right', 'c0dx-wp-longread-navigator'),
        'manual' => __('Manual / shortcode only', 'c0dx-wp-longread-navigator'),
        'disabled' => __('Disabled', 'c0dx-wp-longread-navigator'),
    );
    if ($with_inherit) {
        return array_merge(array('inherit' => __('Use global setting', 'c0dx-wp-longread-navigator')), $labels);
    }
    return $labels;
}

function c0dx_wln_mobile_labels($with_inherit = true) {
    $labels = array(
        'dropdown' => __('Dropdown block', 'c0dx-wp-longread-navigator'),
        'floating' => __('Floating button', 'c0dx-wp-longread-navigator'),
        'disabled' => __('Disabled', 'c0dx-wp-longread-navigator'),
    );
    if ($with_inherit) {
        return array_merge(array('inherit' => __('Use global setting', 'c0dx-wp-longread-navigator')), $labels);
    }
    return $labels;
}

function c0dx_wln_add_meta_boxes() {
    $options = c0dx_wln_get_options();
    foreach ($options['enabled_post_types'] as $post_type) {
        add_meta_box(
            'c0dx_wln_meta',
            __('c0dx: WP Longread Navigator', 'c0dx-wp-longread-navigator'),
            'c0dx_wln_meta_box',
            $post_type,
            'side',
            'default'
        );
    }
}

function c0dx_wln_meta_box($post) {
    wp_nonce_field('c0dx_wln_save_meta', 'c0dx_wln_meta_nonce');
    $state = get_post_meta($post->ID, C0DX_WLN_META_STATE, true) ?: 'inherit';
    $display = get_post_meta($post->ID, C0DX_WLN_META_DISPLAY, true) ?: 'inherit';
    $mobile = get_post_meta($post->ID, C0DX_WLN_META_MOBILE, true) ?: 'inherit';
    $title = get_post_meta($post->ID, C0DX_WLN_META_TITLE, true);
    $options = c0dx_wln_get_options();
    $diagnostics = c0dx_wln_diagnose_points($post->post_content, $options);
    require C0DX_WLN_DIR . 'views/post-settings.php';
}

function c0dx_wln_save_meta_box($post_id, $post) {
    if (!isset($_POST['c0dx_wln_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['c0dx_wln_meta_nonce'])), 'c0dx_wln_save_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $state = c0dx_wln_sanitize_select($_POST['c0dx_wln_state'] ?? 'inherit', array('inherit', 'enabled', 'disabled'), 'inherit');
    $display = c0dx_wln_sanitize_select($_POST['c0dx_wln_display'] ?? 'inherit', c0dx_wln_allowed_displays(), 'inherit');
    $mobile = c0dx_wln_sanitize_select($_POST['c0dx_wln_mobile'] ?? 'inherit', c0dx_wln_allowed_mobile(), 'inherit');
    $title = sanitize_text_field(wp_unslash($_POST['c0dx_wln_title'] ?? ''));

    update_post_meta($post_id, C0DX_WLN_META_STATE, $state);
    update_post_meta($post_id, C0DX_WLN_META_DISPLAY, $display);
    update_post_meta($post_id, C0DX_WLN_META_MOBILE, $mobile);
    if ($title !== '') {
        update_post_meta($post_id, C0DX_WLN_META_TITLE, $title);
    } else {
        delete_post_meta($post_id, C0DX_WLN_META_TITLE);
    }
}

function c0dx_wln_admin_assets($hook) {
    $is_settings_page = $hook === 'toplevel_page_c0dx-wp-longread-navigator';
    $is_supported_editor = in_array($hook, array('post.php', 'post-new.php'), true) && c0dx_wln_is_supported_editor_screen();

    if (!$is_settings_page && !$is_supported_editor) {
        return;
    }

    // Replacing a build can change admin styles without changing the plugin version.
    $css = 'assets/css/admin.css';
    wp_enqueue_style('c0dx-wln-admin', C0DX_WLN_URL . $css, array(), (string) filemtime(C0DX_WLN_DIR . $css));
}
