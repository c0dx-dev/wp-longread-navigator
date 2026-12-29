<?php

if (!defined('ABSPATH')) {
    exit;
}

function c0dx_wln_defaults() {
    return array(
        'enabled_post_types' => array('post', 'page'),
        'default_state' => 'manual',
        'desktop_display' => 'before',
        'mobile_display' => 'dropdown',
        'nav_title' => __('Content', 'c0dx-wp-longread-navigator'),
        'enable_levels' => 0,
        'smooth_scroll' => 1,
        'highlight_active' => 1,
        'update_hash_click' => 1,
        'update_hash_scroll' => 0,
        'close_mobile_click' => 1,
        'include_admin_bar' => 1,
        'scroll_offset' => 120,
        'mobile_scroll_offset' => 80,
        'bg_color' => '#ffffff',
        'text_color' => '#1f2937',
        'muted_color' => '#6b7280',
        'active_color' => '#0ea5e9',
        'border_color' => '#e5e7eb',
        'width' => 280,
        'padding' => 16,
        'radius' => 14,
        'font_size' => 14,
        'z_index' => 1000,
        'max_title_length' => 70,
        'truncate_items' => 1,
        'load_css' => 1,
        'purge_on_uninstall' => 0,
        'design' => '',
    );
}

function c0dx_wln_get_options() {
    $saved = get_option(C0DX_WLN_OPTION, array());
    if (!is_array($saved)) {
        $saved = array();
    }
    // Legacy source and JS switches are ignored, not migrated destructively.
    unset($saved['source_mode'], $saved['load_js']);
    // Destructive intent is explicit, never inferred from truthy/malformed values.
    $saved['purge_on_uninstall'] = in_array($saved['purge_on_uninstall'] ?? null, array(1, '1'), true) ? 1 : 0;
    return array_merge(c0dx_wln_defaults(), $saved);
}

function c0dx_wln_allowed_displays() {
    return array('inherit', 'before', 'inside', 'after', 'fixed_left', 'fixed_right', 'floating', 'drawer', 'manual', 'disabled');
}

function c0dx_wln_allowed_mobile() {
    return array('inherit', 'dropdown', 'floating', 'drawer', 'disabled');
}

function c0dx_wln_sanitize_bool($value) {
    return empty($value) ? 0 : 1;
}

function c0dx_wln_sanitize_select($value, $allowed, $default) {
    $value = sanitize_key((string) $value);
    return in_array($value, $allowed, true) ? $value : $default;
}

function c0dx_wln_sanitize_number($value, $default, $min, $max) {
    $value = absint($value);
    if ($value < $min || $value > $max) {
        return $default;
    }
    return $value;
}

