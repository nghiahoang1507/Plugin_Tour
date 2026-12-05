<?php
/**
 * Highlights.
 *
 * @var array $tour Tour.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $tour['highlights'] ) ) {
	return;
}
?>
<ul class="tbk-checklist tbk-checklist--highlights">
	<?php foreach ( $tour['highlights'] as $line ) : ?>
		<li><?php echo esc_html( $line ); ?></li>
	<?php endforeach; ?>
</ul>
