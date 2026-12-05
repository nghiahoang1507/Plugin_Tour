<?php
/**
 * Admin screens: bookings, departures overview, exports, booking actions.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class TBK_Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		add_action( 'admin_post_tbk_booking_action', array( __CLASS__, 'booking_action' ) );
		add_action( 'admin_post_tbk_export_manifest', array( __CLASS__, 'export_manifest' ) );
		add_action( 'admin_post_tbk_export_bookings', array( __CLASS__, 'export_bookings' ) );
		add_action( 'admin_post_tbk_export_rooms', array( __CLASS__, 'export_rooms' ) );
		add_filter( 'manage_' . TBK_Hotels::POST_TYPE . '_posts_columns', array( __CLASS__, 'hotel_columns' ) );
		add_action( 'manage_' . TBK_Hotels::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'hotel_column' ), 10, 2 );
		add_filter( 'manage_' . TBK_Post_Types::POST_TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . TBK_Post_Types::POST_TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
		add_filter( 'plugin_action_links_' . TBK_BASENAME, array( __CLASS__, 'action_links' ) );
		foreach ( array( 'tbk_destination', 'tbk_tour_type' ) as $tax ) {
			add_action( $tax . '_add_form_fields', array( __CLASS__, 'term_image_add' ) );
			add_action( $tax . '_edit_form_fields', array( __CLASS__, 'term_image_edit' ) );
			add_action( 'created_' . $tax, array( __CLASS__, 'term_image_save' ) );
			add_action( 'edited_' . $tax, array( __CLASS__, 'term_image_save' ) );
		}
	}

	/**
	 * Menu pages.
	 */
	public static function menu() {
		$parent = 'edit.php?post_type=' . TBK_Post_Types::POST_TYPE;
		$cap    = TBK_Ajax::cap();
		$counts = TBK_Bookings::status_counts();
		$alert  = ( isset( $counts['needs_review'] ) ? $counts['needs_review'] : 0 ) + ( isset( $counts['request'] ) ? $counts['request'] : 0 );
		$bubble = $alert ? ' <span class="awaiting-mod count-' . $alert . '"><span class="pending-count">' . $alert . '</span></span>' : '';
		add_submenu_page( $parent, __( 'Bookings', 'tour-booking' ), __( 'Bookings', 'tour-booking' ) . $bubble, $cap, 'tbk-bookings', array( __CLASS__, 'bookings_page' ) );
		add_submenu_page( $parent, __( 'Departures', 'tour-booking' ), __( 'Departures', 'tour-booking' ), $cap, 'tbk-departures', array( __CLASS__, 'departures_page' ) );
	}

	/**
	 * Is the current screen one of ours?
	 *
	 * @return bool
	 */
	protected static function is_our_screen() {
		$screen = get_current_screen();
		return $screen && ( in_array( $screen->post_type, array( TBK_Post_Types::POST_TYPE, TBK_Hotels::POST_TYPE ), true ) || false !== strpos( $screen->id, 'tbk-' ) );
	}

	/**
	 * Admin assets.
	 *
	 * @param string $hook Hook.
	 */
	public static function assets( $hook ) {
		if ( ! self::is_our_screen() ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'tbk-admin', TBK_URL . 'assets/css/admin.css', array(), TBK_VERSION );
		wp_enqueue_script( 'tbk-admin', TBK_URL . 'assets/js/admin.js', array( 'jquery', 'jquery-ui-sortable' ), TBK_VERSION, true );
		wp_localize_script(
			'tbk-admin',
			'TBKAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'tbk_admin' ),
				'tourId'  => get_the_ID() ? get_the_ID() : 0,
				'i18n'    => array(
					'confirmDelete' => __( 'Delete this departure?', 'tour-booking' ),
					'confirmBulk'   => __( 'Apply to the selected departures?', 'tour-booking' ),
					'saved'         => __( 'Saved', 'tour-booking' ),
					'error'         => __( 'Error', 'tour-booking' ),
					'none'          => __( 'No departures yet. Add one or generate a recurring schedule below.', 'tour-booking' ),
					'chooseImages'  => __( 'Choose images', 'tour-booking' ),
					'useImages'     => __( 'Use images', 'tour-booking' ),
					'chooseImage'   => __( 'Choose image', 'tour-booking' ),
					'open'          => __( 'Open', 'tour-booking' ),
					'closed'        => __( 'Closed', 'tour-booking' ),
					'cancelled'     => __( 'Cancelled', 'tour-booking' ),
					'edit'          => __( 'Edit', 'tour-booking' ),
					'save'          => __( 'Save', 'tour-booking' ),
					'cancel'        => __( 'Cancel', 'tour-booking' ),
					'delete'        => __( 'Delete', 'tour-booking' ),
					'bookings'      => __( 'Bookings', 'tour-booking' ),
					'manifest'      => __( 'Passenger list', 'tour-booking' ),
					'tourPrice'     => __( 'tour price', 'tour-booking' ),
					'confirmRoom'   => __( 'Delete this room type?', 'tour-booking' ),
					'noRooms'       => __( 'No room types yet. Add the first one below.', 'tour-booking' ),
					'active'        => __( 'Active', 'tour-booking' ),
					'inactive'      => __( 'Inactive', 'tour-booking' ),
					'addRoom'       => __( 'Add room type', 'tour-booking' ),
					'editRoom'      => __( 'Edit room type', 'tour-booking' ),
					'rooms'         => __( 'rooms', 'tour-booking' ),
					'closedShort'   => __( 'closed', 'tour-booking' ),
					'chooseRooms'   => __( 'Choose at least one room type.', 'tour-booking' ),
					'weekendShort'  => __( 'weekend', 'tour-booking' ),
				),
			)
		);
	}

	/**
	 * Notices.
	 */
	public static function notices() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		if ( ! tbk_is_wc_active() && self::is_our_screen() ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Tour Booking: WooCommerce is not active. Customers can still book, but bookings wait for offline payment confirmed by staff.', 'tour-booking' ) . '</p></div>';
		}
		if ( get_transient( 'tbk_activated' ) ) {
			delete_transient( 'tbk_activated' );
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s <a href="%s">%s</a> · <a href="%s">%s</a></p></div>',
				esc_html__( 'Tour Booking is active.', 'tour-booking' ),
				esc_url( admin_url( 'post-new.php?post_type=' . TBK_Post_Types::POST_TYPE ) ),
				esc_html__( 'Create your first tour', 'tour-booking' ),
				esc_url( tbk_admin_url( 'tbk-settings' ) ),
				esc_html__( 'Settings', 'tour-booking' )
			);
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['tbk_msg'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$msg  = sanitize_text_field( wp_unslash( $_GET['tbk_msg'] ) );
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$type = isset( $_GET['tbk_type'] ) && 'error' === $_GET['tbk_type'] ? 'error' : 'success';
			printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $type ), esc_html( $msg ) );
		}
	}

	/**
	 * Plugin action links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( tbk_admin_url( 'tbk-settings' ) ) . '">' . esc_html__( 'Settings', 'tour-booking' ) . '</a>' );
		return $links;
	}

	/**
	 * Tour list columns.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['tbk_price'] = __( 'Price from', 'tour-booking' );
				$new['tbk_next']  = __( 'Next departure', 'tour-booking' );
			}
		}
		return $new;
	}

	/**
	 * Column values.
	 *
	 * @param string $col     Column.
	 * @param int    $post_id Post.
	 */
	public static function column( $col, $post_id ) {
		if ( 'tbk_price' === $col ) {
			$p = get_post_meta( $post_id, '_tbk_price_from', true );
			echo '' === $p ? '—' : wp_kses_post( tbk_price( $p ) );
		} elseif ( 'tbk_next' === $col ) {
			$d = get_post_meta( $post_id, '_tbk_next_departure', true );
			if ( $d ) {
				echo esc_html( tbk_format_date( $d ) );
				$left = (int) get_post_meta( $post_id, '_tbk_next_seats_left', true );
				/* translators: %d: seats */
				echo '<br><small>' . esc_html( sprintf( _n( '%d seat left', '%d seats left', $left, 'tour-booking' ), $left ) ) . '</small>';
			} else {
				echo '—';
			}
		}
	}

	/**
	 * Redirect back with a message.
	 *
	 * @param string $url  URL.
	 * @param string $msg  Message.
	 * @param string $type success|error.
	 */
	protected static function back( $url, $msg, $type = 'success' ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'tbk_msg'  => rawurlencode( $msg ),
					'tbk_type' => $type,
				),
				$url
			)
		);
		exit;
	}

	/**
	 * Bookings page (list or single).
	 */
	public static function bookings_page() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id = isset( $_GET['booking'] ) ? absint( $_GET['booking'] ) : 0;
		if ( $id ) {
			$booking = TBK_Bookings::get( $id );
			if ( ! $booking ) {
				echo '<div class="wrap"><p>' . esc_html__( 'Booking not found.', 'tour-booking' ) . '</p></div>';
				return;
			}
			include TBK_PATH . 'includes/admin/views/booking-detail.php';
			return;
		}
		$table = new TBK_Bookings_List_Table();
		$table->prepare_items();
		echo '<div class="wrap tbk-admin-wrap"><h1 class="wp-heading-inline">' . esc_html__( 'Bookings', 'tour-booking' ) . '</h1>';
		$export = wp_nonce_url( add_query_arg( array_merge( array( 'action' => 'tbk_export_bookings' ), $table->current_filters() ), admin_url( 'admin-post.php' ) ), 'tbk_export' );
		echo ' <a href="' . esc_url( $export ) . '" class="page-title-action">' . esc_html__( 'Export CSV', 'tour-booking' ) . '</a><hr class="wp-header-end">';
		$table->views();
		echo '<form method="get">';
		echo '<input type="hidden" name="post_type" value="' . esc_attr( TBK_Post_Types::POST_TYPE ) . '"><input type="hidden" name="page" value="tbk-bookings">';
		$table->search_box( __( 'Search bookings', 'tour-booking' ), 'tbk-search' );
		$table->display();
		echo '</form></div>';
	}

	/**
	 * Departures overview.
	 */
	public static function departures_page() {
		include TBK_PATH . 'includes/admin/views/departures-page.php';
	}

	/**
	 * Handle actions from the booking screen.
	 */
	public static function booking_action() {
		$id = isset( $_POST['booking_id'] ) ? absint( $_POST['booking_id'] ) : 0;
		check_admin_referer( 'tbk_booking_' . $id );
		if ( ! current_user_can( TBK_Ajax::cap() ) ) {
			wp_die( esc_html__( 'Permission denied.', 'tour-booking' ) );
		}
		$booking = TBK_Bookings::get( $id );
		$back    = tbk_admin_url( 'tbk-bookings', array( 'booking' => $id ) );
		if ( ! $booking ) {
			self::back( tbk_admin_url( 'tbk-bookings' ), __( 'Booking not found.', 'tour-booking' ), 'error' );
		}
		$do = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : '';

		switch ( $do ) {
			case 'status':
				$status = isset( $_POST['status'] ) ? sanitize_key( $_POST['status'] ) : '';
				if ( 'confirmed' === $status && ( $booking->departure_id || TBK_Hotels::lines( $id ) ) && ! in_array( $booking->status, array( 'confirmed', 'completed', 'held', 'pending' ), true ) && empty( $_POST['force'] ) ) {
					if ( ! TBK_Bookings::rehold( $id, HOUR_IN_SECONDS, 'pending' ) ) {
						self::back( $back, __( 'Not enough seats or rooms left. Tick "ignore capacity" to confirm anyway.', 'tour-booking' ), 'error' );
					}
				}
				TBK_Bookings::set_status( $id, $status );
				self::back( $back, __( 'Status updated.', 'tour-booking' ) );
				break;

			case 'reschedule':
				$dep = isset( $_POST['departure_id'] ) ? absint( $_POST['departure_id'] ) : 0;
				$res = TBK_Bookings::reschedule( $id, $dep, ! empty( $_POST['force'] ) );
				if ( is_wp_error( $res ) ) {
					self::back( $back, $res->get_error_message(), 'error' );
				}
				if ( ! empty( $_POST['notify'] ) ) {
					TBK_Emails::send_customer( TBK_Bookings::get( $id ), 'rescheduled' );
				}
				self::back( $back, __( 'Booking moved to the new departure.', 'tour-booking' ) );
				break;

			case 'customer':
				TBK_Bookings::update(
					$id,
					array(
						'customer_name'  => isset( $_POST['customer_name'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_name'] ) ) : $booking->customer_name,
						'customer_phone' => isset( $_POST['customer_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['customer_phone'] ) ) : $booking->customer_phone,
						'customer_email' => isset( $_POST['customer_email'] ) ? sanitize_email( wp_unslash( $_POST['customer_email'] ) ) : $booking->customer_email,
						'pickup'         => isset( $_POST['pickup'] ) ? sanitize_text_field( wp_unslash( $_POST['pickup'] ) ) : $booking->pickup,
					)
				);
				if ( ! empty( $_POST['staff_note_add'] ) ) {
					TBK_Bookings::add_log( $id, sanitize_textarea_field( wp_unslash( $_POST['staff_note_add'] ) ) );
				}
				self::back( $back, __( 'Booking updated.', 'tour-booking' ) );
				break;

			case 'passengers':
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized in save_passengers().
				$rows = isset( $_POST['passengers'] ) ? wp_unslash( (array) $_POST['passengers'] ) : array();
				TBK_Bookings::save_passengers( $id, $rows );
				self::back( $back, __( 'Passengers saved.', 'tour-booking' ) );
				break;

			case 'quote':
				$amount = isset( $_POST['amount'] ) ? tbk_sanitize_amount( wp_unslash( $_POST['amount'] ) ) : 0;
				if ( $amount <= 0 ) {
					self::back( $back, __( 'Enter the quoted amount.', 'tour-booking' ), 'error' );
				}
				TBK_Bookings::update(
					$id,
					array(
						'total'          => $amount,
						'amount_due_now' => $amount,
					)
				);
				TBK_Bookings::set_status( $id, 'quoted' );
				if ( tbk_is_wc_active() ) {
					$order = TBK_WooCommerce::create_payment_order( TBK_Bookings::get( $id ), $amount, 'quote' );
					if ( is_wp_error( $order ) ) {
						self::back( $back, $order->get_error_message(), 'error' );
					}
					/* translators: %s: order number */
					self::back( $back, sprintf( __( 'Quote saved. Payment link sent to the customer (order #%s).', 'tour-booking' ), $order->get_order_number() ) );
				}
				self::back( $back, __( 'Quote saved.', 'tour-booking' ) );
				break;

			case 'payment_request':
				$amount = isset( $_POST['amount'] ) ? tbk_sanitize_amount( wp_unslash( $_POST['amount'] ) ) : 0;
				if ( ! tbk_is_wc_active() ) {
					self::back( $back, __( 'WooCommerce is required to send payment links.', 'tour-booking' ), 'error' );
				}
				$order = TBK_WooCommerce::create_payment_order( $booking, $amount, 'balance' );
				if ( is_wp_error( $order ) ) {
					self::back( $back, $order->get_error_message(), 'error' );
				}
				/* translators: %s: order number */
				self::back( $back, sprintf( __( 'Payment link sent to the customer (order #%s).', 'tour-booking' ), $order->get_order_number() ) );
				break;

			case 'manual_payment':
				$amount = isset( $_POST['amount'] ) ? tbk_sanitize_amount( wp_unslash( $_POST['amount'] ) ) : 0;
				if ( $amount <= 0 ) {
					self::back( $back, __( 'Enter an amount.', 'tour-booking' ), 'error' );
				}
				TBK_Bookings::add_payment( $id, $amount );
				if ( ! empty( $_POST['confirm'] ) && ! in_array( $booking->status, array( 'confirmed', 'completed' ), true ) ) {
					TBK_Bookings::confirm_after_payment( $id );
				}
				self::back( $back, __( 'Payment recorded.', 'tour-booking' ) );
				break;

			case 'email':
				$type = isset( $_POST['email_type'] ) ? sanitize_key( $_POST['email_type'] ) : 'confirmed';
				TBK_Emails::send_customer( $booking, $type );
				self::back( $back, __( 'Email sent.', 'tour-booking' ) );
				break;
		}
		self::back( $back, __( 'Nothing to do.', 'tour-booking' ), 'error' );
	}

	/**
	 * Send CSV headers + BOM (Excel-friendly UTF-8).
	 *
	 * @param string $filename File name.
	 * @return resource
	 */
	protected static function csv_start( $filename ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( $filename ) . '"' );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		return $out;
	}

	/**
	 * Escape a CSV cell against formula injection.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	protected static function cell( $v ) {
		$v = (string) $v;
		return ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@' ), true ) && ! is_numeric( $v ) ) ? "'" . $v : $v;
	}

	/**
	 * Passenger manifest for a departure.
	 */
	public static function export_manifest() {
		check_admin_referer( 'tbk_export' );
		if ( ! current_user_can( TBK_Ajax::cap() ) ) {
			wp_die( esc_html__( 'Permission denied.', 'tour-booking' ) );
		}
		$dep_id = isset( $_GET['departure'] ) ? absint( $_GET['departure'] ) : 0;
		$dep    = TBK_Departures::get( $dep_id );
		if ( ! $dep ) {
			wp_die( esc_html__( 'Departure not found.', 'tour-booking' ) );
		}
		$bookings = TBK_Bookings::query(
			array(
				'departure_id' => $dep_id,
				'status'       => apply_filters( 'tbk_manifest_statuses', array( 'confirmed', 'completed', 'pending', 'needs_review' ) ),
				'per_page'     => 0,
				'orderby'      => 'booking_code',
				'order'        => 'ASC',
			)
		);
		$types    = tbk_guest_types( $dep->tour_id );
		$filename = sprintf( 'manifest-%s-%s.csv', sanitize_title( get_the_title( $dep->tour_id ) ), $dep->start_date );
		$out      = self::csv_start( $filename );
		fputcsv( $out, array( get_the_title( $dep->tour_id ), tbk_format_date( $dep->start_date ) . ' ' . $dep->start_time ) );
		fputcsv(
			$out,
			array(
				'#',
				__( 'Booking code', 'tour-booking' ),
				__( 'Status', 'tour-booking' ),
				__( 'Passenger', 'tour-booking' ),
				__( 'Type', 'tour-booking' ),
				__( 'Gender', 'tour-booking' ),
				__( 'Date of birth', 'tour-booking' ),
				__( 'ID / passport no.', 'tour-booking' ),
				__( 'Contact', 'tour-booking' ),
				__( 'Phone', 'tour-booking' ),
				__( 'Email', 'tour-booking' ),
				__( 'Pickup', 'tour-booking' ),
				__( 'Add-ons', 'tour-booking' ),
				__( 'Rooms', 'tour-booking' ),
				__( 'Balance due', 'tour-booking' ),
				__( 'Notes', 'tour-booking' ),
			)
		);
		$n = 0;
		foreach ( $bookings as $b ) {
			$extras = implode( '; ', array_map( static function ( $e ) { return $e['name'] . ' x' . $e['qty']; }, $b->extras ) );
			$common = array( $b->customer_name, $b->customer_phone, $b->customer_email, $b->pickup, $extras, implode( '; ', TBK_Hotels::lines_labels( $b->id ) ), tbk_price_text( TBK_Bookings::balance( $b ) ), $b->customer_note );
			$pax    = TBK_Bookings::get_passengers( $b->id );
			$slots  = array();
			foreach ( array( 'adult' => $b->adults, 'child' => $b->children, 'infant' => $b->infants ) as $type => $count ) {
				for ( $i = 0; $i < $count; $i++ ) {
					$slots[] = $type;
				}
			}
			foreach ( $slots as $i => $type ) {
				$p = isset( $pax[ $i ] ) ? $pax[ $i ] : null;
				fputcsv(
					$out,
					array_map(
						array( __CLASS__, 'cell' ),
						array_merge(
							array(
								++$n,
								$b->booking_code,
								tbk_status_label( $b->status ),
								$p ? $p->full_name : ( 0 === $i ? $b->customer_name : '' ),
								$types[ $p ? $p->guest_type : $type ],
								$p ? $p->gender : '',
								$p && $p->birth_date ? tbk_format_date( $p->birth_date ) : '',
								$p ? $p->id_number : '',
							),
							0 === $i ? $common : array_fill( 0, count( $common ), '' )
						)
					)
				);
			}
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Export bookings list.
	 */
	public static function export_bookings() {
		check_admin_referer( 'tbk_export' );
		if ( ! current_user_can( TBK_Ajax::cap() ) ) {
			wp_die( esc_html__( 'Permission denied.', 'tour-booking' ) );
		}
		$table = new TBK_Bookings_List_Table();
		$args  = $table->query_args();
		$args['per_page'] = 0;
		$rows  = TBK_Bookings::query( $args );
		$out   = self::csv_start( 'bookings-' . wp_date( 'Y-m-d' ) . '.csv' );
		fputcsv(
			$out,
			array(
				__( 'Booking code', 'tour-booking' ),
				__( 'Status', 'tour-booking' ),
				__( 'Type', 'tour-booking' ),
				__( 'Tour / hotel', 'tour-booking' ),
				__( 'Date', 'tour-booking' ),
				__( 'Rooms', 'tour-booking' ),
				__( 'Adults', 'tour-booking' ),
				__( 'Children', 'tour-booking' ),
				__( 'Infants', 'tour-booking' ),
				__( 'Seats', 'tour-booking' ),
				__( 'Customer', 'tour-booking' ),
				__( 'Phone', 'tour-booking' ),
				__( 'Email', 'tour-booking' ),
				__( 'Pickup', 'tour-booking' ),
				__( 'Total', 'tour-booking' ),
				__( 'Paid', 'tour-booking' ),
				__( 'Balance due', 'tour-booking' ),
				__( 'Order', 'tour-booking' ),
				__( 'Created', 'tour-booking' ),
			)
		);
		foreach ( $rows as $b ) {
			fputcsv(
				$out,
				array_map(
					array( __CLASS__, 'cell' ),
					array(
						$b->booking_code,
						tbk_status_label( $b->status ),
						TBK_Bookings::type_label( $b ),
						get_the_title( $b->tour_id ),
						$b->travel_date,
						implode( '; ', TBK_Hotels::lines_labels( $b->id ) ),
						$b->adults,
						$b->children,
						$b->infants,
						$b->seats,
						$b->customer_name,
						$b->customer_phone,
						$b->customer_email,
						$b->pickup,
						$b->total,
						$b->paid_amount,
						TBK_Bookings::balance( $b ),
						$b->order_id ? $b->order_id : '',
						get_date_from_gmt( $b->created_at, 'Y-m-d H:i' ),
					)
				)
			);
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Term image (add form).
	 */
	public static function term_image_add() {
		?>
		<div class="form-field">
			<label><?php esc_html_e( 'Cover image', 'tour-booking' ); ?></label>
			<div class="tbk-term-image"><input type="hidden" name="tbk_image_id" value=""><span class="tbk-term-image__preview"></span>
				<button type="button" class="button tbk-term-image__pick"><?php esc_html_e( 'Choose image', 'tour-booking' ); ?></button></div>
			<p><?php esc_html_e( 'Used as the hero image of this archive page.', 'tour-booking' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Term image (edit form).
	 *
	 * @param WP_Term $term Term.
	 */
	public static function term_image_edit( $term ) {
		$id = (int) get_term_meta( $term->term_id, 'tbk_image_id', true );
		?>
		<tr class="form-field">
			<th scope="row"><label><?php esc_html_e( 'Cover image', 'tour-booking' ); ?></label></th>
			<td><div class="tbk-term-image"><input type="hidden" name="tbk_image_id" value="<?php echo esc_attr( $id ? $id : '' ); ?>">
				<span class="tbk-term-image__preview"><?php echo $id ? wp_get_attachment_image( $id, 'thumbnail' ) : ''; ?></span>
				<button type="button" class="button tbk-term-image__pick"><?php esc_html_e( 'Choose image', 'tour-booking' ); ?></button>
				<button type="button" class="button-link tbk-term-image__remove"><?php esc_html_e( 'Remove', 'tour-booking' ); ?></button></div>
				<?php wp_nonce_field( 'tbk_term_image', 'tbk_term_image_nonce' ); ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Save term image.
	 *
	 * @param int $term_id Term.
	 */
	public static function term_image_save( $term_id ) {
		if ( ! isset( $_POST['tbk_image_id'] ) || ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		if ( isset( $_POST['tbk_term_image_nonce'] ) && ! wp_verify_nonce( sanitize_key( $_POST['tbk_term_image_nonce'] ), 'tbk_term_image' ) ) {
			return;
		}
		if ( ! isset( $_POST['tbk_term_image_nonce'] ) && ! check_ajax_referer( 'add-tag', '_wpnonce_add-tag', false ) ) {
			return;
		}
		$id = absint( $_POST['tbk_image_id'] );
		if ( $id ) {
			update_term_meta( $term_id, 'tbk_image_id', $id );
		} else {
			delete_term_meta( $term_id, 'tbk_image_id' );
		}
	}

	/**
	 * Hotel list columns.
	 *
	 * @param array $cols Columns.
	 * @return array
	 */
	public static function hotel_columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['tbk_stars'] = __( 'Stars', 'tour-booking' );
				$new['tbk_rooms'] = __( 'Room types', 'tour-booking' );
				$new['tbk_price'] = __( 'Price from', 'tour-booking' );
			}
		}
		return $new;
	}

	/**
	 * Hotel column values.
	 *
	 * @param string $col     Column.
	 * @param int    $post_id Post.
	 */
	public static function hotel_column( $col, $post_id ) {
		if ( 'tbk_stars' === $col ) {
			$st = (int) tbk_get_tour_meta( $post_id, 'stars', 0 );
			echo $st ? esc_html( str_repeat( '★', $st ) ) : '—';
		} elseif ( 'tbk_rooms' === $col ) {
			$rooms = TBK_Hotels::rooms( $post_id );
			echo esc_html( count( $rooms ) . ' · ' . array_sum( wp_list_pluck( $rooms, 'quantity' ) ) . ' ' . __( 'rooms', 'tour-booking' ) );
		} elseif ( 'tbk_price' === $col ) {
			$p = get_post_meta( $post_id, '_tbk_price_from', true );
			echo '' === $p ? '—' : wp_kses_post( tbk_price( $p ) );
		}
	}

	/**
	 * Export room bookings (arrival list) for a hotel and date range.
	 */
	public static function export_rooms() {
		check_admin_referer( 'tbk_export' );
		if ( ! current_user_can( TBK_Ajax::cap() ) ) {
			wp_die( esc_html__( 'Permission denied.', 'tour-booking' ) );
		}
		global $wpdb;
		$hotel = isset( $_GET['hotel'] ) ? absint( $_GET['hotel'] ) : 0;
		$from  = isset( $_GET['from'] ) ? tbk_sanitize_date( wp_unslash( $_GET['from'] ) ) : '';
		$to    = isset( $_GET['to'] ) ? tbk_sanitize_date( wp_unslash( $_GET['to'] ) ) : '';
		$from  = $from ? $from : tbk_today();
		$to    = $to ? $to : wp_date( 'Y-m-d', strtotime( '+30 days' ) );
		$l     = TBK_Hotels::table( 'lines' );
		$b     = TBK_Bookings::table();
		$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT r.*, b.id AS bid FROM {$l} r INNER JOIN {$b} b ON b.id = r.booking_id WHERE r.hotel_id = %d AND r.check_in BETWEEN %s AND %s AND b.status IN ('confirmed','completed','pending','needs_review') ORDER BY r.check_in, r.room_type_id", $hotel, $from, $to ) ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$out   = self::csv_start( sprintf( 'rooms-%s-%s-%s.csv', sanitize_title( get_the_title( $hotel ) ), $from, $to ) );
		fputcsv( $out, array( get_the_title( $hotel ), tbk_format_date( $from ) . ' – ' . tbk_format_date( $to ) ) );
		fputcsv(
			$out,
			array(
				__( 'Check-in', 'tour-booking' ),
				__( 'Check-out', 'tour-booking' ),
				__( 'Nights', 'tour-booking' ),
				__( 'Room type', 'tour-booking' ),
				__( 'Rooms', 'tour-booking' ),
				__( 'Extra beds', 'tour-booking' ),
				__( 'Booking code', 'tour-booking' ),
				__( 'Type', 'tour-booking' ),
				__( 'Status', 'tour-booking' ),
				__( 'Guests', 'tour-booking' ),
				__( 'Contact', 'tour-booking' ),
				__( 'Phone', 'tour-booking' ),
				__( 'Email', 'tour-booking' ),
				__( 'Balance due', 'tour-booking' ),
				__( 'Notes', 'tour-booking' ),
			)
		);
		foreach ( (array) $rows as $r ) {
			$bk   = TBK_Bookings::get( $r->bid );
			$room = TBK_Hotels::get_room( $r->room_type_id );
			fputcsv(
				$out,
				array_map(
					array( __CLASS__, 'cell' ),
					array(
						tbk_format_date( $r->check_in ),
						tbk_format_date( $r->check_out ),
						count( TBK_Hotels::nights( $r->check_in, $r->check_out ) ),
						$room ? $room->name : '#' . $r->room_type_id,
						$r->rooms,
						$r->extra_beds,
						$bk->booking_code,
						TBK_Bookings::type_label( $bk ),
						tbk_status_label( $bk->status ),
						TBK_Bookings::guests_label( $bk ),
						$bk->customer_name,
						$bk->customer_phone,
						$bk->customer_email,
						tbk_price_text( TBK_Bookings::balance( $bk ) ),
						$bk->customer_note,
					)
				)
			);
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
