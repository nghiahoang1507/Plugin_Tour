<?php
/**
 * Upcoming departures table ([tbk_departures]).
 *
 * @var array $tour  Tour.
 * @var int   $limit Max rows.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$deps = TBK_Departures::query(
	array(
		'tour_id' => $tour['id'],
		'from'    => tbk_today(),
		'status'  => 'open',
		'limit'   => $limit ? $limit : 12,
	)
);
if ( ! $deps ) {
	echo '<p class="tbk tbk-muted">' . esc_html__( 'No upcoming departures. Contact us for a private tour.', 'tour-booking' ) . '</p>';
	return;
}
?>
<div class="tbk tbk-departures">
	<table class="tbk-table">
		<thead>
			<tr>
				<th scope="col"><?php esc_html_e( 'Date', 'tour-booking' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Price / adult', 'tour-booking' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Seats', 'tour-booking' ); ?></th>
				<th scope="col"><span class="screen-reader-text"><?php esc_html_e( 'Action', 'tour-booking' ); ?></span></th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ( $deps as $d ) : ?>
				<?php $state = TBK_Departures::availability_state( $d ); ?>
				<tr class="is-<?php echo esc_attr( $state ); ?>">
					<td data-label="<?php esc_attr_e( 'Date', 'tour-booking' ); ?>">
						<strong><?php echo esc_html( tbk_format_date_long( $d->start_date ) ); ?></strong>
						<?php if ( $d->start_time || $d->label ) : ?>
							<br><small><?php echo esc_html( trim( $d->start_time . ' ' . $d->label ) ); ?></small>
						<?php endif; ?>
					</td>
					<td data-label="<?php esc_attr_e( 'Price / adult', 'tour-booking' ); ?>"><?php echo wp_kses_post( tbk_price( $d->effective_price_adult ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Seats', 'tour-booking' ); ?>">
						<?php
						if ( 'full' === $state ) {
							esc_html_e( 'Full', 'tour-booking' );
						} elseif ( 'closed' === $state ) {
							esc_html_e( 'Closed', 'tour-booking' );
						} else {
							/* translators: %d: seats */
							echo esc_html( sprintf( _n( '%d seat left', '%d seats left', $d->seats_left, 'tour-booking' ), $d->seats_left ) );
						}
						?>
					</td>
					<td>
						<?php if ( in_array( $state, array( 'open', 'few' ), true ) ) : ?>
							<button type="button" class="tbk-btn tbk-btn--ghost tbk-btn--sm" data-tbk-pick="<?php echo esc_attr( $d->id ); ?>" data-date="<?php echo esc_attr( $d->start_date ); ?>"><?php esc_html_e( 'Select', 'tour-booking' ); ?></button>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</div>
