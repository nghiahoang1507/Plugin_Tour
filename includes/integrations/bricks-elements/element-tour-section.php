<?php
/**
 * Bricks element: one section of a tour (itinerary, gallery, FAQ...).
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tour section element.
 */
class TBK_Bricks_Element_Tour_Section extends \Bricks\Element {
	/** @var string */
	public $category = 'tour booking';
	/** @var string */
	public $name = 'tbk-tour-section';
	/** @var string */
	public $icon = 'ti-layout-list-thumb';

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Tour section', 'tour-booking' );
	}

	/**
	 * Options.
	 *
	 * @return array
	 */
	protected function sections() {
		return array(
			'tbk_tour_gallery'    => esc_html__( 'Gallery', 'tour-booking' ),
			'tbk_tour_facts'      => esc_html__( 'Key facts', 'tour-booking' ),
			'tbk_tour_highlights' => esc_html__( 'Highlights', 'tour-booking' ),
			'tbk_tour_itinerary'  => esc_html__( 'Itinerary', 'tour-booking' ),
			'tbk_tour_includes'   => esc_html__( 'Included & surcharges', 'tour-booking' ),
			'tbk_tour_pickups'    => esc_html__( 'Pickup points', 'tour-booking' ),
			'tbk_tour_policy'     => esc_html__( 'Cancellation policy', 'tour-booking' ),
			'tbk_tour_faq'        => esc_html__( 'FAQ', 'tour-booking' ),
			'tbk_departures'      => esc_html__( 'Departures table', 'tour-booking' ),
			'tbk_private_request' => esc_html__( 'Private tour request form', 'tour-booking' ),
			'tbk_tour_layout'     => esc_html__( 'Full tour layout', 'tour-booking' ),
			'tbk_hotel_rooms'        => esc_html__( 'Hotel: room list', 'tour-booking' ),
			'tbk_hotel_booking_form' => esc_html__( 'Hotel: booking form', 'tour-booking' ),
			'tbk_hotel_layout'       => esc_html__( 'Hotel: full layout', 'tour-booking' ),
		);
	}

	/**
	 * Controls.
	 */
	public function set_controls() {
		$this->controls['section'] = array(
			'tab'     => 'content',
			'label'   => esc_html__( 'Section', 'tour-booking' ),
			'type'    => 'select',
			'options' => $this->sections(),
			'default' => 'tbk_tour_itinerary',
			'inline'  => true,
		);
		$this->controls['tourId']  = array(
			'tab'   => 'content',
			'label' => esc_html__( 'Tour ID (empty = current tour)', 'tour-booking' ),
			'type'  => 'number',
		);
	}

	/**
	 * Render.
	 */
	public function render() {
		$s       = $this->settings;
		$section = isset( $s['section'] ) && array_key_exists( $s['section'], $this->sections() ) ? $s['section'] : 'tbk_tour_itinerary';
		$id      = ! empty( $s['tourId'] ) ? (int) $s['tourId'] : (int) $this->post_id;
		$html    = do_shortcode( '[' . $section . ' id="' . $id . '"]' );
		if ( '' === trim( $html ) ) {
			$html = $this->render_element_placeholder( array( 'title' => esc_html__( 'No content for this tour section yet.', 'tour-booking' ) ) );
		}
		echo "<div {$this->render_attributes( '_root' )}>" . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
