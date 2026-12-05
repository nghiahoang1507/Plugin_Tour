<?php
/**
 * Settings page.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings.
 */
class TBK_Settings {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'update_option_tbk_settings', array( __CLASS__, 'after_save' ), 10, 2 );
	}

	/**
	 * Menu.
	 */
	public static function menu() {
		add_submenu_page( 'edit.php?post_type=' . TBK_Post_Types::POST_TYPE, __( 'Tour Booking settings', 'tour-booking' ), __( 'Settings', 'tour-booking' ), 'manage_options', 'tbk-settings', array( __CLASS__, 'render' ) );
	}

	/**
	 * Register.
	 */
	public static function register() {
		register_setting(
			'tbk_settings_group',
			'tbk_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	/**
	 * Field definitions grouped by section.
	 *
	 * @return array
	 */
	public static function fields() {
		$pages = array( 0 => '—' );
		foreach ( get_pages() as $p ) {
			$pages[ $p->ID ] = $p->post_title;
		}
		return array(
			'booking' => array(
				'title'  => __( 'Booking rules', 'tour-booking' ),
				'fields' => array(
					'hold_minutes'         => array( 'int', __( 'Seat hold while paying (minutes)', 'tour-booking' ), __( 'Seats are reserved this long after "Book now". Expired holds are released automatically.', 'tour-booking' ) ),
					'offline_hold_hours'   => array( 'int', __( 'Hold for bank transfer / offline orders (hours)', 'tour-booking' ), __( '0 = keep seats until staff cancels the order.', 'tour-booking' ) ),
					'default_capacity'     => array( 'int', __( 'Default seats per departure', 'tour-booking' ), '' ),
					'default_cutoff_hours' => array( 'int', __( 'Stop booking (hours before departure)', 'tour-booking' ), '' ),
					'search_window_days'   => array( 'int', __( 'Date search window (days)', 'tour-booking' ), __( 'Searching a date shows tours departing on that date up to this many days later.', 'tour-booking' ) ),
					'collect_passengers'   => array(
						'select',
						__( 'Passenger details', 'tour-booking' ),
						'',
						array(
							'none'     => __( 'Not needed', 'tour-booking' ),
							'optional' => __( 'Collect after booking (optional)', 'tour-booking' ),
							'required' => __( 'Collect after booking (required)', 'tour-booking' ),
						),
					),
					'manage_page_id'       => array( 'select', __( '"My booking" page', 'tour-booking' ), __( 'Page containing the [tbk_manage_booking] shortcode.', 'tour-booking' ), $pages ),
					'tours_page_slug'      => array( 'text', __( 'Tour URL base', 'tour-booking' ), __( 'e.g. "tours" → /tours/da-lat-3-days/. Permalinks are refreshed on save.', 'tour-booking' ) ),
				),
			),
			'hotels'  => array(
				'title'  => __( 'Hotel booking', 'tour-booking' ),
				'fields' => array(
					'hotels_enabled'         => array( 'checkbox', __( 'Enable hotels and room booking', 'tour-booking' ), __( 'Adds Tours → Hotels. Rooms can be booked on their own or together with a tour.', 'tour-booking' ) ),
					'hotels_page_slug'       => array( 'text', __( 'Hotel URL base', 'tour-booking' ), __( 'e.g. "hotels" → /hotels/sunrise-resort/.', 'tour-booking' ) ),
					'hotel_archive_image_id' => array( 'image', __( 'Hotel archive hero image', 'tour-booking' ), '' ),
				),
			),
			'design'  => array(
				'title'  => __( 'Design', 'tour-booking' ),
				'fields' => array(
					'use_templates'    => array(
						'select',
						__( 'Tour page templates', 'tour-booking' ),
						__( 'Auto = plugin layout, except when Bricks is the active theme (build templates in Bricks instead).', 'tour-booking' ),
						array(
							'auto' => __( 'Auto', 'tour-booking' ),
							'yes'  => __( 'Always use plugin layout', 'tour-booking' ),
							'no'   => __( 'Never (theme / builder decides)', 'tour-booking' ),
						),
					),
					'color_bg'         => array( 'color', __( 'Background', 'tour-booking' ), '' ),
					'color_text'       => array( 'color', __( 'Text', 'tour-booking' ), '' ),
					'color_primary'    => array( 'color', __( 'Booking button / accent', 'tour-booking' ), '' ),
					'color_border'     => array( 'color', __( 'Borders', 'tour-booking' ), '' ),
					'radius'           => array( 'int', __( 'Corner radius (px)', 'tour-booking' ), '' ),
					'font_family'      => array( 'text', __( 'Font family', 'tour-booking' ), __( 'Leave empty to inherit the theme font.', 'tour-booking' ) ),
					'load_google_font' => array( 'checkbox', __( 'Load the font from Google Fonts', 'tour-booking' ), '' ),
					'archive_image_id' => array( 'image', __( 'Tour archive hero image', 'tour-booking' ), __( 'Destinations and tour types can have their own image.', 'tour-booking' ) ),
				),
			),
			'emails'  => array(
				'title'  => __( 'Emails', 'tour-booking' ),
				'fields' => array(
					'emails_enabled'  => array( 'checkbox', __( 'Send booking emails', 'tour-booking' ), __( 'Confirmation, awaiting payment, request received, cancellation. WooCommerce order emails are sent as usual.', 'tour-booking' ) ),
					'admin_email'     => array( 'text', __( 'Staff notification email', 'tour-booking' ), __( 'Defaults to the site admin email. Separate several with commas.', 'tour-booking' ) ),
					'email_from_name' => array( 'text', __( '"From" name', 'tour-booking' ), '' ),
					'email_footer'    => array( 'textarea', __( 'Email footer', 'tour-booking' ), __( 'Company address, hotline, etc.', 'tour-booking' ) ),
				),
			),
			'updates' => array(
				'title'  => __( 'Updates & data', 'tour-booking' ),
				'fields' => array(
					'github_repo' => array( 'text', __( 'GitHub repository', 'tour-booking' ), __( 'owner/repo – updates are installed from its latest release. For a private repository add define( \'TBK_GITHUB_TOKEN\', \'...\' ); to wp-config.php.', 'tour-booking' ) ),
					'delete_data' => array( 'checkbox', __( 'Delete all booking data when the plugin is deleted', 'tour-booking' ), '' ),
				),
			),
		);
	}

	/**
	 * Sanitize.
	 *
	 * @param array $input Input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$out   = array();
		$input = (array) $input;
		foreach ( self::fields() as $section ) {
			foreach ( $section['fields'] as $key => $f ) {
				$v = isset( $input[ $key ] ) ? $input[ $key ] : '';
				switch ( $f[0] ) {
					case 'int':
					case 'image':
						$out[ $key ] = '' === $v ? '' : absint( $v );
						break;
					case 'checkbox':
						$out[ $key ] = 'yes' === $v ? 'yes' : 'no';
						break;
					case 'color':
						$out[ $key ] = sanitize_hex_color( $v ) ? sanitize_hex_color( $v ) : '';
						break;
					case 'select':
						$out[ $key ] = array_key_exists( $v, $f[3] ) ? $v : '';
						break;
					case 'textarea':
						$out[ $key ] = wp_kses_post( $v );
						break;
					default:
						$out[ $key ] = sanitize_text_field( $v );
				}
			}
		}
		if ( $out['hotels_page_slug'] ) {
			$out['hotels_page_slug'] = sanitize_title( $out['hotels_page_slug'] );
		}
		if ( $out['tours_page_slug'] ) {
			$out['tours_page_slug'] = sanitize_title( $out['tours_page_slug'] );
		}
		if ( $out['admin_email'] ) {
			$emails             = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', $out['admin_email'] ) ) ), 'is_email' );
			$out['admin_email'] = implode( ',', $emails );
		}
		return $out;
	}

	/**
	 * After save: refresh rewrites and update cache.
	 *
	 * @param array $old Old.
	 * @param array $new New.
	 */
	public static function after_save( $old, $new ) {
		$old = (array) $old;
		$slug_keys = array( 'tours_page_slug', 'hotels_page_slug', 'hotels_enabled' );
		$changed   = false;
		foreach ( $slug_keys as $k ) {
			if ( ( isset( $old[ $k ] ) ? $old[ $k ] : '' ) !== ( isset( $new[ $k ] ) ? $new[ $k ] : '' ) ) {
				$changed = true;
			}
		}
		if ( $changed ) {
			update_option( 'tbk_flush_rewrite', 1 );
		}
		if ( ( isset( $old['github_repo'] ) ? $old['github_repo'] : '' ) !== ( isset( $new['github_repo'] ) ? $new['github_repo'] : '' ) ) {
			TBK_Updater::clear_cache();
			delete_site_transient( 'update_plugins' );
		}
	}

	/**
	 * Render page.
	 */
	public static function render() {
		if ( get_option( 'tbk_flush_rewrite' ) ) {
			flush_rewrite_rules();
			delete_option( 'tbk_flush_rewrite' );
		}
		$values = wp_parse_args( (array) get_option( 'tbk_settings', array() ), tbk_default_settings() );
		?>
		<div class="wrap tbk-admin-wrap tbk-settings">
			<h1><?php esc_html_e( 'Tour Booking settings', 'tour-booking' ); ?></h1>
			<form method="post" action="options.php">
				<?php settings_fields( 'tbk_settings_group' ); ?>
				<?php foreach ( self::fields() as $sid => $section ) : ?>
					<h2 class="title"><?php echo esc_html( $section['title'] ); ?></h2>
					<table class="form-table" role="presentation">
						<?php foreach ( $section['fields'] as $key => $f ) : ?>
							<?php
							$name = 'tbk_settings[' . $key . ']';
							$id   = 'tbk_set_' . $key;
							$val  = isset( $values[ $key ] ) ? $values[ $key ] : '';
							?>
							<tr>
								<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $f[1] ); ?></label></th>
								<td>
									<?php
									switch ( $f[0] ) {
										case 'int':
											printf( '<input type="number" min="0" id="%s" name="%s" value="%s" class="small-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( $val ) );
											break;
										case 'checkbox':
											printf( '<input type="hidden" name="%2$s" value="no"><label><input type="checkbox" id="%1$s" name="%2$s" value="yes"%3$s> %4$s</label>', esc_attr( $id ), esc_attr( $name ), checked( $val, 'yes', false ), esc_html__( 'Enabled', 'tour-booking' ) );
											break;
										case 'color':
											printf( '<input type="color" id="%s" name="%s" value="%s"> <code>%s</code>', esc_attr( $id ), esc_attr( $name ), esc_attr( $val ), esc_html( $val ) );
											break;
										case 'select':
											printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
											foreach ( $f[3] as $ok => $ol ) {
												printf( '<option value="%s"%s>%s</option>', esc_attr( $ok ), selected( (string) $val, (string) $ok, false ), esc_html( $ol ) );
											}
											echo '</select>';
											break;
										case 'textarea':
											printf( '<textarea id="%s" name="%s" rows="4" class="large-text">%s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $val ) );
											break;
										case 'image':
											printf(
												'<div class="tbk-term-image"><input type="hidden" id="%s" name="%s" value="%s"><span class="tbk-term-image__preview">%s</span> <button type="button" class="button tbk-term-image__pick">%s</button> <button type="button" class="button-link tbk-term-image__remove">%s</button></div>',
												esc_attr( $id ),
												esc_attr( $name ),
												esc_attr( $val ),
												$val ? wp_get_attachment_image( (int) $val, 'thumbnail' ) : '',
												esc_html__( 'Choose image', 'tour-booking' ),
												esc_html__( 'Remove', 'tour-booking' )
											);
											break;
										default:
											printf( '<input type="text" id="%s" name="%s" value="%s" class="regular-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( $val ) );
									}
									if ( $f[2] ) {
										echo '<p class="description">' . esc_html( $f[2] ) . '</p>';
									}
									?>
								</td>
							</tr>
						<?php endforeach; ?>
						<?php if ( 'updates' === $sid ) : ?>
							<tr>
								<th scope="row"><?php esc_html_e( 'Version', 'tour-booking' ); ?></th>
								<td>
									<?php echo esc_html( TBK_VERSION ); ?> ·
									<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'plugins.php?tbk_check_update=1' ), 'tbk_check_update' ) ); ?>"><?php esc_html_e( 'Check for updates now', 'tour-booking' ); ?></a>
								</td>
							</tr>
						<?php endif; ?>
					</table>
				<?php endforeach; ?>
				<h2 class="title"><?php esc_html_e( 'Shortcodes', 'tour-booking' ); ?></h2>
				<table class="widefat striped tbk-shortcodes">
					<tbody>
						<tr><td><code>[tbk_search]</code></td><td><?php esc_html_e( 'Search bar: destination, date, guests.', 'tour-booking' ); ?></td></tr>
						<tr><td><code>[tbk_tours per_page="9" columns="3" destination="" filters="yes"]</code></td><td><?php esc_html_e( 'Tour grid with filters.', 'tour-booking' ); ?></td></tr>
						<tr><td><code>[tbk_booking_form id=""]</code></td><td><?php esc_html_e( 'Booking card (empty id = current tour).', 'tour-booking' ); ?></td></tr>
						<tr><td><code>[tbk_departures id="" limit="12"]</code></td><td><?php esc_html_e( 'Upcoming departures table.', 'tour-booking' ); ?></td></tr>
						<tr><td><code>[tbk_private_request id=""]</code></td><td><?php esc_html_e( 'Private / group tour request form.', 'tour-booking' ); ?></td></tr>
						<tr><td><code>[tbk_tour_layout]</code></td><td><?php esc_html_e( 'Full tour page layout.', 'tour-booking' ); ?></td></tr>
						<tr><td><code>[tbk_tour_gallery] [tbk_tour_facts] [tbk_tour_highlights] [tbk_tour_itinerary] [tbk_tour_includes] [tbk_tour_pickups] [tbk_tour_policy] [tbk_tour_faq] [tbk_price_from]</code></td><td><?php esc_html_e( 'Individual tour sections.', 'tour-booking' ); ?></td></tr>
						<tr><td><code>[tbk_hotel_search]</code></td><td><?php esc_html_e( 'Hotel search bar: destination, check-in, check-out, guests.', 'tour-booking' ); ?></td></tr>
						<tr><td><code>[tbk_hotels per_page="9" columns="3" destination=""]</code></td><td><?php esc_html_e( 'Hotel grid.', 'tour-booking' ); ?></td></tr>
						<tr><td><code>[tbk_hotel_booking_form id=""]</code> <code>[tbk_hotel_rooms id=""]</code> <code>[tbk_hotel_layout id=""]</code></td><td><?php esc_html_e( 'Room booking card, room list, full hotel layout (empty id = current hotel).', 'tour-booking' ); ?></td></tr>
						<tr><td><code>[tbk_manage_booking]</code></td><td><?php esc_html_e( 'Customer booking page (status + passenger details).', 'tour-booking' ); ?></td></tr>
					</tbody>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
