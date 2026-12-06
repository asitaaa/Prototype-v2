<?php
/**
 * Which users an agent can be linked to, and creating new ones.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AGMGR_Users {

	/**
	 * The role an agent's user account should have. Filterable; falls back to
	 * no role filter when the site does not define it.
	 *
	 * @return string
	 */
	public static function agent_role() {
		$role = self::agent_role_slug();

		return get_role( $role ) ? $role : '';
	}

	/**
	 * The name of the role an agent's account should have, whether or not that
	 * role exists yet.
	 *
	 * agent_role() answers the narrower question the rest of the plugin asks -
	 * "which role may I actually assign" - and so returns nothing when the role
	 * is missing. This one names what the site intends, which is what the
	 * screens need in order to offer to create it.
	 *
	 * @return string
	 */
	public static function agent_role_slug() {
		return (string) apply_filters( 'agmgr_agent_role', 'larkline_agent_user' );
	}

	/**
	 * Whether this site has the agent role at all.
	 *
	 * @return bool
	 */
	public static function agent_role_exists() {
		$slug = self::agent_role_slug();

		return (bool) ( $slug && get_role( $slug ) );
	}

	/**
	 * What to call the agent role on screen.
	 *
	 * An existing role's own display name wins, so the screens name what is
	 * really there rather than what this plugin would have called it.
	 *
	 * @return string
	 */
	public static function agent_role_label() {
		$slug  = self::agent_role_slug();
		$names = $slug ? wp_roles()->get_names() : array();

		if ( isset( $names[ $slug ] ) ) {
			return translate_user_role( $names[ $slug ] );
		}

		return (string) apply_filters( 'agmgr_agent_role_label', 'Larkline agent' );
	}

	/**
	 * The capabilities the agent role is created with.
	 *
	 * Enough to sign in, to use the photo picker, and to manage their own
	 * properties - and deliberately nothing else, so WordPress shows an agent
	 * no Posts, Pages, Comments, Tools or Settings. The third capability's name
	 * comes from the host theme when it exposes one, because the theme is what
	 * checks it.
	 *
	 * @return array
	 */
	public static function agent_role_caps() {
		$caps = (array) apply_filters( 'agmgr_agent_role_caps', array( 'read', 'upload_files', self::manage_cap() ) );

		return array_values( array_unique( array_filter( array_map( 'strval', $caps ) ) ) );
	}

	/**
	 * The capability that decides whether someone may manage properties from
	 * the front end.
	 *
	 * Taken from the host theme when it exposes one, because the theme is what
	 * checks it.
	 *
	 * @return string
	 */
	public static function manage_cap() {
		return function_exists( 'larkline_dashboard_capability' )
			? (string) larkline_dashboard_capability()
			: 'larkline_manage_own_properties';
	}

	/**
	 * The office's own roles - the ones that manage every property rather than
	 * their own, and so need the same capability the agent role carries.
	 *
	 * @return array
	 */
	public static function office_roles() {
		$roles = (array) apply_filters( 'agmgr_office_roles', array( 'administrator', 'editor' ) );

		return array_values( array_unique( array_filter( array_map( 'strval', $roles ) ) ) );
	}

	/**
	 * Which office roles exist on this site but lack the capability.
	 *
	 * @return array Role slugs.
	 */
	public static function office_roles_missing_cap() {
		$cap     = self::manage_cap();
		$missing = array();

		if ( '' === $cap ) {
			return $missing;
		}

		foreach ( self::office_roles() as $name ) {
			$role = get_role( $name );

			if ( $role && ! $role->has_cap( $cap ) ) {
				$missing[] = $name;
			}
		}

		return $missing;
	}

	/**
	 * Give the office roles the capability back where it is missing.
	 *
	 * The theme does this alongside registering the agent role, in the same
	 * run-once block - so a site that lost the role has usually lost these
	 * grants too, and an office account that cannot edit a property is the same
	 * breakage wearing a different hat. Only roles that exist and actually lack
	 * the capability are touched, so running this twice writes nothing.
	 *
	 * @return array Role slugs that were changed.
	 */
	public static function grant_office_caps() {
		$cap     = self::manage_cap();
		$granted = array();

		if ( '' === $cap ) {
			return $granted;
		}

		foreach ( self::office_roles_missing_cap() as $name ) {
			$role = get_role( $name );

			if ( $role ) {
				$role->add_cap( $cap );
				$granted[] = $name;
			}
		}

		return $granted;
	}

	/**
	 * Create the agent role.
	 *
	 * The host theme registers this role itself, but only once: it stamps a
	 * version into an option and skips the work on every later load. So a site
	 * whose role was deleted afterwards never gets it back, and every account
	 * created here quietly falls through to subscriber - which cannot reach the
	 * agent dashboard. This is the way back, without editing theme code.
	 *
	 * @return true|WP_Error
	 */
	public static function create_agent_role() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return new WP_Error( 'agmgr_cannot_create_role', __( 'Only a site administrator can create the agent role.', 'agent-manager' ) );
		}

		$slug = self::agent_role_slug();

		if ( '' === $slug ) {
			return new WP_Error( 'agmgr_no_role_slug', __( 'This site names no agent role, so there is nothing to create.', 'agent-manager' ) );
		}

		// Checked here as well as in the UI: a disabled button is a courtesy,
		// not a guard, and overwriting a live role's capabilities would be worse
		// than refusing.
		if ( get_role( $slug ) ) {
			return new WP_Error( 'agmgr_role_exists', __( 'The agent role already exists, so it was left alone.', 'agent-manager' ) );
		}

		$role = add_role( $slug, self::agent_role_label(), array_fill_keys( self::agent_role_caps(), true ) );

		if ( ! $role instanceof WP_Role ) {
			return new WP_Error( 'agmgr_role_failed', __( 'WordPress refused to create the agent role.', 'agent-manager' ) );
		}

		// The theme grants these in the same run-once block that registers the
		// role, so a site missing the role is usually missing them as well.
		self::grant_office_caps();

		return true;
	}

	/**
	 * The meta key a site uses to flag "this agent must choose a new password".
	 * Filterable, because it is the host theme's mechanism, not this plugin's.
	 *
	 * @return string
	 */
	public static function force_reset_meta_key() {
		return (string) apply_filters( 'agmgr_force_reset_meta_key', '_larkline_force_password_reset' );
	}

	/**
	 * Whether this site actually has a forced-password-change mechanism.
	 *
	 * Only true when the agent post type registers the meta key, so on a site
	 * whose theme has no such feature the plugin leaves passwords alone rather
	 * than writing meta nothing reads.
	 *
	 * @return bool
	 */
	public static function supports_forced_reset() {
		$key = self::force_reset_meta_key();

		if ( ! $key || ! AGMGR_Agents::post_type_exists() ) {
			return false;
		}

		$registered = get_registered_meta_keys( 'post', AGMGR_Agents::post_type() );

		return isset( $registered[ $key ] );
	}

	/**
	 * Flag an agent so their user must choose a new password, where the site
	 * supports it.
	 *
	 * @param int $agent_id Agent post id.
	 * @return bool Whether the flag was set.
	 */
	public static function force_password_reset( $agent_id ) {
		if ( ! self::supports_forced_reset() || ! AGMGR_Agents::get( $agent_id ) ) {
			return false;
		}

		update_post_meta( (int) $agent_id, self::force_reset_meta_key(), 1 );

		return true;
	}

	/**
	 * Every user id already linked to an agent, mapped to that agent's id.
	 *
	 * @return array user_id => agent_id
	 */
	public static function linked_user_ids() {
		global $wpdb;

		$post_type = AGMGR_Agents::post_type();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT pm.post_id, pm.meta_value
				 FROM {$wpdb->postmeta} pm
				 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
				 WHERE pm.meta_key = %s AND p.post_type = %s AND p.post_status != 'trash'",
				AGMGR_Agents::USER_META,
				$post_type
			)
		);

		$map = array();

		foreach ( (array) $rows as $row ) {
			$user_id = (int) $row->meta_value;

			if ( $user_id ) {
				$map[ $user_id ] = (int) $row->post_id;
			}
		}

		return $map;
	}

	/**
	 * Users this agent may be linked to: agent-role accounts that no other
	 * agent has taken, plus whoever this agent is linked to already.
	 *
	 * @param int $agent_id Agent being edited.
	 * @return array WP_User[]
	 */
	public static function linkable( $agent_id = 0 ) {
		$args = array(
			'orderby' => 'display_name',
			'order'   => 'ASC',
			'number'  => 500,
		);

		$role = self::agent_role();

		if ( $role ) {
			$args['role'] = $role;
		}

		$users   = get_users( $args );
		$linked  = self::linked_user_ids();
		$current = $agent_id ? AGMGR_Agents::linked_user( $agent_id ) : 0;

		$users = array_filter(
			$users,
			function ( $user ) use ( $linked, $current ) {
				return ! isset( $linked[ $user->ID ] ) || (int) $user->ID === (int) $current;
			}
		);

		// The linked user still belongs in the list even if their role changed.
		if ( $current && ! wp_list_filter( $users, array( 'ID' => $current ) ) ) {
			$existing = get_userdata( $current );

			if ( $existing ) {
				array_unshift( $users, $existing );
			}
		}

		return array_values( $users );
	}

	/**
	 * What the create-user dialog starts with: the agent's name as the login
	 * with blanks as underscores, their email, and today's date as a password.
	 *
	 * @param WP_Post $agent Agent being edited.
	 * @return array
	 */
	public static function suggested_account( $agent ) {
		$login = preg_replace( '/\s+/', '_', trim( $agent->post_title ) );

		return array(
			'login'    => sanitize_user( $login, true ),
			'email'    => AGMGR_Agents::field_value( $agent->ID, 'email' ),
			'password' => wp_date( 'Y-m-d' ),
		);
	}

	/**
	 * Create an agent's user account.
	 *
	 * @param array $args login, email, password.
	 * @return int|WP_Error New user id.
	 */
	public static function create( array $args ) {
		if ( ! current_user_can( 'create_users' ) ) {
			return new WP_Error( 'agmgr_cannot_create_users', __( 'Your account cannot create users.', 'agent-manager' ) );
		}

		$login    = sanitize_user( isset( $args['login'] ) ? $args['login'] : '', true );
		$email    = sanitize_email( isset( $args['email'] ) ? $args['email'] : '' );
		$password = isset( $args['password'] ) ? (string) $args['password'] : '';

		if ( '' === $login ) {
			return new WP_Error( 'agmgr_login_required', __( 'The new user needs a username.', 'agent-manager' ) );
		}

		if ( username_exists( $login ) ) {
			return new WP_Error( 'agmgr_login_taken', __( 'That username is already taken.', 'agent-manager' ) );
		}

		if ( ! is_email( $email ) ) {
			return new WP_Error( 'agmgr_email_invalid', __( 'The new user needs a valid email address.', 'agent-manager' ) );
		}

		if ( email_exists( $email ) ) {
			return new WP_Error( 'agmgr_email_taken', __( 'A user with that email address already exists.', 'agent-manager' ) );
		}

		if ( '' === $password ) {
			return new WP_Error( 'agmgr_password_required', __( 'The new user needs a password.', 'agent-manager' ) );
		}

		$user_id = wp_insert_user(
			array(
				'user_login'   => $login,
				'user_email'   => $email,
				'user_pass'    => $password,
				'display_name' => isset( $args['display_name'] ) ? sanitize_text_field( $args['display_name'] ) : $login,
				'role'         => self::agent_role() ? self::agent_role() : 'subscriber',
			)
		);

		if ( is_wp_error( $user_id ) ) {
			return $user_id;
		}

		// Stamped so the cleanup list can tell these from accounts made elsewhere.
		update_user_meta( $user_id, '_agmgr_created_at', time() );
		update_user_meta( $user_id, '_agmgr_created_for', isset( $args['agent_id'] ) ? (int) $args['agent_id'] : 0 );

		return (int) $user_id;
	}

	/**
	 * Agent accounts that belong to no agent: ones this plugin created whose
	 * agent was deleted or never linked, plus any agent-role account that is
	 * not linked. These are what the cleanup list offers to delete.
	 *
	 * @return array
	 */
	public static function orphans() {
		$linked     = self::linked_user_ids();
		$candidates = array();

		$role = self::agent_role();

		if ( $role ) {
			foreach ( get_users( array( 'role' => $role, 'number' => 500 ) ) as $user ) {
				$candidates[ $user->ID ] = $user;
			}
		}

		// Accounts this plugin created, whatever role they ended up with.
		foreach ( get_users( array( 'meta_key' => '_agmgr_created_at', 'number' => 500 ) ) as $user ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			$candidates[ $user->ID ] = $user;
		}

		$orphans = array();

		foreach ( $candidates as $user ) {
			if ( isset( $linked[ $user->ID ] ) ) {
				continue;
			}

			$created_at  = get_user_meta( $user->ID, '_agmgr_created_at', true );
			$created_for = (int) get_user_meta( $user->ID, '_agmgr_created_for', true );
			$agent       = $created_for ? get_post( $created_for ) : null;

			$orphans[] = array(
				'user'         => $user,
				'created_here' => (bool) $created_at,
				'created_at'   => $created_at ? (int) $created_at : 0,
				'agent_name'   => $agent ? $agent->post_title : '',
				'agent_gone'   => (bool) ( $created_for && ( ! $agent || 'trash' === $agent->post_status ) ),
			);
		}

		return $orphans;
	}

	/**
	 * Delete the user account an agent was linked to.
	 *
	 * Deliberately cautious: an administrator, the designated admin user, the
	 * person doing the deleting, and multisite accounts are all kept, and the
	 * deleted user's content is reassigned rather than destroyed.
	 *
	 * @param int $user_id User to delete.
	 * @return true|WP_Error True when deleted, WP_Error explaining why not.
	 */
	public static function delete_account( $user_id ) {
		$user_id = (int) $user_id;

		if ( ! $user_id || ! get_userdata( $user_id ) ) {
			return new WP_Error( 'agmgr_no_user', __( 'There was no user account to delete.', 'agent-manager' ) );
		}

		if ( ! current_user_can( 'delete_users' ) ) {
			return new WP_Error( 'agmgr_cannot_delete_users', __( 'your account cannot delete users', 'agent-manager' ) );
		}

		if ( $user_id === get_current_user_id() ) {
			return new WP_Error( 'agmgr_own_account', __( 'it is your own account', 'agent-manager' ) );
		}

		if ( $user_id === (int) AGMGR_Settings::admin_user_id() ) {
			return new WP_Error( 'agmgr_admin_user', __( 'it is the admin user set in Settings', 'agent-manager' ) );
		}

		if ( user_can( $user_id, 'manage_options' ) ) {
			return new WP_Error( 'agmgr_is_administrator', __( 'it is an administrator account', 'agent-manager' ) );
		}

		if ( is_multisite() ) {
			return new WP_Error( 'agmgr_multisite', __( 'this is a multisite network, so remove the account there', 'agent-manager' ) );
		}

		require_once ABSPATH . 'wp-admin/includes/user.php';

		// Hand anything they authored to the admin user rather than deleting it.
		$reassign = (int) AGMGR_Settings::admin_user_id();
		$reassign = ( $reassign && $reassign !== $user_id ) ? $reassign : null;

		if ( ! wp_delete_user( $user_id, $reassign ) ) {
			return new WP_Error( 'agmgr_delete_failed', __( 'WordPress refused to delete the account', 'agent-manager' ) );
		}

		return true;
	}

	/**
	 * How a user reads in the dropdown.
	 *
	 * @param WP_User $user User.
	 * @return string
	 */
	public static function label( $user ) {
		return $user->display_name . ' (' . $user->user_login . ')';
	}
}
