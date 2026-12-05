<?php
/**
 * Included / not included / surcharges.
 *
 * @var array $tour Tour.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$groups = array_filter(
	array(
		'in'        => array( __( 'Included', 'tour-booking' ), $tour['includes'] ),
		'out'       => array( __( 'Not included', 'tour-booking' ), $tour['excludes'] ),
		'surcharge' => array( __( 'Surcharges', 'tour-booking' ), $tour['surcharge_info'] ),
	),
	static function ( $g ) {
		return ! empty( $g[1] );
	}
);
if ( ! $groups ) {
	return;
}
?>
<div class="tbk-includes">
	<?php foreach ( $groups as $key => $g ) : ?>
		<div class="tbk-includes__col">
			<h3 class="tbk-includes__title"><?php echo esc_html( $g[0] ); ?></h3>
			<ul class="tbk-checklist tbk-checklist--<?php echo esc_attr( $key ); ?>">
				<?php foreach ( $g[1] as $line ) : ?>
					<li><?php echo esc_html( $line ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endforeach; ?>
</div>
