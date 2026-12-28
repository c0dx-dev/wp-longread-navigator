<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Adds stable generated IDs to point shortcodes before WordPress expands them.
 *
 * This keeps IDs used by [c0dx_wln_nav] identical to the IDs rendered by
 * [c0dx_wln_point], including repeated headings that require -2, -3 suffixes.
 */
function c0dx_wln_prepare_point_shortcodes($content) {
    if (!is_string($content) || strpos($content, '[c0dx_wln_point') === false) {
        return $content;
    }

    return c0dx_wln_inject_point_shortcode_ids($content);
}

function c0dx_wln_inject_point_shortcode_ids($content) {
    if (!is_string($content) || strpos($content, '[c0dx_wln_point') === false) {
        return $content;
    }

    $used_ids = array();
    if (preg_match_all('/\sid\s*=\s*(["\'])(.*?)\1/is', $content, $id_matches)) {
        foreach ($id_matches[2] as $existing_id) {
            $existing_id = sanitize_title($existing_id);
            if ($existing_id !== '') {
                $used_ids[$existing_id] = true;
            }
        }
    }

    $index = 0;
    $pattern = get_shortcode_regex(array('c0dx_wln_point'));
    $prepared = preg_replace_callback('/' . $pattern . '/s', function ($matches) use (&$used_ids, &$index) {
        if (($matches[1] ?? '') === '[' && ($matches[6] ?? '') === ']') {
            return $matches[0];
        }

        $index++;
        $atts = shortcode_parse_atts($matches[3] ?? '');
        if (!is_array($atts)) {
            $atts = array();
        }

        $explicit_id = !empty($atts['id']) ? sanitize_title($atts['id']) : '';
        if ($explicit_id !== '') {
            $used_ids[$explicit_id] = true;
            return $matches[0];
        }

        $body = isset($matches[5]) ? $matches[5] : '';
        $title = !empty($atts['title'])
            ? sanitize_text_field($atts['title'])
            : sanitize_text_field(wp_strip_all_tags($body));
        if ($title === '') {
            $title = sprintf(__('Section %d', 'c0dx-wp-longread-navigator'), $index);
        }

        $id = c0dx_wln_unique_id(
            c0dx_wln_make_slug($title, 'section-' . $index),
            $used_ids
        );
        $used_ids[$id] = true;

        $opening = '[' . $matches[2] . $matches[3] . $matches[4] . ']';
        $new_attributes = rtrim($matches[3]);
        $new_opening = '[' . $matches[2] . $new_attributes . ' id="' . esc_attr($id) . '"';
        if (($matches[4] ?? '') === '/') {
            $new_opening .= ' /';
        }
        $new_opening .= ']';

        $position = strpos($matches[0], $opening);
        if ($position === false) {
            return $matches[0];
        }

        return substr_replace($matches[0], $new_opening, $position, strlen($opening));
    }, $content);

    return is_string($prepared) ? $prepared : $content;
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

function c0dx_wln_extract_points($content, $config, $modify_content = true) {
    $points = array();
    $diagnostics = c0dx_wln_empty_diagnostics();
    $used_ids = array();
    $index = 0;
    $max_len = absint($config['max_title_length'] ?? 70);
    $enable_levels = !empty($config['enable_levels']);

    $callback = function ($matches) use (&$points, &$diagnostics, &$used_ids, &$index, $modify_content, $max_len, $enable_levels) {
        $index++;
        $tag = $matches[1];
        $attrs = $matches[2];
        $inner = $matches[4];

        $id = c0dx_wln_attr_value($attrs, 'id');
        $title = c0dx_wln_attr_value($attrs, 'data-nav-title');
        if ($title === '') {
            $title = trim(wp_strip_all_tags($inner));
        }
        $title = html_entity_decode($title, ENT_QUOTES, get_bloginfo('charset'));
        $title = sanitize_text_field($title);
        if ($title === '') {
            $diagnostics['empty_title']++;
            $title = sprintf(__('Section %d', 'c0dx-wp-longread-navigator'), $index);
        }
        if (function_exists('mb_strlen')) {
            if (mb_strlen($title) > $max_len) {
                $diagnostics['long_title']++;
            }
        } elseif (strlen($title) > $max_len) {
            $diagnostics['long_title']++;
        }

        $generated = false;
        if ($id === '') {
            $diagnostics['missing_id']++;
            $generated = true;
            $id = c0dx_wln_unique_id(c0dx_wln_make_slug($title, 'section-' . $index), $used_ids);
            $diagnostics['generated_id']++;
        } else {
            $id = sanitize_title($id);
            if (isset($used_ids[$id])) {
                c0dx_wln_record_duplicate_id($diagnostics, $id);
                return $matches[0];
            }
        }
        $used_ids[$id] = true;

        $level = 1;
        if ($enable_levels) {
            $level_value = c0dx_wln_attr_value($attrs, 'data-nav-level');
            $level = max(1, min(6, absint($level_value ?: 1)));
        }

        $points[] = array(
            'id' => $id,
            'title' => $title,
            'level' => $level,
            'generated' => $generated,
        );

        if (!$modify_content || !$generated) {
            return $matches[0];
        }
        $new_attrs = rtrim($attrs) . ' id="' . esc_attr($id) . '"';
        return '<' . $tag . $new_attrs . '>' . $inner . '</' . $tag . '>';
    };

    $pattern = "~<([a-zA-Z][a-zA-Z0-9:-]*)\\b([^>]*class\\s*=\\s*([\"'])[^\"']*\\bc0dx-wln-point\\b[^\"']*\\3[^>]*)>(.*?)</\\1>~is";
    $new_content = preg_replace_callback($pattern, $callback, $content);
    if (!is_string($new_content)) {
        $new_content = $content;
    }

    c0dx_wln_extract_point_shortcodes($content, $config, $points, $diagnostics, $used_ids, $index);

    return array(
        'content' => $new_content,
        'points' => $points,
        'diagnostics' => $diagnostics,
    );
}

function c0dx_wln_extract_point_shortcodes($content, $config, &$points, &$diagnostics, &$used_ids, &$index) {
    if (strpos($content, '[c0dx_wln_point') === false) {
        return;
    }
    $pattern = get_shortcode_regex(array('c0dx_wln_point'));
    if (!preg_match_all('/' . $pattern . '/s', $content, $matches, PREG_SET_ORDER)) {
        return;
    }
    $max_len = absint($config['max_title_length'] ?? 70);
    $enable_levels = !empty($config['enable_levels']);
    foreach ($matches as $match) {
        $index++;
        $atts = shortcode_parse_atts($match[3]);
        if (!is_array($atts)) {
            $atts = array();
        }
        $body = isset($match[5]) ? $match[5] : '';
        $title = !empty($atts['title']) ? sanitize_text_field($atts['title']) : sanitize_text_field(wp_strip_all_tags($body));
        if ($title === '') {
            $diagnostics['empty_title']++;
            $title = sprintf(__('Section %d', 'c0dx-wp-longread-navigator'), $index);
        }
        if ((function_exists('mb_strlen') && mb_strlen($title) > $max_len) || (!function_exists('mb_strlen') && strlen($title) > $max_len)) {
            $diagnostics['long_title']++;
        }
        $id = !empty($atts['id']) ? sanitize_title($atts['id']) : '';
        $generated = false;
        if ($id === '') {
            $diagnostics['missing_id']++;
            $generated = true;
            $id = c0dx_wln_unique_id(c0dx_wln_make_slug($title, 'section-' . $index), $used_ids);
            $diagnostics['generated_id']++;
        } elseif (isset($used_ids[$id])) {
            c0dx_wln_record_duplicate_id($diagnostics, $id);
            continue;
        }
        $used_ids[$id] = true;
        $level = 1;
        if ($enable_levels) {
            $level = max(1, min(6, absint($atts['level'] ?? 1)));
        }
        $points[] = array('id' => $id, 'title' => $title, 'level' => $level, 'generated' => $generated);
    }
}

function c0dx_wln_attr_value($attrs, $name) {
    $pattern = "~\\s" . preg_quote($name, '~') . "\\s*=\\s*([\"'])(.*?)\\1~is";
    if (preg_match($pattern, $attrs, $m)) {
        return html_entity_decode($m[2], ENT_QUOTES, get_bloginfo('charset'));
    }
    return '';
}

function c0dx_wln_unique_id($base, $used) {
    $base = $base ?: 'section';
    $candidate = 'c0dx-wln-' . $base;
    $i = 2;
    while (isset($used[$candidate])) {
        $candidate = 'c0dx-wln-' . $base . '-' . $i;
        $i++;
    }
    return $candidate;
}

function c0dx_wln_make_slug($text, $fallback = 'section') {
    $text = html_entity_decode(wp_strip_all_tags($text), ENT_QUOTES, get_bloginfo('charset'));
    $map = array(
        'а'=>'a','б'=>'b','в'=>'v','г'=>'g','д'=>'d','е'=>'e','ё'=>'e','ж'=>'zh','з'=>'z','и'=>'i','й'=>'y','к'=>'k','л'=>'l','м'=>'m','н'=>'n','о'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ф'=>'f','х'=>'h','ц'=>'c','ч'=>'ch','ш'=>'sh','щ'=>'sch','ъ'=>'','ы'=>'y','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
        'А'=>'a','Б'=>'b','В'=>'v','Г'=>'g','Д'=>'d','Е'=>'e','Ё'=>'e','Ж'=>'zh','З'=>'z','И'=>'i','Й'=>'y','К'=>'k','Л'=>'l','М'=>'m','Н'=>'n','О'=>'o','П'=>'p','Р'=>'r','С'=>'s','Т'=>'t','У'=>'u','Ф'=>'f','Х'=>'h','Ц'=>'c','Ч'=>'ch','Ш'=>'sh','Щ'=>'sch','Ъ'=>'','Ы'=>'y','Ь'=>'','Э'=>'e','Ю'=>'yu','Я'=>'ya'
    );
    $text = strtr($text, $map);
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim($text, '-');
    return $text !== '' ? $text : sanitize_title($fallback);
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
    $plain = $title !== '' ? $title : wp_strip_all_tags($body);
    $id = sanitize_title($atts['id']);
    if ($id === '') {
        $id = 'c0dx-wln-' . c0dx_wln_make_slug($plain, 'section');
    }
    $level = max(1, min(6, absint($atts['level'])));
    $attrs = ' id="' . esc_attr($id) . '" class="c0dx-wln-point"';
    if ($title !== '') {
        $attrs .= ' data-nav-title="' . esc_attr($title) . '"';
    }
    if (!empty(c0dx_wln_get_options()['enable_levels'])) {
        $attrs .= ' data-nav-level="' . esc_attr($level) . '"';
    }
    return '<' . tag_escape($tag) . $attrs . '>' . wp_kses_post($body) . '</' . tag_escape($tag) . '>';
}
