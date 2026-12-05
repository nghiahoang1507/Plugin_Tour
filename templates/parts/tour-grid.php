<?php
/**
 * Tour grid with filter bar.
 *
 * @var WP_Query $query   Query.
 * @var array    $filters Active filters.
 * @var array    $atts    columns, filters, pagination.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$columns = max( 1, min( 4, absint( isset( $atts['columns'] ) ? $atts['columns'] : 3 ) ) );
?>
<div class="tbk tbk-listing">
	<?php if ( ! isset( $atts['filters'] ) || 'no' !== $atts['filters'] ) : ?>
		<?php echo tbk_get_template_html( 'parts/filters.php', array( 'filters' => $filters, 'found' => (int) $query->found_posts ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<?php endif; ?>

	<?php if ( $query->have_posts() ) : ?>
		<div class="tbk-grid tbk-grid--<?php echo esc_attr( $columns ); ?>">
			<?php
			while ( $query->have_posts() ) {
				$query->the_post();
				echo tbk_get_template_html( 'parts/tour-card.php', array( 'tour_id' => get_the_ID() ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</div>
		<?php if ( ( ! isset( $atts['pagination'] ) || 'no' !== $atts['pagination'] ) && $query->max_num_pages > 1 ) : ?>
			<nav class="tbk-pagination" aria-label="<?php esc_attr_e( 'Tours pagination', 'tour-booking' ); ?>">
				<?php
				echo wp_kses_post(
					paginate_links(
						array(
							'total'     => $query->max_num_pages,
							'current'   => max( 1, absint( get_query_var( 'paged' ) ), absint( get_query_var( 'page' ) ) ),
							'prev_text' => '‹',
							'next_text' => '›',
						)
					)
				);
				?>
			</nav>
		<?php endif; ?>
	<?php else : ?>
		<div class="tbk-empty">
			<p><strong><?php esc_html_e( 'No tours match your search.', 'tour-booking' ); ?></strong></p>
			<p><?php esc_html_e( 'Try another date, fewer guests or a different destination.', 'tour-booking' ); ?></p>
		</div>
	<?php endif; ?>
</div>
