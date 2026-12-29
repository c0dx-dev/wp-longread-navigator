<?php
/**
 * Plugin Name: c0dx: WP Longread Navigator
 * Plugin URI: https://github.com/c0dx-dev/wp-longread-navigator
 * Description: Controlled navigation panel for long WordPress articles based on manually marked anchors.
 * Update URI: https://github.com/c0dx-dev/wp-longread-navigator
 * Version: 2.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: c0dx-dev (c0dx.ru)
 * Author URI: https://c0dx.ru/
 * Text Domain: c0dx-wp-longread-navigator
 * Domain Path: /languages
 * License: GPL-3.0-only
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 */

if (!defined('ABSPATH')) {
    exit;
}

define('C0DX_WLN_VERSION', '2.0.0');
define('C0DX_WLN_FILE', __FILE__);
define('C0DX_WLN_DIR', plugin_dir_path(__FILE__));
define('C0DX_WLN_URL', plugin_dir_url(__FILE__));
define('C0DX_WLN_OPTION', 'c0dx_wln_options');
define('C0DX_WLN_META_STATE', '_c0dx_wln_state');
define('C0DX_WLN_META_DISPLAY', '_c0dx_wln_display');
define('C0DX_WLN_META_MOBILE', '_c0dx_wln_mobile');
define('C0DX_WLN_META_TITLE', '_c0dx_wln_title');

require_once C0DX_WLN_DIR . 'includes/design.php';
require_once C0DX_WLN_DIR . 'includes/settings.php';
require_once C0DX_WLN_DIR . 'includes/context.php';
require_once C0DX_WLN_DIR . 'includes/points.php';
require_once C0DX_WLN_DIR . 'views/navigation.php';
require_once C0DX_WLN_DIR . 'includes/frontend.php';
require_once C0DX_WLN_DIR . 'includes/editors.php';
require_once C0DX_WLN_DIR . 'includes/admin.php';
require_once C0DX_WLN_DIR . 'includes/updater.php';

function c0dx_wln_bootstrap() {
    C0DX_WLN_Updater::register();
    add_action('init', 'c0dx_wln_load_textdomain');
    add_action('admin_init', 'c0dx_wln_register_settings');
    add_action('admin_menu', 'c0dx_wln_admin_menu');
    add_filter('plugin_action_links_' . plugin_basename(C0DX_WLN_FILE), 'c0dx_wln_plugin_action_links');
    add_action('wp_ajax_c0dx_wln_save', 'c0dx_wln_ajax_save');
    add_action('admin_post_c0dx_wln_reset', 'c0dx_wln_reset_settings');
    add_action('add_meta_boxes', 'c0dx_wln_add_meta_boxes');
    add_action('save_post', 'c0dx_wln_save_meta_box', 10, 2);
    add_action('enqueue_block_editor_assets', 'c0dx_wln_enqueue_block_editor_assets');
    add_filter('the_content', 'c0dx_wln_filter_content', 20);
    add_shortcode('c0dx_wln_nav', 'c0dx_wln_nav_shortcode');
    add_shortcode('c0dx_wln_point', 'c0dx_wln_point_shortcode');

    if (is_admin()) {
        add_action('admin_enqueue_scripts', 'c0dx_wln_admin_assets');
        add_action('current_screen', 'c0dx_wln_tinymce_hooks');
    }
}
add_action('plugins_loaded', 'c0dx_wln_bootstrap');

function c0dx_wln_load_textdomain() {
    load_plugin_textdomain(
        'c0dx-wp-longread-navigator',
        false,
        dirname(plugin_basename(C0DX_WLN_FILE)) . '/languages'
    );
}
