<?php
/**
 * Departures meta box on the tour edit screen (rendered by admin.js).
 *
 * @var WP_Post $post Tour.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$days = array();
for ( $i = 0; $i < 7; $i++ ) {
	$days[ $i ] = $GLOBALS['wp_locale']->get_weekday_abbrev( $GLOBALS['wp_locale']->get_weekday( $i ) );
}
$start = (int) get_option( 'start_of_week', 1 );
$order = array();
for ( $i = 0; $i < 7; $i++ ) {
	$order[] = ( $start + $i ) % 7;
}
?>
<div class="tbk-deps" data-tour="<?php echo esc_attr( $post->ID ); ?>">
	<div class="tbk-deps__toolbar">
		<select class="tbk-deps__scope">
			<option value="upcoming"><?php esc_html_e( 'Upcoming', 'tour-booking' ); ?></option>
			<option value="past"><?php esc_html_e( 'Past', 'tour-booking' ); ?></option>
			<option value="all"><?php esc_html_e( 'All', 'tour-booking' ); ?></option>
		</select>
		<select class="tbk-deps__bulk">
			<option value=""><?php esc_html_e( 'Bulk actions', 'tour-booking' ); ?></option>
			<option value="open"><?php esc_html_e( 'Open for booking', 'tour-booking' ); ?></option>
			<option value="closed"><?php esc_html_e( 'Close', 'tour-booking' ); ?></option>
			<option value="delete"><?php esc_html_e( 'Delete (no bookings only)', 'tour-booking' ); ?></option>
		</select>
		<button type="button" class="button tbk-deps__apply"><?php esc_html_e( 'Apply', 'tour-booking' ); ?></button>
		<span class="tbk-deps__msg" aria-live="polite"></span>
	</div>
	<table class="widefat tbk-deps__table">
		<thead>
			<tr>
				<td class="check-column"><input type="checkbox" class="tbk-deps__all"></td>
				<th><?php esc_html_e( 'Date', 'tour-booking' ); ?></th>
				<th><?php esc_html_e( 'Time', 'tour-booking' ); ?></th>
				<th class="num"><?php esc_html_e( 'Seats', 'tour-booking' ); ?></th>
				<th class="num"><?php esc_html_e( 'Booked', 'tour-booking' ); ?></th>
				<th class="num"><?php esc_html_e( 'Held', 'tour-booking' ); ?></th>
				<th class="num"><?php esc_html_e( 'Left', 'tour-booking' ); ?></th>
				<th><?php esc_html_e( 'Adult / child / infant price', 'tour-booking' ); ?></th>
				<th><?php esc_html_e( 'Status', 'tour-booking' ); ?></th>
				<th></th>
			</tr>
		</thead>
		<tbody class="tbk-deps__rows"><tr><td colspan="10"><?php esc_html_e( 'Loading…', 'tour-booking' ); ?></td></tr></tbody>
	</table>
	<p class="description"><?php esc_html_e( 'Empty price = use the tour price. Capacity cannot go below seats already booked or held.', 'tour-booking' ); ?></p>

	<div class="tbk-deps__forms">
		<details class="tbk-deps__panel" open>
			<summary><?php esc_html_e( 'Add a single departure', 'tour-booking' ); ?></summary>
			<div class="tbk-deps__grid" data-form="single">
				<label><?php esc_html_e( 'Date', 'tour-booking' ); ?><input type="date" name="start_date" required></label>
				<label><?php esc_html_e( 'Time', 'tour-booking' ); ?><input type="time" name="start_time"></label>
				<label><?php esc_html_e( 'Seats', 'tour-booking' ); ?><input type="number" min="0" name="capacity" placeholder="<?php echo esc_attr( TBK_Departures::default_capacity( $post->ID ) ); ?>"></label>
				<label><?php esc_html_e( 'Adult price', 'tour-booking' ); ?><input type="text" inputmode="decimal" name="price_adult"></label>
				<label><?php esc_html_e( 'Child price', 'tour-booking' ); ?><input type="text" inputmode="decimal" name="price_child"></label>
				<label><?php esc_html_e( 'Infant price', 'tour-booking' ); ?><input type="text" inputmode="decimal" name="price_infant"></label>
				<label><?php esc_html_e( 'Label', 'tour-booking' ); ?><input type="text" name="label" placeholder="<?php esc_attr_e( 'e.g. New Year', 'tour-booking' ); ?>"></label>
				<div class="tbk-deps__actions"><button type="button" class="button button-primary tbk-deps__add"><?php esc_html_e( 'Add departure', 'tour-booking' ); ?></button></div>
			</div>
		</details>
		<details class="tbk-deps__panel">
			<summary><?php esc_html_e( 'Generate a recurring schedule', 'tour-booking' ); ?></summary>
			<div class="tbk-deps__grid" data-form="generate">
				<label><?php esc_html_e( 'From', 'tour-booking' ); ?><input type="date" name="from" value="<?php echo esc_attr( tbk_today() ); ?>"></label>
				<label><?php esc_html_e( 'To', 'tour-booking' ); ?><input type="date" name="to" value="<?php echo esc_attr( wp_date( 'Y-m-d', strtotime( '+3 months' ) ) ); ?>"></label>
				<fieldset class="tbk-deps__weekdays"><legend><?php esc_html_e( 'Every', 'tour-booking' ); ?></legend>
					<?php foreach ( $order as $d ) : ?>
						<label><input type="checkbox" name="weekdays[]" value="<?php echo esc_attr( $d ); ?>" <?php checked( in_array( $d, array( 5, 6 ), true ) ); ?>> <?php echo esc_html( $days[ $d ] ); ?></label>
					<?php endforeach; ?>
				</fieldset>
				<label><?php esc_html_e( 'Time', 'tour-booking' ); ?><input type="time" name="time"></label>
				<label><?php esc_html_e( 'Seats', 'tour-booking' ); ?><input type="number" min="0" name="capacity" placeholder="<?php echo esc_attr( TBK_Departures::default_capacity( $post->ID ) ); ?>"></label>
				<label><?php esc_html_e( 'Adult price', 'tour-booking' ); ?><input type="text" inputmode="decimal" name="price_adult" placeholder="<?php esc_attr_e( 'tour price', 'tour-booking' ); ?>"></label>
				<label><?php esc_html_e( 'Child price', 'tour-booking' ); ?><input type="text" inputmode="decimal" name="price_child" placeholder="<?php esc_attr_e( 'tour price', 'tour-booking' ); ?>"></label>
				<label><?php esc_html_e( 'Infant price', 'tour-booking' ); ?><input type="text" inputmode="decimal" name="price_infant" placeholder="<?php esc_attr_e( 'tour price', 'tour-booking' ); ?>"></label>
				<div class="tbk-deps__actions"><button type="button" class="button button-primary tbk-deps__generate"><?php esc_html_e( 'Generate', 'tour-booking' ); ?></button></div>
			</div>
			<p class="description"><?php esc_html_e( 'Existing dates are skipped. Afterwards, edit holidays or special prices directly in the table.', 'tour-booking' ); ?></p>
		</details>
	</div>
</div>
