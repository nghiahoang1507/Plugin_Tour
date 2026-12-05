<?php
/**
 * Departures overview across all tours.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.NonceVerification.Recommended
$from    = isset( $_GET['from'] ) ? tbk_sanitize_date( wp_unslash( $_GET['from'] ) ) : '';
$to      = isset( $_GET['to'] ) ? tbk_sanitize_date( wp_unslash( $_GET['to'] ) ) : '';
$tour_id = isset( $_GET['tour_id'] ) ? absint( $_GET['tour_id'] ) : 0;
// phpcs:enable
$from = $from ? $from : tbk_today();
$to   = $to ? $to : wp_date( 'Y-m-d', strtotime( '+30 days' ) );
$rows = TBK_Departures::query(
	array(
		'tour_id' => $tour_id,
		'from'    => $from,
		'to'      => $to,
		'limit'   => 500,
	)
);
$tours = get_posts(
	array(
		'post_type'      => TBK_Post_Types::POST_TYPE,
		'posts_per_page' => 300,
		'post_status'    => array( 'publish', 'draft', 'private' ),
		'orderby'        => 'title',
		'order'          => 'ASC',
	)
);
$totals = array(
	'cap'    => 0,
	'booked' => 0,
	'held'   => 0,
);
?>
<div class="wrap tbk-admin-wrap">
	<h1><?php esc_html_e( 'Departures', 'tour-booking' ); ?></h1>
	<form method="get" class="tbk-filterbar">
		<input type="hidden" name="post_type" value="<?php echo esc_attr( TBK_Post_Types::POST_TYPE ); ?>">
		<input type="hidden" name="page" value="tbk-departures">
		<select name="tour_id">
			<option value=""><?php esc_html_e( 'All tours', 'tour-booking' ); ?></option>
			<?php foreach ( $tours as $t ) : ?>
				<option value="<?php echo esc_attr( $t->ID ); ?>" <?php selected( $tour_id, $t->ID ); ?>><?php echo esc_html( $t->post_title ); ?></option>
			<?php endforeach; ?>
		</select>
		<label><?php esc_html_e( 'From', 'tour-booking' ); ?> <input type="date" name="from" value="<?php echo esc_attr( $from ); ?>"></label>
		<label><?php esc_html_e( 'To', 'tour-booking' ); ?> <input type="date" name="to" value="<?php echo esc_attr( $to ); ?>"></label>
		<button class="button"><?php esc_html_e( 'Show', 'tour-booking' ); ?></button>
	</form>

	<table class="widefat striped tbk-dep-overview">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Date', 'tour-booking' ); ?></th>
				<th><?php esc_html_e( 'Tour', 'tour-booking' ); ?></th>
				<th class="num"><?php esc_html_e( 'Seats', 'tour-booking' ); ?></th>
				<th class="num"><?php esc_html_e( 'Confirmed', 'tour-booking' ); ?></th>
				<th class="num"><?php esc_html_e( 'Held / unpaid', 'tour-booking' ); ?></th>
				<th class="num"><?php esc_html_e( 'Left', 'tour-booking' ); ?></th>
				<th><?php esc_html_e( 'Load', 'tour-booking' ); ?></th>
				<th><?php esc_html_e( 'Status', 'tour-booking' ); ?></th>
				<th></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( ! $rows ) : ?>
			<tr><td colspan="9"><?php esc_html_e( 'No departures in this period.', 'tour-booking' ); ?></td></tr>
		<?php endif; ?>
		<?php foreach ( $rows as $r ) : ?>
			<?php
			$totals['cap']    += $r->capacity;
			$totals['booked'] += $r->seats_booked;
			$totals['held']   += $r->seats_held;
			$pct               = $r->capacity ? min( 100, round( $r->seats_used / $r->capacity * 100 ) ) : 0;
			?>
			<tr>
				<td><strong><?php echo esc_html( tbk_format_date_long( $r->start_date ) ); ?></strong> <?php echo esc_html( $r->start_time ); ?></td>
				<td><a href="<?php echo esc_url( get_edit_post_link( $r->tour_id ) ); ?>#tbk_tour_departures"><?php echo esc_html( get_the_title( $r->tour_id ) ); ?></a> <?php echo $r->label ? '<small>' . esc_html( $r->label ) . '</small>' : ''; ?></td>
				<td class="num"><?php echo esc_html( $r->capacity ); ?></td>
				<td class="num"><?php echo esc_html( $r->seats_booked ); ?></td>
				<td class="num"><?php echo esc_html( $r->seats_held ); ?></td>
				<td class="num"><strong><?php echo esc_html( $r->seats_left ); ?></strong></td>
				<td><span class="tbk-meter" title="<?php echo esc_attr( $pct ); ?>%"><span style="width:<?php echo esc_attr( $pct ); ?>%"></span></span></td>
				<td><span class="tbk-status tbk-status--dep-<?php echo esc_attr( $r->status ); ?>"><?php echo esc_html( 'open' === $r->status ? __( 'Open', 'tour-booking' ) : ( 'closed' === $r->status ? __( 'Closed', 'tour-booking' ) : __( 'Cancelled', 'tour-booking' ) ) ); ?></span></td>
				<td class="tbk-actions">
					<a href="<?php echo esc_url( tbk_admin_url( 'tbk-bookings', array( 'departure_id' => $r->id ) ) ); ?>"><?php esc_html_e( 'Bookings', 'tour-booking' ); ?></a> ·
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tbk_export_manifest&departure=' . $r->id ), 'tbk_export' ) ); ?>"><?php esc_html_e( 'Passenger list', 'tour-booking' ); ?></a>
				</td>
			</tr>
		<?php endforeach; ?>
		</tbody>
		<?php if ( $rows ) : ?>
			<tfoot><tr><th colspan="2"><?php esc_html_e( 'Total', 'tour-booking' ); ?></th><th class="num"><?php echo esc_html( $totals['cap'] ); ?></th><th class="num"><?php echo esc_html( $totals['booked'] ); ?></th><th class="num"><?php echo esc_html( $totals['held'] ); ?></th><th class="num"><?php echo esc_html( max( 0, $totals['cap'] - $totals['booked'] - $totals['held'] ) ); ?></th><th colspan="3"></th></tr></tfoot>
		<?php endif; ?>
	</table>
</div>
