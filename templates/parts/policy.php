<?php
/**
 * Cancellation policy.
 *
 * @var array $tour Tour.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $tour['cancellation_policy'] ) ) {
	return;
}
?>
<div class="tbk-prose tbk-policy"><?php echo wp_kses_post( wpautop( $tour['cancellation_policy'] ) ); ?></div>
