<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** GitHub release updates. Uses WordPress' native plugin upgrader.
 * Adapted from c0dx: TGNotify (MIT; same copyright and license in LICENSE).
 */
final class C0DX_WLN_Updater {
    private const URI = 'https://github.com/c0dx-dev/wp-longread-navigator';
    private const API = 'https://api.github.com/repos/c0dx-dev/wp-longread-navigator/releases';
    private const PLUGIN = 'c0dx-wp-longread-navigator/c0dx-wp-longread-navigator.php';
    private const TAG = '/^v(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$/D';

    public static function register(): void {
        add_filter( 'update_plugins_github.com', [ self::class, 'check' ], 10, 4 );
        add_filter( 'site_transient_update_plugins', [ self::class, 'filter_cached' ] );
        add_filter( 'upgrader_pre_download', [ self::class, 'download' ], 10, 4 );
        add_filter( 'upgrader_source_selection', [ self::class, 'validate_source' ], 10, 4 );
        add_filter( 'update_plugin_complete_actions', [ self::class, 'update_complete_actions' ], 10, 2 );
        add_filter( 'plugin_action_links_' . self::PLUGIN, [ self::class, 'action_link' ] );
        add_filter( 'network_admin_plugin_action_links_' . self::PLUGIN, [ self::class, 'action_link' ] );
        add_action( 'admin_post_c0dx_wln_check_updates', [ self::class, 'force_check' ] );
        add_action( 'admin_notices', [ self::class, 'check_notice' ] );
        add_action( 'network_admin_notices', [ self::class, 'check_notice' ] );
    }

    public static function channel(): string {
        return 'stable';
    }

    private static function cache_key(): string {
        return 'c0dx_wln_update_' . self::channel() . '_v2';
    }

    /** Reject unrecognized versions, metadata and assets. */
    public static function select( array $releases ): ?array {
        $best = null;
        foreach ( $releases as $release ) {
            if ( ! is_array( $release ) || false !== ( $release['draft'] ?? null ) || false !== ( $release['prerelease'] ?? null ) || empty( $release['published_at'] ) ) {
                continue;
            }
            $tag = $release['tag_name'] ?? null;
            if ( ! is_string( $tag ) || ! preg_match( self::TAG, $tag ) ) {
                continue;
            }
            $assets = $release['assets'] ?? [];
            if ( ! is_array( $assets ) ) {
                continue;
            }
            foreach ( $assets as $asset ) {
                if ( ! is_array( $asset ) || 'c0dx-wp-longread-navigator.zip' !== ( $asset['name'] ?? null ) || 'uploaded' !== ( $asset['state'] ?? null ) ) {
                    continue;
                }
                $url = self::URI . '/releases/download/' . $tag . '/c0dx-wp-longread-navigator.zip';
                $digest = $asset['digest'] ?? null;
                $label = $asset['label'] ?? null;
                if ( $url !== ( $asset['browser_download_url'] ?? null ) || ! is_string( $digest ) || ! preg_match( '/^sha256:[a-f0-9]{64}$/D', $digest ) ||
                    ! is_string( $label ) || ! preg_match( '/^wp=([0-9]+\.[0-9]+(?:\.[0-9]+)?);php=([0-9]+\.[0-9]+(?:\.[0-9]+)?)$/D', $label, $requirements ) ) {
                    continue;
                }
                $version = substr( $tag, 1 );
                if ( null === $best || version_compare( $version, $best['version'], '>' ) ) {
                    $best = [
                        'id' => self::URI, 'slug' => 'c0dx-wp-longread-navigator', 'version' => $version,
                        'url' => self::URI . '/releases/tag/' . $tag, 'package' => $url,
                        'requires' => $requirements[1], 'requires_php' => $requirements[2],
                        'c0dx_wln_channel' => 'stable', 'c0dx_wln_digest' => substr( $digest, 7 ),
                        'c0dx_wln_prerelease' => false,
                    ];
                }
            }
        }
        return $best;
    }

