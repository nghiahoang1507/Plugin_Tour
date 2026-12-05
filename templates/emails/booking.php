<?php
/**
 * Booking email (HTML). Override: yourtheme/tour-booking/emails/booking.php
 *
 * @var object $booking   Booking.
 * @var string $type      confirmed|pending|request|cancelled|rescheduled|admin.
 * @var string $heading   Heading.
 * @var string $intro     Intro paragraph.
 * @var bool   $for_admin Staff copy.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$primary = sanitize_hex_color( tbk_get_option( 'color_primary' ) );
$text    = sanitize_hex_color( tbk_get_option( 'color_text' ) );
$bg      = sanitize_hex_color( tbk_get_option( 'color_bg' ) );
$meeting = tbk_get_tour_meta( $booking->tour_id, 'meeting_info' );
$policy  = tbk_get_tour_meta( $booking->tour_id, 'cancellation_policy' );
$rows    = array(
	__( 'Booking code', 'tour-booking' ) => '<strong>' . esc_html( $booking->booking_code ) . '</strong>',
	__( 'Status', 'tour-booking' )       => esc_html( tbk_status_label( $booking->status ) ),
	TBK_Bookings::type_label( $booking ) => esc_html( get_the_title( $booking->tour_id ) ),
	( TBK_Bookings::is_hotel( $booking ) ? __( 'Stay', 'tour-booking' ) : __( 'Departure', 'tour-booking' ) ) => esc_html( TBK_Bookings::travel_date_label( $booking ) ),
	__( 'Guests', 'tour-booking' )       => esc_html( TBK_Bookings::guests_label( $booking ) ),
);
$tbk_rooms = TBK_Hotels::lines_labels( $booking->id, ! TBK_Bookings::is_hotel( $booking ) );
if ( $tbk_rooms ) {
	$rows[ __( 'Rooms', 'tour-booking' ) ] = implode( '<br>', array_map( 'esc_html', $tbk_rooms ) );
}
if ( $booking->pickup ) {
	$rows[ __( 'Pickup', 'tour-booking' ) ] = esc_html( $booking->pickup );
}
foreach ( $booking->extras as $ex ) {
	$rows[ esc_html( $ex['name'] ) ] = '× ' . (int) $ex['qty'];
}
if ( $booking->total > 0 ) {
	$rows[ __( 'Total', 'tour-booking' ) ] = esc_html( tbk_price_text( $booking->total ) );
	$rows[ __( 'Paid', 'tour-booking' ) ]  = esc_html( tbk_price_text( $booking->paid_amount ) );
	$bal = TBK_Bookings::balance( $booking );
	if ( $bal > 0 && in_array( $booking->status, array( 'confirmed', 'completed' ), true ) ) {
		$rows[ __( 'Balance due', 'tour-booking' ) ] = esc_html( tbk_price_text( $bal ) );
	}
}
if ( $for_admin ) {
	$rows[ __( 'Customer', 'tour-booking' ) ] = esc_html( $booking->customer_name ) . '<br>' . esc_html( $booking->customer_phone ) . '<br>' . esc_html( $booking->customer_email );
	if ( $booking->customer_note ) {
		$rows[ __( 'Notes', 'tour-booking' ) ] = nl2br( esc_html( $booking->customer_note ) );
	}
}
$link       = $for_admin ? tbk_admin_url( 'tbk-bookings', array( 'booking' => $booking->id ) ) : tbk_manage_url( $booking );
$link_label = $for_admin ? __( 'Open booking', 'tour-booking' ) : __( 'View your booking', 'tour-booking' );
$footer     = tbk_get_option( 'email_footer' );
?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;padding:0;background:<?php echo esc_attr( $bg ); ?>;font-family:Arial,Helvetica,sans-serif;color:<?php echo esc_attr( $text ); ?>;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:<?php echo esc_attr( $bg ); ?>;padding:24px 12px;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e6e1da;">
	<tr><td style="padding:28px 28px 8px;">
		<p style="margin:0 0 8px;font-size:13px;letter-spacing:.04em;text-transform:uppercase;color:<?php echo esc_attr( $primary ); ?>;font-weight:bold;"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
		<h1 style="margin:0 0 12px;font-size:22px;line-height:1.3;color:<?php echo esc_attr( $text ); ?>;"><?php echo esc_html( $heading ); ?></h1>
		<?php if ( $intro ) : ?>
			<p style="margin:0 0 8px;font-size:15px;line-height:1.6;"><?php echo esc_html( $intro ); ?></p>
		<?php endif; ?>
	</td></tr>
	<tr><td style="padding:8px 28px;">
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.5;border-collapse:collapse;">
			<?php foreach ( $rows as $label => $value ) : ?>
				<tr>
					<td style="padding:8px 0;border-bottom:1px solid #f0ece6;color:#5b6b71;width:40%;vertical-align:top;"><?php echo esc_html( $label ); ?></td>
					<td style="padding:8px 0;border-bottom:1px solid #f0ece6;vertical-align:top;"><?php echo wp_kses_post( $value ); ?></td>
				</tr>
			<?php endforeach; ?>
		</table>
	</td></tr>
	<?php if ( ! $for_admin && $meeting && in_array( $booking->status, array( 'confirmed', 'completed' ), true ) ) : ?>
		<tr><td style="padding:16px 28px 0;">
			<h2 style="margin:0 0 6px;font-size:16px;"><?php echo TBK_Bookings::is_hotel( $booking ) ? esc_html__( 'Check-in information', 'tour-booking' ) : esc_html__( 'Meeting information', 'tour-booking' ); ?></h2>
			<div style="font-size:14px;line-height:1.6;"><?php echo wp_kses_post( wpautop( $meeting ) ); ?></div>
		</td></tr>
	<?php endif; ?>
	<tr><td style="padding:20px 28px;">
		<a href="<?php echo esc_url( $link ); ?>" style="display:inline-block;background:<?php echo esc_attr( $primary ); ?>;color:#ffffff;text-decoration:none;padding:12px 22px;border-radius:10px;font-weight:bold;font-size:15px;"><?php echo esc_html( $link_label ); ?></a>
	</td></tr>
	<?php if ( ! $for_admin && $policy && 'cancelled' !== $type ) : ?>
		<tr><td style="padding:0 28px 20px;">
			<h2 style="margin:0 0 6px;font-size:14px;"><?php esc_html_e( 'Cancellation policy', 'tour-booking' ); ?></h2>
			<div style="font-size:13px;line-height:1.6;color:#5b6b71;"><?php echo wp_kses_post( wpautop( $policy ) ); ?></div>
		</td></tr>
	<?php endif; ?>
	<?php if ( $footer ) : ?>
		<tr><td style="padding:16px 28px;background:#faf8f5;font-size:12px;line-height:1.6;color:#5b6b71;"><?php echo wp_kses_post( wpautop( $footer ) ); ?></td></tr>
	<?php endif; ?>
</table>
</td></tr>
</table>
</body>
</html>
