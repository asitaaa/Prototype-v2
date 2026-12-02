<?php
/**
 * The journal index.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

get_header( null, array( 'solid' => true ) );
?>
<main id="content">
	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-80 pcl-flex-column pcl-gap-40" aria-labelledby="journal-title">
		<div class="pcl-flex-column pcl-gap-16">
			<p class="pcl-sub-title pcl-subtitle-on-light">
				<?php
				larkline_text(
					'journal.index.subtitle',
					array(
						'label'   => __( 'Journal index: label', 'larkline-estates' ),
						'default' => __( 'Journal', 'larkline-estates' ),
					)
				);
				?>
			</p>
			<h1 id="journal-title" class="pcl-title-2 pcl-heading-on-light">
				<?php
				larkline_text(
					'journal.index.title',
					array(
						'label'   => __( 'Journal index: heading', 'larkline-estates' ),
						'default' => __( 'Notes from the streets we work', 'larkline-estates' ),
					)
				);
				?>
			</h1>
		</div>

		<?php if ( have_posts() ) : ?>
			<ul class="post-grid pcl-gap-24">
				<?php
				while ( have_posts() ) :
					the_post();
					get_template_part( 'template-parts/components/post-card', null, array( 'post_id' => get_the_ID() ) );
				endwhile;
				?>
			</ul>
			<?php larkline_pagination(); ?>
		<?php else : ?>
			<p class="pcl-body-m pcl-body-on-light">
				<?php
				larkline_text(
					'journal.index.empty',
					array(
						'label'   => __( 'Journal index: nothing published', 'larkline-estates' ),
						'default' => __( 'Nothing here yet. The first notes from our streets are on the way.', 'larkline-estates' ),
					)
				);
				?>
			</p>
		<?php endif; ?>
	</section>
</main>
<?php
get_footer();
