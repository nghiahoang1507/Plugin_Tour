<?php
/**
 * Built-in tour fields (work without ACF).
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tour meta boxes.
 */
class TBK_Tour_Meta {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_boxes' ) );
		add_action( 'save_post_' . TBK_Post_Types::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
	}

	/**
	 * Field schema grouped by tab.
	 *
	 * @return array
	 */
	public static function schema() {
		$schema = array(
			'general'   => array(
				'label'  => __( 'Overview', 'tour-booking' ),
				'fields' => array(
					'tour_code'       => array( 'type' => 'text', 'label' => __( 'Tour code', 'tour-booking' ) ),
					'duration_days'   => array( 'type' => 'int', 'label' => __( 'Days', 'tour-booking' ) ),
					'duration_nights' => array( 'type' => 'int', 'label' => __( 'Nights', 'tour-booking' ) ),
					'duration_text'   => array( 'type' => 'text', 'label' => __( 'Custom duration label', 'tour-booking' ), 'desc' => __( 'Optional, e.g. "Half day". Overrides days/nights.', 'tour-booking' ) ),
					'booking_mode'    => array(
						'type'    => 'select',
						'label'   => __( 'Booking mode', 'tour-booking' ),
						'options' => array(
							'scheduled' => __( 'Scheduled departures', 'tour-booking' ),
							'private'   => __( 'Private / group tour on request', 'tour-booking' ),
							'both'      => __( 'Both', 'tour-booking' ),
						),
						'default' => 'scheduled',
					),
					'gallery'         => array( 'type' => 'gallery', 'label' => __( 'Gallery', 'tour-booking' ), 'desc' => __( 'The first image is shown large. The featured image is used if the gallery is empty.', 'tour-booking' ) ),
					'highlights'      => array( 'type' => 'lines', 'label' => __( 'Highlights', 'tour-booking' ), 'desc' => __( 'One per line.', 'tour-booking' ) ),
				),
			),
			'pricing'   => array(
				'label'  => __( 'Prices & guests', 'tour-booking' ),
				'fields' => array(
					'price_adult'      => array( 'type' => 'amount', 'label' => __( 'Adult price', 'tour-booking' ) ),
					'price_child'      => array( 'type' => 'amount', 'label' => __( 'Child price', 'tour-booking' ) ),
					'price_infant'     => array( 'type' => 'amount', 'label' => __( 'Infant price', 'tour-booking' ) ),
					'compare_price'    => array( 'type' => 'amount', 'label' => __( 'Compare-at price (crossed out)', 'tour-booking' ) ),
					'adult_label'      => array( 'type' => 'text', 'label' => __( 'Adult label', 'tour-booking' ), 'placeholder' => __( 'Adult (12+)', 'tour-booking' ) ),
					'child_label'      => array( 'type' => 'text', 'label' => __( 'Child label', 'tour-booking' ), 'placeholder' => __( 'Child (5–11)', 'tour-booking' ) ),
					'infant_label'     => array( 'type' => 'text', 'label' => __( 'Infant label', 'tour-booking' ), 'placeholder' => __( 'Infant (under 5)', 'tour-booking' ) ),
					'child_seat'       => array( 'type' => 'checkbox', 'label' => __( 'Children occupy a seat', 'tour-booking' ), 'default' => 'yes' ),
					'infant_seat'      => array( 'type' => 'checkbox', 'label' => __( 'Infants occupy a seat', 'tour-booking' ), 'default' => 'no' ),
					'min_guests'       => array( 'type' => 'int', 'label' => __( 'Minimum guests per booking', 'tour-booking' ), 'default' => 1 ),
					'max_guests'       => array( 'type' => 'int', 'label' => __( 'Maximum guests per booking', 'tour-booking' ), 'desc' => __( '0 = limited only by seats left.', 'tour-booking' ) ),
					'default_capacity' => array( 'type' => 'int', 'label' => __( 'Default seats per departure', 'tour-booking' ) ),
					'cutoff_hours'     => array( 'type' => 'int', 'label' => __( 'Stop booking (hours before departure)', 'tour-booking' ) ),
				),
			),
			'itinerary' => array(
				'label'  => __( 'Itinerary', 'tour-booking' ),
				'fields' => array(
					'itinerary' => array(
						'type'   => 'repeater',
						'label'  => __( 'Day by day', 'tour-booking' ),
						'add'    => __( 'Add day', 'tour-booking' ),
						'fields' => array(
							'title'   => array( 'type' => 'text', 'label' => __( 'Title', 'tour-booking' ), 'placeholder' => __( 'Day 1: Ho Chi Minh City – Da Lat', 'tour-booking' ) ),
							'content' => array( 'type' => 'html', 'label' => __( 'Details', 'tour-booking' ) ),
						),
					),
				),
			),
			'services'  => array(
				'label'  => __( 'Services', 'tour-booking' ),
				'fields' => array(
					'includes'       => array( 'type' => 'lines', 'label' => __( 'Included', 'tour-booking' ), 'desc' => __( 'One per line.', 'tour-booking' ) ),
					'excludes'       => array( 'type' => 'lines', 'label' => __( 'Not included', 'tour-booking' ), 'desc' => __( 'One per line.', 'tour-booking' ) ),
					'surcharge_info' => array( 'type' => 'lines', 'label' => __( 'Surcharges (information)', 'tour-booking' ), 'desc' => __( 'One per line, e.g. "Single room: 500,000".', 'tour-booking' ) ),
				),
			),
			'options'   => array(
				'label'  => __( 'Pickup & add-ons', 'tour-booking' ),
				'fields' => array(
					'pickup_points' => array(
						'type'   => 'repeater',
						'label'  => __( 'Pickup points', 'tour-booking' ),
						'add'    => __( 'Add pickup point', 'tour-booking' ),
						'fields' => array(
							'name'  => array( 'type' => 'text', 'label' => __( 'Place', 'tour-booking' ) ),
							'time'  => array( 'type' => 'text', 'label' => __( 'Time', 'tour-booking' ), 'placeholder' => '05:30' ),
							'price' => array( 'type' => 'amount', 'label' => __( 'Surcharge / guest', 'tour-booking' ) ),
						),
					),
					'extras'        => array(
						'type'   => 'repeater',
						'label'  => __( 'Add-on services', 'tour-booking' ),
						'add'    => __( 'Add service', 'tour-booking' ),
						'fields' => array(
							'id'    => array( 'type' => 'hidden' ),
							'name'  => array( 'type' => 'text', 'label' => __( 'Service', 'tour-booking' ), 'placeholder' => __( 'Single room', 'tour-booking' ) ),
							'price' => array( 'type' => 'amount', 'label' => __( 'Price', 'tour-booking' ) ),
							'unit'  => array(
								'type'    => 'select',
								'label'   => __( 'Charged', 'tour-booking' ),
								'options' => array(
									'booking' => __( 'Per booking (quantity)', 'tour-booking' ),
									'person'  => __( 'Per guest', 'tour-booking' ),
								),
							),
						),
					),
				),
			),
			'policy'    => array(
				'label'  => __( 'Policies & FAQ', 'tour-booking' ),
				'fields' => array(
					'meeting_info'        => array( 'type' => 'html', 'label' => __( 'Meeting / check-in information', 'tour-booking' ), 'desc' => __( 'Shown on the confirmation page and emails.', 'tour-booking' ) ),
					'cancellation_policy' => array( 'type' => 'html', 'label' => __( 'Cancellation policy', 'tour-booking' ) ),
					'faq'                 => array(
						'type'   => 'repeater',
						'label'  => __( 'FAQ', 'tour-booking' ),
						'add'    => __( 'Add question', 'tour-booking' ),
						'fields' => array(
							'q' => array( 'type' => 'text', 'label' => __( 'Question', 'tour-booking' ) ),
							'a' => array( 'type' => 'html', 'label' => __( 'Answer', 'tour-booking' ) ),
						),
					),
				),
			),
			'payment'   => array(
				'label'  => __( 'Payment', 'tour-booking' ),
				'fields' => array(
					'deposit_type'       => array(
						'type'    => 'select',
						'label'   => __( 'Deposit', 'tour-booking' ),
						'options' => array(
							'none'    => __( 'No deposit – full payment', 'tour-booking' ),
							'percent' => __( 'Percentage of total', 'tour-booking' ),
							'fixed'   => __( 'Fixed amount per guest', 'tour-booking' ),
						),
						'default' => 'none',
					),
					'deposit_value'      => array( 'type' => 'amount', 'label' => __( 'Deposit value', 'tour-booking' ) ),
					'deposit_only'       => array( 'type' => 'checkbox', 'label' => __( 'Deposit is required (hide "pay in full")', 'tour-booking' ), 'default' => 'no' ),
					'collect_passengers' => array(
						'type'    => 'select',
						'label'   => __( 'Passenger details', 'tour-booking' ),
						'options' => array(
							'inherit'  => __( 'Use global setting', 'tour-booking' ),
							'none'     => __( 'Not needed', 'tour-booking' ),
							'optional' => __( 'Collect after booking (optional)', 'tour-booking' ),
							'required' => __( 'Collect after booking (required)', 'tour-booking' ),
						),
						'default' => 'inherit',
					),
				),
			),
		);
		if ( TBK_Hotels::enabled() ) {
			$schema['hotel'] = array(
				'label'  => __( 'Hotel rooms', 'tour-booking' ),
				'fields' => array(
					'hotel_mode'           => array(
						'type'    => 'select',
						'label'   => __( 'Room booking with this tour', 'tour-booking' ),
						'options' => array(
							'none'     => __( 'Off', 'tour-booking' ),
							'optional' => __( 'Optional – guests may add rooms', 'tour-booking' ),
							'required' => __( 'Required – guests must choose rooms', 'tour-booking' ),
						),
						'default' => 'none',
						'desc'    => __( 'Use "Optional" when accommodation is not in the tour price, or to sell room upgrades.', 'tour-booking' ),
					),
					'hotel_ids'            => array( 'type' => 'hotels', 'label' => __( 'Hotels offered', 'tour-booking' ) ),
					'hotel_checkin_offset' => array( 'type' => 'int', 'label' => __( 'Check-in day (days after departure)', 'tour-booking' ), 'desc' => __( '0 = the departure day.', 'tour-booking' ) ),
					'hotel_nights'         => array( 'type' => 'int', 'label' => __( 'Nights', 'tour-booking' ), 'desc' => __( 'Empty = number of nights of the tour.', 'tour-booking' ) ),
				),
			);
		}
		return apply_filters( 'tbk_tour_meta_schema', $schema );
	}