    private static function release(): ?array {
        $key = self::cache_key();
        $cached = get_site_transient( $key );
        if ( is_array( $cached ) && array_key_exists( 'release', $cached ) ) {
            return is_array( $cached['release'] ) ? $cached['release'] : null;
        }
        $url = self::API . '/latest';
        $response = wp_safe_remote_get( $url, [
            'timeout' => 10, 'redirection' => 0, 'limit_response_size' => 4 * 1024 * 1024,
            'headers' => [ 'Accept' => 'application/vnd.github+json', 'User-Agent' => 'WP-Longread-Navigator-Updater', 'X-GitHub-Api-Version' => '2022-11-28' ],
        ] );
        $candidate = null;
        $status = 'error';
        $code = 0;
        if ( ! is_wp_error( $response ) ) {
            $code = (int) wp_remote_retrieve_response_code( $response );
            if ( 404 === $code ) {
                $status = 'not_found';
            } elseif ( 200 === $code ) {
                $data = json_decode( wp_remote_retrieve_body( $response ), true );
                if ( is_array( $data ) ) {
                    $candidate = self::select( [ $data ] );
                    $status = $candidate ? 'ok' : 'no_package';
                }
            }
        }
        // Cache empty and failed checks too; an explicit admin check can bypass this.
        set_site_transient( $key, [ 'release' => $candidate, 'status' => $status, 'code' => $code, 'checked_at' => time() ], DAY_IN_SECONDS );
        return $candidate;
    }

    /** Read cached state only. Rendering the admin page never queries GitHub. */
    public static function status( string $version ): array {
        $cached = get_site_transient( self::cache_key() );
        $result = [ 'state' => 'unchecked', 'checked_at' => 0, 'version' => '', 'code' => 0 ];
        if ( ! is_array( $cached ) || ! isset( $cached['status'], $cached['checked_at'] ) ) {
            return $result;
        }
        $result['state'] = $cached['status'];
        $result['checked_at'] = (int) $cached['checked_at'];
        $result['code'] = (int) ( $cached['code'] ?? 0 );
        $candidate = $cached['release'] ?? null;
        if ( is_array( $candidate ) ) {
            $result['version'] = $candidate['version'];
            $result['state'] = ! version_compare( $candidate['version'], $version, '>' ) ? 'current'
                : ( self::compatible( $candidate ) ? 'available' : 'incompatible' );
        }
        return $result;
    }

    private static function installed_version(): string {
        $data = get_file_data( C0DX_WLN_FILE, [ 'version' => 'Version' ] );
        return $data['version'];
    }

    private static function status_message( array $status ): string {
        switch ( $status['state'] ) {
            case 'available':
                $message = sprintf( __( 'Update available: %s.', 'c0dx-wp-longread-navigator' ), $status['version'] );
                if ( ! self::native_offer_available( $status['version'] ) ) {
                    $message .= ' ' . __( 'GitHub reports a newer release, but WordPress has not offered the update. Check access to WordPress.org and refresh the update check.', 'c0dx-wp-longread-navigator' );
                }
                return $message;
            case 'current':
                return __( 'No newer stable version is available.', 'c0dx-wp-longread-navigator' );
            case 'incompatible':
                return sprintf( __( 'Version %s requires a newer WordPress or PHP version.', 'c0dx-wp-longread-navigator' ), $status['version'] );
            case 'not_found':
                return __( 'No stable release found (GitHub HTTP 404).', 'c0dx-wp-longread-navigator' );
            case 'no_package':
                return __( 'No eligible release with a valid installation package was found.', 'c0dx-wp-longread-navigator' );
            case 'error':
                return $status['code'] && 200 !== $status['code']
                    ? sprintf( __( 'Could not check for updates (GitHub HTTP %d).', 'c0dx-wp-longread-navigator' ), $status['code'] )
                    : __( 'Could not check for updates. Check connectivity to GitHub and try again.', 'c0dx-wp-longread-navigator' );
            default:
                return __( 'No recent update check. Check for updates to refresh the status.', 'c0dx-wp-longread-navigator' );
        }
    }

