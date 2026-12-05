<?php
/**
 * Single tour layout: header + 65% content / 35% booking card.
 *
 * @var array  $tour       Tour data.
 * @var string $content    Post content HTML.
 * @var bool   $show_title Show H1 (false when the theme prints the title).
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$show_title = isset( $show_title ) ? $show_title : true;
$sections   = apply_filters(
	'tbk_tour_sections',
	array(
		'highlights' => __( 'Highlights', 'tour-booking' ),
		'overview'   => __( 'Overview', 'tour-booking' ),
		'itinerary'  => __( 'Itinerary', 'tour-booking' ),
		'includes'   => __( 'Included & surcharges', 'tour-booking' ),
		'pickups'    => __( 'Pickup points', 'tour-booking' ),
		'policy'     => __( 'Cancellation policy', 'tour-booking' ),
		'faq'        => __( 'FAQ', 'tour-booking' ),
	),
	$tour
);
?>
<article class="tbk tbk-tour" id="tbk-tour-<?php echo esc_attr( $tour['id'] ); ?>">
	<header class="tbk-tour__header tbk-container">
		<?php if ( $tour['destination'] ) : ?>
			<p class="tbk-eyebrow"><?php echo esc_html( $tour['destination'] ); ?></p>
		<?php endif; ?>
		<?php if ( $show_title ) : ?>
			<h1 class="tbk-tour__title"><?php echo esc_html( $tour['title'] ); ?></h1>
		<?php endif; ?>
		<?php if ( ! empty( $tour['tagline'] ) ) : ?>
			<p class="tbk-tour__tagline"><?php echo esc_html( $tour['tagline'] ); ?></p>
		<?php endif; ?>
		<?php echo tbk_get_template_html( 'parts/facts.php', array( 'tour' => $tour ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<?php echo tbk_get_template_html( 'parts/gallery.php', array( 'tour' => $tour ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	</header>

	<div class="tbk-tour__body tbk-container">
		<div class="tbk-tour__main">
			<?php
			foreach ( $sections as $key => $label ) {
				$html = '';
				if ( 'overview' === $key ) {
					$html = trim( (string) $content ) ? '<div class="tbk-prose">' . $content . '</div>' : '';
				} else {
					$html = tbk_get_template_html( 'parts/' . $key . '.php', array( 'tour' => $tour ) );
				}
				$html = apply_filters( 'tbk_tour_section_html', $html, $key, $tour );
				if ( '' === trim( wp_strip_all_tags( $html, true ) ) && false === strpos( $html, '<img' ) ) {
					continue;
				}
				printf(
					'<section class="tbk-section tbk-section--%1$s" id="tbk-%1$s"><h2 class="tbk-section__title">%2$s</h2>%3$s</section>',
					esc_attr( $key ),
					esc_html( $label ),
					$html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				);
			}
			?>
		</div>
		<aside class="tbk-tour__aside">
			<?php echo tbk_get_template_html( 'parts/booking-widget.php', array( 'tour' => $tour, 'atts' => array( 'sticky' => 'yes', 'mobile_bar' => 'yes' ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		</aside>
	</div>
</article>
