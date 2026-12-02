<?php
/**
 * One numbered step in the "Selling with Larkline" list.
 *
 * @param string $args['field']  Pencilino field base, such as home.selling.step1.
 * @param int    $args['number'] Visible step number.
 * @param string $args['title']  Default heading.
 * @param string $args['text']   Default body text.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

$args = wp_parse_args(
	$args,
	array(
		'field'  => '',
		'number' => 1,
		'title'  => '',
		'text'   => '',
	)
);

if ( '' === $args['field'] ) {
	return;
}
?>
<li class="step pcl-gap-16 reveal">
	<span class="step-number" aria-hidden="true"><?php echo esc_html( number_format_i18n( (int) $args['number'] ) ); ?></span>
	<div class="pcl-flex-column pcl-gap-8">
		<h3 class="pcl-title-5 pcl-heading-on-dark">
			<?php
			larkline_text(
				$args['field'] . '.title',
				array(
					'label'   => __( 'Step: heading', 'larkline-estates' ),
					'default' => $args['title'],
				)
			);
			?>
		</h3>
		<?php
		larkline_richtext(
			$args['field'] . '.text',
			array(
				'label'   => __( 'Step: text', 'larkline-estates' ),
				'class'   => 'pcl-body-m',
				'default' => $args['text'],
			)
		);
		?>
	</div>
</li>
