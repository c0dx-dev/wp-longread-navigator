<?php

if (!defined('ABSPATH')) {
    exit;
}

function c0dx_wln_settings_url() {
    return admin_url('admin.php?page=c0dx-wp-longread-navigator');
}

function c0dx_wln_plugin_action_links($links) {
    $settings_link = '<a href="' . esc_url(c0dx_wln_settings_url()) . '">' . esc_html__('Settings', 'c0dx-wp-longread-navigator') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}

function c0dx_wln_register_settings() {
    register_setting('c0dx_wln_settings', C0DX_WLN_OPTION, array(
        'type' => 'array',
        'sanitize_callback' => 'c0dx_wln_sanitize_options',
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
    require C0DX_WLN_DIR . 'views/settings.php';
}

function c0dx_wln_select($name, $value, $items) {
    echo '<select name="' . esc_attr($name) . '">';
    foreach ($items as $key => $label) {
        echo '<option value="' . esc_attr($key) . '" ' . selected($value, $key, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select>';
}

function c0dx_wln_checkbox_row($key, $label, $options) {
    echo '<tr><th scope="row">' . esc_html($label) . '</th><td><label><input type="checkbox" name="' . esc_attr(C0DX_WLN_OPTION) . '[' . esc_attr($key) . ']" value="1" ' . checked(!empty($options[$key]), true, false) . '> ' . esc_html__('Enabled', 'c0dx-wp-longread-navigator') . '</label></td></tr>';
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
    $source = get_post_meta($post->ID, C0DX_WLN_META_SOURCE, true) ?: 'inherit';
    $title = get_post_meta($post->ID, C0DX_WLN_META_TITLE, true);
    $options = c0dx_wln_get_options();
    $diagnostics = c0dx_wln_extract_points($post->post_content, $options, false);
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
    $source = c0dx_wln_sanitize_select($_POST['c0dx_wln_source'] ?? 'inherit', c0dx_wln_allowed_sources(), 'inherit');
    $title = sanitize_text_field(wp_unslash($_POST['c0dx_wln_title'] ?? ''));

    update_post_meta($post_id, C0DX_WLN_META_STATE, $state);
    update_post_meta($post_id, C0DX_WLN_META_DISPLAY, $display);
    update_post_meta($post_id, C0DX_WLN_META_MOBILE, $mobile);
    update_post_meta($post_id, C0DX_WLN_META_SOURCE, $source);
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

    wp_enqueue_style('c0dx-wln-admin', C0DX_WLN_URL . 'assets/css/admin.css', array(), C0DX_WLN_VERSION);
}
