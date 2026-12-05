<?php
/**
 * Hotel fields + admin meta boxes (room types, nightly rates & availability).
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hotel meta.
 */
class TBK_Hotel_Meta {

	/**
	 * Hooks.
	 */
	public static function init() {
		if ( ! TBK_Hotels::enabled() ) {
			return;
		}
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_boxes' ) );
		add_action( 'save_post_' . TBK_Hotels::POST_TYPE, array( __CLASS__, 'save' ), 10, 2 );
	}

	/**
	 * Field schema.
	 *
	 * @return array
	 */
	public static function schema() {
		return apply_filters(
			'tbk_hotel_meta_schema',
			array(
				'general' => array(
					'label'  => __( 'Overview', 'tour-booking' ),
					'fields' => array(
						'stars'         => array( 'type' => 'stars', 'label' => __( 'Star rating', 'tour-booking' ) ),
						'address'       => array( 'type' => 'text', 'label' => __( 'Address', 'tour-booking' ) ),
						'checkin_time'  => array( 'type' => 'text', 'label' => __( 'Check-in from', 'tour-booking' ), 'placeholder' => '14:00' ),
						'checkout_time' => array( 'type' => 'text', 'label' => __( 'Check-out until', 'tour-booking' ), 'placeholder' => '12:00' ),
						'map_url'       => array( 'type' => 'text', 'label' => __( 'Map embed URL', 'tour-booking' ), 'desc' => __( 'Google Maps "embed" URL.', 'tour-booking' ) ),
						'gallery'       => array( 'type' => 'gallery', 'label' => __( 'Gallery', 'tour-booking' ) ),
						'highlights'    => array( 'type' => 'lines', 'label' => __( 'Highlights', 'tour-booking' ), 'desc' => __( 'One per line.', 'tour-booking' ) ),
						'amenities'     => array( 'type' => 'lines', 'label' => __( 'Hotel amenities', 'tour-booking' ), 'desc' => __( 'One per line, e.g. "Pool", "Free Wi-Fi".', 'tour-booking' ) ),
					),
				),
				'policy'  => array(
					'label'  => __( 'Policies & FAQ', 'tour-booking' ),
					'fields' => array(
						'meeting_info'        => array( 'type' => 'html', 'label' => __( 'Check-in information', 'tour-booking' ), 'desc' => __( 'Shown on the confirmation page and emails.', 'tour-booking' ) ),
						'cancellation_policy' => array( 'type' => 'html', 'label' => __( 'Cancellation policy', 'tour-booking' ) ),
						'faq'                 => array(
							'type'   => 'repeater',
							'label'  => __( 'FAQ', 'tour-booking' ),
							'add'    => __( 'Add question', 'tour-booking' ),
							'fields' => array(
								'q' => array( 'type' => 'text', 'label' => __( 'Question', 'tour-booking' ) ),
								'a' => array( 'type' => 'html', 'label' => __( 'Answer', 'tour-booking' ) ),
							),
						),
					),
				),
				'payment' => array(
					'label'  => __( 'Stay & payment', 'tour-booking' ),
					'fields' => array(
						'min_nights'    => array( 'type' => 'int', 'label' => __( 'Minimum nights', 'tour-booking' ), 'default' => 1 ),
						'max_nights'    => array( 'type' => 'int', 'label' => __( 'Maximum nights', 'tour-booking' ), 'desc' => __( '0 = no limit.', 'tour-booking' ) ),
						'deposit_type'  => array(
							'type'    => 'select',
							'label'   => __( 'Deposit', 'tour-booking' ),
							'options' => array(
								'none'    => __( 'No deposit – full payment', 'tour-booking' ),
								'percent' => __( 'Percentage of total', 'tour-booking' ),
								'fixed'   => __( 'Fixed amount per room', 'tour-booking' ),
							),
							'default' => 'none',
						),
						'deposit_value' => array( 'type' => 'amount', 'label' => __( 'Deposit value', 'tour-booking' ) ),
						'deposit_only'  => array( 'type' => 'checkbox', 'label' => __( 'Deposit is required (hide "pay in full")', 'tour-booking' ), 'default' => 'no' ),
					),
				),
			)
		);
	}

	/**
	 * Boxes.
	 */
	public static function add_boxes() {
		add_meta_box( 'tbk_hotel_details', __( 'Hotel details', 'tour-booking' ), array( __CLASS__, 'render' ), TBK_Hotels::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'tbk_hotel_rooms', __( 'Room types', 'tour-booking' ), array( __CLASS__, 'render_rooms' ), TBK_Hotels::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'tbk_hotel_rates', __( 'Prices & availability by date', 'tour-booking' ), array( __CLASS__, 'render_rates' ), TBK_Hotels::POST_TYPE, 'normal', 'default' );
	}

	/**
	 * Details box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render( $post ) {
		wp_nonce_field( 'tbk_save_hotel', 'tbk_hotel_nonce' );
		TBK_Tour_Meta::render_tabs( $post, self::schema() );
	}

	/**
	 * Room types box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_rooms( $post ) {
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>' . esc_html__( 'Save the hotel as a draft first, then add room types.', 'tour-booking' ) . '</p>';
			return;
		}
		include TBK_PATH . 'includes/admin/views/rooms-box.php';
	}

	/**
	 * Rates box.
	 *
	 * @param WP_Post $post Post.
	 */
	public static function render_rates( $post ) {
		if ( 'auto-draft' === $post->post_status ) {
			echo '<p>' . esc_html__( 'Save the hotel as a draft first, then add room types.', 'tour-booking' ) . '</p>';
			return;
		}
		include TBK_PATH . 'includes/admin/views/rates-box.php';
	}

	/**
	 * Save.
	 *
	 * @param int     $post_id Post.
	 * @param WP_Post $post    Post.
	 */
	public static function save( $post_id, $post ) {
		if ( ! isset( $_POST['tbk_hotel_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['tbk_hotel_nonce'] ), 'tbk_save_hotel' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per field.
		$input = isset( $_POST['tbk'] ) ? wp_unslash( (array) $_POST['tbk'] ) : array();
		TBK_Tour_Meta::save_schema( $post_id, self::schema(), $input );
		TBK_Hotels::refresh_cache( $post_id );
	}
}
