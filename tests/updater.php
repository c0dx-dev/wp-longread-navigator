<?php
define( 'ABSPATH', __DIR__ );
define( 'DAY_IN_SECONDS', 86400 );
$wp_version = '7.0';
$installed_version = '1.1.1';
function get_file_data( $file, $headers ) { global $installed_version; return [ 'version' => $installed_version ]; }
$plugin_dir = $argv[1] ?? __DIR__ . '/../c0dx-wp-longread-navigator';
define( 'C0DX_WLN_FILE', $plugin_dir . '/c0dx-wp-longread-navigator.php' );
require $plugin_dir . '/includes/updater.php';
function ensure( $condition, string $message ): void {
    if ( ! $condition ) { throw new RuntimeException( $message ); }
    echo 'OK updater: ' . $message . PHP_EOL;
}
function release( string $tag, bool $pre = false ): array {
    return [
        'tag_name' => $tag, 'draft' => false, 'prerelease' => $pre, 'published_at' => '2026-01-01',
        'assets' => [ [ 'name' => 'c0dx-wp-longread-navigator.zip', 'state' => 'uploaded', 'digest' => 'sha256:' . str_repeat( 'a', 64 ),
            'label' => 'wp=6.0;php=7.4', 'browser_download_url' => 'https://github.com/c0dx-dev/wp-longread-navigator/releases/download/' . $tag . '/c0dx-wp-longread-navigator.zip' ] ],
    ];
}
$stable = release( 'v1.1.2' );
$pre = release( 'v2.4.0-beta.2', true );
$draft = release( 'v99.0.0' ); $draft['draft'] = true;
ensure( C0DX_WLN_Updater::select( [ $stable, $pre, $draft ] )['version'] === '1.1.2', 'stable excludes pre/draft' );
foreach ( [ 'digest', 'label', 'browser_download_url', 'state', 'name' ] as $key ) {
    $bad = $stable; $bad['assets'][0][$key] = 'invalid';
    ensure( null === C0DX_WLN_Updater::select( [ $bad ] ), 'reject bad ' . $key );
}
ensure( null === C0DX_WLN_Updater::select( [ release( 'v2.4.0-beta.1' ) ] ), 'reject mismatched flag' );
ensure( null === C0DX_WLN_Updater::select( [] ), 'empty list' );
ensure( C0DX_WLN_Updater::check( 'unchanged', [], 'other/plugin.php' ) === 'unchanged', 'other plugins unchanged' );
ensure( C0DX_WLN_Updater::channel() === 'stable', 'stable default' );
$updates = (object) [ 'response' => [ 'c0dx-wp-longread-navigator/c0dx-wp-longread-navigator.php' => (object) ['new_version'=>'2.4.0-beta.2','c0dx_wln_channel'=>'testing'], 'other/plugin.php' => (object) [] ] ];
$filtered = C0DX_WLN_Updater::filter_cached( $updates );
ensure( ! isset( $filtered->response['c0dx-wp-longread-navigator/c0dx-wp-longread-navigator.php'] ) && isset( $filtered->response['other/plugin.php'] ), 'reject non-stable cached update' );

