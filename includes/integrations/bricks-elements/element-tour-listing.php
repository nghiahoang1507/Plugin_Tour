<?php
/**
 * Bricks element: tour search bar / tour grid.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Listing element.
 */
class TBK_Bricks_Element_Tour_Listing extends \Bricks\Element {
	/** @var string */
	public $category = 'tour booking';
	/** @var string */
	public $name = 'tbk-tour-listing';
	/** @var string */
	public $icon = 'ti-layout-grid3';

	/**
	 * Label.
	 *
	 * @return string
	 */
	public function get_label() {
		return esc_html__( 'Tour search & grid', 'tour-booking' );
	}

	/**
	 * Controls.
	 */
	public function set_controls() {
		$this->controls['display']  = array(
			'tab'     => 'content',
			'label'   => esc_html__( 'Display', 'tour-booking' ),
			'type'    => 'select',
			'options' => array(
				'grid'         => esc_html__( 'Tour grid with filters', 'tour-booking' ),
				'search'       => esc_html__( 'Search bar', 'tour-booking' ),
				'hotels'       => esc_html__( 'Hotel grid', 'tour-booking' ),
				'hotel_search' => esc_html__( 'Hotel search bar', 'tour-booking' ),
			),
			'default' => 'grid',
			'inline'  => true,
		);
		$this->controls['perPage']  = array(
			'tab'      => 'content',
			'label'    => esc_html__( 'Tours per page', 'tour-booking' ),
			'type'     => 'number',
			'default'  => 9,
			'required' => array( 'display', '=', array( 'grid', 'hotels' ) ),
		);
		$this->controls['columns']  = array(
			'tab'      => 'content',
			'label'    => esc_html__( 'Columns (desktop)', 'tour-booking' ),
			'type'     => 'number',
			'min'      => 1,
			'max'      => 4,
			'default'  => 3,
			'required' => array( 'display', '=', array( 'grid', 'hotels' ) ),
		);
		$this->controls['filters']  = array(
			'tab'      => 'content',
			'label'    => esc_html__( 'Show filters', 'tour-booking' ),
			'type'     => 'checkbox',
			'default'  => true,
			'required' => array( 'display', '=', array( 'grid', 'hotels' ) ),
		);
		$this->controls['destination'] = array(
			'tab'      => 'content',
			'label'    => esc_html__( 'Destination slug (optional)', 'tour-booking' ),
			'type'     => 'text',
			'required' => array( 'display', '=', array( 'grid', 'hotels' ) ),
		);
		$this->controls['action']   = array(
			'tab'      => 'content',
			'label'    => esc_html__( 'Results page URL (empty = tour archive)', 'tour-booking' ),
			'type'     => 'text',
			'required' => array( 'display', '=', array( 'search', 'hotel_search' ) ),
		);
	}

	/**
	 * Render.
	 */
	public function render() {
		$s = $this->settings;
		$display = isset( $s['display'] ) ? $s['display'] : 'grid';
		if ( 'search' === $display ) {
			$html = TBK_Shortcodes::search( array( 'action' => isset( $s['action'] ) ? $s['action'] : '' ) );
		} elseif ( 'hotel_search' === $display ) {
			$html = TBK_Shortcodes::hotel_search( array( 'action' => isset( $s['action'] ) ? $s['action'] : '' ) );
		} elseif ( 'hotels' === $display ) {
			$html = TBK_Shortcodes::hotels(
				array(
					'per_page'    => ! empty( $s['perPage'] ) ? (int) $s['perPage'] : 9,
					'columns'     => ! empty( $s['columns'] ) ? (int) $s['columns'] : 3,
					'filters'     => ! empty( $s['filters'] ) ? 'yes' : 'no',
					'destination' => isset( $s['destination'] ) ? $s['destination'] : '',
				)
			);
		} else {
			$html = TBK_Shortcodes::tours(
				array(
					'per_page'    => ! empty( $s['perPage'] ) ? (int) $s['perPage'] : 9,
					'columns'     => ! empty( $s['columns'] ) ? (int) $s['columns'] : 3,
					'filters'     => ! empty( $s['filters'] ) ? 'yes' : 'no',
					'destination' => isset( $s['destination'] ) ? $s['destination'] : '',
				)
			);
		}
		echo "<div {$this->render_attributes( '_root' )}>" . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
