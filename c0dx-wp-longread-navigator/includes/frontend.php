<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * A panel and a possible point in the rendered main content are both required.
 * Either can arrive first (e.g. a manually placed shortcode before/after the article).
 * No content is parsed here: JS remains the sole authority on actual DOM points.
 */
function c0dx_wln_note_frontend_render($post_id, $part) {
    static $rendered = array();
    $rendered[$post_id][$part] = true;
    if (!empty($rendered[$post_id]['content']) && !empty($rendered[$post_id]['panel'])) {
        c0dx_wln_enqueue_frontend_assets(c0dx_wln_get_post_config($post_id));
    }
}

function c0dx_wln_enqueue_frontend_assets($config = null) {
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $config = $config ?: c0dx_wln_get_options();

    $design = c0dx_wln_public_design($config);
    if (!empty($config['load_css'])) {
        wp_enqueue_style('c0dx-wln-frontend', C0DX_WLN_URL . 'assets/css/frontend.css', array(), (string) filemtime(C0DX_WLN_DIR . 'assets/css/frontend.css'));
        wp_add_inline_style('c0dx-wln-frontend', c0dx_wln_inline_css($config));
    }

    $desktop = $config['desktop_display_resolved'] ?? $config['desktop_display'];
    $mobile = $config['mobile_display_resolved'] ?? $config['mobile_display'];
    $use_design = !empty($config['load_css']) && ($design || $mobile === 'drawer' || in_array($desktop, array('drawer', 'floating'), true));
    if ($use_design) {
        c0dx_wln_design_assets();
    }
    wp_enqueue_script('c0dx-wln-frontend', C0DX_WLN_URL . 'assets/js/frontend.js', $use_design ? array('c0dx-wln-design') : array(), (string) filemtime(C0DX_WLN_DIR . 'assets/js/frontend.js'), true);
    wp_localize_script('c0dx-wln-frontend', 'c0dxWlnConfig', array(
        'design' => $use_design ? $design : null,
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
    $publication = c0dx_wln_current_publication();
    global $post;
    if (!$publication || !in_the_loop() || !$post instanceof WP_Post || $post->ID !== $publication->ID
        || !c0dx_wln_can_show_for_post($publication, null, true)) {
        return $content;
    }

    // A conservative cheap candidate test on filtered content, not a second point collector.
    // In ordinary unmarked publications neither boundaries nor frontend assets are needed.
    if (strpos($content, 'c0dx-wln-point') === false) {
        return $content;
    }
    c0dx_wln_note_frontend_render($publication->ID, 'content');

    // Inert boundaries avoid a layout wrapper and permit manual output outside the article.
    // No full-document fallback: if the boundaries are absent or ambiguous, JS hides the panel.
    $start = '<template data-c0dx-wln-boundary="start"></template>';
    $end = '<template data-c0dx-wln-boundary="end"></template>';
    if (!c0dx_wln_can_show_for_post($publication)) {
        return $start . $content . $end;
    }

    $config = c0dx_wln_get_post_config($publication->ID);
    $desktop_display = $config['desktop_display_resolved'];
    $mobile_display = $config['mobile_display_resolved'];
    $title = $config['nav_title_resolved'];

    if (strpos($content, 'data-c0dx-wln-nav') !== false) {
        $desktop_display = 'manual';
    }

    $desktop = '';
    if (!in_array($desktop_display, array('manual', 'disabled'), true)) {
        $desktop = c0dx_wln_render_nav('desktop', $desktop_display, $title);
    }
    $mobile = '';
    if ($mobile_display !== 'disabled') {
        $mobile = c0dx_wln_render_nav('mobile', $mobile_display, $title);
    }

    if ($desktop === '' && $mobile === '') {
        return $start . $content . $end;
    }
    c0dx_wln_note_frontend_render($publication->ID, 'panel');
    if ($desktop_display === 'after') {
        return $start . $content . $end . $desktop . $mobile;
    }
    if ($desktop_display === 'inside') {
        return $start . c0dx_wln_insert_after_first_paragraph($content, $desktop . $mobile) . $end;
    }
    return $desktop . $mobile . $start . $content . $end;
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
        'post_id' => '',
        'title' => '',
        'mode' => 'manual',
        'context' => 'desktop',
    ), $atts, 'c0dx_wln_nav');

    $publication = c0dx_wln_current_publication();
    global $post;
    if (!$publication || ($post instanceof WP_Post && $post->ID !== $publication->ID)
        || ($atts['post_id'] !== '' && (string) $publication->ID !== (string) $atts['post_id'])
        || !c0dx_wln_can_show_for_post($publication, null, true)) {
        return '';
    }
    $config = c0dx_wln_get_post_config($publication->ID);
    c0dx_wln_note_frontend_render($publication->ID, 'panel');
    $title = sanitize_text_field($atts['title']);
    if ($title === '') {
        $title = $config['nav_title_resolved'];
    }
    $context = sanitize_key($atts['context']) === 'mobile' ? 'mobile' : 'desktop';
    $mode = sanitize_key($atts['mode']);
    if ($mode === '') {
        $mode = 'manual';
    }
    return c0dx_wln_render_nav($context, $mode, $title);
}
