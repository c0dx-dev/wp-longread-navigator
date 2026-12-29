<?php
// Verify the real core nonce/URL and actual card without network or installation.
if (!defined('ABSPATH') || !class_exists('WP_CLI') || DB_NAME !== 'wln_test') { exit(1); }
require_once ABSPATH . 'wp-admin/includes/admin.php';
global $checks;
$checks = 0;
function verify( bool $ok, string $label ): void {
    global $checks;
    if ( ! $ok ) { throw new RuntimeException( $label ); }
    ++$checks;
    echo "OK update UI: $label\n";
}
$admin = (int) get_users( ['role'=>'administrator','fields'=>'ID','number'=>1] )[0];
wp_set_current_user( $admin );
$plugin = 'c0dx-wp-longread-navigator/c0dx-wp-longread-navigator.php';
$version = '99.0.0';
$candidate = [
    'version'=>$version, 'new_version'=>$version, 'plugin'=>$plugin,
    'package'=>'https://github.com/c0dx-dev/wp-longread-navigator/releases/download/v99.0.0/c0dx-wp-longread-navigator.zip',
    'requires'=>'6.0','requires_php'=>'7.4','c0dx_wln_channel'=>'stable',
    'c0dx_wln_prerelease'=>false,'c0dx_wln_digest'=>str_repeat( 'a', 64 ),
];
$cache = ['status'=>'available','checked_at'=>time(),'release'=>$candidate,'code'=>200];
set_site_transient( 'c0dx_wln_update_stable_v2', $cache, DAY_IN_SECONDS );
set_site_transient( 'update_plugins', (object) ['response'=>[$plugin=>(object) $candidate],'last_checked'=>time()] );
$http = 0;
add_filter( 'pre_http_request', static function() use ( &$http ) {
    ++$http;
    return new WP_Error( 'offline', 'Fixture offline' );
}, PHP_INT_MAX );
$render = static function(): string {
    ob_start();
    C0DX_WLN_Updater::render_status();
    return ob_get_clean();
};
$get_button = static function( string $markup ) {
    $dom = new DOMDocument();
    $dom->loadHTML( '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $markup . '</body></html>', LIBXML_NOERROR | LIBXML_NOWARNING );
    return $dom->getElementById( 'c0dx-wln-update-now' );
};
$markup = $render();
$button = $get_button( $markup );
verify( $button instanceof DOMElement && trim( $button->textContent ) === 'Update now', 'actual compatible offer renders native update button' );
$url = $button->getAttribute( 'href' );
parse_str( parse_url( $url, PHP_URL_QUERY ), $query );
verify( parse_url( $url, PHP_URL_PATH ) === parse_url( admin_url( 'update.php' ), PHP_URL_PATH ) &&
    $query['action'] === 'upgrade-plugin' && $query['plugin'] === $plugin &&
    wp_verify_nonce( $query['_wpnonce'], 'upgrade-plugin_' . $plugin ) !== false, 'actual core upgrade endpoint and nonce' );
verify( false !== strpos( $markup, 'Check for updates' ) && false !== strpos( $markup, 'GitHub releases' ), 'existing actions retained' );
$links = apply_filters('plugin_action_links_' . $plugin, []);
verify(count($links) === 2, 'settings and update check links');
$dom = new DOMDocument();
$dom->loadHTML(implode(' ', $links), LIBXML_NOERROR | LIBXML_NOWARNING);
$check = $dom->getElementsByTagName('a')->item(1)->getAttribute('href');
parse_str(parse_url($check, PHP_URL_QUERY), $check_query);
verify($check_query['action'] === 'c0dx_wln_check_updates' && $check_query['return_to'] === 'plugins' &&
    wp_verify_nonce($check_query['_wpnonce'], 'c0dx_wln_check_updates') !== false, 'plugin list check link and nonce');
delete_site_transient( 'update_plugins' );
$markup = $render();
verify( null === $get_button( $markup ) && false !== strpos( $markup, 'WordPress has not offered the update' ), 'GitHub-only report has no false install action' );
foreach ( ['c0dx_wln_channel'=>'testing','requires'=>'100.0','c0dx_wln_digest'=>'bad','package'=>'https://example.test/invalid.zip','new_version'=>'1.1.1'] as $key=>$bad ) {
    set_site_transient( 'update_plugins', (object) ['response'=>[$plugin=>(object) array_merge( $candidate, [$key=>$bad] )],'last_checked'=>time()] );
    verify( null === $get_button( $render() ), 'invalid native offer hidden: ' . $key );
}
set_site_transient( 'update_plugins', (object) ['response'=>[$plugin=>(object) $candidate],'last_checked'=>time()] );
foreach ( ['current','incompatible','error','unchecked'] as $state ) {
    $fixture = $cache;
    $fixture['status'] = $state;
    $fixture['release'] = null;
    set_site_transient( 'c0dx_wln_update_stable_v2', $fixture, DAY_IN_SECONDS );
    verify( null === $get_button( $render() ), 'no action in cache state ' . $state );
}
set_site_transient( 'c0dx_wln_update_stable_v2', $cache, DAY_IN_SECONDS );
$subscriber = wp_insert_user( ['user_login'=>'update_fixture_subscriber','user_pass'=>'synthetic-fixture','role'=>'subscriber'] );
verify( ! is_wp_error( $subscriber ), 'subscriber fixture created' );
wp_set_current_user( $subscriber );
verify( $render() === '', 'no updater card or link without update permission' );
$core = ['plugins_page'=>'core link'];
verify( apply_filters( 'update_plugin_complete_actions', $core, $plugin ) === $core, 'no settings return for subscriber' );
wp_set_current_user( $admin );
verify( is_plugin_active($plugin), 'plugin active on isolated test site' );
$actions = apply_filters( 'update_plugin_complete_actions', $core, $plugin );
verify( $actions['plugins_page'] === 'core link' && false !== strpos( $actions['c0dx_wln_settings'], admin_url( 'admin.php?page=c0dx-wp-longread-navigator' ) ), 'native completion filter preserves core and adds settings return' );
verify( apply_filters( 'update_plugin_complete_actions', $core, 'other/plugin.php' ) === $core, 'unrelated updates untouched' );

verify( $http === 0, 'card rendering never requests network' );
delete_site_transient( 'c0dx_wln_update_stable_v2' );
delete_site_transient( 'update_plugins' );
echo "Update UI checks passed: $checks\n";
