<?php
/**
 * Hotel booking card (dates → guests → rooms → contact).
 *
 * @var array $hotel Hotel data.
 * @var array $atts  sticky, mobile_bar.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$atts    = isset( $atts ) ? $atts : array();
$hid     = $hotel['id'];
$uid     = 'tbk-h' . $hid . '-' . wp_rand( 100, 999 );
$sticky  = ! isset( $atts['sticky'] ) || 'no' !== $atts['sticky'];
$bar     = ! isset( $atts['mobile_bar'] ) || 'no' !== $atts['mobile_bar'];
$from    = '' !== (string) $hotel['price_from'] ? (float) $hotel['price_from'] : 0;
$deposit = tbk_get_tour_meta( $hid, 'deposit_type', 'none' );
$dep_req = 'yes' === tbk_get_tour_meta( $hid, 'deposit_only', 'no' );
// phpcs:disable WordPress.Security.NonceVerification.Recommended
$pre_in  = isset( $_GET['tbk_in'] ) ? tbk_sanitize_date( wp_unslash( $_GET['tbk_in'] ) ) : '';
$pre_out = isset( $_GET['tbk_out'] ) ? tbk_sanitize_date( wp_unslash( $_GET['tbk_out'] ) ) : '';
$pre_g   = isset( $_GET['tbk_guests'] ) ? max( 1, absint( $_GET['tbk_guests'] ) ) : 2;
// phpcs:enable
$config  = array(
	'hotelId'   => $hid,
	'minNights' => $hotel['min_nights'],
);
?>
<div class="tbk tbk-booking tbk-booking--hotel<?php echo $sticky ? ' is-sticky' : ''; ?><?php echo $bar ? ' has-mobile-bar' : ''; ?>" data-tbk-hotel data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" id="<?php echo esc_attr( $uid ); ?>">
	<div class="tbk-booking__backdrop" data-tbk-close></div>
	<div class="tbk-booking__card" role="region" aria-label="<?php esc_attr_e( 'Book a room', 'tour-booking' ); ?>">
		<button type="button" class="tbk-booking__close" data-tbk-close aria-label="<?php esc_attr_e( 'Close', 'tour-booking' ); ?>">×</button>
		<?php if ( $from ) : ?>
			<div class="tbk-booking__head">
				<span class="tbk-booking__from"><?php esc_html_e( 'From', 'tour-booking' ); ?></span>
				<span class="tbk-booking__price"><strong><?php echo wp_kses_post( tbk_price( $from ) ); ?></strong><span class="tbk-booking__per"><?php esc_html_e( '/ night', 'tour-booking' ); ?></span></span>
			</div>
		<?php endif; ?>
		<form class="tbk-form" data-tbk-form="hotel" novalidate>
			<input type="hidden" name="hotel_id" value="<?php echo esc_attr( $hid ); ?>">
			<div class="tbk-step">
				<div class="tbk-step__title"><?php esc_html_e( 'Dates', 'tour-booking' ); ?></div>
				<div class="tbk-input-row tbk-dates">
					<div class="tbk-input">
						<label for="<?php echo esc_attr( $uid ); ?>-in"><?php esc_html_e( 'Check-in', 'tour-booking' ); ?></label>
						<input type="date" id="<?php echo esc_attr( $uid ); ?>-in" name="check_in" min="<?php echo esc_attr( tbk_today() ); ?>" value="<?php echo esc_attr( $pre_in ); ?>" required>
					</div>
					<div class="tbk-input">
						<label for="<?php echo esc_attr( $uid ); ?>-out"><?php esc_html_e( 'Check-out', 'tour-booking' ); ?></label>
						<input type="date" id="<?php echo esc_attr( $uid ); ?>-out" name="check_out" min="<?php echo esc_attr( tbk_today() ); ?>" value="<?php echo esc_attr( $pre_out ); ?>" required>
					</div>
				</div>
				<p class="tbk-stay" data-tbk-stay hidden></p>
			</div>
			<div class="tbk-step">
				<div class="tbk-step__title"><?php esc_html_e( 'Guests', 'tour-booking' ); ?></div>
				<?php foreach ( array( 'adults' => array( __( 'Adults', 'tour-booking' ), 1, $pre_g ), 'children' => array( __( 'Children', 'tour-booking' ), 0, 0 ) ) as $name => $g ) : ?>
					<div class="tbk-stepper" data-guest="<?php echo esc_attr( $name ); ?>">
						<div class="tbk-stepper__label"><span><?php echo esc_html( $g[0] ); ?></span></div>
						<div class="tbk-stepper__ctrl">
							<button type="button" class="tbk-stepper__btn" data-step="-1" aria-label="−">−</button>
							<input type="number" inputmode="numeric" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $g[2] ); ?>" min="<?php echo esc_attr( $g[1] ); ?>" max="50" aria-label="<?php echo esc_attr( $g[0] ); ?>">
							<button type="button" class="tbk-stepper__btn" data-step="1" aria-label="+">+</button>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
			<div class="tbk-step">
				<div class="tbk-step__title"><?php esc_html_e( 'Rooms', 'tour-booking' ); ?></div>
				<div class="tbk-roomlist" data-tbk-rooms><p class="tbk-muted tbk-roomlist__hint"><?php esc_html_e( 'Choose your dates to see available rooms.', 'tour-booking' ); ?></p></div>
			</div>
			<?php if ( 'none' !== $deposit ) : ?>
				<div class="tbk-step tbk-paymode">
					<div class="tbk-step__title"><?php esc_html_e( 'Payment', 'tour-booking' ); ?></div>
					<?php if ( ! $dep_req ) : ?>
						<label class="tbk-radio"><input type="radio" name="pay_mode" value="full" checked> <span><?php esc_html_e( 'Pay in full', 'tour-booking' ); ?></span></label>
					<?php endif; ?>
					<label class="tbk-radio"><input type="radio" name="pay_mode" value="deposit" <?php checked( $dep_req ); ?>> <span><?php esc_html_e( 'Pay a deposit now', 'tour-booking' ); ?> <strong data-tbk-deposit></strong></span></label>
				</div>
			<?php endif; ?>
			<div class="tbk-summary" data-tbk-summary aria-live="polite"></div>
			<div class="tbk-step tbk-step--contact" data-tbk-contact hidden>
				<div class="tbk-step__title"><?php esc_html_e( 'Contact details', 'tour-booking' ); ?></div>
				<?php echo tbk_get_template_html( 'parts/contact-fields.php', array( 'prefix' => $uid ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<p class="tbk-message" data-tbk-message role="alert" hidden></p>
			<button type="submit" class="tbk-btn tbk-btn--primary tbk-btn--block" data-tbk-submit disabled><?php esc_html_e( 'Book rooms', 'tour-booking' ); ?></button>
			<p class="tbk-fineprint"><?php esc_html_e( 'Rooms are held for you while you complete payment.', 'tour-booking' ); ?></p>
		</form>
	</div>
	<?php if ( $bar ) : ?>
		<div class="tbk-mobilebar">
			<div class="tbk-mobilebar__price">
				<small data-tbk-bar-label><?php esc_html_e( 'From', 'tour-booking' ); ?></small>
				<strong data-tbk-bar-price><?php echo $from ? wp_kses_post( tbk_price( $from ) ) : ''; ?></strong>
			</div>
			<button type="button" class="tbk-btn tbk-btn--primary" data-tbk-open><?php esc_html_e( 'Choose dates', 'tour-booking' ); ?></button>
		</div>
	<?php endif; ?>
</div>
