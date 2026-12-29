<?php
/** Isolated request scenarios: wp eval-file tests/resources.php MODE. */
if (!defined('ABSPATH') || !class_exists('WP_CLI')) {
    exit;
}
function wln_resource_assert($condition, $case) {
    if (!$condition) {
        WP_CLI::error($case);
    }
    WP_CLI::log('OK ' . $case);
}

function wln_no_frontend_assets() {
    return !wp_style_is('c0dx-wln-frontend', 'enqueued') && !wp_script_is('c0dx-wln-frontend', 'enqueued');
}

function wln_fixture($content, $metadata = array()) {
    $id = wp_insert_post(array('post_title' => 'Resource fixture', 'post_status' => 'publish', 'post_content' => $content));
    foreach ($metadata as $key => $value) {
        update_post_meta($id, $key, $value);
    }
    wp(array('p' => $id));
    the_post();
    return $id;
}

$mode = $args[0] ?? 'auto';
$defaults = c0dx_wln_defaults();
$options = $defaults;
$options['default_state'] = 'auto';
$options['load_css'] = $mode === 'css-off' ? 0 : 1;
update_option(C0DX_WLN_OPTION, $options);
$fixtures = array();
$marker = '<h2 class="c0dx-wln-point" id="fixture-section">Fixture section</h2>';

if ($mode === 'auto') {
    $id = wln_fixture('<p>Ordinary article.</p>');
    $fixtures[] = $id;
    do_action('wp_enqueue_scripts');
    $content = apply_filters('the_content', get_post_field('post_content', $id));
    wln_resource_assert(wln_no_frontend_assets() && strpos($content, 'data-c0dx-wln-') === false, 'auto-enabled unmarked article has no assets or navigation markup');

    $id = wln_fixture('<p>Ordinary article.</p>[c0dx_wln_nav]');
    $fixtures[] = $id;
    $content = apply_filters('the_content', get_post_field('post_content', $id));
    wln_resource_assert(wln_no_frontend_assets() && strpos($content, 'data-c0dx-wln-boundary') === false, 'manual request without marked content has no assets');

    $id = wln_fixture($marker, array(C0DX_WLN_META_DISPLAY => 'disabled', C0DX_WLN_META_MOBILE => 'disabled'));
    $fixtures[] = $id;
    $content = apply_filters('the_content', get_post_field('post_content', $id));
    wln_resource_assert(wln_no_frontend_assets() && strpos($content, 'data-c0dx-wln-nav') === false, 'both automatic display modes disabled');

    $options['default_state'] = 'manual';
    update_option(C0DX_WLN_OPTION, $options);
    $id = wln_fixture($marker);
    $fixtures[] = $id;
    $content = apply_filters('the_content', get_post_field('post_content', $id));
    wln_resource_assert(wln_no_frontend_assets() && strpos($content, 'data-c0dx-wln-nav') === false, 'inherited manual mode without a panel');
    $options['default_state'] = 'auto';
    update_option(C0DX_WLN_OPTION, $options);
}

if (in_array($mode, array('manual-before', 'manual-after'), true)) {
    $options['default_state'] = 'manual';
    update_option(C0DX_WLN_OPTION, $options);
}
$id = wln_fixture($mode === 'auto' ? '<p>Content filtered later.</p>' : '[c0dx_wln_point id="fixture-section"]Fixture section[/c0dx_wln_point]');
$fixtures[] = $id;
do_action('wp_enqueue_scripts');
ob_start();
wp_print_styles(); // Simulate head styles printed before the main loop.
$head = ob_get_clean();
wln_resource_assert(wln_no_frontend_assets() && strpos($head, 'c0dx-wln-frontend') === false, 'no speculative assets before rendering');
if ($mode === 'auto') {
    add_filter('the_content', function ($content) use ($marker) { return $content . $marker; }, 15);
}
if ($mode === 'manual-before') {
    $manual = do_shortcode('[c0dx_wln_nav]');
    wln_resource_assert(strpos($manual, 'data-c0dx-wln-nav') !== false && wln_no_frontend_assets(), 'manual panel before article waits for content');
}
$content = apply_filters('the_content', get_post_field('post_content', $id));
if ($mode === 'manual-after') {
    wln_resource_assert(wln_no_frontend_assets(), 'marked content before manual panel waits for output');
    $manual = do_shortcode('[c0dx_wln_nav]');
    wln_resource_assert(strpos($manual, 'data-c0dx-wln-nav') !== false, 'manual panel after article renders');
}
wln_resource_assert(substr_count($content, 'data-c0dx-wln-boundary=') === 2, 'point in filtered content gets boundaries');
wln_resource_assert(wp_script_is('c0dx-wln-frontend', 'enqueued'), 'panel plus rendered candidate enqueues JS');
wln_resource_assert(wp_style_is('c0dx-wln-frontend', 'enqueued') === ($mode !== 'css-off'), 'CSS honors the existing load_css switch');
do_shortcode('[c0dx_wln_nav]');
do_shortcode('[c0dx_wln_nav]'); // Additional panels must not duplicate assets or configuration.
ob_start();
wp_print_footer_scripts();
$footer = ob_get_clean();
wln_resource_assert(substr_count($footer, '/assets/js/frontend.js') === 1 && substr_count($footer, 'var c0dxWlnConfig') === 1 && wp_script_is('c0dx-wln-frontend', 'done'), 'footer prints JS and configuration exactly once');
wln_resource_assert(substr_count($footer, '/assets/css/frontend.css') === ($mode === 'css-off' ? 0 : 1)
    && wp_style_is('c0dx-wln-frontend', 'done') === ($mode !== 'css-off'), 'core footer prints late CSS once, or not at all when disabled');

