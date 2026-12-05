<?php
/**
 * Booking detail screen.
 *
 * @var object $booking Booking.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$dep        = TBK_Bookings::departure( $booking );
$passengers = TBK_Bookings::get_passengers( $booking->id );
$types      = tbk_guest_types( $booking->tour_id );
$balance    = TBK_Bookings::balance( $booking );
$action     = admin_url( 'admin-post.php' );
$order      = ( $booking->order_id && function_exists( 'wc_get_order' ) ) ? wc_get_order( $booking->order_id ) : null;
$is_hotel   = TBK_Bookings::is_hotel( $booking );
$future     = $is_hotel ? array() : TBK_Departures::query(
	array(
		'tour_id' => $booking->tour_id,
		'from'    => tbk_today(),
		'limit'   => 200,
	)
);
$hidden = static function ( $do ) use ( $booking ) {
	wp_nonce_field( 'tbk_booking_' . $booking->id );
	echo '<input type="hidden" name="action" value="tbk_booking_action"><input type="hidden" name="booking_id" value="' . esc_attr( $booking->id ) . '"><input type="hidden" name="do" value="' . esc_attr( $do ) . '">';
};
?>
<div class="wrap tbk-admin-wrap tbk-booking-detail">
	<a href="<?php echo esc_url( tbk_admin_url( 'tbk-bookings' ) ); ?>" class="tbk-back">← <?php esc_html_e( 'All bookings', 'tour-booking' ); ?></a>
	<h1>
		<?php echo esc_html( $booking->booking_code ); ?>
		<span class="tbk-status tbk-status--<?php echo esc_attr( $booking->status ); ?>"><?php echo esc_html( tbk_status_label( $booking->status ) ); ?></span>
		<?php if ( 'private' === $booking->booking_type ) : ?>
			<span class="tbk-tag"><?php esc_html_e( 'Private tour', 'tour-booking' ); ?></span>
		<?php endif; ?>
	</h1>

	<?php if ( 'needs_review' === $booking->status ) : ?>
		<div class="notice notice-error inline"><p><?php esc_html_e( 'Payment was received after the seat hold expired and the departure is full. Confirm anyway (ignore capacity), move the guest to another departure, or cancel and refund the order.', 'tour-booking' ); ?></p></div>
	<?php endif; ?>

	<div class="tbk-cols">
		<div class="tbk-col-main">
			<div class="tbk-panel">
				<h2><?php esc_html_e( 'Trip', 'tour-booking' ); ?></h2>
				<table class="tbk-kv">
					<tr><th><?php echo esc_html( TBK_Bookings::type_label( $booking ) ); ?></th><td><a href="<?php echo esc_url( get_edit_post_link( $booking->tour_id ) ); ?>"><?php echo esc_html( get_the_title( $booking->tour_id ) ); ?></a></td></tr>
					<tr><th><?php esc_html_e( 'Departure', 'tour-booking' ); ?></th><td><?php echo esc_html( TBK_Bookings::travel_date_label( $booking ) ); ?>
						<?php if ( $dep ) : ?>
							· <a href="<?php echo esc_url( tbk_admin_url( 'tbk-bookings', array( 'departure_id' => $dep->id ) ) ); ?>"><?php esc_html_e( 'all bookings on this departure', 'tour-booking' ); ?></a>
							<?php /* translators: 1: seats left 2: capacity */ ?>
							<br><small><?php echo esc_html( sprintf( __( '%1$d of %2$d seats left', 'tour-booking' ), $dep->seats_left, $dep->capacity ) ); ?></small>
						<?php endif; ?>
					</td></tr>
					<?php $tbk_lines = TBK_Hotels::lines( $booking->id ); ?>
					<?php if ( $tbk_lines ) : ?>
						<tr><th><?php esc_html_e( 'Rooms', 'tour-booking' ); ?></th><td>
							<?php foreach ( $tbk_lines as $line ) : ?>
								<?php $rm = TBK_Hotels::get_room( $line->room_type_id ); ?>
								<div>
									<strong><?php echo esc_html( (int) $line->rooms . ' × ' . ( $rm ? $rm->name : '#' . $line->room_type_id ) ); ?></strong>
									– <a href="<?php echo esc_url( get_edit_post_link( $line->hotel_id ) ); ?>"><?php echo esc_html( get_the_title( $line->hotel_id ) ); ?></a>
									<?php if ( (int) $line->extra_beds ) : ?>
										<?php /* translators: %d: extra beds */ ?>
										· <?php echo esc_html( sprintf( _n( '%d extra bed', '%d extra beds', (int) $line->extra_beds, 'tour-booking' ), (int) $line->extra_beds ) ); ?>
									<?php endif; ?>
									<br><small><?php echo esc_html( tbk_format_date_long( $line->check_in ) . ' → ' . tbk_format_date_long( $line->check_out ) . ' · ' . tbk_price_text( $line->amount ) ); ?></small>
								</div>
							<?php endforeach; ?>
						</td></tr>
					<?php endif; ?>
					<tr><th><?php esc_html_e( 'Guests', 'tour-booking' ); ?></th><td><?php echo esc_html( TBK_Bookings::guests_label( $booking ) ); ?> <small>(<?php /* translators: %d: seats */ echo esc_html( sprintf( _n( '%d seat', '%d seats', $booking->seats, 'tour-booking' ), $booking->seats ) ); ?>)</small></td></tr>
					<?php if ( $booking->extras ) : ?>
						<tr><th><?php esc_html_e( 'Add-ons', 'tour-booking' ); ?></th><td><?php echo esc_html( implode( ', ', array_map( static function ( $e ) { return $e['name'] . ' × ' . $e['qty']; }, $booking->extras ) ) ); ?></td></tr>
					<?php endif; ?>
					<?php if ( $booking->customer_note ) : ?>
						<tr><th><?php esc_html_e( 'Customer notes', 'tour-booking' ); ?></th><td><?php echo nl2br( esc_html( $booking->customer_note ) ); ?></td></tr>
					<?php endif; ?>
				</table>

				<?php if ( $booking->breakdown ) : ?>
					<h3><?php esc_html_e( 'Price at time of booking', 'tour-booking' ); ?></h3>
					<table class="widefat striped tbk-breakdown">
						<tbody>
						<?php foreach ( $booking->breakdown as $line ) : ?>
							<tr><td><?php echo esc_html( $line['label'] ); ?></td><td><?php echo esc_html( $line['qty'] . ' × ' . tbk_price_text( $line['unit'] ) ); ?></td><td class="num"><?php echo esc_html( tbk_price_text( $line['amount'] ) ); ?></td></tr>
						<?php endforeach; ?>
						</tbody>
						<tfoot>
							<tr><th colspan="2"><?php esc_html_e( 'Total', 'tour-booking' ); ?></th><th class="num"><?php echo esc_html( tbk_price_text( $booking->total ) ); ?></th></tr>
							<tr><td colspan="2"><?php esc_html_e( 'Paid', 'tour-booking' ); ?></td><td class="num"><?php echo esc_html( tbk_price_text( $booking->paid_amount ) ); ?></td></tr>
							<tr><td colspan="2"><strong><?php esc_html_e( 'Balance due', 'tour-booking' ); ?></strong></td><td class="num"><strong><?php echo esc_html( tbk_price_text( $balance ) ); ?></strong></td></tr>
						</tfoot>
					</table>
				<?php endif; ?>
			</div>

			<div class="tbk-panel">
				<h2><?php esc_html_e( 'Passengers', 'tour-booking' ); ?></h2>
				<form method="post" action="<?php echo esc_url( $action ); ?>">
					<?php $hidden( 'passengers' ); ?>
					<table class="widefat tbk-pax-table">
						<thead><tr><th>#</th><th><?php esc_html_e( 'Type', 'tour-booking' ); ?></th><th><?php esc_html_e( 'Full name', 'tour-booking' ); ?></th><th><?php esc_html_e( 'Gender', 'tour-booking' ); ?></th><th><?php esc_html_e( 'Date of birth', 'tour-booking' ); ?></th><th><?php esc_html_e( 'ID / passport no.', 'tour-booking' ); ?></th></tr></thead>
						<tbody>
						<?php
						$slots = array();
						foreach ( array( 'adult' => $booking->adults, 'child' => $booking->children, 'infant' => $booking->infants ) as $t => $n ) {
							for ( $i = 0; $i < $n; $i++ ) {
								$slots[] = $t;
							}
						}
						foreach ( $slots as $i => $t ) :
							$p = isset( $passengers[ $i ] ) ? $passengers[ $i ] : null;
							$n = 'passengers[' . $i . ']';
							?>
							<tr>
								<td><?php echo esc_html( $i + 1 ); ?></td>
								<td><select name="<?php echo esc_attr( $n ); ?>[guest_type]"><?php foreach ( $types as $tk => $tl ) : ?><option value="<?php echo esc_attr( $tk ); ?>" <?php selected( $p ? $p->guest_type : $t, $tk ); ?>><?php echo esc_html( $tl ); ?></option><?php endforeach; ?></select></td>
								<td><input type="text" name="<?php echo esc_attr( $n ); ?>[full_name]" value="<?php echo esc_attr( $p ? $p->full_name : '' ); ?>"></td>
								<td><select name="<?php echo esc_attr( $n ); ?>[gender]"><option value=""></option><option value="male" <?php selected( $p ? $p->gender : '', 'male' ); ?>><?php esc_html_e( 'Male', 'tour-booking' ); ?></option><option value="female" <?php selected( $p ? $p->gender : '', 'female' ); ?>><?php esc_html_e( 'Female', 'tour-booking' ); ?></option><option value="other" <?php selected( $p ? $p->gender : '', 'other' ); ?>><?php esc_html_e( 'Other', 'tour-booking' ); ?></option></select></td>
								<td><input type="date" name="<?php echo esc_attr( $n ); ?>[birth_date]" value="<?php echo esc_attr( $p ? $p->birth_date : '' ); ?>"></td>
								<td><input type="text" name="<?php echo esc_attr( $n ); ?>[id_number]" value="<?php echo esc_attr( $p ? $p->id_number : '' ); ?>"></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<p><button class="button"><?php esc_html_e( 'Save passengers', 'tour-booking' ); ?></button>
						<a class="button-link" href="<?php echo esc_url( tbk_manage_url( $booking ) ); ?>" target="_blank"><?php esc_html_e( 'Customer link', 'tour-booking' ); ?> ↗</a></p>
				</form>
			</div>

			<div class="tbk-panel">
				<h2><?php esc_html_e( 'Activity', 'tour-booking' ); ?></h2>
				<pre class="tbk-log"><?php echo esc_html( $booking->staff_note ? $booking->staff_note : '—' ); ?></pre>
			</div>
		</div>

		<div class="tbk-col-side">
			<div class="tbk-panel">
				<h2><?php esc_html_e( 'Status', 'tour-booking' ); ?></h2>
				<form method="post" action="<?php echo esc_url( $action ); ?>">
					<?php $hidden( 'status' ); ?>
					<select name="status">
						<?php foreach ( tbk_booking_statuses() as $s => $l ) : ?>
							<option value="<?php echo esc_attr( $s ); ?>" <?php selected( $booking->status, $s ); ?>><?php echo esc_html( $l ); ?></option>
						<?php endforeach; ?>
					</select>
					<label class="tbk-inline"><input type="checkbox" name="force" value="1"> <?php esc_html_e( 'Ignore capacity', 'tour-booking' ); ?></label>
					<p><button class="button button-primary"><?php esc_html_e( 'Update status', 'tour-booking' ); ?></button></p>
					<p class="description"><?php esc_html_e( 'Customers are emailed when a booking becomes Confirmed or Cancelled.', 'tour-booking' ); ?></p>
				</form>
			</div>

			<?php if ( ! $is_hotel ) : ?>
			<div class="tbk-panel">
				<h2><?php echo 'private' === $booking->booking_type && ! $booking->departure_id ? esc_html__( 'Assign a departure', 'tour-booking' ) : esc_html__( 'Change date', 'tour-booking' ); ?></h2>
				<?php if ( $future ) : ?>
					<form method="post" action="<?php echo esc_url( $action ); ?>">
						<?php $hidden( 'reschedule' ); ?>
						<select name="departure_id" class="widefat">
							<?php foreach ( $future as $d ) : ?>
								<option value="<?php echo esc_attr( $d->id ); ?>" <?php selected( $booking->departure_id, $d->id ); ?>>
									<?php
									/* translators: 1: date 2: seats left */
									echo esc_html( sprintf( __( '%1$s – %2$d left', 'tour-booking' ), tbk_format_date_long( $d->start_date ) . ( $d->start_time ? ' ' . $d->start_time : '' ), $d->seats_left ) . ( 'open' !== $d->status ? ' (' . $d->status . ')' : '' ) );
									?>
								</option>
							<?php endforeach; ?>
						</select>
						<label class="tbk-inline"><input type="checkbox" name="force" value="1"> <?php esc_html_e( 'Ignore capacity', 'tour-booking' ); ?></label>
						<label class="tbk-inline"><input type="checkbox" name="notify" value="1" checked> <?php esc_html_e( 'Email the customer', 'tour-booking' ); ?></label>
						<p><button class="button"><?php esc_html_e( 'Move booking', 'tour-booking' ); ?></button></p>
					</form>
				<?php else : ?>
					<p><?php esc_html_e( 'No upcoming departures for this tour.', 'tour-booking' ); ?> <a href="<?php echo esc_url( get_edit_post_link( $booking->tour_id ) ); ?>#tbk_tour_departures"><?php esc_html_e( 'Add one', 'tour-booking' ); ?></a></p>
				<?php endif; ?>
			</div>

			<?php endif; ?>

			<?php if ( in_array( $booking->status, array( 'request', 'quoted' ), true ) ) : ?>
				<div class="tbk-panel tbk-panel--accent">
					<h2><?php esc_html_e( 'Send a quote', 'tour-booking' ); ?></h2>
					<form method="post" action="<?php echo esc_url( $action ); ?>">
						<?php $hidden( 'quote' ); ?>
						<p><label><?php esc_html_e( 'Quoted total', 'tour-booking' ); ?><br><input type="text" name="amount" inputmode="decimal" class="widefat" value="<?php echo $booking->total > 0 ? esc_attr( $booking->total ) : ''; ?>"></label></p>
						<p class="description"><?php esc_html_e( 'Creates a WooCommerce order and emails the customer a payment link. The booking is confirmed automatically when it is paid.', 'tour-booking' ); ?></p>
						<p><button class="button button-primary"><?php esc_html_e( 'Save & send quote', 'tour-booking' ); ?></button></p>
					</form>
				</div>
			<?php endif; ?>

			<div class="tbk-panel">
				<h2><?php esc_html_e( 'Payments', 'tour-booking' ); ?></h2>
				<?php if ( $order ) : ?>
					<p><?php esc_html_e( 'Order', 'tour-booking' ); ?>: <a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>">#<?php echo esc_html( $order->get_order_number() ); ?></a> (<?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?>)</p>
				<?php endif; ?>
				<?php if ( tbk_is_wc_active() && $balance > 0 && ! in_array( $booking->status, array( 'request', 'cancelled', 'expired' ), true ) ) : ?>
					<form method="post" action="<?php echo esc_url( $action ); ?>">
						<?php $hidden( 'payment_request' ); ?>
						<p><label><?php esc_html_e( 'Request payment of', 'tour-booking' ); ?><br><input type="text" name="amount" class="widefat" inputmode="decimal" value="<?php echo esc_attr( $balance ); ?>"></label></p>
						<p><button class="button"><?php esc_html_e( 'Email payment link', 'tour-booking' ); ?></button></p>
					</form>
					<hr>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( $action ); ?>">
					<?php $hidden( 'manual_payment' ); ?>
					<p><label><?php esc_html_e( 'Record an offline payment', 'tour-booking' ); ?><br><input type="text" name="amount" class="widefat" inputmode="decimal" placeholder="0"></label></p>
					<label class="tbk-inline"><input type="checkbox" name="confirm" value="1" checked> <?php esc_html_e( 'Confirm the booking', 'tour-booking' ); ?></label>
					<p><button class="button"><?php esc_html_e( 'Record payment', 'tour-booking' ); ?></button></p>
				</form>
			</div>

			<div class="tbk-panel">
				<h2><?php esc_html_e( 'Customer', 'tour-booking' ); ?></h2>
				<form method="post" action="<?php echo esc_url( $action ); ?>">
					<?php $hidden( 'customer' ); ?>
					<p><label><?php esc_html_e( 'Full name', 'tour-booking' ); ?><input type="text" class="widefat" name="customer_name" value="<?php echo esc_attr( $booking->customer_name ); ?>"></label></p>
					<p><label><?php esc_html_e( 'Phone', 'tour-booking' ); ?><input type="text" class="widefat" name="customer_phone" value="<?php echo esc_attr( $booking->customer_phone ); ?>"></label></p>
					<p><label><?php esc_html_e( 'Email', 'tour-booking' ); ?><input type="email" class="widefat" name="customer_email" value="<?php echo esc_attr( $booking->customer_email ); ?>"></label></p>
					<p><label><?php esc_html_e( 'Pickup', 'tour-booking' ); ?><input type="text" class="widefat" name="pickup" value="<?php echo esc_attr( $booking->pickup ); ?>"></label></p>
					<p><label><?php esc_html_e( 'Add internal note', 'tour-booking' ); ?><textarea class="widefat" name="staff_note_add" rows="2"></textarea></label></p>
					<p><button class="button"><?php esc_html_e( 'Save', 'tour-booking' ); ?></button></p>
				</form>
			</div>

			<div class="tbk-panel">
				<h2><?php esc_html_e( 'Resend email', 'tour-booking' ); ?></h2>
				<form method="post" action="<?php echo esc_url( $action ); ?>">
					<?php $hidden( 'email' ); ?>
					<select name="email_type">
						<option value="confirmed"><?php esc_html_e( 'Booking confirmed', 'tour-booking' ); ?></option>
						<option value="pending"><?php esc_html_e( 'Awaiting payment', 'tour-booking' ); ?></option>
						<option value="request"><?php esc_html_e( 'Request received', 'tour-booking' ); ?></option>
						<option value="rescheduled"><?php esc_html_e( 'Date changed', 'tour-booking' ); ?></option>
						<option value="cancelled"><?php esc_html_e( 'Cancelled', 'tour-booking' ); ?></option>
					</select>
					<button class="button"><?php esc_html_e( 'Send', 'tour-booking' ); ?></button>
				</form>
			</div>
		</div>
	</div>
</div>
