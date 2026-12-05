<?php
/**
 * Search results.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

get_header( null, array( 'solid' => true ) );
?>
<main id="content">
	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-80 pcl-flex-column pcl-gap-40" aria-labelledby="search-title">
		<div class="pcl-flex-column pcl-gap-16">
			<p class="pcl-sub-title pcl-subtitle-on-light">
				<?php
				larkline_text(
					'search.page.subtitle',
					array(
						'label'   => __( 'Search page: label', 'larkline-estates' ),
						'default' => __( 'Search', 'larkline-estates' ),
					)
				);
				?>
			</p>
			<h1 id="search-title" class="pcl-title-3 pcl-heading-on-light">
				<?php
				printf(
					/* translators: %s: search term */
					esc_html( larkline_get_text( 'search.page.title', __( 'Results for “%s”', 'larkline-estates' ) ) ),
					esc_html( get_search_query() )
				);
				?>
			</h1>
			<?php get_search_form(); ?>
		</div>

		<?php if ( have_posts() ) : ?>
			<ul class="post-grid pcl-gap-24">
				<?php
				while ( have_posts() ) :
					the_post();

					if ( 'larkline_home' === get_post_type() ) {
						echo '<li>';
						get_template_part( 'template-parts/components/home-card', null, array( 'home_id' => get_the_ID() ) );
						echo '</li>';
						continue;
					}

					get_template_part( 'template-parts/components/post-card', null, array( 'post_id' => get_the_ID() ) );
				endwhile;
				?>
			</ul>
			<?php larkline_pagination(); ?>
		<?php else : ?>
			<div class="pcl-flex-column pcl-gap-32">
				<?php
				larkline_richtext(
					'search.page.empty',
					array(
						'label'   => __( 'Search page: nothing found', 'larkline-estates' ),
						'class'   => 'pcl-body-l pcl-body-on-light narrow',
						'default' => __( 'Nothing matched that. Try a street or a city, or call the office and ask us straight out.', 'larkline-estates' ),
					)
				);

				// A dead end helps nobody: offer the three places worth going.
				$larkline_ways_out = array();

				if ( larkline_has_homes() ) {
					$larkline_ways_out[] = array(
						'field'   => 'search.page.way_homes',
						'default' => __( 'Browse homes for sale', 'larkline-estates' ),
						'url'     => get_post_type_archive_link( 'larkline_home' ),
					);
				}

				$larkline_ways_out[] = array(
					'field'   => 'search.page.way_team',
					'default' => __( 'Find the agent for your area', 'larkline-estates' ),
					'url'     => home_url( '/#team' ),
				);

				$larkline_posts_page = (int) get_option( 'page_for_posts' );

				if ( $larkline_posts_page ) {
					$larkline_ways_out[] = array(
						'field'   => 'search.page.way_journal',
						'default' => __( 'Read the journal', 'larkline-estates' ),
						'url'     => (string) get_permalink( $larkline_posts_page ),
					);
				}
				?>
				<ul class="ways-out pcl-flex-row pcl-flex-wrap pcl-gap-16">
					<?php foreach ( $larkline_ways_out as $larkline_way ) : ?>
						<li>
							<a class="pcl-btn-outline" href="<?php echo esc_url( $larkline_way['url'] ); ?>">
								<?php
								larkline_text(
									$larkline_way['field'],
									array(
										'label'      => __( 'Search page: way out', 'larkline-estates' ),
										'default'    => $larkline_way['default'],
										'max_length' => 40,
									)
								);
								larkline_icon( 'arrow', 'icon-arrow' );
								?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>
	</section>
</main>
<?php
get_footer();
