<?php
/**
 * One journal post.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

get_header( null, array( 'solid' => true ) );

while ( have_posts() ) :
	the_post();
	$edit = larkline_edit_url( get_the_ID() );
	$cats = get_the_category();
	?>
	<main id="content">
		<article class="pcl-bg-light-1" data-header="light">
			<header class="pcl-boxed-s pcl-pad-tb-64 pcl-flex-column pcl-gap-16">
				<?php
				larkline_breadcrumb(
					array(
						array(
							'label' => larkline_get_text( 'journal.labels.breadcrumb', __( 'Journal', 'larkline-estates' ) ),
							'url'   => get_permalink( get_option( 'page_for_posts' ) ),
						),
						array( 'label' => get_the_title() ),
					)
				);

				if ( $cats ) :
					?>
					<p class="pcl-sub-title pcl-subtitle-on-light"><?php echo esc_html( $cats[0]->name ); ?></p>
				<?php endif; ?>

				<?php
				larkline_region_open( 'wordpress', $edit, 'title', __( 'Post title', 'larkline-estates' ) );
				the_title( '<h1 class="pcl-title-3 pcl-heading-on-light">', '</h1>' );
				larkline_region_close();
				?>

				<p class="pcl-body-s pcl-detail-on-light">
					<?php echo esc_html( get_the_date() ); ?>
				</p>
			</header>

			<?php if ( has_post_thumbnail() ) : ?>
				<figure class="entry-figure pcl-boxed-s">
					<div class="photo-frame ratio-16-9 pcl-rounded-l">
						<?php
						larkline_region_open( 'wordpress', $edit, 'featured_image', __( 'Post image', 'larkline-estates' ) );
						the_post_thumbnail( 'larkline-wide' );
						larkline_region_close();
						?>
					</div>
				</figure>
			<?php endif; ?>

			<div class="entry-content pcl-boxed-s pcl-pad-tb-48 pcl-body-m pcl-body-on-light">
				<?php
				larkline_region_open( 'wordpress', $edit, 'content', __( 'Post text', 'larkline-estates' ) );
				the_content();
				larkline_region_close();

				wp_link_pages(
					array(
						'before' => '<nav class="pcl-flex-row pcl-gap-8 pcl-pad-tb-24">',
						'after'  => '</nav>',
					)
				);
				?>
			</div>
		</article>

		<?php
		$larkline_related = get_posts(
			array(
				'posts_per_page' => 3,
				'post__not_in'   => array( get_the_ID() ),
			)
		);

		if ( $larkline_related ) :
			?>
			<section data-header="light" class="pcl-bg-light-2 pcl-boxed-m pcl-pad-tb-80 pcl-flex-column pcl-gap-32" aria-labelledby="related-title">
				<h2 id="related-title" class="pcl-title-4 pcl-heading-on-light">
					<?php
					larkline_text(
						'journal.labels.related',
						array(
							'label'   => __( 'Journal: more posts heading', 'larkline-estates' ),
							'default' => __( 'More from the journal', 'larkline-estates' ),
						)
					);
					?>
				</h2>
				<ul class="post-grid pcl-gap-24">
					<?php
					foreach ( $larkline_related as $larkline_post ) {
						get_template_part( 'template-parts/components/post-card', null, array( 'post_id' => $larkline_post->ID ) );
					}
					?>
				</ul>
			</section>
		<?php endif; ?>
	</main>
	<?php
endwhile;

get_footer();
