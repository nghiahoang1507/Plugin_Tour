<?php
/**
 * "My booking" page: booking status + passenger details form.
 *
 * @var object|null $booking Booking (null if not found / invalid key).
 * @var bool        $tried   A lookup was attempted.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

if ( ! $booking ) {
	echo '<div class="tbk tbk-notice">';
	if ( $tried ) {
		esc_html_e( 'We could not find this booking. Please use the link in your confirmation email.', 'tour-booking' );
	} else {
		esc_html_e( 'Open the link in your booking email to view your booking.', 'tour-booking' );
	}
	echo '</div>';
	return;
}

echo tbk_get_template_html( 'confirmation.php', array( 'booking' => $booking, 'order' => null ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

$mode     = TBK_Bookings::passenger_mode( $booking );
$editable = ! in_array( $booking->status, array( 'cancelled', 'expired', 'completed' ), true );
if ( 'none' === $mode || ! $editable ) {
	return;
}
$existing = TBK_Bookings::get_passengers( $booking->id );
$types    = tbk_guest_types( $booking->tour_id );
$slots    = array();
foreach ( array( 'adult' => $booking->adults, 'child' => $booking->children, 'infant' => $booking->infants ) as $type => $n ) {
	for ( $i = 0; $i < $n; $i++ ) {
		$slots[] = $type;
	}
}
?>
<section class="tbk tbk-passengers">
	<h2><?php esc_html_e( 'Passenger details', 'tour-booking' ); ?></h2>
	<p class="tbk-muted">
		<?php
		echo 'required' === $mode
			? esc_html__( 'Please enter the details of every traveller as shown on their ID. This is required for insurance and check-in.', 'tour-booking' )
			: esc_html__( 'Optional: add traveller details now to speed up check-in.', 'tour-booking' );
		?>
	</p>
	<form data-tbk-passengers novalidate>
		<input type="hidden" name="code" value="<?php echo esc_attr( $booking->booking_code ); ?>">
		<input type="hidden" name="key" value="<?php echo esc_attr( TBK_Bookings::access_key( $booking ) ); ?>">
		<?php foreach ( $slots as $i => $type ) : ?>
			<?php $p = isset( $existing[ $i ] ) ? $existing[ $i ] : null; ?>
			<fieldset class="tbk-passenger">
				<legend>
					<?php
					/* translators: 1: number 2: guest type */
					echo esc_html( sprintf( __( 'Traveller %1$d · %2$s', 'tour-booking' ), $i + 1, $types[ $type ] ) );
					?>
				</legend>
				<input type="hidden" name="passengers[<?php echo esc_attr( $i ); ?>][guest_type]" value="<?php echo esc_attr( $type ); ?>">
				<div class="tbk-input-row">
					<div class="tbk-input"><label><?php esc_html_e( 'Full name', 'tour-booking' ); ?><?php echo 'required' === $mode ? ' *' : ''; ?></label>
						<input type="text" name="passengers[<?php echo esc_attr( $i ); ?>][full_name]" value="<?php echo esc_attr( $p ? $p->full_name : '' ); ?>" <?php echo 'required' === $mode ? 'required' : ''; ?>></div>
					<div class="tbk-input"><label><?php esc_html_e( 'Gender', 'tour-booking' ); ?></label>
						<select name="passengers[<?php echo esc_attr( $i ); ?>][gender]">
							<option value=""></option>
							<option value="male" <?php selected( $p ? $p->gender : '', 'male' ); ?>><?php esc_html_e( 'Male', 'tour-booking' ); ?></option>
							<option value="female" <?php selected( $p ? $p->gender : '', 'female' ); ?>><?php esc_html_e( 'Female', 'tour-booking' ); ?></option>
							<option value="other" <?php selected( $p ? $p->gender : '', 'other' ); ?>><?php esc_html_e( 'Other', 'tour-booking' ); ?></option>
						</select></div>
				</div>
				<div class="tbk-input-row">
					<div class="tbk-input"><label><?php esc_html_e( 'Date of birth', 'tour-booking' ); ?></label>
						<input type="date" name="passengers[<?php echo esc_attr( $i ); ?>][birth_date]" value="<?php echo esc_attr( $p ? $p->birth_date : '' ); ?>"></div>
					<div class="tbk-input"><label><?php esc_html_e( 'ID / passport no.', 'tour-booking' ); ?></label>
						<input type="text" name="passengers[<?php echo esc_attr( $i ); ?>][id_number]" value="<?php echo esc_attr( $p ? $p->id_number : '' ); ?>"></div>
				</div>
			</fieldset>
		<?php endforeach; ?>
		<p class="tbk-message" data-tbk-message role="alert" hidden></p>
		<button type="submit" class="tbk-btn tbk-btn--primary"><?php esc_html_e( 'Save passenger details', 'tour-booking' ); ?></button>
	</form>
</section>
