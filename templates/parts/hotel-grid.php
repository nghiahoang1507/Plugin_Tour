<?php
/**
 * Hotel grid with sort/filter bar.
 *
 * @var WP_Query $query   Query.
 * @var array    $filters Filters.
 * @var array    $atts    columns, filters, pagination.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$columns = max( 1, min( 4, absint( isset( $atts['columns'] ) ? $atts['columns'] : 3 ) ) );
$found   = (int) $query->found_posts;
$uid     = 'tbk-hf' . wp_rand( 100, 999 );
?>
<div class="tbk tbk-listing">
	<?php if ( ! isset( $atts['filters'] ) || 'no' !== $atts['filters'] ) : ?>
		<div class="tbk-filters">
			<div class="tbk-filters__bar">
				<p class="tbk-filters__count">
					<?php
					/* translators: %d: hotels */
					echo esc_html( sprintf( _n( '%d hotel', '%d hotels', $found, 'tour-booking' ), $found ) );
					if ( $filters['check_in'] && $filters['check_out'] ) {
						echo ' · ' . esc_html( tbk_format_date( $filters['check_in'], 'd/m' ) . ' → ' . tbk_format_date( $filters['check_out'], 'd/m' ) );
					}
					?>
				</p>
				<button type="button" class="tbk-btn tbk-btn--ghost tbk-btn--sm tbk-filters__toggle" aria-expanded="false" aria-controls="<?php echo esc_attr( $uid ); ?>" data-tbk-filter-toggle><?php esc_html_e( 'Filter hotels', 'tour-booking' ); ?></button>
			</div>
			<form class="tbk-filters__form" id="<?php echo esc_attr( $uid ); ?>" method="get">
				<?php foreach ( array( 'tbk_dest' => 'destination', 'tbk_in' => 'check_in', 'tbk_out' => 'check_out', 'tbk_guests' => 'guests' ) as $param => $key ) : ?>
					<?php if ( ! empty( $filters[ $key ] ) && ! ( 'guests' === $key && 1 === (int) $filters[ $key ] ) ) : ?>
						<input type="hidden" name="<?php echo esc_attr( $param ); ?>" value="<?php echo esc_attr( $filters[ $key ] ); ?>">
					<?php endif; ?>
				<?php endforeach; ?>
				<label class="tbk-filters__field"><span><?php esc_html_e( 'Stars', 'tour-booking' ); ?></span>
					<select name="tbk_stars" data-tbk-autosubmit>
						<option value=""><?php esc_html_e( 'Any', 'tour-booking' ); ?></option>
						<?php for ( $i = 2; $i <= 5; $i++ ) : ?>
							<option value="<?php echo esc_attr( $i ); ?>" <?php selected( (int) $filters['stars'], $i ); ?>><?php echo esc_html( str_repeat( '★', $i ) . '+' ); ?></option>
						<?php endfor; ?>
					</select>
				</label>
				<label class="tbk-filters__field"><span><?php esc_html_e( 'Sort by', 'tour-booking' ); ?></span>
					<select name="tbk_sort" data-tbk-autosubmit>
						<option value=""><?php esc_html_e( 'Recommended', 'tour-booking' ); ?></option>
						<option value="price_asc" <?php selected( $filters['sort'], 'price_asc' ); ?>><?php esc_html_e( 'Price: low to high', 'tour-booking' ); ?></option>
						<option value="price_desc" <?php selected( $filters['sort'], 'price_desc' ); ?>><?php esc_html_e( 'Price: high to low', 'tour-booking' ); ?></option>
						<option value="stars" <?php selected( $filters['sort'], 'stars' ); ?>><?php esc_html_e( 'Stars', 'tour-booking' ); ?></option>
					</select>
				</label>
			</form>
		</div>
	<?php endif; ?>
	<?php if ( $query->have_posts() ) : ?>
		<div class="tbk-grid tbk-grid--<?php echo esc_attr( $columns ); ?>">
			<?php
			while ( $query->have_posts() ) {
				$query->the_post();
				echo tbk_get_template_html( 'parts/hotel-card.php', array( 'hotel_id' => get_the_ID(), 'filters' => $filters ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
			?>
		</div>
		<?php if ( ( ! isset( $atts['pagination'] ) || 'no' !== $atts['pagination'] ) && $query->max_num_pages > 1 ) : ?>
			<nav class="tbk-pagination">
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
			<p><strong><?php esc_html_e( 'No hotels match your search.', 'tour-booking' ); ?></strong></p>
			<p><?php esc_html_e( 'Try other dates, fewer guests or a different destination.', 'tour-booking' ); ?></p>
		</div>
	<?php endif; ?>
</div>
