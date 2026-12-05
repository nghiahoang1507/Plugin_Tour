<?php
/**
 * Contact fields (name, phone, email, notes + honeypot).
 *
 * @var string $prefix ID prefix.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="tbk-contact">
	<div class="tbk-input">
		<label for="<?php echo esc_attr( $prefix ); ?>-name"><?php esc_html_e( 'Full name', 'tour-booking' ); ?> *</label>
		<input type="text" id="<?php echo esc_attr( $prefix ); ?>-name" name="name" autocomplete="name" required>
	</div>
	<div class="tbk-input-row">
		<div class="tbk-input">
			<label for="<?php echo esc_attr( $prefix ); ?>-phone"><?php esc_html_e( 'Phone', 'tour-booking' ); ?> *</label>
			<input type="tel" id="<?php echo esc_attr( $prefix ); ?>-phone" name="phone" autocomplete="tel" required>
		</div>
		<div class="tbk-input">
			<label for="<?php echo esc_attr( $prefix ); ?>-email"><?php esc_html_e( 'Email', 'tour-booking' ); ?> *</label>
			<input type="email" id="<?php echo esc_attr( $prefix ); ?>-email" name="email" autocomplete="email" required>
		</div>
	</div>
	<div class="tbk-input">
		<label for="<?php echo esc_attr( $prefix ); ?>-note"><?php esc_html_e( 'Notes', 'tour-booking' ); ?></label>
		<textarea id="<?php echo esc_attr( $prefix ); ?>-note" name="note" rows="2"></textarea>
	</div>
	<div class="tbk-hp" aria-hidden="true"><label>Website <input type="text" name="tbk_hp" tabindex="-1" autocomplete="off"></label></div>
</div>
