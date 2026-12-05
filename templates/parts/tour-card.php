<?php
/**
 * Tour card used in grids.
 *
 * @var int $tour_id Tour.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$price   = get_post_meta( $tour_id, '_tbk_price_from', true );
$next    = get_post_meta( $tour_id, '_tbk_next_departure', true );
$left    = (int) get_post_meta( $tour_id, '_tbk_next_seats_left', true );
$compare = (float) tbk_get_tour_meta( $tour_id, 'compare_price' );
$dur     = tbk_duration_label( $tour_id );
$from    = tbk_term_list( $tour_id, 'tbk_departure_point' );
$dest    = tbk_term_list( $tour_id, 'tbk_destination' );
$mode    = tbk_get_tour_meta( $tour_id, 'booking_mode', 'scheduled' );
?>
<article class="tbk-card">
	<a class="tbk-card__media" href="<?php echo esc_url( get_permalink( $tour_id ) ); ?>" tabindex="-1" aria-hidden="true">
		<?php
		if ( has_post_thumbnail( $tour_id ) ) {
			echo get_the_post_thumbnail( $tour_id, 'medium_large', array( 'loading' => 'lazy', 'sizes' => '(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw' ) );
		} else {
			echo '<span class="tbk-card__placeholder"></span>';
		}
		?>
		<?php if ( $dur ) : ?>
			<span class="tbk-badge"><?php echo esc_html( $dur ); ?></span>
		<?php endif; ?>
	</a>
	<div class="tbk-card__body">
		<?php if ( $dest ) : ?>
			<p class="tbk-eyebrow"><?php echo esc_html( $dest ); ?></p>
		<?php endif; ?>
		<h3 class="tbk-card__title"><a href="<?php echo esc_url( get_permalink( $tour_id ) ); ?>"><?php echo esc_html( get_the_title( $tour_id ) ); ?></a></h3>
		<ul class="tbk-card__meta">
			<?php if ( $from ) : ?>
				<li>
					<?php
					/* translators: %s: departure point */
					echo esc_html( sprintf( __( 'From %s', 'tour-booking' ), $from ) );
					?>
				</li>
			<?php endif; ?>
			<?php if ( $next ) : ?>
				<li>
					<?php
					/* translators: %s: date */
					echo esc_html( sprintf( __( 'Next: %s', 'tour-booking' ), tbk_format_date( $next, 'd/m' ) ) );
					if ( $left > 0 && $left <= 5 ) {
						/* translators: %d: seats */
						echo ' <span class="tbk-card__few">' . esc_html( sprintf( _n( '%d seat left', '%d seats left', $left, 'tour-booking' ), $left ) ) . '</span>';
					}
					?>
				</li>
			<?php elseif ( 'scheduled' !== $mode ) : ?>
				<li><?php esc_html_e( 'Private tour – any date', 'tour-booking' ); ?></li>
			<?php endif; ?>
		</ul>
		<div class="tbk-card__foot">
			<?php if ( '' !== (string) $price ) : ?>
				<p class="tbk-card__price">
					<small><?php esc_html_e( 'From', 'tour-booking' ); ?></small>
					<strong><?php echo wp_kses_post( tbk_price( $price ) ); ?></strong>
					<?php if ( $compare > (float) $price ) : ?>
						<del><?php echo wp_kses_post( tbk_price( $compare ) ); ?></del>
					<?php endif; ?>
					<small><?php esc_html_e( '/ guest', 'tour-booking' ); ?></small>
				</p>
			<?php endif; ?>
			<a class="tbk-btn tbk-btn--ghost tbk-btn--sm" href="<?php echo esc_url( get_permalink( $tour_id ) ); ?>"><?php esc_html_e( 'View tour', 'tour-booking' ); ?></a>
		</div>
	</div>
</article>
