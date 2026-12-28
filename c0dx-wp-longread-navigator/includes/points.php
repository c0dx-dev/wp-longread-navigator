<?php

if (!defined('ABSPATH')) {
    exit;
}

function c0dx_wln_empty_diagnostics() {
    return array(
        'missing_id' => 0,
        'generated_id' => 0,
        'duplicate_id' => 0,
        'duplicate_ids' => array(),
        'empty_title' => 0,
        'long_title' => 0,
    );
}

function c0dx_wln_record_duplicate_id(&$diagnostics, $id) {
    $diagnostics['duplicate_id']++;

    if (!in_array($id, $diagnostics['duplicate_ids'], true)) {
        $diagnostics['duplicate_ids'][] = $id;
    }
}

/**
 * Advisory diagnostics of saved content, never a frontend list or a content rewrite.
 * Shortcodes are inspected without executing them. Actual DOM order/IDs are handled by JS.
 */
function c0dx_wln_diagnose_points($content, $config) {
    $points = array();
    $diagnostics = c0dx_wln_empty_diagnostics();
    $used = array();
    $max_len = absint($config['max_title_length'] ?? 70);
    $record = function ($id, $title) use (&$points, &$diagnostics, &$used, $max_len) {
        $title = sanitize_text_field(html_entity_decode($title, ENT_QUOTES, get_bloginfo('charset')));
        if ($title === '') {
            $diagnostics['empty_title']++;
        }
        $length = function_exists('mb_strlen') ? mb_strlen($title) : strlen($title);
        if ($length > $max_len) {
            $diagnostics['long_title']++;
        }
        if ($id === '') {
            $diagnostics['missing_id']++;
            $diagnostics['generated_id']++;
        } elseif (isset($used[$id])) {
            c0dx_wln_record_duplicate_id($diagnostics, $id);
            return;
        } else {
            $used[$id] = true;
        }
        $points[] = array('id' => $id, 'title' => $title);
    };
    // This lightweight scanner is deliberately limited to saved markup.
    $pattern = "~<([a-zA-Z][a-zA-Z0-9:-]*)\\b([^>]*class\\s*=\\s*([\"'])[^\"']*\\bc0dx-wln-point\\b[^\"']*\\3[^>]*)>(.*?)</\\1>~is";
    if (preg_match_all($pattern, $content, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $class = c0dx_wln_attr_value($match[2], 'class');
            if (!in_array('c0dx-wln-point', preg_split('/\s+/', trim($class)), true)) {
                continue;
            }
            $title = c0dx_wln_attr_value($match[2], 'data-nav-title');
            $record(c0dx_wln_attr_value($match[2], 'id'), $title !== '' ? $title : wp_strip_all_tags($match[4]));
        }
    }
    if (strpos($content, '[c0dx_wln_point') !== false
        && preg_match_all('/' . get_shortcode_regex(array('c0dx_wln_point')) . '/s', $content, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            if (($match[1] ?? '') === '[' && ($match[6] ?? '') === ']') {
                continue;
            }
            $atts = shortcode_parse_atts($match[3]);
            $atts = is_array($atts) ? $atts : array();
            $id = html_entity_decode((string) ($atts['id'] ?? ''), ENT_QUOTES, get_bloginfo('charset'));
            $title = (string) ($atts['title'] ?? '');
            $record($id, $title !== '' ? $title : wp_strip_all_tags($match[5] ?? ''));
        }
    }
    return array('points' => $points, 'diagnostics' => $diagnostics);
}

function c0dx_wln_attr_value($attrs, $name) {
    $pattern = "~\\s" . preg_quote($name, '~') . "\\s*=\\s*([\"'])(.*?)\\1~is";
    if (preg_match($pattern, $attrs, $m)) {
        return html_entity_decode($m[2], ENT_QUOTES, get_bloginfo('charset'));
    }
    return '';
}

function c0dx_wln_point_shortcode($atts, $content = '') {
    $atts = shortcode_atts(array(
        'id' => '',
        'title' => '',
        'level' => '1',
        'tag' => 'h2',
    ), $atts, 'c0dx_wln_point');

    $allowed_tags = array('h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'section', 'span');
    $tag = strtolower(sanitize_key($atts['tag']));
    if (!in_array($tag, $allowed_tags, true)) {
        $tag = 'h2';
    }
    $title = sanitize_text_field($atts['title']);
    $body = do_shortcode($content ?? '');
    $id = (string) $atts['id'];
    $level = max(1, min(6, absint($atts['level'])));
    $attrs = ' class="c0dx-wln-point"';
    if ($id !== '') {
        $attrs = ' id="' . esc_attr($id) . '"' . $attrs;
    }
    if ($title !== '') {
        $attrs .= ' data-nav-title="' . esc_attr($title) . '"';
    }
    $attrs .= ' data-nav-level="' . esc_attr($level) . '"';
    return '<' . tag_escape($tag) . $attrs . '>' . wp_kses_post($body) . '</' . tag_escape($tag) . '>';
}
