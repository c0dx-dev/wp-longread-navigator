<?php
/**
 * Plugin Name: c0dx: WP Longread Navigator
 * Plugin URI: https://github.com/c0dx-dev/wp-longread-navigator
 * Description: Controlled navigation panel for long WordPress articles based on manually marked anchors.
 * Version: 1.1.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: c0dx-dev (c0dx.ru)
 * Author URI: https://c0dx.ru/
 * Text Domain: c0dx-wp-longread-navigator
 * Domain Path: /languages
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 */

if (!defined('ABSPATH')) {
    exit;
}

define('C0DX_WLN_VERSION', '1.1.1');
define('C0DX_WLN_FILE', __FILE__);
define('C0DX_WLN_DIR', plugin_dir_path(__FILE__));
define('C0DX_WLN_URL', plugin_dir_url(__FILE__));
define('C0DX_WLN_OPTION', 'c0dx_wln_options');
define('C0DX_WLN_META_STATE', '_c0dx_wln_state');
define('C0DX_WLN_META_DISPLAY', '_c0dx_wln_display');
define('C0DX_WLN_META_MOBILE', '_c0dx_wln_mobile');
define('C0DX_WLN_META_SOURCE', '_c0dx_wln_source');
define('C0DX_WLN_META_TITLE', '_c0dx_wln_title');

function c0dx_wln_defaults() {
    return array(
        'enabled_post_types' => array('post', 'page'),
        'default_state' => 'manual',
        'source_mode' => 'auto',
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
        'load_js' => 1,
    );
}

function c0dx_wln_get_options() {
    $saved = get_option(C0DX_WLN_OPTION, array());
    if (!is_array($saved)) {
        $saved = array();
    }
    return array_merge(c0dx_wln_defaults(), $saved);
}

function c0dx_wln_allowed_displays() {
    return array('inherit', 'before', 'inside', 'after', 'fixed_left', 'fixed_right', 'manual', 'disabled');
}

function c0dx_wln_allowed_mobile() {
    return array('inherit', 'dropdown', 'floating', 'disabled');
}

