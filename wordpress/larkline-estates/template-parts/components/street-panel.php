<?php
/**
 * One panel of the sticky "Our streets" stack.
 *
 * The heading and text are static site content (Pencilino). The agent strip,
 * when there is one, comes from the Agents post type.
 *
 * @param string $args['field']   Pencilino field base, such as home.streets.1.
 * @param int    $args['image']   Default image attachment ID.
 * @param string $args['title']   Default heading.
 * @param string $args['text']    Default body text.
 * @param int    $args['agent']   Agent post ID, or 0 for the intro panel.
 * @param string $args['heading'] h2 or h3.
 * @param string $args['enter']   left, right or empty.
 * @param string $args['label']   aria-label for the section.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

$args = wp_parse_args(
	$args,
	array(
		'field'   => '',
		'image'   => 0,
		'title'   => '',
		'text'    => '',
		'agent'   => 0,
		'heading' => 'h3',
		'enter'   => '',
		'label'   => '',
	)
);

if ( '' === $args['field'] ) {
	return;
}

$agent   = $args['agent'] ? get_post( $args['agent'] ) : null;
$tag     = in_array( $args['heading'], array( 'h2', 'h3' ), true ) ? $args['heading'] : 'h3';
$size    = 'h2' === $tag ? 'pcl-title-1' : 'pcl-title-2';
$phone   = $agent ? larkline_meta( $agent->ID, 'phone' ) : '';
$role    = $agent ? larkline_meta( $agent->ID, 'role' ) : '';
?>
<section data-header="dark"<?php echo $args['enter'] ? ' data-enter="' . esc_attr( $args['enter'] ) . '"' : ''; ?>
	class="stack-panel pcl-bg-dark-1" aria-label="<?php echo esc_attr( $args['label'] ); ?>">
	<div class="stack-inner">
		<div class="stack-media">
			<?php
			larkline_image(
				$args['field'] . '.image',
				array(
					'label'        => __( 'Street photo', 'larkline-estates' ),
					'default'      => $args['image'],
					'size'         => 'larkline-wide',
					'aspect_ratio' => '16/9',
					'object_fit'   => 'cover',
					'loading'      => 'lazy',
				)
			);
			?>
		</div>
		<div class="stack-shade"></div>
		<div class="stack-content pcl-boxed-l pcl-pad-tb-96 pcl-flex-column pcl-gap-20 pcl-body-on-dark">

			<?php if ( $agent ) : ?>
				<div class="pcl-flex-row pcl-flex-wrap pcl-flex-align-center pcl-gap-24">
					<div class="pcl-flex-row pcl-flex-align-center pcl-gap-12">
						<?php
						larkline_region_open( 'wordpress', larkline_edit_url( $agent->ID ), 'featured_image', __( 'Agent photo', 'larkline-estates' ) );
						echo get_the_post_thumbnail( $agent->ID, 'larkline-avatar', array( 'class' => 'avatar-m stack-avatar', 'loading' => 'lazy' ) );
						larkline_region_close();
						?>
						<div class="pcl-flex-column">
							<?php
							larkline_region_open( 'wordpress', larkline_edit_url( $agent->ID ), 'title', __( 'Agent name', 'larkline-estates' ) );
							printf( '<span class="pcl-body-m pcl-heading-on-dark"><strong>%s</strong></span>', esc_html( get_the_title( $agent ) ) );
							larkline_region_close();

							if ( $role ) {
								larkline_region_open( 'wordpress', larkline_edit_url( $agent->ID ), 'name:_larkline_role', __( 'Agent role', 'larkline-estates' ) );
								printf( '<span class="pcl-body-s pcl-detail-on-dark">%s</span>', esc_html( $role ) );
								larkline_region_close();
							}
							?>
						</div>
					</div>
					<?php if ( $phone ) : ?>
						<?php larkline_region_open( 'wordpress', larkline_edit_url( $agent->ID ), 'name:_larkline_phone', __( 'Agent phone', 'larkline-estates' ) ); ?>
						<a class="contact-link-on-dark" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) ); ?>">
							<?php larkline_icon( 'phone' ); ?><?php echo esc_html( $phone ); ?>
						</a>
						<?php larkline_region_close(); ?>
					<?php endif; ?>
				</div>
			<?php else : ?>
				<p class="pcl-sub-title pcl-subtitle-on-dark">
					<?php
					larkline_text(
						$args['field'] . '.subtitle',
						array(
							'label'   => __( 'Streets: label', 'larkline-estates' ),
							'default' => __( 'Our streets', 'larkline-estates' ),
						)
					);
					?>
				</p>
			<?php endif; ?>

			<<?php echo esc_attr( $tag ); ?> class="<?php echo esc_attr( $size ); ?> pcl-heading-on-dark stack-title">
				<?php
				larkline_text(
					$args['field'] . '.title',
					array(
						'label'      => __( 'Streets: heading', 'larkline-estates' ),
						'default'    => $args['title'],
						'max_length' => 120,
					)
				);
				?>
			</<?php echo esc_attr( $tag ); ?>>

			<?php
			larkline_richtext(
				$args['field'] . '.text',
				array(
					'label'   => __( 'Streets: text', 'larkline-estates' ),
					'class'   => 'pcl-body-l stack-text',
					'default' => $args['text'],
				)
			);
			?>
		</div>
	</div>
	<div class="stack-dim" aria-hidden="true"></div>
</section>
