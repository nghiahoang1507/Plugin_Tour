<?php
/**
 * Room types of a hotel (cards).
 *
 * @var array $hotel Hotel data.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $hotel['rooms'] ) ) {
	return;
}
?>
<div class="tbk-rooms">
	<?php foreach ( $hotel['rooms'] as $room ) : ?>
		<article class="tbk-roomcard">
			<div class="tbk-roomcard__media">
				<?php
				if ( $room->image_id ) {
					echo wp_get_attachment_image( $room->image_id, 'medium_large', false, array( 'loading' => 'lazy' ) );
				} else {
					echo '<span class="tbk-card__placeholder"></span>';
				}
				?>
			</div>
			<div class="tbk-roomcard__body">
				<h3 class="tbk-roomcard__title"><?php echo esc_html( $room->name ); ?></h3>
				<ul class="tbk-roomcard__meta">
					<li>
						<?php
						/* translators: %d: adults */
						echo esc_html( sprintf( _n( '%d adult', '%d adults', $room->max_adults, 'tour-booking' ), $room->max_adults ) );
						if ( $room->max_children ) {
							/* translators: %d: children */
							echo esc_html( ' + ' . sprintf( _n( '%d child', '%d children', $room->max_children, 'tour-booking' ), $room->max_children ) );
						}
						?>
					</li>
					<?php if ( $room->beds ) : ?>
						<li><?php echo esc_html( $room->beds ); ?></li>
					<?php endif; ?>
					<?php if ( $room->size ) : ?>
						<li><?php echo esc_html( $room->size . ' m²' ); ?></li>
					<?php endif; ?>
					<?php if ( $room->view ) : ?>
						<li><?php echo esc_html( $room->view ); ?></li>
					<?php endif; ?>
				</ul>
				<?php if ( $room->description ) : ?>
					<div class="tbk-roomcard__desc tbk-prose"><?php echo wp_kses_post( wpautop( $room->description ) ); ?></div>
				<?php endif; ?>
				<?php $amen = tbk_lines( $room->amenities ); ?>
				<?php if ( $amen ) : ?>
					<ul class="tbk-chips">
						<?php foreach ( $amen as $a ) : ?>
							<li><?php echo esc_html( $a ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<div class="tbk-roomcard__foot">
					<p class="tbk-card__price">
						<small><?php esc_html_e( 'From', 'tour-booking' ); ?></small>
						<strong><?php echo wp_kses_post( tbk_price( (float) $room->base_price ) ); ?></strong>
						<small><?php esc_html_e( '/ night', 'tour-booking' ); ?></small>
					</p>
					<button type="button" class="tbk-btn tbk-btn--ghost tbk-btn--sm" data-tbk-pick-room="<?php echo esc_attr( $room->id ); ?>"><?php esc_html_e( 'Select room', 'tour-booking' ); ?></button>
				</div>
			</div>
		</article>
	<?php endforeach; ?>
</div>
