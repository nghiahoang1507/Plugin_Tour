<?php
/**
 * AJAX endpoints (front end + admin).
 *
 * admin-ajax.php is used rather than REST so the WooCommerce cart/session is available.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Ajax.
 */
class TBK_Ajax {

	/**
	 * Hooks.
	 */
	public static function init() {
		$public = array( 'departures', 'quote', 'book', 'request', 'save_passengers', 'hotel_rooms', 'hotel_quote', 'hotel_book' );
		foreach ( $public as $action ) {
			add_action( 'wp_ajax_tbk_' . $action, array( __CLASS__, $action ) );
			add_action( 'wp_ajax_nopriv_tbk_' . $action, array( __CLASS__, $action ) );
		}
		$admin = array( 'admin_departures', 'admin_departure_save', 'admin_departure_delete', 'admin_departures_generate', 'admin_departures_bulk', 'admin_rooms', 'admin_room_save', 'admin_room_delete', 'admin_rates_set', 'admin_availability' );
		foreach ( $admin as $action ) {
			add_action( 'wp_ajax_tbk_' . $action, array( __CLASS__, $action ) );
		}
	}

	/**
	 * Capability for staff actions.
	 *
	 * @return string
	 */
	public static function cap() {
		return apply_filters( 'tbk_manage_capability', 'edit_others_posts' );
	}

