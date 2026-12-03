<?php
/**
 * Larkline agent dashboard.
 *
 * The logged-in side of the site: an agent signs in, sees the properties that
 * are theirs, and edits one on a header and detail screen. This snippet owns
 * who may do what and the saving. The theme owns the two page templates and
 * how they look.
 *
 * Who may do it is the larkline_manage_own_properties capability, held by the
 * "Larkline agent" role this snippet registers and by the office's own roles.
 *
 * An agent's save never publishes. A new property is created as a draft for
 * the office to review. A property that is already published stays published,
 * because pulling a live listing off the site on every edit would surprise
 * everyone.
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

/**
 * The slugs of the two pages this feature needs.
 */
function larkline_dashboard_slugs() {
	return array(
		'dashboard' => 'my-properties',
		'editor'    => 'edit-property',
	);
}

/**
 * The address of one of those pages.
 *
 * @param string $which dashboard or editor.
 * @param array  $args  Extra query arguments.
 * @return string
 */
function larkline_dashboard_url( $which, $args = array() ) {
	$slugs = larkline_dashboard_slugs();

	if ( ! isset( $slugs[ $which ] ) ) {
		return home_url( '/' );
	}

	$page = get_page_by_path( $slugs[ $which ] );
	$url  = $page ? (string) get_permalink( $page->ID ) : home_url( '/' . $slugs[ $which ] . '/' );

	return $args ? add_query_arg( $args, $url ) : $url;
}

