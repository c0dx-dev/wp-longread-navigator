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
c0dx_wln_test_assert($defaults['purge_on_uninstall'] === 0, 'retention is the default');
c0dx_wln_test_assert(c0dx_wln_sanitize_options(array('purge_on_uninstall' => '1'))['purge_on_uninstall'] === 1, 'explicit checkbox enables purge');
c0dx_wln_test_assert(c0dx_wln_sanitize_options(array())['purge_on_uninstall'] === 0, 'unchecked or missing checkbox retains data');
foreach (array('yes', 2, true, array(1), '0') as $invalid_purge) {
    c0dx_wln_test_assert(c0dx_wln_sanitize_options(array('purge_on_uninstall' => $invalid_purge))['purge_on_uninstall'] === 0, 'noncanonical purge value retains data');
}
c0dx_wln_test_assert(in_array('post', $defaults['enabled_post_types'], true), 'post type supported by default');
c0dx_wln_test_assert(shortcode_exists('c0dx_wln_nav') && shortcode_exists('c0dx_wln_point'), 'both shortcodes registered');
c0dx_wln_test_assert(has_filter('the_content', 'c0dx_wln_filter_content') !== false, 'content callback registered');

$html = '<h2 id="first" class="c0dx-wln-point" data-nav-title="Short">Long title</h2>'
    . '<h3 class="c0dx-wln-point" id="first">Duplicate</h3>'
    . '<h2 class="c0dx-wln-point">Next</h2>'
    . '<h2>Unmarked</h2>';
$result = c0dx_wln_diagnose_points($html, $defaults);
c0dx_wln_test_assert(count($result['points']) === 2, 'only marked points and first duplicate');
c0dx_wln_test_assert($result['points'][0]['title'] === 'Short' && $result['points'][0]['id'] === 'first', 'manual anchor and short label');
c0dx_wln_test_assert($result['diagnostics']['duplicate_ids'] === array('first'), 'duplicate ID diagnosis');
c0dx_wln_test_assert($result['diagnostics']['missing_id'] === 1 && $result['diagnostics']['generated_id'] === 1, 'missing ID estimated by saved-content diagnostics');

$shortcode = '[c0dx_wln_point id="marked" title="Caption" tag="h3"]Section[/c0dx_wln_point]';
$point = do_shortcode($shortcode);
c0dx_wln_test_assert(strpos($point, '<h3 id="marked" class="c0dx-wln-point"') !== false && strpos($point, 'data-nav-title="Caption"') !== false, 'point shortcode renders the marker');
c0dx_wln_test_assert(strpos(do_shortcode('[c0dx_wln_point id="AbC-%" level="3"]Text[/c0dx_wln_point]'), 'id="AbC-%"') !== false && strpos(do_shortcode('[c0dx_wln_point level="3"]Text[/c0dx_wln_point]'), 'data-nav-level="3"') !== false, 'shortcode preserves exact manual ID and level');
$pair = '[c0dx_wln_point]Repeat[/c0dx_wln_point][c0dx_wln_point]Repeat[/c0dx_wln_point]';
$expanded = do_shortcode($pair);
c0dx_wln_test_assert(substr_count($expanded, 'class="c0dx-wln-point"') === 2 && strpos($expanded, ' id=') === false, 'shortcode leaves generated IDs to JS');

$custom = $defaults;
$custom['nav_title'] = 'Smoke navigation';
$custom['source_mode'] = 'php'; // Legacy switches no longer control rendering.
$custom['load_js'] = 0;
update_option(C0DX_WLN_OPTION, $custom);
$id = wp_insert_post(array('post_title' => 'Navigator smoke', 'post_status' => 'publish', 'post_content' => '<p>Intro</p>' . $html));
c0dx_wln_test_assert(!array_key_exists('source_mode', c0dx_wln_get_options()) && !array_key_exists('load_js', c0dx_wln_get_options()), 'legacy source and JS switches ignored');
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
c0dx_wln_test_assert(strpos($settings_html, 'c0dx_wln_options[nav_title]') !== false && strpos($settings_html, 'Smoke navigation') !== false && strpos($settings_html, '[source_mode]') === false && strpos($settings_html, '[load_js]') === false && strpos($settings_html, '[purge_on_uninstall]') !== false, 'settings remove obsolete controls and render saved value');
ob_start();
c0dx_wln_meta_box(get_post($id));
$meta_html = ob_get_clean();
c0dx_wln_test_assert(strpos($meta_html, 'c0dx_wln_meta_nonce') !== false && strpos($meta_html, '<code>first</code>') !== false, 'post settings and duplicate diagnosis render');