foreach ($fixtures as $fixture) {
    wp_delete_post($fixture, true);
}
delete_option(C0DX_WLN_OPTION);

if ($mode !== 'auto') {
    return;
}

// Synthetic screen checks on actual WP_Screen and actual WP asset queues.
require_once ABSPATH . 'wp-admin/includes/admin.php';
$admin = get_user_by('login', 'admin');
wp_set_current_user($admin->ID);
update_user_option($admin->ID, 'rich_editing', 'true', true);
register_post_type('wln_fixture', array('public' => true, 'show_ui' => true));

set_current_screen('edit-post');
c0dx_wln_tinymce_hooks(get_current_screen());
c0dx_wln_enqueue_block_editor_assets();
c0dx_wln_admin_assets('edit.php');
wln_resource_assert(!has_filter('mce_external_plugins', 'c0dx_wln_tinymce_plugin')
    && !wp_script_is('c0dx-wln-editor', 'enqueued') && !wp_style_is('c0dx-wln-admin', 'enqueued'), 'post list loads no editor or admin assets');

set_current_screen('wln_fixture');
c0dx_wln_tinymce_hooks(get_current_screen());
c0dx_wln_enqueue_block_editor_assets();
c0dx_wln_admin_assets('post.php');
wln_resource_assert(!has_filter('mce_external_plugins', 'c0dx_wln_tinymce_plugin')
    && !wp_script_is('c0dx-wln-editor', 'enqueued') && !wp_style_is('c0dx-wln-admin', 'enqueued'), 'unsupported post type loads no editor or admin assets');

set_current_screen('post');
update_user_option($admin->ID, 'rich_editing', 'false', true);
c0dx_wln_tinymce_hooks(get_current_screen());
wln_resource_assert(!has_filter('mce_external_plugins', 'c0dx_wln_tinymce_plugin'), 'disabled rich editing does not register TinyMCE');
update_user_option($admin->ID, 'rich_editing', 'true', true);
c0dx_wln_tinymce_hooks(get_current_screen());
c0dx_wln_enqueue_block_editor_assets();
c0dx_wln_admin_assets('post.php');
wln_resource_assert(has_filter('mce_external_plugins', 'c0dx_wln_tinymce_plugin') !== false
    && has_filter('mce_buttons', 'c0dx_wln_tinymce_button') !== false
    && wp_script_is('c0dx-wln-editor', 'enqueued') && wp_style_is('c0dx-wln-admin', 'enqueued'), 'supported post editor gets the existing integrations');
wp_dequeue_style('c0dx-wln-admin');
wp_deregister_style('c0dx-wln-admin');
c0dx_wln_admin_assets('toplevel_page_c0dx-wp-longread-navigator');
wln_resource_assert(wp_style_is('c0dx-wln-admin', 'enqueued'), 'plugin settings retain admin styling');
$admin_file = 'assets/css/admin.css';
$admin_style = wp_styles()->registered['c0dx-wln-admin'];
wln_resource_assert(is_file(C0DX_WLN_DIR . $admin_file)
    && $admin_style->src === C0DX_WLN_URL . $admin_file
    && $admin_style->ver === (string) filemtime(C0DX_WLN_DIR . $admin_file),
    'settings load the packaged admin stylesheet with its own file version');
wln_resource_assert(wp_script_is('c0dx-wln-admin', 'enqueued')
    && wp_scripts()->registered['c0dx-wln-admin']->ver === (string) filemtime(C0DX_WLN_DIR . 'assets/js/admin.js'),
    'settings load the packaged admin script with its own file version');
unregister_post_type('wln_fixture');