    private static function check_url( string $destination ): string {
        return wp_nonce_url( admin_url( 'admin-post.php?action=c0dx_wln_check_updates&return_to=' . $destination ), 'c0dx_wln_check_updates' );
    }

    /** Link to core's single-plugin updater only when both cached states agree. */
    private static function native_update_url( array $status ): string {
        if ( ! current_user_can( 'update_plugins' ) || 'available' !== ( $status['state'] ?? null ) ||
            ! is_string( $status['version'] ?? null ) || ! self::native_offer_available( $status['version'] ) ) {
            return '';
        }
        $path = 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( self::PLUGIN );
        $url = is_multisite() ? network_admin_url( $path ) : admin_url( $path );
        return wp_nonce_url( $url, 'upgrade-plugin_' . self::PLUGIN );
    }

    /** Preserve core's result/actions; offer a route back only on our own update. */
    public static function update_complete_actions( array $actions, string $plugin ): array {
        if ( self::PLUGIN === $plugin && current_user_can( 'update_plugins' ) && current_user_can( 'manage_options' ) ) {
            // In network admin the plugin settings belong to a site, not a network screen.
            // Network context may not have WP Longread Navigator active on the current site.
            if ( function_exists( 'is_plugin_active' ) && is_plugin_active( self::PLUGIN ) ) {
                $actions['c0dx_wln_settings'] = '<a href="' . esc_url( admin_url( 'admin.php?page=c0dx-wp-longread-navigator' ) ) .
                    '" target="_parent">' . esc_html__( 'Return to WP Longread Navigator settings', 'c0dx-wp-longread-navigator' ) . '</a>';
            }
        }
        return $actions;
    }

    public static function render_status(): void {
        if ( ! current_user_can( 'update_plugins' ) ) {
            return;
        }
        $version = self::installed_version();
        $status = self::status( $version );
        require C0DX_WLN_DIR . 'views/update-status.php';
    }

    public static function check_notice(): void {
        if ( ! current_user_can( 'update_plugins' ) || ! isset( $_GET['c0dx_wln_checked'] ) || '1' !== $_GET['c0dx_wln_checked'] ) {
            return;
        }
        $screen = get_current_screen();
        if ( ! $screen || ! in_array( $screen->id, [ 'plugins', 'plugins-network' ], true ) ) {
            return;
        }
        $status = self::status( self::installed_version() );
        $type = in_array( $status['state'], [ 'error', 'not_found', 'no_package', 'incompatible', 'unchecked' ], true ) ? 'warning' : 'info';
        printf( '<div class="notice notice-%s is-dismissible"><p><strong>WP Longread Navigator:</strong> %s</p></div>', esc_attr( $type ), esc_html( self::status_message( $status ) ) );
    }

    private static function compatible( array $candidate ): bool {
        global $wp_version;
        return isset( $candidate['requires'], $candidate['requires_php'] )
            && version_compare( $wp_version, $candidate['requires'], '>=' )
            && version_compare( PHP_VERSION, $candidate['requires_php'], '>=' );
    }

    public static function check( $update, array $plugin_data, string $plugin_file, array $locales = [] ) {
        if ( self::PLUGIN !== $plugin_file || self::URI !== ( $plugin_data['UpdateURI'] ?? null ) ) {
            return $update;
        }
        $candidate = self::release();
        if ( ! $candidate || ! self::compatible( $candidate ) || ! version_compare( $candidate['version'], $plugin_data['Version'], '>' ) ) {
            return false;
        }
        return $candidate;
    }

    /** Read the actual installed header, not a loaded constant or cached plugin list. */
    private static function is_newer( $version ): bool {
        $installed = self::installed_version();
        return is_string( $version ) && preg_match( self::TAG, 'v' . $version ) &&
            '' !== $installed && version_compare( $version, $installed, '>' );
    }

