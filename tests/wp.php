<?php
/**
 * Smoke tests run by wp eval-file against an isolated WordPress installation.
 * These exercise public behavior; they are not a full integration/browser suite.
 */
if (!defined('ABSPATH') || !class_exists('WP_CLI')) {
    exit;
}

function c0dx_wln_test_assert($condition, $case) {
    if (!$condition) {
        WP_CLI::error($case);
    }
    WP_CLI::log('OK ' . $case);
}

$defaults = c0dx_wln_defaults();
c0dx_wln_test_assert(C0DX_WLN_VERSION === get_file_data(C0DX_WLN_FILE, array('version' => 'Version'))['version'], 'plugin header and constant agree');
c0dx_wln_test_assert(in_array('post', $defaults['enabled_post_types'], true), 'post type supported by default');
c0dx_wln_test_assert(shortcode_exists('c0dx_wln_nav') && shortcode_exists('c0dx_wln_point'), 'both shortcodes registered');
c0dx_wln_test_assert(has_filter('the_content', 'c0dx_wln_filter_content') !== false, 'content callback registered');

$html = '<h2 id="first" class="c0dx-wln-point" data-nav-title="Short">Long title</h2>'
    . '<h3 class="c0dx-wln-point" id="first">Duplicate</h3>'
    . '<h2 class="c0dx-wln-point">Next</h2>'
    . '<h2>Unmarked</h2>';
$result = c0dx_wln_extract_points($html, $defaults);
c0dx_wln_test_assert(count($result['points']) === 2, 'only marked points and first duplicate');
c0dx_wln_test_assert($result['points'][0]['title'] === 'Short' && $result['points'][0]['id'] === 'first', 'manual anchor and short label');
c0dx_wln_test_assert($result['diagnostics']['duplicate_ids'] === array('first'), 'duplicate ID diagnosis');
c0dx_wln_test_assert(strpos($result['content'], 'id="c0dx-wln-next"') !== false, 'missing ID generated');

$shortcode = '[c0dx_wln_point id="marked" title="Caption" tag="h3"]Section[/c0dx_wln_point]';
$point = do_shortcode($shortcode);
c0dx_wln_test_assert(strpos($point, '<h3 id="marked" class="c0dx-wln-point"') !== false && strpos($point, 'data-nav-title="Caption"') !== false, 'point shortcode renders the marker');
$pair = '[c0dx_wln_point]Repeat[/c0dx_wln_point][c0dx_wln_point]Repeat[/c0dx_wln_point]';
$expanded = do_shortcode(c0dx_wln_prepare_point_shortcodes($pair));
c0dx_wln_test_assert(strpos($expanded, 'id="c0dx-wln-repeat"') !== false && strpos($expanded, 'id="c0dx-wln-repeat-2"') !== false, 'repeated generated shortcode anchors');

$custom = $defaults;
$custom['nav_title'] = 'Smoke navigation';
update_option(C0DX_WLN_OPTION, $custom);
$id = wp_insert_post(array('post_title' => 'Navigator smoke', 'post_status' => 'publish', 'post_content' => '<p>Intro</p>' . $html));
c0dx_wln_test_assert(is_int($id) && $id > 0, 'test post created');
c0dx_wln_test_assert(!c0dx_wln_should_enable_for_post($id), 'manual default');
update_post_meta($id, C0DX_WLN_META_STATE, 'enabled');
c0dx_wln_test_assert(c0dx_wln_should_enable_for_post($id), 'post enabled');

// Exercise the two extracted admin templates with an authorized editor.
require_once ABSPATH . 'wp-admin/includes/admin.php';
$admin = get_user_by('login', 'admin');
c0dx_wln_test_assert($admin instanceof WP_User, 'test administrator exists');
wp_set_current_user($admin->ID);
ob_start();
c0dx_wln_settings_page();
$settings_html = ob_get_clean();
c0dx_wln_test_assert(strpos($settings_html, 'c0dx_wln_options[nav_title]') !== false && strpos($settings_html, 'Smoke navigation') !== false, 'settings form renders saved value');
ob_start();
c0dx_wln_meta_box(get_post($id));
$meta_html = ob_get_clean();
c0dx_wln_test_assert(strpos($meta_html, 'c0dx_wln_meta_nonce') !== false && strpos($meta_html, '<code>first</code>') !== false, 'post settings and duplicate diagnosis render');

wp_set_current_user(0);
wp('p=' . $id);
the_post();
$panel = apply_filters('the_content', get_post_field('post_content', $id));
c0dx_wln_test_assert(strpos($panel, 'data-c0dx-wln-nav') !== false && strpos($panel, 'Smoke navigation') !== false, 'content panel and saved title');
c0dx_wln_test_assert(strpos($panel, 'href="#first"') !== false && strpos($panel, 'href="#c0dx-wln-next"') !== false, 'links to manual and generated anchors');
c0dx_wln_test_assert(strpos($panel, 'href="#unmarked"') === false, 'unmarked heading excluded');
$manual = do_shortcode('[c0dx_wln_nav]');
c0dx_wln_test_assert(strpos($manual, 'data-c0dx-wln-nav') !== false && strpos($manual, 'href="#first"') !== false, 'manual panel for current publication');
update_post_meta($id, C0DX_WLN_META_STATE, 'disabled');
c0dx_wln_test_assert(!c0dx_wln_should_enable_for_post($id), 'disabled state');
// Test saved data without exercising uninstall (which is deliberately destructive in 1.1.1).
c0dx_wln_test_assert(c0dx_wln_get_options()['nav_title'] === 'Smoke navigation', 'settings persist');
wp_delete_post($id, true);
delete_option(C0DX_WLN_OPTION);
