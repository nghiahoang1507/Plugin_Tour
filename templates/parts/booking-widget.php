<?php
/**
 * Booking card (desktop: sticky right column; mobile: bottom bar + sheet).
 *
 * @var array $tour Tour data.
 * @var array $atts sticky, mobile_bar.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$atts     = isset( $atts ) ? $atts : array();
$tour_id  = $tour['id'];
$mode     = in_array( $tour['booking_mode'], array( 'scheduled', 'private', 'both' ), true ) ? $tour['booking_mode'] : 'scheduled';
$types    = $tour['guest_types'];
$prices   = array(
	'adult'  => (float) tbk_get_tour_meta( $tour_id, 'price_adult', 0 ),
	'child'  => (float) tbk_get_tour_meta( $tour_id, 'price_child', 0 ),
	'infant' => (float) tbk_get_tour_meta( $tour_id, 'price_infant', 0 ),
);
$deposit  = tbk_get_tour_meta( $tour_id, 'deposit_type', 'none' );
$dep_only = 'yes' === tbk_get_tour_meta( $tour_id, 'deposit_only', 'no' );
$next     = $tour['next_departure'];
$config   = array(
	'tourId'       => $tour_id,
	'mode'         => $mode,
	'initialMonth' => $next ? substr( $next, 0, 7 ) : wp_date( 'Y-m' ),
	'maxGuests'    => (int) tbk_get_tour_meta( $tour_id, 'max_guests', 0 ),
	'minGuests'    => (int) tbk_get_tour_meta( $tour_id, 'min_guests', 1 ),
);
$from     = '' !== (string) $tour['price_from'] ? (float) $tour['price_from'] : $prices['adult'];
$compare  = (float) $tour['compare_price'];
$uid      = 'tbk-b' . $tour_id . '-' . wp_rand( 100, 999 );
$sticky   = ! isset( $atts['sticky'] ) || 'no' !== $atts['sticky'];
$bar      = ! isset( $atts['mobile_bar'] ) || 'no' !== $atts['mobile_bar'];

$guest_rows = static function ( $prefix, $show_price ) use ( $types, $prices ) {
	foreach ( $types as $key => $label ) {
		$name = 'adult' === $key ? 'adults' : ( 'child' === $key ? 'children' : 'infants' );
		$min  = 'adult' === $key ? 1 : 0;
		?>
		<div class="tbk-stepper" data-guest="<?php echo esc_attr( $key ); ?>">
			<div class="tbk-stepper__label">
				<span><?php echo esc_html( $label ); ?></span>
				<?php if ( $show_price ) : ?>
					<small class="tbk-stepper__price" data-unit="<?php echo esc_attr( $key ); ?>"><?php echo wp_kses_post( tbk_price( $prices[ $key ] ) ); ?></small>
				<?php endif; ?>
			</div>
			<div class="tbk-stepper__ctrl">
				<button type="button" class="tbk-stepper__btn" data-step="-1" aria-label="<?php /* translators: %s: guest type */ echo esc_attr( sprintf( __( 'Fewer: %s', 'tour-booking' ), $label ) ); ?>">−</button>
				<input type="number" inputmode="numeric" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $min ); ?>" min="<?php echo esc_attr( $min ); ?>" max="99" aria-label="<?php echo esc_attr( $label ); ?>" id="<?php echo esc_attr( $prefix . '-' . $name ); ?>">
				<button type="button" class="tbk-stepper__btn" data-step="1" aria-label="<?php /* translators: %s: guest type */ echo esc_attr( sprintf( __( 'More: %s', 'tour-booking' ), $label ) ); ?>">+</button>
			</div>
		</div>
		<?php
	}
};

