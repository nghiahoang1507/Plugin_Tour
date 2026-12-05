<?php
/**
 * Prices & availability by date (hotel edit screen).
 *
 * @var WP_Post $post Hotel.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$days  = array();
for ( $i = 0; $i < 7; $i++ ) {
	$days[ $i ] = $GLOBALS['wp_locale']->get_weekday_abbrev( $GLOBALS['wp_locale']->get_weekday( $i ) );
}
$start = (int) get_option( 'start_of_week', 1 );
?>
<div class="tbk-rates" data-hotel="<?php echo esc_attr( $post->ID ); ?>">
	<div class="tbk-deps__toolbar">
		<button type="button" class="button tbk-rates__prev" aria-label="<?php esc_attr_e( 'Previous', 'tour-booking' ); ?>">‹</button>
		<input type="date" class="tbk-rates__from" value="<?php echo esc_attr( tbk_today() ); ?>">
		<button type="button" class="button tbk-rates__next" aria-label="<?php esc_attr_e( 'Next', 'tour-booking' ); ?>">›</button>
		<span class="description"><?php esc_html_e( 'Rooms left / price per night for the next 14 nights.', 'tour-booking' ); ?></span>
		<span class="tbk-deps__msg tbk-rates__msg" aria-live="polite"></span>
	</div>
	<div class="tbk-rates__gridwrap"><table class="widefat tbk-rates__grid"><tbody><tr><td><?php esc_html_e( 'Loading…', 'tour-booking' ); ?></td></tr></tbody></table></div>

	<details class="tbk-deps__panel">
		<summary><?php esc_html_e( 'Change prices or availability for a date range', 'tour-booking' ); ?></summary>
		<div class="tbk-deps__grid tbk-rates__form">
			<fieldset class="tbk-deps__weekdays tbk-rates__rooms"><legend><?php esc_html_e( 'Room types', 'tour-booking' ); ?></legend></fieldset>
			<label><?php esc_html_e( 'From', 'tour-booking' ); ?><input type="date" name="from" value="<?php echo esc_attr( tbk_today() ); ?>"></label>
			<label><?php esc_html_e( 'To', 'tour-booking' ); ?><input type="date" name="to" value="<?php echo esc_attr( wp_date( 'Y-m-d', strtotime( '+7 days' ) ) ); ?>"></label>
			<fieldset class="tbk-deps__weekdays"><legend><?php esc_html_e( 'Only these nights (none = every night)', 'tour-booking' ); ?></legend>
				<?php for ( $i = 0; $i < 7; $i++ ) : ?>
					<?php $d = ( $start + $i ) % 7; ?>
					<label><input type="checkbox" name="weekdays[]" value="<?php echo esc_attr( $d ); ?>"> <?php echo esc_html( $days[ $d ] ); ?></label>
				<?php endfor; ?>
			</fieldset>
			<label><?php esc_html_e( 'Price / night', 'tour-booking' ); ?><input type="text" inputmode="decimal" name="price" placeholder="<?php esc_attr_e( 'unchanged', 'tour-booking' ); ?>"></label>
			<label><?php esc_html_e( 'Rooms on sale', 'tour-booking' ); ?><input type="number" min="0" name="allotment" placeholder="<?php esc_attr_e( 'unchanged', 'tour-booking' ); ?>"></label>
			<label><?php esc_html_e( 'Sales', 'tour-booking' ); ?>
				<select name="closed">
					<option value=""><?php esc_html_e( 'unchanged', 'tour-booking' ); ?></option>
					<option value="no"><?php esc_html_e( 'Open', 'tour-booking' ); ?></option>
					<option value="yes"><?php esc_html_e( 'Closed (stop sell)', 'tour-booking' ); ?></option>
				</select>
			</label>
			<div class="tbk-deps__actions">
				<button type="button" class="button button-primary tbk-rates__apply"><?php esc_html_e( 'Apply', 'tour-booking' ); ?></button>
				&nbsp;<button type="button" class="button-link tbk-rates__clear"><?php esc_html_e( 'Reset to default prices', 'tour-booking' ); ?></button>
			</div>
		</div>
	</details>
	<p>
		<?php
		$export = wp_nonce_url( admin_url( 'admin-post.php?action=tbk_export_rooms&hotel=' . $post->ID ), 'tbk_export' );
		?>
		<a class="button" href="<?php echo esc_url( $export ); ?>" data-tbk-export-rooms><?php esc_html_e( 'Export arrivals (CSV, next 30 days)', 'tour-booking' ); ?></a>
		<a class="button-link" href="<?php echo esc_url( tbk_admin_url( 'tbk-bookings', array( 'tour_id' => $post->ID ) ) ); ?>"><?php esc_html_e( 'Bookings for this hotel', 'tour-booking' ); ?></a>
	</p>
</div>
