<?php
/**
 * Booking emails.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Emails.
 */
class TBK_Emails {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'tbk_booking_status_changed', array( __CLASS__, 'on_status_changed' ), 10, 3 );
		add_action( 'tbk_booking_awaiting_payment', array( __CLASS__, 'awaiting_payment' ) );
		add_action( 'tbk_booking_needs_review', array( __CLASS__, 'needs_review' ) );
	}

	/**
	 * Are emails enabled?
	 *
	 * @return bool
	 */
	protected static function enabled() {
		return 'yes' === tbk_get_option( 'emails_enabled' );
	}

	/**
	 * Status change dispatcher.
	 *
	 * @param object $booking Booking.
	 * @param string $old     Old.
	 * @param string $new     New.
	 */
	public static function on_status_changed( $booking, $old, $new ) {
		if ( ! self::enabled() || ! $booking ) {
			return;
		}
		switch ( $new ) {
			case 'confirmed':
				self::send_customer( $booking, 'confirmed' );
				self::send_admin(
					$booking,
					/* translators: %s: booking code */
					sprintf( __( 'New confirmed booking %s', 'tour-booking' ), $booking->booking_code )
				);
				break;
			case 'request':
				self::send_customer( $booking, 'request' );
				self::send_admin(
					$booking,
					/* translators: %s: booking code */
					sprintf( __( 'New private tour request %s', 'tour-booking' ), $booking->booking_code )
				);
				break;
			case 'cancelled':
				if ( 'held' !== $old ) {
					self::send_customer( $booking, 'cancelled' );
				}
				break;
		}
	}

	/**
	 * Offline payment pending.
	 *
	 * @param object $booking Booking.
	 */
	public static function awaiting_payment( $booking ) {
		if ( self::enabled() && $booking ) {
			self::send_customer( $booking, 'pending' );
		}
	}

	/**
	 * Admin alert.
	 *
	 * @param object $booking Booking.
	 */
	public static function needs_review( $booking ) {
		if ( self::enabled() && $booking ) {
			self::send_admin(
				$booking,
				/* translators: %s: booking code */
				sprintf( __( 'Action required: booking %s was paid but is no longer available', 'tour-booking' ), $booking->booking_code )
			);
		}
	}

	/**
	 * Texts per email type.
	 *
	 * @param string $type Type.
	 * @param object $booking Booking.
	 * @return array subject, heading, intro.
	 */
	public static function texts( $type, $booking ) {
		$tour = get_the_title( $booking->tour_id );
		$map  = array(
			'confirmed' => array(
				/* translators: 1: tour 2: code */
				'subject' => sprintf( __( 'Your booking is confirmed: %1$s (%2$s)', 'tour-booking' ), $tour, $booking->booking_code ),
				'heading' => __( 'Your booking is confirmed', 'tour-booking' ),
				'intro'   => __( 'Thank you! Your booking is confirmed. Please review the details below.', 'tour-booking' ),
			),
			'pending'   => array(
				/* translators: 1: tour 2: code */
				'subject' => sprintf( __( 'Booking received – awaiting payment: %1$s (%2$s)', 'tour-booking' ), $tour, $booking->booking_code ),
				'heading' => __( 'We are holding your booking', 'tour-booking' ),
				'intro'   => __( 'Your booking has been received. Your seats or rooms are held while we wait for your payment. We will confirm as soon as payment arrives.', 'tour-booking' ),
			),
			'request'   => array(
				/* translators: 1: tour 2: code */
				'subject' => sprintf( __( 'We received your tour request: %1$s (%2$s)', 'tour-booking' ), $tour, $booking->booking_code ),
				'heading' => __( 'Request received', 'tour-booking' ),
				'intro'   => __( 'Thank you for your request. Our team will check availability and send you a quote shortly.', 'tour-booking' ),
			),
			'cancelled' => array(
				/* translators: 1: tour 2: code */
				'subject' => sprintf( __( 'Booking cancelled: %1$s (%2$s)', 'tour-booking' ), $tour, $booking->booking_code ),
				'heading' => __( 'Your booking was cancelled', 'tour-booking' ),
				'intro'   => __( 'Your booking has been cancelled. If you think this is a mistake, please contact us.', 'tour-booking' ),
			),
			'rescheduled' => array(
				/* translators: 1: tour 2: code */
				'subject' => sprintf( __( 'Your departure date has changed: %1$s (%2$s)', 'tour-booking' ), $tour, $booking->booking_code ),
				'heading' => __( 'New departure date', 'tour-booking' ),
				'intro'   => __( 'Your booking has been moved to a new departure. The updated details are below.', 'tour-booking' ),
			),
		);
		$texts = isset( $map[ $type ] ) ? $map[ $type ] : $map['confirmed'];
		return apply_filters( 'tbk_email_texts', $texts, $type, $booking );
	}

	/**
	 * Send an email to the customer.
	 *
	 * @param object $booking Booking.
	 * @param string $type    confirmed|pending|request|cancelled|rescheduled.
	 * @return bool
	 */
	public static function send_customer( $booking, $type ) {
		if ( ! is_email( $booking->customer_email ) ) {
			return false;
		}
		$texts = self::texts( $type, $booking );
		$html  = tbk_get_template_html(
			'emails/booking.php',
			array(
				'booking'  => $booking,
				'type'     => $type,
				'heading'  => $texts['heading'],
				'intro'    => $texts['intro'],
				'for_admin' => false,
			)
		);
		$sent = self::send( $booking->customer_email, $texts['subject'], $html );
		/* translators: 1: email type 2: address */
		TBK_Bookings::add_log( $booking->id, sprintf( __( 'Email "%1$s" sent to %2$s', 'tour-booking' ), $type, $booking->customer_email ) );
		return $sent;
	}

	/**
	 * Notify staff.
	 *
	 * @param object $booking Booking.
	 * @param string $subject Subject.
	 * @return bool
	 */
	public static function send_admin( $booking, $subject ) {
		$to = tbk_get_option( 'admin_email' );
		$to = $to ? $to : get_option( 'admin_email' );
		$html = tbk_get_template_html(
			'emails/booking.php',
			array(
				'booking'   => $booking,
				'type'      => 'admin',
				'heading'   => $subject,
				'intro'     => '',
				'for_admin' => true,
			)
		);
		return self::send( $to, $subject, $html );
	}

	/**
	 * Send HTML mail.
	 *
	 * @param string $to      To.
	 * @param string $subject Subject.
	 * @param string $html    Body.
	 * @return bool
	 */
	public static function send( $to, $subject, $html ) {
		$headers   = array( 'Content-Type: text/html; charset=UTF-8' );
		$from_name = tbk_get_option( 'email_from_name' );
		$filter    = null;
		if ( $from_name ) {
			$filter = static function () use ( $from_name ) {
				return $from_name;
			};
			add_filter( 'wp_mail_from_name', $filter );
		}
		$sent = wp_mail( $to, wp_specialchars_decode( $subject, ENT_QUOTES ), $html, $headers );
		if ( $filter ) {
			remove_filter( 'wp_mail_from_name', $filter );
		}
		return $sent;
	}
}
