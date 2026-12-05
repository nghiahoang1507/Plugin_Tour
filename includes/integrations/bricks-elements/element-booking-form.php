<?php
/**
 * Bricks element: Tour booking form.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Booking form element.
 */
class TBK_Bricks_Element_Booking_Form extends \Bricks\Element {
	/** @var string */
	public $category = 'tour booking';
	/** @var string */
	public $name = 'tbk-booking-form';
	/** @var string */
	public $icon = 'ti-ticket';

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Tour booking form', 'tour-booking' );
	}

	/**
	 * Controls.
	 */
	public function set_controls() {
		$this->controls['tourId']    = array(
			'tab'         => 'content',
			'label'       => esc_html__( 'Tour ID (empty = current tour)', 'tour-booking' ),
			'type'        => 'number',
			'placeholder' => '',
		);
		$this->controls['sticky']    = array(
			'tab'     => 'content',
			'label'   => esc_html__( 'Sticky on desktop', 'tour-booking' ),
			'type'    => 'checkbox',
			'default' => true,
		);
		$this->controls['mobileBar'] = array(
			'tab'     => 'content',
			'label'   => esc_html__( 'Bottom bar on phones', 'tour-booking' ),
			'type'    => 'checkbox',
			'default' => true,
		);
	}

	/**
	 * Render.
	 */
	public function render() {
		$s    = $this->settings;
		$id   = ! empty( $s['tourId'] ) ? (int) $s['tourId'] : (int) $this->post_id;
		$html = TBK_Shortcodes::booking_form(
			array(
				'id'         => $id,
				'sticky'     => ! empty( $s['sticky'] ) ? 'yes' : 'no',
				'mobile_bar' => ! empty( $s['mobileBar'] ) ? 'yes' : 'no',
			)
		);
		if ( ! $html ) {
			$html = $this->render_element_placeholder( array( 'title' => esc_html__( 'Preview a tour (Settings → Template → Populate content) to see the booking form.', 'tour-booking' ) ) );
		}
		echo "<div {$this->render_attributes( '_root' )}>" . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
