<?php
/**
 * Template helpers shared by templates and components.
 *
 * Nothing here registers content. The Homes and Agents post types and their
 * fields are registered by FluentSnippets, so every reader below checks that
 * the snippet is active before it uses what the snippet adds.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is the Homes collection available? (Registered by the "Larkline homes"
 * snippet; the theme must keep working when that snippet is switched off.)
 *
 * @return bool
 */
function larkline_has_homes() {
	return post_type_exists( 'larkline_home' );
}

/**
 * Is the Agents collection available?
 *
 * @return bool
 */
function larkline_has_agents() {
	return post_type_exists( 'larkline_agent' );
}

/**
 * Does this view show the valuation form?
 *
 * @return bool
 */
function larkline_has_valuation_form() {
	return is_front_page();
}

/**
 * Is this one of the two logged-in dashboard pages?
 *
 * The editor script and the Media Library are loaded there and nowhere else.
 *
 * @return bool
 */
function larkline_on_dashboard_page() {
	if ( ! is_user_logged_in() || ! function_exists( 'larkline_dashboard_slugs' ) ) {
		return false;
	}

	return is_page( array_values( larkline_dashboard_slugs() ) );
}

/**
 * Is this the screen where an agent sets a password?
 *
 * @return bool
 */
function larkline_on_password_page() {
	if ( ! is_user_logged_in() || ! function_exists( 'larkline_dashboard_slugs' ) ) {
		return false;
	}

	$slugs = larkline_dashboard_slugs();

	return isset( $slugs['password'] ) && is_page( $slugs['password'] );
}

/**
 * The words the password screen builds its suggestions from.
 *
 * Plain, concrete and easy to retype, because a suggestion nobody can type is
 * a suggestion nobody uses. Four of these and two digits is far harder to
 * guess than the short tangle most people pick, and far easier to remember.
 *
 * @return array
 */
function larkline_password_words() {
	$words = 'acorn amber anchor apple arbor arrow aspen autumn awning bakery balcony bamboo barley basket beacon beech bellows birch bishop blanket blossom bramble brick bridge bronze brook bucket bugle cabin cactus candle canvas canyon cedar cellar chalk cherry chimney cinder cistern clover cobble compass copper coral cottage cradle crayon creek crocus crown cypress daisy dahlia damson dawn delta dock donkey dovecote dune eagle east ember fallow fennel fern ferry fiddle finch flint forest fountain foxglove garden garland gable gravel grove hammock harbor hazel heather hedge hickory hollow honey hornbeam ivy jasmine juniper kestrel kettle lagoon lantern larch lattice laurel ledger lilac linden lintel lobby locust lupine magnolia mallow mantel maple marble marigold meadow mellow mesa mill mimosa mint mortar mulberry myrtle nectar nettle nutmeg oak olive orchard osprey otter paddock pantry parsley pasture pebble pecan pelican pepper pewter pigeon pillar pine plover plum porch poplar poppy prairie quail quarry quince rafter rampart raven reed ridge rosemary rowan rudder rushes saffron sage sandbar sapling savanna sawmill sedge sequoia shale shingle shutter silo sorrel spruce stable starling stepping stirrup stonecrop sumac summit sundial sycamore tamarind teak terrace thistle thrush timber trellis tulip tundra turret valley vane verbena vineyard walnut warbler weather wheat willow window wisteria yarrow yonder';

	return array_values( array_unique( explode( ' ', $words ) ) );
}

/**
 * Print one icon from the sprite in the footer.
 *
 * Interface icons are structural design assets, so they stay in the theme.
 *
 * @param string $name  Symbol name without the i- prefix.
 * @param string $class Extra class names.
 */
function larkline_icon( $name, $class = '' ) {
	printf(
		'<svg class="icon%1$s" aria-hidden="true"><use href="#i-%2$s"></use></svg>',
		$class ? ' ' . esc_attr( $class ) : '',
		esc_attr( $name )
	);
}

/**
 * Read a meta value for a home or agent.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Meta key without the leading underscore namespace.
 * @param mixed  $default Fallback.
 * @return mixed
 */
function larkline_meta( $post_id, $key, $default = '' ) {
	$value = get_post_meta( $post_id, '_larkline_' . $key, true );

	return ( '' === $value || null === $value ) ? $default : $value;
}

/**
 * The agent linked to a home.
 *
 * @param int $home_id Home post ID.
 * @return WP_Post|null
 */
function larkline_home_agent( $home_id ) {
	if ( ! larkline_has_agents() ) {
		return null;
	}

	$agent_id = (int) larkline_meta( $home_id, 'agent_id', 0 );

	if ( ! $agent_id ) {
		return null;
	}

	$agent = get_post( $agent_id );

	return ( $agent && 'larkline_agent' === $agent->post_type && 'publish' === $agent->post_status ) ? $agent : null;
}

/**
 * The properties this agent is the listing agent for.
 *
 * The relation is stored once, on the property. The Homes snippet owns the
 * reverse read, so the theme asks it and stays quiet when that snippet is
 * switched off.
 *
 * @param int   $agent_id Agent post ID.
 * @param array $args     limit, exclude.
 * @return WP_Post[]
 */
