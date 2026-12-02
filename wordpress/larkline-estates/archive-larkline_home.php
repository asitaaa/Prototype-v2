<?php
/**
 * Homes for sale: the listing archive.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

get_header( null, array( 'solid' => true ) );
?>
<main id="content">
	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-l pcl-pad-tb-80 pcl-flex-column pcl-gap-40" aria-labelledby="archive-title">
		<div class="pcl-flex-column pcl-gap-16">
			<p class="pcl-sub-title pcl-subtitle-on-light">
				<?php
				larkline_text(
					'homes.archive.subtitle',
					array(
						'label'   => __( 'Homes archive: label', 'larkline-estates' ),
						'default' => __( 'Homes for sale', 'larkline-estates' ),
					)
				);
				?>
			</p>
			<h1 id="archive-title" class="pcl-title-2 pcl-heading-on-light">
				<?php
				larkline_text(
					'homes.archive.title',
					array(
						'label'   => __( 'Homes archive: heading', 'larkline-estates' ),
						'default' => __( 'Every home we have on the market', 'larkline-estates' ),
					)
				);
				?>
			</h1>
			<?php
			larkline_richtext(
				'homes.archive.intro',
				array(
					'label'   => __( 'Homes archive: text', 'larkline-estates' ),
					'class'   => 'pcl-body-l pcl-body-on-light narrow',
					'default' => __( 'Each listing has one agent beside it, the person who knows that street best.', 'larkline-estates' ),
				)
			);
			?>
		</div>

		<?php if ( have_posts() ) : ?>
			<ul class="homes-grid pcl-gap-24">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<li class="reveal">
						<?php
						get_template_part(
							'template-parts/components/home-card',
							null,
							array( 'home_id' => get_the_ID() )
						);
						?>
					</li>
					<?php
				endwhile;
				?>
			</ul>
			<?php larkline_pagination(); ?>
		<?php else : ?>
			<p class="pcl-body-m pcl-body-on-light">
				<?php
				larkline_text(
					'homes.archive.empty',
					array(
						'label'   => __( 'Homes archive: nothing listed', 'larkline-estates' ),
						'default' => __( 'Nothing is on the market this minute. Call the office and we will tell you what is coming up.', 'larkline-estates' ),
					)
				);
				?>
			</p>
		<?php endif; ?>
	</section>
</main>
<?php
get_footer();