	/**
	 * Read a request var.
	 *
	 * @param string $key     Key.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	protected static function req( $key, $default = '' ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		return isset( $_REQUEST[ $key ] ) ? wp_unslash( $_REQUEST[ $key ] ) : $default;
	}

	/**
	 * Validate the tour.
	 *
	 * @return int
	 */
	protected static function tour_id() {
		$id = absint( self::req( 'tour_id' ) );
		if ( ! $id || TBK_Post_Types::POST_TYPE !== get_post_type( $id ) || ( 'publish' !== get_post_status( $id ) && ! current_user_can( 'edit_post', $id ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Tour not found.', 'tour-booking' ) ), 404 );
		}
		return $id;
	}

	/**
	 * Departures for a month / range.
	 */
	public static function departures() {
		$tour_id = self::tour_id();
		$month   = sanitize_text_field( self::req( 'month' ) );
		if ( preg_match( '/^\d{4}-\d{2}$/', $month ) ) {
			$from = $month . '-01';
			$to   = gmdate( 'Y-m-t', strtotime( $from ) );
		} else {
			$from = tbk_today();
			$to   = wp_date( 'Y-m-d', strtotime( '+12 months' ) );
		}
		if ( $from < tbk_today() ) {
			$from = tbk_today();
		}
		$deps = TBK_Departures::query(
			array(
				'tour_id' => $tour_id,
				'from'    => $from,
				'to'      => $to,
				'status'  => 'open',
				'limit'   => 400,
			)
		);
		wp_send_json_success(
			array(
				'departures' => array_map( array( 'TBK_Departures', 'to_public' ), $deps ),
			)
		);
	}

	/**
	 * Live price quote.
	 */
	public static function quote() {
		$tour_id = self::tour_id();
		$dep_id  = absint( self::req( 'departure_id' ) );
		$dep     = $dep_id ? TBK_Departures::get( $dep_id ) : null;
		if ( $dep && $dep->tour_id !== $tour_id ) {
			$dep = null;
		}
		$quote = TBK_Pricing::quote( $tour_id, $dep, self::guest_input() );
		wp_send_json_success( TBK_Pricing::to_public( $quote ) );
	}

	/**
	 * Guest/extras input from request.
	 *
	 * @return array
	 */
	protected static function guest_input() {
		return array(
			'adults'   => self::req( 'adults', 1 ),
			'children' => self::req( 'children', 0 ),
			'infants'  => self::req( 'infants', 0 ),
			'pickup'   => self::req( 'pickup', '' ),
			'extras'   => (array) self::req( 'extras', array() ),
			'pay_mode' => self::req( 'pay_mode', 'full' ),
			'rooms'    => (array) self::req( 'rooms', array() ),
			'beds'     => (array) self::req( 'beds', array() ),
		);
	}

	/**
	 * Customer fields from request (validated).
	 *
	 * @return array
	 */
	protected static function customer_input() {
		if ( '' !== (string) self::req( 'tbk_hp' ) ) {
			wp_send_json_error( array( 'message' => __( 'Spam detected.', 'tour-booking' ) ), 400 );
		}
		$c = array(
			'name'  => sanitize_text_field( self::req( 'name' ) ),
			'phone' => sanitize_text_field( self::req( 'phone' ) ),
			'email' => sanitize_email( self::req( 'email' ) ),
			'note'  => sanitize_textarea_field( self::req( 'note' ) ),
		);
		$errors = array();
		if ( mb_strlen( $c['name'] ) < 2 ) {
			$errors['name'] = __( 'Please enter your full name.', 'tour-booking' );
		}
		if ( ! preg_match( '/^[0-9+\s().-]{8,20}$/', $c['phone'] ) ) {
			$errors['phone'] = __( 'Please enter a valid phone number.', 'tour-booking' );
		}
		if ( ! is_email( $c['email'] ) ) {
			$errors['email'] = __( 'Please enter a valid email address.', 'tour-booking' );
		}
		$errors = apply_filters( 'tbk_validate_customer', $errors, $c );
		if ( $errors ) {
			wp_send_json_error(
				array(
					'message' => implode( ' ', $errors ),
					'fields'  => $errors,
				),
				422
			);
		}
		return $c;
	}

	/**
	 * Create a booking with a seat hold and send the customer to checkout.
	 */
	public static function book() {
		$tour_id = self::tour_id();
		$dep_id  = absint( self::req( 'departure_id' ) );
		if ( ! $dep_id ) {
			wp_send_json_error( array( 'message' => __( 'Please choose a departure date.', 'tour-booking' ) ), 422 );
		}
		$customer = self::customer_input();
		$session  = '';
		if ( tbk_is_wc_active() ) {
			if ( function_exists( 'wc_load_cart' ) && ! WC()->cart ) {
				wc_load_cart();
			}
			if ( WC()->session ) {
				if ( ! WC()->session->has_session() ) {
					WC()->session->set_customer_session_cookie( true );
				}
				$session = (string) WC()->session->get_customer_id();
			}
		}

		$booking_id = TBK_Bookings::create_held( $tour_id, $dep_id, self::guest_input(), $customer, array( 'session_key' => $session ) );
		if ( is_wp_error( $booking_id ) ) {
			wp_send_json_error( array( 'message' => $booking_id->get_error_message() ), 409 );
		}
		$booking = TBK_Bookings::get( $booking_id );

		if ( tbk_is_wc_active() ) {
			$res = TBK_WooCommerce::add_to_cart( $booking_id );
			if ( is_wp_error( $res ) ) {
				TBK_Bookings::set_status( $booking_id, 'cancelled' );
				wp_send_json_error( array( 'message' => $res->get_error_message() ), 500 );
			}
			$redirect = apply_filters( 'tbk_book_redirect', wc_get_checkout_url(), $booking );
		} else {
			// Without WooCommerce the booking waits for offline payment confirmed by staff.
			$hours = absint( tbk_get_option( 'offline_hold_hours' ) );
			TBK_Bookings::update( $booking_id, array( 'hold_expires' => $hours ? tbk_utc_now( $hours * HOUR_IN_SECONDS ) : null ) );
			TBK_Bookings::set_status( $booking_id, 'pending' );
			do_action( 'tbk_booking_awaiting_payment', TBK_Bookings::get( $booking_id ) );
			$redirect = apply_filters( 'tbk_book_redirect', tbk_manage_url( $booking ), $booking );
		}

		wp_send_json_success(
			array(
				'bookingCode' => $booking->booking_code,
				'redirect'    => $redirect,
			)
		);
	}

	/**
	 * Private / group tour request.
	 */
	public static function request() {
		$tour_id  = self::tour_id();
		$customer = self::customer_input();
		$date     = tbk_sanitize_date( self::req( 'date' ) );
		if ( ! $date || $date < tbk_today() ) {
			wp_send_json_error( array( 'message' => __( 'Please choose a valid travel date.', 'tour-booking' ) ), 422 );
		}
		$input = self::guest_input();
		if ( absint( $input['adults'] ) < 1 ) {
			wp_send_json_error( array( 'message' => __( 'At least one adult is required.', 'tour-booking' ) ), 422 );
		}
		$id = TBK_Bookings::create_request( $tour_id, $date, $input, $customer );
		if ( is_wp_error( $id ) ) {
			wp_send_json_error( array( 'message' => $id->get_error_message() ), 500 );
		}
		$booking = TBK_Bookings::get( $id );
		wp_send_json_success(
			array(
				'bookingCode' => $booking->booking_code,
				/* translators: %s: booking code */
				'message'     => sprintf( __( 'Thank you! Your request %s has been sent. We will contact you with a quote shortly.', 'tour-booking' ), $booking->booking_code ),
				'redirect'    => tbk_manage_url( $booking ),
			)
		);
	}

	/**
	 * Customer saves passenger details.
	 */
	public static function save_passengers() {
		$booking = TBK_Bookings::get_by_code( self::req( 'code' ) );
		if ( ! $booking || ! TBK_Bookings::verify_key( $booking, (string) self::req( 'key' ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Booking not found.', 'tour-booking' ) ), 403 );
		}
		if ( in_array( $booking->status, array( 'cancelled', 'expired', 'completed' ), true ) ) {
			wp_send_json_error( array( 'message' => __( 'This booking can no longer be edited.', 'tour-booking' ) ), 409 );
		}
		$rows = (array) self::req( 'passengers', array() );
		$rows = array_slice( $rows, 0, max( 1, $booking->adults + $booking->children + $booking->infants ) );
		TBK_Bookings::save_passengers( $booking->id, $rows );
		TBK_Bookings::add_log( $booking->id, __( 'Customer updated passenger details.', 'tour-booking' ) );
		wp_send_json_success( array( 'message' => __( 'Passenger details saved. Thank you!', 'tour-booking' ) ) );
	}

	/* ---------------------------------------------------------------------
	 * Admin
	 * ------------------------------------------------------------------- */

	/**
	 * Check admin permission + nonce.
	 */
	protected static function admin_guard() {
		check_ajax_referer( 'tbk_admin', 'nonce' );
		if ( ! current_user_can( self::cap() ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'tour-booking' ) ), 403 );
		}
	}

	/**
	 * Departures for the tour edit screen.
	 */
	public static function admin_departures() {
		self::admin_guard();
		$tour_id = absint( self::req( 'tour_id' ) );
		$scope   = sanitize_key( self::req( 'scope', 'upcoming' ) );
		$args    = array( 'tour_id' => $tour_id );
		if ( 'upcoming' === $scope ) {
			$args['from'] = tbk_today();
		} elseif ( 'past' === $scope ) {
			$args['to']    = wp_date( 'Y-m-d', strtotime( '-1 day' ) );
			$args['order'] = 'DESC';
			$args['limit'] = 200;
		}
		$rows = TBK_Departures::query( $args );
		$out  = array();
		foreach ( $rows as $r ) {
			$out[] = array(
				'id'           => $r->id,
				'date'         => $r->start_date,
				'dateLabel'    => tbk_format_date_long( $r->start_date ),
				'time'         => $r->start_time,
				'capacity'     => $r->capacity,
				'booked'       => $r->seats_booked,
				'held'         => $r->seats_held,
				'left'         => $r->seats_left,
				'price_adult'  => null === $r->price_adult ? '' : (float) $r->price_adult,
				'price_child'  => null === $r->price_child ? '' : (float) $r->price_child,
				'price_infant' => null === $r->price_infant ? '' : (float) $r->price_infant,
				'cutoff_hours' => null === $r->cutoff_hours ? '' : (int) $r->cutoff_hours,
				'effective'    => tbk_price_text( $r->effective_price_adult ),
				'status'       => $r->status,
				'label'        => $r->label,
				'note'         => (string) $r->note,
				'manifestUrl'  => wp_nonce_url( admin_url( 'admin-post.php?action=tbk_export_manifest&departure=' . $r->id ), 'tbk_export' ),
				'bookingsUrl'  => tbk_admin_url( 'tbk-bookings', array( 'departure_id' => $r->id ) ),
			);
		}
		wp_send_json_success( array( 'departures' => $out ) );
	}

	/**
	 * Create / update one departure.
	 */
	public static function admin_departure_save() {
		self::admin_guard();
		$data = array(
			'id'           => absint( self::req( 'id' ) ),
			'tour_id'      => absint( self::req( 'tour_id' ) ),
			'start_date'   => self::req( 'start_date' ),
			'start_time'   => self::req( 'start_time' ),
			'capacity'     => self::req( 'capacity' ),
			'price_adult'  => self::req( 'price_adult' ),
			'price_child'  => self::req( 'price_child' ),
			'price_infant' => self::req( 'price_infant' ),
			'cutoff_hours' => self::req( 'cutoff_hours' ),
			'status'       => sanitize_key( self::req( 'status', 'open' ) ),
			'label'        => self::req( 'label' ),
			'note'         => self::req( 'note' ),
		);
		if ( '' === $data['capacity'] ) {
			unset( $data['capacity'] );
		}
		if ( $data['id'] ) {
			unset( $data['tour_id'] );
		}
		$res = TBK_Departures::save( $data );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 422 );
		}
		wp_send_json_success( array( 'id' => $res ) );
	}

