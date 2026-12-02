<?php
/**
 * The fallback template. WordPress uses a more specific template for every
 * view this site has; this one only catches what is left.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

get_header( null, array( 'solid' => true ) );
?>
<main id="content">
	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-80 pcl-flex-column pcl-gap-40">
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
