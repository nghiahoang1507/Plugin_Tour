<?php
/**
 * ACF integration: editorial fields that extend the built-in tour fields.
 *
 * The plugin works without ACF. When ACF is active it registers an extra field group
 * (video, tagline, badge, notes, map; plus gallery and itinerary repeater on ACF PRO).
 * A non-empty ACF value overrides the built-in field with the same purpose.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * ACF.
 */
class TBK_ACF {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'acf/init', array( __CLASS__, 'register_fields' ) );
		add_filter( 'tbk_tour_meta', array( __CLASS__, 'override' ), 10, 3 );
		add_filter( 'tbk_tour_data', array( __CLASS__, 'tour_data' ), 10, 2 );
		add_filter( 'tbk_tour_sections', array( __CLASS__, 'sections' ), 10, 2 );
		add_filter( 'tbk_tour_section_html', array( __CLASS__, 'section_html' ), 10, 3 );
	}

	/**
	 * Is ACF available?
	 *
	 * @return bool
	 */
	public static function active() {
		return function_exists( 'get_field' ) && function_exists( 'acf_add_local_field_group' );
	}

	/**
	 * Is ACF PRO (repeater/gallery) available?
	 *
	 * @return bool
	 */
	public static function pro() {
		return self::active() && function_exists( 'acf_get_field_type' ) && acf_get_field_type( 'repeater' ) && acf_get_field_type( 'gallery' );
	}

	/**
	 * Register the field group.
	 */
	public static function register_fields() {
		if ( ! self::active() || ! apply_filters( 'tbk_acf_register_fields', true ) ) {
			return;
		}
		$fields = array(
			array(
				'key'          => 'field_tbk_tagline',
				'name'         => 'tbk_tagline',
				'label'        => __( 'Tagline', 'tour-booking' ),
				'type'         => 'text',
				'instructions' => __( 'Short line shown under the tour title.', 'tour-booking' ),
			),
			array(
				'key'   => 'field_tbk_badge',
				'name'  => 'tbk_badge',
				'label' => __( 'Badge', 'tour-booking' ),
				'type'  => 'text',
				'instructions' => __( 'e.g. "Best seller" – available as a Bricks dynamic tag.', 'tour-booking' ),
			),
			array(
				'key'   => 'field_tbk_video',
				'name'  => 'tbk_video',
				'label' => __( 'Video', 'tour-booking' ),
				'type'  => 'oembed',
			),
			array(
				'key'          => 'field_tbk_highlights',
				'name'         => 'tbk_highlights',
				'label'        => __( 'Highlights', 'tour-booking' ),
				'type'         => 'textarea',
				'new_lines'    => '',
				'instructions' => __( 'One per line. Leave empty to use the built-in field.', 'tour-booking' ),
			),
			array(
				'key'   => 'field_tbk_note',
				'name'  => 'tbk_note',
				'label' => __( 'Good to know', 'tour-booking' ),
				'type'  => 'wysiwyg',
				'media_upload' => 0,
			),
			array(
				'key'          => 'field_tbk_map',
				'name'         => 'tbk_map',
				'label'        => __( 'Map embed URL', 'tour-booking' ),
				'type'         => 'url',
				'instructions' => __( 'Google Maps "embed" URL.', 'tour-booking' ),
			),
		);
		if ( self::pro() ) {
			$fields[] = array(
				'key'           => 'field_tbk_gallery',
				'name'          => 'tbk_gallery',
				'label'         => __( 'Gallery (ACF)', 'tour-booking' ),
				'type'          => 'gallery',
				'return_format' => 'id',
				'instructions'  => __( 'Leave empty to use the built-in gallery.', 'tour-booking' ),
			);
			$fields[] = array(
				'key'          => 'field_tbk_itinerary',
				'name'         => 'tbk_itinerary',
				'label'        => __( 'Itinerary (ACF)', 'tour-booking' ),
				'type'         => 'repeater',
				'layout'       => 'block',
				'button_label' => __( 'Add day', 'tour-booking' ),
				'instructions' => __( 'Leave empty to use the built-in itinerary.', 'tour-booking' ),
				'sub_fields'   => array(
					array(
						'key'   => 'field_tbk_itinerary_title',
						'name'  => 'title',
						'label' => __( 'Title', 'tour-booking' ),
						'type'  => 'text',
					),
					array(
						'key'   => 'field_tbk_itinerary_content',
						'name'  => 'content',
						'label' => __( 'Details', 'tour-booking' ),
						'type'  => 'wysiwyg',
						'media_upload' => 1,
					),
				),
			);
		}
		acf_add_local_field_group(
			array(
				'key'        => 'group_tbk_tour_content',
				'title'      => __( 'Tour – editorial content (ACF)', 'tour-booking' ),
				'fields'     => apply_filters( 'tbk_acf_fields', $fields ),
				'location'   => array(
					array(
						array(
							'param'    => 'post_type',
							'operator' => '==',
							'value'    => TBK_Post_Types::POST_TYPE,
						),
					),
				),
				'menu_order' => 5,
				'position'   => 'normal',
			)
		);
	}

	/**
	 * Use ACF values when present.
	 *
	 * @param mixed  $value   Built-in value.
	 * @param int    $tour_id Tour.
	 * @param string $key     Key.
	 * @return mixed
	 */
	public static function override( $value, $tour_id, $key ) {
		if ( ! self::active() || ! in_array( $key, array( 'highlights', 'gallery', 'itinerary' ), true ) ) {
			return $value;
		}
		$acf = get_field( 'tbk_' . $key, $tour_id );
		if ( empty( $acf ) ) {
			return $value;
		}
		if ( 'gallery' === $key ) {
			$ids = array();
			foreach ( (array) $acf as $img ) {
				$ids[] = is_array( $img ) ? (int) $img['ID'] : (int) $img;
			}
			return implode( ',', array_filter( $ids ) );
		}
		if ( 'itinerary' === $key ) {
			$rows = array();
			foreach ( (array) $acf as $row ) {
				$rows[] = array(
					'title'   => isset( $row['title'] ) ? $row['title'] : '',
					'content' => isset( $row['content'] ) ? $row['content'] : '',
				);
			}
			return $rows;
		}
		return $acf;
	}

	/**
	 * Add ACF extras to tour data.
	 *
	 * @param array $data    Data.
	 * @param int   $tour_id Tour.
	 * @return array
	 */
	public static function tour_data( $data, $tour_id ) {
		$data['tagline'] = '';
		$data['badge']   = '';
		$data['video']   = '';
		$data['note']    = '';
		$data['map']     = '';
		if ( self::active() ) {
			$data['tagline'] = (string) get_field( 'tbk_tagline', $tour_id );
			$data['badge']   = (string) get_field( 'tbk_badge', $tour_id );
			$data['video']   = (string) get_field( 'tbk_video', $tour_id );
			$data['note']    = (string) get_field( 'tbk_note', $tour_id );
			$data['map']     = (string) get_field( 'tbk_map', $tour_id );
		}
		return $data;
	}

	/**
	 * Insert video / notes / map sections.
	 *
	 * @param array $sections Sections.
	 * @param array $tour     Tour.
	 * @return array
	 */
	public static function sections( $sections, $tour ) {
		$out = array();
		foreach ( $sections as $k => $label ) {
			$out[ $k ] = $label;
			if ( 'highlights' === $k ) {
				$out['video'] = __( 'Video', 'tour-booking' );
			}
			if ( 'pickups' === $k ) {
				$out['map'] = __( 'Map', 'tour-booking' );
			}
			if ( 'policy' === $k ) {
				$out['note'] = __( 'Good to know', 'tour-booking' );
			}
		}
		return $out;
	}

	/**
	 * Section HTML for ACF sections.
	 *
	 * @param string $html Html.
	 * @param string $key  Section.
	 * @param array  $tour Tour.
	 * @return string
	 */
	public static function section_html( $html, $key, $tour ) {
		switch ( $key ) {
			case 'video':
				return ! empty( $tour['video'] ) ? '<div class="tbk-embed">' . $tour['video'] . '</div>' : '';
			case 'note':
				return ! empty( $tour['note'] ) ? '<div class="tbk-prose">' . wp_kses_post( $tour['note'] ) . '</div>' : '';
			case 'map':
				return ! empty( $tour['map'] ) ? '<div class="tbk-embed tbk-embed--map"><iframe src="' . esc_url( $tour['map'] ) . '" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="' . esc_attr__( 'Map', 'tour-booking' ) . '"></iframe></div>' : '';
		}
		return $html;
	}
}