function c0dx_wln_allowed_sources() {
    return array('inherit', 'auto', 'php', 'js');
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
    $out['source_mode'] = c0dx_wln_sanitize_select($input['source_mode'] ?? $defaults['source_mode'], array('auto', 'php', 'js'), $defaults['source_mode']);
    $out['desktop_display'] = c0dx_wln_sanitize_select($input['desktop_display'] ?? $defaults['desktop_display'], array('before', 'inside', 'after', 'fixed_left', 'fixed_right', 'manual', 'disabled'), $defaults['desktop_display']);
    $out['mobile_display'] = c0dx_wln_sanitize_select($input['mobile_display'] ?? $defaults['mobile_display'], array('dropdown', 'floating', 'disabled'), $defaults['mobile_display']);
    $out['nav_title'] = sanitize_text_field($input['nav_title'] ?? $defaults['nav_title']);

    foreach (array('enable_levels', 'smooth_scroll', 'highlight_active', 'update_hash_click', 'update_hash_scroll', 'close_mobile_click', 'include_admin_bar', 'truncate_items', 'load_css', 'load_js') as $key) {
        $out[$key] = c0dx_wln_sanitize_bool($input[$key] ?? 0);
    }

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

function c0dx_wln_bootstrap() {
    add_action('init', 'c0dx_wln_load_textdomain');
    add_action('admin_init', 'c0dx_wln_register_settings');
    add_action('admin_menu', 'c0dx_wln_admin_menu');
    add_filter('plugin_action_links_' . plugin_basename(C0DX_WLN_FILE), 'c0dx_wln_plugin_action_links');
    add_action('admin_post_c0dx_wln_reset', 'c0dx_wln_reset_settings');
    add_action('add_meta_boxes', 'c0dx_wln_add_meta_boxes');
    add_action('save_post', 'c0dx_wln_save_meta_box', 10, 2);
    add_action('wp_enqueue_scripts', 'c0dx_wln_maybe_enqueue_frontend');
    add_action('enqueue_block_editor_assets', 'c0dx_wln_enqueue_block_editor_assets');
    add_filter('the_content', 'c0dx_wln_prepare_point_shortcodes', 9);
    add_filter('the_content', 'c0dx_wln_filter_content', 20);
    add_shortcode('c0dx_wln_nav', 'c0dx_wln_nav_shortcode');
    add_shortcode('c0dx_wln_point', 'c0dx_wln_point_shortcode');

    if (is_admin()) {
        add_action('admin_enqueue_scripts', 'c0dx_wln_admin_assets');
        add_action('admin_init', 'c0dx_wln_tinymce_hooks');
    }
}
add_action('plugins_loaded', 'c0dx_wln_bootstrap');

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

function c0dx_wln_load_textdomain() {
    load_plugin_textdomain(
        'c0dx-wp-longread-navigator',
        false,
        dirname(plugin_basename(C0DX_WLN_FILE)) . '/languages'
    );
}

function c0dx_wln_settings_url() {
    return admin_url('admin.php?page=c0dx-wp-longread-navigator');
}

function c0dx_wln_plugin_action_links($links) {
    $settings_link = '<a href="' . esc_url(c0dx_wln_settings_url()) . '">' . esc_html__('Settings', 'c0dx-wp-longread-navigator') . '</a>';
    array_unshift($links, $settings_link);
    return $links;
}

function c0dx_wln_register_settings() {
    register_setting('c0dx_wln_settings', C0DX_WLN_OPTION, array(
        'type' => 'array',
        'sanitize_callback' => 'c0dx_wln_sanitize_options',
        'default' => c0dx_wln_defaults(),
    ));
}

function c0dx_wln_admin_menu() {
    add_menu_page(
        __('c0dx: WP Longread Navigator', 'c0dx-wp-longread-navigator'),
        __('c0dx Longread Nav', 'c0dx-wp-longread-navigator'),
        'manage_options',
        'c0dx-wp-longread-navigator',
        'c0dx_wln_settings_page',
        'dashicons-list-view',
        81
    );
}

function c0dx_wln_reset_settings() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('Insufficient permissions.', 'c0dx-wp-longread-navigator'));
    }
    check_admin_referer('c0dx_wln_reset_settings');
    update_option(C0DX_WLN_OPTION, c0dx_wln_defaults());
    wp_safe_redirect(add_query_arg('c0dx_wln_reset', '1', c0dx_wln_settings_url()));
    exit;
}

