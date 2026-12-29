<?php
/** Actual WordPress plugin updater with a synthetic GitHub release and ZIP. */
if (!defined('ABSPATH') || !class_exists('WP_CLI') || DB_NAME !== 'wln_test' || get_option('siteurl') !== 'http://localhost') {
    exit(1);
}
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
function wln_update_assert($ok, $case) {
    if (!$ok) {
        WP_CLI::error($case);
    }
    WP_CLI::log('OK native updater: ' . $case);
}

$plugin = 'c0dx-wp-longread-navigator/c0dx-wp-longread-navigator.php';
$slug = dirname($plugin);
$version = '99.0.0'; // Fixture only; neither a tag nor a published release.
$zip_file = wp_tempnam('wln-fixture.zip');
wln_update_assert(copy($args[0], $zip_file), 'copy isolated candidate ZIP');
$zip = new ZipArchive();
wln_update_assert($zip->open($zip_file) === true, 'open isolated ZIP');
$header = $zip->getFromName($plugin);
$header = str_replace(
    array(' * Version: ' . C0DX_WLN_VERSION, "define('C0DX_WLN_VERSION', '" . C0DX_WLN_VERSION . "');"),
    array(' * Version: ' . $version, "define('C0DX_WLN_VERSION', '" . $version . "');"),
    $header
);
$zip->addFromString($plugin, $header);
$zip->addFromString($slug . '/readme.txt', str_replace('Stable tag: ' . C0DX_WLN_VERSION, 'Stable tag: ' . $version, $zip->getFromName($slug . '/readme.txt')));
wln_update_assert($zip->close(), 'fixture ZIP assembled');
$digest = hash_file('sha256', $zip_file);
$uri = 'https://github.com/c0dx-dev/wp-longread-navigator';
$api = 'https://api.github.com/repos/c0dx-dev/wp-longread-navigator/releases/latest';
$package = $uri . '/releases/download/v' . $version . '/' . $slug . '.zip';
$release = array('tag_name' => 'v' . $version, 'draft' => false, 'prerelease' => false, 'published_at' => '2026-01-01',
    'assets' => array(array('name' => $slug . '.zip', 'state' => 'uploaded', 'digest' => 'sha256:' . $digest,
        'label' => 'wp=6.0;php=7.4', 'browser_download_url' => $package)));
$api_calls = 0;
$downloads = 0;
add_filter('pre_http_request', static function ($pre, $request, $url) use ($api, $package, $release, $zip_file, &$api_calls, &$downloads) {
    $response = array('headers' => array(), 'response' => array('code' => 200, 'message' => 'OK'), 'body' => '', 'cookies' => array());
    if ($url === $api) {
        ++$api_calls;
        $response['body'] = wp_json_encode($release);
    } elseif ($url === $package) {
        ++$downloads;
        if (empty($request['filename']) || !copy($zip_file, $request['filename'])) {
            return new WP_Error('fixture_download', 'Missing streamed download path');
        }
        $response['filename'] = $request['filename'];
    } elseif (strpos($url, 'https://api.wordpress.org/plugins/update-check/') === 0) {
        $response['body'] = wp_json_encode(array('plugins' => new stdClass(), 'no_update' => new stdClass(), 'translations' => array()));
    } else {
        return new WP_Error('fixture_offline', 'All external HTTP is disabled in this fixture.');
    }
    return $response;
}, PHP_INT_MAX, 3);
delete_site_transient('c0dx_wln_update_stable_v2');
delete_site_transient('update_plugins');
wp_update_plugins();
wln_update_assert($api_calls === 1 && C0DX_WLN_Updater::native_offer_available($version), 'core discovers GitHub release through Update URI');
$offer = get_site_transient('update_plugins')->response[$plugin];
wln_update_assert($offer->c0dx_wln_digest === $digest, 'core preserves checksum metadata');
wp_update_plugins();
wln_update_assert($api_calls === 1, 'cached release avoids a second GitHub request');

$settings = array('nav_title' => 'Saved across native update');
update_option('c0dx_wln_options', $settings);
$post_id = wp_insert_post(array('post_title' => 'Native update fixture', 'post_status' => 'publish', 'post_content' => '<h2 id="fixed">Fixed</h2>'), true);
wln_update_assert(!is_wp_error($post_id) && $post_id > 0, 'isolated post created');
update_post_meta($post_id, '_c0dx_wln_state', 'enabled');
$upgrader = new Plugin_Upgrader(new Automatic_Upgrader_Skin());
$result = $upgrader->upgrade($plugin, array('clear_update_cache' => false));
wln_update_assert($result === true, 'native Plugin_Upgrader installs verified ZIP');
wln_update_assert($downloads === 1, 'one streamed package download');
$data = get_file_data(WP_PLUGIN_DIR . '/' . $plugin, array('version' => 'Version'));
wln_update_assert($data['version'] === $version, 'actual installed header updated');
wln_update_assert(get_option('c0dx_wln_options') === $settings && get_post_meta($post_id, '_c0dx_wln_state', true) === 'enabled' &&
    get_post_field('post_content', $post_id, 'raw') === '<h2 id="fixed">Fixed</h2>', 'settings, post metadata and content survive update');
wp_delete_post($post_id, true);
delete_option('c0dx_wln_options');
delete_site_transient('c0dx_wln_update_stable_v2');
delete_site_transient('update_plugins');
unlink($zip_file);
