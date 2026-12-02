<?php
/**
 * Larkline service areas.
 *
 * The cities Larkline covers. Homes and agents are both filed under them, and
 * the valuation form builds its city list from them, so the cities live in one
 * place only.
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

add_action(
	'init',
	function () {
		register_taxonomy(
			'larkline_area',
			array( 'larkline_home', 'larkline_agent' ),
			array(
				'labels'            => array(
					'name'          => 'Service areas',
					'singular_name' => 'Service area',
					'menu_name'     => 'Service areas',
					'add_new_item'  => 'Add a city',
					'edit_item'     => 'Edit city',
					'search_items'  => 'Search cities',
				),
				'public'            => true,
				'hierarchical'      => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'rewrite'           => array( 'slug' => 'area' ),
			)
		);
	},
	5
);
