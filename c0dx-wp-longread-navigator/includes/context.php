<?php

if (!defined('ABSPATH')) {
    exit;
}

function c0dx_wln_is_rest_request() {
    return (defined('REST_REQUEST') && REST_REQUEST) || (function_exists('wp_is_json_request') && wp_is_json_request());
}

/**
 * The queried publication, never an ID supplied by a shortcode.
 * The main content filter and shortcode additionally check their rendering context.
 */
function c0dx_wln_current_publication() {
    if (is_admin() || !is_singular() || !is_main_query() || is_feed() || c0dx_wln_is_rest_request()) {
        return null;
    }
    $publication = get_queried_object();
    return $publication instanceof WP_Post && !post_password_required($publication) ? $publication : null;
}

function c0dx_wln_can_show_for_post($post, $options = null, $manual = false) {
    $options = $options ?: c0dx_wln_get_options();
    if (!$post instanceof WP_Post || !in_array($post->post_type, $options['enabled_post_types'], true)) {
        return false;
    }
    $state = get_post_meta($post->ID, C0DX_WLN_META_STATE, true);
    if ($state === 'disabled') {
        return false;
    }
    return $state === 'enabled' || $manual || $options['default_state'] === 'auto';
}

function c0dx_wln_should_enable_for_post($post_id, $options = null) {
    return c0dx_wln_can_show_for_post(get_post($post_id), $options);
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
