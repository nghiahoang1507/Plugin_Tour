<?php
/**
 * Stand-alone private tour request form ([tbk_private_request]).
 *
 * @var array $tour Tour.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$tour['booking_mode'] = 'private';
echo tbk_get_template_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	'parts/booking-widget.php',
	array(
		'tour' => $tour,
		'atts' => array(
			'sticky'     => 'no',
			'mobile_bar' => 'no',
		),
	)
);
