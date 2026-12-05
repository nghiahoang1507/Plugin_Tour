<?php
/**
 * Price calculation (always re-run on the server).
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pricing.
 */
class TBK_Pricing {

	/**
	 * Normalize raw request input.
	 *
	 * @param array $raw Raw input.
	 * @return array
	 */
	public static function normalize_input( $raw ) {
		$extras = array();
		if ( ! empty( $raw['extras'] ) && is_array( $raw['extras'] ) ) {
			foreach ( $raw['extras'] as $id => $qty ) {
				$qty = absint( $qty );
				if ( $qty > 0 ) {
					$extras[ sanitize_key( $id ) ] = min( $qty, 99 );
				}
			}
		}
		return array(
			'adults'   => isset( $raw['adults'] ) ? min( 999, absint( $raw['adults'] ) ) : 1,
			'children' => isset( $raw['children'] ) ? min( 999, absint( $raw['children'] ) ) : 0,
			'infants'  => isset( $raw['infants'] ) ? min( 999, absint( $raw['infants'] ) ) : 0,
			'pickup'   => isset( $raw['pickup'] ) && '' !== $raw['pickup'] ? absint( $raw['pickup'] ) : -1,
			'extras'   => $extras,
			'pay_mode' => isset( $raw['pay_mode'] ) && 'deposit' === $raw['pay_mode'] ? 'deposit' : 'full',
		);
	}

	/**
	 * Seats required for a guest mix.
	 *
	 * @param int   $tour_id Tour.
	 * @param array $in      Normalized input.
	 * @return int
	 */
	public static function seats_needed( $tour_id, $in ) {
		$seats = $in['adults'];
		if ( 'no' !== tbk_get_tour_meta( $tour_id, 'child_seat', 'yes' ) ) {
			$seats += $in['children'];
		}
		if ( 'yes' === tbk_get_tour_meta( $tour_id, 'infant_seat', 'no' ) ) {
			$seats += $in['infants'];
		}
		return (int) apply_filters( 'tbk_seats_needed', $seats, $tour_id, $in );
	}

