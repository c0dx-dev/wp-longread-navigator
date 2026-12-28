<?php

if (!defined('ABSPATH')) {
    exit;
}

function c0dx_wln_maybe_enqueue_frontend() {
    if (!is_singular()) {
        return;
    }
    $post_id = get_queried_object_id();
    $options = c0dx_wln_get_options();
    $post = get_post($post_id);
    if (!$post) {
        return;
    }
    $has_marker = strpos($post->post_content, 'c0dx-wln-point') !== false || has_shortcode($post->post_content, 'c0dx_wln_nav') || has_shortcode($post->post_content, 'c0dx_wln_point');
    if (!c0dx_wln_should_enable_for_post($post_id, $options) && !$has_marker) {
        return;
    }
    c0dx_wln_enqueue_frontend_assets(c0dx_wln_get_post_config($post_id));
}

function c0dx_wln_enqueue_frontend_assets($config = null) {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $config = $config ?: c0dx_wln_get_options();

    if (!empty($config['load_css'])) {
        wp_enqueue_style('c0dx-wln-frontend', C0DX_WLN_URL . 'assets/css/frontend.css', array(), C0DX_WLN_VERSION);
        wp_add_inline_style('c0dx-wln-frontend', c0dx_wln_inline_css($config));
    }

    if (!empty($config['load_js'])) {
        wp_enqueue_script('c0dx-wln-frontend', C0DX_WLN_URL . 'assets/js/frontend.js', array(), C0DX_WLN_VERSION, true);
        wp_localize_script('c0dx-wln-frontend', 'c0dxWlnConfig', array(
            'pointClass' => 'c0dx-wln-point',
            'enableLevels' => !empty($config['enable_levels']),
            'smoothScroll' => !empty($config['smooth_scroll']),
            'highlightActive' => !empty($config['highlight_active']),
            'updateHashClick' => !empty($config['update_hash_click']),
            'updateHashScroll' => !empty($config['update_hash_scroll']),
            'closeMobileClick' => !empty($config['close_mobile_click']),
            'scrollOffset' => absint($config['scroll_offset']),
            'mobileScrollOffset' => absint($config['mobile_scroll_offset']),
            'includeAdminBar' => !empty($config['include_admin_bar']),
            'maxTitleLength' => absint($config['max_title_length']),
            'sectionLabel' => __('Section', 'c0dx-wp-longread-navigator'),
            'truncateItems' => !empty($config['truncate_items']),
            'navTitle' => $config['nav_title_resolved'] ?? $config['nav_title'],
        ));
    }
}

function c0dx_wln_inline_css($config) {
    $scroll_offset = absint($config['scroll_offset']);
    $mobile_offset = absint($config['mobile_scroll_offset']);
    return sprintf(
        '.c0dx-wln-nav{--c0dx-wln-bg:%1$s;--c0dx-wln-text:%2$s;--c0dx-wln-muted:%3$s;--c0dx-wln-active:%4$s;--c0dx-wln-border:%5$s;--c0dx-wln-width:%6$dpx;--c0dx-wln-padding:%7$dpx;--c0dx-wln-radius:%8$dpx;--c0dx-wln-font-size:%9$dpx;--c0dx-wln-z:%10$d;--c0dx-wln-offset:%11$dpx}.c0dx-wln-point{scroll-margin-top:%11$dpx}@media(max-width:991px){.c0dx-wln-point{scroll-margin-top:%12$dpx}}',
        esc_attr($config['bg_color']),
        esc_attr($config['text_color']),
        esc_attr($config['muted_color']),
        esc_attr($config['active_color']),
        esc_attr($config['border_color']),
        absint($config['width']),
        absint($config['padding']),
        absint($config['radius']),
        absint($config['font_size']),
        absint($config['z_index']),
        $scroll_offset,
        $mobile_offset
    );
}

function c0dx_wln_filter_content($content) {
    if (is_admin() || !is_singular() || !in_the_loop() || !is_main_query() || is_feed() || c0dx_wln_is_rest_request()) {
        return $content;
    }
    global $post;
    if (!$post instanceof WP_Post) {
        return $content;
    }
    if (!c0dx_wln_should_enable_for_post($post->ID)) {
        return $content;
    }

    $config = c0dx_wln_get_post_config($post->ID);
    c0dx_wln_enqueue_frontend_assets($config);

    $source_mode = $config['source_mode_resolved'];
    $allow_js_fallback = in_array($source_mode, array('auto', 'js'), true);
    $manual_present = strpos($content, 'data-c0dx-wln-nav') !== false;
    $points_result = array('content' => $content, 'points' => array(), 'diagnostics' => c0dx_wln_empty_diagnostics());

    if ($source_mode !== 'js' && strpos($content, 'c0dx-wln-point') !== false) {
        $points_result = c0dx_wln_extract_points($content, $config, true);
        $content = $points_result['content'];
    }

    $points = $points_result['points'];
    $needs_empty_shell = $allow_js_fallback && empty($points);

    if (empty($points) && !$needs_empty_shell) {
        return $content;
    }

    $desktop_display = $config['desktop_display_resolved'];
    $mobile_display = $config['mobile_display_resolved'];
    $title = $config['nav_title_resolved'];

    if ($manual_present) {
        $desktop_display = 'manual';
    }

    $desktop = '';
    if (!in_array($desktop_display, array('manual', 'disabled'), true)) {
        $desktop = c0dx_wln_render_nav($points, 'desktop', $desktop_display, $title, $needs_empty_shell, $config);
    }
    $mobile = '';
    if ($mobile_display !== 'disabled') {
        $mobile = c0dx_wln_render_nav($points, 'mobile', $mobile_display, $title, $needs_empty_shell, $config);
    }

    if ($desktop === '' && $mobile === '') {
        return $content;
    }

    if ($desktop_display === 'after') {
        return $content . $desktop . $mobile;
    }
    if ($desktop_display === 'inside') {
        return c0dx_wln_insert_after_first_paragraph($content, $desktop . $mobile);
    }
    return $desktop . $mobile . $content;
}

function c0dx_wln_insert_after_first_paragraph($content, $insert) {
    if (preg_match('/<p\b[^>]*>.*?<\/p>/is', $content, $matches, PREG_OFFSET_CAPTURE)) {
        $pos = $matches[0][1] + strlen($matches[0][0]);
        return substr($content, 0, $pos) . $insert . substr($content, $pos);
    }
    return $insert . $content;
}

function c0dx_wln_nav_shortcode($atts) {
    $atts = shortcode_atts(array(
        'post_id' => get_the_ID(),
        'title' => '',
        'mode' => 'manual',
        'context' => 'desktop',
    ), $atts, 'c0dx_wln_nav');

    $post_id = absint($atts['post_id']);
    $post = get_post($post_id);
    if (!$post) {
        return '';
    }
    $config = c0dx_wln_get_post_config($post_id);
    c0dx_wln_enqueue_frontend_assets($config);
    $prepared_content = c0dx_wln_inject_point_shortcode_ids($post->post_content);
    $result = c0dx_wln_extract_points($prepared_content, $config, false);
    $title = sanitize_text_field($atts['title']);
    if ($title === '') {
        $title = $config['nav_title_resolved'];
    }
    $context = sanitize_key($atts['context']) === 'mobile' ? 'mobile' : 'desktop';
    $mode = sanitize_key($atts['mode']);
    if ($mode === '') {
        $mode = 'manual';
    }
    return c0dx_wln_render_nav($result['points'], $context, $mode, $title, true, $config);
}
