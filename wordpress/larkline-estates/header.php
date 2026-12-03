<?php
/**
 * The head, the site header and the navigation. Every template loads this one
 * file; no template carries its own copy.
 *
 * Accepts $args['solid'] = true for pages whose header sits on a light page
 * instead of over a photo.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

$larkline_solid = ! empty( $args['solid'] );
$larkline_bar   = $larkline_solid ? 'site-header-solid' : 'site-header';
$larkline_theme = $larkline_solid ? 'light' : 'dark';
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="skip-link pcl-btn-solid" href="#content"><?php esc_html_e( 'Skip to content', 'larkline-estates' ); ?></a>

<?php get_template_part( 'template-parts/components/account-strip' ); ?>

<?php get_template_part( 'template-parts/icons' ); ?>

<header class="<?php echo esc_attr( $larkline_bar ); ?> site-bar pcl-boxed-l pcl-pad-tb-16 pcl-flex-row pcl-flex-align-center pcl-flex-justify-between pcl-gap-24"
	data-site-bar data-theme="<?php echo esc_attr( $larkline_theme ); ?>" data-at-top="<?php echo $larkline_solid ? 'false' : 'true'; ?>">

	<a class="logo-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: site name */ __( '%s, home', 'larkline-estates' ), get_bloginfo( 'name' ) ) ); ?>">
		<?php
		larkline_image(
			'global.header.logo_light',
			array(
				'label'           => __( 'Logo for dark backgrounds', 'larkline-estates' ),
				'default'         => 33,
				'class'           => 'logo-img logo-for-dark',
				'aspect_ratio'    => '1707/305',
				'object_fit'      => 'contain',
				'object_position' => '0% 50%',
				'fetchpriority'   => 'high',
			)
		);

		larkline_image(
			'global.header.logo_dark',
			array(
				'label'           => __( 'Logo for light backgrounds', 'larkline-estates' ),
				'default'         => 32,
				'class'           => 'logo-img logo-for-light',
				'aspect_ratio'    => '1707/305',
				'object_fit'      => 'contain',
				'object_position' => '0% 50%',
			)
		);
		?>
	</a>

	<input class="nav-toggle" type="checkbox" id="nav-toggle">
	<label class="nav-toggle-label" for="nav-toggle">
		<span class="nav-bars" aria-hidden="true"></span>
		<span class="visually-hidden"><?php esc_html_e( 'Open menu', 'larkline-estates' ); ?></span>
	</label>

	<nav class="nav-panel" aria-label="<?php esc_attr_e( 'Main', 'larkline-estates' ); ?>">
		<label class="nav-close" for="nav-toggle">
			<?php larkline_icon( 'close' ); ?>
			<span class="visually-hidden"><?php esc_html_e( 'Close menu', 'larkline-estates' ); ?></span>
		</label>

		<?php
		larkline_region_open(
			'wordpress',
			admin_url( 'nav-menus.php' ),
			'name:menu-name',
			__( 'Editable in WordPress Menus', 'larkline-estates' )
		);

		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'nav-list',
				'fallback_cb'    => false,
				'depth'          => 1,
			)
		);

		larkline_region_close();

		larkline_button(
			'global.header.cta',
			array(
				'label'   => __( 'Header button', 'larkline-estates' ),
				'class'   => 'pcl-btn-solid',
				'default' => array(
					'text' => __( 'Free valuation', 'larkline-estates' ),
					'url'  => home_url( '/#valuation' ),
				),
			)
		);
		?>
	</nav>
</header>
