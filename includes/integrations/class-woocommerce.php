<?php
/**
 * WooCommerce integration: cart, checkout, orders, payments.
 *
 * One hidden "Tour booking" product is used for every tour/departure. Each cart line
 * carries its own booking ID, so no product per departure is needed.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce bridge.
 */
class TBK_WooCommerce {

	/**
	 * True while the plugin itself adds an item to the cart.
	 *
	 * @var bool
	 */
	protected static $adding = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		if ( ! tbk_is_wc_active() ) {
			return;
		}
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'block_direct_add' ), 10, 2 );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'set_cart_prices' ), 20 );
		add_action( 'woocommerce_cart_loaded_from_session', array( __CLASS__, 'validate_cart' ), 20 );
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'validate_cart' ) );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'cart_item_data' ), 10, 2 );
		add_filter( 'woocommerce_cart_item_permalink', array( __CLASS__, 'cart_item_permalink' ), 10, 2 );
		add_filter( 'woocommerce_cart_item_quantity', array( __CLASS__, 'cart_item_quantity' ), 10, 3 );
		add_action( 'woocommerce_remove_cart_item', array( __CLASS__, 'cart_item_removed' ), 10, 2 );
		add_filter( 'woocommerce_checkout_get_value', array( __CLASS__, 'prefill_checkout' ), 10, 2 );

		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_line_item' ), 10, 4 );
		add_action( 'woocommerce_checkout_order_created', array( __CLASS__, 'link_order' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( __CLASS__, 'link_order' ) );
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'order_status_changed' ), 10, 4 );
		add_action( 'woocommerce_order_fully_refunded', array( __CLASS__, 'order_refunded' ) );

		add_action( 'woocommerce_thankyou', array( __CLASS__, 'thankyou' ), 5 );
		add_action( 'woocommerce_order_details_before_order_table', array( __CLASS__, 'thankyou' ), 5 );
		add_action( 'woocommerce_email_after_order_table', array( __CLASS__, 'email_booking_info' ), 10, 4 );
		add_action( 'woocommerce_admin_order_data_after_order_details', array( __CLASS__, 'admin_order_box' ) );
		add_filter( 'woocommerce_order_item_display_meta_key', array( __CLASS__, 'meta_key_label' ), 10, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'hide_product_page' ) );
		add_filter( 'woocommerce_product_query_meta_query', array( __CLASS__, 'hide_from_queries' ) );
	}

	/**
	 * The hidden booking product ID (created on demand).
	 *
	 * @return int
	 */
	public static function product_id() {
		$id = (int) get_option( 'tbk_product_id' );
		if ( $id && 'product' === get_post_type( $id ) && 'trash' !== get_post_status( $id ) ) {
			return $id;
		}
		$product = new WC_Product_Simple();
		$product->set_name( __( 'Tour booking', 'tour-booking' ) );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'hidden' );
		$product->set_virtual( true );
		$product->set_sold_individually( true );
		$product->set_regular_price( '0' );
		$product->set_price( '0' );
		$product->set_tax_status( apply_filters( 'tbk_product_tax_status', 'none' ) );
		$product->set_reviews_allowed( false );
		$product->update_meta_data( '_tbk_booking_product', 'yes' );
		$id = $product->save();
		update_option( 'tbk_product_id', $id );
		return (int) $id;
	}

	/**
	 * Prevent adding the booking product without a booking.
	 *
	 * @param bool $passed     Passed.
	 * @param int  $product_id Product.
	 * @return bool
	 */
	public static function block_direct_add( $passed, $product_id ) {
		if ( ! self::$adding && (int) $product_id === (int) get_option( 'tbk_product_id' ) ) {
			wc_add_notice( __( 'Please book tours from the tour page.', 'tour-booking' ), 'error' );
			return false;
		}
		return $passed;
	}

	/**
	 * Add a held booking to the cart.
	 *
	 * @param int $booking_id Booking.
	 * @return string|WP_Error Cart item key.
	 */
	public static function add_to_cart( $booking_id ) {
		if ( function_exists( 'wc_load_cart' ) && ( ! WC()->cart ) ) {
			wc_load_cart();
		}
		if ( ! WC()->cart ) {
			return new WP_Error( 'tbk_cart', __( 'Cart is not available.', 'tour-booking' ) );
		}
		$booking = TBK_Bookings::get( $booking_id );

		// Replace an older held booking for the same departure in this cart.
		foreach ( WC()->cart->get_cart() as $key => $item ) {
			if ( empty( $item['tbk_booking_id'] ) ) {
				continue;
			}
			$old = TBK_Bookings::get( $item['tbk_booking_id'] );
			if ( $old && $old->tour_id === $booking->tour_id && $old->departure_id === $booking->departure_id && 'held' === $old->status ) {
				WC()->cart->remove_cart_item( $key );
			}
		}

		self::$adding = true;
		$key          = WC()->cart->add_to_cart( self::product_id(), 1, 0, array(), array( 'tbk_booking_id' => $booking_id ) );
		self::$adding = false;
		if ( ! $key ) {
			return new WP_Error( 'tbk_cart', __( 'Could not add the booking to the cart.', 'tour-booking' ) );
		}

		// Prefill customer details for classic and block checkout.
		if ( WC()->customer ) {
			$c = WC()->customer;
			if ( ! $c->get_billing_first_name() ) {
				$c->set_billing_first_name( $booking->customer_name );
			}
			if ( ! $c->get_billing_email() && $booking->customer_email ) {
				$c->set_billing_email( $booking->customer_email );
			}
			if ( ! $c->get_billing_phone() ) {
				$c->set_billing_phone( $booking->customer_phone );
			}
			$c->save();
		}
		WC()->session->set( 'tbk_last_booking', $booking_id );
		return $key;
	}

	/**
	 * Set price/name/image for booking items.
	 *
	 * @param WC_Cart $cart Cart.
	 */
	public static function set_cart_prices( $cart ) {
		foreach ( $cart->get_cart() as $item ) {
			if ( empty( $item['tbk_booking_id'] ) ) {
				continue;
			}
			$booking = TBK_Bookings::get( $item['tbk_booking_id'] );
			if ( ! $booking ) {
				continue;
			}
			/** @var WC_Product $product */
			$product = $item['data'];
			$product->set_price( $booking->amount_due_now );
			$product->set_name( get_the_title( $booking->tour_id ) );
			$thumb = get_post_thumbnail_id( $booking->tour_id );
			if ( $thumb ) {
				$product->set_image_id( $thumb );
			}
		}
	}

	/**
	 * Remove invalid bookings; re-acquire seats for expired holds when possible.
	 */
	public static function validate_cart() {
		$cart = WC()->cart;
		if ( ! $cart ) {
			return;
		}
		foreach ( $cart->get_cart() as $key => $item ) {
			if ( empty( $item['tbk_booking_id'] ) ) {
				continue;
			}
			$booking = TBK_Bookings::get( $item['tbk_booking_id'] );
			if ( ! $booking || ! in_array( $booking->status, array( 'held', 'pending', 'expired' ), true ) ) {
				$cart->remove_cart_item( $key );
				continue;
			}
			if ( TBK_Bookings::hold_valid( $booking ) ) {
				continue;
			}
			$minutes = absint( tbk_get_option( 'hold_minutes' ) );
			if ( TBK_Bookings::rehold( $booking->id, $minutes * MINUTE_IN_SECONDS, 'held' ) ) {
				continue;
			}
			TBK_Bookings::set_status( $booking->id, 'expired' );
			$cart->remove_cart_item( $key );
			wc_add_notice(
				/* translators: %s: tour name */
				sprintf( __( 'Sorry, the seats or rooms for "%s" are no longer available and the booking was removed from your cart.', 'tour-booking' ), get_the_title( $booking->tour_id ) ),
				'error'
			);
		}
	}

	/**
	 * Booking details rows shown in cart/checkout (classic and blocks).
	 *
	 * @param array $data Data.
	 * @param array $item Cart item.
	 * @return array
	 */
	public static function cart_item_data( $data, $item ) {
		if ( empty( $item['tbk_booking_id'] ) ) {
			return $data;
		}
		$booking = TBK_Bookings::get( $item['tbk_booking_id'] );
		if ( ! $booking ) {
			return $data;
		}
		foreach ( self::booking_rows( $booking ) as $label => $value ) {
			$data[] = array(
				'key'   => $label,
				'value' => $value,
			);
		}
		if ( 'held' === $booking->status && $booking->hold_expires ) {
			$data[] = array(
				'key'   => __( 'Seats held until', 'tour-booking' ),
				'value' => wp_date( get_option( 'time_format', 'H:i' ), strtotime( $booking->hold_expires . ' UTC' ) ),
			);
		}
		return $data;
	}

	/**
	 * Label/value rows describing a booking.
	 *
	 * @param object $booking Booking.
	 * @return array
	 */
	public static function booking_rows( $booking ) {
		$rows = array(
			__( 'Booking code', 'tour-booking' )   => $booking->booking_code,
			( TBK_Bookings::is_hotel( $booking ) ? __( 'Stay', 'tour-booking' ) : __( 'Departure', 'tour-booking' ) ) => TBK_Bookings::travel_date_label( $booking ),
			__( 'Guests', 'tour-booking' )         => TBK_Bookings::guests_label( $booking ),
		);
		$room_labels = TBK_Hotels::lines_labels( $booking->id, ! TBK_Bookings::is_hotel( $booking ) );
		if ( $room_labels ) {
			$rows[ __( 'Rooms', 'tour-booking' ) ] = implode( '; ', $room_labels );
		}
		if ( $booking->pickup ) {
			$rows[ __( 'Pickup', 'tour-booking' ) ] = $booking->pickup;
		}
		foreach ( $booking->extras as $ex ) {
			$rows[ $ex['name'] ] = '× ' . $ex['qty'];
		}
		if ( 'deposit' === $booking->pay_mode ) {
			$rows[ __( 'Booking total', 'tour-booking' ) ]  = tbk_price_text( $booking->total );
			$rows[ __( 'Pay now (deposit)', 'tour-booking' ) ] = tbk_price_text( $booking->amount_due_now );
			$rows[ __( 'Balance due later', 'tour-booking' ) ] = tbk_price_text( $booking->total - $booking->amount_due_now );
		}
		return apply_filters( 'tbk_booking_rows', $rows, $booking );
	}

	/**
	 * Link cart item to the tour.
	 *
	 * @param string $link Link.
	 * @param array  $item Item.
	 * @return string
	 */
	public static function cart_item_permalink( $link, $item ) {
		if ( ! empty( $item['tbk_booking_id'] ) ) {
			$booking = TBK_Bookings::get( $item['tbk_booking_id'] );
			if ( $booking ) {
				return get_permalink( $booking->tour_id );
			}
		}
		return $link;
	}

	/**
	 * Fixed quantity display.
	 *
	 * @param string $html Html.
	 * @param string $key  Key.
	 * @param array  $item Item.
	 * @return string
	 */
	public static function cart_item_quantity( $html, $key, $item ) {
		return empty( $item['tbk_booking_id'] ) ? $html : '1';
	}

	/**
	 * Release the hold when the customer removes the item.
	 *
	 * @param string  $key  Key.
	 * @param WC_Cart $cart Cart.
	 */
	public static function cart_item_removed( $key, $cart ) {
		$item = isset( $cart->cart_contents[ $key ] ) ? $cart->cart_contents[ $key ] : null;
		if ( $item && ! empty( $item['tbk_booking_id'] ) ) {
			TBK_Bookings::release( $item['tbk_booking_id'] );
		}
	}

	/**
	 * Prefill classic checkout fields from the booking form.
	 *
	 * @param mixed  $value Value.
	 * @param string $input Field.
	 * @return mixed
	 */
	public static function prefill_checkout( $value, $input ) {
		if ( $value || ! WC()->session ) {
			return $value;
		}
		$id = WC()->session->get( 'tbk_last_booking' );
		if ( ! $id ) {
			return $value;
		}
		$booking = TBK_Bookings::get( $id );
		if ( ! $booking ) {
			return $value;
		}
		$map = array(
			'billing_first_name' => $booking->customer_name,
			'billing_email'      => $booking->customer_email,
			'billing_phone'      => $booking->customer_phone,
		);
		return isset( $map[ $input ] ) ? $map[ $input ] : $value;
	}

	/**
	 * Store booking data on the order line.
	 *
	 * @param WC_Order_Item_Product $item   Item.
	 * @param string                $key    Cart key.
	 * @param array                 $values Cart item.
	 * @param WC_Order              $order  Order.
	 */
	public static function order_line_item( $item, $key, $values, $order ) {
		if ( empty( $values['tbk_booking_id'] ) ) {
			return;
		}
		$booking = TBK_Bookings::get( $values['tbk_booking_id'] );
		if ( ! $booking ) {
			return;
		}
		$item->set_name( get_the_title( $booking->tour_id ) );
		$item->add_meta_data( '_tbk_booking_id', $booking->id, true );
		$item->add_meta_data( '_tbk_departure_id', $booking->departure_id, true );
		$item->add_meta_data( '_tbk_tour_id', $booking->tour_id, true );
		$item->add_meta_data( '_tbk_price_snapshot', wp_json_encode( $booking->breakdown ), true );
		foreach ( self::booking_rows( $booking ) as $label => $value ) {
			$item->add_meta_data( $label, $value, true );
		}
	}

	/**
	 * Booking IDs on an order.
	 *
	 * @param WC_Order $order Order.
	 * @return int[]
	 */
	public static function order_booking_ids( $order ) {
		$ids = array();
		foreach ( $order->get_items() as $item ) {
			$bid = (int) $item->get_meta( '_tbk_booking_id' );
			if ( $bid ) {
				$ids[ $bid ] = $item;
			}
		}
		return $ids;
	}

	/**
	 * After the order exists: link bookings, extend the hold while the customer pays.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function link_order( $order ) {
		if ( ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order );
		}
		if ( ! $order ) {
			return;
		}
		$ids = self::order_booking_ids( $order );
		if ( ! $ids ) {
			return;
		}
		$order->update_meta_data( '_tbk_has_booking', 'yes' );
		$order->save_meta_data();
		$pay_window = (int) apply_filters( 'tbk_payment_window_minutes', max( 60, absint( tbk_get_option( 'hold_minutes' ) ) ), $order );
		foreach ( array_keys( $ids ) as $bid ) {
			$booking = TBK_Bookings::get( $bid );
			if ( ! $booking || ! in_array( $booking->status, array( 'held', 'pending', 'expired' ), true ) ) {
				continue;
			}
			$update = array(
				'order_id'       => $order->get_id(),
				'customer_name'  => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) ? trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ) : $booking->customer_name,
				'customer_email' => $order->get_billing_email() ? $order->get_billing_email() : $booking->customer_email,
				'customer_phone' => $order->get_billing_phone() ? $order->get_billing_phone() : $booking->customer_phone,
				'user_id'        => $order->get_customer_id(),
			);
			if ( TBK_Bookings::hold_valid( $booking ) ) {
				$update['hold_expires'] = tbk_utc_now( $pay_window * MINUTE_IN_SECONDS );
				TBK_Bookings::update( $bid, $update );
				if ( 'held' === $booking->status ) {
					TBK_Bookings::set_status( $bid, 'pending' );
				}
			} else {
				TBK_Bookings::update( $bid, $update );
				if ( ! TBK_Bookings::rehold( $bid, $pay_window * MINUTE_IN_SECONDS, 'pending' ) ) {
					$order->add_order_note( __( 'Tour booking: seat hold expired before checkout. Seats will be re-checked when payment arrives.', 'tour-booking' ) );
				}
			}
		}
	}

	/**
	 * React to order status changes.
	 *
	 * @param int      $order_id Order.
	 * @param string   $from     From.
	 * @param string   $to       To.
	 * @param WC_Order $order    Order.
	 */
	public static function order_status_changed( $order_id, $from, $to, $order ) {
		if ( ! $order ) {
			$order = wc_get_order( $order_id );
		}
		$paid = in_array( $to, wc_get_is_paid_statuses(), true );

		// Balance / quote payment orders.
		$for = (int) $order->get_meta( '_tbk_payment_for' );
		if ( $for ) {
			if ( $paid && 'yes' !== $order->get_meta( '_tbk_payment_recorded' ) ) {
				TBK_Bookings::add_payment( $for, (float) $order->get_total() );
				$order->update_meta_data( '_tbk_payment_recorded', 'yes' );
				$order->save_meta_data();
				$booking = TBK_Bookings::get( $for );
				if ( $booking && in_array( $booking->status, array( 'quoted', 'request', 'pending', 'held', 'expired' ), true ) ) {
					TBK_Bookings::confirm_after_payment( $for );
				} else {
					do_action( 'tbk_booking_payment_received', TBK_Bookings::get( $for ), $order );
				}
			}
			return;
		}

		$ids = self::order_booking_ids( $order );
		if ( ! $ids ) {
			return;
		}
		foreach ( $ids as $bid => $item ) {
			$booking = TBK_Bookings::get( $bid );
			if ( ! $booking ) {
				continue;
			}
			if ( ! $booking->order_id ) {
				TBK_Bookings::update( $bid, array( 'order_id' => $order->get_id() ) );
			}
			if ( $paid ) {
				if ( 'yes' !== $item->get_meta( '_tbk_paid_recorded' ) ) {
					TBK_Bookings::add_payment( $bid, (float) $item->get_total() + (float) $item->get_total_tax() );
					$item->update_meta_data( '_tbk_paid_recorded', 'yes' );
					$item->save();
				}
				$result = TBK_Bookings::confirm_after_payment( $bid );
				if ( 'needs_review' === $result ) {
					/* translators: %s: booking code */
					$order->add_order_note( sprintf( __( 'Tour booking %s: payment received but the departure is now full. Please contact the customer.', 'tour-booking' ), $booking->booking_code ) );
				}
			} elseif ( 'on-hold' === $to ) {
				$hours = absint( tbk_get_option( 'offline_hold_hours' ) );
				TBK_Bookings::update( $bid, array( 'hold_expires' => $hours ? tbk_utc_now( $hours * HOUR_IN_SECONDS ) : null ) );
				if ( in_array( $booking->status, array( 'held', 'expired' ), true ) ) {
					if ( 'expired' === $booking->status && ! TBK_Bookings::rehold( $bid, $hours ? $hours * HOUR_IN_SECONDS : null, 'pending' ) ) {
						TBK_Bookings::set_status( $bid, 'needs_review' );
						continue;
					}
					TBK_Bookings::set_status( $bid, 'pending' );
				}
				if ( 'on-hold' !== $from ) {
					do_action( 'tbk_booking_awaiting_payment', TBK_Bookings::get( $bid ) );
				}
			} elseif ( in_array( $to, array( 'cancelled', 'refunded' ), true ) ) {
				if ( ! in_array( $booking->status, array( 'cancelled', 'expired' ), true ) ) {
					TBK_Bookings::set_status( $bid, 'cancelled' );
				}
			}
		}
	}

	/**
	 * Full refund → cancel bookings.
	 *
	 * @param int $order_id Order.
	 */
	public static function order_refunded( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order ) {
			return;
		}
		foreach ( array_keys( self::order_booking_ids( $order ) ) as $bid ) {
			$booking = TBK_Bookings::get( $bid );
			if ( $booking && 'cancelled' !== $booking->status ) {
				TBK_Bookings::set_status( $bid, 'cancelled' );
			}
		}
	}

	/**
	 * Booking card on the thank-you / view-order page.
	 *
	 * @param int|WC_Order $order Order.
	 */
	public static function thankyou( $order ) {
		static $done = array();
		$order = $order instanceof WC_Order ? $order : wc_get_order( $order );
		if ( ! $order || isset( $done[ $order->get_id() ] ) ) {
			return;
		}
		$done[ $order->get_id() ] = true;
		$ids                      = array_keys( self::order_booking_ids( $order ) );
		$for                      = (int) $order->get_meta( '_tbk_payment_for' );
		if ( $for ) {
			$ids[] = $for;
		}
		foreach ( $ids as $bid ) {
			$booking = TBK_Bookings::get( $bid );
			if ( $booking ) {
				echo tbk_get_template_html( 'confirmation.php', array( 'booking' => $booking, 'order' => $order ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			}
		}
	}

	/**
	 * Booking info inside WooCommerce emails.
	 *
	 * @param WC_Order $order         Order.
	 * @param bool     $sent_to_admin Admin.
	 * @param bool     $plain_text    Plain.
	 * @param WC_Email $email         Email.
	 */
	public static function email_booking_info( $order, $sent_to_admin = false, $plain_text = false, $email = null ) {
		foreach ( array_keys( self::order_booking_ids( $order ) ) as $bid ) {
			$booking = TBK_Bookings::get( $bid );
			if ( ! $booking ) {
				continue;
			}
			$link = tbk_manage_url( $booking );
			if ( $plain_text ) {
				/* translators: %s: booking code */
				echo "\n" . esc_html( sprintf( __( 'Booking %s', 'tour-booking' ), $booking->booking_code ) ) . ' – ' . esc_html( tbk_status_label( $booking->status ) ) . "\n" . esc_url_raw( $link ) . "\n";
			} else {
				echo '<p><strong>' . esc_html__( 'Booking code', 'tour-booking' ) . ':</strong> ' . esc_html( $booking->booking_code ) . ' – ' . esc_html( tbk_status_label( $booking->status ) ) . '<br><a href="' . esc_url( $link ) . '">' . esc_html__( 'View your booking', 'tour-booking' ) . '</a></p>';
			}
		}
	}

	/**
	 * Links from the order screen to bookings.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function admin_order_box( $order ) {
		$ids = array_keys( self::order_booking_ids( $order ) );
		$for = (int) $order->get_meta( '_tbk_payment_for' );
		if ( $for ) {
			$ids[] = $for;
		}
		if ( ! $ids ) {
			return;
		}
		echo '<p class="form-field form-field-wide"><strong>' . esc_html__( 'Tour bookings', 'tour-booking' ) . ':</strong><br>';
		foreach ( $ids as $bid ) {
			$booking = TBK_Bookings::get( $bid );
			if ( $booking ) {
				printf( '<a href="%s">%s</a> – %s<br>', esc_url( tbk_admin_url( 'tbk-bookings', array( 'booking' => $booking->id ) ) ), esc_html( $booking->booking_code ), esc_html( tbk_status_label( $booking->status ) ) );
			}
		}
		echo '</p>';
	}

	/**
	 * Keep meta labels as stored.
	 *
	 * @param string $key  Display key.
	 * @param object $meta Meta.
	 * @return string
	 */
	public static function meta_key_label( $key, $meta ) {
		return $key;
	}

	/**
	 * Hide the booking product's own page.
	 */
	public static function hide_product_page() {
		if ( function_exists( 'is_product' ) && is_product() && get_queried_object_id() === (int) get_option( 'tbk_product_id' ) ) {
			wp_safe_redirect( get_post_type_archive_link( TBK_Post_Types::POST_TYPE ) );
			exit;
		}
	}

	/**
	 * Exclude the booking product from shop queries.
	 *
	 * @param array $meta_query Meta query.
	 * @return array
	 */
	public static function hide_from_queries( $meta_query ) {
		$meta_query[] = array(
			'key'     => '_tbk_booking_product',
			'compare' => 'NOT EXISTS',
		);
		return $meta_query;
	}

	/**
	 * Create a WooCommerce order to collect a balance or a private-tour quote.
	 *
	 * @param object $booking Booking.
	 * @param float  $amount  Amount.
	 * @param string $kind    balance|quote.
	 * @return WC_Order|WP_Error
	 */
	public static function create_payment_order( $booking, $amount, $kind = 'balance' ) {
		$amount = tbk_round( $amount );
		if ( $amount <= 0 ) {
			return new WP_Error( 'tbk_amount', __( 'Amount must be greater than zero.', 'tour-booking' ) );
		}
		$order = wc_create_order( array( 'customer_id' => $booking->user_id ) );
		if ( is_wp_error( $order ) ) {
			return $order;
		}
		$product = wc_get_product( self::product_id() );
		$item    = new WC_Order_Item_Product();
		$item->set_product( $product );
		$label = 'quote' === $kind ? __( 'Private tour', 'tour-booking' ) : __( 'Balance payment', 'tour-booking' );
		$item->set_name( sprintf( '%s – %s (%s)', get_the_title( $booking->tour_id ), $label, $booking->booking_code ) );
		$item->set_quantity( 1 );
		$item->set_subtotal( $amount );
		$item->set_total( $amount );
		$item->add_meta_data( __( 'Booking code', 'tour-booking' ), $booking->booking_code, true );
		$item->add_meta_data( __( 'Departure', 'tour-booking' ), TBK_Bookings::travel_date_label( $booking ), true );
		$order->add_item( $item );
		$order->set_billing_first_name( $booking->customer_name );
		$order->set_billing_email( $booking->customer_email );
		$order->set_billing_phone( $booking->customer_phone );
		$order->update_meta_data( '_tbk_payment_for', $booking->id );
		$order->update_meta_data( '_tbk_payment_kind', $kind );
		$order->calculate_totals( false );
		$order->set_status( 'pending' );
		$order->save();
		/* translators: 1: order number 2: amount */
		TBK_Bookings::add_log( $booking->id, sprintf( __( 'Payment request #%1$s created: %2$s', 'tour-booking' ), $order->get_order_number(), tbk_price_text( $amount ) ) );
		if ( WC()->mailer() ) {
			WC()->mailer()->customer_invoice( $order );
		}
		return $order;
	}
}
