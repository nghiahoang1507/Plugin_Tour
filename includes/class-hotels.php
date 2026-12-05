<?php
/**
 * Hotels: room types, nightly rates, room availability and stay pricing.
 *
 * A hotel is a post (tbk_hotel). Each hotel has room types (table tbk_room_types) with a
 * number of rooms, capacity and base / weekend price. Per-night overrides (price, rooms
 * on sale, closed) live in tbk_room_rates. Booked rooms are stored as booking lines in
 * tbk_booking_rooms, so the same booking can hold tour seats and hotel rooms.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hotels.
 */
class TBK_Hotels {

	const POST_TYPE = 'tbk_hotel';

	/**
	 * Table helper.
	 *
	 * @param string $name rooms|rates|lines.
	 * @return string
	 */
	public static function table( $name ) {
		$map = array(
			'rooms' => 'room_types',
			'rates' => 'room_rates',
			'lines' => 'booking_rooms',
		);
		return TBK_Installer::table( $map[ $name ] );
	}

	/**
	 * Is hotel booking enabled?
	 *
	 * @return bool
	 */
	public static function enabled() {
		return 'no' !== tbk_get_option( 'hotels_enabled' );
	}

	/* ------------------------------------------------------------------
	 * Room types
	 * ---------------------------------------------------------------- */

	/**
	 * Normalize a room row.
	 *
	 * @param object $r Row.
	 * @return object
	 */
	protected static function hydrate_room( $r ) {
		foreach ( array( 'id', 'hotel_id', 'quantity', 'max_adults', 'max_children', 'max_extra_beds', 'size', 'image_id', 'sort_order' ) as $k ) {
			$r->$k = (int) $r->$k;
		}
		foreach ( array( 'base_price', 'weekend_price', 'extra_bed_price' ) as $k ) {
			$r->$k = null === $r->$k ? null : (float) $r->$k;
		}
		$r->capacity = $r->max_adults + $r->max_children;
		return $r;
	}

	/**
	 * Get a room type.
	 *
	 * @param int $id ID.
	 * @return object|null
	 */
	public static function get_room( $id ) {
		global $wpdb;
		$t = self::table( 'rooms' );
		$r = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $r ? self::hydrate_room( $r ) : null;
	}

