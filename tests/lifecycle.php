<?php
/** Fixture and checks for actual WP CLI deactivation, uninstall and reinstallation. */
if (!defined('ABSPATH') || !class_exists('WP_CLI') || DB_NAME !== 'wln_test') {
    exit(1);
}
function wln_lifecycle_assert($condition, $case) {
    if (!$condition) {
        WP_CLI::error($case);
    }
    WP_CLI::log('OK ' . $case);
}

$action = $args[0] ?? '';
$mode = $args[1] ?? '';
$expected = $args[2] ?? 'preserve';
if (!in_array($mode, array('legacy', 'off', 'on', 'invalid'), true)) {
    WP_CLI::error('Invalid fixture mode');
}
$option_key = 'c0dx_wln_options';
$other_option = 'c0dx_wln_unrelated_fixture';
$slug = 'wln-lifecycle-fixture';
$content = '<h2 id="Permanent-ID" class="c0dx-wln-point" data-nav-title="Section">Text</h2>'
    . '[c0dx_wln_point id="shortcode-id"]Shortcode[/c0dx_wln_point][c0dx_wln_nav]';
$options = array('nav_title' => 'Retained title', 'enabled_post_types' => array('page'), 'source_mode' => 'php', 'load_js' => 0);
if ($mode !== 'legacy') {
    $options['purge_on_uninstall'] = $mode === 'on' ? 1 : ($mode === 'off' ? 0 : 'yes');
}
$metadata = array(
    '_c0dx_wln_state' => 'enabled',
    '_c0dx_wln_display' => 'after',
    '_c0dx_wln_mobile' => 'floating',
    '_c0dx_wln_source' => 'php', // Historical key must also be retained/removed.
    '_c0dx_wln_title' => 'Retained post title',
);
$other_meta = '_c0dx_wln_unrelated_fixture';

if ($action === 'seed') {
    if (get_page_by_path($slug, OBJECT, 'post')) {
        WP_CLI::error('Fixture already exists');
    }
    $id = wp_insert_post(array('post_title' => 'Lifecycle fixture', 'post_name' => $slug,
        'post_status' => 'publish', 'post_content' => wp_slash($content)), true);
    wln_lifecycle_assert(!is_wp_error($id) && $id > 0, $mode . ': isolated fixture exists');
    update_option($option_key, $options);
    update_option($other_option, 'unrelated option');
    if (!is_multisite()) {
        set_site_transient('c0dx_wln_update_stable_v2', array('release' => null, 'status' => 'not_found'), DAY_IN_SECONDS);
    }
    foreach ($metadata as $key => $value) {
        update_post_meta($id, $key, $value);
    }
    update_post_meta($id, $other_meta, 'unrelated metadata');
    wln_lifecycle_assert(get_post_field('post_content', $id, 'raw') === $content, $mode . ': seed preserves exact content');
    return;
}

$post = get_page_by_path($slug, OBJECT, 'post');
wln_lifecycle_assert($post instanceof WP_Post, $mode . ': publication still exists');
if ($action === 'cleanup') {
    wp_delete_post($post->ID, true);
    delete_option($option_key);
    delete_option($other_option);
    delete_site_transient('c0dx_wln_update_stable_v2');
    return;
}
if (!in_array($action, array('verify', 'reinstalled'), true) || !in_array($expected, array('preserve', 'purge'), true)) {
    WP_CLI::error('Invalid verification request');
}

$preserve = $expected === 'preserve';
if (!is_multisite() && $action === 'verify') {
    wln_lifecycle_assert((false !== get_site_transient('c0dx_wln_update_stable_v2')) === $preserve,
        $mode . ': update cache follows uninstall opt-in');
}
wln_lifecycle_assert(get_option($option_key, false) === ($preserve ? $options : false), $mode . ': expected global settings after ' . $action);
foreach ($metadata as $key => $value) {
    wln_lifecycle_assert($preserve ? get_post_meta($post->ID, $key, true) === $value : !metadata_exists('post', $post->ID, $key),
        $mode . ': expected ' . $key . ' after ' . $action);
}
wln_lifecycle_assert($post->post_content === $content, $mode . ': HTML, anchors and shortcodes unchanged');
wln_lifecycle_assert(get_option($other_option) === 'unrelated option' && get_post_meta($post->ID, $other_meta, true) === 'unrelated metadata',
    $mode . ': unrelated but similarly prefixed data unchanged');

if ($action === 'reinstalled') {
    wln_lifecycle_assert(function_exists('c0dx_wln_get_options'), $mode . ': candidate reactivated');
    $resolved = c0dx_wln_get_options();
    wln_lifecycle_assert($resolved['purge_on_uninstall'] === 0, $mode . ': reinstall uses safe default');
    wln_lifecycle_assert($resolved['nav_title'] === ($preserve ? $options['nav_title'] : c0dx_wln_defaults()['nav_title']),
        $mode . ': reinstall restores retained settings or uses defaults after purge');
}
