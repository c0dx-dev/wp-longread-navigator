<?php
if (!defined('ABSPATH')) {
    exit;
}

// Only normalized colors and bounded linear gradients enter CSS variables.
function c0dx_wln_paint($key, $value) {
    if (!is_string($value) || strlen($value) > 80) {
        return false;
    }
    $color = '#[a-fA-F0-9]{6}(?:[a-fA-F0-9]{2})?';
    if (preg_match('/^' . $color . '$/D', $value)) {
        return true;
    }
    $fills = array('bg_color', 'border_color', 'highlight', 'button_bg', 'button_border');
    return in_array($key, $fills, true)
        && preg_match('/^linear-gradient\(([0-9]{1,3})deg(?:,' . $color . '){2,3}\)$/D', $value, $match)
        && (int) $match[1] <= 360;
}

// Store attachment IDs only. Deleted and non-public images fall back to the built-in list.
function c0dx_wln_icon_src($id) {
    if (!$id || get_post_type($id) !== 'attachment' || get_post_status($id) !== 'publish'
        || !in_array(get_post_mime_type($id), array('image/png','image/jpeg','image/webp','image/avif','image/gif'), true)) {
        return '';
    }
    return esc_url_raw(wp_get_attachment_image_url($id, 'medium') ?: '', array('http','https'));
}

// Both saved styles and the live design share one allowlist. Placement is never part of a library entry.
function c0dx_wln_style_values($values) {
    if (!is_array($values)) {
        return false;
    }
    $choices = array(
        'preset' => array('classic', 'minimal', 'soft', 'outline', 'line', 'timeline', 'accent', 'gradient'),
        'button_layout' => array('icon','text','both'),
        'button_direction' => array('horizontal','vertical'),
        'button_icon' => array('list','numbers','menu','book','bookmark','lines','grid','arrow','custom'),
        'scheme' => array('light', 'dark'),
        'marker' => array('auto', 'none', 'decimal', 'plain', 'roman', 'dot', 'square', 'dash', 'arrow'),
    );
    $limits = array(
        'button_size' => array(32,96), 'button_padding' => array(0,24), 'button_radius' => array(0,48),
        'button_font' => array(10,24), 'button_symbol' => array(12,40), 'button_stroke' => array(0,6),
        'button_media' => array(0,PHP_INT_MAX),
        'indent' => array(0, 40), 'gap' => array(0, 30), 'width' => array(180, 520),
        'padding' => array(0, 80), 'font_size' => array(10, 24), 'radius' => array(0, 60),
    );
    $colors = array('bg_color', 'text_color', 'muted_color', 'active_color', 'border_color',
        'heading', 'highlight', 'hover', 'end', 'middle', 'bar', 'underline',
        'button_bg', 'button_border', 'button_ink', 'button_text');
    $clean = array();
    foreach ($values as $key => $value) {
        if (isset($choices[$key]) && in_array($value, $choices[$key], true)) {
            $clean[$key] = $value;
        } elseif (isset($limits[$key]) && is_int($value) && $value >= $limits[$key][0] && $value <= $limits[$key][1]) {
            $clean[$key] = $value;
        } elseif (in_array($key, $colors, true) && c0dx_wln_paint($key, $value)) {
            $clean[$key] = $value;
        } elseif ($key === 'button_label' && is_string($value) && strlen($value) <= 160
            && sanitize_text_field($value) === $value) {
            $clean[$key] = $value;
        } elseif (in_array($key, array('shadow', 'collapse', 'frame'), true) && is_bool($value)) {
            $clean[$key] = $value;
        } else {
            return false;
        }
    }
    return isset($clean['preset'], $clean['scheme'], $clean['marker']) ? $clean : false;
}

function c0dx_wln_design_payload($raw) {
    if ($raw === '') {
        return '';
    }
    if (!is_string($raw) || strlen($raw) > 131072) {
        return false;
    }
    $data = json_decode($raw, true, 8);
    $style = c0dx_wln_style_values($data['style'] ?? null);
    $library = $data['library'] ?? null;
    if (!$style || !is_array($library) || count($library) > 50 || array_values($library) !== $library) {
        return false;
    }
    $result = array('style' => $style, 'library' => array());
    foreach ($library as $entry) {
        $name = $entry['name'] ?? '';
        $item = c0dx_wln_style_values($entry['style'] ?? null);
        if (!is_string($name) || strlen($name) > 240 || !$item || trim($name) === '' || sanitize_text_field($name) !== $name) {
            return false;
        }
        $result['library'][] = array('name' => $name, 'style' => $item);
    }
    foreach (array('desktop', 'mobile') as $device) {
        $pos = $data[$device] ?? array();
        if (!in_array($pos['side'] ?? '', array('left','right'), true)
            || !is_int($pos['offset'] ?? null) || $pos['offset'] < 0 || $pos['offset'] > 96
            || !is_int($pos['position'] ?? null) || $pos['position'] < 0 || $pos['position'] > 100) {
            return false;
        }
        $result[$device] = array_intersect_key($pos, array_flip(array('side','offset','position')));
    }
    return wp_json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

// Keep the library and unpublished names out of frontend pages.
function c0dx_wln_public_design($config) {
    $design = json_decode($config['design'] ?? '', true);
    if (!is_array($design) || empty($design['style'])) {
        return null;
    }
    unset($design['library']);
    foreach (array('width', 'radius', 'padding', 'font_size', 'text_color', 'bg_color', 'muted_color', 'active_color', 'border_color') as $key) {
        // The original fields store a six-digit fallback for earlier versions.
        if (!isset($design['style'][$key]) || !is_string($design['style'][$key]) || strlen($design['style'][$key]) <= 7) {
            $design['style'][$key] = $config[$key];
        }
    }
    if (($design['style']['button_icon'] ?? '') === 'custom') {
        $design['style']['button_src'] = c0dx_wln_icon_src($design['style']['button_media'] ?? 0);
    }
    return $design;
}

function c0dx_wln_design_assets($css = true) {
    foreach (array('css', 'js') as $type) {
        $file = "assets/$type/design.$type";
        $version = (string) filemtime(C0DX_WLN_DIR . $file);
        if ($type === 'css') {
            if ($css) {
                wp_enqueue_style('c0dx-wln-design', C0DX_WLN_URL . $file, array(), $version);
            }
        } else {
            wp_enqueue_script('c0dx-wln-design', C0DX_WLN_URL . $file, array(), $version, true);
        }
    }
}
