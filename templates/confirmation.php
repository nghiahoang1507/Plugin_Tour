<?php
/**
 * Booking card on the WooCommerce thank-you / view-order page.
 *
 * @var object        $booking Booking.
 * @var WC_Order|null $order   Order.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$status  = $booking->status;
$is_ok   = in_array( $status, array( 'confirmed', 'completed' ), true );
$meeting = tbk_get_tour_meta( $booking->tour_id, 'meeting_info' );
$mode    = TBK_Bookings::passenger_mode( $booking );
$balance = TBK_Bookings::balance( $booking );

if ( $is_ok ) {
	$title = __( 'Your booking is confirmed', 'tour-booking' );
	$lead  = __( 'We have reserved your seats. A confirmation email is on its way.', 'tour-booking' );
} elseif ( 'needs_review' === $status ) {
	$title = __( 'We are checking your booking', 'tour-booking' );
	$lead  = __( 'Your payment arrived after the seat hold expired. Our team will contact you shortly to confirm your seats or arrange an alternative.', 'tour-booking' );
} elseif ( in_array( $status, array( 'cancelled', 'expired' ), true ) ) {
	$title = __( 'This booking is no longer active', 'tour-booking' );
	$lead  = __( 'Please contact us if you need help.', 'tour-booking' );
} elseif ( 'request' === $status || 'quoted' === $status ) {
	$title = __( 'Request received', 'tour-booking' );
	$lead  = __( 'We will send you a quote shortly.', 'tour-booking' );
} else {
	$title = __( 'Awaiting payment', 'tour-booking' );
	$lead  = __( 'Your seats are held. We will confirm the booking as soon as payment is received.', 'tour-booking' );
}
?>
<section class="tbk tbk-confirm tbk-confirm--<?php echo esc_attr( $status ); ?>">
	<div class="tbk-confirm__head">
		<span class="tbk-status tbk-status--<?php echo esc_attr( $status ); ?>"><?php echo esc_html( tbk_status_label( $status ) ); ?></span>
		<h2 class="tbk-confirm__title"><?php echo esc_html( $title ); ?></h2>
		<p><?php echo esc_html( $lead ); ?></p>
	</div>
	<dl class="tbk-confirm__grid">
		<div><dt><?php esc_html_e( 'Booking code', 'tour-booking' ); ?></dt><dd><strong class="tbk-code"><?php echo esc_html( $booking->booking_code ); ?></strong></dd></div>
		<div><dt><?php echo esc_html( TBK_Bookings::type_label( $booking ) ); ?></dt><dd><a href="<?php echo esc_url( get_permalink( $booking->tour_id ) ); ?>"><?php echo esc_html( get_the_title( $booking->tour_id ) ); ?></a></dd></div>
		<div><dt><?php echo TBK_Bookings::is_hotel( $booking ) ? esc_html__( 'Stay', 'tour-booking' ) : esc_html__( 'Departure', 'tour-booking' ); ?></dt><dd><?php echo esc_html( TBK_Bookings::travel_date_label( $booking ) ); ?></dd></div>
		<?php $tbk_rooms = TBK_Hotels::lines_labels( $booking->id, ! TBK_Bookings::is_hotel( $booking ) ); ?>
		<?php if ( $tbk_rooms ) : ?>
			<div><dt><?php esc_html_e( 'Rooms', 'tour-booking' ); ?></dt><dd><?php echo wp_kses_post( implode( '<br>', array_map( 'esc_html', $tbk_rooms ) ) ); ?></dd></div>
		<?php endif; ?>
		<div><dt><?php esc_html_e( 'Guests', 'tour-booking' ); ?></dt><dd><?php echo esc_html( TBK_Bookings::guests_label( $booking ) ); ?></dd></div>
		<?php if ( $booking->pickup ) : ?>
			<div><dt><?php esc_html_e( 'Pickup', 'tour-booking' ); ?></dt><dd><?php echo esc_html( $booking->pickup ); ?></dd></div>
		<?php endif; ?>
		<?php if ( $booking->total > 0 ) : ?>
			<div><dt><?php esc_html_e( 'Total', 'tour-booking' ); ?></dt><dd><?php echo wp_kses_post( tbk_price( $booking->total ) ); ?></dd></div>
			<div><dt><?php esc_html_e( 'Paid', 'tour-booking' ); ?></dt><dd><?php echo wp_kses_post( tbk_price( $booking->paid_amount ) ); ?></dd></div>
			<?php if ( $balance > 0 && $is_ok ) : ?>
				<div><dt><?php esc_html_e( 'Balance due', 'tour-booking' ); ?></dt><dd><?php echo wp_kses_post( tbk_price( $balance ) ); ?></dd></div>
			<?php endif; ?>
		<?php endif; ?>
	</dl>
	<?php if ( $meeting && $is_ok ) : ?>
		<div class="tbk-confirm__meeting">
			<h3><?php echo TBK_Bookings::is_hotel( $booking ) ? esc_html__( 'Check-in information', 'tour-booking' ) : esc_html__( 'Meeting information', 'tour-booking' ); ?></h3>
			<div class="tbk-prose"><?php echo wp_kses_post( wpautop( $meeting ) ); ?></div>
		</div>
	<?php endif; ?>
	<div class="tbk-confirm__actions">
		<a class="tbk-btn tbk-btn--primary" href="<?php echo esc_url( tbk_manage_url( $booking ) ); ?>">
			<?php echo 'none' !== $mode && ! in_array( $status, array( 'cancelled', 'expired' ), true ) ? esc_html__( 'Add passenger details', 'tour-booking' ) : esc_html__( 'View booking', 'tour-booking' ); ?>
		</a>
	</div>
</section>