	/**
	 * Delete a departure.
	 */
	public static function admin_departure_delete() {
		self::admin_guard();
		$res = TBK_Departures::delete( absint( self::req( 'id' ) ) );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 409 );
		}
		wp_send_json_success();
	}

	/**
	 * Generate recurring departures.
	 */
	public static function admin_departures_generate() {
		self::admin_guard();
		$res = TBK_Departures::generate(
			absint( self::req( 'tour_id' ) ),
			array(
				'from'         => self::req( 'from' ),
				'to'           => self::req( 'to' ),
				'weekdays'     => (array) self::req( 'weekdays', array() ),
				'time'         => self::req( 'time' ),
				'capacity'     => self::req( 'capacity' ),
				'price_adult'  => self::req( 'price_adult' ),
				'price_child'  => self::req( 'price_child' ),
				'price_infant' => self::req( 'price_infant' ),
				'cutoff_hours' => self::req( 'cutoff_hours' ),
			)
		);
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 422 );
		}
		wp_send_json_success(
			array(
				/* translators: 1: created 2: skipped */
				'message' => sprintf( __( '%1$d departures created, %2$d skipped (already existed).', 'tour-booking' ), $res['created'], $res['skipped'] ),
			)
		);
	}

	/**
	 * Bulk open/close/delete departures.
	 */
	public static function admin_departures_bulk() {
		self::admin_guard();
		$ids    = array_map( 'absint', (array) self::req( 'ids', array() ) );
		$action = sanitize_key( self::req( 'bulk' ) );
		$errors = array();
		foreach ( $ids as $id ) {
			if ( 'delete' === $action ) {
				$r = TBK_Departures::delete( $id );
			} elseif ( in_array( $action, array( 'open', 'closed' ), true ) ) {
				$r = TBK_Departures::save(
					array(
						'id'     => $id,
						'status' => $action,
					)
				);
			} else {
				continue;
			}
			if ( is_wp_error( $r ) ) {
				$errors[] = $r->get_error_message();
			}
		}
		wp_send_json_success( array( 'message' => $errors ? implode( ' ', array_unique( $errors ) ) : __( 'Done.', 'tour-booking' ) ) );
	}

	/* ---------------------------------------------------------------------
	 * Hotels (front end)
	 * ------------------------------------------------------------------- */

	/**
	 * Validate the hotel.
	 *
	 * @return int
	 */
	protected static function hotel_id() {
		$id = absint( self::req( 'hotel_id' ) );
		if ( ! TBK_Hotels::enabled() || ! $id || TBK_Hotels::POST_TYPE !== get_post_type( $id ) || ( 'publish' !== get_post_status( $id ) && ! current_user_can( 'edit_post', $id ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Hotel not found.', 'tour-booking' ) ), 404 );
		}
		return $id;
	}

	/**
	 * Hotel input from request.
	 *
	 * @return array
	 */
	protected static function hotel_input() {
		return array(
			'check_in'  => self::req( 'check_in' ),
			'check_out' => self::req( 'check_out' ),
			'adults'    => self::req( 'adults', 2 ),
			'children'  => self::req( 'children', 0 ),
			'rooms'     => (array) self::req( 'rooms', array() ),
			'beds'      => (array) self::req( 'beds', array() ),
			'pay_mode'  => self::req( 'pay_mode', 'full' ),
		);
	}

	/**
	 * Room types with availability for a stay.
	 * Either hotel_id + check_in + check_out, or tour_id + departure_id (rooms offered with a tour).
	 */
	public static function hotel_rooms() {
		if ( self::req( 'tour_id' ) ) {
			$tour_id = self::tour_id();
			$dep     = TBK_Departures::get( absint( self::req( 'departure_id' ) ) );
			$hotels  = TBK_Hotels::tour_hotels( $tour_id );
			if ( ! $dep || $dep->tour_id !== $tour_id || ! $hotels ) {
				wp_send_json_success( array( 'rooms' => array() ) );
			}
			list( $in, $out ) = TBK_Hotels::tour_stay( $tour_id, $dep->start_date );
		} else {
			$hotels = array( self::hotel_id() );
			$in     = tbk_sanitize_date( self::req( 'check_in' ) );
			$out    = tbk_sanitize_date( self::req( 'check_out' ) );
		}
		$nights = TBK_Hotels::nights( $in, $out );
		if ( ! $nights ) {
			wp_send_json_error( array( 'message' => __( 'Please choose valid check-in and check-out dates.', 'tour-booking' ) ), 422 );
		}
		$rooms = TBK_Hotels::rooms( $hotels );
		$avail = TBK_Hotels::availability( $rooms, $in, $out );
		$out_rooms = array();
		foreach ( $rooms as $room ) {
			$out_rooms[] = TBK_Hotels::room_public( $room, isset( $avail[ $room->id ] ) ? $avail[ $room->id ] : null );
		}
		wp_send_json_success(
			array(
				'checkIn'  => $in,
				'checkOut' => $out,
				'nights'   => count( $nights ),
				/* translators: 1: check-in 2: check-out 3: nights */
				'stayLabel' => sprintf( _n( '%1$s → %2$s (%3$d night)', '%1$s → %2$s (%3$d nights)', count( $nights ), 'tour-booking' ), tbk_format_date_long( $in ), tbk_format_date_long( $out ), count( $nights ) ),
				'rooms'    => $out_rooms,
			)
		);
	}

	/**
	 * Live hotel quote.
	 */
	public static function hotel_quote() {
		$hotel_id = self::hotel_id();
		wp_send_json_success( TBK_Pricing::to_public( TBK_Hotels::quote( $hotel_id, self::hotel_input() ) ) );
	}

	/**
	 * Create a hotel booking with a room hold and send the customer to checkout.
	 */
	public static function hotel_book() {
		$hotel_id = self::hotel_id();
		$customer = self::customer_input();
		$session  = self::wc_session();
		$id       = TBK_Bookings::create_hotel_held( $hotel_id, self::hotel_input(), $customer, array( 'session_key' => $session ) );
		if ( is_wp_error( $id ) ) {
			wp_send_json_error( array( 'message' => $id->get_error_message() ), 409 );
		}
		self::finish_booking( $id );
	}

	/**
	 * Start the WooCommerce session (cart) if available.
	 *
	 * @return string Session key.
	 */
	protected static function wc_session() {
		if ( ! tbk_is_wc_active() ) {
			return '';
		}
		if ( function_exists( 'wc_load_cart' ) && ! WC()->cart ) {
			wc_load_cart();
		}
		if ( WC()->session ) {
			if ( ! WC()->session->has_session() ) {
				WC()->session->set_customer_session_cookie( true );
			}
			return (string) WC()->session->get_customer_id();
		}
		return '';
	}

	/**
	 * Send a held booking to checkout (or to offline payment without WooCommerce).
	 *
	 * @param int $booking_id Booking.
	 */
	protected static function finish_booking( $booking_id ) {
		$booking = TBK_Bookings::get( $booking_id );
		if ( tbk_is_wc_active() ) {
			$res = TBK_WooCommerce::add_to_cart( $booking_id );
			if ( is_wp_error( $res ) ) {
				TBK_Bookings::set_status( $booking_id, 'cancelled' );
				wp_send_json_error( array( 'message' => $res->get_error_message() ), 500 );
			}
			$redirect = apply_filters( 'tbk_book_redirect', wc_get_checkout_url(), $booking );
		} else {
			$hours = absint( tbk_get_option( 'offline_hold_hours' ) );
			TBK_Bookings::update( $booking_id, array( 'hold_expires' => $hours ? tbk_utc_now( $hours * HOUR_IN_SECONDS ) : null ) );
			TBK_Bookings::set_status( $booking_id, 'pending' );
			do_action( 'tbk_booking_awaiting_payment', TBK_Bookings::get( $booking_id ) );
			$redirect = apply_filters( 'tbk_book_redirect', tbk_manage_url( $booking ), $booking );
		}
		wp_send_json_success(
			array(
				'bookingCode' => $booking->booking_code,
				'redirect'    => $redirect,
			)
		);
	}

	/* ---------------------------------------------------------------------
	 * Hotels (admin)
	 * ------------------------------------------------------------------- */

	/**
	 * Room types of a hotel.
	 */
	public static function admin_rooms() {
		self::admin_guard();
		$rooms = TBK_Hotels::rooms( absint( self::req( 'hotel_id' ) ), false );
		$out   = array();
		foreach ( $rooms as $r ) {
			$row              = (array) $r;
			$row['imageUrl']  = $r->image_id ? wp_get_attachment_image_url( $r->image_id, 'thumbnail' ) : '';
			$row['baseLabel'] = null === $r->base_price ? '—' : tbk_price_text( $r->base_price );
			$row['wkLabel']   = null === $r->weekend_price ? '' : tbk_price_text( $r->weekend_price );
			$out[]            = $row;
		}
		wp_send_json_success( array( 'rooms' => $out ) );
	}

	/**
	 * Save a room type.
	 */
	public static function admin_room_save() {
		self::admin_guard();
		$fields = array( 'id', 'hotel_id', 'name', 'description', 'image_id', 'quantity', 'max_adults', 'max_children', 'max_extra_beds', 'beds', 'view', 'size', 'amenities', 'base_price', 'weekend_price', 'extra_bed_price', 'status', 'sort_order' );
		$data   = array();
		foreach ( $fields as $f ) {
			$v = self::req( $f, null );
			if ( null !== $v ) {
				$data[ $f ] = $v;
			}
		}
		$res = TBK_Hotels::save_room( $data );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 422 );
		}
		wp_send_json_success( array( 'id' => $res ) );
	}

	/**
	 * Delete a room type.
	 */
	public static function admin_room_delete() {
		self::admin_guard();
		$res = TBK_Hotels::delete_room( absint( self::req( 'id' ) ) );
		if ( is_wp_error( $res ) ) {
			wp_send_json_error( array( 'message' => $res->get_error_message() ), 409 );
		}
		wp_send_json_success();
	}

	/**
	 * Set rates for a date range.
	 */
	public static function admin_rates_set() {
		self::admin_guard();
		$room_ids = array_map( 'absint', (array) self::req( 'room_ids', array() ) );
		$args     = array(
			'from'      => self::req( 'from' ),
			'to'        => self::req( 'to' ),
			'weekdays'  => (array) self::req( 'weekdays', array() ),
			'price'     => self::req( 'price' ),
			'allotment' => self::req( 'allotment' ),
			'closed'    => sanitize_key( self::req( 'closed' ) ),
			'clear'     => '1' === self::req( 'clear' ),
		);
		$n = 0;
		foreach ( $room_ids as $rid ) {
			$r = TBK_Hotels::set_rates( $rid, $args );
			if ( is_wp_error( $r ) ) {
				wp_send_json_error( array( 'message' => $r->get_error_message() ), 422 );
			}
			$n += $r;
		}
		/* translators: %d: nights */
		wp_send_json_success( array( 'message' => sprintf( _n( '%d night updated.', '%d nights updated.', $n, 'tour-booking' ), $n ) ) );
	}

	/**
	 * Availability grid (room types × days).
	 */
	public static function admin_availability() {
		self::admin_guard();
		$hotel_id = absint( self::req( 'hotel_id' ) );
		$from     = tbk_sanitize_date( self::req( 'from' ) );
		$from     = $from ? $from : tbk_today();
		$days     = min( 62, max( 7, absint( self::req( 'days', 14 ) ) ) );
		$to       = gmdate( 'Y-m-d', strtotime( $from . ' UTC +' . $days . ' days' ) );
		$rooms    = TBK_Hotels::rooms( $hotel_id, false );
		$avail    = TBK_Hotels::availability( $rooms, $from, $to );
		$dates    = TBK_Hotels::nights( $from, $to );
		$out      = array();
		foreach ( $rooms as $room ) {
			$cells = array();
			foreach ( $dates as $d ) {
				$n       = isset( $avail[ $room->id ]['nights'][ $d ] ) ? $avail[ $room->id ]['nights'][ $d ] : array( 'left' => 0, 'price' => 0, 'closed' => false );
				$cells[] = array(
					'left'   => $n['left'],
					'price'  => $n['price'],
					'label'  => tbk_price_text( $n['price'] ),
					'closed' => (bool) $n['closed'],
				);
			}
			$out[] = array(
				'id'       => $room->id,
				'name'     => $room->name,
				'quantity' => $room->quantity,
				'status'   => $room->status,
				'cells'    => $cells,
			);
		}
		$heads = array();
		foreach ( $dates as $d ) {
			$heads[] = array(
				'date'    => $d,
				'day'     => wp_date( 'D', strtotime( $d . ' 12:00' ) ),
				'label'   => wp_date( 'd/m', strtotime( $d . ' 12:00' ) ),
				'weekend' => TBK_Hotels::is_weekend( $d ),
			);
		}
		wp_send_json_success(
			array(
				'dates' => $heads,
				'rooms' => $out,
			)
		);
	}
}
