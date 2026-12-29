<?php

if (!defined('ABSPATH')) {
    exit;
}

function c0dx_wln_is_supported_editor_screen($screen = null) {
    $screen = $screen ?: get_current_screen();
    if (!$screen || $screen->base !== 'post' || empty($screen->post_type)) {
        return false;
    }

    $options = c0dx_wln_get_options();
    return in_array($screen->post_type, $options['enabled_post_types'], true);
}

function c0dx_wln_enqueue_block_editor_assets() {
    if (!c0dx_wln_is_supported_editor_screen()) {
        return;
    }

    wp_enqueue_script(
        'c0dx-wln-editor',
        C0DX_WLN_URL . 'assets/js/editor-gutenberg.js',
        array('wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-compose', 'wp-hooks', 'wp-i18n'),
        C0DX_WLN_VERSION,
        true
    );
    wp_localize_script('c0dx-wln-editor', 'c0dxWlnEditor', array(
        'pointClass' => 'c0dx-wln-point',
        'enableLevels' => !empty(c0dx_wln_get_options()['enable_levels']),
    ));
    if (function_exists('wp_set_script_translations')) {
        wp_set_script_translations('c0dx-wln-editor', 'c0dx-wp-longread-navigator', C0DX_WLN_DIR . 'languages');
    }
}

function c0dx_wln_tinymce_hooks($screen) {
    if (!c0dx_wln_is_supported_editor_screen($screen)) {
        return;
    }
    $post_type = get_post_type_object($screen->post_type);
    if (!$post_type || !current_user_can($post_type->cap->edit_posts)) {
        return;
    }
    if (get_user_option('rich_editing') !== 'true') {
        return;
    }
    add_filter('mce_external_plugins', 'c0dx_wln_tinymce_plugin');
    add_filter('mce_buttons', 'c0dx_wln_tinymce_button');
    add_filter('tiny_mce_before_init', 'c0dx_wln_tinymce_init');
}

function c0dx_wln_tinymce_init($settings) {
    // WordPress _WP_Editors::_parse_init expects a JSON object string, not an array.
    $settings['c0dx_wln_i18n'] = wp_json_encode(array(
        'buttonText' => __('Nav point', 'c0dx-wp-longread-navigator'),
        'buttonTooltip' => __('Add to longread navigation', 'c0dx-wp-longread-navigator'),
        'dialogTitle' => __('Longread navigation point', 'c0dx-wp-longread-navigator'),
        'anchorId' => __('Anchor ID', 'c0dx-wp-longread-navigator'),
        'shortTitle' => __('Short title', 'c0dx-wp-longread-navigator'),
        'level' => __('Level', 'c0dx-wp-longread-navigator'),
        'fallbackText' => __('Navigation point', 'c0dx-wp-longread-navigator'),
    ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    return $settings;
}

function c0dx_wln_tinymce_plugin($plugins) {
    $plugins['c0dx_wln_tinymce'] = C0DX_WLN_URL . 'assets/js/tinymce-plugin.js';
    return $plugins;
}

function c0dx_wln_tinymce_button($buttons) {
    $buttons[] = 'c0dx_wln_point';
    return $buttons;
}