	/**
	 * Register boxes.
	 */
	public static function add_boxes() {
		add_meta_box( 'tbk_tour_details', __( 'Tour details', 'tour-booking' ), array( __CLASS__, 'render' ), TBK_Post_Types::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'tbk_tour_departures', __( 'Departure schedule', 'tour-booking' ), array( __CLASS__, 'render_departures' ), TBK_Post_Types::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * Render details box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render( $post ) {
		wp_nonce_field( 'tbk_save_tour', 'tbk_tour_nonce' );
		self::render_tabs( $post, self::schema() );
	}

	/**
	 * Render a tabbed field schema (shared by tours and hotels).
	 *
	 * @param WP_Post $post   Post.
	 * @param array   $schema Schema.
	 */
	public static function render_tabs( $post, $schema ) {
		echo '<div class="tbk-metabox"><nav class="tbk-tabs">';
		$first = true;
		foreach ( $schema as $tab => $cfg ) {
			printf( '<a href="#tbk-tab-%1$s" class="%2$s">%3$s</a>', esc_attr( $tab ), $first ? 'is-active' : '', esc_html( $cfg['label'] ) );
			$first = false;
		}
		echo '</nav>';
		$first = true;
		foreach ( $schema as $tab => $cfg ) {
			printf( '<div class="tbk-tab-panel%s" id="tbk-tab-%s">', $first ? ' is-active' : '', esc_attr( $tab ) );
			$first = false;
			foreach ( $cfg['fields'] as $key => $field ) {
				$value = get_post_meta( $post->ID, '_tbk_' . $key, true );
				if ( '' === $value && isset( $field['default'] ) && ! metadata_exists( 'post', $post->ID, '_tbk_' . $key ) ) {
					$value = $field['default'];
				}
				self::render_field( $key, $field, $value );
			}
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * Render one field.
	 *
	 * @param string $key   Key.
	 * @param array  $field Config.
	 * @param mixed  $value Value.
	 */
	public static function render_field( $key, $field, $value ) {
		$name = 'tbk[' . $key . ']';
		$id   = 'tbk_' . $key;
		echo '<div class="tbk-field tbk-field--' . esc_attr( $field['type'] ) . '">';
		if ( 'checkbox' !== $field['type'] ) {
			printf( '<label for="%s">%s</label>', esc_attr( $id ), esc_html( $field['label'] ) );
		}
		$ph = isset( $field['placeholder'] ) ? $field['placeholder'] : '';
		switch ( $field['type'] ) {
			case 'int':
				printf( '<input type="number" min="0" step="1" id="%s" name="%s" value="%s" class="small-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
				break;
			case 'amount':
				printf( '<input type="text" inputmode="decimal" id="%s" name="%s" value="%s" class="regular-text tbk-amount">', esc_attr( $id ), esc_attr( $name ), esc_attr( '' === $value ? '' : (float) $value ) );
				break;
			case 'select':
				printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $field['options'] as $ok => $ol ) {
					printf( '<option value="%s"%s>%s</option>', esc_attr( $ok ), selected( $value, $ok, false ), esc_html( $ol ) );
				}
				echo '</select>';
				break;
			case 'checkbox':
				printf( '<label><input type="checkbox" id="%s" name="%s" value="yes"%s> %s</label>', esc_attr( $id ), esc_attr( $name ), checked( $value, 'yes', false ), esc_html( $field['label'] ) );
				break;
			case 'lines':
				printf( '<textarea id="%s" name="%s" rows="5" class="large-text">%s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( is_array( $value ) ? implode( "\n", $value ) : $value ) );
				break;
			case 'html':
				printf( '<textarea id="%s" name="%s" rows="5" class="large-text">%s</textarea>', esc_attr( $id ), esc_attr( $name ), esc_textarea( $value ) );
				break;
			case 'gallery':
				$ids = array_filter( array_map( 'absint', explode( ',', (string) $value ) ) );
				printf( '<input type="hidden" id="%s" name="%s" value="%s" class="tbk-gallery-input">', esc_attr( $id ), esc_attr( $name ), esc_attr( implode( ',', $ids ) ) );
				echo '<ul class="tbk-gallery-preview">';
				foreach ( $ids as $aid ) {
					echo '<li data-id="' . esc_attr( $aid ) . '">' . wp_get_attachment_image( $aid, 'thumbnail' ) . '<button type="button" class="tbk-gallery-remove" aria-label="' . esc_attr__( 'Remove', 'tour-booking' ) . '">×</button></li>';
				}
				echo '</ul><button type="button" class="button tbk-gallery-add">' . esc_html__( 'Add images', 'tour-booking' ) . '</button>';
				break;
			case 'repeater':
				self::render_repeater( $key, $field, is_array( $value ) ? $value : array() );
				break;
			case 'hotels':
				$chosen = array_filter( array_map( 'absint', explode( ',', (string) $value ) ) );
				$hotels = get_posts(
					array(
						'post_type'      => TBK_Hotels::POST_TYPE,
						'post_status'    => array( 'publish', 'draft' ),
						'posts_per_page' => 300,
						'orderby'        => 'title',
						'order'          => 'ASC',
					)
				);
				printf( '<input type="hidden" name="%s" value="">', esc_attr( $name . '[]' ) );
				if ( ! $hotels ) {
					echo '<p class="description">' . esc_html__( 'No hotels yet. Add hotels under Tours → Hotels.', 'tour-booking' ) . '</p>';
				}
				echo '<div class="tbk-checklist-admin">';
				foreach ( $hotels as $h ) {
					printf( '<label><input type="checkbox" name="%s" value="%d"%s> %s</label>', esc_attr( $name . '[]' ), (int) $h->ID, checked( in_array( (int) $h->ID, $chosen, true ), true, false ), esc_html( $h->post_title ) );
				}
				echo '</div>';
				break;
			case 'stars':
				printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $name ) );
				for ( $i = 0; $i <= 5; $i++ ) {
					printf( '<option value="%1$d"%2$s>%3$s</option>', $i, selected( (int) $value, $i, false ), $i ? esc_html( str_repeat( '★', $i ) ) : '—' );
				}
				echo '</select>';
				break;
			default:
				printf( '<input type="text" id="%s" name="%s" value="%s" placeholder="%s" class="regular-text">', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ), esc_attr( $ph ) );
		}
		if ( ! empty( $field['desc'] ) ) {
			echo '<p class="description">' . esc_html( $field['desc'] ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * Render a repeater.
	 *
	 * @param string $key   Key.
	 * @param array  $field Config.
	 * @param array  $rows  Rows.
	 */
	protected static function render_repeater( $key, $field, $rows ) {
		echo '<div class="tbk-repeater" data-key="' . esc_attr( $key ) . '"><div class="tbk-repeater-rows">';
		foreach ( array_values( $rows ) as $i => $row ) {
			self::render_repeater_row( $key, $field['fields'], $i, $row );
		}
		echo '</div>';
		echo '<script type="text/html" class="tbk-repeater-template">';
		self::render_repeater_row( $key, $field['fields'], '__INDEX__', array() );
		echo '</script>';
		echo '<button type="button" class="button tbk-repeater-add">+ ' . esc_html( $field['add'] ) . '</button></div>';
	}

	/**
	 * Render a repeater row.
	 *
	 * @param string     $key    Key.
	 * @param array      $fields Sub fields.
	 * @param int|string $i      Index.
	 * @param array      $row    Values.
	 */
	protected static function render_repeater_row( $key, $fields, $i, $row ) {
		echo '<div class="tbk-repeater-row"><span class="tbk-repeater-handle dashicons dashicons-menu" title="' . esc_attr__( 'Drag to reorder', 'tour-booking' ) . '"></span><div class="tbk-repeater-fields">';
		foreach ( $fields as $sub => $cfg ) {
			$name  = sprintf( 'tbk[%s][%s][%s]', $key, $i, $sub );
			$value = isset( $row[ $sub ] ) ? $row[ $sub ] : '';
			$ph    = isset( $cfg['placeholder'] ) ? $cfg['placeholder'] : '';
			if ( 'hidden' === $cfg['type'] ) {
				printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $name ), esc_attr( $value ) );
				continue;
			}
			echo '<label class="tbk-sub tbk-sub--' . esc_attr( $cfg['type'] ) . '"><span>' . esc_html( $cfg['label'] ) . '</span>';
			if ( 'html' === $cfg['type'] ) {
				printf( '<textarea name="%s" rows="4">%s</textarea>', esc_attr( $name ), esc_textarea( $value ) );
			} elseif ( 'select' === $cfg['type'] ) {
				printf( '<select name="%s">', esc_attr( $name ) );
				foreach ( $cfg['options'] as $ok => $ol ) {
					printf( '<option value="%s"%s>%s</option>', esc_attr( $ok ), selected( $value, $ok, false ), esc_html( $ol ) );
				}
				echo '</select>';
			} else {
				printf( '<input type="text" name="%s" value="%s" placeholder="%s">', esc_attr( $name ), esc_attr( $value ), esc_attr( $ph ) );
			}
			echo '</label>';
		}
		echo '</div><button type="button" class="button-link tbk-repeater-remove" aria-label="' . esc_attr__( 'Remove', 'tour-booking' ) . '"><span class="dashicons dashicons-trash"></span></button></div>';
	}

	/**
	 * Departures box container (rendered by admin JS).
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_departures( $post ) {
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>' . esc_html__( 'Save the tour as a draft first, then add departures.', 'tour-booking' ) . '</p>';
			return;
		}
		include TBK_PATH . 'includes/admin/views/departures-box.php';
	}

	/**
	 * Save.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['tbk_tour_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tbk_tour_nonce'] ), 'tbk_save_tour' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field below.
		$input = isset( $_POST['tbk'] ) ? wp_unslash( (array) $_POST['tbk'] ) : array();

		self::save_schema( $post_id, self::schema(), $input );
		TBK_Departures::refresh_tour_cache( $post_id );
	}

	/**
	 * Save posted values for a schema.
	 *
	 * @param int   $post_id Post.
	 * @param array $schema  Schema.
	 * @param array $input   Posted values.
	 */
	public static function save_schema( $post_id, $schema, $input ) {
		foreach ( $schema as $tab ) {
			foreach ( $tab['fields'] as $key => $field ) {
				$raw   = isset( $input[ $key ] ) ? $input[ $key ] : null;
				$value = self::sanitize_field( $field, $raw );
				if ( 'repeater' === $field['type'] && 'extras' === $key ) {
					foreach ( $value as &$extra ) {
						if ( empty( $extra['id'] ) ) {
							$extra['id'] = 'x' . strtolower( wp_generate_password( 6, false ) );
						}
					}
					unset( $extra );
				}
				update_post_meta( $post_id, '_tbk_' . $key, $value );
			}
		}
	}

	/**
	 * Sanitize a field value.
	 *
	 * @param array $field Config.
	 * @param mixed $raw   Raw.
	 * @return mixed
	 */
	public static function sanitize_field( $field, $raw ) {
		switch ( $field['type'] ) {
			case 'int':
				return '' === $raw || null === $raw ? '' : absint( $raw );
			case 'amount':
				return '' === $raw || null === $raw ? '' : tbk_sanitize_amount( $raw );
			case 'checkbox':
				return 'yes' === $raw ? 'yes' : 'no';
			case 'select':
				$raw = (string) $raw;
				return array_key_exists( $raw, $field['options'] ) ? $raw : ( isset( $field['default'] ) ? $field['default'] : '' );
			case 'lines':
				return implode( "\n", array_map( 'sanitize_text_field', tbk_lines( (string) $raw ) ) );
			case 'html':
				return wp_kses_post( (string) $raw );
			case 'gallery':
				return implode( ',', array_filter( array_map( 'absint', explode( ',', (string) $raw ) ) ) );
			case 'hotels':
				return implode( ',', array_filter( array_map( 'absint', (array) $raw ) ) );
			case 'stars':
				return min( 5, absint( $raw ) );
			case 'repeater':
				$rows = array();
				foreach ( (array) $raw as $row ) {
					if ( ! is_array( $row ) ) {
						continue;
					}
					$clean = array();
					$empty = true;
					foreach ( $field['fields'] as $sub => $cfg ) {
						$v = isset( $row[ $sub ] ) ? $row[ $sub ] : '';
						if ( 'hidden' === $cfg['type'] ) {
							$v = sanitize_key( $v );
						} else {
							$v = self::sanitize_field( $cfg, $v );
							if ( '' !== $v && 'select' !== $cfg['type'] ) {
								$empty = false;
							}
						}
						$clean[ $sub ] = $v;
					}
					if ( ! $empty ) {
						$rows[] = $clean;
					}
				}
				return $rows;
			default:
				return sanitize_text_field( (string) $raw );
		}
	}

	/**
	 * Collect all tour data for templates / JS.
	 *
	 * @param int $tour_id Tour.
	 * @return array
	 */
	public static function get_tour( $tour_id ) {
		$gallery = array_filter( array_map( 'absint', explode( ',', (string) tbk_get_tour_meta( $tour_id, 'gallery' ) ) ) );
		if ( ! $gallery && has_post_thumbnail( $tour_id ) ) {
			$gallery = array( get_post_thumbnail_id( $tour_id ) );
		}
		$data = array(
			'id'                  => $tour_id,
			'title'               => get_the_title( $tour_id ),
			'url'                 => get_permalink( $tour_id ),
			'code'                => tbk_get_tour_meta( $tour_id, 'tour_code' ),
			'duration'            => tbk_duration_label( $tour_id ),
			'destination'         => tbk_term_list( $tour_id, 'tbk_destination' ),
			'tour_type'           => tbk_term_list( $tour_id, 'tbk_tour_type' ),
			'departure_point'     => tbk_term_list( $tour_id, 'tbk_departure_point' ),
			'booking_mode'        => tbk_get_tour_meta( $tour_id, 'booking_mode', 'scheduled' ),
			'gallery'             => array_values( $gallery ),
			'highlights'          => tbk_lines( tbk_get_tour_meta( $tour_id, 'highlights' ) ),
			'itinerary'           => (array) tbk_get_tour_meta( $tour_id, 'itinerary', array() ),
			'includes'            => tbk_lines( tbk_get_tour_meta( $tour_id, 'includes' ) ),
			'excludes'            => tbk_lines( tbk_get_tour_meta( $tour_id, 'excludes' ) ),
			'surcharge_info'      => tbk_lines( tbk_get_tour_meta( $tour_id, 'surcharge_info' ) ),
			'pickup_points'       => (array) tbk_get_tour_meta( $tour_id, 'pickup_points', array() ),
			'extras'              => (array) tbk_get_tour_meta( $tour_id, 'extras', array() ),
			'meeting_info'        => tbk_get_tour_meta( $tour_id, 'meeting_info' ),
			'cancellation_policy' => tbk_get_tour_meta( $tour_id, 'cancellation_policy' ),
			'faq'                 => (array) tbk_get_tour_meta( $tour_id, 'faq', array() ),
			'price_from'          => get_post_meta( $tour_id, '_tbk_price_from', true ),
			'compare_price'       => tbk_get_tour_meta( $tour_id, 'compare_price' ),
			'next_departure'      => get_post_meta( $tour_id, '_tbk_next_departure', true ),
			'guest_types'         => tbk_guest_types( $tour_id ),
		);
		return apply_filters( 'tbk_tour_data', $data, $tour_id );
	}
}
