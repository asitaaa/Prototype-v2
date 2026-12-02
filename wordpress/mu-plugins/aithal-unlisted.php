<?php
/**
 * Plugin Name: Aithal Unlisted Pages
 * Description: Keeps chosen pages out of the sitemap and out of search engines, and stops anonymous visitors from bulk-listing content through the REST API.
 * Version:     1.0.0
 * Author:      Asit Aithal
 *
 * This buys obscurity, not access control. Every page here stays fully readable
 * to anyone who holds its URL, and URLs leak through referrer headers, browser
 * sync, chat-app link previews and CDN logs. If a page would do harm in a
 * stranger's hands, it needs real authentication instead of this file.
 *
 * Drop in wp-content/mu-plugins/. Must-use plugins load on their own and cannot
 * be switched off from the admin, which is the point: nothing here can be
 * deactivated by accident.
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

/**
 * The pages to keep unlisted, by slug.
 *
 * Slugs, not IDs, so the list stays readable and survives a reimport. Filter
 * `aithal_unlisted_slugs` to change it without editing this file.
 *
 * @return string[]
 */
function aithal_unlisted_slugs() {
	$slugs = array(
		'dashboard',
		'test',
		'testmenu',
		'vote',
		'vote-1',
		'exit',
		'tv',
		'mac',
		'framework',
		'q',
		'divi',
		'scrivener',
		'home-2',
	);

	return (array) apply_filters( 'aithal_unlisted_slugs', $slugs );
}

/**
 * The same pages as post IDs.
 *
 * Only ever called inside the sitemap request, so the lookups cost nothing on a
 * normal page view. Resolved once per request.
 *
 * @return int[]
 */
function aithal_unlisted_ids() {
	static $ids = null;

	if ( null !== $ids ) {
		return $ids;
	}

	$ids = array();

	foreach ( aithal_unlisted_slugs() as $slug ) {
		$page = get_page_by_path( $slug, OBJECT, 'page' );

		if ( $page ) {
			$ids[] = (int) $page->ID;
		}
	}

	return $ids;
}

/* -------------------------------------------------------------------------
 * 1. Out of the sitemap
 * ---------------------------------------------------------------------- */

/**
 * Drop the unlisted pages from wp-sitemap-posts-page-1.xml.
 *
 * This is the listing that gave the whole set away: it enumerated all fourteen
 * pages whether or not anything linked to them.
 */
add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args, $post_type ) {
		if ( 'page' !== $post_type ) {
			return $args;
		}

		$ids = aithal_unlisted_ids();

		if ( $ids ) {
			$args['post__not_in'] = array_merge(
				isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(),
				$ids
			);
		}

		return $args;
	},
	10,
	2
);

/**
 * Drop the users sitemap entirely.
 *
 * wp-sitemap-users-1.xml hands out author accounts, which is a login-guessing
 * head start and of no use to a search engine here.
 */
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);

/* -------------------------------------------------------------------------
 * 2. Out of search engines
 * ---------------------------------------------------------------------- */

/**
 * Tell crawlers not to index an unlisted page, in the markup and in the headers.
 *
 * Needed as well as the sitemap change: a sitemap omission only means a page is
 * not advertised, and a single leaked link is enough to get it indexed anyway.
 */
add_filter(
	'wp_robots',
	function ( $robots ) {
		if ( aithal_is_unlisted_request() ) {
			return wp_robots_no_robots( $robots );
		}

		return $robots;
	}
);

add_action(
	'template_redirect',
	function () {
		if ( aithal_is_unlisted_request() ) {
			header( 'X-Robots-Tag: noindex, nofollow', true );
		}
	}
);

/**
 * Whether the page being rendered is one of the unlisted ones.
 *
 * Compares the queried post's slug, so this costs no extra query.
 *
 * @return bool
 */
function aithal_is_unlisted_request() {
	if ( ! is_page() ) {
		return false;
	}

	$post = get_queried_object();

	if ( ! $post instanceof WP_Post ) {
		return false;
	}

	return in_array( $post->post_name, aithal_unlisted_slugs(), true );
}

/* -------------------------------------------------------------------------
 * 3. No anonymous bulk listing through the REST API
 * ---------------------------------------------------------------------- */

/**
 * Require a logged-in user for the wp/v2 content routes.
 *
 * /wp-json/wp/v2/pages?per_page=100 returned all fourteen pages with their full
 * rendered HTML in one response, which is a worse leak than the sitemap: not
 * just the list of URLs but the content behind them. Single-item routes are
 * gated too, because page IDs are small integers and walking them is trivial.
 *
 * Deny-by-default across the namespace rather than a list of known routes, so a
 * plugin registering its own post type later does not quietly reopen the hole.
 *
 * Runs on rest_pre_dispatch rather than at the web-server level on purpose:
 * this also covers the /?rest_route=/wp/v2/pages query form, which a rule
 * matching only /wp-json/ URLs would sail straight past.
 */
add_filter(
	'rest_pre_dispatch',
	function ( $result, $server, $request ) {
		if ( ! is_null( $result ) || is_user_logged_in() ) {
			return $result;
		}

		$route = $request->get_route();

		// Namespaces left open to anonymous callers. oembed has to stay open or
		// other sites cannot embed from here, and WordPress uses it itself for
		// embed previews. Form and newsletter plugins register their own
		// namespaces, which this never touches.
		$open = (array) apply_filters(
			'aithal_rest_open_routes',
			array(
				'#^/?$#',             // The /wp-json/ discovery index.
				'#^/oembed/#',
				'#^/wp/v2/types#',    // Harmless, and some editors probe it.
			)
		);

		foreach ( $open as $pattern ) {
			if ( preg_match( $pattern, $route ) ) {
				return $result;
			}
		}

		if ( 0 !== strpos( $route, '/wp/v2/' ) ) {
			return $result;
		}

		return new WP_Error(
			'rest_not_logged_in',
			'This endpoint is only available to signed-in users.',
			array( 'status' => 401 )
		);
	},
	10,
	3
);

/* -------------------------------------------------------------------------
 * 4. Stop robots.txt advertising the renamed login path
 * ---------------------------------------------------------------------- */

/**
 * Strip the hidden-login Disallow line that WP Defender writes into robots.txt.
 *
 * Publishing the renamed login URL in a file built for crawlers to read undoes
 * the rename: /6bd8ca9b32b56cb9 was sitting there in plain text. Runs late so
 * it sees Defender's output, and matches the marked block rather than a
 * hardcoded slug, so rotating the login path needs no change here.
 */
add_filter(
	'robots_txt',
	function ( $output ) {
		return preg_replace(
			'/^\s*#\s*WP Defender - Begin.*?#\s*WP Defender - End\s*$/ms',
			'',
			$output
		);
	},
	99
);
