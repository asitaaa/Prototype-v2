<?php
/**
 * Category, tag, author and date archives.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

get_header( null, array( 'solid' => true ) );
?>
<main id="content">
	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-80 pcl-flex-column pcl-gap-40" aria-labelledby="archive-title">
		<div class="pcl-flex-column pcl-gap-16">
			<p class="pcl-sub-title pcl-subtitle-on-light">
				<?php
				larkline_text(
					'journal.archive.subtitle',
					array(
						'label'   => __( 'Archive: label', 'larkline-estates' ),
						'default' => __( 'Journal', 'larkline-estates' ),
					)
				);
				?>
			</p>
			<h1 id="archive-title" class="pcl-title-3 pcl-heading-on-light"><?php the_archive_title(); ?></h1>
			<?php the_archive_description( '<div class="pcl-body-m pcl-body-on-light narrow">', '</div>' ); ?>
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
		<?php endif; ?>
	</section>
</main>
<?php
get_footer();
