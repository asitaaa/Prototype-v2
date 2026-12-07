<?php
/**
 * Admin menu icon colours.
 *
 * Gives each item in the wp-admin left menu its own icon colour. The menu holds
 * three kinds of icon and each is coloured differently:
 *
 *  1. Items Adminino maps to a Lucide icon are drawn as a CSS mask on
 *     div.wp-menu-image:before filled with currentColor, so the colour is a
 *     `background` value. This covers the core WordPress items and anything
 *     given a Lucide icon under Adminino > Left menu icons, which is how Homes,
 *     Agents and Valuation requests are set up.
 *  2. Items still on a Dashicon are an icon font, so the colour is a `color`
 *     value. Setting `background` on one of these paints a solid block where
 *     the icon should be, which is the trap this branch exists to avoid.
 *  3. Plugin pages with their own SVG (Novamira, Pencilino, Adminino,
 *     FluentSnippets, Speed Optimizer) are a background-image on the div or an
 *     <img> child. Those get turned into a mask here so they can take a colour
 *     too. A bitmap icon is left alone, because it cannot be recoloured.
 *
 * Adminino prints its own icon CSS on admin_head at priority 20, hence 99 here.
 *
 * Mirrors 8-admin-menu-icon-colours.php in FluentSnippets on the live site.
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

add_action( 'admin_head', function () {
	global $menu;

	$colors = [
		'menu-dashboard'                 => '#4f8ef7',
		'toplevel_page_novamira-connect' => '#9b6cf2',
		'menu-posts'                     => '#e8795a',
		'menu-media'                     => '#e8795a',
		'menu-pages'                     => '#e8795a',
		'menu-posts-larkline_home'       => '#2fa36b',
		'menu-posts-larkline_agent'      => '#2fa36b',
		'menu-posts-larkline_lead'       => '#2fa36b',
		'menu-comments'                  => '#8a8f98',
		'toplevel_page_pencilino'        => '#f2b705',
		'menu-appearance'                => '#8a8f98',
		'menu-plugins'                   => '#8a8f98',
		'menu-users'                     => '#8a8f98',
		'menu-tools'                     => '#8a8f98',
		'menu-settings'                  => '#8a8f98',
		'toplevel_page_mk-admin-menu'    => '#8a8f98',
		'toplevel_page_fluent-snippets'  => '#d14b4b',
		'toplevel_page_sg-cachepress'    => '#d14b4b',
	];

	$css = '';

	foreach ( (array) $menu as $item ) {
		if ( empty( $item[5] ) ) {
			continue;
		}

		$id = preg_replace( '|[^a-zA-Z0-9_:.]|', '-', $item[5] );
		if ( ! isset( $colors[ $id ] ) ) {
			continue;
		}

		$color = $colors[ $id ];
		$icon  = isset( $item[6] ) ? (string) $item[6] : '';
		$sel   = '#adminmenu li[id="' . esc_attr( $id ) . '"] div.wp-menu-image';

		// 1. Adminino already masks this one: only the fill colour is needed.
		if ( class_exists( 'MK_AME_Look' ) && ! empty( $item[2] ) && MK_AME_Look::pick( $item[2] ) !== '' ) {
			$css .= $sel . ':before{background:' . esc_attr( $color ) . '!important}';
			continue;
		}

		// 2. A Dashicon is an icon font, so it takes a text colour.
		if ( 0 === strpos( $icon, 'dashicons-' ) || '' === $icon || 'none' === $icon || 'div' === $icon ) {
			$css .= $sel . ',' . $sel . ':before{color:' . esc_attr( $color ) . '!important;background:none!important}';
			continue;
		}

		// 3. The item's own SVG, as a data URI or a file. Redraw it as a mask.
		$is_svg = 0 === strpos( $icon, 'data:image/svg+xml' )
			|| ( preg_match( '#^https?://#', $icon ) && 'svg' === strtolower( (string) pathinfo( (string) wp_parse_url( $icon, PHP_URL_PATH ), PATHINFO_EXTENSION ) ) );

		if ( ! $is_svg ) {
			continue; // A bitmap icon cannot be recoloured; leave it alone.
		}

		$mask = 'url("' . $icon . '") center/contain no-repeat';

		$css .= $sel . '{background-image:none!important}'
			. $sel . ' img{display:none!important}'
			. $sel . ':before{content:""!important;display:block!important;box-sizing:border-box;'
			. 'width:20px!important;height:20px!important;margin:7px auto 0!important;padding:0!important;'
			. 'background:' . esc_attr( $color ) . '!important;'
			. '-webkit-mask:' . $mask . ';mask:' . $mask . '}';
	}

	if ( '' !== $css ) {
		echo '<style id="larkline-menu-icon-colors">' . $css . '</style>';
	}
}, 99 );
