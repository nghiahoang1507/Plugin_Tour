<?php
/**
 * Room types box on the hotel edit screen (rendered by admin.js).
 *
 * @var WP_Post $post Hotel.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="tbk-rooms-admin" data-hotel="<?php echo esc_attr( $post->ID ); ?>">
	<table class="widefat tbk-rooms-admin__table">
		<thead>
			<tr>
				<th class="tbk-col-img"></th>
				<th><?php esc_html_e( 'Room type', 'tour-booking' ); ?></th>
				<th class="num"><?php esc_html_e( 'Rooms', 'tour-booking' ); ?></th>
				<th><?php esc_html_e( 'Sleeps', 'tour-booking' ); ?></th>
				<th><?php esc_html_e( 'Price / night', 'tour-booking' ); ?></th>
				<th><?php esc_html_e( 'Status', 'tour-booking' ); ?></th>
				<th></th>
			</tr>
		</thead>
		<tbody class="tbk-rooms-admin__rows"><tr><td colspan="7"><?php esc_html_e( 'Loading…', 'tour-booking' ); ?></td></tr></tbody>
	</table>
	<span class="tbk-deps__msg tbk-rooms-admin__msg" aria-live="polite"></span>

	<details class="tbk-deps__panel tbk-rooms-admin__form" open>
		<summary data-label-add="<?php esc_attr_e( 'Add room type', 'tour-booking' ); ?>"><?php esc_html_e( 'Add room type', 'tour-booking' ); ?></summary>
		<input type="hidden" name="room_id" value="">
		<div class="tbk-deps__grid">
			<label class="tbk-span-2"><?php esc_html_e( 'Name', 'tour-booking' ); ?> *<input type="text" name="room_name" placeholder="<?php esc_attr_e( 'Deluxe Double, sea view', 'tour-booking' ); ?>"></label>
			<label><?php esc_html_e( 'Number of rooms', 'tour-booking' ); ?><input type="number" min="0" name="room_quantity" value="5"></label>
			<label><?php esc_html_e( 'Max adults', 'tour-booking' ); ?><input type="number" min="1" name="room_max_adults" value="2"></label>
			<label><?php esc_html_e( 'Max children', 'tour-booking' ); ?><input type="number" min="0" name="room_max_children" value="1"></label>
			<label><?php esc_html_e( 'Price / night', 'tour-booking' ); ?><input type="text" inputmode="decimal" name="room_base_price"></label>
			<label><?php esc_html_e( 'Weekend price / night', 'tour-booking' ); ?><input type="text" inputmode="decimal" name="room_weekend_price" placeholder="<?php esc_attr_e( 'same as above', 'tour-booking' ); ?>"></label>
			<label><?php esc_html_e( 'Extra beds allowed / room', 'tour-booking' ); ?><input type="number" min="0" name="room_max_extra_beds" value="0"></label>
			<label><?php esc_html_e( 'Extra bed / night', 'tour-booking' ); ?><input type="text" inputmode="decimal" name="room_extra_bed_price"></label>
			<label><?php esc_html_e( 'Beds', 'tour-booking' ); ?><input type="text" name="room_beds" placeholder="<?php esc_attr_e( '1 king bed', 'tour-booking' ); ?>"></label>
			<label><?php esc_html_e( 'Size (m²)', 'tour-booking' ); ?><input type="number" min="0" name="room_size"></label>
			<label><?php esc_html_e( 'View', 'tour-booking' ); ?><input type="text" name="room_view" placeholder="<?php esc_attr_e( 'Sea view', 'tour-booking' ); ?>"></label>
			<label><?php esc_html_e( 'Status', 'tour-booking' ); ?><select name="room_status"><option value="active"><?php esc_html_e( 'Active', 'tour-booking' ); ?></option><option value="inactive"><?php esc_html_e( 'Inactive', 'tour-booking' ); ?></option></select></label>
			<label class="tbk-span-2"><?php esc_html_e( 'Room amenities (one per line)', 'tour-booking' ); ?><textarea name="room_amenities" rows="3"></textarea></label>
			<label class="tbk-span-2"><?php esc_html_e( 'Description', 'tour-booking' ); ?><textarea name="room_description" rows="3"></textarea></label>
			<div class="tbk-term-image tbk-span-2"><span class="tbk-label"><?php esc_html_e( 'Photo', 'tour-booking' ); ?></span><input type="hidden" name="room_image_id" value=""><span class="tbk-term-image__preview"></span>
				<button type="button" class="button tbk-term-image__pick"><?php esc_html_e( 'Choose image', 'tour-booking' ); ?></button>
				<button type="button" class="button-link tbk-term-image__remove"><?php esc_html_e( 'Remove', 'tour-booking' ); ?></button></div>
			<div class="tbk-deps__actions tbk-span-2">
				<button type="button" class="button button-primary tbk-room-save"><?php esc_html_e( 'Save room type', 'tour-booking' ); ?></button>
				<button type="button" class="button-link tbk-room-reset" hidden><?php esc_html_e( 'Cancel', 'tour-booking' ); ?></button>
			</div>
		</div>
	</details>
	<p class="description"><?php esc_html_e( 'Weekend price applies to Friday and Saturday nights. Override any date (holidays, closures, fewer rooms on sale) in the box below.', 'tour-booking' ); ?></p>
</div>