	/**
	 * Room types of one or more hotels.
	 *
	 * @param int|int[] $hotel_ids   Hotels.
	 * @param bool      $active_only Only active rooms.
	 * @return array
	 */
	public static function rooms( $hotel_ids, $active_only = true ) {
		global $wpdb;
		$ids = array_filter( array_map( 'absint', (array) $hotel_ids ) );
		if ( ! $ids ) {
			return array();
		}
		$t   = self::table( 'rooms' );
		$sql = "SELECT * FROM {$t} WHERE hotel_id IN (" . implode( ',', $ids ) . ')' . ( $active_only ? " AND status = 'active'" : '' ) . ' ORDER BY hotel_id, sort_order, id';
		return array_map( array( __CLASS__, 'hydrate_room' ), (array) $wpdb->get_results( $sql ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Insert / update a room type.
	 *
	 * @param array $data Data.
	 * @return int|WP_Error
	 */
	public static function save_room( $data ) {
		global $wpdb;
		$t   = self::table( 'rooms' );
		$id  = isset( $data['id'] ) ? absint( $data['id'] ) : 0;
		$row = array();
		$int = array( 'hotel_id', 'quantity', 'max_adults', 'max_children', 'max_extra_beds', 'size', 'image_id', 'sort_order' );
		foreach ( $int as $k ) {
			if ( isset( $data[ $k ] ) && '' !== $data[ $k ] ) {
				$row[ $k ] = absint( $data[ $k ] );
			}
		}
		foreach ( array( 'base_price', 'weekend_price', 'extra_bed_price' ) as $k ) {
			if ( array_key_exists( $k, $data ) ) {
				$row[ $k ] = ( '' === $data[ $k ] || null === $data[ $k ] ) ? null : tbk_sanitize_amount( $data[ $k ] );
			}
		}
		foreach ( array( 'name', 'beds', 'view' ) as $k ) {
			if ( isset( $data[ $k ] ) ) {
				$row[ $k ] = sanitize_text_field( $data[ $k ] );
			}
		}
		if ( isset( $data['amenities'] ) ) {
			$row['amenities'] = implode( "\n", array_map( 'sanitize_text_field', tbk_lines( $data['amenities'] ) ) );
		}
		if ( isset( $data['description'] ) ) {
			$row['description'] = wp_kses_post( $data['description'] );
		}
		if ( isset( $data['status'] ) ) {
			$row['status'] = 'inactive' === $data['status'] ? 'inactive' : 'active';
		}
		$row['updated_at'] = current_time( 'mysql', true );

		if ( $id ) {
			$room = self::get_room( $id );
			if ( ! $room ) {
				return new WP_Error( 'tbk_missing', __( 'Room type not found.', 'tour-booking' ) );
			}
			unset( $row['hotel_id'] );
			$wpdb->update( $t, $row, array( 'id' => $id ) );
			$hotel_id = $room->hotel_id;
		} else {
			if ( empty( $row['hotel_id'] ) || empty( $row['name'] ) ) {
				return new WP_Error( 'tbk_required', __( 'Room name is required.', 'tour-booking' ) );
			}
			$row = wp_parse_args(
				$row,
				array(
					'quantity'   => 1,
					'max_adults' => 2,
					'status'     => 'active',
				)
			);
			$row['created_at'] = $row['updated_at'];
			$wpdb->insert( $t, $row );
			$id       = (int) $wpdb->insert_id;
			$hotel_id = $row['hotel_id'];
		}
		self::refresh_cache( $hotel_id );
		return $id;
	}

	/**
	 * Delete a room type if it has no active bookings.
	 *
	 * @param int $id Room type.
	 * @return true|WP_Error
	 */
	public static function delete_room( $id ) {
		global $wpdb;
		$room = self::get_room( $id );
		if ( ! $room ) {
			return new WP_Error( 'tbk_missing', __( 'Room type not found.', 'tour-booking' ) );
		}
		$l = self::table( 'lines' );
		$b = TBK_Bookings::table();
		$n = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$l} r INNER JOIN {$b} b ON b.id = r.booking_id WHERE r.room_type_id = %d AND b.status NOT IN ('cancelled','expired')", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $n ) {
			return new WP_Error( 'tbk_has_bookings', __( 'This room type has bookings. Set it to inactive instead of deleting.', 'tour-booking' ) );
		}
		$wpdb->delete( self::table( 'rooms' ), array( 'id' => $id ) );
		$wpdb->delete( self::table( 'rates' ), array( 'room_type_id' => $id ) );
		self::refresh_cache( $room->hotel_id );
		return true;
	}

	/* ------------------------------------------------------------------
	 * Rates
	 * ---------------------------------------------------------------- */

	/**
	 * Is a date a weekend night (price uses weekend_price)?
	 *
	 * @param string $date Y-m-d.
	 * @return bool
	 */
	public static function is_weekend( $date ) {
		$days = array_map( 'intval', (array) apply_filters( 'tbk_hotel_weekend_nights', array( 5, 6 ) ) ); // Fri, Sat nights.
		return in_array( (int) gmdate( 'w', strtotime( $date . ' 00:00:00 UTC' ) ), $days, true );
	}

	/**
	 * Rate overrides.
	 *
	 * @param int[]  $room_ids Rooms.
	 * @param string $from     First night.
	 * @param string $to       Last night (inclusive).
	 * @return array room_id => date => row
	 */
	public static function rates( $room_ids, $from, $to ) {
		global $wpdb;
		$ids = array_filter( array_map( 'absint', (array) $room_ids ) );
		if ( ! $ids ) {
			return array();
		}
		$t    = self::table( 'rates' );
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$t} WHERE room_type_id IN (" . implode( ',', $ids ) . ') AND rate_date BETWEEN %s AND %s', $from, $to ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[ (int) $r->room_type_id ][ $r->rate_date ] = $r;
		}
		return $out;
	}