add_action(
	'init',
	function () {
		if ( ! post_type_exists( 'larkline_agent' ) ) {
			return;
		}

		register_post_meta(
			'larkline_agent',
			'_larkline_user_id',
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => 0,
				'show_in_rest'      => false,
				'sanitize_callback' => 'absint',
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	},
	7
);

/**
 * The capability that allows someone to manage properties from the front end.
 *
 * Authorization is this capability, not the agent link. The link decides
 * *which* properties are theirs; the capability decides whether they may
 * touch any at all. Keeping the two apart means a login can be shut out by
 * changing its role, without unpicking who lists what.
 *
 * @return string
 */
function larkline_dashboard_capability() {
	return 'larkline_manage_own_properties';
}

/**
 * The role an agent signs in with, and the capability the office keeps.
 *
 * "Larkline agent" holds three capabilities and nothing else: read, so they
 * can sign in; upload_files, so the room photo picker works; and the one
 * above. It deliberately has no edit_posts, so WordPress shows them no
 * Posts, Pages, Comments, Tools or Settings.
 *
 * Bumping the version re-applies this, so capabilities added later reach
 * roles that already exist.
 */
add_action(
	'init',
	function () {
		$version = '1';

		if ( get_option( 'larkline_dashboard_roles' ) === $version ) {
			return;
		}

		$caps = array( 'read', 'upload_files', larkline_dashboard_capability() );

		if ( ! get_role( 'larkline_agent_user' ) ) {
			add_role( 'larkline_agent_user', 'Larkline agent', array_fill_keys( $caps, true ) );
		}

		$role = get_role( 'larkline_agent_user' );

		if ( $role ) {
			foreach ( $caps as $cap ) {
				$role->add_cap( $cap );
			}
		}

		// The office keeps doing what it already did.
		foreach ( array( 'administrator', 'editor' ) as $name ) {
			$existing = get_role( $name );

			if ( $existing ) {
				$existing->add_cap( larkline_dashboard_capability() );
			}
		}

		update_option( 'larkline_dashboard_roles', $version, false );
	},
	8
);

/**
 * The agent record a signed-in person is, or null when they are not an agent.
 *
 * @param int $user_id WordPress user ID.
 * @return WP_Post|null
 */
function larkline_dashboard_agent_for_user( $user_id ) {
	$user_id = (int) $user_id;

	if ( ! $user_id || ! post_type_exists( 'larkline_agent' ) ) {
		return null;
	}

	$found = get_posts(
		array(
			'post_type'        => 'larkline_agent',
			'post_status'      => array( 'publish', 'draft', 'private' ),
			'posts_per_page'   => 1,
			'suppress_filters' => false,
			'meta_query'       => array(
				array(
					'key'   => '_larkline_user_id',
					'value' => $user_id,
				),
			),
		)
	);

	return $found ? $found[0] : null;
}

/**
 * May this person use the dashboard at all?
 *
 * An agent with a linked login may, and so may anyone who already manages
 * other people's posts in WordPress, such as an editor or an administrator.
 *
 * @param int $user_id WordPress user ID.
 * @return bool
 */
function larkline_dashboard_user_may_use( $user_id ) {
	$user_id = (int) $user_id;

	if ( ! $user_id ) {
		return false;
	}

	// No capability, no dashboard, whatever else is true of the account.
	if ( ! user_can( $user_id, larkline_dashboard_capability() ) ) {
		return false;
	}

	if ( user_can( $user_id, 'edit_others_posts' ) ) {
		return true;
	}

	// An agent must also be linked to the agent record they list under.
	return (bool) larkline_dashboard_agent_for_user( $user_id );
}

/**
 * Does this person see every property, rather than only their own?
 *
 * @param int $user_id WordPress user ID.
 * @return bool
 */
function larkline_dashboard_sees_everything( $user_id ) {
	return user_can( (int) $user_id, 'edit_others_posts' );
}

/**
 * The properties on this person's dashboard.
 *
 * Theirs means two things, because either can be true on its own: they
 * created it, or they are its listing agent.
 *
 * @param int $user_id WordPress user ID.
 * @return WP_Post[]
 */
function larkline_dashboard_properties( $user_id ) {
	$user_id = (int) $user_id;

	if ( ! $user_id || ! post_type_exists( 'larkline_home' ) ) {
		return array();
	}

	$statuses = array( 'publish', 'draft', 'pending', 'future', 'private' );

	$common = array(
		'post_type'        => 'larkline_home',
		'post_status'      => $statuses,
		'posts_per_page'   => -1,
		'orderby'          => 'modified',
		'order'            => 'DESC',
		'suppress_filters' => false,
	);

	if ( larkline_dashboard_sees_everything( $user_id ) ) {
		return get_posts( $common );
	}

	$mine = get_posts( array_merge( $common, array( 'author' => $user_id ) ) );
	$agent = larkline_dashboard_agent_for_user( $user_id );

	if ( $agent ) {
		$listed = get_posts(
			array_merge(
				$common,
				array(
					'meta_query' => array(
						array(
							'key'   => '_larkline_agent_id',
							'value' => $agent->ID,
						),
					),
				)
			)
		);

		$mine = array_merge( $mine, $listed );
	}

	$unique = array();

	foreach ( $mine as $home ) {
		$unique[ $home->ID ] = $home;
	}

	// Newest change first, however the two queries happened to come back.
	uasort(
		$unique,
		function ( $a, $b ) {
			return strcmp( $b->post_modified_gmt, $a->post_modified_gmt );
		}
	);

	return array_values( $unique );
}

/**
 * May this person open this property on the editor screen?
 *
 * @param int $user_id WordPress user ID.
 * @param int $home_id Property post ID.
 * @return bool
 */
function larkline_dashboard_may_edit( $user_id, $home_id ) {
	$user_id = (int) $user_id;
	$home_id = (int) $home_id;

	if ( ! $user_id || ! $home_id ) {
		return false;
	}

	if ( larkline_dashboard_sees_everything( $user_id ) ) {
		return true;
	}

	$home = get_post( $home_id );

	if ( ! $home || 'larkline_home' !== $home->post_type ) {
		return false;
	}

	if ( (int) $home->post_author === $user_id ) {
		return true;
	}

	$agent = larkline_dashboard_agent_for_user( $user_id );

	return (bool) ( $agent && (int) get_post_meta( $home_id, '_larkline_agent_id', true ) === (int) $agent->ID );
}

/**
 * The fields an agent may fill in from the front end.
 *
 * The listing agent is left out because the dashboard sets it from who is
 * signed in. The gallery and the floor plan are left out because they are
 * still a plain list of attachment IDs and a drawing the office uploads; both
 * stay on the WordPress screen until they get a proper picker.
 *
 * @return string[]
 */
function larkline_dashboard_withheld_fields() {
	return array( 'agent_id', 'gallery', 'floor_plan', 'floor_plan_note' );
}

/**
 * The sections of the editor's header, taken from the same definition the
 * WordPress screen uses, with the withheld fields removed.
 *
 * @return array
 */
function larkline_dashboard_header_groups() {
	if ( ! function_exists( 'larkline_home_field_groups' ) ) {
		return array();
	}

	$withheld = larkline_dashboard_withheld_fields();
	$groups   = array();

	foreach ( larkline_home_field_groups() as $group ) {
		$rows = array();

		foreach ( $group['rows'] as $row ) {
			$fields = array_values( array_diff( $row['fields'], $withheld ) );

			if ( $fields ) {
				$rows[] = array(
					'cols'   => min( (int) $row['cols'], count( $fields ) ),
					'fields' => $fields,
				);
			}
		}

		if ( $rows ) {
			$groups[] = array(
				'title' => $group['title'],
				'rows'  => $rows,
			);
		}
	}

	return $groups;
}

/**
 * Keep the two logged-in pages out of any page cache, so one agent never sees
 * another agent's dashboard and a form never carries a stale nonce.
 */
add_action(
	'template_redirect',
	function () {
		$slugs = larkline_dashboard_slugs();

		if ( ! is_page( array_values( $slugs ) ) ) {
			return;
		}

		nocache_headers();

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
	},
	1
);

/**
 * Saving a property from the dashboard.
 *
 * admin-post.php is used rather than the page itself, because it is never
 * cached and never reached by someone who is not signed in.
 */
add_action(
	'admin_post_larkline_save_property',
	function () {
		$user_id = get_current_user_id();

		if ( ! $user_id || ! larkline_dashboard_user_may_use( $user_id ) ) {
			wp_die( esc_html__( 'You cannot edit properties with this account.', 'larkline' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'larkline_property_save', 'larkline_property_nonce' );

		$home_id = isset( $_POST['property'] ) ? absint( $_POST['property'] ) : 0;
		$title   = isset( $_POST['post_title'] ) ? sanitize_text_field( wp_unslash( $_POST['post_title'] ) ) : '';
		$body    = isset( $_POST['post_content'] ) ? wp_kses_post( wp_unslash( $_POST['post_content'] ) ) : '';
		$agent   = larkline_dashboard_agent_for_user( $user_id );

		if ( '' === $title ) {
			wp_safe_redirect( larkline_dashboard_url( 'editor', array( 'property' => $home_id ? $home_id : false, 'problem' => 'title' ) ) );
			exit;
		}

		if ( $home_id ) {
			if ( ! larkline_dashboard_may_edit( $user_id, $home_id ) ) {
				wp_die( esc_html__( 'That property is not yours to edit.', 'larkline' ), '', array( 'response' => 403 ) );
			}

			// An edit never changes whether the listing is live.
			wp_update_post(
				array(
					'ID'           => $home_id,
					'post_title'   => $title,
					'post_content' => $body,
				)
			);
		} else {
			$home_id = wp_insert_post(
				array(
					'post_type'    => 'larkline_home',
					'post_status'  => 'draft',
					'post_author'  => $user_id,
					'post_title'   => $title,
					'post_content' => $body,
				),
				true
			);

			if ( is_wp_error( $home_id ) ) {
				wp_die( esc_html( $home_id->get_error_message() ), '', array( 'response' => 500 ) );
			}

			// A new property belongs to the agent who added it.
			if ( $agent ) {
				update_post_meta( $home_id, '_larkline_agent_id', (int) $agent->ID );
			}
		}

		// The header fields, cleaned by the same rules the WordPress screen uses.
		if ( function_exists( 'larkline_home_field_list' ) ) {
			$withheld = larkline_dashboard_withheld_fields();

			foreach ( larkline_home_field_list() as $key => $field ) {
				if ( in_array( $key, $withheld, true ) ) {
					continue;
				}

				$name = '_larkline_' . $key;

				if ( ! isset( $_POST[ $name ] ) ) {
					continue;
				}

				$clean = function_exists( 'larkline_home_sanitizer' )
					? call_user_func( larkline_home_sanitizer( $field['input'] ), wp_unslash( $_POST[ $name ] ) )
					: sanitize_text_field( wp_unslash( $_POST[ $name ] ) );

				update_post_meta( $home_id, $name, $clean );
			}
		}

		// The detail rows: the property's rooms.
		if ( isset( $_POST['_larkline_rooms_present'] ) && function_exists( 'larkline_home_sanitize_rooms' ) ) {
			$rooms = isset( $_POST['_larkline_rooms'] ) ? wp_unslash( $_POST['_larkline_rooms'] ) : array();
			update_post_meta( $home_id, '_larkline_rooms', larkline_home_sanitize_rooms( $rooms ) );
		}

		wp_safe_redirect(
			larkline_dashboard_url(
				'editor',
				array(
					'property' => $home_id,
					'saved'    => 1,
				)
			)
		);
		exit;
	}
);

add_action(
	'add_meta_boxes',
	function () {
		if ( ! post_type_exists( 'larkline_agent' ) ) {
			return;
		}

		add_meta_box(
			'larkline-agent-login',
			'Signing in',
			'larkline_agent_login_box',
			'larkline_agent',
			'side',
			'default'
		);
	},
	1
);

/**
 * Which WordPress login is this agent.
 *
 * @param WP_Post $post Current agent.
 */
function larkline_agent_login_box( $post ) {
	wp_nonce_field( 'larkline_agent_login_save', 'larkline_agent_login_nonce' );

	$current = (int) get_post_meta( $post->ID, '_larkline_user_id', true );

	echo '<div class="larkline-fields"><span class="larkline-field larkline-field--block">';
	echo '<label class="larkline-field__label" for="_larkline_user_id">WordPress login</label>';
	echo '<span class="larkline-field__help">The account this agent signs in with. They then see their own properties under My properties.</span>';
	echo '<select id="_larkline_user_id" name="_larkline_user_id"><option value="0">No login yet</option>';

	foreach ( get_users( array( 'orderby' => 'display_name' ) ) as $user ) {
		printf(
			'<option value="%1$d"%2$s>%3$s</option>',
			(int) $user->ID,
			selected( $current, (int) $user->ID, false ),
			esc_html( $user->display_name . ' (' . $user->user_login . ')' )
		);
	}

	echo '</select></span></div>';
}

add_action(
	'save_post_larkline_agent',
	function ( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['larkline_agent_login_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['larkline_agent_login_nonce'] ), 'larkline_agent_login_save' ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! isset( $_POST['_larkline_user_id'] ) ) {
			return;
		}

		$user_id = absint( $_POST['_larkline_user_id'] );

		// One login belongs to one agent, so clear it anywhere else first.
		if ( $user_id ) {
			$others = get_posts(
				array(
					'post_type'        => 'larkline_agent',
					'post_status'      => 'any',
					'posts_per_page'   => -1,
					'post__not_in'     => array( $post_id ),
					'suppress_filters' => false,
					'meta_query'       => array(
						array(
							'key'   => '_larkline_user_id',
							'value' => $user_id,
						),
					),
				)
			);

			foreach ( $others as $other ) {
				delete_post_meta( $other->ID, '_larkline_user_id' );
			}
		}

		update_post_meta( $post_id, '_larkline_user_id', $user_id );
	}
);