wp_set_current_user(0);
$foreign_id = wp_insert_post(array('post_title' => 'Private fixture', 'post_status' => 'private',
    'post_content' => '<h2 class="c0dx-wln-point" id="foreign-secret">Foreign fixture</h2>'));
$protected_id = wp_insert_post(array('post_title' => 'Protected fixture', 'post_status' => 'publish',
    'post_password' => 'fixture-password', 'post_content' => $html . '[c0dx_wln_nav]'));
$disabled_id = wp_insert_post(array('post_title' => 'Disabled fixture', 'post_status' => 'publish',
    'post_content' => $html . '[c0dx_wln_nav]' . $shortcode));
update_post_meta($protected_id, C0DX_WLN_META_STATE, 'enabled');
update_post_meta($disabled_id, C0DX_WLN_META_STATE, 'disabled');

wp('p=' . $disabled_id);
the_post();
$disabled_content = apply_filters('the_content', get_post_field('post_content', $disabled_id));
c0dx_wln_test_assert(strpos($disabled_content, 'data-c0dx-wln-nav') === false && strpos($disabled_content, 'data-c0dx-wln-boundary') === false && do_shortcode('[c0dx_wln_nav]') === '', 'explicit disabled overrides manual shortcode');
c0dx_wln_test_assert(strpos($disabled_content, 'id="first"') !== false && strpos($disabled_content, 'id="marked"') !== false, 'disabled navigation preserves manual anchors and point shortcode');
c0dx_wln_test_assert(!wp_style_is('c0dx-wln-frontend', 'enqueued') && !wp_script_is('c0dx-wln-frontend', 'enqueued'), 'disabled publication does not enqueue panel assets');

wp('p=' . $protected_id);
the_post();
c0dx_wln_test_assert(c0dx_wln_current_publication() === null && do_shortcode('[c0dx_wln_nav]') === '', 'password protected publication without password cannot render panel');
c0dx_wln_test_assert(!wp_style_is('c0dx-wln-frontend', 'enqueued') && !wp_script_is('c0dx-wln-frontend', 'enqueued'), 'protected publication does not enqueue panel assets');

wp('p=' . $id);
the_post();
c0dx_wln_test_assert(c0dx_wln_current_publication()->ID === $id, 'queried publication context');
c0dx_wln_test_assert(do_shortcode('[c0dx_wln_nav post_id="' . $foreign_id . '"]') === '', 'private foreign post rejected');
c0dx_wln_test_assert(do_shortcode('[c0dx_wln_nav post_id="' . $protected_id . '"]') === '', 'password protected foreign post rejected');
c0dx_wln_test_assert(!wp_style_is('c0dx-wln-frontend', 'enqueued') && !wp_script_is('c0dx-wln-frontend', 'enqueued'), 'foreign shortcode rejected before enqueue');
$main_post = $GLOBALS['post'];
$GLOBALS['post'] = get_post($foreign_id);
c0dx_wln_test_assert(do_shortcode('[c0dx_wln_nav]') === '' && c0dx_wln_filter_content($html) === $html, 'secondary publication context rejected');
$GLOBALS['post'] = $main_post;

update_post_meta($id, C0DX_WLN_META_STATE, 'inherit');
c0dx_wln_test_assert(!c0dx_wln_should_enable_for_post($id) && c0dx_wln_can_show_for_post(get_post($id), null, true), 'inherit manual default allows explicit manual output only');
c0dx_wln_test_assert(!wp_style_is('c0dx-wln-frontend', 'enqueued') && !wp_script_is('c0dx-wln-frontend', 'enqueued'), 'marked content alone does not enqueue in manual default');
$manual = do_shortcode('[c0dx_wln_nav]');
c0dx_wln_test_assert(!wp_style_is('c0dx-wln-frontend', 'enqueued') && !wp_script_is('c0dx-wln-frontend', 'enqueued'), 'manual panel waits for rendered content');
c0dx_wln_test_assert(strpos($manual, 'data-c0dx-wln-nav') !== false && strpos($manual, 'style="display:none"') !== false && strpos($manual, '<li') === false, 'manual panel is hidden and empty until JS');
$manual_content = apply_filters('the_content', get_post_field('post_content', $id));
c0dx_wln_test_assert(substr_count($manual_content, 'data-c0dx-wln-boundary=') === 2 && strpos($manual_content, 'data-c0dx-wln-nav') === false, 'manual-only content gets boundaries without automatic panel');
c0dx_wln_test_assert(do_shortcode('[c0dx_wln_nav post_id="' . $id . '"]') === $manual, 'explicit current post remains supported');
c0dx_wln_test_assert(wp_style_is('c0dx-wln-frontend', 'enqueued') && wp_script_is('c0dx-wln-frontend', 'enqueued'), 'permitted manual output enqueues panel assets');