	/**
	 * Set price / rooms on sale / closed for a date range.
	 *
	 * @param int   $room_id Room type.
	 * @param array $args    from, to, weekdays[], price, allotment, closed (yes|no|''), clear.
	 * @return int|WP_Error Nights changed.
	 */
	public static function set_rates( $room_id, $args ) {
		global $wpdb;
		$room = self::get_room( $room_id );
		$from = tbk_sanitize_date( isset( $args['from'] ) ? $args['from'] : '' );
		$to   = tbk_sanitize_date( isset( $args['to'] ) ? $args['to'] : '' );
		if ( ! $room || ! $from || ! $to || $to < $from ) {
			return new WP_Error( 'tbk_range', __( 'Please choose a valid date range.', 'tour-booking' ) );
		}
		$start = new DateTimeImmutable( $from );
		$end   = new DateTimeImmutable( $to );
		if ( $start->diff( $end )->days > 731 ) {
			return new WP_Error( 'tbk_range', __( 'The date range is too long (maximum 2 years).', 'tour-booking' ) );
		}
		$weekdays = isset( $args['weekdays'] ) && $args['weekdays'] ? array_map( 'intval', (array) $args['weekdays'] ) : range( 0, 6 );
		$t        = self::table( 'rates' );
		$clear    = ! empty( $args['clear'] );
		$changed  = 0;
		for ( $d = $start; $d <= $end; $d = $d->modify( '+1 day' ) ) {
			if ( ! in_array( (int) $d->format( 'w' ), $weekdays, true ) ) {
				continue;
			}
			$date = $d->format( 'Y-m-d' );
			if ( $clear ) {
				$wpdb->delete(
					$t,
					array(
						'room_type_id' => $room_id,
						'rate_date'    => $date,
					)
				);
				++$changed;
				continue;
			}
			$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$t} WHERE room_type_id = %d AND rate_date = %s", $room_id, $date ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$row      = array(
				'room_type_id' => $room_id,
				'rate_date'    => $date,
				'price'        => $existing ? $existing->price : null,
				'allotment'    => $existing ? $existing->allotment : null,
				'closed'       => $existing ? (int) $existing->closed : 0,
			);
			if ( isset( $args['price'] ) && '' !== $args['price'] ) {
				$row['price'] = tbk_sanitize_amount( $args['price'] );
			}
			if ( isset( $args['allotment'] ) && '' !== $args['allotment'] ) {
				$row['allotment'] = absint( $args['allotment'] );
			}
			if ( isset( $args['closed'] ) && in_array( $args['closed'], array( 'yes', 'no' ), true ) ) {
				$row['closed'] = 'yes' === $args['closed'] ? 1 : 0;
			}
			if ( $existing ) {
				$wpdb->update( $t, $row, array( 'id' => $existing->id ) );
			} else {
				$wpdb->insert( $t, $row );
			}
			++$changed;
		}
		return $changed;
	}

	/**
	 * Nightly price for a room on a date.
	 *
	 * @param object      $room Room.
	 * @param string      $date Y-m-d.
	 * @param object|null $rate Override row.
	 * @return float
	 */
	public static function night_price( $room, $date, $rate = null ) {
		if ( $rate && null !== $rate->price && '' !== $rate->price ) {
			return (float) $rate->price;
		}
		if ( null !== $room->weekend_price && self::is_weekend( $date ) ) {
			return (float) $room->weekend_price;
		}
		return (float) $room->base_price;
	}

	/* ------------------------------------------------------------------
	 * Availability
	 * ---------------------------------------------------------------- */

	/**
	 * Nights of a stay.
	 *
	 * @param string $check_in  Y-m-d.
	 * @param string $check_out Y-m-d.
	 * @return string[]
	 */
	public static function nights( $check_in, $check_out ) {
		$out = array();
		if ( ! $check_in || ! $check_out || $check_out <= $check_in ) {
			return $out;
		}
		$d   = new DateTimeImmutable( $check_in );
		$end = new DateTimeImmutable( $check_out );
		while ( $d < $end && count( $out ) < 366 ) {
			$out[] = $d->format( 'Y-m-d' );
			$d     = $d->modify( '+1 day' );
		}
		return $out;
	}

	/**
	 * Rooms already used per room type and night.
	 *
	 * @param int[]  $room_ids          Rooms.
	 * @param string $check_in          Y-m-d.
	 * @param string $check_out         Y-m-d.
	 * @param int    $exclude_booking   Booking to ignore.
	 * @return array room_id => date => used
	 */
	public static function used( $room_ids, $check_in, $check_out, $exclude_booking = 0 ) {
		global $wpdb;
		$ids = array_filter( array_map( 'absint', (array) $room_ids ) );
		if ( ! $ids ) {
			return array();
		}
		$l    = self::table( 'lines' );
		$b    = TBK_Bookings::table();
		$cond = TBK_Departures::occupying_condition( 'b' );
		$sql  = $wpdb->prepare(
			"SELECT r.room_type_id, r.check_in, r.check_out, r.rooms FROM {$l} r INNER JOIN {$b} b ON b.id = r.booking_id
			WHERE r.room_type_id IN (" . implode( ',', $ids ) . ") AND r.check_in < %s AND r.check_out > %s AND b.id <> %d AND {$cond}", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$check_out,
			$check_in,
			$exclude_booking
		);
		$out  = array();
		foreach ( (array) $wpdb->get_results( $sql ) as $row ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			foreach ( self::nights( max( $row->check_in, $check_in ), min( $row->check_out, $check_out ) ) as $night ) {
				$rid                  = (int) $row->room_type_id;
				$out[ $rid ][ $night ] = ( isset( $out[ $rid ][ $night ] ) ? $out[ $rid ][ $night ] : 0 ) + (int) $row->rooms;
			}
		}
		return $out;
	}

	/**
	 * Availability + price of room types for a stay.
	 *
	 * @param object[] $rooms           Room rows.
	 * @param string   $check_in        Y-m-d.
	 * @param string   $check_out       Y-m-d.
	 * @param int      $exclude_booking Booking to ignore.
	 * @return array room_id => [left, total, avg, nights => [date => [left, price, closed]]]
	 */
	public static function availability( $rooms, $check_in, $check_out, $exclude_booking = 0 ) {
		$nights = self::nights( $check_in, $check_out );
		if ( ! $nights || ! $rooms ) {
			return array();
		}
		$ids   = wp_list_pluck( $rooms, 'id' );
		$rates = self::rates( $ids, $check_in, end( $nights ) );
		$used  = self::used( $ids, $check_in, $check_out, $exclude_booking );
		$out   = array();
		foreach ( $rooms as $room ) {
			$left  = PHP_INT_MAX;
			$total = 0.0;
			$per   = array();
			foreach ( $nights as $night ) {
				$rate   = isset( $rates[ $room->id ][ $night ] ) ? $rates[ $room->id ][ $night ] : null;
				$allot  = ( $rate && null !== $rate->allotment ) ? (int) $rate->allotment : $room->quantity;
				$closed = $rate && (int) $rate->closed;
				$n_left = $closed ? 0 : max( 0, $allot - ( isset( $used[ $room->id ][ $night ] ) ? $used[ $room->id ][ $night ] : 0 ) );
				$price  = self::night_price( $room, $night, $rate );
				$left   = min( $left, $n_left );
				$total += $price;
				$per[ $night ] = array(
					'left'   => $n_left,
					'price'  => $price,
					'closed' => $closed,
				);
			}
			$out[ $room->id ] = array(
				'left'   => PHP_INT_MAX === $left ? 0 : $left,
				'total'  => tbk_round( $total ),
				'avg'    => tbk_round( $total / count( $nights ) ),
				'nights' => $per,
			);
		}
		return $out;
	}

	/**
	 * Lowest nightly price from now on (for listing cards / sorting).
	 *
	 * @param int $hotel_id Hotel.
	 */
	public static function refresh_cache( $hotel_id ) {
		$min = null;
		foreach ( self::rooms( $hotel_id ) as $room ) {
			if ( null !== $room->base_price && ( null === $min || $room->base_price < $min ) ) {
				$min = $room->base_price;
			}
		}
		update_post_meta( $hotel_id, '_tbk_price_from', null === $min ? '' : $min );
	}

	/**
	 * Hotels that can host a group for a stay.
	 *
	 * @param string $check_in  Y-m-d.
	 * @param string $check_out Y-m-d.
	 * @param int    $guests    Guests.
	 * @return int[]
	 */
	public static function hotels_available( $check_in, $check_out, $guests = 1 ) {
		global $wpdb;
		$t     = self::table( 'rooms' );
		$rooms = array_map( array( __CLASS__, 'hydrate_room' ), (array) $wpdb->get_results( "SELECT * FROM {$t} WHERE status = 'active'" ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$avail = self::availability( $rooms, $check_in, $check_out );
		$cap   = array();
		foreach ( $rooms as $room ) {
			$left = isset( $avail[ $room->id ] ) ? $avail[ $room->id ]['left'] : 0;
			$cap[ $room->hotel_id ] = ( isset( $cap[ $room->hotel_id ] ) ? $cap[ $room->hotel_id ] : 0 ) + $left * max( 1, $room->capacity + $room->max_extra_beds );
		}
		return array_keys(
			array_filter(
				$cap,
				static function ( $c ) use ( $guests ) {
					return $c >= $guests;
				}
			)
		);
	}

	/* ------------------------------------------------------------------
	 * Quotes
	 * ---------------------------------------------------------------- */

	/**
	 * Normalize room selection input: rooms[ID] = qty, beds[ID] = extra beds.
	 *
	 * @param array $raw Raw request.
	 * @return array [rooms => [id => qty], beds => [id => n]]
	 */
	public static function normalize_rooms( $raw ) {
		$rooms = array();
		$beds  = array();
		foreach ( (array) ( isset( $raw['rooms'] ) ? $raw['rooms'] : array() ) as $id => $qty ) {
			$qty = min( 50, absint( $qty ) );
			if ( $qty > 0 ) {
				$rooms[ absint( $id ) ] = $qty;
			}
		}
		foreach ( (array) ( isset( $raw['beds'] ) ? $raw['beds'] : array() ) as $id => $n ) {
			$n = min( 50, absint( $n ) );
			if ( $n > 0 && isset( $rooms[ absint( $id ) ] ) ) {
				$beds[ absint( $id ) ] = $n;
			}
		}
		return array(
			'rooms' => $rooms,
			'beds'  => $beds,
		);
	}

	/**
	 * Price a set of rooms for a stay.
	 *
	 * @param array  $sel             normalize_rooms() result.
	 * @param string $check_in        Y-m-d.
	 * @param string $check_out       Y-m-d.
	 * @param int[]  $allowed_hotels  Hotels the rooms must belong to.
	 * @param int    $exclude_booking Booking to ignore when counting availability.
	 * @return array lines, total, capacity, room_lines, errors
	 */
	public static function quote_rooms( $sel, $check_in, $check_out, $allowed_hotels, $exclude_booking = 0 ) {
		$out    = array(
			'lines'      => array(),
			'total'      => 0.0,
			'capacity'   => 0,
			'rooms'      => 0,
			'room_lines' => array(),
			'errors'     => array(),
		);
		$nights = self::nights( $check_in, $check_out );
		if ( ! $sel['rooms'] ) {
			return $out;
		}
		if ( ! $nights ) {
			$out['errors'][] = __( 'Please choose valid check-in and check-out dates.', 'tour-booking' );
			return $out;
		}
		$rooms = array();
		foreach ( array_keys( $sel['rooms'] ) as $rid ) {
			$room = self::get_room( $rid );
			if ( ! $room || 'active' !== $room->status || ! in_array( $room->hotel_id, array_map( 'intval', (array) $allowed_hotels ), true ) ) {
				$out['errors'][] = __( 'Invalid room selection.', 'tour-booking' );
				return $out;
			}
			$rooms[ $rid ] = $room;
		}
		$avail = self::availability( array_values( $rooms ), $check_in, $check_out, $exclude_booking );
		$n     = count( $nights );
		foreach ( $sel['rooms'] as $rid => $qty ) {
			$room = $rooms[ $rid ];
			$a    = $avail[ $rid ];
			if ( $a['left'] < $qty ) {
				$out['errors'][] = 0 === $a['left']
					/* translators: %s: room name */
					? sprintf( __( '%s is sold out for these dates.', 'tour-booking' ), $room->name )
					/* translators: 1: rooms left 2: room name */
					: sprintf( __( 'Only %1$d × %2$s left for these dates.', 'tour-booking' ), $a['left'], $room->name );
			}
			$beds      = isset( $sel['beds'][ $rid ] ) ? min( $sel['beds'][ $rid ], $room->max_extra_beds * $qty ) : 0;
			$hotel     = get_the_title( $room->hotel_id );
			$amount    = tbk_round( $a['total'] * $qty );
			$out['lines'][] = array(
				'key'    => 'room_' . $rid,
				/* translators: 1: room 2: hotel 3: nights */
				'label'  => sprintf( _n( '%1$s · %2$s (%3$d night)', '%1$s · %2$s (%3$d nights)', $n, 'tour-booking' ), $room->name, $hotel, $n ),
				'qty'    => $qty,
				'unit'   => $a['total'],
				'amount' => $amount,
			);
			$out['total'] += $amount;
			$bed_total = 0.0;
			if ( $beds > 0 ) {
				$bed_total      = tbk_round( (float) $room->extra_bed_price * $n * $beds );
				$out['lines'][] = array(
					'key'    => 'bed_' . $rid,
					/* translators: 1: room 2: nights */
					'label'  => sprintf( _n( 'Extra bed – %1$s (%2$d night)', 'Extra bed – %1$s (%2$d nights)', $n, 'tour-booking' ), $room->name, $n ),
					'qty'    => $beds,
					'unit'   => tbk_round( (float) $room->extra_bed_price * $n ),
					'amount' => $bed_total,
				);
				$out['total'] += $bed_total;
			}
			$out['capacity']    += $room->capacity * $qty + $beds;
			$out['rooms']       += $qty;
			$out['room_lines'][] = array(
				'room_type_id' => $rid,
				'hotel_id'     => $room->hotel_id,
				'check_in'     => $check_in,
				'check_out'    => $check_out,
				'rooms'        => $qty,
				'extra_beds'   => $beds,
				'amount'       => tbk_round( $amount + $bed_total ),
				'name'         => $room->name,
			);
		}
		$out['total'] = tbk_round( $out['total'] );
		return $out;
	}

	/**
	 * Full quote for a stand-alone hotel booking (same shape as TBK_Pricing::quote()).
	 *
	 * @param int   $hotel_id        Hotel.
	 * @param array $raw             check_in, check_out, adults, children, rooms[], beds[], pay_mode.
	 * @param int   $exclude_booking Booking to ignore.
	 * @return array
	 */
	public static function quote( $hotel_id, $raw, $exclude_booking = 0 ) {
		$check_in  = tbk_sanitize_date( isset( $raw['check_in'] ) ? $raw['check_in'] : '' );
		$check_out = tbk_sanitize_date( isset( $raw['check_out'] ) ? $raw['check_out'] : '' );
		$adults    = isset( $raw['adults'] ) ? min( 99, absint( $raw['adults'] ) ) : 2;
		$children  = isset( $raw['children'] ) ? min( 99, absint( $raw['children'] ) ) : 0;
		$sel       = self::normalize_rooms( $raw );
		$errors    = array();
		$nights    = self::nights( $check_in, $check_out );

		if ( ! $nights ) {
			$errors[] = __( 'Please choose valid check-in and check-out dates.', 'tour-booking' );
		} elseif ( $check_in < tbk_today() ) {
			$errors[] = __( 'Check-in date is in the past.', 'tour-booking' );
		} else {
			$min = max( 1, (int) tbk_get_tour_meta( $hotel_id, 'min_nights', 1 ) );
			$max = (int) tbk_get_tour_meta( $hotel_id, 'max_nights', 0 );
			if ( count( $nights ) < $min ) {
				/* translators: %d: nights */
				$errors[] = sprintf( _n( 'Minimum stay is %d night.', 'Minimum stay is %d nights.', $min, 'tour-booking' ), $min );
			}
			if ( $max && count( $nights ) > $max ) {
				/* translators: %d: nights */
				$errors[] = sprintf( _n( 'Maximum stay is %d night.', 'Maximum stay is %d nights.', $max, 'tour-booking' ), $max );
			}
		}
		if ( $adults < 1 ) {
			$errors[] = __( 'At least one adult is required.', 'tour-booking' );
		}
		$rq = self::quote_rooms( $sel, $check_in, $check_out, array( $hotel_id ), $exclude_booking );
		$errors = array_merge( $errors, $rq['errors'] );
		if ( ! $sel['rooms'] ) {
			$errors[] = __( 'Please choose at least one room.', 'tour-booking' );
		} elseif ( $rq['capacity'] < $adults + $children ) {
			/* translators: %d: guests */
			$errors[] = sprintf( __( 'The selected rooms do not fit %d guests. Add a room or an extra bed.', 'tour-booking' ), $adults + $children );
		}
		$total   = $rq['total'];
		$deposit = TBK_Pricing::deposit_amount( $hotel_id, $total, $sel['rooms'] ? array_sum( $sel['rooms'] ) : 1 );
		$mode    = isset( $raw['pay_mode'] ) && 'deposit' === $raw['pay_mode'] ? 'deposit' : 'full';
		if ( $deposit <= 0 ) {
			$mode = 'full';
		} elseif ( 'yes' === tbk_get_tour_meta( $hotel_id, 'deposit_only', 'no' ) ) {
			$mode = 'deposit';
		}
		$due = 'deposit' === $mode ? $deposit : $total;

		$quote = array(
			'input'        => array(
				'adults'    => $adults,
				'children'  => $children,
				'infants'   => 0,
				'check_in'  => $check_in,
				'check_out' => $check_out,
			),
			'lines'        => $rq['lines'],
			'total'        => $total,
			'deposit'      => $deposit,
			'pay_mode'     => $mode,
			'due_now'      => tbk_round( $due ),
			'balance'      => tbk_round( $total - $due ),
			'seats'        => 0,
			'guests'       => $adults + $children,
			'nights'       => count( $nights ),
			'pickup_label' => '',
			'extras'       => array(),
			'room_lines'   => $rq['room_lines'],
			'errors'       => array_values( array_unique( $errors ) ),
		);
		return apply_filters( 'tbk_hotel_quote', $quote, $hotel_id, $raw );
	}

	/* ------------------------------------------------------------------
	 * Tour + hotel
	 * ---------------------------------------------------------------- */

	/**
	 * Hotels linked to a tour.
	 *
	 * @param int $tour_id Tour.
	 * @return int[]
	 */
	public static function tour_hotels( $tour_id ) {
		if ( ! self::enabled() || 'none' === tbk_get_tour_meta( $tour_id, 'hotel_mode', 'none' ) ) {
			return array();
		}
		$ids = array_filter( array_map( 'absint', explode( ',', (string) tbk_get_tour_meta( $tour_id, 'hotel_ids' ) ) ) );
		return array_values(
			array_filter(
				$ids,
				static function ( $id ) {
					return self::POST_TYPE === get_post_type( $id ) && 'publish' === get_post_status( $id );
				}
			)
		);
	}

	/**
	 * Hotel stay dates for a tour departure.
	 *
	 * @param int    $tour_id Tour.
	 * @param string $date    Departure date.
	 * @return array [check_in, check_out]
	 */
	public static function tour_stay( $tour_id, $date ) {
		$offset = (int) tbk_get_tour_meta( $tour_id, 'hotel_checkin_offset', 0 );
		$nights = tbk_get_tour_meta( $tour_id, 'hotel_nights' );
		$nights = '' !== $nights ? (int) $nights : (int) tbk_get_tour_meta( $tour_id, 'duration_nights', 1 );
		$nights = max( 1, $nights );
		$in     = ( new DateTimeImmutable( $date ) )->modify( '+' . $offset . ' days' );
		return array( $in->format( 'Y-m-d' ), $in->modify( '+' . $nights . ' days' )->format( 'Y-m-d' ) );
	}

	/* ------------------------------------------------------------------
	 * Booking lines
	 * ---------------------------------------------------------------- */

	/**
	 * Room lines of a booking.
	 *
	 * @param int $booking_id Booking.
	 * @return array
	 */
	public static function lines( $booking_id ) {
		global $wpdb;
		$l = self::table( 'lines' );
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$l} WHERE booking_id = %d ORDER BY id", $booking_id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	}

	/**
	 * Replace room lines of a booking.
	 *
	 * @param int   $booking_id Booking.
	 * @param array $lines      Lines from quote_rooms().
	 */
	public static function save_lines( $booking_id, $lines ) {
		global $wpdb;
		$l = self::table( 'lines' );
		$wpdb->delete( $l, array( 'booking_id' => $booking_id ) );
		foreach ( $lines as $line ) {
			$wpdb->insert(
				$l,
				array(
					'booking_id'   => $booking_id,
					'room_type_id' => $line['room_type_id'],
					'hotel_id'     => $line['hotel_id'],
					'check_in'     => $line['check_in'],
					'check_out'    => $line['check_out'],
					'rooms'        => $line['rooms'],
					'extra_beds'   => $line['extra_beds'],
					'amount'       => $line['amount'],
				)
			);
		}
	}

	/**
	 * Shift room lines by N days (tour rescheduled).
	 *
	 * @param int $booking_id Booking.
	 * @param int $days       Days.
	 */
	public static function shift_lines( $booking_id, $days ) {
		global $wpdb;
		if ( ! $days ) {
			return;
		}
		foreach ( self::lines( $booking_id ) as $line ) {
			$wpdb->update(
				self::table( 'lines' ),
				array(
					'check_in'  => ( new DateTimeImmutable( $line->check_in ) )->modify( sprintf( '%+d days', $days ) )->format( 'Y-m-d' ),
					'check_out' => ( new DateTimeImmutable( $line->check_out ) )->modify( sprintf( '%+d days', $days ) )->format( 'Y-m-d' ),
				),
				array( 'id' => $line->id )
			);
		}
	}

	/**
	 * Do the booking's rooms still fit (ignoring the booking itself)?
	 *
	 * @param int $booking_id Booking.
	 * @return bool
	 */
	public static function lines_fit( $booking_id ) {
		foreach ( self::lines( $booking_id ) as $line ) {
			$room = self::get_room( $line->room_type_id );
			if ( ! $room ) {
				return false;
			}
			$a = self::availability( array( $room ), $line->check_in, $line->check_out, $booking_id );
			if ( empty( $a[ $room->id ] ) || $a[ $room->id ]['left'] < (int) $line->rooms ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Room type IDs of a booking.
	 *
	 * @param int $booking_id Booking.
	 * @return int[]
	 */
	public static function line_room_ids( $booking_id ) {
		return array_map( 'intval', wp_list_pluck( self::lines( $booking_id ), 'room_type_id' ) );
	}

	/**
	 * Human summary of a booking's rooms, e.g. "2 × Deluxe (Hotel A) · 20/12 → 22/12".
	 *
	 * @param int  $booking_id Booking.
	 * @param bool $with_dates Include dates.
	 * @return string[]
	 */
	public static function lines_labels( $booking_id, $with_dates = true ) {
		$out = array();
		foreach ( self::lines( $booking_id ) as $line ) {
			$room  = self::get_room( $line->room_type_id );
			$label = (int) $line->rooms . ' × ' . ( $room ? $room->name : '#' . $line->room_type_id ) . ' (' . get_the_title( $line->hotel_id ) . ')';
			if ( (int) $line->extra_beds ) {
				/* translators: %d: extra beds */
				$label .= ' + ' . sprintf( _n( '%d extra bed', '%d extra beds', (int) $line->extra_beds, 'tour-booking' ), (int) $line->extra_beds );
			}
			if ( $with_dates ) {
				$label .= ' · ' . tbk_format_date( $line->check_in, 'd/m' ) . ' → ' . tbk_format_date( $line->check_out, 'd/m' );
			}
			$out[] = $label;
		}
		return $out;
	}

	/**
	 * Stay dates of a booking (min check-in, max check-out).
	 *
	 * @param int $booking_id Booking.
	 * @return array [check_in, check_out]|null
	 */
	public static function stay( $booking_id ) {
		$lines = self::lines( $booking_id );
		if ( ! $lines ) {
			return null;
		}
		return array( min( wp_list_pluck( $lines, 'check_in' ) ), max( wp_list_pluck( $lines, 'check_out' ) ) );
	}

	/**
	 * Hotel data for templates.
	 *
	 * @param int $hotel_id Hotel.
	 * @return array
	 */
	public static function get_hotel( $hotel_id ) {
		$gallery = array_filter( array_map( 'absint', explode( ',', (string) tbk_get_tour_meta( $hotel_id, 'gallery' ) ) ) );
		if ( ! $gallery && has_post_thumbnail( $hotel_id ) ) {
			$gallery = array( get_post_thumbnail_id( $hotel_id ) );
		}
		$data = array(
			'id'                  => $hotel_id,
			'title'               => get_the_title( $hotel_id ),
			'url'                 => get_permalink( $hotel_id ),
			'stars'               => (int) tbk_get_tour_meta( $hotel_id, 'stars', 0 ),
			'address'             => tbk_get_tour_meta( $hotel_id, 'address' ),
			'destination'         => tbk_term_list( $hotel_id, 'tbk_destination' ),
			'checkin_time'        => tbk_get_tour_meta( $hotel_id, 'checkin_time', '14:00' ),
			'checkout_time'       => tbk_get_tour_meta( $hotel_id, 'checkout_time', '12:00' ),
			'gallery'             => array_values( $gallery ),
			'highlights'          => tbk_lines( tbk_get_tour_meta( $hotel_id, 'highlights' ) ),
			'amenities'           => tbk_lines( tbk_get_tour_meta( $hotel_id, 'amenities' ) ),
			'meeting_info'        => tbk_get_tour_meta( $hotel_id, 'meeting_info' ),
			'cancellation_policy' => tbk_get_tour_meta( $hotel_id, 'cancellation_policy' ),
			'faq'                 => (array) tbk_get_tour_meta( $hotel_id, 'faq', array() ),
			'map'                 => tbk_get_tour_meta( $hotel_id, 'map_url' ),
			'price_from'          => get_post_meta( $hotel_id, '_tbk_price_from', true ),
			'rooms'               => self::rooms( $hotel_id ),
			'min_nights'          => max( 1, (int) tbk_get_tour_meta( $hotel_id, 'min_nights', 1 ) ),
		);
		return apply_filters( 'tbk_hotel_data', $data, $hotel_id );
	}

	/**
	 * Room data for JS.
	 *
	 * @param object     $room  Room.
	 * @param array|null $avail Availability entry.
	 * @return array
	 */
	public static function room_public( $room, $avail = null ) {
		return array(
			'id'          => $room->id,
			'hotelId'     => $room->hotel_id,
			'hotel'       => get_the_title( $room->hotel_id ),
			'name'        => $room->name,
			'beds'        => $room->beds,
			'size'        => $room->size,
			'maxAdults'   => $room->max_adults,
			'maxChildren' => $room->max_children,
			'maxBeds'     => $room->max_extra_beds,
			'bedPrice'    => $room->extra_bed_price ? tbk_price_text( $room->extra_bed_price ) : '',
			'image'       => $room->image_id ? wp_get_attachment_image_url( $room->image_id, 'medium' ) : '',
			'left'        => $avail ? $avail['left'] : null,
			'total'       => $avail ? $avail['total'] : null,
			'totalLabel'  => $avail ? tbk_price_text( $avail['total'] ) : '',
			'avgLabel'    => $avail ? tbk_price_text( $avail['avg'] ) : tbk_price_text( (float) $room->base_price ),
		);
	}
}
