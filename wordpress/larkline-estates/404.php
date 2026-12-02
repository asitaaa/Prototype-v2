<?php
/**
 * Page not found.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

get_header( null, array( 'solid' => true ) );
?>
<main id="content">
	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-s pcl-pad-tb-128 pcl-flex-column pcl-gap-24" aria-labelledby="error-title">
		<p class="pcl-sub-title pcl-subtitle-on-light">
			<?php
			larkline_text(
				'error404.subtitle',
				array(
					'label'   => __( '404: label', 'larkline-estates' ),
					'default' => __( 'Wrong turn', 'larkline-estates' ),
				)
			);
			?>
		</p>
		<h1 id="error-title" class="pcl-title-2 pcl-heading-on-light">
			<?php
			larkline_text(
				'error404.title',
				array(
					'label'   => __( '404: heading', 'larkline-estates' ),
					'default' => __( 'This address is not on our books', 'larkline-estates' ),
				)
			);
			?>
		</h1>
		<?php
		larkline_richtext(
			'error404.text',
			array(
				'label'   => __( '404: text', 'larkline-estates' ),
				'class'   => 'pcl-body-l pcl-body-on-light',
				'default' => __( 'The page you were after has moved or never existed. Head back to the start, or look for a home.', 'larkline-estates' ),
			)
		);
		?>
		<div class="pcl-flex-row pcl-flex-wrap pcl-flex-align-center pcl-gap-16">
			<?php
			larkline_button(
				'error404.cta',
				array(
					'label'   => __( '404: button', 'larkline-estates' ),
					'class'   => 'pcl-btn-solid',
					'default' => array(
						'text' => __( 'Back to the homepage', 'larkline-estates' ),
						'url'  => home_url( '/' ),
					),
					'after'   => '<svg class="icon icon-arrow" aria-hidden="true"><use href="#i-arrow"></use></svg>',
				)
			);
			?>
		</div>
		<?php get_search_form(); ?>
	</section>
</main>
<?php
get_footer();
