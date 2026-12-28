<?php

if (!defined('ABSPATH')) {
    exit;
}

function c0dx_wln_is_rest_request() {
    return (defined('REST_REQUEST') && REST_REQUEST) || (function_exists('wp_is_json_request') && wp_is_json_request());
}

function c0dx_wln_should_enable_for_post($post_id, $options = null) {
    $options = $options ?: c0dx_wln_get_options();
    $post = get_post($post_id);
    if (!$post) {
        return false;
    }
    if (!in_array($post->post_type, $options['enabled_post_types'], true)) {
        return false;
    }
    $state = get_post_meta($post_id, C0DX_WLN_META_STATE, true);
    if ($state === 'enabled') {
        return true;
    }
    if ($state === 'disabled') {
        return false;
    }
    return $options['default_state'] === 'auto';
}

function c0dx_wln_get_post_config($post_id) {
    $options = c0dx_wln_get_options();
    $display = get_post_meta($post_id, C0DX_WLN_META_DISPLAY, true);
    $mobile = get_post_meta($post_id, C0DX_WLN_META_MOBILE, true);
    $source = get_post_meta($post_id, C0DX_WLN_META_SOURCE, true);
    $title = get_post_meta($post_id, C0DX_WLN_META_TITLE, true);

    return array_merge($options, array(
        'desktop_display_resolved' => $display && $display !== 'inherit' ? $display : $options['desktop_display'],
        'mobile_display_resolved' => $mobile && $mobile !== 'inherit' ? $mobile : $options['mobile_display'],
        'source_mode_resolved' => $source && $source !== 'inherit' ? $source : $options['source_mode'],
        'nav_title_resolved' => $title !== '' ? $title : $options['nav_title'],
    ));
}
