<?php
/**
 * Departures repository.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Departures.
 */
class TBK_Departures {

	/**
	 * Booking statuses that always occupy seats.
	 */
	const OCCUPYING = array( 'confirmed', 'completed' );

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		return TBK_Installer::table( 'departures' );
	}

	/**
	 * SQL condition (on bookings table alias b) for bookings that occupy seats right now.
	 *
	 * @param string $alias Alias.
	 * @return string Prepared SQL fragment.
	 */
	public static function occupying_condition( $alias = 'b' ) {
		global $wpdb;
		$a = preg_replace( '/[^a-z_]/i', '', $alias );
		return $wpdb->prepare(
			"( {$a}.status IN ('confirmed','completed') OR ( {$a}.status IN ('held','pending') AND ( {$a}.hold_expires IS NULL OR {$a}.hold_expires > %s ) ) )", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			tbk_utc_now()
		);
	}

	/**
	 * Get a departure.
	 *
	 * @param int $id ID.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = self::table();
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $row ? self::hydrate( array( $row ) )[0] : null;
	}

	/**
	 * Query departures.
	 *
	 * @param array $args tour_id, from, to, status, bookable_only, limit, order.
	 * @return array
	 */
	public static function query( $args = array() ) {
		global $wpdb;
		$args  = wp_parse_args(
			$args,
			array(
				'tour_id'       => 0,
				'from'          => '',
				'to'            => '',
				'status'        => '',
				'bookable_only' => false,
				'limit'         => 0,
				'offset'        => 0,
				'order'         => 'ASC',
			)
		);
		$table = self::table();
		$where = array( '1=1' );
		if ( $args['tour_id'] ) {
			$ids     = array_map( 'absint', (array) $args['tour_id'] );
			$where[] = 'tour_id IN (' . implode( ',', $ids ) . ')';
		}
		if ( $args['from'] ) {
			$where[] = $wpdb->prepare( 'start_date >= %s', $args['from'] );
		}
		if ( $args['to'] ) {
			$where[] = $wpdb->prepare( 'start_date <= %s', $args['to'] );
		}
		if ( $args['status'] ) {
			$where[] = $wpdb->prepare( 'status = %s', $args['status'] );
		}
		$order = 'DESC' === strtoupper( $args['order'] ) ? 'DESC' : 'ASC';
		$sql   = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . " ORDER BY start_date {$order}, start_time {$order}, id {$order}";
		if ( $args['limit'] ) {
			$sql .= $wpdb->prepare( ' LIMIT %d OFFSET %d', $args['limit'], $args['offset'] );
		}
		$rows = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$rows = self::hydrate( $rows );
		if ( $args['bookable_only'] ) {
			$rows = array_values( array_filter( $rows, array( __CLASS__, 'is_bookable' ) ) );
		}
		return $rows;
	}

	/**
	 * Count departures.
	 *
	 * @param array $args Same as query (tour_id, from, to, status).
	 * @return int
	 */
	public static function count( $args = array() ) {
		global $wpdb;
		$table = self::table();
		$where = array( '1=1' );
		if ( ! empty( $args['tour_id'] ) ) {
			$where[] = $wpdb->prepare( 'tour_id = %d', $args['tour_id'] );
		}
		if ( ! empty( $args['from'] ) ) {
			$where[] = $wpdb->prepare( 'start_date >= %s', $args['from'] );
		}
		if ( ! empty( $args['to'] ) ) {
			$where[] = $wpdb->prepare( 'start_date <= %s', $args['to'] );
		}
		if ( ! empty( $args['status'] ) ) {
			$where[] = $wpdb->prepare( 'status = %s', $args['status'] );
		}
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table} WHERE " . implode( ' AND ', $where ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	}

	/**
	 * Add seat usage + effective prices to rows.
	 *
	 * @param array $rows Rows.
	 * @return array
	 */
	public static function hydrate( $rows ) {
		if ( empty( $rows ) ) {
			return array();
		}
		$used = self::used_seats( wp_list_pluck( $rows, 'id' ) );
		foreach ( $rows as $row ) {
			$row->id           = (int) $row->id;
			$row->tour_id      = (int) $row->tour_id;
			$row->capacity     = (int) $row->capacity;
			$row->seats_used   = isset( $used[ $row->id ] ) ? $used[ $row->id ]['used'] : 0;
			$row->seats_held   = isset( $used[ $row->id ] ) ? $used[ $row->id ]['held'] : 0;
			$row->seats_booked = $row->seats_used - $row->seats_held;
			$row->seats_left   = max( 0, $row->capacity - $row->seats_used );
			foreach ( array( 'adult', 'child', 'infant' ) as $type ) {
				$row->{'effective_price_' . $type} = self::price( $row, $type );
			}
		}
		return $rows;
	}

	/**
	 * Seats used per departure.
	 *
	 * @param int[] $ids Departure IDs.
	 * @return array id => [used, held]
	 */
	public static function used_seats( $ids ) {
		global $wpdb;
		$ids = array_filter( array_map( 'absint', (array) $ids ) );
		if ( ! $ids ) {
			return array();
		}
		$bookings = TBK_Installer::table( 'bookings' );
		$cond     = self::occupying_condition( 'b' );
		$sql      = "SELECT b.departure_id, SUM(b.seats) AS used, SUM(CASE WHEN b.status IN ('held','pending') THEN b.seats ELSE 0 END) AS held
			FROM {$bookings} b WHERE b.departure_id IN (" . implode( ',', $ids ) . ") AND {$cond} GROUP BY b.departure_id";
		$out      = array();
		foreach ( (array) $wpdb->get_results( $sql ) as $r ) { // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$out[ (int) $r->departure_id ] = array(
				'used' => (int) $r->used,
				'held' => (int) $r->held,
			);
		}
		return $out;
	}

	/**
	 * Effective price for a guest type.
	 *
	 * @param object $departure Departure.
	 * @param string $type      adult|child|infant.
	 * @return float
	 */
	public static function price( $departure, $type ) {
		$col = 'price_' . $type;
		if ( isset( $departure->$col ) && null !== $departure->$col && '' !== $departure->$col ) {
			return (float) $departure->$col;
		}
		return (float) tbk_get_tour_meta( $departure->tour_id, 'price_' . $type, 0 );
	}

	/**
	 * Departure start as DateTimeImmutable in site TZ.
	 *
	 * @param object $departure Departure.
	 * @return DateTimeImmutable
	 */
	public static function start_datetime( $departure ) {
		$time = $departure->start_time ? $departure->start_time : '00:00';
		return new DateTimeImmutable( $departure->start_date . ' ' . $time, wp_timezone() );
	}

	/**
	 * Cutoff hours for a departure.
	 *
	 * @param object $departure Departure.
	 * @return int
	 */
	public static function cutoff_hours( $departure ) {
		if ( null !== $departure->cutoff_hours && '' !== $departure->cutoff_hours ) {
			return (int) $departure->cutoff_hours;
		}
		$tour = tbk_get_tour_meta( $departure->tour_id, 'cutoff_hours' );
		return '' !== $tour ? (int) $tour : (int) tbk_get_option( 'default_cutoff_hours' );
	}

	/**
	 * Booking deadline timestamp.
	 *
	 * @param object $departure Departure.
	 * @return int
	 */
	public static function deadline( $departure ) {
		return self::start_datetime( $departure )->getTimestamp() - self::cutoff_hours( $departure ) * HOUR_IN_SECONDS;
	}

	/**
	 * Can this departure accept new bookings?
	 *
	 * @param object $departure Hydrated departure.
	 * @param int    $seats     Seats requested.
	 * @return bool
	 */
	public static function is_bookable( $departure, $seats = 1 ) {
		if ( ! $departure || 'open' !== $departure->status ) {
			return false;
		}
		if ( time() > self::deadline( $departure ) ) {
			return false;
		}
		return $departure->seats_left >= max( 1, (int) $seats );
	}

	/**
	 * Human availability state.
	 *
	 * @param object $departure Hydrated departure.
	 * @return string open|few|full|closed
	 */
	public static function availability_state( $departure ) {
		if ( 'open' !== $departure->status || time() > self::deadline( $departure ) ) {
			return 'closed';
		}
		if ( $departure->seats_left <= 0 ) {
			return 'full';
		}
		$few = (int) apply_filters( 'tbk_few_seats_threshold', 5, $departure );
		return $departure->seats_left <= $few ? 'few' : 'open';
	}

	/**
	 * Insert or update.
	 *
	 * @param array $data Data (id for update).
	 * @return int|WP_Error ID.
	 */
	public static function save( $data ) {
		global $wpdb;
		$table = self::table();
		$id    = isset( $data['id'] ) ? absint( $data['id'] ) : 0;
		$row   = array();

		if ( isset( $data['tour_id'] ) ) {
			$row['tour_id'] = absint( $data['tour_id'] );
		}
		if ( isset( $data['start_date'] ) ) {
			$row['start_date'] = tbk_sanitize_date( $data['start_date'] );
			if ( ! $row['start_date'] ) {
				return new WP_Error( 'tbk_date', __( 'Invalid date.', 'tour-booking' ) );
			}
		}
		if ( isset( $data['start_time'] ) ) {
			$row['start_time'] = tbk_sanitize_time( $data['start_time'] );
		}
		if ( isset( $data['capacity'] ) ) {
			$row['capacity'] = absint( $data['capacity'] );
		}
		foreach ( array( 'price_adult', 'price_child', 'price_infant' ) as $col ) {
			if ( array_key_exists( $col, $data ) ) {
				$row[ $col ] = ( '' === $data[ $col ] || null === $data[ $col ] ) ? null : tbk_sanitize_amount( $data[ $col ] );
			}
		}
		if ( array_key_exists( 'cutoff_hours', $data ) ) {
			$row['cutoff_hours'] = ( '' === $data['cutoff_hours'] || null === $data['cutoff_hours'] ) ? null : absint( $data['cutoff_hours'] );
		}
		if ( isset( $data['status'] ) ) {
			$row['status'] = in_array( $data['status'], array( 'open', 'closed', 'cancelled' ), true ) ? $data['status'] : 'open';
		}
		if ( isset( $data['label'] ) ) {
			$row['label'] = sanitize_text_field( $data['label'] );
		}
		if ( isset( $data['note'] ) ) {
			$row['note'] = sanitize_textarea_field( $data['note'] );
		}
		$row['updated_at'] = current_time( 'mysql', true );

		if ( $id ) {
			$existing = self::get( $id );
			if ( ! $existing ) {
				return new WP_Error( 'tbk_missing', __( 'Departure not found.', 'tour-booking' ) );
			}
			if ( isset( $row['capacity'] ) && $row['capacity'] < $existing->seats_used ) {
				return new WP_Error(
					'tbk_capacity',
					/* translators: %d: seats already booked/held */
					sprintf( __( 'Capacity cannot be lower than the %d seats already booked or held.', 'tour-booking' ), $existing->seats_used )
				);
			}
			$wpdb->update( $table, $row, array( 'id' => $id ) );
			$tour_id = $existing->tour_id;
		} else {
			if ( empty( $row['tour_id'] ) || empty( $row['start_date'] ) ) {
				return new WP_Error( 'tbk_required', __( 'Tour and date are required.', 'tour-booking' ) );
			}
			$row = wp_parse_args(
				$row,
				array(
					'start_time' => '',
					'capacity'   => self::default_capacity( $row['tour_id'] ),
					'status'     => 'open',
					'label'      => '',
				)
			);
			$row['created_at'] = $row['updated_at'];
			$wpdb->insert( $table, $row );
			$id      = (int) $wpdb->insert_id;
			$tour_id = $row['tour_id'];
		}
		self::refresh_tour_cache( $tour_id );
		do_action( 'tbk_departure_saved', $id, $tour_id );
		return $id;
	}

	/**
	 * Default capacity for a tour.
	 *
	 * @param int $tour_id Tour.
	 * @return int
	 */
	public static function default_capacity( $tour_id ) {
		$cap = tbk_get_tour_meta( $tour_id, 'default_capacity' );
		return '' !== $cap ? (int) $cap : (int) tbk_get_option( 'default_capacity' );
	}

	/**
	 * Delete a departure if it has no bookings.
	 *
	 * @param int $id ID.
	 * @return true|WP_Error
	 */
	public static function delete( $id ) {
		global $wpdb;
		$dep = self::get( $id );
		if ( ! $dep ) {
			return new WP_Error( 'tbk_missing', __( 'Departure not found.', 'tour-booking' ) );
		}
		$bookings = TBK_Installer::table( 'bookings' );
		$count    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$bookings} WHERE departure_id = %d AND status NOT IN ('expired','cancelled')", $id ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		if ( $count ) {
			return new WP_Error( 'tbk_has_bookings', __( 'This departure has bookings. Close or cancel it instead of deleting.', 'tour-booking' ) );
		}
		$wpdb->delete( self::table(), array( 'id' => $id ) );
		self::refresh_tour_cache( $dep->tour_id );
		return true;
	}

	/**
	 * Generate recurring departures.
	 *
	 * @param int   $tour_id Tour.
	 * @param array $args    from, to, weekdays[], time, capacity, price_*, cutoff_hours.
	 * @return array|WP_Error [created, skipped]
	 */
	public static function generate( $tour_id, $args ) {
		global $wpdb;
		$from = tbk_sanitize_date( isset( $args['from'] ) ? $args['from'] : '' );
		$to   = tbk_sanitize_date( isset( $args['to'] ) ? $args['to'] : '' );
		if ( ! $from || ! $to || $to < $from ) {
			return new WP_Error( 'tbk_range', __( 'Please choose a valid date range.', 'tour-booking' ) );
		}
		$weekdays = array_map( 'intval', isset( $args['weekdays'] ) ? (array) $args['weekdays'] : array() );
		if ( ! $weekdays ) {
			return new WP_Error( 'tbk_weekdays', __( 'Choose at least one weekday.', 'tour-booking' ) );
		}
		$max_days = (int) apply_filters( 'tbk_generate_max_days', 731 );
		$start    = new DateTimeImmutable( $from, wp_timezone() );
		$end      = new DateTimeImmutable( $to, wp_timezone() );
		if ( $start->diff( $end )->days > $max_days ) {
			return new WP_Error( 'tbk_range', __( 'The date range is too long (maximum 2 years).', 'tour-booking' ) );
		}
		$time    = tbk_sanitize_time( isset( $args['time'] ) ? $args['time'] : '' );
		$table   = self::table();
		$created = 0;
		$skipped = 0;
		for ( $d = $start; $d <= $end; $d = $d->modify( '+1 day' ) ) {
			if ( ! in_array( (int) $d->format( 'w' ), $weekdays, true ) ) {
				continue;
			}
			$date   = $d->format( 'Y-m-d' );
			$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$table} WHERE tour_id = %d AND start_date = %s AND start_time = %s", $tour_id, $date, $time ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			if ( $exists ) {
				++$skipped;
				continue;
			}
			$res = self::save(
				array(
					'tour_id'      => $tour_id,
					'start_date'   => $date,
					'start_time'   => $time,
					'capacity'     => isset( $args['capacity'] ) && '' !== $args['capacity'] ? $args['capacity'] : self::default_capacity( $tour_id ),
					'price_adult'  => isset( $args['price_adult'] ) ? $args['price_adult'] : '',
					'price_child'  => isset( $args['price_child'] ) ? $args['price_child'] : '',
					'price_infant' => isset( $args['price_infant'] ) ? $args['price_infant'] : '',
					'cutoff_hours' => isset( $args['cutoff_hours'] ) ? $args['cutoff_hours'] : '',
					'status'       => 'open',
				)
			);
			if ( ! is_wp_error( $res ) ) {
				++$created;
			}
		}
		self::refresh_tour_cache( $tour_id );
		return array(
			'created' => $created,
			'skipped' => $skipped,
		);
	}

	/**
	 * Recompute "price from" and "next departure" meta used by listings/sorting.
	 *
	 * @param int $tour_id Tour.
	 */
	public static function refresh_tour_cache( $tour_id ) {
		$tour_id = absint( $tour_id );
		if ( ! $tour_id ) {
			return;
		}
		$deps     = self::query(
			array(
				'tour_id'       => $tour_id,
				'from'          => tbk_today(),
				'status'        => 'open',
				'bookable_only' => true,
			)
		);
		$min      = null;
		$next     = '';
		$next_left = 0;
		foreach ( $deps as $dep ) {
			$p = $dep->effective_price_adult;
			if ( null === $min || $p < $min ) {
				$min = $p;
			}
			if ( ! $next ) {
				$next      = $dep->start_date;
				$next_left = $dep->seats_left;
			}
		}
		if ( null === $min ) {
			$base = tbk_get_tour_meta( $tour_id, 'price_adult' );
			$min  = '' !== $base ? (float) $base : '';
		}
		update_post_meta( $tour_id, '_tbk_price_from', $min );
		update_post_meta( $tour_id, '_tbk_next_departure', $next );
		update_post_meta( $tour_id, '_tbk_next_seats_left', $next_left );
		update_post_meta( $tour_id, '_tbk_duration_days', (int) tbk_get_tour_meta( $tour_id, 'duration_days', 0 ) );
	}

	/**
	 * Tour IDs that have a bookable departure in a date window with enough seats.
	 *
	 * @param string $from  Y-m-d.
	 * @param string $to    Y-m-d.
	 * @param int    $seats Seats.
	 * @return int[]
	 */
	public static function tours_available_between( $from, $to, $seats = 1 ) {
		$deps = self::query(
			array(
				'from'   => $from,
				'to'     => $to,
				'status' => 'open',
			)
		);
		$ids = array();
		foreach ( $deps as $dep ) {
			if ( self::is_bookable( $dep, $seats ) ) {
				$ids[ $dep->tour_id ] = $dep->tour_id;
			}
		}
		return array_values( $ids );
	}

	/**
	 * Public representation for JS.
	 *
	 * @param object $dep Hydrated departure.
	 * @return array
	 */
	public static function to_public( $dep ) {
		return array(
			'id'         => $dep->id,
			'date'       => $dep->start_date,
			'time'       => $dep->start_time,
			'dateLabel'  => tbk_format_date_long( $dep->start_date ),
			'label'      => $dep->label,
			'seatsLeft'  => $dep->seats_left,
			'state'      => self::availability_state( $dep ),
			'prices'     => array(
				'adult'  => $dep->effective_price_adult,
				'child'  => $dep->effective_price_child,
				'infant' => $dep->effective_price_infant,
			),
			'priceLabel' => tbk_price_text( $dep->effective_price_adult ),
			'priceLabels' => array(
				'adult'  => tbk_price_text( $dep->effective_price_adult ),
				'child'  => tbk_price_text( $dep->effective_price_child ),
				'infant' => tbk_price_text( $dep->effective_price_infant ),
			),
		);
	}
}
