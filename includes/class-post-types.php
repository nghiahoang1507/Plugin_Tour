<?php
/**
 * Tour post type and taxonomies.
 *
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

/**
 * Post types.
 */
class TBK_Post_Types {

	const POST_TYPE = 'tbk_tour';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
	}

	/**
	 * Register CPT + taxonomies.
	 */
	public static function register() {
		$slug = sanitize_title( tbk_get_option( 'tours_page_slug', 'tours' ) );

		register_post_type(
			self::POST_TYPE,
			array(
				'labels'        => array(
					'name'               => __( 'Tours', 'tour-booking' ),
					'singular_name'      => __( 'Tour', 'tour-booking' ),
					'add_new'            => __( 'Add tour', 'tour-booking' ),
					'add_new_item'       => __( 'Add new tour', 'tour-booking' ),
					'edit_item'          => __( 'Edit tour', 'tour-booking' ),
					'new_item'           => __( 'New tour', 'tour-booking' ),
					'view_item'          => __( 'View tour', 'tour-booking' ),
					'search_items'       => __( 'Search tours', 'tour-booking' ),
					'not_found'          => __( 'No tours found', 'tour-booking' ),
					'not_found_in_trash' => __( 'No tours found in Trash', 'tour-booking' ),
					'all_items'          => __( 'All tours', 'tour-booking' ),
					'menu_name'          => __( 'Tours', 'tour-booking' ),
				),
				'public'        => true,
				'has_archive'   => $slug,
				'rewrite'       => array(
					'slug'       => $slug,
					'with_front' => false,
				),
				'menu_icon'     => 'dashicons-palmtree',
				'menu_position' => 26,
				'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
				'show_in_rest'  => true,
				'map_meta_cap'  => true,
			)
		);

		if ( TBK_Hotels::enabled() ) {
			$hslug = sanitize_title( tbk_get_option( 'hotels_page_slug', 'hotels' ) );
			register_post_type(
				TBK_Hotels::POST_TYPE,
				array(
					'labels'        => array(
						'name'               => __( 'Hotels', 'tour-booking' ),
						'singular_name'      => __( 'Hotel', 'tour-booking' ),
						'add_new'            => __( 'Add hotel', 'tour-booking' ),
						'add_new_item'       => __( 'Add new hotel', 'tour-booking' ),
						'edit_item'          => __( 'Edit hotel', 'tour-booking' ),
						'new_item'           => __( 'New hotel', 'tour-booking' ),
						'view_item'          => __( 'View hotel', 'tour-booking' ),
						'search_items'       => __( 'Search hotels', 'tour-booking' ),
						'not_found'          => __( 'No hotels found', 'tour-booking' ),
						'not_found_in_trash' => __( 'No hotels found in Trash', 'tour-booking' ),
						'all_items'          => __( 'Hotels', 'tour-booking' ),
						'menu_name'          => __( 'Hotels', 'tour-booking' ),
					),
					'public'        => true,
					'has_archive'   => $hslug,
					'rewrite'       => array(
						'slug'       => $hslug,
						'with_front' => false,
					),
					'show_in_menu'  => 'edit.php?post_type=' . self::POST_TYPE,
					'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions' ),
					'show_in_rest'  => true,
					'map_meta_cap'  => true,
				)
			);
		}

		$taxonomies = array(
			'tbk_destination'     => array(
				'hierarchical' => true,
				'slug'         => 'destination',
				'name'         => __( 'Destinations', 'tour-booking' ),
				'singular'     => __( 'Destination', 'tour-booking' ),
			),
			'tbk_tour_type'       => array(
				'hierarchical' => true,
				'slug'         => 'tour-type',
				'name'         => __( 'Tour types', 'tour-booking' ),
				'singular'     => __( 'Tour type', 'tour-booking' ),
			),
			'tbk_departure_point' => array(
				'hierarchical' => true,
				'slug'         => 'departs-from',
				'name'         => __( 'Departure points', 'tour-booking' ),
				'singular'     => __( 'Departure point', 'tour-booking' ),
			),
		);

		foreach ( $taxonomies as $tax => $cfg ) {
			register_taxonomy(
				$tax,
				'tbk_destination' === $tax ? array( self::POST_TYPE, TBK_Hotels::POST_TYPE ) : self::POST_TYPE,
				array(
					'labels'            => array(
						'name'          => $cfg['name'],
						'singular_name' => $cfg['singular'],
						'menu_name'     => $cfg['name'],
						'all_items'     => $cfg['name'],
						/* translators: %s: taxonomy singular name */
						'add_new_item'  => sprintf( __( 'Add %s', 'tour-booking' ), $cfg['singular'] ),
						/* translators: %s: taxonomy singular name */
						'edit_item'     => sprintf( __( 'Edit %s', 'tour-booking' ), $cfg['singular'] ),
					),
					'hierarchical'      => $cfg['hierarchical'],
					'public'            => true,
					'show_admin_column' => true,
					'show_in_rest'      => true,
					'rewrite'           => array(
						'slug'       => $cfg['slug'],
						'with_front' => false,
					),
				)
			);
		}

		$meta_keys = array(
			'_tbk_price_from'     => 'number',
			'_tbk_next_departure' => 'string',
			'_tbk_duration_days'  => 'integer',
		);
		foreach ( $meta_keys as $key => $type ) {
			register_post_meta(
				'_tbk_price_from' === $key ? '' : self::POST_TYPE,
				$key,
				array(
					'type'          => $type,
					'single'        => true,
					'show_in_rest'  => true,
					'auth_callback' => static function () {
						return current_user_can( 'edit_posts' );
					},
				)
			);
		}
	}
}