function c0dx_wln_sanitize_options($input) {
    $defaults = c0dx_wln_defaults();
    $input = is_array($input) ? $input : array();
    $out = $defaults;

    $post_types = get_post_types(array('public' => true), 'names');
    $enabled_post_types = array();
    if (!empty($input['enabled_post_types']) && is_array($input['enabled_post_types'])) {
        foreach ($input['enabled_post_types'] as $post_type) {
            $post_type = sanitize_key($post_type);
            if (isset($post_types[$post_type])) {
                $enabled_post_types[] = $post_type;
            }
        }
    }
    $out['enabled_post_types'] = $enabled_post_types;

    $out['default_state'] = c0dx_wln_sanitize_select($input['default_state'] ?? $defaults['default_state'], array('manual', 'auto'), $defaults['default_state']);
    $out['desktop_display'] = c0dx_wln_sanitize_select($input['desktop_display'] ?? $defaults['desktop_display'], array('before', 'inside', 'after', 'fixed_left', 'fixed_right', 'floating', 'drawer', 'manual', 'disabled'), $defaults['desktop_display']);
    $out['mobile_display'] = c0dx_wln_sanitize_select($input['mobile_display'] ?? $defaults['mobile_display'], array('dropdown', 'floating', 'drawer', 'disabled'), $defaults['mobile_display']);
    $design = c0dx_wln_design_payload($input['design'] ?? '');
    $out['design'] = $design === false ? c0dx_wln_get_options()['design'] : $design;
    $out['nav_title'] = sanitize_text_field($input['nav_title'] ?? $defaults['nav_title']);

    foreach (array('enable_levels', 'smooth_scroll', 'highlight_active', 'update_hash_click', 'update_hash_scroll', 'close_mobile_click', 'include_admin_bar', 'truncate_items', 'load_css') as $key) {
        $out[$key] = c0dx_wln_sanitize_bool($input[$key] ?? 0);
    }

    $out['purge_on_uninstall'] = in_array($input['purge_on_uninstall'] ?? null, array(1, '1'), true) ? 1 : 0;

    $out['scroll_offset'] = c0dx_wln_sanitize_number($input['scroll_offset'] ?? $defaults['scroll_offset'], $defaults['scroll_offset'], 0, 500);
    $out['mobile_scroll_offset'] = c0dx_wln_sanitize_number($input['mobile_scroll_offset'] ?? $defaults['mobile_scroll_offset'], $defaults['mobile_scroll_offset'], 0, 500);
    $out['width'] = c0dx_wln_sanitize_number($input['width'] ?? $defaults['width'], $defaults['width'], 180, 520);
    $out['padding'] = c0dx_wln_sanitize_number($input['padding'] ?? $defaults['padding'], $defaults['padding'], 0, 80);
    $out['radius'] = c0dx_wln_sanitize_number($input['radius'] ?? $defaults['radius'], $defaults['radius'], 0, 60);
    $out['font_size'] = c0dx_wln_sanitize_number($input['font_size'] ?? $defaults['font_size'], $defaults['font_size'], 10, 24);
    $out['z_index'] = c0dx_wln_sanitize_number($input['z_index'] ?? $defaults['z_index'], $defaults['z_index'], 1, 999999);
    $out['max_title_length'] = c0dx_wln_sanitize_number($input['max_title_length'] ?? $defaults['max_title_length'], $defaults['max_title_length'], 20, 200);

    foreach (array('bg_color', 'text_color', 'muted_color', 'active_color', 'border_color') as $key) {
        $color = sanitize_hex_color($input[$key] ?? $defaults[$key]);
        $out[$key] = $color ? $color : $defaults[$key];
    }

    return $out;
}

/** Only the fields of the submitted tab may change; unchecked boxes on that tab are off. */
function c0dx_wln_setting_sections() {
    return array(
        'general' => array('enabled_post_types', 'default_state', 'enable_levels',
            'smooth_scroll', 'highlight_active', 'update_hash_click', 'update_hash_scroll',
            'close_mobile_click', 'include_admin_bar', 'scroll_offset', 'mobile_scroll_offset', 'purge_on_uninstall'),
        'appearance' => array('design', 'nav_title', 'desktop_display', 'mobile_display', 'bg_color', 'text_color', 'muted_color',
            'active_color', 'border_color', 'width', 'padding', 'radius', 'font_size', 'z_index',
            'max_title_length', 'truncate_items', 'load_css'),
    );
}

function c0dx_wln_sanitize_settings_submission($input) {
    // Programmatic full saves (including reset) retain the existing sanitizer contract.
    if (!is_array($input) || !array_key_exists('_section', $input)) {
        return c0dx_wln_sanitize_options($input);
    }

    $sections = c0dx_wln_setting_sections();
    $section = $input['_section'];
    $current = array_intersect_key(c0dx_wln_get_options(), c0dx_wln_defaults());
    if (!is_string($section) || !isset($sections[$section])) {
        add_settings_error(C0DX_WLN_OPTION, 'c0dx_wln_invalid_section',
            __('Invalid settings section. Changes were not saved.', 'c0dx-wp-longread-navigator'));
        return $current;
    }

    $keys = array_flip($sections[$section]);
    $clean = c0dx_wln_sanitize_options(array_intersect_key($input, $keys));
    return array_replace($current, array_intersect_key($clean, $keys));
}
