<?php
/**
 * Self-hosted updates from GitHub Releases.
 *
 * How it works:
 * - The plugin header declares "Update URI: https://github.com/OWNER/REPO", so WordPress.org
 *   never offers updates for it and WordPress asks this class via the
 *   `update_plugins_github.com` filter (WordPress 5.8+).
 * - The latest GitHub release is read from the API (cached 6 hours). Its tag (v1.2.3 or 1.2.3)
 *   is the new version. The package is the release asset "tour-booking.zip" (built by the
 *   included GitHub Action) or, as a fallback, the source zipball.
 * - After download the extracted folder is renamed to "tour-booking" so the plugin keeps
 *   its path and stays active.
 * - Private repositories: define( 'TBK_GITHUB_TOKEN', 'github_pat_...' ) in wp-config.php.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Updater.
 */
class TBK_Updater {

	const CACHE_KEY = 'tbk_github_release';
	const SLUG      = 'tour-booking';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'check' ), 10, 4 );
		add_filter( 'pre_set_site_transient_update_plugins', array( __CLASS__, 'inject' ) );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_folder' ), 10, 4 );
		add_filter( 'http_request_args', array( __CLASS__, 'auth_headers' ), 10, 2 );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'row_meta' ), 10, 2 );
		add_action( 'admin_init', array( __CLASS__, 'force_check' ) );
		add_action( 'admin_notices', array( __CLASS__, 'checked_notice' ) );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'clear_cache' ), 10, 0 );
	}

	/**
	 * Repository "owner/repo".
	 *
	 * @return string
	 */
	public static function repo() {
		$repo = trim( (string) tbk_get_option( 'github_repo' ) );
		if ( ! $repo ) {
			$repo = TBK_GITHUB_REPO;
		}
		$repo = preg_replace( '#^https?://github\.com/#i', '', trim( $repo, '/ ' ) );
		$repo = preg_replace( '#\.git$#', '', $repo );
		$repo = apply_filters( 'tbk_github_repo', $repo );
		return preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', $repo ) ? $repo : '';
	}

	/**
	 * Optional token for private repos / higher rate limits.
	 *
	 * @return string
	 */
	public static function token() {
		$token = defined( 'TBK_GITHUB_TOKEN' ) ? TBK_GITHUB_TOKEN : '';
		return (string) apply_filters( 'tbk_github_token', $token );
	}

	/**
	 * Fetch the latest release (cached).
	 *
	 * @param bool $force Bypass cache.
	 * @return array|null
	 */
	public static function release( $force = false ) {
		$repo = self::repo();
		if ( ! $repo || 'your-github-user/tour-booking' === $repo ) {
			return null;
		}
		$cached = get_site_transient( self::CACHE_KEY );
		if ( ! $force && is_array( $cached ) && isset( $cached['repo'] ) && $cached['repo'] === $repo ) {
			return empty( $cached['error'] ) ? $cached : null;
		}

		$headers = array(
			'Accept'     => 'application/vnd.github+json',
			'User-Agent' => 'WordPress/' . get_bloginfo( 'version' ) . '; ' . home_url( '/' ),
		);
		if ( self::token() ) {
			$headers['Authorization'] = 'Bearer ' . self::token();
		}
		$endpoint = apply_filters( 'tbk_github_release_endpoint', 'https://api.github.com/repos/' . $repo . '/releases/latest', $repo );
		$res      = wp_remote_get(
			$endpoint,
			array(
				'timeout' => 10,
				'headers' => $headers,
			)
		);
		$code     = wp_remote_retrieve_response_code( $res );
		if ( is_wp_error( $res ) || 200 !== (int) $code ) {
			$error = is_wp_error( $res ) ? $res->get_error_message() : 'HTTP ' . $code;
			set_site_transient(
				self::CACHE_KEY,
				array(
					'repo'  => $repo,
					'error' => $error,
				),
				HOUR_IN_SECONDS
			);
			tbk_log( 'GitHub update check failed: ' . $error, 'warning' );
			return null;
		}
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( empty( $body['tag_name'] ) || ! empty( $body['draft'] ) ) {
			return null;
		}

		$version = ltrim( $body['tag_name'], 'vV' );
		$package = '';
		$asset_api = false;
		$wanted  = apply_filters( 'tbk_github_asset_name', self::SLUG . '.zip' );
		$assets  = isset( $body['assets'] ) ? (array) $body['assets'] : array();
		usort(
			$assets,
			static function ( $a, $b ) use ( $wanted ) {
				return ( $b['name'] === $wanted ) <=> ( $a['name'] === $wanted );
			}
		);
		foreach ( $assets as $asset ) {
			if ( isset( $asset['name'] ) && '.zip' === strtolower( substr( $asset['name'], -4 ) ) ) {
				if ( self::token() ) {
					// Private repos must download assets through the API URL.
					$package   = $asset['url'];
					$asset_api = true;
				} else {
					$package = $asset['browser_download_url'];
				}
				break;
			}
		}
		if ( ! $package && ! empty( $body['zipball_url'] ) ) {
			$package = $body['zipball_url'];
		}

		$notes = isset( $body['body'] ) ? (string) $body['body'] : '';
		$data  = array(
			'repo'         => $repo,
			'version'      => $version,
			'package'      => $package,
			'asset_api'    => $asset_api,
			'url'          => isset( $body['html_url'] ) ? $body['html_url'] : 'https://github.com/' . $repo,
			'notes'        => $notes,
			'published'    => isset( $body['published_at'] ) ? $body['published_at'] : '',
			'requires'     => self::meta_from_notes( $notes, 'Requires at least' ),
			'tested'       => self::meta_from_notes( $notes, 'Tested up to' ),
			'requires_php' => self::meta_from_notes( $notes, 'Requires PHP' ),
		);
		set_site_transient( self::CACHE_KEY, $data, (int) apply_filters( 'tbk_update_cache_ttl', 6 * HOUR_IN_SECONDS ) );
		return $data;
	}

	/**
	 * Read "Key: value" lines from release notes.
	 *
	 * @param string $notes Notes.
	 * @param string $key   Key.
	 * @return string
	 */
	protected static function meta_from_notes( $notes, $key ) {
		if ( preg_match( '/^\s*[*-]?\s*\**' . preg_quote( $key, '/' ) . '\**\s*:\s*([0-9.]+)/mi', $notes, $m ) ) {
			return $m[1];
		}
		return '';
	}

	/**
	 * Provide update data to WordPress.
	 *
	 * @param array|false $update      Update.
	 * @param array       $plugin_data Header data.
	 * @param string      $plugin_file Plugin file.
	 * @param array       $locales     Locales.
	 * @return array|false
	 */
	public static function check( $update, $plugin_data, $plugin_file, $locales ) {
		if ( TBK_BASENAME !== $plugin_file ) {
			return $update;
		}
		$r = self::release();
		if ( ! $r || ! $r['package'] ) {
			return $update;
		}
		return array(
			'id'           => 'https://github.com/' . $r['repo'],
			'slug'         => self::SLUG,
			'plugin'       => TBK_BASENAME,
			'version'      => $r['version'],
			'new_version'  => $r['version'],
			'url'          => $r['url'],
			'package'      => $r['package'],
			'tested'       => $r['tested'],
			'requires'     => $r['requires'],
			'requires_php' => $r['requires_php'],
			'icons'        => array(),
			'banners'      => array(),
		);
	}

	/**
	 * Fallback for sites where the WordPress.org update request fails (the Update URI
	 * filter only runs after a successful WordPress.org response).
	 *
	 * @param object $transient Transient.
	 * @return object
	 */
	public static function inject( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) || isset( $transient->response[ TBK_BASENAME ] ) || isset( $transient->no_update[ TBK_BASENAME ] ) ) {
			return $transient;
		}
		$update = self::check( false, array(), TBK_BASENAME, array() );
		if ( ! $update ) {
			return $transient;
		}
		$update = (object) $update;
		if ( version_compare( $update->new_version, TBK_VERSION, '>' ) ) {
			$transient->response[ TBK_BASENAME ] = $update;
		} else {
			$transient->no_update[ TBK_BASENAME ] = $update;
		}
		return $transient;
	}

	/**
	 * "View details" popup.
	 *
	 * @param false|object|array $result Result.
	 * @param string             $action Action.
	 * @param object             $args   Args.
	 * @return false|object|array
	 */
	public static function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || empty( $args->slug ) || self::SLUG !== $args->slug ) {
			return $result;
		}
		$r = self::release();
		if ( ! function_exists( 'get_plugin_data' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$local = get_plugin_data( TBK_FILE, false, false );
		$info  = array(
			'name'          => $local['Name'],
			'slug'          => self::SLUG,
			'version'       => $r ? $r['version'] : $local['Version'],
			'author'        => $local['Author'],
			'homepage'      => $r ? $r['url'] : $local['PluginURI'],
			'requires'      => $r && $r['requires'] ? $r['requires'] : $local['RequiresWP'],
			'tested'        => $r && $r['tested'] ? $r['tested'] : '',
			'requires_php'  => $r && $r['requires_php'] ? $r['requires_php'] : $local['RequiresPHP'],
			'last_updated'  => $r ? $r['published'] : '',
			'download_link' => $r ? $r['package'] : '',
			'sections'      => array(
				'description' => wpautop( esc_html( $local['Description'] ) ),
				'changelog'   => $r && $r['notes'] ? self::markdown( $r['notes'] ) : '<p>' . esc_html__( 'See the GitHub releases page.', 'tour-booking' ) . '</p>',
			),
			'banners'       => array(),
		);
		return (object) $info;
	}

	/**
	 * Tiny Markdown → HTML for release notes.
	 *
	 * @param string $md Markdown.
	 * @return string
	 */
	public static function markdown( $md ) {
		$lines  = preg_split( '/\r\n|\r|\n/', $md );
		$html   = '';
		$in_ul  = false;
		$inline = static function ( $t ) {
			$t = esc_html( $t );
			$t = preg_replace( '/\*\*(.+?)\*\*/', '<strong>$1</strong>', $t );
			$t = preg_replace( '/`(.+?)`/', '<code>$1</code>', $t );
			return preg_replace( '/\[([^\]]+)\]\((https?:[^)\s]+)\)/', '<a href="$2" target="_blank" rel="noopener">$1</a>', $t );
		};
		foreach ( $lines as $line ) {
			if ( preg_match( '/^\s*[-*]\s+(.*)$/', $line, $m ) ) {
				if ( ! $in_ul ) {
					$html .= '<ul>';
					$in_ul = true;
				}
				$html .= '<li>' . $inline( $m[1] ) . '</li>';
				continue;
			}
			if ( $in_ul ) {
				$html .= '</ul>';
				$in_ul = false;
			}
			if ( preg_match( '/^(#{1,6})\s+(.*)$/', $line, $m ) ) {
				$level = min( 4, strlen( $m[1] ) + 2 );
				$html .= "<h{$level}>" . $inline( $m[2] ) . "</h{$level}>";
			} elseif ( '' !== trim( $line ) ) {
				$html .= '<p>' . $inline( $line ) . '</p>';
			}
		}
		if ( $in_ul ) {
			$html .= '</ul>';
		}
		return wp_kses_post( $html );
	}

	/**
	 * Rename the extracted folder to the plugin slug.
	 *
	 * @param string      $source        Extracted path.
	 * @param string      $remote_source Parent temp dir.
	 * @param WP_Upgrader $upgrader      Upgrader.
	 * @param array       $hook_extra    Extra.
	 * @return string|WP_Error
	 */
	public static function fix_folder( $source, $remote_source, $upgrader = null, $hook_extra = array() ) {
		global $wp_filesystem;
		$is_ours = isset( $hook_extra['plugin'] ) && TBK_BASENAME === $hook_extra['plugin'];
		if ( ! $is_ours && isset( $hook_extra['type'] ) && 'plugin' === $hook_extra['type'] ) {
			// Manual upload of a GitHub zip (folder named owner-repo-hash).
			$is_ours = file_exists( trailingslashit( $source ) . 'tour-booking.php' );
		}
		if ( ! $is_ours || ! $wp_filesystem ) {
			return $source;
		}
		$desired = trailingslashit( $remote_source ) . dirname( TBK_BASENAME ) . '/';
		if ( trailingslashit( $source ) === $desired ) {
			return $source;
		}
		if ( $wp_filesystem->exists( $desired ) ) {
			$wp_filesystem->delete( $desired, true );
		}
		if ( ! $wp_filesystem->move( $source, $desired ) ) {
			return new WP_Error( 'tbk_rename', __( 'Could not rename the plugin folder during the update.', 'tour-booking' ) );
		}
		return $desired;
	}

	/**
	 * Add auth headers for GitHub downloads when a token is set.
	 *
	 * @param array  $args Args.
	 * @param string $url  URL.
	 * @return array
	 */
	public static function auth_headers( $args, $url ) {
		$token = self::token();
		$repo  = self::repo();
		if ( ! $token || ! $repo ) {
			return $args;
		}
		$api   = 'https://api.github.com/repos/' . $repo . '/';
		$https = 'https://github.com/' . $repo . '/';
		if ( 0 !== strpos( $url, $api ) && 0 !== strpos( $url, $https ) ) {
			return $args;
		}
		$args['headers']                  = isset( $args['headers'] ) ? (array) $args['headers'] : array();
		$args['headers']['Authorization'] = 'Bearer ' . $token;
		if ( false !== strpos( $url, '/releases/assets/' ) ) {
			$args['headers']['Accept'] = 'application/octet-stream';
		}
		return $args;
	}

	/**
	 * "Check for updates" link on the Plugins screen.
	 *
	 * @param array  $links Links.
	 * @param string $file  Plugin file.
	 * @return array
	 */
	public static function row_meta( $links, $file ) {
		if ( TBK_BASENAME !== $file || ! current_user_can( 'update_plugins' ) ) {
			return $links;
		}
		$links[] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'plugins.php?tbk_check_update=1' ), 'tbk_check_update' ) ) . '">' . esc_html__( 'Check for updates', 'tour-booking' ) . '</a>';
		if ( self::repo() ) {
			$links[] = '<a href="' . esc_url( 'https://github.com/' . self::repo() ) . '" target="_blank" rel="noopener">GitHub</a>';
		}
		return $links;
	}

	/**
	 * Force a fresh check.
	 */
	public static function force_check() {
		if ( empty( $_GET['tbk_check_update'] ) || ! current_user_can( 'update_plugins' ) ) {
			return;
		}
		check_admin_referer( 'tbk_check_update' );
		self::clear_cache();
		$r = self::release( true );
		delete_site_transient( 'update_plugins' );
		wp_update_plugins();
		$state = $r ? ( version_compare( $r['version'], TBK_VERSION, '>' ) ? 'available' : 'latest' ) : 'error';
		wp_safe_redirect( admin_url( 'plugins.php?tbk_checked=' . $state ) );
		exit;
	}

	/**
	 * Result notice.
	 */
	public static function checked_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$state = isset( $_GET['tbk_checked'] ) ? sanitize_key( $_GET['tbk_checked'] ) : '';
		if ( ! $state ) {
			return;
		}
		$messages = array(
			'available' => array( 'warning', __( 'Tour Booking: a new version is available. Use the "update now" link below.', 'tour-booking' ) ),
			'latest'    => array( 'success', __( 'Tour Booking is up to date.', 'tour-booking' ) ),
			'error'     => array( 'error', __( 'Tour Booking: could not reach GitHub. Check the repository in Tour Booking → Settings → Updates (and TBK_GITHUB_TOKEN for private repositories).', 'tour-booking' ) ),
		);
		if ( isset( $messages[ $state ] ) ) {
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $messages[ $state ][0] ), esc_html( $messages[ $state ][1] ) );
		}
	}

	/**
	 * Clear cached release info.
	 */
	public static function clear_cache() {
		delete_site_transient( self::CACHE_KEY );
	}
}