    /** Separate GitHub's result from a valid native WordPress update offer. */
    public static function native_offer_available( string $version ): bool {
        $updates = get_site_transient( 'update_plugins' );
        $item = $updates->response[ self::PLUGIN ] ?? null;
        return is_object( $item ) && $version === ( $item->new_version ?? null ) &&
            self::is_newer( $version ) && self::channel() === ( $item->c0dx_wln_channel ?? null ) &&
            ! ( 'stable' === self::channel() && ! empty( $item->c0dx_wln_prerelease ) ) &&
            self::compatible( (array) $item ) &&
            self::URI . '/releases/download/v' . $version . '/c0dx-wp-longread-navigator.zip' === ( $item->package ?? null ) &&
            is_string( $item->c0dx_wln_digest ?? null ) && preg_match( '/^[a-f0-9]{64}$/D', $item->c0dx_wln_digest );
    }

    /** Never offer an incompatible or stale cached update. */
    public static function filter_cached( $updates ) {
        if ( is_object( $updates ) && isset( $updates->response[ self::PLUGIN ] ) ) {
            $item = $updates->response[ self::PLUGIN ];
            if ( ! is_object( $item ) || self::channel() !== ( $item->c0dx_wln_channel ?? null ) ||
                ( 'stable' === self::channel() && ! empty( $item->c0dx_wln_prerelease ) ) || ! self::compatible( (array) $item ) ||
                ! self::is_newer( $item->new_version ?? null ) ||
                self::URI . '/releases/download/v' . $item->new_version . '/c0dx-wp-longread-navigator.zip' !== ( $item->package ?? null ) ||
                ! is_string( $item->c0dx_wln_digest ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $item->c0dx_wln_digest ) ) {
                unset( $updates->response[ self::PLUGIN ] );
            }
        }
        return $updates;
    }

    /** WP 6.8 bulk_upgrade passes plugin but omits action/type (default update). */
    private static function is_our_update( array $extra ): bool {
        return self::PLUGIN === ( $extra['plugin'] ?? null ) &&
            'update' === ( $extra['action'] ?? 'update' ) &&
            'plugin' === ( $extra['type'] ?? 'plugin' );
    }

    /** Verify GitHub's published digest before passing a local ZIP to WordPress. */
    public static function download( $reply, string $package, $upgrader, array $extra ) {
        if ( ! self::is_our_update( $extra ) ) {
            return $reply;
        }
        $updates = get_site_transient( 'update_plugins' );
        $item = $updates->response[ self::PLUGIN ] ?? null;
        if ( ! is_object( $item ) || $package !== ( $item->package ?? null ) ||
            self::channel() !== ( $item->c0dx_wln_channel ?? null ) || ! self::compatible( (array) $item ) ||
            ! is_string( $item->c0dx_wln_digest ?? null ) || ! preg_match( '/^[a-f0-9]{64}$/D', $item->c0dx_wln_digest ) ||
            ! is_string( $item->new_version ?? null ) || ! preg_match( self::TAG, 'v' . $item->new_version ) ||
            self::URI . '/releases/download/v' . $item->new_version . '/c0dx-wp-longread-navigator.zip' !== $package ||
            ! empty( $item->c0dx_wln_prerelease ) ) {
            return new WP_Error( 'c0dx_wln_update_metadata', __( 'WP Longread Navigator update metadata is missing or invalid. Check for updates again.', 'c0dx-wp-longread-navigator' ) );
        }
        if ( ! self::is_newer( $item->new_version ) ) {
            return new WP_Error( 'c0dx_wln_update_stale', __( 'WP Longread Navigator update is no longer newer than the installed version. Check for updates again.', 'c0dx-wp-longread-navigator' ) );
        }
        if ( is_wp_error( $reply ) ) {
            return $reply;
        }
        if ( false !== $reply ) {
            return new WP_Error( 'c0dx_wln_update_download', __( 'WP Longread Navigator cannot verify an overridden update download.', 'c0dx-wp-longread-navigator' ) );
        }
        $file = download_url( $package, 120 );
        if ( is_wp_error( $file ) ) {
            return $file;
        }
        $hash = hash_file( 'sha256', $file );
        if ( ! is_string( $hash ) || ! hash_equals( $item->c0dx_wln_digest, $hash ) ) {
            @unlink( $file );
            return new WP_Error( 'c0dx_wln_update_checksum', __( 'WP Longread Navigator update checksum does not match.', 'c0dx-wp-longread-navigator' ) );
        }
        return $file;
    }

