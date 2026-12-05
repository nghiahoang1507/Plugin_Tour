<?php
/**
 * Bookings repository and seat holds.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Bookings.
 */
class TBK_Bookings {

	/**
	 * Table.
	 *
	 * @return string
	 */
	public static function table() {
		return TBK_Installer::table( 'bookings' );
	}

	/**
	 * Hydrate a row.
	 *
	 * @param object|null $row Row.
	 * @return object|null
	 */
	protected static function hydrate( $row ) {
		if ( ! $row ) {
			return null;
		}
		foreach ( array( 'id', 'tour_id', 'departure_id', 'seats', 'adults', 'children', 'infants', 'order_id', 'user_id' ) as $int ) {
			$row->$int = (int) $row->$int;
		}
		foreach ( array( 'total', 'amount_due_now', 'paid_amount' ) as $f ) {
			$row->$f = (float) $row->$f;
		}
		$row->extras    = $row->extras ? (array) json_decode( $row->extras, true ) : array();
		$row->breakdown = $row->breakdown ? (array) json_decode( $row->breakdown, true ) : array();
		return $row;
	}

	/**
	 * Get by ID.
	 *
	 * @param int $id ID.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$t = self::table();
		return self::hydrate( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $id ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Get by code.
	 *
	 * @param string $code Code.
	 * @return object|null
	 */
	public static function get_by_code( $code ) {
		global $wpdb;
		$t = self::table();
		return self::hydrate( $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE booking_code = %s", strtoupper( sanitize_text_field( $code ) ) ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Query bookings.
	 *
	 * @param array $args status, tour_id, departure_id, search, date_from, date_to, order_id, per_page, page, orderby, order, count.
	 * @return array|int
	 */
	public static function query( $args = array() ) {
		global $wpdb;
		$args = wp_parse_args(
			$args,
			array(
				'status'       => '',
				'exclude'      => array(),
				'tour_id'      => 0,
				'departure_id' => 0,
				'order_id'     => 0,
				'type'         => '',
				'search'       => '',
				'date_from'    => '',
				'date_to'      => '',
				'per_page'     => 20,
				'page'         => 1,
				'orderby'      => 'created_at',
				'order'        => 'DESC',
				'count'        => false,
			)
		);
		$t     = self::table();
		$d     = TBK_Departures::table();
		$where = array( '1=1' );
		if ( $args['status'] ) {
			$st      = array_map( 'sanitize_key', (array) $args['status'] );
			$where[] = "b.status IN ('" . implode( "','", array_map( 'esc_sql', $st ) ) . "')";
		}
		if ( $args['exclude'] ) {
			$ex      = array_map( 'sanitize_key', (array) $args['exclude'] );
			$where[] = "b.status NOT IN ('" . implode( "','", array_map( 'esc_sql', $ex ) ) . "')";
		}
		if ( $args['tour_id'] ) {
			$where[] = $wpdb->prepare( 'b.tour_id = %d', $args['tour_id'] );
		}
		if ( $args['departure_id'] ) {
			$where[] = $wpdb->prepare( 'b.departure_id = %d', $args['departure_id'] );
		}
		if ( $args['order_id'] ) {
			$where[] = $wpdb->prepare( 'b.order_id = %d', $args['order_id'] );
		}
		if ( $args['type'] ) {
			$where[] = $wpdb->prepare( 'b.booking_type = %s', $args['type'] );
		}
		if ( $args['date_from'] ) {
			$where[] = $wpdb->prepare( 'COALESCE(d.start_date, b.requested_date) >= %s', $args['date_from'] );
		}
		if ( $args['date_to'] ) {
			$where[] = $wpdb->prepare( 'COALESCE(d.start_date, b.requested_date) <= %s', $args['date_to'] );
		}
		if ( $args['search'] ) {
			$like    = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[] = $wpdb->prepare( '(b.booking_code LIKE %s OR b.customer_name LIKE %s OR b.customer_email LIKE %s OR b.customer_phone LIKE %s)', $like, $like, $like, $like );
		}
		$where_sql = implode( ' AND ', $where );
		$from      = "{$t} b LEFT JOIN {$d} d ON d.id = b.departure_id";

		if ( $args['count'] ) {
			return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$from} WHERE {$where_sql}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		$allowed = array(
			'created_at'   => 'b.created_at',
			'travel_date'  => 'travel_date',
			'total'        => 'b.total',
			'booking_code' => 'b.booking_code',
		);
		$orderby = isset( $allowed[ $args['orderby'] ] ) ? $allowed[ $args['orderby'] ] : 'b.created_at';
		$order   = 'ASC' === strtoupper( $args['order'] ) ? 'ASC' : 'DESC';
		$limit   = '';
		if ( $args['per_page'] > 0 ) {
			$limit = $wpdb->prepare( ' LIMIT %d OFFSET %d', $args['per_page'], max( 0, ( $args['page'] - 1 ) * $args['per_page'] ) );
		}
		$rows = $wpdb->get_results( "SELECT b.*, d.start_date, d.start_time, COALESCE(d.start_date, b.requested_date) AS travel_date FROM {$from} WHERE {$where_sql} ORDER BY {$orderby} {$order}, b.id {$order}{$limit}" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return array_map( array( __CLASS__, 'hydrate' ), (array) $rows );
	}

	/**
	 * Counts by status.
	 *
	 * @return array
	 */
	public static function status_counts() {
		global $wpdb;
		$t   = self::table();
		$out = array();
		foreach ( (array) $wpdb->get_results( "SELECT status, COUNT(*) c FROM {$t} GROUP BY status" ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$out[ $r->status ] = (int) $r->c;
		}
		return $out;
	}

	/**
	 * Generate unique booking code.
	 *
	 * @return string
	 */
	public static function generate_code() {
		global $wpdb;
		$t      = self::table();
		$prefix = apply_filters( 'tbk_booking_code_prefix', 'TB' );
		do {
			$code = strtoupper( $prefix . wp_date( 'ym' ) . '-' . substr( str_shuffle( 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789' ), 0, 5 ) );
			$hit  = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$t} WHERE booking_code = %s", $code ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		} while ( $hit );
		return $code;
	}

	/**
	 * Access key for the customer's booking link.
	 *
	 * @param object $booking Booking.
	 * @return string
	 */
	public static function access_key( $booking ) {
		return substr( hash_hmac( 'sha256', $booking->id . '|' . $booking->booking_code . '|' . $booking->secret, wp_salt( 'auth' ) ), 0, 24 );
	}

	/**
	 * Verify access key.
	 *
	 * @param object $booking Booking.
	 * @param string $key     Key.
	 * @return bool
	 */
	public static function verify_key( $booking, $key ) {
		return $booking && is_string( $key ) && hash_equals( self::access_key( $booking ), $key );
	}

	/**
	 * Whether DB row locking should be used.
	 *
	 * @return bool
	 */
	protected static function use_lock() {
		return (bool) apply_filters( 'tbk_use_row_lock', true );
	}

	/**
	 * Start a transaction and lock a departure row.
	 *
	 * @param int $departure_id Departure.
	 */
	protected static function lock( $departure_id, $room_ids = array() ) {
		global $wpdb;
		if ( ! self::use_lock() ) {
			return;
		}
		$wpdb->query( 'START TRANSACTION' );
		if ( $departure_id ) {
			$d = TBK_Departures::table();
			$wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$d} WHERE id = %d FOR UPDATE", $departure_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
		$room_ids = array_unique( array_filter( array_map( 'absint', (array) $room_ids ) ) );
		if ( $room_ids ) {
			sort( $room_ids ); // Same order everywhere → no deadlocks.
			$r = TBK_Hotels::table( 'rooms' );
			$wpdb->get_col( "SELECT id FROM {$r} WHERE id IN (" . implode( ',', $room_ids ) . ') ORDER BY id FOR UPDATE' ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		}
	}

	/**
	 * Commit.
	 */
	protected static function commit() {
		global $wpdb;
		if ( self::use_lock() ) {
			$wpdb->query( 'COMMIT' );
		}
	}

	/**
	 * Rollback.
	 */
	protected static function rollback() {
		global $wpdb;
		if ( self::use_lock() ) {
			$wpdb->query( 'ROLLBACK' );
		}
	}

	/**
	 * Create a booking with a temporary seat hold (atomic capacity check).
	 *
	 * @param int   $tour_id      Tour.
	 * @param int   $departure_id Departure.
	 * @param array $raw          Raw guest/extras input.
	 * @param array $customer     name, phone, email, note.
	 * @param array $extra        session_key, user_id.
	 * @return int|WP_Error
	 */
	public static function create_held( $tour_id, $departure_id, $raw, $customer, $extra = array() ) {
		global $wpdb;
		$sel = TBK_Hotels::normalize_rooms( $raw );
		self::lock( $departure_id, array_keys( $sel['rooms'] ) );
		$departure = TBK_Departures::get( $departure_id );
		if ( ! $departure || (int) $departure->tour_id !== (int) $tour_id ) {
			self::rollback();
			return new WP_Error( 'tbk_departure', __( 'Departure not found.', 'tour-booking' ) );
		}
		$quote = TBK_Pricing::quote( $tour_id, $departure, $raw );
		if ( $quote['errors'] ) {
			self::rollback();
			return new WP_Error( 'tbk_quote', implode( ' ', $quote['errors'] ) );
		}
		$now  = current_time( 'mysql', true );
		$data = array(
			'booking_code'   => self::generate_code(),
			'booking_type'   => 'scheduled',
			'status'         => 'held',
			'tour_id'        => $tour_id,
			'departure_id'   => $departure_id,
			'seats'          => $quote['seats'],
			'adults'         => $quote['input']['adults'],
			'children'       => $quote['input']['children'],
			'infants'        => $quote['input']['infants'],
			'pickup'         => $quote['pickup_label'],
			'extras'         => wp_json_encode( $quote['extras'] ),
			'breakdown'      => wp_json_encode( $quote['lines'] ),
			'total'          => $quote['total'],
			'pay_mode'       => $quote['pay_mode'],
			'amount_due_now' => $quote['due_now'],
			'paid_amount'    => 0,
			'currency'       => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '',
			'customer_name'  => sanitize_text_field( $customer['name'] ),
			'customer_phone' => sanitize_text_field( $customer['phone'] ),
			'customer_email' => sanitize_email( $customer['email'] ),
			'customer_note'  => sanitize_textarea_field( isset( $customer['note'] ) ? $customer['note'] : '' ),
			'user_id'        => get_current_user_id(),
			'session_key'    => isset( $extra['session_key'] ) ? substr( sanitize_text_field( $extra['session_key'] ), 0, 64 ) : '',
			'hold_expires'   => tbk_utc_now( absint( tbk_get_option( 'hold_minutes' ) ) * MINUTE_IN_SECONDS ),
			'secret'         => wp_generate_password( 20, false ),
			'created_at'     => $now,
			'updated_at'     => $now,
		);
		$ok = $wpdb->insert( self::table(), $data );
		if ( ! $ok ) {
			self::rollback();
			return new WP_Error( 'tbk_db', __( 'Could not save the booking. Please try again.', 'tour-booking' ) );
		}
		$id = (int) $wpdb->insert_id;
		if ( ! empty( $quote['room_lines'] ) ) {
			TBK_Hotels::save_lines( $id, $quote['room_lines'] );
		}
		self::commit();
		do_action( 'tbk_booking_created', $id );
		return $id;
	}

	/**
	 * Create a stand-alone hotel booking with a temporary room hold.
	 *
	 * @param int   $hotel_id Hotel.
	 * @param array $raw      check_in, check_out, adults, children, rooms[], beds[], pay_mode.
	 * @param array $customer Customer.
	 * @param array $extra    session_key.
	 * @return int|WP_Error
	 */
	public static function create_hotel_held( $hotel_id, $raw, $customer, $extra = array() ) {
		global $wpdb;
		$sel = TBK_Hotels::normalize_rooms( $raw );
		self::lock( 0, array_keys( $sel['rooms'] ) );
		$quote = TBK_Hotels::quote( $hotel_id, $raw );
		if ( $quote['errors'] ) {
			self::rollback();
			return new WP_Error( 'tbk_quote', implode( ' ', $quote['errors'] ) );
		}
		$now = current_time( 'mysql', true );
		$ok  = $wpdb->insert(
			self::table(),
			array(
				'booking_code'   => self::generate_code(),
				'booking_type'   => 'hotel',
				'status'         => 'held',
				'tour_id'        => $hotel_id,
				'departure_id'   => 0,
				'requested_date' => $quote['input']['check_in'],
				'seats'          => 0,
				'adults'         => $quote['input']['adults'],
				'children'       => $quote['input']['children'],
				'infants'        => 0,
				'extras'         => wp_json_encode( array() ),
				'breakdown'      => wp_json_encode( $quote['lines'] ),
				'total'          => $quote['total'],
				'pay_mode'       => $quote['pay_mode'],
				'amount_due_now' => $quote['due_now'],
				'paid_amount'    => 0,
				'currency'       => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '',
				'customer_name'  => sanitize_text_field( $customer['name'] ),
				'customer_phone' => sanitize_text_field( $customer['phone'] ),
				'customer_email' => sanitize_email( $customer['email'] ),
				'customer_note'  => sanitize_textarea_field( isset( $customer['note'] ) ? $customer['note'] : '' ),
				'user_id'        => get_current_user_id(),
				'session_key'    => isset( $extra['session_key'] ) ? substr( sanitize_text_field( $extra['session_key'] ), 0, 64 ) : '',
				'hold_expires'   => tbk_utc_now( absint( tbk_get_option( 'hold_minutes' ) ) * MINUTE_IN_SECONDS ),
				'secret'         => wp_generate_password( 20, false ),
				'created_at'     => $now,
				'updated_at'     => $now,
			)
		);
		if ( ! $ok ) {
			self::rollback();
			return new WP_Error( 'tbk_db', __( 'Could not save the booking. Please try again.', 'tour-booking' ) );
		}
		$id = (int) $wpdb->insert_id;
		TBK_Hotels::save_lines( $id, $quote['room_lines'] );
		self::commit();
		do_action( 'tbk_booking_created', $id );
		return $id;
	}

	/**
	 * Create a private / group tour request (no seats held).
	 *
	 * @param int    $tour_id  Tour.
	 * @param string $date     Requested date.
	 * @param array  $raw      Guest input.
	 * @param array  $customer Customer.
	 * @return int|WP_Error
	 */
	public static function create_request( $tour_id, $date, $raw, $customer ) {
		global $wpdb;
		$in    = TBK_Pricing::normalize_input( $raw );
		$quote = TBK_Pricing::quote( $tour_id, null, $raw );
		$now   = current_time( 'mysql', true );
		$ok    = $wpdb->insert(
			self::table(),
			array(
				'booking_code'   => self::generate_code(),
				'booking_type'   => 'private',
				'status'         => 'request',
				'tour_id'        => $tour_id,
				'departure_id'   => 0,
				'requested_date' => $date,
				'seats'          => TBK_Pricing::seats_needed( $tour_id, $in ),
				'adults'         => $in['adults'],
				'children'       => $in['children'],
				'infants'        => $in['infants'],
				'pickup'         => $quote['pickup_label'],
				'extras'         => wp_json_encode( $quote['extras'] ),
				'breakdown'      => wp_json_encode( $quote['lines'] ),
				'total'          => 0,
				'pay_mode'       => 'full',
				'amount_due_now' => 0,
				'currency'       => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '',
				'customer_name'  => sanitize_text_field( $customer['name'] ),
				'customer_phone' => sanitize_text_field( $customer['phone'] ),
				'customer_email' => sanitize_email( $customer['email'] ),
				'customer_note'  => sanitize_textarea_field( isset( $customer['note'] ) ? $customer['note'] : '' ),
				'user_id'        => get_current_user_id(),
				'secret'         => wp_generate_password( 20, false ),
				'created_at'     => $now,
				'updated_at'     => $now,
			)
		);
		if ( ! $ok ) {
			return new WP_Error( 'tbk_db', __( 'Could not save the request. Please try again.', 'tour-booking' ) );
		}
		$id = (int) $wpdb->insert_id;
		do_action( 'tbk_booking_created', $id );
		do_action( 'tbk_booking_status_changed', self::get( $id ), '', 'request' );
		return $id;
	}

	/**
	 * Update columns.
	 *
	 * @param int   $id   Booking.
	 * @param array $data Columns.
	 * @return bool
	 */
	public static function update( $id, $data ) {
		global $wpdb;
		foreach ( array( 'extras', 'breakdown' ) as $json ) {
			if ( isset( $data[ $json ] ) && is_array( $data[ $json ] ) ) {
				$data[ $json ] = wp_json_encode( $data[ $json ] );
			}
		}
		$data['updated_at'] = current_time( 'mysql', true );
		return false !== $wpdb->update( self::table(), $data, array( 'id' => $id ) );
	}

	/**
	 * Change status and fire hooks.
	 *
	 * @param int    $id     Booking.
	 * @param string $status New status.
	 * @param array  $extra  Extra columns to update.
	 * @return bool
	 */
	public static function set_status( $id, $status, $extra = array() ) {
		$booking = self::get( $id );
		if ( ! $booking || ! array_key_exists( $status, tbk_booking_statuses() ) ) {
			return false;
		}
		$old  = $booking->status;
		$data = array_merge( $extra, array( 'status' => $status ) );
		if ( in_array( $status, array( 'confirmed', 'completed', 'cancelled', 'expired', 'needs_review' ), true ) ) {
			$data['hold_expires'] = null;
		}
		self::update( $id, $data );
		if ( $old !== $status ) {
			$fresh = self::get( $id );
			self::add_log( $id, sprintf( '%s → %s', tbk_status_label( $old ), tbk_status_label( $status ) ) );
			do_action( 'tbk_booking_status_changed', $fresh, $old, $status );
			if ( $fresh->departure_id ) {
				TBK_Departures::refresh_tour_cache( $fresh->tour_id );
			}
		}
		return true;
	}

	/**
	 * Append a line to the staff log/notes.
	 *
	 * @param int    $id   Booking.
	 * @param string $text Text.
	 */
	public static function add_log( $id, $text ) {
		$booking = self::get( $id );
		if ( ! $booking ) {
			return;
		}
		$user = wp_get_current_user();
		$who  = $user && $user->exists() ? $user->display_name : __( 'System', 'tour-booking' );
		$line = '[' . wp_date( 'Y-m-d H:i' ) . '] ' . $who . ': ' . $text;
		global $wpdb;
		$wpdb->update( self::table(), array( 'staff_note' => trim( $booking->staff_note . "\n" . $line ) ), array( 'id' => $id ) );
	}

	/**
	 * Is the hold of a booking still valid?
	 *
	 * @param object $booking Booking.
	 * @return bool
	 */
	public static function hold_valid( $booking ) {
		if ( ! in_array( $booking->status, array( 'held', 'pending' ), true ) ) {
			return false;
		}
		return empty( $booking->hold_expires ) || $booking->hold_expires > tbk_utc_now();
	}

	/**
	 * Re-acquire seats for a booking whose hold expired (atomic).
	 *
	 * @param int      $id             Booking.
	 * @param int|null $expires_in_sec Seconds; null = no expiry.
	 * @param string   $status         Status to set on success.
	 * @return bool
	 */
	public static function rehold( $id, $expires_in_sec, $status = 'held' ) {
		$booking = self::get( $id );
		if ( ! $booking ) {
			return false;
		}
		$room_ids = TBK_Hotels::line_room_ids( $id );
		if ( ! $booking->departure_id && ! $room_ids ) {
			return false;
		}
		self::lock( $booking->departure_id, $room_ids );
		$booking = self::get( $id );
		if ( $booking->departure_id ) {
			$dep = TBK_Departures::get( $booking->departure_id );
			// The booking itself may still be counted if its hold is valid.
			$self_counted = self::hold_valid( $booking ) || in_array( $booking->status, TBK_Departures::OCCUPYING, true );
			$left         = $dep ? $dep->seats_left + ( $self_counted ? $booking->seats : 0 ) : 0;
			if ( ! $dep || $left < $booking->seats ) {
				self::rollback();
				return false;
			}
		}
		if ( $room_ids && ! TBK_Hotels::lines_fit( $id ) ) {
			self::rollback();
			return false;
		}
		self::update(
			$id,
			array(
				'status'       => $status,
				'hold_expires' => null === $expires_in_sec ? null : tbk_utc_now( $expires_in_sec ),
			)
		);
		self::commit();
		return true;
	}

	/**
	 * Confirm a booking after successful payment. Re-checks capacity if the hold had expired.
	 *
	 * @param int $id Booking.
	 * @return string Resulting status.
	 */
	public static function confirm_after_payment( $id ) {
		$booking = self::get( $id );
		if ( ! $booking ) {
			return '';
		}
		if ( in_array( $booking->status, array( 'confirmed', 'completed' ), true ) ) {
			return $booking->status;
		}
		$has_rooms = (bool) TBK_Hotels::lines( $id );
		if ( ! $booking->departure_id && ! $has_rooms ) {
			// Private tour quotes: staff already checked availability.
			self::set_status( $id, 'confirmed' );
			return 'confirmed';
		}
		if ( self::hold_valid( $booking ) ) {
			self::set_status( $id, 'confirmed' );
			return 'confirmed';
		}
		// Hold expired (or booking was cancelled/expired) – check capacity again.
		if ( self::rehold( $id, HOUR_IN_SECONDS, 'pending' ) ) {
			self::set_status( $id, 'confirmed' );
			return 'confirmed';
		}
		self::set_status( $id, 'needs_review' );
		self::add_log( $id, __( 'Payment received after the hold expired and there is no longer enough space (seats or rooms). Staff action required.', 'tour-booking' ) );
		do_action( 'tbk_booking_needs_review', self::get( $id ) );
		return 'needs_review';
	}

	/**
	 * Move a booking to another departure.
	 *
	 * @param int  $id               Booking.
	 * @param int  $new_departure_id Departure.
	 * @param bool $force            Ignore capacity.
	 * @return true|WP_Error
	 */
	public static function reschedule( $id, $new_departure_id, $force = false ) {
		$booking = self::get( $id );
		if ( ! $booking ) {
			return new WP_Error( 'tbk_missing', __( 'Booking not found.', 'tour-booking' ) );
		}
		$room_ids = TBK_Hotels::line_room_ids( $id );
		self::lock( $new_departure_id, $room_ids );
		$dep = TBK_Departures::get( $new_departure_id );
		if ( ! $dep || $dep->tour_id !== $booking->tour_id ) {
			self::rollback();
			return new WP_Error( 'tbk_departure', __( 'Departure not found for this tour.', 'tour-booking' ) );
		}
		if ( ! $force && $dep->seats_left < $booking->seats ) {
			self::rollback();
			return new WP_Error( 'tbk_full', __( 'Not enough seats on the new departure.', 'tour-booking' ) );
		}
		$old = $booking->departure_id ? TBK_Departures::get( $booking->departure_id ) : null;
		if ( $room_ids && $old ) {
			$shift = (int) ( ( strtotime( $dep->start_date . ' UTC' ) - strtotime( $old->start_date . ' UTC' ) ) / DAY_IN_SECONDS );
			TBK_Hotels::shift_lines( $id, $shift );
			if ( ! $force && ! TBK_Hotels::lines_fit( $id ) ) {
				TBK_Hotels::shift_lines( $id, -$shift );
				self::rollback();
				return new WP_Error( 'tbk_rooms', __( 'Not enough hotel rooms for the new dates.', 'tour-booking' ) );
			}
		}
		self::update(
			$id,
			array(
				'departure_id' => $new_departure_id,
				'booking_type' => 'scheduled',
			)
		);
		self::commit();
		self::add_log(
			$id,
			sprintf(
				/* translators: 1: old date 2: new date */
				__( 'Rescheduled from %1$s to %2$s', 'tour-booking' ),
				$old ? tbk_format_date( $old->start_date ) : ( $booking->requested_date ? tbk_format_date( $booking->requested_date ) : '—' ),
				tbk_format_date( $dep->start_date )
			)
		);
		TBK_Departures::refresh_tour_cache( $booking->tour_id );
		// A paid booking that was waiting for staff now has seats again.
		if ( 'needs_review' === $booking->status ) {
			self::set_status( $id, 'confirmed' );
		}
		do_action( 'tbk_booking_rescheduled', self::get( $id ), $old, $dep );
		return true;
	}

	/**
	 * Release a hold (customer removed it from the cart).
	 *
	 * @param int $id Booking.
	 */
	public static function release( $id ) {
		$booking = self::get( $id );
		if ( $booking && 'held' === $booking->status ) {
			self::set_status( $id, 'cancelled' );
		}
	}

	/**
	 * Expire stale holds (cron).
	 *
	 * @return int Number expired.
	 */
	public static function expire_holds() {
		global $wpdb;
		$t   = self::table();
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT id FROM {$t} WHERE status IN ('held','pending') AND hold_expires IS NOT NULL AND hold_expires < %s LIMIT 200", tbk_utc_now() ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( $ids as $id ) {
			self::set_status( (int) $id, 'expired' );
		}
		return count( $ids );
	}

	/**
	 * Mark past confirmed bookings as completed (cron).
	 */
	public static function complete_past() {
		global $wpdb;
		$t   = self::table();
		$d   = TBK_Departures::table();
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT b.id FROM {$t} b INNER JOIN {$d} d ON d.id = b.departure_id WHERE b.status = 'confirmed' AND d.start_date < %s LIMIT 200", tbk_today() ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$l   = TBK_Hotels::table( 'lines' );
		$ids = array_merge( $ids, $wpdb->get_col( $wpdb->prepare( "SELECT b.id FROM {$t} b WHERE b.booking_type = 'hotel' AND b.status = 'confirmed' AND (SELECT MAX(r.check_out) FROM {$l} r WHERE r.booking_id = b.id) < %s LIMIT 200", tbk_today() ) ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		foreach ( array_unique( $ids ) as $id ) {
			self::set_status( (int) $id, 'completed' );
		}
	}

	/**
	 * Is this a stand-alone hotel booking?
	 *
	 * @param object $booking Booking.
	 * @return bool
	 */
	public static function is_hotel( $booking ) {
		return 'hotel' === $booking->booking_type;
	}

	/**
	 * Label of the booked item type: Tour / Hotel / Tour + hotel.
	 *
	 * @param object $booking Booking.
	 * @return string
	 */
	public static function type_label( $booking ) {
		if ( self::is_hotel( $booking ) ) {
			return __( 'Hotel', 'tour-booking' );
		}
		if ( TBK_Hotels::lines( $booking->id ) ) {
			return __( 'Tour + hotel', 'tour-booking' );
		}
		return 'private' === $booking->booking_type ? __( 'Private tour', 'tour-booking' ) : __( 'Tour', 'tour-booking' );
	}

	/**
	 * Record a payment amount.
	 *
	 * @param int   $id     Booking.
	 * @param float $amount Amount.
	 */
	public static function add_payment( $id, $amount ) {
		$booking = self::get( $id );
		if ( ! $booking ) {
			return;
		}
		self::update( $id, array( 'paid_amount' => tbk_round( $booking->paid_amount + (float) $amount ) ) );
		/* translators: %s: amount */
		self::add_log( $id, sprintf( __( 'Payment recorded: %s', 'tour-booking' ), tbk_price_text( $amount ) ) );
	}

	/**
	 * Balance still owed.
	 *
	 * @param object $booking Booking.
	 * @return float
	 */
	public static function balance( $booking ) {
		return max( 0, tbk_round( $booking->total - $booking->paid_amount ) );
	}

	/**
	 * Passenger details collection mode for a booking.
	 *
	 * @param object $booking Booking.
	 * @return string none|optional|required
	 */
	public static function passenger_mode( $booking ) {
		if ( self::is_hotel( $booking ) ) {
			return apply_filters( 'tbk_hotel_passenger_mode', 'none', $booking );
		}
		$mode = tbk_get_tour_meta( $booking->tour_id, 'collect_passengers', 'inherit' );
		if ( ! $mode || 'inherit' === $mode ) {
			$mode = tbk_get_option( 'collect_passengers' );
		}
		return $mode;
	}

	/**
	 * Passengers.
	 *
	 * @param int $booking_id Booking.
	 * @return array
	 */
	public static function get_passengers( $booking_id ) {
		global $wpdb;
		$t = TBK_Installer::table( 'passengers' );
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE booking_id = %d ORDER BY sort_order ASC, id ASC", $booking_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Replace passengers.
	 *
	 * @param int   $booking_id Booking.
	 * @param array $rows       Rows.
	 */
	public static function save_passengers( $booking_id, $rows ) {
		global $wpdb;
		$t = TBK_Installer::table( 'passengers' );
		$wpdb->delete( $t, array( 'booking_id' => $booking_id ) );
		$i = 0;
		foreach ( (array) $rows as $row ) {
			$name = isset( $row['full_name'] ) ? sanitize_text_field( $row['full_name'] ) : '';
			if ( '' === $name ) {
				continue;
			}
			$type = isset( $row['guest_type'] ) && in_array( $row['guest_type'], array( 'adult', 'child', 'infant' ), true ) ? $row['guest_type'] : 'adult';
			$dob  = isset( $row['birth_date'] ) ? tbk_sanitize_date( $row['birth_date'] ) : '';
			$wpdb->insert(
				$t,
				array(
					'booking_id' => $booking_id,
					'guest_type' => $type,
					'full_name'  => $name,
					'gender'     => isset( $row['gender'] ) ? sanitize_key( $row['gender'] ) : '',
					'birth_date' => $dob ? $dob : null,
					'id_number'  => isset( $row['id_number'] ) ? sanitize_text_field( $row['id_number'] ) : '',
					'phone'      => isset( $row['phone'] ) ? sanitize_text_field( $row['phone'] ) : '',
					'note'       => isset( $row['note'] ) ? sanitize_text_field( $row['note'] ) : '',
					'sort_order' => $i++,
				)
			);
		}
		do_action( 'tbk_passengers_saved', $booking_id );
	}

	/**
	 * Departure for a booking.
	 *
	 * @param object $booking Booking.
	 * @return object|null
	 */
	public static function departure( $booking ) {
		return $booking->departure_id ? TBK_Departures::get( $booking->departure_id ) : null;
	}

	/**
	 * Travel date label.
	 *
	 * @param object $booking Booking.
	 * @return string
	 */
	public static function travel_date_label( $booking ) {
		if ( self::is_hotel( $booking ) ) {
			$stay = TBK_Hotels::stay( $booking->id );
			if ( $stay ) {
				$n = count( TBK_Hotels::nights( $stay[0], $stay[1] ) );
				/* translators: 1: check-in 2: check-out 3: nights */
				return sprintf( _n( '%1$s → %2$s (%3$d night)', '%1$s → %2$s (%3$d nights)', $n, 'tour-booking' ), tbk_format_date_long( $stay[0] ), tbk_format_date_long( $stay[1] ), $n );
			}
		}
		$dep = self::departure( $booking );
		if ( $dep ) {
			return tbk_format_date_long( $dep->start_date ) . ( $dep->start_time ? ' · ' . $dep->start_time : '' );
		}
		if ( $booking->requested_date ) {
			/* translators: %s: date */
			return sprintf( __( '%s (requested)', 'tour-booking' ), tbk_format_date_long( $booking->requested_date ) );
		}
		return '';
	}

	/**
	 * Guests summary, e.g. "2 Adult, 1 Child".
	 *
	 * @param object $booking Booking.
	 * @return string
	 */
	public static function guests_label( $booking ) {
		$types = tbk_guest_types( $booking->tour_id );
		$parts = array();
		foreach ( array(
			'adult'  => $booking->adults,
			'child'  => $booking->children,
			'infant' => $booking->infants,
		) as $k => $n ) {
			if ( $n ) {
				$parts[] = $n . ' × ' . $types[ $k ];
			}
		}
		return implode( ', ', $parts );
	}
}
