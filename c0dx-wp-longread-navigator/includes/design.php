<?php
if (!defined('ABSPATH')) {
    exit;
}

// Both saved styles and the live design share one allowlist. Placement is never part of a library entry.
function c0dx_wln_style_values($values) {
    if (!is_array($values)) {
        return false;
    }
    $choices = array(
        'preset' => array('classic', 'minimal', 'soft', 'outline', 'line', 'timeline', 'accent', 'gradient'),
        'scheme' => array('light', 'dark'),
        'marker' => array('auto', 'none', 'decimal', 'plain', 'roman', 'dot', 'square', 'dash', 'arrow'),
    );
    $limits = array(
        'indent' => array(0, 40), 'gap' => array(0, 30), 'width' => array(180, 520),
        'padding' => array(0, 80), 'font_size' => array(10, 24), 'radius' => array(0, 60),
    );
    $colors = array('bg_color', 'text_color', 'muted_color', 'active_color', 'border_color',
        'heading', 'highlight', 'hover', 'end', 'middle', 'bar', 'underline');
    $clean = array();
    foreach ($values as $key => $value) {
        if (isset($choices[$key]) && in_array($value, $choices[$key], true)) {
            $clean[$key] = $value;
        } elseif (isset($limits[$key]) && is_int($value) && $value >= $limits[$key][0] && $value <= $limits[$key][1]) {
            $clean[$key] = $value;
        } elseif (in_array($key, $colors, true) && is_string($value) && preg_match('/^#[a-fA-F0-9]{6}$/D', $value)) {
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
    if (!is_string($raw) || strlen($raw) > 65536) {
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
        $design['style'][$key] = $config[$key];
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
