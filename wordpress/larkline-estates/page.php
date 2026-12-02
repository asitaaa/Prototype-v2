<?php
/**
 * An ordinary page: the title and the text its editor wrote.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

get_header( null, array( 'solid' => true ) );

while ( have_posts() ) :
	the_post();
	$edit = larkline_edit_url( get_the_ID() );
	?>
	<main id="content">
		<article data-header="light" class="pcl-bg-light-1 pcl-boxed-s pcl-pad-tb-80 pcl-flex-column pcl-gap-32">
			<?php
			larkline_region_open( 'wordpress', $edit, 'title', __( 'Page title', 'larkline-estates' ) );
			the_title( '<h1 class="pcl-title-3 pcl-heading-on-light">', '</h1>' );
			larkline_region_close();
			?>

			<div class="entry-content pcl-body-m pcl-body-on-light">
				<?php
				larkline_region_open( 'wordpress', $edit, 'content', __( 'Page text', 'larkline-estates' ) );
				the_content();
				larkline_region_close();
				?>
			</div>
		</article>
	</main>
	<?php
endwhile;

get_footer();
