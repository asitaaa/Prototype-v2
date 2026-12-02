<?php
/**
 * One number in the facts strip.
 *
 * @param string $args['field']   Pencilino field base, such as home.facts.1.
 * @param string $args['value']   Default headline value.
 * @param string $args['label']   Default supporting line.
 * @param bool   $args['count']   Animate the number up once when it scrolls in.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

$args = wp_parse_args(
	$args,
	array(
		'field' => '',
		'value' => '',
		'label' => '',
		'count' => true,
	)
);

if ( '' === $args['field'] ) {
	return;
}
?>
<li class="pcl-flex-column pcl-gap-4">
	<span class="fact-number pcl-title-3"<?php echo $args['count'] ? ' data-count' : ''; ?>>
		<?php
		larkline_text(
			$args['field'] . '.value',
			array(
				'label'      => __( 'Fact: number', 'larkline-estates' ),
				'default'    => $args['value'],
				'max_length' => 20,
			)
		);
		?>
	</span>
	<span class="pcl-body-s pcl-detail-on-light">
		<?php
		larkline_text(
			$args['field'] . '.label',
			array(
				'label'      => __( 'Fact: text', 'larkline-estates' ),
				'default'    => $args['label'],
				'max_length' => 120,
			)
		);
		?>
	</span>
</li>
