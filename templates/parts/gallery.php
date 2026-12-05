<?php
/**
 * Gallery: one large image + up to 4 thumbnails; all images open in a lightbox.
 *
 * @var array $tour Tour.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$ids = $tour['gallery'];
if ( ! $ids ) {
	return;
}
$shown = array_slice( $ids, 0, 5 );
$more  = count( $ids ) - count( $shown );
?>
<div class="tbk-gallery tbk-gallery--<?php echo esc_attr( count( $shown ) ); ?>" data-tbk-gallery>
	<?php foreach ( $shown as $i => $aid ) : ?>
		<a class="tbk-gallery__item" href="<?php echo esc_url( wp_get_attachment_image_url( $aid, 'full' ) ); ?>" data-index="<?php echo esc_attr( $i ); ?>">
			<?php
			echo wp_get_attachment_image(
				$aid,
				0 === $i ? 'large' : 'medium_large',
				false,
				array(
					'loading'       => 0 === $i ? 'eager' : 'lazy',
					'fetchpriority' => 0 === $i ? 'high' : 'auto',
					'sizes'         => 0 === $i ? '(max-width: 768px) 100vw, 60vw' : '(max-width: 768px) 50vw, 20vw',
				)
			);
			?>
			<?php if ( 4 === $i && $more > 0 ) : ?>
				<span class="tbk-gallery__more">+<?php echo esc_html( $more ); ?></span>
			<?php endif; ?>
		</a>
	<?php endforeach; ?>
	<?php foreach ( array_slice( $ids, 5 ) as $j => $aid ) : ?>
		<a class="tbk-gallery__item tbk-gallery__item--hidden" href="<?php echo esc_url( wp_get_attachment_image_url( $aid, 'full' ) ); ?>" data-index="<?php echo esc_attr( $j + 5 ); ?>" hidden></a>
	<?php endforeach; ?>
	<?php if ( count( $ids ) > 1 ) : ?>
		<button type="button" class="tbk-gallery__all" data-tbk-gallery-open>
			<?php
			/* translators: %d: number of photos */
			echo esc_html( sprintf( _n( 'View %d photo', 'View all %d photos', count( $ids ), 'tour-booking' ), count( $ids ) ) );
			?>
		</button>
	<?php endif; ?>
</div>