function c0dx_wln_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $options = c0dx_wln_get_options();
    $post_types = get_post_types(array('public' => true), 'objects');
    ?>
    <div class="wrap c0dx-wln-admin">
        <h1>c0dx: WP Longread Navigator</h1>
        <p><?php echo esc_html__('Controlled navigation for long articles based on manually marked anchors.', 'c0dx-wp-longread-navigator'); ?></p>
        <?php if (!empty($_GET['c0dx_wln_reset'])) : ?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html__('Settings have been reset.', 'c0dx-wp-longread-navigator'); ?></p></div>
        <?php endif; ?>
        <form method="post" action="options.php">
            <?php settings_fields('c0dx_wln_settings'); ?>
            <h2><?php echo esc_html__('General', 'c0dx-wp-longread-navigator'); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php echo esc_html__('Post types', 'c0dx-wp-longread-navigator'); ?></th>
                    <td>
                        <?php foreach ($post_types as $post_type) : ?>
                            <label class="c0dx-wln-check"><input type="checkbox" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[enabled_post_types][]" value="<?php echo esc_attr($post_type->name); ?>" <?php checked(in_array($post_type->name, $options['enabled_post_types'], true)); ?>> <?php echo esc_html($post_type->labels->singular_name); ?> <code><?php echo esc_html($post_type->name); ?></code></label><br>
                        <?php endforeach; ?>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__('Default state', 'c0dx-wp-longread-navigator'); ?></th>
                    <td>
                        <select name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[default_state]">
                            <option value="manual" <?php selected($options['default_state'], 'manual'); ?>><?php echo esc_html__('Manual: enable per post', 'c0dx-wp-longread-navigator'); ?></option>
                            <option value="auto" <?php selected($options['default_state'], 'auto'); ?>><?php echo esc_html__('Automatic: enabled for selected post types', 'c0dx-wp-longread-navigator'); ?></option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__('Source mode', 'c0dx-wp-longread-navigator'); ?></th>
                    <td><?php c0dx_wln_select(C0DX_WLN_OPTION . '[source_mode]', $options['source_mode'], array(
                        'auto' => __('Auto: PHP first, JS fallback', 'c0dx-wp-longread-navigator'),
                        'php' => __('PHP only', 'c0dx-wp-longread-navigator'),
                        'js' => __('JS / ready DOM only', 'c0dx-wp-longread-navigator'),
                    )); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__('Navigation title', 'c0dx-wp-longread-navigator'); ?></th>
                    <td><input type="text" class="regular-text" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[nav_title]" value="<?php echo esc_attr($options['nav_title']); ?>"></td>
                </tr>
            </table>

            <h2><?php echo esc_html__('Display', 'c0dx-wp-longread-navigator'); ?></h2>
            <table class="form-table" role="presentation">
                <tr>
                    <th scope="row"><?php echo esc_html__('Desktop display', 'c0dx-wp-longread-navigator'); ?></th>
                    <td><?php c0dx_wln_select(C0DX_WLN_OPTION . '[desktop_display]', $options['desktop_display'], c0dx_wln_display_labels(false)); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__('Mobile display', 'c0dx-wp-longread-navigator'); ?></th>
                    <td><?php c0dx_wln_select(C0DX_WLN_OPTION . '[mobile_display]', $options['mobile_display'], c0dx_wln_mobile_labels(false)); ?></td>
                </tr>
                <tr>
                    <th scope="row"><?php echo esc_html__('Experimental levels', 'c0dx-wp-longread-navigator'); ?></th>
                    <td><label><input type="checkbox" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[enable_levels]" value="1" <?php checked($options['enable_levels']); ?>> <?php echo esc_html__('Enable data-nav-level support', 'c0dx-wp-longread-navigator'); ?></label></td>
                </tr>
            </table>

            <h2><?php echo esc_html__('Behavior', 'c0dx-wp-longread-navigator'); ?></h2>
            <table class="form-table" role="presentation">
                <?php c0dx_wln_checkbox_row('smooth_scroll', __('Smooth scrolling', 'c0dx-wp-longread-navigator'), $options); ?>
                <?php c0dx_wln_checkbox_row('highlight_active', __('Highlight active section', 'c0dx-wp-longread-navigator'), $options); ?>
                <?php c0dx_wln_checkbox_row('update_hash_click', __('Update URL hash on click', 'c0dx-wp-longread-navigator'), $options); ?>
                <?php c0dx_wln_checkbox_row('update_hash_scroll', __('Update URL hash on scroll', 'c0dx-wp-longread-navigator'), $options); ?>
                <?php c0dx_wln_checkbox_row('close_mobile_click', __('Close mobile panel after click', 'c0dx-wp-longread-navigator'), $options); ?>
                <?php c0dx_wln_checkbox_row('include_admin_bar', __('Add WordPress admin bar height to offset', 'c0dx-wp-longread-navigator'), $options); ?>
                <tr><th scope="row"><?php echo esc_html__('Desktop scroll offset', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="0" max="500" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[scroll_offset]" value="<?php echo esc_attr($options['scroll_offset']); ?>"> px</td></tr>
                <tr><th scope="row"><?php echo esc_html__('Mobile scroll offset', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="0" max="500" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[mobile_scroll_offset]" value="<?php echo esc_attr($options['mobile_scroll_offset']); ?>"> px</td></tr>
            </table>

            <h2><?php echo esc_html__('Appearance', 'c0dx-wp-longread-navigator'); ?></h2>
            <table class="form-table" role="presentation">
                <?php foreach (array(
                    'bg_color' => __('Background', 'c0dx-wp-longread-navigator'),
                    'text_color' => __('Text', 'c0dx-wp-longread-navigator'),
                    'muted_color' => __('Muted text', 'c0dx-wp-longread-navigator'),
                    'active_color' => __('Active item', 'c0dx-wp-longread-navigator'),
                    'border_color' => __('Border', 'c0dx-wp-longread-navigator'),
                ) as $key => $label) : ?>
                    <tr><th scope="row"><?php echo esc_html($label); ?></th><td><input type="color" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($options[$key]); ?>"></td></tr>
                <?php endforeach; ?>
                <tr><th scope="row"><?php echo esc_html__('Panel width', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="180" max="520" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[width]" value="<?php echo esc_attr($options['width']); ?>"> px</td></tr>
                <tr><th scope="row"><?php echo esc_html__('Padding', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="0" max="80" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[padding]" value="<?php echo esc_attr($options['padding']); ?>"> px</td></tr>
                <tr><th scope="row"><?php echo esc_html__('Border radius', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="0" max="60" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[radius]" value="<?php echo esc_attr($options['radius']); ?>"> px</td></tr>
                <tr><th scope="row"><?php echo esc_html__('Font size', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="10" max="24" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[font_size]" value="<?php echo esc_attr($options['font_size']); ?>"> px</td></tr>
                <tr><th scope="row"><?php echo esc_html__('z-index', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="1" max="999999" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[z_index]" value="<?php echo esc_attr($options['z_index']); ?>"></td></tr>
                <tr><th scope="row"><?php echo esc_html__('Max item title length', 'c0dx-wp-longread-navigator'); ?></th><td><input type="number" min="20" max="200" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[max_title_length]" value="<?php echo esc_attr($options['max_title_length']); ?>"> <?php echo esc_html__('characters', 'c0dx-wp-longread-navigator'); ?></td></tr>
                <?php c0dx_wln_checkbox_row('truncate_items', __('Truncate long item titles', 'c0dx-wp-longread-navigator'), $options); ?>
                <?php c0dx_wln_checkbox_row('load_css', __('Load plugin CSS', 'c0dx-wp-longread-navigator'), $options); ?>
                <?php c0dx_wln_checkbox_row('load_js', __('Load plugin JS', 'c0dx-wp-longread-navigator'), $options); ?>
            </table>
            <?php submit_button(); ?>
        </form>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="c0dx-wln-reset-form">
            <input type="hidden" name="action" value="c0dx_wln_reset">
            <?php wp_nonce_field('c0dx_wln_reset_settings'); ?>
            <?php submit_button(__('Reset to defaults', 'c0dx-wp-longread-navigator'), 'secondary', 'submit', false); ?>
        </form>
    </div>
    <?php
}

function c0dx_wln_select($name, $value, $items) {
    echo '<select name="' . esc_attr($name) . '">';
    foreach ($items as $key => $label) {
        echo '<option value="' . esc_attr($key) . '" ' . selected($value, $key, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select>';
}

function c0dx_wln_checkbox_row($key, $label, $options) {
    echo '<tr><th scope="row">' . esc_html($label) . '</th><td><label><input type="checkbox" name="' . esc_attr(C0DX_WLN_OPTION) . '[' . esc_attr($key) . ']" value="1" ' . checked(!empty($options[$key]), true, false) . '> ' . esc_html__('Enabled', 'c0dx-wp-longread-navigator') . '</label></td></tr>';
}

function c0dx_wln_display_labels($with_inherit = true) {
    $labels = array(
        'before' => __('Before content', 'c0dx-wp-longread-navigator'),
        'inside' => __('Inside content, after first paragraph', 'c0dx-wp-longread-navigator'),
        'after' => __('After content', 'c0dx-wp-longread-navigator'),
        'fixed_left' => __('Fixed left', 'c0dx-wp-longread-navigator'),
        'fixed_right' => __('Fixed right', 'c0dx-wp-longread-navigator'),
        'manual' => __('Manual / shortcode only', 'c0dx-wp-longread-navigator'),
        'disabled' => __('Disabled', 'c0dx-wp-longread-navigator'),
    );
    if ($with_inherit) {
        return array_merge(array('inherit' => __('Use global setting', 'c0dx-wp-longread-navigator')), $labels);
    }
    return $labels;
}

function c0dx_wln_mobile_labels($with_inherit = true) {
    $labels = array(
        'dropdown' => __('Dropdown block', 'c0dx-wp-longread-navigator'),
        'floating' => __('Floating button', 'c0dx-wp-longread-navigator'),
        'disabled' => __('Disabled', 'c0dx-wp-longread-navigator'),
    );
    if ($with_inherit) {
        return array_merge(array('inherit' => __('Use global setting', 'c0dx-wp-longread-navigator')), $labels);
    }
    return $labels;
}

function c0dx_wln_add_meta_boxes() {
    $options = c0dx_wln_get_options();
    foreach ($options['enabled_post_types'] as $post_type) {
        add_meta_box(
            'c0dx_wln_meta',
            __('c0dx: WP Longread Navigator', 'c0dx-wp-longread-navigator'),
            'c0dx_wln_meta_box',
            $post_type,
            'side',
            'default'
        );
    }
}

function c0dx_wln_meta_box($post) {
    wp_nonce_field('c0dx_wln_save_meta', 'c0dx_wln_meta_nonce');
    $state = get_post_meta($post->ID, C0DX_WLN_META_STATE, true) ?: 'inherit';
    $display = get_post_meta($post->ID, C0DX_WLN_META_DISPLAY, true) ?: 'inherit';
    $mobile = get_post_meta($post->ID, C0DX_WLN_META_MOBILE, true) ?: 'inherit';
    $source = get_post_meta($post->ID, C0DX_WLN_META_SOURCE, true) ?: 'inherit';
    $title = get_post_meta($post->ID, C0DX_WLN_META_TITLE, true);
    $options = c0dx_wln_get_options();
    $diagnostics = c0dx_wln_extract_points($post->post_content, $options, false);
    ?>
    <p><label for="c0dx_wln_state"><strong><?php echo esc_html__('State', 'c0dx-wp-longread-navigator'); ?></strong></label></p>
    <?php c0dx_wln_select('c0dx_wln_state', $state, array(
        'inherit' => __('Use global default', 'c0dx-wp-longread-navigator'),
        'enabled' => __('Enabled', 'c0dx-wp-longread-navigator'),
        'disabled' => __('Disabled', 'c0dx-wp-longread-navigator'),
    )); ?>

    <p><label for="c0dx_wln_display"><strong><?php echo esc_html__('Desktop display', 'c0dx-wp-longread-navigator'); ?></strong></label></p>
    <?php c0dx_wln_select('c0dx_wln_display', $display, c0dx_wln_display_labels(true)); ?>

    <p><label for="c0dx_wln_mobile"><strong><?php echo esc_html__('Mobile display', 'c0dx-wp-longread-navigator'); ?></strong></label></p>
    <?php c0dx_wln_select('c0dx_wln_mobile', $mobile, c0dx_wln_mobile_labels(true)); ?>

    <p><label for="c0dx_wln_source"><strong><?php echo esc_html__('Source mode', 'c0dx-wp-longread-navigator'); ?></strong></label></p>
    <?php c0dx_wln_select('c0dx_wln_source', $source, array(
        'inherit' => __('Use global setting', 'c0dx-wp-longread-navigator'),
        'auto' => __('Auto', 'c0dx-wp-longread-navigator'),
        'php' => __('PHP only', 'c0dx-wp-longread-navigator'),
        'js' => __('JS only', 'c0dx-wp-longread-navigator'),
    )); ?>

    <p><label for="c0dx_wln_title"><strong><?php echo esc_html__('Panel title override', 'c0dx-wp-longread-navigator'); ?></strong></label></p>
    <input type="text" class="widefat" name="c0dx_wln_title" id="c0dx_wln_title" value="<?php echo esc_attr($title); ?>" placeholder="<?php echo esc_attr($options['nav_title']); ?>">

    <hr>
    <p><strong><?php echo esc_html__('Diagnostics based on saved content', 'c0dx-wp-longread-navigator'); ?></strong></p>
    <ul class="c0dx-wln-diagnostics">
        <li><?php echo esc_html__('Navigation points:', 'c0dx-wp-longread-navigator'); ?> <strong><?php echo esc_html(count($diagnostics['points'])); ?></strong></li>
        <li><?php echo esc_html__('Without ID:', 'c0dx-wp-longread-navigator'); ?> <strong><?php echo esc_html($diagnostics['diagnostics']['missing_id']); ?></strong></li>
        <li><?php echo esc_html__('Auto-generated ID:', 'c0dx-wp-longread-navigator'); ?> <strong><?php echo esc_html($diagnostics['diagnostics']['generated_id']); ?></strong></li>
        <li>
            <?php echo esc_html__('Duplicate manual IDs excluded from navigation:', 'c0dx-wp-longread-navigator'); ?>
            <strong><?php echo esc_html($diagnostics['diagnostics']['duplicate_id']); ?></strong>
            <?php if (!empty($diagnostics['diagnostics']['duplicate_ids'])) : ?>
                <ul>
                    <?php foreach ($diagnostics['diagnostics']['duplicate_ids'] as $duplicate_id) : ?>
                        <li><code><?php echo esc_html($duplicate_id); ?></code></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </li>
        <li><?php echo esc_html__('Empty titles:', 'c0dx-wp-longread-navigator'); ?> <strong><?php echo esc_html($diagnostics['diagnostics']['empty_title']); ?></strong></li>
        <li><?php echo esc_html__('Long titles:', 'c0dx-wp-longread-navigator'); ?> <strong><?php echo esc_html($diagnostics['diagnostics']['long_title']); ?></strong></li>
    </ul>
    <p class="description"><code>class="c0dx-wln-point"</code>, <code>id="..."</code>, <code>data-nav-title="..."</code></p>
    <?php
}

function c0dx_wln_save_meta_box($post_id, $post) {
    if (!isset($_POST['c0dx_wln_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['c0dx_wln_meta_nonce'])), 'c0dx_wln_save_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    $state = c0dx_wln_sanitize_select($_POST['c0dx_wln_state'] ?? 'inherit', array('inherit', 'enabled', 'disabled'), 'inherit');
    $display = c0dx_wln_sanitize_select($_POST['c0dx_wln_display'] ?? 'inherit', c0dx_wln_allowed_displays(), 'inherit');
    $mobile = c0dx_wln_sanitize_select($_POST['c0dx_wln_mobile'] ?? 'inherit', c0dx_wln_allowed_mobile(), 'inherit');
    $source = c0dx_wln_sanitize_select($_POST['c0dx_wln_source'] ?? 'inherit', c0dx_wln_allowed_sources(), 'inherit');
    $title = sanitize_text_field(wp_unslash($_POST['c0dx_wln_title'] ?? ''));

    update_post_meta($post_id, C0DX_WLN_META_STATE, $state);
    update_post_meta($post_id, C0DX_WLN_META_DISPLAY, $display);
    update_post_meta($post_id, C0DX_WLN_META_MOBILE, $mobile);
    update_post_meta($post_id, C0DX_WLN_META_SOURCE, $source);
    if ($title !== '') {
        update_post_meta($post_id, C0DX_WLN_META_TITLE, $title);
    } else {
        delete_post_meta($post_id, C0DX_WLN_META_TITLE);
    }
}

function c0dx_wln_is_supported_editor_screen($screen = null) {
    $screen = $screen ?: get_current_screen();
    if (!$screen || $screen->base !== 'post' || empty($screen->post_type)) {
        return false;
    }

    $options = c0dx_wln_get_options();
    return in_array($screen->post_type, $options['enabled_post_types'], true);
}

function c0dx_wln_admin_assets($hook) {
    $is_settings_page = $hook === 'toplevel_page_c0dx-wp-longread-navigator';
    $is_supported_editor = in_array($hook, array('post.php', 'post-new.php'), true) && c0dx_wln_is_supported_editor_screen();

    if (!$is_settings_page && !$is_supported_editor) {
        return;
    }

    wp_enqueue_style('c0dx-wln-admin', C0DX_WLN_URL . 'assets/css/admin.css', array(), C0DX_WLN_VERSION);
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

function c0dx_wln_tinymce_hooks() {
    if (!current_user_can('edit_posts') && !current_user_can('edit_pages')) {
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
    $settings['c0dx_wln_i18n'] = array(
        'buttonText' => __('Nav point', 'c0dx-wp-longread-navigator'),
        'buttonTooltip' => __('Add to longread navigation', 'c0dx-wp-longread-navigator'),
        'dialogTitle' => __('Longread navigation point', 'c0dx-wp-longread-navigator'),
        'anchorId' => __('Anchor ID', 'c0dx-wp-longread-navigator'),
        'shortTitle' => __('Short title', 'c0dx-wp-longread-navigator'),
        'level' => __('Level', 'c0dx-wp-longread-navigator'),
        'fallbackText' => __('Navigation point', 'c0dx-wp-longread-navigator'),
    );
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

function c0dx_wln_render_nav($points, $context, $mode, $title, $allow_empty, $config) {
    if (empty($points) && !$allow_empty) {
        return '';
    }
    $classes = array('c0dx-wln-nav', 'c0dx-wln-nav--' . sanitize_html_class($context), 'c0dx-wln-nav--' . sanitize_html_class($mode));
    if ($context === 'mobile') {
        $classes[] = 'c0dx-wln-nav--mobile-mode-' . sanitize_html_class($mode);
    }
    $label = $title ?: __('Content', 'c0dx-wp-longread-navigator');
    ob_start();
    ?>
    <nav class="<?php echo esc_attr(implode(' ', $classes)); ?>" data-c0dx-wln-nav data-c0dx-wln-context="<?php echo esc_attr($context); ?>" data-c0dx-wln-mode="<?php echo esc_attr($mode); ?>" aria-label="<?php echo esc_attr($label); ?>">
        <button class="c0dx-wln-nav__toggle" type="button" aria-expanded="false">
            <span class="c0dx-wln-nav__toggle-text"><?php echo esc_html($label); ?></span>
            <span class="c0dx-wln-nav__toggle-icon" aria-hidden="true"></span>
        </button>
        <div class="c0dx-wln-nav__inner">
            <div class="c0dx-wln-nav__title"><?php echo esc_html($label); ?></div>
            <ol class="c0dx-wln-nav__list" data-c0dx-wln-list>
                <?php foreach ($points as $point) : ?>
                    <?php c0dx_wln_render_nav_item($point, $config); ?>
                <?php endforeach; ?>
            </ol>
        </div>
    </nav>
    <?php
    return ob_get_clean();
}

function c0dx_wln_render_nav_item($point, $config) {
    $level = max(1, min(6, absint($point['level'] ?? 1)));
    $title = (string) ($point['title'] ?? '');
    $display_title = c0dx_wln_maybe_truncate_title($title, $config);
    ?>
    <li class="c0dx-wln-nav__item c0dx-wln-nav__item--level-<?php echo esc_attr($level); ?>" data-c0dx-wln-target="<?php echo esc_attr($point['id']); ?>">
        <a class="c0dx-wln-nav__link" href="#<?php echo esc_attr($point['id']); ?>" title="<?php echo esc_attr($title); ?>"><?php echo esc_html($display_title); ?></a>
    </li>
    <?php
}

function c0dx_wln_maybe_truncate_title($title, $config) {
    if (empty($config['truncate_items'])) {
        return $title;
    }
    $max = absint($config['max_title_length'] ?? 70);
    if ($max <= 0) {
        return $title;
    }
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        return mb_strlen($title) > $max ? mb_substr($title, 0, $max - 1) . '…' : $title;
    }
    return strlen($title) > $max ? substr($title, 0, $max - 1) . '…' : $title;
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
