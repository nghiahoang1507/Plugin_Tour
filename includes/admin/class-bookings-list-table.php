<?php
/**
 * Bookings list table.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * List table.
 */
class TBK_Bookings_List_Table extends WP_List_Table {

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'booking',
				'plural'   => 'bookings',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Current filters from the URL.
	 *
	 * @return array
	 */
	public function current_filters() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$get = wp_unslash( $_GET );
		// phpcs:enable
		return array_filter(
			array(
				'status'       => isset( $get['status'] ) ? sanitize_key( $get['status'] ) : '',
				'tour_id'      => isset( $get['tour_id'] ) ? absint( $get['tour_id'] ) : 0,
				'departure_id' => isset( $get['departure_id'] ) ? absint( $get['departure_id'] ) : 0,
				'type'         => isset( $get['type'] ) && in_array( $get['type'], array( 'scheduled', 'private', 'hotel' ), true ) ? $get['type'] : '',
				'date_from'    => isset( $get['date_from'] ) ? tbk_sanitize_date( $get['date_from'] ) : '',
				'date_to'      => isset( $get['date_to'] ) ? tbk_sanitize_date( $get['date_to'] ) : '',
				's'            => isset( $get['s'] ) ? sanitize_text_field( $get['s'] ) : '',
			)
		);
	}

	/**
	 * Query args for TBK_Bookings::query.
	 *
	 * @return array
	 */
	public function query_args() {
		$f = $this->current_filters();
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		$orderby = isset( $_GET['orderby'] ) ? sanitize_key( $_GET['orderby'] ) : 'created_at';
		$order   = isset( $_GET['order'] ) ? sanitize_key( $_GET['order'] ) : 'desc';
		// phpcs:enable
		return array(
			'status'       => isset( $f['status'] ) ? $f['status'] : '',
			'exclude'      => empty( $f['status'] ) ? array( 'held', 'expired' ) : array(),
			'tour_id'      => isset( $f['tour_id'] ) ? $f['tour_id'] : 0,
			'departure_id' => isset( $f['departure_id'] ) ? $f['departure_id'] : 0,
			'type'         => isset( $f['type'] ) ? $f['type'] : '',
			'date_from'    => isset( $f['date_from'] ) ? $f['date_from'] : '',
			'date_to'      => isset( $f['date_to'] ) ? $f['date_to'] : '',
			'search'       => isset( $f['s'] ) ? $f['s'] : '',
			'orderby'      => $orderby,
			'order'        => $order,
			'per_page'     => $this->get_items_per_page( 'tbk_bookings_per_page', 20 ),
			'page'         => $this->get_pagenum(),
		);
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'booking_code' => __( 'Booking', 'tour-booking' ),
			'tour'         => __( 'Tour / hotel', 'tour-booking' ),
			'travel_date'  => __( 'Date', 'tour-booking' ),
			'guests'       => __( 'Guests', 'tour-booking' ),
			'customer'     => __( 'Customer', 'tour-booking' ),
			'total'        => __( 'Total / paid', 'tour-booking' ),
			'status'       => __( 'Status', 'tour-booking' ),
			'created_at'   => __( 'Created', 'tour-booking' ),
		);
	}

	/**
	 * Sortable columns.
	 *
	 * @return array
	 */
	protected function get_sortable_columns() {
		return array(
			'booking_code' => array( 'booking_code', false ),
			'travel_date'  => array( 'travel_date', false ),
			'total'        => array( 'total', false ),
			'created_at'   => array( 'created_at', true ),
		);
	}

	/**
	 * Status views.
	 *
	 * @return array
	 */
	protected function get_views() {
		$counts  = TBK_Bookings::status_counts();
		$current = isset( $this->current_filters()['status'] ) ? $this->current_filters()['status'] : '';
		$all     = 0;
		foreach ( $counts as $s => $c ) {
			if ( ! in_array( $s, array( 'held', 'expired' ), true ) ) {
				$all += $c;
			}
		}
		$views = array(
			'all' => sprintf( '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>', esc_url( tbk_admin_url( 'tbk-bookings' ) ), '' === $current ? 'current' : '', esc_html__( 'Active', 'tour-booking' ), $all ),
		);
		foreach ( tbk_booking_statuses() as $s => $label ) {
			if ( empty( $counts[ $s ] ) ) {
				continue;
			}
			$views[ $s ] = sprintf( '<a href="%s" class="%s">%s <span class="count">(%d)</span></a>', esc_url( tbk_admin_url( 'tbk-bookings', array( 'status' => $s ) ) ), $current === $s ? 'current' : '', esc_html( $label ), $counts[ $s ] );
		}
		return $views;
	}

	/**
	 * Extra filters.
	 *
	 * @param string $which top|bottom.
	 */
	protected function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		$f     = $this->current_filters();
		$tours = get_posts(
			array(
				'post_type'      => array( TBK_Post_Types::POST_TYPE, TBK_Hotels::POST_TYPE ),
				'posts_per_page' => 300,
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'orderby'        => 'title',
				'order'          => 'ASC',
			)
		);
		echo '<div class="alignleft actions">';
		if ( ! empty( $f['status'] ) ) {
			echo '<input type="hidden" name="status" value="' . esc_attr( $f['status'] ) . '">';
		}
		if ( ! empty( $f['departure_id'] ) ) {
			echo '<input type="hidden" name="departure_id" value="' . esc_attr( $f['departure_id'] ) . '">';
		}
		echo '<select name="type"><option value="">' . esc_html__( 'All types', 'tour-booking' ) . '</option>';
		foreach ( array(
			'scheduled' => __( 'Tour', 'tour-booking' ),
			'private'   => __( 'Private tour', 'tour-booking' ),
			'hotel'     => __( 'Hotel', 'tour-booking' ),
		) as $tk => $tl ) {
			printf( '<option value="%s"%s>%s</option>', esc_attr( $tk ), selected( isset( $f['type'] ) ? $f['type'] : '', $tk, false ), esc_html( $tl ) );
		}
		echo '</select>';
		echo '<select name="tour_id"><option value="">' . esc_html__( 'All tours & hotels', 'tour-booking' ) . '</option>';
		foreach ( $tours as $t ) {
			printf( '<option value="%d"%s>%s</option>', (int) $t->ID, selected( isset( $f['tour_id'] ) ? $f['tour_id'] : 0, $t->ID, false ), esc_html( $t->post_title ) );
		}
		echo '</select>';
		printf( '<label class="screen-reader-text" for="tbk-df">%s</label><input type="date" id="tbk-df" name="date_from" value="%s" title="%s">', esc_html__( 'From', 'tour-booking' ), esc_attr( isset( $f['date_from'] ) ? $f['date_from'] : '' ), esc_attr__( 'Departure from', 'tour-booking' ) );
		printf( '<label class="screen-reader-text" for="tbk-dt">%s</label><input type="date" id="tbk-dt" name="date_to" value="%s" title="%s">', esc_html__( 'To', 'tour-booking' ), esc_attr( isset( $f['date_to'] ) ? $f['date_to'] : '' ), esc_attr__( 'Departure to', 'tour-booking' ) );
		submit_button( __( 'Filter', 'tour-booking' ), '', 'filter_action', false );
		if ( ! empty( $f['departure_id'] ) ) {
			$dep = TBK_Departures::get( $f['departure_id'] );
			if ( $dep ) {
				printf(
					' <span class="tbk-chip">%s · %s <a href="%s" aria-label="%s">×</a></span>',
					esc_html( get_the_title( $dep->tour_id ) ),
					esc_html( tbk_format_date( $dep->start_date ) ),
					esc_url( remove_query_arg( 'departure_id' ) ),
					esc_attr__( 'Clear', 'tour-booking' )
				);
				printf( ' <a class="button" href="%s">%s</a>', esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=tbk_export_manifest&departure=' . $dep->id ), 'tbk_export' ) ), esc_html__( 'Passenger list (CSV)', 'tour-booking' ) );
			}
		}
		echo '</div>';
	}

	/**
	 * Load items.
	 */
	public function prepare_items() {
		$args              = $this->query_args();
		$this->items       = TBK_Bookings::query( $args );
		$count_args        = $args;
		$count_args['count'] = true;
		$total             = TBK_Bookings::query( $count_args );
		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => $args['per_page'],
			)
		);
	}

	/**
	 * No items.
	 */
	public function no_items() {
		esc_html_e( 'No bookings found.', 'tour-booking' );
	}

	/**
	 * Column: code.
	 *
	 * @param object $b Booking.
	 * @return string
	 */
	protected function column_booking_code( $b ) {
		$url = tbk_admin_url( 'tbk-bookings', array( 'booking' => $b->id ) );
		$out = '<strong><a href="' . esc_url( $url ) . '">' . esc_html( $b->booking_code ) . '</a></strong>';

		if ( $b->order_id ) {
			$order_url = function_exists( 'wc_get_order' ) && wc_get_order( $b->order_id ) ? wc_get_order( $b->order_id )->get_edit_order_url() : '';
			/* translators: %d: order id */
			$out .= '<br><small>' . ( $order_url ? '<a href="' . esc_url( $order_url ) . '">' : '' ) . esc_html( sprintf( __( 'Order #%d', 'tour-booking' ), $b->order_id ) ) . ( $order_url ? '</a>' : '' ) . '</small>';
		}
		return $out;
	}

	/**
	 * Column: tour.
	 *
	 * @param object $b Booking.
	 * @return string
	 */
	protected function column_tour( $b ) {
		$out   = '<a href="' . esc_url( get_edit_post_link( $b->tour_id ) ) . '">' . esc_html( get_the_title( $b->tour_id ) ) . '</a>';
		$out  .= ' <span class="tbk-tag">' . esc_html( TBK_Bookings::type_label( $b ) ) . '</span>';
		$rooms = TBK_Hotels::lines_labels( $b->id, false );
		if ( $rooms ) {
			$out .= '<br><small>' . esc_html( implode( '; ', $rooms ) ) . '</small>';
		}
		return $out;
	}

	/**
	 * Column: date.
	 *
	 * @param object $b Booking.
	 * @return string
	 */
	protected function column_travel_date( $b ) {
		if ( ! $b->travel_date ) {
			return '—';
		}
		$out = esc_html( tbk_format_date( $b->travel_date ) );
		if ( $b->start_time ) {
			$out .= ' <small>' . esc_html( $b->start_time ) . '</small>';
		}
		if ( 'hotel' === $b->booking_type ) {
			$stay = TBK_Hotels::stay( $b->id );
			if ( $stay ) {
				$out .= ' → ' . esc_html( tbk_format_date( $stay[1] ) );
			}
		} elseif ( ! $b->departure_id ) {
			$out .= '<br><small>' . esc_html__( 'requested', 'tour-booking' ) . '</small>';
		}
		return $out;
	}

	/**
	 * Column: guests.
	 *
	 * @param object $b Booking.
	 * @return string
	 */
	protected function column_guests( $b ) {
		$parts = array();
		if ( $b->adults ) {
			$parts[] = $b->adults . 'A';
		}
		if ( $b->children ) {
			$parts[] = $b->children . 'C';
		}
		if ( $b->infants ) {
			$parts[] = $b->infants . 'I';
		}
		return esc_html( implode( ' + ', $parts ) ) . '<br><small>' . esc_html( TBK_Bookings::guests_label( $b ) ) . '</small>';
	}

	/**
	 * Column: customer.
	 *
	 * @param object $b Booking.
	 * @return string
	 */
	protected function column_customer( $b ) {
		return esc_html( $b->customer_name ) . '<br><small><a href="tel:' . esc_attr( preg_replace( '/[^0-9+]/', '', $b->customer_phone ) ) . '">' . esc_html( $b->customer_phone ) . '</a> · ' . esc_html( $b->customer_email ) . '</small>';
	}

	/**
	 * Column: total.
	 *
	 * @param object $b Booking.
	 * @return string
	 */
	protected function column_total( $b ) {
		if ( $b->total <= 0 ) {
			return '—';
		}
		$bal = TBK_Bookings::balance( $b );
		$out = wp_kses_post( tbk_price( $b->total ) ) . '<br><small>' . esc_html__( 'Paid', 'tour-booking' ) . ': ' . wp_kses_post( tbk_price( $b->paid_amount ) ) . '</small>';
		if ( $bal > 0 && in_array( $b->status, array( 'confirmed', 'completed' ), true ) ) {
			$out .= '<br><small class="tbk-due">' . esc_html__( 'Due', 'tour-booking' ) . ': ' . wp_kses_post( tbk_price( $bal ) ) . '</small>';
		}
		return $out;
	}

	/**
	 * Column: status.
	 *
	 * @param object $b Booking.
	 * @return string
	 */
	protected function column_status( $b ) {
		return '<span class="tbk-status tbk-status--' . esc_attr( $b->status ) . '">' . esc_html( tbk_status_label( $b->status ) ) . '</span>';
	}

	/**
	 * Column: created.
	 *
	 * @param object $b Booking.
	 * @return string
	 */
	protected function column_created_at( $b ) {
		return esc_html( get_date_from_gmt( $b->created_at, get_option( 'date_format' ) . ' H:i' ) );
	}
}