	/**
	 * Build a quote.
	 *
	 * @param int         $tour_id   Tour.
	 * @param object|null $departure Hydrated departure or null (private request estimate).
	 * @param array       $raw       Raw input.
	 * @param int         $exclude_booking Booking ignored when counting rooms.
	 * @return array
	 */
	public static function quote( $tour_id, $departure, $raw, $exclude_booking = 0 ) {
		$in     = self::normalize_input( $raw );
		$types  = tbk_guest_types( $tour_id );
		$lines  = array();
		$errors = array();
		$total  = 0.0;

		$guests = $in['adults'] + $in['children'] + $in['infants'];
		$payers = $in['adults'] + $in['children'];

		$min_adults = (int) apply_filters( 'tbk_min_adults', 1, $tour_id );
		if ( $in['adults'] < $min_adults ) {
			$errors[] = __( 'At least one adult is required.', 'tour-booking' );
		}
		$min = (int) tbk_get_tour_meta( $tour_id, 'min_guests', 1 );
		$max = (int) tbk_get_tour_meta( $tour_id, 'max_guests', 0 );
		if ( $min && $guests < $min ) {
			/* translators: %d: minimum guests */
			$errors[] = sprintf( __( 'This tour requires at least %d guests per booking.', 'tour-booking' ), $min );
		}
		if ( $max && $guests > $max ) {
			/* translators: %d: maximum guests */
			$errors[] = sprintf( __( 'Maximum %d guests per booking.', 'tour-booking' ), $max );
		}

		foreach ( array(
			'adult'  => $in['adults'],
			'child'  => $in['children'],
			'infant' => $in['infants'],
		) as $type => $qty ) {
			if ( $qty <= 0 ) {
				continue;
			}
			$unit = $departure ? TBK_Departures::price( $departure, $type ) : (float) tbk_get_tour_meta( $tour_id, 'price_' . $type, 0 );
			$amt  = tbk_round( $unit * $qty );
			$lines[] = array(
				'key'    => $type,
				'label'  => $types[ $type ],
				'qty'    => $qty,
				'unit'   => $unit,
				'amount' => $amt,
			);
			$total += $amt;
		}

		$pickups      = (array) tbk_get_tour_meta( $tour_id, 'pickup_points', array() );
		$pickup_label = '';
		if ( $in['pickup'] >= 0 ) {
			if ( isset( $pickups[ $in['pickup'] ] ) ) {
				$p            = $pickups[ $in['pickup'] ];
				$pickup_label = trim( $p['name'] . ( ! empty( $p['time'] ) ? ' – ' . $p['time'] : '' ) );
				$unit         = (float) ( isset( $p['price'] ) ? $p['price'] : 0 );
				if ( $unit > 0 && $payers > 0 ) {
					$amt     = tbk_round( $unit * $payers );
					$lines[] = array(
						'key'    => 'pickup',
						/* translators: %s: pickup point */
						'label'  => sprintf( __( 'Pickup: %s', 'tour-booking' ), $p['name'] ),
						'qty'    => $payers,
						'unit'   => $unit,
						'amount' => $amt,
					);
					$total  += $amt;
				}
			} else {
				$errors[] = __( 'Invalid pickup point.', 'tour-booking' );
			}
		} elseif ( $pickups && apply_filters( 'tbk_pickup_required', true, $tour_id ) ) {
			$errors[] = __( 'Please choose a pickup point.', 'tour-booking' );
		}

		$extras_def   = (array) tbk_get_tour_meta( $tour_id, 'extras', array() );
		$extras_saved = array();
		foreach ( $extras_def as $ex ) {
			if ( empty( $ex['id'] ) || empty( $in['extras'][ $ex['id'] ] ) ) {
				continue;
			}
			$qty  = 'person' === $ex['unit'] ? $payers : $in['extras'][ $ex['id'] ];
			$unit = (float) $ex['price'];
			$amt  = tbk_round( $unit * $qty );
			$lines[] = array(
				'key'    => 'extra_' . $ex['id'],
				'label'  => $ex['name'],
				'qty'    => $qty,
				'unit'   => $unit,
				'amount' => $amt,
			);
			$extras_saved[] = array(
				'id'    => $ex['id'],
				'name'  => $ex['name'],
				'qty'   => $qty,
				'price' => $unit,
			);
			$total += $amt;
		}

		// Optional / required hotel rooms for this departure.
		$room_lines = array();
		$hotels     = TBK_Hotels::tour_hotels( $tour_id );
		if ( $hotels && $departure ) {
			$sel        = TBK_Hotels::normalize_rooms( $raw );
			$hotel_mode = tbk_get_tour_meta( $tour_id, 'hotel_mode', 'none' );
			if ( $sel['rooms'] ) {
				list( $stay_in, $stay_out ) = TBK_Hotels::tour_stay( $tour_id, $departure->start_date );
				$rq         = TBK_Hotels::quote_rooms( $sel, $stay_in, $stay_out, $hotels, $exclude_booking );
				$lines      = array_merge( $lines, $rq['lines'] );
				$total     += $rq['total'];
				$errors     = array_merge( $errors, $rq['errors'] );
				$room_lines = $rq['room_lines'];
				if ( 'required' === $hotel_mode && ! $rq['errors'] && $rq['capacity'] < $payers ) {
					/* translators: %d: guests */
					$errors[] = sprintf( __( 'The selected rooms do not fit %d guests. Add a room or an extra bed.', 'tour-booking' ), $payers );
				}
			} elseif ( 'required' === $hotel_mode ) {
				$errors[] = __( 'Please choose your hotel rooms.', 'tour-booking' );
			}
		}

		$total   = tbk_round( $total );
		$deposit = self::deposit_amount( $tour_id, $total, $payers );
		$mode    = $in['pay_mode'];
		if ( $deposit <= 0 ) {
			$mode = 'full';
		} elseif ( 'yes' === tbk_get_tour_meta( $tour_id, 'deposit_only', 'no' ) ) {
			$mode = 'deposit';
		}
		$due_now = 'deposit' === $mode ? $deposit : $total;

		$seats = self::seats_needed( $tour_id, $in );
		if ( $departure ) {
			if ( ! TBK_Departures::is_bookable( $departure, 1 ) ) {
				$errors[] = __( 'This departure is no longer open for booking.', 'tour-booking' );
			} elseif ( $seats > $departure->seats_left ) {
				/* translators: %d: seats left */
				$errors[] = sprintf( _n( 'Only %d seat left on this departure.', 'Only %d seats left on this departure.', $departure->seats_left, 'tour-booking' ), $departure->seats_left );
			}
		}

		$quote = array(
			'input'        => $in,
			'lines'        => $lines,
			'total'        => $total,
			'deposit'      => $deposit,
			'pay_mode'     => $mode,
			'due_now'      => tbk_round( $due_now ),
			'balance'      => tbk_round( $total - $due_now ),
			'seats'        => $seats,
			'guests'       => $guests,
			'pickup_label' => $pickup_label,
			'extras'       => $extras_saved,
			'room_lines'   => $room_lines,
			'errors'       => $errors,
		);
		return apply_filters( 'tbk_quote', $quote, $tour_id, $departure, $raw );
	}

	/**
	 * Deposit amount for a total.
	 *
	 * @param int   $tour_id Tour.
	 * @param float $total   Total.
	 * @param int   $payers  Paying guests.
	 * @return float
	 */
	public static function deposit_amount( $tour_id, $total, $payers ) {
		$type  = tbk_get_tour_meta( $tour_id, 'deposit_type', 'none' );
		$value = (float) tbk_get_tour_meta( $tour_id, 'deposit_value', 0 );
		if ( 'percent' === $type && $value > 0 ) {
			$amount = $total * min( 100, $value ) / 100;
		} elseif ( 'fixed' === $type && $value > 0 ) {
			$amount = $value * max( 1, $payers );
		} else {
			return 0.0;
		}
		$amount = tbk_round( min( $amount, $total ) );
		return $amount >= $total ? 0.0 : $amount;
	}

	/**
	 * Quote formatted for JSON.
	 *
	 * @param array $quote Quote.
	 * @return array
	 */
	public static function to_public( $quote ) {
		$lines = array();
		foreach ( $quote['lines'] as $l ) {
			$lines[] = array(
				'label'  => $l['label'],
				'qty'    => $l['qty'],
				'unit'   => tbk_price_text( $l['unit'] ),
				'amount' => tbk_price_text( $l['amount'] ),
			);
		}
		return array(
			'nights'     => isset( $quote['nights'] ) ? $quote['nights'] : 0,
			'lines'      => $lines,
			'total'      => $quote['total'],
			'totalLabel' => tbk_price_text( $quote['total'] ),
			'deposit'    => $quote['deposit'],
			'depositLabel' => tbk_price_text( $quote['deposit'] ),
			'payMode'    => $quote['pay_mode'],
			'dueNow'     => tbk_price_text( $quote['due_now'] ),
			'balance'    => tbk_price_text( $quote['balance'] ),
			'seats'      => $quote['seats'],
			'errors'     => $quote['errors'],
		);
	}
}
