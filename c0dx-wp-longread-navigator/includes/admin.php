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
    check_admin_referer('c0dx_wln_reset_settings', 'c0dx_wln_reset_nonce');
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
    <div class="c0dx-wln-field c0dx-wln-number">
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
        'floating' => __('Floating button', 'c0dx-wp-longread-navigator'),
        'drawer' => __('Slide-out panel', 'c0dx-wp-longread-navigator'),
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
        'drawer' => __('Slide-out panel', 'c0dx-wp-longread-navigator'),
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
    if ($is_settings_page) {
        c0dx_wln_design_assets();
        if (current_user_can('upload_files')) {
            wp_enqueue_media();
        }
        $labels = require C0DX_WLN_DIR . 'includes/studio-labels.php';
        $labels['images'] = array();
        $design = json_decode(c0dx_wln_get_options()['design'], true);
        $entries = $design['library'] ?? array();
        $entries[] = array('style' => $design['style'] ?? array());
        foreach ($entries as $entry) {
            $id = $entry['style']['button_media'] ?? 0;
            if ($id) {
                $labels['images'][$id] = c0dx_wln_icon_src($id);
            }
        }
        $palette = 'assets/js/palette.js';
        wp_enqueue_script('c0dx-wln-palette', C0DX_WLN_URL . $palette, array(), (string) filemtime(C0DX_WLN_DIR . $palette), true);
        wp_enqueue_style('c0dx-wln-studio', C0DX_WLN_URL . 'assets/css/studio.css', array(), (string) filemtime(C0DX_WLN_DIR . 'assets/css/studio.css'));
        wp_enqueue_script('c0dx-wln-studio', C0DX_WLN_URL . 'assets/js/studio.js', array('c0dx-wln-design','c0dx-wln-palette'), (string) filemtime(C0DX_WLN_DIR . 'assets/js/studio.js'), true);
        wp_localize_script('c0dx-wln-studio', 'c0dxWlnStudio', $labels);
        $js = 'assets/js/admin.js';
        wp_enqueue_script('c0dx-wln-admin', C0DX_WLN_URL . $js, array('c0dx-wln-studio'), (string) filemtime(C0DX_WLN_DIR . $js), true);
        wp_localize_script('c0dx-wln-admin', 'c0dxWlnAdmin', array(
            'url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('c0dx_wln_save'),
            'dirty' => __('Unsaved changes', 'c0dx-wp-longread-navigator'),
            'busy' => __('Saving…', 'c0dx-wp-longread-navigator'),
            'saved' => __('Settings saved.', 'c0dx-wp-longread-navigator'),
            'error' => __('Save not confirmed. Your edits are still here. Please try again.', 'c0dx-wp-longread-navigator'),
            'reset' => __('Reset both tabs to defaults and discard unsaved changes?', 'c0dx-wp-longread-navigator'),
        ));
    }
    $css = 'assets/css/admin.css';
    wp_enqueue_style('c0dx-wln-admin', C0DX_WLN_URL . $css, array(), (string) filemtime(C0DX_WLN_DIR . $css));
}

// A combined request must explicitly supply every field, including unchecked boxes.
function c0dx_wln_admin_payload($input) {
    $defaults = c0dx_wln_defaults();
    if (!is_array($input) || array_diff_key($defaults, $input) || array_diff_key($input, $defaults)) {
        return false;
    }
    foreach ($input as $key => $value) {
        if ($key === 'enabled_post_types') {
            if (!is_array($value) || array_values($value) !== $value || count(array_filter($value, 'is_string')) !== count($value)) {
                return false;
            }
        } elseif (!is_string($value)) {
            return false;
        }
    }
    if (c0dx_wln_design_payload($input['design']) === false) {
        return false;
    }
    return c0dx_wln_sanitize_options($input);
}

function c0dx_wln_ajax_save() {
    if (!current_user_can('manage_options') || !check_ajax_referer('c0dx_wln_save', 'nonce', false)) {
        wp_send_json_error(__('Insufficient permissions.', 'c0dx-wp-longread-navigator'), 403);
    }
    $raw = $_POST['settings'] ?? '';
    $options = is_string($raw) ? c0dx_wln_admin_payload(json_decode(wp_unslash($raw), true)) : false;
    if ($options === false) {
        wp_send_json_error(__('Invalid settings. Nothing was saved.', 'c0dx-wp-longread-navigator'), 400);
    }
    update_option(C0DX_WLN_OPTION, $options);
    $stored = get_option(C0DX_WLN_OPTION, c0dx_wln_defaults());
    if ($stored !== $options) {
        wp_send_json_error(__('Could not save settings.', 'c0dx-wp-longread-navigator'), 500);
    }
    wp_send_json_success($stored);
}
