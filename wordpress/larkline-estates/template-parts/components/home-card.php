<?php
/**
 * Home card.
 *
 * Every value here belongs to WordPress (the Homes post type and its fields),
 * so each one is rendered from its own source and marked as its own managed
 * region. The card and its layout belong to the theme.
 *
 * Pencilino prints a managed region as a <div>, so each region goes around the
 * element that holds the value, never inside a <p>, a heading or a <ul>.
 *
 * @param int  $args['home_id']    Home post ID.
 * @param bool $args['show_agent'] Show the agent strip at the foot.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

$args = wp_parse_args(
	$args,
	array(
		'home_id'    => 0,
		'show_agent' => true,
	)
);

$home_id = (int) $args['home_id'];

if ( ! $home_id ) {
	return;
}

$edit     = larkline_edit_url( $home_id );
$status   = larkline_home_status( $home_id );
$price    = larkline_home_price( $home_id );
$area     = larkline_service_areas( $home_id );
$crossing = larkline_meta( $home_id, 'cross_streets' );
$beds     = larkline_meta( $home_id, 'beds' );
$baths    = larkline_meta( $home_id, 'baths' );
$sqft     = larkline_meta( $home_id, 'sqft' );
$agent    = $args['show_agent'] ? larkline_home_agent( $home_id ) : null;
$place    = trim( $area . ( $area && $crossing ? ' · ' : '' ) . $crossing );
?>
<a class="home-card" href="<?php echo esc_url( get_permalink( $home_id ) ); ?>">

	<div class="photo-frame ratio-4-3">
		<?php
		larkline_region_open( 'wordpress', $edit, 'featured_image', __( 'Listing photo', 'larkline-estates' ) );
		echo get_the_post_thumbnail( $home_id, 'larkline-card', array( 'loading' => 'lazy' ) );
		larkline_region_close();

		larkline_region_open( 'wordpress', $edit, 'name:_larkline_status', __( 'Listing status', 'larkline-estates' ) );
		printf(
			'<span class="photo-badge %1$s">%2$s</span>',
			esc_attr( $status['badge'] ),
			esc_html( $status['label'] )
		);
		larkline_region_close();
		?>
	</div>

	<div class="home-card-body pcl-pad-24 pcl-flex-column pcl-gap-8">
		<?php if ( '' !== $price ) : ?>
			<?php larkline_region_open( 'wordpress', $edit, 'name:_larkline_price', __( 'Asking price', 'larkline-estates' ) ); ?>
			<p class="pcl-title-5 pcl-use-heading-font pcl-heading-on-light"><?php echo esc_html( $price ); ?></p>
			<?php larkline_region_close(); ?>
		<?php endif; ?>

		<?php larkline_region_open( 'wordpress', $edit, 'title', __( 'Listing name', 'larkline-estates' ) ); ?>
		<h3 class="pcl-title-6 pcl-heading-on-light"><?php echo esc_html( get_the_title( $home_id ) ); ?></h3>
		<?php larkline_region_close(); ?>

		<?php if ( '' !== $place ) : ?>
			<?php larkline_region_open( 'wordpress', $edit, 'name:_larkline_cross_streets', __( 'Location', 'larkline-estates' ) ); ?>
			<p class="pcl-body-s pcl-detail-on-light"><?php echo esc_html( $place ); ?></p>
			<?php larkline_region_close(); ?>
		<?php endif; ?>

		<?php if ( $beds || $baths || $sqft ) : ?>
			<?php larkline_region_open( 'wordpress', $edit, 'name:_larkline_beds,name:_larkline_baths,name:_larkline_sqft', __( 'Rooms and size', 'larkline-estates' ) ); ?>
			<ul class="meta-list pcl-flex-row pcl-flex-wrap pcl-body-s pcl-body-on-light">
				<?php
				if ( $beds ) {
					printf(
						'<li>%s</li>',
						esc_html( sprintf( /* translators: %s: number of bedrooms */ _n( '%s bed', '%s beds', (int) $beds, 'larkline-estates' ), number_format_i18n( (float) $beds ) ) )
					);
				}
				if ( $baths ) {
					printf(
						'<li>%s</li>',
						esc_html( sprintf( /* translators: %s: number of bathrooms */ _n( '%s bath', '%s baths', (int) $baths, 'larkline-estates' ), number_format_i18n( (float) $baths ) ) )
					);
				}
				if ( $sqft ) {
					printf(
						'<li>%s</li>',
						esc_html( sprintf( /* translators: %s: floor area */ __( '%s sq ft', 'larkline-estates' ), number_format_i18n( (float) $sqft ) ) )
					);
				}
				?>
			</ul>
			<?php larkline_region_close(); ?>
		<?php endif; ?>
	</div>

	<?php if ( $agent ) : ?>
		<div class="home-card-foot pcl-pad-lr-24 pcl-pad-tb-16 pcl-flex-row pcl-flex-align-center pcl-gap-12">
			<?php
			larkline_region_open( 'wordpress', larkline_edit_url( $agent->ID ), 'featured_image', __( 'Agent photo', 'larkline-estates' ) );
			echo get_the_post_thumbnail( $agent->ID, 'larkline-avatar', array( 'class' => 'avatar-s', 'loading' => 'lazy', 'alt' => '' ) );
			larkline_region_close();

			larkline_region_open( 'wordpress', larkline_edit_url( $agent->ID ), 'title', __( 'Agent name', 'larkline-estates' ) );
			printf( '<span class="pcl-body-s pcl-detail-on-light">%s</span>', esc_html( get_the_title( $agent ) ) );
			larkline_region_close();
			?>
		</div>
	<?php endif; ?>
</a>
