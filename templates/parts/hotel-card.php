<?php
/**
 * Hotel card.
 *
 * @var int   $hotel_id Hotel.
 * @var array $filters  Current filters (dates carried to the hotel page).
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$price = get_post_meta( $hotel_id, '_tbk_price_from', true );
$stars = (int) tbk_get_tour_meta( $hotel_id, 'stars', 0 );
$dest  = tbk_term_list( $hotel_id, 'tbk_destination' );
$addr  = tbk_get_tour_meta( $hotel_id, 'address' );
$args  = array();
if ( ! empty( $filters['check_in'] ) && ! empty( $filters['check_out'] ) ) {
	$args = array(
		'tbk_in'     => $filters['check_in'],
		'tbk_out'    => $filters['check_out'],
		'tbk_guests' => max( 1, (int) $filters['guests'] ),
	);
}
$url = add_query_arg( $args, get_permalink( $hotel_id ) );
?>
<article class="tbk-card tbk-card--hotel">
	<a class="tbk-card__media" href="<?php echo esc_url( $url ); ?>" tabindex="-1" aria-hidden="true">
		<?php
		if ( has_post_thumbnail( $hotel_id ) ) {
			echo get_the_post_thumbnail( $hotel_id, 'medium_large', array( 'loading' => 'lazy', 'sizes' => '(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw' ) );
		} else {
			echo '<span class="tbk-card__placeholder"></span>';
		}
		?>
		<?php if ( $stars ) : ?>
			<span class="tbk-badge tbk-stars"><?php echo esc_html( str_repeat( '★', $stars ) ); ?></span>
		<?php endif; ?>
	</a>
	<div class="tbk-card__body">
		<?php if ( $dest ) : ?>
			<p class="tbk-eyebrow"><?php echo esc_html( $dest ); ?></p>
		<?php endif; ?>
		<h3 class="tbk-card__title"><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( get_the_title( $hotel_id ) ); ?></a></h3>
		<?php if ( $addr ) : ?>
			<ul class="tbk-card__meta"><li><?php echo esc_html( $addr ); ?></li></ul>
		<?php endif; ?>
		<div class="tbk-card__foot">
			<?php if ( '' !== (string) $price ) : ?>
				<p class="tbk-card__price">
					<small><?php esc_html_e( 'From', 'tour-booking' ); ?></small>
					<strong><?php echo wp_kses_post( tbk_price( $price ) ); ?></strong>
					<small><?php esc_html_e( '/ night', 'tour-booking' ); ?></small>
				</p>
			<?php endif; ?>
			<a class="tbk-btn tbk-btn--ghost tbk-btn--sm" href="<?php echo esc_url( $url ); ?>"><?php esc_html_e( 'View rooms', 'tour-booking' ); ?></a>
		</div>
	</div>
</article>
