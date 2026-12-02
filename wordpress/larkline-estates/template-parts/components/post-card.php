<?php
/**
 * Journal post card, used on the blog index, the archives and the search page.
 *
 * The post is a WordPress record, so title, image and excerpt are marked as
 * their own managed regions, each around its element.
 *
 * @param int $args['post_id'] Post ID.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

$args    = wp_parse_args( $args, array( 'post_id' => 0 ) );
$post_id = (int) $args['post_id'];

if ( ! $post_id ) {
	return;
}

$edit     = larkline_edit_url( $post_id );
$category = get_the_category( $post_id );
?>
<li>
	<a class="post-card" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
		<?php if ( has_post_thumbnail( $post_id ) ) : ?>
			<div class="photo-frame ratio-16-9">
				<?php
				larkline_region_open( 'wordpress', $edit, 'featured_image', __( 'Post image', 'larkline-estates' ) );
				echo get_the_post_thumbnail( $post_id, 'larkline-card', array( 'loading' => 'lazy' ) );
				larkline_region_close();
				?>
			</div>
		<?php endif; ?>

		<div class="post-card-body pcl-pad-24 pcl-flex-column pcl-gap-8">
			<?php if ( $category ) : ?>
				<span class="pcl-sub-title pcl-subtitle-on-light"><?php echo esc_html( $category[0]->name ); ?></span>
			<?php endif; ?>

			<?php larkline_region_open( 'wordpress', $edit, 'title', __( 'Post title', 'larkline-estates' ) ); ?>
			<h3 class="pcl-title-6 pcl-heading-on-light"><?php echo esc_html( get_the_title( $post_id ) ); ?></h3>
			<?php
			larkline_region_close();

			larkline_region_open( 'wordpress', $edit, 'excerpt', __( 'Post summary', 'larkline-estates' ) );
			printf( '<p class="pcl-body-s pcl-body-on-light">%s</p>', esc_html( wp_trim_words( get_the_excerpt( $post_id ), 24 ) ) );
			larkline_region_close();
			?>

			<ul class="post-meta-list pcl-flex-row pcl-flex-wrap pcl-body-s pcl-detail-on-light">
				<li><?php echo esc_html( get_the_date( '', $post_id ) ); ?></li>
			</ul>
		</div>
	</a>
</li>
