<?php
/**
 * Larkline agent dashboard.
 *
 * The logged-in side of the site: an agent signs in, sees the properties that
 * are theirs, edits one on a header and detail screen, and keeps their own
 * profile up to date. This snippet owns who may do what and the saving. The
 * theme owns the three page templates and how they look.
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
 * The slugs of the pages this feature needs.
 */
function larkline_dashboard_slugs() {
	return array(
		'dashboard' => 'my-properties',
		'editor'    => 'edit-property',
		'profile'   => 'my-profile',
		'password'  => 'choose-a-new-password',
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

		// Must this agent choose a new password the next time they sign in?
		// Off to begin with. Nothing acts on it yet; it is the flag only.
		register_post_meta(
			'larkline_agent',
			'_larkline_force_password_reset',
			array(
				'type'              => 'boolean',
				'single'            => true,
				'default'           => false,
				'show_in_rest'      => false,
				'sanitize_callback' => function ( $value ) {
					return empty( $value ) ? 0 : 1;
				},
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
 * Why this person cannot use the dashboard, so a page can say which of the
 * two things is actually wrong instead of guessing.
 *
 * 'capability' means the account does not hold the capability, usually
 * because its role is not Larkline agent. 'link' means the role is right but
 * no agent record points at the account. An empty string means they may use
 * it.
 *
 * @param int $user_id WordPress user ID.
 * @return string '', 'signed_out', 'capability' or 'link'.
 */
function larkline_dashboard_blocked_reason( $user_id ) {
	$user_id = (int) $user_id;

	if ( ! $user_id ) {
		return 'signed_out';
	}

	if ( ! user_can( $user_id, larkline_dashboard_capability() ) ) {
		return 'capability';
	}

	if ( user_can( $user_id, 'edit_others_posts' ) ) {
		return '';
	}

	return larkline_dashboard_agent_for_user( $user_id ) ? '' : 'link';
}

/**
 * Is this person an agent who belongs on the front end only?
 *
 * True for someone holding the dashboard capability who has no business in
 * wp-admin at all. The office keeps edit_posts, so this is never true of an
 * administrator or an editor, and it is never true of an author or a
 * contributor, who do not hold the capability.
 *
 * @param int $user_id WordPress user ID.
 * @return bool
 */
function larkline_dashboard_is_front_end_only( $user_id ) {
	$user_id = (int) $user_id;

	if ( ! $user_id ) {
		return false;
	}

	return user_can( $user_id, larkline_dashboard_capability() ) && ! user_can( $user_id, 'edit_posts' );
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
 * An agent never sees wp-admin.
 *
 * The role already removes the menus; this closes the door on typing a
 * wp-admin address directly. Three scripts in wp-admin are left open because
 * the front end needs them: the form endpoint the dashboard posts to, the
 * ajax endpoint the Media Library browses through, and the one the Media
 * Library uploads to.
 */
add_action(
	'admin_init',
	function () {
		if ( wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}

		$script = isset( $_SERVER['SCRIPT_NAME'] ) ? basename( sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) ) : '';

		if ( in_array( $script, array( 'admin-post.php', 'admin-ajax.php', 'async-upload.php' ), true ) ) {
			return;
		}

		if ( ! larkline_dashboard_is_front_end_only( get_current_user_id() ) ) {
			return;
		}

		wp_safe_redirect( larkline_dashboard_url( 'dashboard' ) );
		exit;
	},
	1
);

/**
 * No WordPress toolbar across the top of the site for an agent either.
 */
add_filter(
	'show_admin_bar',
	function ( $show ) {
		return larkline_dashboard_is_front_end_only( get_current_user_id() ) ? false : $show;
	}
);

/**
 * Signing in takes an agent to their own properties, not to wp-admin.
 */
add_filter(
	'login_redirect',
	function ( $to, $requested, $user ) {
		if ( $user instanceof WP_User && larkline_dashboard_is_front_end_only( $user->ID ) ) {
			return larkline_dashboard_url( 'dashboard' );
		}

		return $to;
	},
	10,
	3
);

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

/**
 * Moving a property to the trash from the dashboard.
 *
 * The trash, not a permanent delete: a mistake stays recoverable, and the
 * office can restore it from WordPress. Only their own properties, and only
 * from the confirmation screen, which carries the nonce.
 */
add_action(
	'admin_post_larkline_delete_property',
	function () {
		$user_id = get_current_user_id();

		if ( ! $user_id || ! larkline_dashboard_user_may_use( $user_id ) ) {
			wp_die( esc_html__( 'You cannot delete properties with this account.', 'larkline' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'larkline_property_delete', 'larkline_delete_nonce' );

		$home_id = isset( $_POST['property'] ) ? absint( $_POST['property'] ) : 0;

		if ( ! $home_id || ! larkline_dashboard_may_edit( $user_id, $home_id ) ) {
			wp_die( esc_html__( 'That property is not yours to delete.', 'larkline' ), '', array( 'response' => 403 ) );
		}

		$home = get_post( $home_id );

		if ( ! $home || 'larkline_home' !== $home->post_type ) {
			wp_die( esc_html__( 'That is not a property.', 'larkline' ), '', array( 'response' => 404 ) );
		}

		$title   = get_the_title( $home_id );
		$trashed = wp_trash_post( $home_id );

		wp_safe_redirect(
			larkline_dashboard_url(
				'dashboard',
				$trashed
					? array( 'deleted' => rawurlencode( $title ) )
					: array( 'problem' => 'delete' )
			)
		);
		exit;
	}
);

/**
 * The fields on an agent that the office keeps.
 *
 * role is the job title the office gives someone, not something an agent
 * decides about themselves, so the profile page shows it beside the login
 * and the cities rather than as an input.
 *
 * @return string[]
 */
function larkline_profile_office_fields() {
	return array( 'role' );
}

/**
 * Which of an agent's own fields they may change about themselves.
 *
 * Everything on larkline_agent_field_list() except the ones the office owns.
 * Nothing here can change who the account is or what it may do: the login
 * link and the force-reset flag are not fields, and this never reads them.
 *
 * The save loop walks this list, so a field left out of it is not written
 * even if a crafted form posts it.
 *
 * @return string[]
 */
function larkline_profile_editable_fields() {
	if ( ! function_exists( 'larkline_agent_field_list' ) ) {
		return array();
	}

	$keys = array_diff(
		array_keys( larkline_agent_field_list() ),
		larkline_profile_office_fields()
	);

	/**
	 * Filters the fields an agent may edit on their own profile.
	 *
	 * @param string[] $keys Field keys.
	 */
	return array_values( (array) apply_filters( 'larkline_profile_editable_fields', $keys ) );
}

/**
 * The picture kinds a profile photo may be.
 *
 * @return string[]
 */
function larkline_profile_photo_types() {
	return array( 'image/jpeg', 'image/png', 'image/webp', 'image/gif' );
}

/**
 * An agent updating their own profile.
 *
 * The agent record is found from the signed-in account, never from the form,
 * so there is no id to tamper with: an agent can only ever reach their own
 * row. The office's own accounts have no agent record of their own, so they
 * are told to use the WordPress screen instead of being given someone else's.
 */
add_action(
	'admin_post_larkline_save_profile',
	function () {
		$user_id = get_current_user_id();

		if ( ! $user_id || ! larkline_dashboard_user_may_use( $user_id ) ) {
			wp_die( esc_html__( 'You cannot edit a profile with this account.', 'larkline' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'larkline_profile_save', 'larkline_profile_nonce' );

		$agent = larkline_dashboard_agent_for_user( $user_id );

		if ( ! $agent ) {
			wp_die( esc_html__( 'This account has no agent profile of its own.', 'larkline' ), '', array( 'response' => 403 ) );
		}

		$agent_id = (int) $agent->ID;
		$name     = isset( $_POST['post_title'] ) ? sanitize_text_field( wp_unslash( $_POST['post_title'] ) ) : '';

		if ( '' === $name ) {
			wp_safe_redirect( larkline_dashboard_url( 'profile', array( 'problem' => 'name' ) ) );
			exit;
		}

		// The name only. The status, the author and the slug are left alone, so
		// editing a profile never takes an agent off the site.
		wp_update_post(
			array(
				'ID'         => $agent_id,
				'post_title' => $name,
			)
		);

		if ( function_exists( 'larkline_agent_field_list' ) && function_exists( 'larkline_agent_sanitizer' ) ) {
			$fields   = larkline_agent_field_list();
			$editable = larkline_profile_editable_fields();

			foreach ( $editable as $key ) {
				if ( ! isset( $fields[ $key ] ) ) {
					continue;
				}

				$input = '_larkline_' . $key;

				if ( ! isset( $_POST[ $input ] ) ) {
					continue;
				}

				$clean = call_user_func(
					larkline_agent_sanitizer( $fields[ $key ]['input'] ),
					wp_unslash( $_POST[ $input ] )
				);

				update_post_meta( $agent_id, $input, $clean );
			}
		}

		// Taking the photo off is asked for on its own, so a save that uploads
		// nothing never clears a photo by accident.
		if ( ! empty( $_POST['larkline_photo_remove'] ) ) {
			delete_post_thumbnail( $agent_id );
		}

		$upload = isset( $_FILES['larkline_photo'] ) ? $_FILES['larkline_photo'] : null;
		$chosen = $upload && ! empty( $upload['name'] ) && empty( $upload['error'] );

		if ( $upload && ! empty( $upload['name'] ) && ! empty( $upload['error'] ) ) {
			// The browser sent a file the server would not take, almost always
			// because it is bigger than the PHP limit.
			wp_safe_redirect( larkline_dashboard_url( 'profile', array( 'problem' => 'photo_size' ) ) );
			exit;
		}

		if ( $chosen ) {
			if ( ! user_can( $user_id, 'upload_files' ) ) {
				wp_safe_redirect( larkline_dashboard_url( 'profile', array( 'problem' => 'photo_perm' ) ) );
				exit;
			}

			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';

			// What the file actually is, not what it is called.
			$checked = wp_check_filetype_and_ext( $upload['tmp_name'], $upload['name'] );
			$type    = ! empty( $checked['type'] ) ? $checked['type'] : '';

			if ( ! in_array( $type, larkline_profile_photo_types(), true ) ) {
				wp_safe_redirect( larkline_dashboard_url( 'profile', array( 'problem' => 'photo_type' ) ) );
				exit;
			}

			$attachment_id = media_handle_upload(
				'larkline_photo',
				$agent_id,
				array(),
				array( 'test_form' => false )
			);

			if ( is_wp_error( $attachment_id ) ) {
				wp_safe_redirect( larkline_dashboard_url( 'profile', array( 'problem' => 'photo' ) ) );
				exit;
			}

			set_post_thumbnail( $agent_id, $attachment_id );

			// Their name is the alt text, because that is what the picture is of.
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', $name );
		}

		wp_safe_redirect( larkline_dashboard_url( 'profile', array( 'saved' => 1 ) ) );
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
 * Which WordPress login is this agent, and the two things the office sets
 * about it.
 *
 * The password is write-only. WordPress already owns it, hashed, in the user
 * table, so this field sets that and keeps nothing: it is never filled in
 * when the screen is drawn and never stored in post meta.
 *
 * @param WP_Post $post Current agent.
 */
function larkline_agent_login_box( $post ) {
	wp_nonce_field( 'larkline_agent_login_save', 'larkline_agent_login_nonce' );

	$current = (int) get_post_meta( $post->ID, '_larkline_user_id', true );
	$forced  = (int) get_post_meta( $post->ID, '_larkline_force_password_reset', true );
	$linked  = $current ? get_userdata( $current ) : false;

	echo '<div class="larkline-fields">';

	// Which account.
	echo '<span class="larkline-field larkline-field--block">';
	echo '<label class="larkline-field__label" for="_larkline_user_id">WordPress login</label>';
	echo '<span class="larkline-field__help">The account this agent signs in with. They then see their own properties under My properties. Give it the Larkline agent role.</span>';
	echo '<select id="_larkline_user_id" name="_larkline_user_id"><option value="0">No login yet</option>';

	foreach ( get_users( array( 'orderby' => 'display_name' ) ) as $user ) {
		printf(
			'<option value="%1$d"%2$s>%3$s</option>',
			(int) $user->ID,
			selected( $current, (int) $user->ID, false ),
			esc_html( $user->display_name . ' (' . $user->user_login . ')' )
		);
	}

	echo '</select></span>';

	// The user name they actually type, read from the account itself.
	if ( $linked ) {
		echo '<span class="larkline-field larkline-field--block">';
		echo '<span class="larkline-field__label">Signs in as</span>';
		printf(
			'<span class="larkline-field__help">%s</span>',
			esc_html( $linked->user_login . ( $linked->user_email ? ' · ' . $linked->user_email : '' ) )
		);
		printf(
			'<a href="%s">Edit this account in WordPress</a>',
			esc_url( get_edit_user_link( $current ) )
		);
		echo '</span>';
	}

	// Setting a password, write-only.
	if ( $linked && current_user_can( 'edit_user', $current ) ) {
		$is_me = ( $current === get_current_user_id() );

		echo '<span class="larkline-field larkline-field--block">';
		echo '<label class="larkline-field__label" for="larkline_new_password">Set a new password</label>';

		if ( $is_me ) {
			echo '<span class="larkline-field__help">This is your own account. Change your own password on your profile screen, so saving an agent never signs you out.</span>';
		} else {
			echo '<span class="larkline-field__help">Type a password to set it on that account now. Leave it empty to leave the password alone. It is never shown here again and never stored on the agent, only on the WordPress account. Setting it signs the agent out everywhere.</span>';
			echo '<input type="password" id="larkline_new_password" name="larkline_new_password" value="" autocomplete="new-password" spellcheck="false">';
		}

		echo '</span>';
	} elseif ( ! $linked ) {
		echo '<span class="larkline-field larkline-field--block">';
		echo '<span class="larkline-field__label">Set a new password</span>';
		echo '<span class="larkline-field__help">Pick a login above and save first, then a password can be set here.</span>';
		echo '</span>';
	}

	// The flag. Off unless someone turns it on; nothing acts on it yet.
	echo '<span class="larkline-field larkline-field--block">';
	echo '<span class="larkline-field__label">At the next sign-in</span>';
	echo '<input type="hidden" name="_larkline_force_password_reset_present" value="1">';
	printf(
		'<label><input type="checkbox" name="_larkline_force_password_reset" value="1"%s> Make this agent choose a new password</label>',
		checked( $forced, 1, false )
	);
	echo '<span class="larkline-field__help">Off to begin with. Nothing enforces it yet, so for now it records the intention only.</span>';
	echo '</span>';

	echo '</div>';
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

		// The flag, saved from its own marker so unticking it sticks.
		if ( isset( $_POST['_larkline_force_password_reset_present'] ) ) {
			update_post_meta(
				$post_id,
				'_larkline_force_password_reset',
				empty( $_POST['_larkline_force_password_reset'] ) ? 0 : 1
			);
		}

		if ( ! isset( $_POST['_larkline_user_id'] ) ) {
			return;
		}

		$user_id = absint( $_POST['_larkline_user_id'] );

		// A new password, set on the WordPress account and kept nowhere else.
		// Not read through any sanitiser that would alter the characters, and
		// never written to post meta.
		if ( ! empty( $_POST['larkline_new_password'] ) ) {
			$for  = $user_id ? $user_id : (int) get_post_meta( $post_id, '_larkline_user_id', true );
			$mine = ( $for === get_current_user_id() );

			if ( $for && ! $mine && current_user_can( 'edit_user', $for ) ) {
				$fresh = (string) wp_unslash( $_POST['larkline_new_password'] );

				if ( '' !== trim( $fresh ) ) {
					wp_set_password( $fresh, $for );
				}

				unset( $fresh );
			}
		}

		// Whatever happened, the typed password leaves no trace in this request.
		unset( $_POST['larkline_new_password'] );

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

/**
 * Keep the dashboard screens out of a visitor's search results.
 *
 * My properties, Edit property and My profile are screens for a signed-in
 * agent, not pages anyone browses to. Left in the index, a visitor searching
 * "property" was handed "Edit property" and then bounced to the sign-in
 * screen. They are hidden from search for everyone: an agent reaches them
 * from the strip at the top, never by searching the public site.
 */
add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( is_admin() || ! $query instanceof WP_Query || ! $query->is_main_query() || ! $query->is_search() ) {
			return;
		}

		$hidden = array();

		foreach ( larkline_dashboard_slugs() as $slug ) {
			$page = get_page_by_path( $slug );

			if ( $page ) {
				$hidden[] = (int) $page->ID;
			}
		}

		if ( ! $hidden ) {
			return;
		}

		$query->set( 'post__not_in', array_merge( (array) $query->get( 'post__not_in' ), $hidden ) );
	}
);

/**
 * Must this agent choose a new password before they do anything else?
 *
 * The office sets the flag in the Signing in box. Until this was written it
 * recorded the intention and nothing read it, so ticking the box did nothing.
 *
 * @param int $user_id WordPress user.
 * @return bool
 */
function larkline_dashboard_must_change_password( $user_id ) {
	$user_id = (int) $user_id;

	if ( ! $user_id ) {
		return false;
	}

	$agent = larkline_dashboard_agent_for_user( $user_id );

	if ( ! $agent ) {
		return false;
	}

	return (bool) (int) get_post_meta( $agent->ID, '_larkline_force_password_reset', true );
}

/**
 * Hold a flagged agent on the password screen until they have chosen one.
 *
 * Only the front end is guarded. admin-post.php, the REST API and wp-login
 * never reach template_redirect, so signing out and saving the new password
 * both still work. If the page is missing nothing is enforced, because
 * redirecting to a page that does not exist would be a loop.
 */
add_action(
	'template_redirect',
	function () {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$slugs = larkline_dashboard_slugs();

		if ( is_page( $slugs['password'] ) ) {
			return;
		}

		if ( ! get_page_by_path( $slugs['password'] ) ) {
			return;
		}

		if ( ! larkline_dashboard_must_change_password( get_current_user_id() ) ) {
			return;
		}

		wp_safe_redirect( larkline_dashboard_url( 'password' ) );
		exit;
	},
	2
);

/**
 * What a new password has to clear before it is accepted.
 *
 * @param string  $new     The proposed password.
 * @param string  $repeat  The same thing typed again.
 * @param WP_User $user    Whose account it is.
 * @return string Problem key, or an empty string when it is fine.
 */
function larkline_dashboard_password_problem( $new, $repeat, $user ) {
	if ( '' === trim( $new ) ) {
		return 'empty';
	}

	if ( $new !== $repeat ) {
		return 'mismatch';
	}

	if ( mb_strlen( $new ) < 10 ) {
		return 'short';
	}

	$own = array( strtolower( $user->user_login ), strtolower( $user->user_email ) );

	if ( in_array( strtolower( $new ), $own, true ) ) {
		return 'obvious';
	}

	if ( wp_check_password( $new, $user->user_pass, $user->ID ) ) {
		return 'same';
	}

	return '';
}

/**
 * Saving the new password.
 *
 * Setting a password signs the account out of every device, which is the
 * point. This browser is signed straight back in, so the agent lands on
 * their own properties rather than at the login screen.
 */
add_action(
	'admin_post_larkline_change_password',
	function () {
		$user_id = get_current_user_id();

		if ( ! $user_id || ! larkline_dashboard_user_may_use( $user_id ) ) {
			wp_die( esc_html__( 'You cannot change a password with this account.', 'larkline' ), '', array( 'response' => 403 ) );
		}

		check_admin_referer( 'larkline_password_save', 'larkline_password_nonce' );

		$user = get_userdata( $user_id );

		if ( ! $user ) {
			wp_die( esc_html__( 'That account no longer exists.', 'larkline' ), '', array( 'response' => 403 ) );
		}

		// Passwords are not sanitised: every character a person chose is part
		// of it, and WordPress hashes the raw string.
		$new    = isset( $_POST['larkline_new_password'] ) ? (string) wp_unslash( $_POST['larkline_new_password'] ) : '';
		$repeat = isset( $_POST['larkline_new_password_repeat'] ) ? (string) wp_unslash( $_POST['larkline_new_password_repeat'] ) : '';

		$problem = larkline_dashboard_password_problem( $new, $repeat, $user );

		if ( '' !== $problem ) {
			wp_safe_redirect( larkline_dashboard_url( 'password', array( 'problem' => $problem ) ) );
			exit;
		}

		wp_set_password( $new, $user_id );

		// wp_set_password() destroyed every session, this one included.
		wp_set_current_user( $user_id );
		wp_set_auth_cookie( $user_id, false );

		$agent = larkline_dashboard_agent_for_user( $user_id );

		if ( $agent ) {
			update_post_meta( $agent->ID, '_larkline_force_password_reset', 0 );
		}

		wp_safe_redirect( larkline_dashboard_url( 'dashboard', array( 'password' => 'changed' ) ) );
		exit;
	}
);