// Mock only the WP APIs used by the updater. No network or live WordPress.
class WP_Error {
    public string $code; public string $message;
    public function __construct( string $code, string $message ) { $this->code = $code; $this->message = $message; }
}
function is_wp_error( $value ): bool { return $value instanceof WP_Error; }
function __( $text, $domain ) { return $text; }
$can_update = $can_manage = $plugin_active = true;
$multisite = false;
function current_user_can( $cap ) { return $cap === 'update_plugins' ? $GLOBALS['can_update'] : ( $cap === 'manage_options' && $GLOBALS['can_manage'] ); }
function is_multisite() { return $GLOBALS['multisite']; }
function is_plugin_active( $plugin ) { return $plugin === 'c0dx-wp-longread-navigator/c0dx-wp-longread-navigator.php' && $GLOBALS['plugin_active']; }
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
function network_admin_url( $path ) { return 'https://example.test/wp-admin/network/' . $path; }
function wp_nonce_url( $url, $action ) { return $url . '&_wpnonce=' . rawurlencode( $action ); }
function esc_url( $url ) { return $url; }
function esc_html__( $text, $domain ) { return $text; }
$transients = []; $requests = 0; $http = []; $ttl = null;
function get_site_transient( $key ) { global $transients; return $transients[$key] ?? false; }
function set_site_transient( $key, $value, $expiration ) { global $transients, $ttl; $transients[$key] = $value; $ttl = $expiration; }
function wp_safe_remote_get( $url, $args ) { global $requests, $http; if ($url !== 'https://api.github.com/repos/c0dx-dev/wp-longread-navigator/releases/latest') { throw new RuntimeException('Unexpected API endpoint'); } ++$requests; return $http; }
function wp_remote_retrieve_response_code( $response ) { return $response['code']; }
function wp_remote_retrieve_body( $response ) { return $response['body']; }
function download_url( $url, $timeout ) { global $download_contents; $path = tempnam( sys_get_temp_dir(), 'wln-' ); file_put_contents( $path, $download_contents ); return $path; }
$data = [ 'UpdateURI' => 'https://github.com/c0dx-dev/wp-longread-navigator', 'Version' => '1.1.1' ];
$plugin = 'c0dx-wp-longread-navigator/c0dx-wp-longread-navigator.php';
$http = [ 'code' => 200, 'body' => json_encode( $stable ) ];
$result = C0DX_WLN_Updater::check( false, $data, $plugin );
ensure( $result['version'] === '1.1.2' && $ttl === 86400 && $requests === 1, 'new update and 24h cache' );
ensure( C0DX_WLN_Updater::status( '1.1.1' )['state'] === 'available', 'available status' );
ensure( C0DX_WLN_Updater::status( '1.1.2' )['state'] === 'current', 'current status' );
ensure( $requests === 1, 'status does not fetch' );
C0DX_WLN_Updater::check( false, $data, $plugin );
ensure( $requests === 1, 'cache prevents repeat requests' );
ensure( false === C0DX_WLN_Updater::check( false, array_merge( $data, [ 'Version' => '1.1.2' ] ), $plugin ), 'no same version update' );
ensure( false === C0DX_WLN_Updater::check( false, array_merge( $data, [ 'Version' => '3.0.0' ] ), $plugin ), 'no downgrade' );
foreach ( [ 404, 403, 429, 500 ] as $status ) {
    $transients = []; $http = [ 'code' => $status, 'body' => '' ]; $before = $requests;
    ensure( false === C0DX_WLN_Updater::check( false, $data, $plugin ), 'HTTP error' );
    C0DX_WLN_Updater::check( false, $data, $plugin );
    ensure( $requests === $before + 1, 'error cached' );
    $state = C0DX_WLN_Updater::status( '1.1.1' );
    ensure( $state['state'] === ( 404 === $status ? 'not_found' : 'error' ) && $state['code'] === $status, 'HTTP status visible' );
}
$transients = []; $http = new WP_Error( 'timeout', 'timeout' );
ensure( false === C0DX_WLN_Updater::check( false, $data, $plugin ), 'transport error' );
$transients = []; $bad = $stable; $bad['assets'][0]['label'] = 'wp=99.0;php=7.4';
$http = [ 'code' => 200, 'body' => json_encode( $bad ) ];
ensure( false === C0DX_WLN_Updater::check( false, $data, $plugin ), 'incompatible WP' );
ensure( C0DX_WLN_Updater::status( '1.1.1' )['state'] === 'incompatible', 'incompatible status' );
$download_contents = 'test ZIP bytes';
$item = (object) array_merge( $result, [ 'new_version' => '1.1.2', 'c0dx_wln_digest' => hash( 'sha256', $download_contents ) ] );
$transients['update_plugins'] = (object) [ 'response' => [ $plugin => $item ] ];
$extra = [ 'plugin' => $plugin, 'action' => 'update' ];
ensure( C0DX_WLN_Updater::native_offer_available( '1.1.2' ), 'native offer matches GitHub candidate' );
ensure( ! C0DX_WLN_Updater::native_offer_available( '1.1.3' ), 'unrelated cached offer does not prove availability' );
$native_url = new ReflectionMethod( C0DX_WLN_Updater::class, 'native_update_url' );
if ( PHP_VERSION_ID < 80100 ) { $native_url->setAccessible( true ); }
$available = ['state'=>'available','version'=>'1.1.2'];
$expected_path = 'update.php?action=upgrade-plugin&plugin=c0dx-wp-longread-navigator%2Fc0dx-wp-longread-navigator.php&_wpnonce=upgrade-plugin_c0dx-wp-longread-navigator%2Fc0dx-wp-longread-navigator.php';
ensure( $native_url->invoke( null, $available ) === admin_url( $expected_path ), 'native site update link with core nonce' );
$multisite = true;
ensure( $native_url->invoke( null, $available ) === network_admin_url( $expected_path ), 'native network update link' );
$multisite = false;
$can_update = false;
ensure( $native_url->invoke( null, $available ) === '', 'no update link without capability' );
$can_update = true;
foreach ( ['unchecked','current','incompatible','error','not_found','empty','no_package'] as $state ) {
    ensure( $native_url->invoke( null, ['state'=>$state,'version'=>'1.1.2'] ) === '', 'no install link in ' . $state );
}
ensure( $native_url->invoke( null, ['state'=>'available','version'=>'1.1.3'] ) === '', 'no link for mismatched cached version' );
foreach ( ['package'=>'https://example.test/invalid.zip','c0dx_wln_digest'=>'bad','c0dx_wln_channel'=>'testing','requires'=>'99.0','c0dx_wln_prerelease'=>true] as $key=>$bad ) {
    $transients['update_plugins']->response[$plugin] = (object) array_merge( (array) $item, [$key=>$bad] );
    ensure( $native_url->invoke( null, $available ) === '', 'no link for invalid offer ' . $key );
}
$transients['update_plugins']->response[$plugin] = $item;
$core_actions = ['plugins_page'=>'core link'];
$actions = C0DX_WLN_Updater::update_complete_actions( $core_actions, $plugin );
ensure( $actions['plugins_page'] === 'core link' && false !== strpos( $actions['c0dx_wln_settings'], admin_url( 'admin.php?page=c0dx-wp-longread-navigator' ) ), 'return link preserves core actions' );
ensure( C0DX_WLN_Updater::update_complete_actions( $core_actions, 'other/plugin.php' ) === $core_actions, 'other plugin update actions untouched' );
$can_manage = false;
ensure( C0DX_WLN_Updater::update_complete_actions( $core_actions, $plugin ) === $core_actions, 'return link requires settings permission' );
$can_manage = true;
$plugin_active = false;
ensure( C0DX_WLN_Updater::update_complete_actions( $core_actions, $plugin ) === $core_actions, 'no dead settings link for inactive plugin' );
$plugin_active = true;
foreach ( [ '1.1.2', '3.0.0' ] as $installed_version ) {
    $fixture = (object) [ 'response' => [ $plugin => $item, 'other/plugin.php' => (object) [ 'new_version' => '5.0' ] ] ];
    $filtered = C0DX_WLN_Updater::filter_cached( $fixture );
    ensure( ! isset( $filtered->response[$plugin] ) && isset( $filtered->response['other/plugin.php'] ), 'stale offer removed without altering other updates' );
    ensure( ! C0DX_WLN_Updater::native_offer_available( '1.1.2' ), 'stale native offer not available' );
    $refused = C0DX_WLN_Updater::download( false, $item->package, null, $extra );
    ensure( is_wp_error( $refused ) && $refused->code === 'c0dx_wln_update_stale', 'stale download refused' );
}
$installed_version = '1.1.1';
$verified = C0DX_WLN_Updater::download( false, $item->package, null, $extra );
ensure( is_string( $verified ) && file_get_contents( $verified ) === $download_contents, 'matching digest' ); unlink( $verified );
$download_contents = 'corrupt';
ensure( is_wp_error( C0DX_WLN_Updater::download( false, $item->package, null, $extra ) ), 'reject corrupt download' );
$bulk_extra = [ 'plugin' => $plugin, 'temp_backup' => [ 'slug' => 'c0dx-wp-longread-navigator', 'dir' => 'plugins' ] ];
ensure( is_wp_error( C0DX_WLN_Updater::download( false, $item->package, null, $bulk_extra ) ), 'bulk update without action still checks digest' );
ensure( false === C0DX_WLN_Updater::download( false, $item->package, null, [ 'plugin' => $plugin, 'action' => 'install' ] ), 'explicit installation unchanged' );
ensure( is_wp_error( C0DX_WLN_Updater::download( false, 'https://example.com/zip', null, $extra ) ), 'reject unexpected URL' );
ensure( false === C0DX_WLN_Updater::download( false, 'https://example.com/zip', null, [ 'plugin' => 'other/plugin.php', 'action' => 'update' ] ), 'leave other downloads alone' );
class Mock_Filesystem {
    public string $header = "<?php\n * Plugin Name: c0dx: WP Longread Navigator\n * Version: 1.1.2\n * Requires at least: 6.0\n * Requires PHP: 7.4\n";
    public function get_contents( $path ) { return $this->header; }
    public function is_file( $path ) { return true; }
}
$wp_filesystem = new Mock_Filesystem();
ensure( '/tmp/c0dx-wp-longread-navigator/' === C0DX_WLN_Updater::validate_source( '/tmp/c0dx-wp-longread-navigator/', '', null, $extra ), 'valid package source' );
$installed_version = '1.1.2';
$refused = C0DX_WLN_Updater::validate_source( '/tmp/c0dx-wp-longread-navigator/', '', null, $extra );
ensure( is_wp_error( $refused ) && $refused->code === 'c0dx_wln_update_stale', 'recheck installed header after download' );
$installed_version = '1.1.1';
ensure( is_wp_error( C0DX_WLN_Updater::validate_source( '/tmp/wrong/', '', null, $extra ) ), 'wrong package root' );
ensure( is_wp_error( C0DX_WLN_Updater::validate_source( '/tmp/wrong/', '', null, $bulk_extra ) ), 'bulk update without action still checks source' );
$wp_filesystem->header = str_replace( '1.1.2', '1.1.1', $wp_filesystem->header );
ensure( is_wp_error( C0DX_WLN_Updater::validate_source( '/tmp/c0dx-wp-longread-navigator/', '', null, $extra ) ), 'wrong version header' );
$transients = [];
ensure( C0DX_WLN_Updater::status( '1.1.1' )['state'] === 'unchecked', 'unchecked status' );
$http = [ 'code' => 200, 'body' => json_encode( $draft ) ];
C0DX_WLN_Updater::check( false, $data, $plugin );
ensure( C0DX_WLN_Updater::status( '1.1.1' )['state'] === 'no_package', 'no eligible package status' );
echo "Updater selection, status, cache, failure and package checks passed.\n";