function larkline_agent_listings( $agent_id, $args = array() ) {
	if ( ! function_exists( 'larkline_agent_homes' ) ) {
		return array();
	}

	return larkline_agent_homes( $agent_id, $args );
}

/**
 * The listing status of a home, as a label and the badge class that goes with it.
 *
 * @param int $home_id Home post ID.
 * @return array{label:string,badge:string,key:string}
 */
function larkline_home_status( $home_id ) {
	$key = (string) larkline_meta( $home_id, 'status', 'for-sale' );

	$map = array(
		'for-sale'       => array(
			'label' => __( 'For sale', 'larkline-estates' ),
			'badge' => 'pcl-badge-2',
		),
		'under-contract' => array(
			'label' => __( 'Under contract', 'larkline-estates' ),
			'badge' => 'pcl-badge-3',
		),
		'sold'           => array(
			'label' => __( 'Sold', 'larkline-estates' ),
			'badge' => 'pcl-badge-4',
		),
	);

	$status        = isset( $map[ $key ] ) ? $map[ $key ] : $map['for-sale'];
	$status['key'] = isset( $map[ $key ] ) ? $key : 'for-sale';

	return $status;
}

/**
 * A home's price, formatted for display. Empty when no price is set.
 *
 * @param int $home_id Home post ID.
 * @return string
 */
function larkline_home_price( $home_id ) {
	$price = larkline_meta( $home_id, 'price', '' );

	if ( '' === $price ) {
		return '';
	}

	return '$' . number_format_i18n( (float) $price );
}

/**
 * The cities a home or agent covers, from the service area taxonomy.
 *
 * With no conjunction the names are joined by $sep alone, which suits a bare
 * list like "Cypress, La Palma, Buena Park". Pass a conjunction and the last
 * two are joined by it instead, the way the office says them out loud:
 * "Cypress, La Palma & Buena Park".
 *
 * @param int    $post_id Post ID.
 * @param string $sep     Separator between names.
 * @param string $last    Word or symbol joining the last two names, or ''.
 * @return string
 */
function larkline_service_areas( $post_id, $sep = ', ', $last = '' ) {
	if ( ! taxonomy_exists( 'larkline_area' ) ) {
		return '';
	}

	$terms = get_the_terms( $post_id, 'larkline_area' );

	if ( ! $terms || is_wp_error( $terms ) ) {
		return '';
	}

	// Keep the order the cities were set up in, not alphabetical, so an
	// agent's three cities read the way the office says them.
	usort(
		$terms,
		function ( $a, $b ) {
			return $a->term_id <=> $b->term_id;
		}
	);

	$names = wp_list_pluck( $terms, 'name' );

	if ( '' === $last || count( $names ) < 2 ) {
		return implode( $sep, $names );
	}

	// Two names take the conjunction on its own; three or more keep the
	// separator up to the last pair.
	$tail = array_pop( $names );

	return implode( $sep, $names ) . ' ' . $last . ' ' . $tail;
}

/**
 * Link to the screen where a post is edited, for a managed region.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function larkline_edit_url( $post_id ) {
	$url = get_edit_post_link( $post_id, 'raw' );

	return $url ? $url : admin_url( 'edit.php' );
}

/**
 * Numbered pagination in the design system.
 */
function larkline_pagination() {
	$links = paginate_links(
		array(
			'type'      => 'array',
			'mid_size'  => 1,
			'prev_text' => __( 'Previous', 'larkline-estates' ),
			'next_text' => __( 'Next', 'larkline-estates' ),
		)
	);

	if ( ! $links ) {
		return;
	}

	echo '<nav class="pcl-flex-row pcl-flex-justify-center" aria-label="' . esc_attr__( 'Pages', 'larkline-estates' ) . '">';
	echo '<ul class="pagination pcl-flex-row pcl-flex-wrap pcl-flex-align-center pcl-gap-8">';

	foreach ( $links as $link ) {
		$link = str_replace( 'page-numbers', 'page-number', $link );
		$link = str_replace( 'class="page-number current"', 'class="page-number" aria-current="page"', $link );
		echo '<li>' . wp_kses_post( $link ) . '</li>';
	}

	echo '</ul></nav>';
}

/**
 * The visible breadcrumb on a property page. The theme owns this; an SEO
 * plugin prints the structured data for it.
 *
 * @param array $crumbs List of [label, url]; the last one has no url.
 */
function larkline_breadcrumb( $crumbs ) {
	if ( ! $crumbs ) {
		return;
	}

	echo '<ol class="breadcrumb pcl-flex-row pcl-flex-wrap pcl-gap-8 pcl-body-s pcl-detail-on-light" aria-label="' . esc_attr__( 'Breadcrumb', 'larkline-estates' ) . '">';

	foreach ( $crumbs as $crumb ) {
		if ( ! empty( $crumb['url'] ) ) {
			printf(
				'<li><a href="%s">%s</a></li>',
				esc_url( $crumb['url'] ),
				esc_html( $crumb['label'] )
			);
			continue;
		}

		printf( '<li aria-current="page">%s</li>', esc_html( $crumb['label'] ) );
	}

	echo '</ol>';
}