$contact_fields = static function ( $prefix ) {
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
	<?php
};
?>
<div class="tbk tbk-booking<?php echo $sticky ? ' is-sticky' : ''; ?><?php echo $bar ? ' has-mobile-bar' : ''; ?>" data-tbk-booking data-config="<?php echo esc_attr( wp_json_encode( $config ) ); ?>" id="<?php echo esc_attr( $uid ); ?>">
	<div class="tbk-booking__backdrop" data-tbk-close></div>
	<div class="tbk-booking__card" role="region" aria-label="<?php esc_attr_e( 'Book this tour', 'tour-booking' ); ?>">
		<button type="button" class="tbk-booking__close" data-tbk-close aria-label="<?php esc_attr_e( 'Close', 'tour-booking' ); ?>">×</button>

		<div class="tbk-booking__head">
			<span class="tbk-booking__from"><?php esc_html_e( 'From', 'tour-booking' ); ?></span>
			<span class="tbk-booking__price">
				<strong data-tbk-head-price><?php echo wp_kses_post( tbk_price( $from ) ); ?></strong>
				<?php if ( $compare > $from ) : ?>
					<del><?php echo wp_kses_post( tbk_price( $compare ) ); ?></del>
				<?php endif; ?>
				<span class="tbk-booking__per"><?php esc_html_e( '/ guest', 'tour-booking' ); ?></span>
			</span>
		</div>

		<?php if ( 'both' === $mode ) : ?>
			<div class="tbk-segment" role="tablist">
				<button type="button" role="tab" class="is-active" data-tbk-tab="scheduled" aria-selected="true"><?php esc_html_e( 'Join a departure', 'tour-booking' ); ?></button>
				<button type="button" role="tab" data-tbk-tab="private" aria-selected="false"><?php esc_html_e( 'Private tour', 'tour-booking' ); ?></button>
			</div>
		<?php endif; ?>

		<?php if ( 'private' !== $mode ) : ?>
		<form class="tbk-form" data-tbk-form="scheduled" novalidate>
			<input type="hidden" name="tour_id" value="<?php echo esc_attr( $tour_id ); ?>">
			<input type="hidden" name="departure_id" value="">

			<div class="tbk-step">
				<div class="tbk-step__title"><?php esc_html_e( 'Departure date', 'tour-booking' ); ?></div>
				<div class="tbk-cal" data-tbk-cal>
					<div class="tbk-cal__nav">
						<button type="button" class="tbk-cal__arrow" data-cal-prev aria-label="<?php esc_attr_e( 'Previous month', 'tour-booking' ); ?>">‹</button>
						<span class="tbk-cal__month" data-cal-label aria-live="polite"></span>
						<button type="button" class="tbk-cal__arrow" data-cal-next aria-label="<?php esc_attr_e( 'Next month', 'tour-booking' ); ?>">›</button>
					</div>
					<div class="tbk-cal__grid" data-cal-grid></div>
					<p class="tbk-cal__empty" data-cal-empty hidden></p>
				</div>
				<div class="tbk-selected" data-tbk-selected hidden></div>
			</div>

			<div class="tbk-step">
				<div class="tbk-step__title"><?php esc_html_e( 'Guests', 'tour-booking' ); ?></div>
				<?php $guest_rows( $uid . '-s', true ); ?>
			</div>

			<?php if ( $tour['pickup_points'] ) : ?>
				<div class="tbk-step">
					<label class="tbk-step__title" for="<?php echo esc_attr( $uid ); ?>-pickup"><?php esc_html_e( 'Pickup point', 'tour-booking' ); ?></label>
					<select name="pickup" id="<?php echo esc_attr( $uid ); ?>-pickup" class="tbk-select">
						<?php foreach ( $tour['pickup_points'] as $i => $p ) : ?>
							<option value="<?php echo esc_attr( $i ); ?>">
								<?php
								echo esc_html( trim( ( ! empty( $p['time'] ) ? $p['time'] . ' · ' : '' ) . $p['name'] ) );
								if ( ! empty( $p['price'] ) && (float) $p['price'] > 0 ) {
									echo esc_html( ' (+' . tbk_price_text( $p['price'] ) . ')' );
								}
								?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>

			<?php if ( $tour['extras'] ) : ?>
				<div class="tbk-step">
					<div class="tbk-step__title"><?php esc_html_e( 'Add-ons', 'tour-booking' ); ?></div>
					<?php foreach ( $tour['extras'] as $ex ) : ?>
						<?php
						if ( empty( $ex['id'] ) ) {
							continue;
						}
						$per = 'person' === $ex['unit'];
						?>
						<?php if ( $per ) : ?>
							<label class="tbk-extra">
								<input type="checkbox" name="extras[<?php echo esc_attr( $ex['id'] ); ?>]" value="1">
								<span class="tbk-extra__name"><?php echo esc_html( $ex['name'] ); ?></span>
								<span class="tbk-extra__price"><?php echo wp_kses_post( tbk_price( $ex['price'] ) ); ?> <?php esc_html_e( '/ guest', 'tour-booking' ); ?></span>
							</label>
						<?php else : ?>
							<div class="tbk-stepper tbk-stepper--extra">
								<div class="tbk-stepper__label">
									<span><?php echo esc_html( $ex['name'] ); ?></span>
									<small class="tbk-stepper__price"><?php echo wp_kses_post( tbk_price( $ex['price'] ) ); ?></small>
								</div>
								<div class="tbk-stepper__ctrl">
									<button type="button" class="tbk-stepper__btn" data-step="-1" aria-label="−">−</button>
									<input type="number" name="extras[<?php echo esc_attr( $ex['id'] ); ?>]" value="0" min="0" max="20" aria-label="<?php echo esc_attr( $ex['name'] ); ?>">
									<button type="button" class="tbk-stepper__btn" data-step="1" aria-label="+">+</button>
								</div>
							</div>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>

			<?php if ( TBK_Hotels::tour_hotels( $tour_id ) ) : ?>
				<?php $hotel_mode = tbk_get_tour_meta( $tour_id, 'hotel_mode', 'none' ); ?>
				<div class="tbk-step tbk-step--rooms" data-tbk-tour-rooms data-mode="<?php echo esc_attr( $hotel_mode ); ?>">
					<div class="tbk-step__title">
						<?php esc_html_e( 'Hotel rooms', 'tour-booking' ); ?>
						<?php if ( 'optional' === $hotel_mode ) : ?>
							<span class="tbk-optional"><?php esc_html_e( 'optional', 'tour-booking' ); ?></span>
						<?php endif; ?>
					</div>
					<p class="tbk-stay" data-tbk-stay hidden></p>
					<div class="tbk-roomlist" data-tbk-rooms><p class="tbk-muted tbk-roomlist__hint"><?php esc_html_e( 'Choose a departure date to see available rooms.', 'tour-booking' ); ?></p></div>
				</div>
			<?php endif; ?>

			<?php if ( 'none' !== $deposit ) : ?>
				<div class="tbk-step tbk-paymode" data-tbk-paymode>
					<div class="tbk-step__title"><?php esc_html_e( 'Payment', 'tour-booking' ); ?></div>
					<?php if ( ! $dep_only ) : ?>
						<label class="tbk-radio"><input type="radio" name="pay_mode" value="full" checked> <span><?php esc_html_e( 'Pay in full', 'tour-booking' ); ?></span></label>
					<?php endif; ?>
					<label class="tbk-radio"><input type="radio" name="pay_mode" value="deposit" <?php checked( $dep_only ); ?>> <span><?php esc_html_e( 'Pay a deposit now', 'tour-booking' ); ?> <strong data-tbk-deposit></strong></span></label>
				</div>
			<?php endif; ?>

			<div class="tbk-summary" data-tbk-summary aria-live="polite"></div>

			<div class="tbk-step tbk-step--contact" data-tbk-contact hidden>
				<div class="tbk-step__title"><?php esc_html_e( 'Contact details', 'tour-booking' ); ?></div>
				<?php $contact_fields( $uid . '-s' ); ?>
			</div>

			<p class="tbk-message" data-tbk-message role="alert" hidden></p>
			<button type="submit" class="tbk-btn tbk-btn--primary tbk-btn--block" data-tbk-submit disabled><?php esc_html_e( 'Book now', 'tour-booking' ); ?></button>
			<p class="tbk-fineprint"><?php esc_html_e( 'Seats are held for you while you complete payment.', 'tour-booking' ); ?></p>
		</form>
		<?php endif; ?>

		<?php if ( 'scheduled' !== $mode ) : ?>
		<form class="tbk-form" data-tbk-form="private" novalidate <?php echo 'both' === $mode ? 'hidden' : ''; ?>>
			<input type="hidden" name="tour_id" value="<?php echo esc_attr( $tour_id ); ?>">
			<p class="tbk-form__intro"><?php esc_html_e( 'Choose your preferred date and group size. We will confirm availability and send a quote.', 'tour-booking' ); ?></p>
			<div class="tbk-step">
				<label class="tbk-step__title" for="<?php echo esc_attr( $uid ); ?>-date"><?php esc_html_e( 'Preferred date', 'tour-booking' ); ?></label>
				<input type="date" class="tbk-select" id="<?php echo esc_attr( $uid ); ?>-date" name="date" min="<?php echo esc_attr( tbk_today() ); ?>" required>
			</div>
			<div class="tbk-step">
				<div class="tbk-step__title"><?php esc_html_e( 'Guests', 'tour-booking' ); ?></div>
				<?php $guest_rows( $uid . '-p', false ); ?>
			</div>
			<div class="tbk-step tbk-step--contact">
				<div class="tbk-step__title"><?php esc_html_e( 'Contact details', 'tour-booking' ); ?></div>
				<?php $contact_fields( $uid . '-p' ); ?>
			</div>
			<p class="tbk-message" data-tbk-message role="alert" hidden></p>
			<button type="submit" class="tbk-btn tbk-btn--primary tbk-btn--block"><?php esc_html_e( 'Send request', 'tour-booking' ); ?></button>
		</form>
		<?php endif; ?>
	</div>

	<?php if ( $bar ) : ?>
		<div class="tbk-mobilebar">
			<div class="tbk-mobilebar__price">
				<small data-tbk-bar-label><?php esc_html_e( 'From', 'tour-booking' ); ?></small>
				<strong data-tbk-bar-price><?php echo wp_kses_post( tbk_price( $from ) ); ?></strong>
			</div>
			<button type="button" class="tbk-btn tbk-btn--primary" data-tbk-open>
				<?php echo 'private' === $mode ? esc_html__( 'Request a quote', 'tour-booking' ) : esc_html__( 'Choose date', 'tour-booking' ); ?>
			</button>
		</div>
	<?php endif; ?>
</div>