$custom['default_state'] = 'auto';
update_option(C0DX_WLN_OPTION, $custom);
c0dx_wln_test_assert(c0dx_wln_should_enable_for_post($id), 'inherit automatic default');
update_post_meta($id, C0DX_WLN_META_STATE, 'disabled');
c0dx_wln_test_assert(!c0dx_wln_should_enable_for_post($id) && do_shortcode('[c0dx_wln_nav]') === '', 'disabled overrides automatic default and manual output');
update_post_meta($id, C0DX_WLN_META_STATE, 'enabled');
$custom['default_state'] = 'manual';
update_option(C0DX_WLN_OPTION, $custom);
c0dx_wln_test_assert(c0dx_wln_should_enable_for_post($id), 'explicit enabled overrides manual default');

update_post_meta($id, C0DX_WLN_META_DISPLAY, 'after');
update_post_meta($id, C0DX_WLN_META_MOBILE, 'floating');
update_post_meta($id, C0DX_WLN_META_TITLE, 'Article navigation');
$config = c0dx_wln_get_post_config($id);
c0dx_wln_test_assert($config['desktop_display_resolved'] === 'after' && $config['mobile_display_resolved'] === 'floating' && $config['nav_title_resolved'] === 'Article navigation', 'individual display and title override global values');
update_post_meta($id, C0DX_WLN_META_DISPLAY, 'inherit');
update_post_meta($id, C0DX_WLN_META_MOBILE, 'inherit');
delete_post_meta($id, C0DX_WLN_META_TITLE);
$config = c0dx_wln_get_post_config($id);
c0dx_wln_test_assert($config['desktop_display_resolved'] === $custom['desktop_display'] && $config['mobile_display_resolved'] === $custom['mobile_display'] && $config['nav_title_resolved'] === $custom['nav_title'], 'inherited display and title use global values');

$panel = apply_filters('the_content', get_post_field('post_content', $id));
c0dx_wln_test_assert(strpos($panel, 'data-c0dx-wln-nav') !== false && strpos($panel, 'Smoke navigation') !== false, 'content panel and saved title');
c0dx_wln_test_assert(strpos($panel, 'id="first"') !== false && strpos($panel, 'id="c0dx-wln-next"') === false && strpos($panel, 'href="#first"') === false, 'PHP preserves manual anchors and does not generate list or IDs');
c0dx_wln_test_assert(substr_count($panel, 'data-c0dx-wln-boundary=') === 2 && strpos($panel, '<li') === false && substr_count($panel, 'style="display:none"') === 2, 'one content scope and two hidden empty panels');

$custom['enabled_post_types'] = array('page');
update_option(C0DX_WLN_OPTION, $custom);
c0dx_wln_test_assert(!c0dx_wln_should_enable_for_post($id) && do_shortcode('[c0dx_wln_nav]') === '', 'unsupported type blocks automatic and manual navigation');
$custom['enabled_post_types'] = $defaults['enabled_post_types'];
update_option(C0DX_WLN_OPTION, $custom);
wp(array('year' => (int) gmdate('Y'))); // Explicit archive query replaces previous WP::extra_query_vars.
c0dx_wln_test_assert(is_year() && !is_singular(), 'archive request fixture');
c0dx_wln_test_assert(c0dx_wln_current_publication() === null && do_shortcode('[c0dx_wln_nav post_id="' . $id . '"]') === '', 'no foreign lookup from non-singular context');

// The destructive lifecycle cases run separately on the isolated installation.
c0dx_wln_test_assert(c0dx_wln_get_options()['nav_title'] === 'Smoke navigation', 'settings persist');
foreach (array($id, $foreign_id, $protected_id, $disabled_id) as $fixture_id) {
    wp_delete_post($fixture_id, true);
}
delete_option(C0DX_WLN_OPTION);
