<?php
/**
 * Pickup points.
 *
 * @var array $tour Tour.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $tour['pickup_points'] ) ) {
	return;
}
?>
<ul class="tbk-pickups">
	<?php foreach ( $tour['pickup_points'] as $p ) : ?>
		<li class="tbk-pickups__item">
			<?php if ( ! empty( $p['time'] ) ) : ?>
				<span class="tbk-pickups__time"><?php echo esc_html( $p['time'] ); ?></span>
			<?php endif; ?>
			<span class="tbk-pickups__name"><?php echo esc_html( $p['name'] ); ?></span>
			<?php if ( ! empty( $p['price'] ) && (float) $p['price'] > 0 ) : ?>
				<span class="tbk-pickups__price">+<?php echo wp_kses_post( tbk_price( $p['price'] ) ); ?> <?php esc_html_e( '/ guest', 'tour-booking' ); ?></span>
			<?php endif; ?>
		</li>
	<?php endforeach; ?>
</ul>
