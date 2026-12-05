<?php
/**
 * Theme supports, menus, assets and body classes.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

/**
 * Theme supports, image sizes and menu locations.
 */
function larkline_setup() {
	load_theme_textdomain( 'larkline-estates', LARKLINE_DIR . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_theme_support(
		'html5',
		array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
	);

	add_editor_style( 'assets/css/editor.css' );

	// Frames the design uses. The frame decides the crop, never the uploaded file.
	add_image_size( 'larkline-wide', 2000, 1125, true );      // 16:9 heroes and street panels.
	add_image_size( 'larkline-card', 900, 675, true );        // 4:3 home cards.
	add_image_size( 'larkline-gallery', 1000, 750, true );    // 4:3 property gallery.
	add_image_size( 'larkline-portrait', 600, 750, true );    // 4:5 agent portraits.
	add_image_size( 'larkline-avatar', 160, 160, true );      // 1:1 round avatars.
	add_image_size( 'larkline-landscape', 1400, 933, true );  // 3:2 about photo.

	register_nav_menus(
		array(
			'primary' => __( 'Primary navigation', 'larkline-estates' ),
			'footer'  => __( 'Footer navigation', 'larkline-estates' ),
		)
	);
}
add_action( 'after_setup_theme', 'larkline_setup' );

/**
 * The title separator. WordPress uses an en dash; the prototype's titles and
 * the rest of the site's typography use a middle dot.
 *
 * @return string
 */
function larkline_title_separator() {
	return "\u{00b7}";
}
add_filter( 'document_title_separator', 'larkline_title_separator' );

/**
 * Stylesheet and scripts. Everything through wp_enqueue_*, nothing hand-written
 * into header.php.
 */
function larkline_assets() {
	wp_enqueue_style(
		'larkline-theme',
		LARKLINE_URI . '/assets/css/theme.css',
		array(),
		LARKLINE_VERSION
	);

	wp_enqueue_script(
		'larkline-site',
		LARKLINE_URI . '/assets/js/site.js',
		array(),
		LARKLINE_VERSION,
		array( 'strategy' => 'defer', 'in_footer' => true )
	);

	if ( larkline_on_dashboard_page() && ! larkline_on_password_page() ) {
		if ( current_user_can( 'upload_files' ) ) {
			wp_enqueue_media();
		}

		wp_enqueue_script(
			'larkline-property-editor',
			LARKLINE_URI . '/assets/js/property-editor.js',
			array(),
			LARKLINE_VERSION,
			array( 'strategy' => 'defer', 'in_footer' => true )
		);

		wp_localize_script(
			'larkline-property-editor',
			'larklineEditor',
			array(
				'chooseTitle'  => __( 'Choose a room photo', 'larkline-estates' ),
				'chooseButton' => __( 'Use photo', 'larkline-estates' ),
			)
		);
	}

	if ( larkline_on_password_page() ) {
		// WordPress's own meter, so an agent sees the same judgement the
		// admin screens give. It brings zxcvbn with it, which is a large
		// file, so it loads on this one page and nowhere else.
		wp_enqueue_script( 'password-strength-meter' );

		wp_enqueue_script(
			'larkline-password-screen',
			LARKLINE_URI . '/assets/js/password-screen.js',
			array( 'password-strength-meter' ),
			LARKLINE_VERSION,
			array( 'strategy' => 'defer', 'in_footer' => true )
		);

		$larkline_user = wp_get_current_user();

		wp_localize_script(
			'larkline-password-screen',
			'larklinePassword',
			array(
				// Scored against, so "larkline" or the agent's own name never
				// counts as strong.
				'blacklist' => array_values(
					array_unique(
						array_filter(
								array(
								'larkline',
								'larkline estates',
								get_bloginfo( 'name' ),
								$larkline_user->user_login,
								$larkline_user->display_name,
							)
						)
					)
				),
				'words'     => larkline_password_words(),
			)
		);
	}

	if ( larkline_has_valuation_form() ) {
		wp_enqueue_script(
			'larkline-valuation-form',
			LARKLINE_URI . '/assets/js/valuation-form.js',
			array(),
			LARKLINE_VERSION,
			array( 'strategy' => 'defer', 'in_footer' => true )
		);

		wp_localize_script(
			'larkline-valuation-form',
			'larklineForm',
			array(
				'tokenUrl'  => esc_url_raw( rest_url( 'larkline/v1/form-token' ) ),
				'submitUrl' => esc_url_raw( rest_url( 'larkline/v1/valuation' ) ),
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'larkline_assets' );

/**
 * Preload the two font files the first screen needs, so text does not swap late.
 */
function larkline_preload_fonts() {
	$fonts = array( 'newsreader-latin.woff2', 'dm-sans-latin.woff2' );

	foreach ( $fonts as $font ) {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( LARKLINE_URI . '/assets/fonts/' . $font )
		);
	}
}
add_action( 'wp_head', 'larkline_preload_fonts', 1 );

/**
 * Page-type body classes, set here instead of in each template.
 *
 * @param array $classes Body classes.
 * @return array
 */
function larkline_body_class( $classes ) {
	if ( is_front_page() ) {
		$classes[] = 'is-home';
	}

	// The property page keeps the agent one tap away on mobile.
	if ( is_singular( 'larkline_home' ) ) {
		$classes[] = 'has-contact-bar';
	}

	// The signed-in strip sits above the header, so the page makes room.
	if ( is_user_logged_in() ) {
		$classes[] = 'has-account-strip';
	}

	return $classes;
}
add_filter( 'body_class', 'larkline_body_class' );

/**
 * Pages whose layout lives in a template, not in post_content.
 *
 * @param int $post_id Page ID.
 * @return bool
 */
function larkline_is_template_managed_page( $post_id ) {
	$post_id = (int) $post_id;

	if ( $post_id && $post_id === (int) get_option( 'page_on_front' ) ) {
		return true;
	}

	return 'page-brand-guide.php' === get_page_template_slug( $post_id );
}

/**
 * The homepage and the brand guide are drawn by their templates, so the block
 * editor has nothing to edit there. Hide it rather than invite a second
 * layout into post_content. Every other page keeps its editor.
 */
function larkline_hide_managed_editor() {
	$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	if ( $post_id && larkline_is_template_managed_page( $post_id ) ) {
		remove_post_type_support( 'page', 'editor' );
	}
}
add_action( 'admin_init', 'larkline_hide_managed_editor' );

/**
 * Keep the block editor off the template-managed pages.
 *
 * @param bool    $open Whether the editor is shown.
 * @param WP_Post $post Current post.
 * @return bool
 */
function larkline_use_block_editor( $open, $post ) {
	if ( ! $post instanceof WP_Post || 'page' !== $post->post_type ) {
		return $open;
	}

	return larkline_is_template_managed_page( $post->ID ) ? false : $open;
}
add_filter( 'use_block_editor_for_post', 'larkline_use_block_editor', 10, 2 );

/**
 * Menu links get the theme's own class, so the design system styles them and
 * WordPress keeps owning the labels and URLs.
 *
 * @param array    $attr Link attributes.
 * @param WP_Post  $item Menu item.
 * @param stdClass $args Menu arguments.
 * @return array
 */
function larkline_nav_link_class( $attr, $item, $args ) {
	$classes = array(
		'primary' => 'nav-link',
		'footer'  => 'pcl-text-link pcl-link-on-dark',
	);

	$location = isset( $args->theme_location ) ? $args->theme_location : '';

	if ( isset( $classes[ $location ] ) ) {
		$attr['class'] = trim( ( isset( $attr['class'] ) ? $attr['class'] . ' ' : '' ) . $classes[ $location ] );
	}

	return $attr;
}
add_filter( 'nav_menu_link_attributes', 'larkline_nav_link_class', 10, 3 );
