<?php
/**
 * FAQ (with FAQPage structured data).
 *
 * @var array $tour Tour.
 * @package TourBooking
 */

defined( 'ABSPATH' ) || exit;

$items = array_filter(
	(array) $tour['faq'],
	static function ( $f ) {
		return ! empty( $f['q'] );
	}
);
if ( ! $items ) {
	return;
}
$schema = array(
	'@context'   => 'https://schema.org',
	'@type'      => 'FAQPage',
	'mainEntity' => array(),
);
?>
<div class="tbk-faq">
	<?php foreach ( $items as $f ) : ?>
		<?php
		$schema['mainEntity'][] = array(
			'@type'          => 'Question',
			'name'           => $f['q'],
			'acceptedAnswer' => array(
				'@type' => 'Answer',
				'text'  => wp_strip_all_tags( isset( $f['a'] ) ? $f['a'] : '' ),
			),
		);
		?>
		<details class="tbk-faq__item">
			<summary><?php echo esc_html( $f['q'] ); ?></summary>
			<div class="tbk-prose"><?php echo wp_kses_post( wpautop( isset( $f['a'] ) ? $f['a'] : '' ) ); ?></div>
		</details>
	<?php endforeach; ?>
</div>
<?php if ( apply_filters( 'tbk_faq_schema', true, $tour ) ) : ?>
	<script type="application/ld+json"><?php echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
<?php endif; ?>