    /** Validate the unpacked package before WordPress replaces the installed files. */
    public static function validate_source( $source, $remote_source, $upgrader, array $extra ) {
        if ( ! self::is_our_update( $extra ) || is_wp_error( $source ) ) {
            return $source;
        }
        global $wp_filesystem;
        $updates = get_site_transient( 'update_plugins' );
        $item = $updates->response[ self::PLUGIN ] ?? null;
        $path = rtrim( $source, '/\\' ) . '/';
        $header = $wp_filesystem->get_contents( $path . 'c0dx-wp-longread-navigator.php' );
        if ( 'c0dx-wp-longread-navigator' !== basename( rtrim( $source, '/\\' ) ) || ! is_object( $item ) ||
            ! is_string( $header ) || ! $wp_filesystem->is_file( $path . 'includes/updater.php' ) ||
            ! preg_match( '/^\s*\*\s*Plugin Name:\s*c0dx: WP Longread Navigator\s*$/m', $header ) ||
            ! preg_match( '/^\s*\*\s*Version:\s*([^\r\n]+)$/m', $header, $version ) ||
            trim( $version[1] ) !== ( $item->new_version ?? null ) ||
            ! preg_match( '/^\s*\*\s*Requires at least:\s*([^\r\n]+)$/m', $header, $wp ) ||
            trim( $wp[1] ) !== ( $item->requires ?? null ) ||
            ! preg_match( '/^\s*\*\s*Requires PHP:\s*([^\r\n]+)$/m', $header, $php ) ||
            trim( $php[1] ) !== ( $item->requires_php ?? null ) ) {
            return new WP_Error( 'c0dx_wln_update_package', __( 'The WP Longread Navigator update package has an unexpected structure or version.', 'c0dx-wp-longread-navigator' ) );
        }
        if ( ! self::is_newer( $item->new_version ) ) {
            return new WP_Error( 'c0dx_wln_update_stale', __( 'WP Longread Navigator update is no longer newer than the installed version. Check for updates again.', 'c0dx-wp-longread-navigator' ) );
        }
        return $source;
    }

    public static function action_link( array $links ): array {
        if ( current_user_can( 'update_plugins' ) ) {
            $url = self::check_url( 'plugins' );
            $links[] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Check for updates', 'c0dx-wp-longread-navigator' ) . '</a>';
        }
        return $links;
    }

    public static function force_check(): void {
        if ( ! current_user_can( 'update_plugins' ) ) {
            wp_die( esc_html__( 'You are not allowed to update plugins.', 'c0dx-wp-longread-navigator' ), '', [ 'response' => 403 ] );
        }
        check_admin_referer( 'c0dx_wln_check_updates' );
        delete_site_transient( self::cache_key() );
        // Run our check even if the WordPress.org update service is unavailable.
        self::release();
        delete_site_transient( 'update_plugins' );
        wp_update_plugins();
        $settings = isset( $_GET['return_to'] ) && 'settings' === $_GET['return_to'] && current_user_can( 'manage_options' );
        $destination = $settings ? admin_url( 'admin.php?page=c0dx-wp-longread-navigator' ) : ( is_multisite() ? network_admin_url( 'plugins.php' ) : admin_url( 'plugins.php' ) );
        wp_safe_redirect( add_query_arg( 'c0dx_wln_checked', '1', $destination ) );
        exit;
    }
}
