<?php
/**
 * Handles every form submission, from the admin screen and the generated page alike.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AGMGR_Controller {

	const ACTION = 'agmgr_do';

	/**
	 * Register the admin-post handler.
	 */
	public static function init() {
		add_action( 'admin_post_' . self::ACTION, array( __CLASS__, 'handle' ) );
		add_action( 'wp_ajax_agmgr_create_user', array( __CLASS__, 'ajax_create_user' ) );
	}

	/**
	 * Create an agent's user account from the dialog and hand the new user
	 * back, so the page can select it without a reload.
	 */
	public static function ajax_create_user() {
		if ( ! AGMGR_Access::is_admin_user() ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to manage agents.', 'agent-manager' ) ), 403 );
		}

		check_ajax_referer( 'agmgr_create_user', 'nonce' );

		$user_id = AGMGR_Users::create(
			array(
				'login'        => isset( $_POST['login'] ) ? wp_unslash( $_POST['login'] ) : '',
				'email'        => isset( $_POST['email'] ) ? wp_unslash( $_POST['email'] ) : '',
				'password'     => isset( $_POST['password'] ) ? wp_unslash( $_POST['password'] ) : '',
				'display_name' => isset( $_POST['display_name'] ) ? wp_unslash( $_POST['display_name'] ) : '',
				'agent_id'     => isset( $_POST['agent_id'] ) ? (int) $_POST['agent_id'] : 0,
			)
		);

		if ( is_wp_error( $user_id ) ) {
			wp_send_json_error( array( 'message' => $user_id->get_error_message() ) );
		}

		// The theme's dashboard reads this flag on the agent post and sends the
		// linked user to its choose-a-password page until they set one.
		$agent_id = isset( $_POST['agent_id'] ) ? (int) $_POST['agent_id'] : 0;

		if ( $agent_id && ! empty( $_POST['force_reset'] ) ) {
			AGMGR_Users::force_password_reset( $agent_id );
		}

		$user = get_userdata( $user_id );

		wp_send_json_success(
			array(
				'id'    => (int) $user_id,
				'label' => AGMGR_Users::label( $user ),
			)
		);
	}

	/**
	 * Dispatch on the submitted operation.
	 */
	public static function handle() {
		AGMGR_Access::require_admin_user();

		$op = isset( $_POST['agmgr_op'] ) ? sanitize_key( wp_unslash( $_POST['agmgr_op'] ) ) : '';

		check_admin_referer( 'agmgr_' . $op );

		switch ( $op ) {
			case 'save_settings':
				self::save_settings();
				break;
			case 'generate_page':
				self::generate_page();
				break;
			case 'reset_page':
				self::reset_page();
				break;
			case 'create_agent_role':
				self::create_agent_role();
				break;
			case 'reassign_property':
				self::reassign_property();
				break;
			case 'delete_orphan':
				self::delete_orphan();
				break;
			case 'save_agent':
				self::save_agent();
				break;
			case 'delete_agent':
				self::delete_agent();
				break;
			case 'assign_user':
				self::assign_user();
				break;
			case 'unassign_user':
				self::unassign_user();
				break;
			default:
				self::redirect( 'error', __( 'Unknown action.', 'agent-manager' ) );
		}
	}

	/**
	 * Save the designated admin user.
	 */
	private static function save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			self::redirect( 'error', __( 'Only a site administrator can change these settings.', 'agent-manager' ) );
		}

		$user_id = isset( $_POST['agmgr_admin_user_id'] ) ? (int) $_POST['agmgr_admin_user_id'] : 0;

		if ( ! $user_id || ! get_userdata( $user_id ) ) {
			self::redirect( 'error', __( 'Pick an existing user as the admin user.', 'agent-manager' ) );
		}

		AGMGR_Settings::update( array( 'admin_user_id' => $user_id ) );

		self::redirect( 'success', __( 'Admin user saved.', 'agent-manager' ) );
	}

	/**
	 * Create the management page that hosts the agent CRUD shortcode.
	 */
	private static function generate_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			self::redirect( 'error', __( 'Only a site administrator can generate the page.', 'agent-manager' ) );
		}

		if ( ! current_user_can( 'publish_pages' ) ) {
			self::redirect( 'error', __( 'Your account cannot create pages.', 'agent-manager' ) );
		}

		if ( ! AGMGR_Settings::is_configured() ) {
			self::redirect( 'error', __( 'Save an admin user before generating the page.', 'agent-manager' ) );
		}

		if ( AGMGR_Settings::page_id() ) {
			self::redirect( 'error', __( 'The management page already exists. Use Reset first if you want a fresh one.', 'agent-manager' ) );
		}

		$page_id = wp_insert_post(
			array(
				'post_title'   => __( 'Agent Management', 'agent-manager' ),
				'post_name'    => 'agent-management',
				'post_type'    => 'page',
				'post_status'  => 'private',
				'post_content' => '<!-- wp:shortcode -->[' . AGMGR_SHORTCODE . ']<!-- /wp:shortcode -->',
				'post_author'  => get_current_user_id(),
			),
			true
		);

		if ( is_wp_error( $page_id ) ) {
			self::redirect( 'error', $page_id->get_error_message() );
		}

		update_post_meta( $page_id, '_agmgr_generated', 1 );
		AGMGR_Settings::update( array( 'page_id' => (int) $page_id ) );

		self::redirect( 'success', __( 'Management page generated.', 'agent-manager' ) );
	}

	/**
	 * Delete the generated page so it can be generated again.
	 */
	private static function reset_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			self::redirect( 'error', __( 'Only a site administrator can reset the page.', 'agent-manager' ) );
		}

		$settings = AGMGR_Settings::all();
		$page_id  = (int) $settings['page_id'];

		if ( ! $page_id ) {
			AGMGR_Settings::update( array( 'page_id' => 0 ) );
			self::redirect( 'error', __( 'There is no generated page to delete.', 'agent-manager' ) );
		}

		$page = get_post( $page_id );

		if ( $page && 'page' === $page->post_type && get_post_meta( $page_id, '_agmgr_generated', true ) ) {
			if ( ! current_user_can( 'delete_post', $page_id ) ) {
				self::redirect( 'error', __( 'Your account cannot delete that page.', 'agent-manager' ) );
			}

			wp_delete_post( $page_id, true );
		}

		AGMGR_Settings::update( array( 'page_id' => 0 ) );

		self::redirect( 'success', __( 'Generated page deleted. You can generate it again.', 'agent-manager' ) );
	}

	/**
	 * Create the agent user role on a site that has none.
	 *
	 * Offered from the settings screen and the agent manager alike, because the
	 * missing role is only ever noticed while linking an agent to an account.
	 */
	private static function create_agent_role() {
		if ( ! current_user_can( 'manage_options' ) ) {
			self::redirect( 'error', __( 'Only a site administrator can create the agent role.', 'agent-manager' ) );
		}

		$label = AGMGR_Users::agent_role_label();

		// Noted before the work, because afterwards there is nothing missing to
		// report and the notice would have nothing to say.
		$office = AGMGR_Users::office_roles_missing_cap();
		$result = AGMGR_Users::create_agent_role();

		if ( is_wp_error( $result ) ) {
			self::redirect( 'error', $result->get_error_message() );
		}

		$message = sprintf(
			/* translators: 1: role name, 2: comma separated capability list. */
			__( 'The %1$s role was created, with %2$s. New agent accounts get it from now on.', 'agent-manager' ),
			$label,
			implode( ', ', AGMGR_Users::agent_role_caps() )
		);

		if ( $office ) {
			$labels = wp_roles()->get_names();
			$names  = array();

			foreach ( $office as $name ) {
				$names[] = isset( $labels[ $name ] ) ? translate_user_role( $labels[ $name ] ) : $name;
			}

			$message .= ' ' . sprintf(
				/* translators: 1: capability name, 2: comma separated role names. */
				__( '%1$s was given back to %2$s, which the theme grants alongside the role.', 'agent-manager' ),
				AGMGR_Users::manage_cap(),
				implode( ', ', $names )
			);
		}

		self::redirect( 'success', $message );
	}

	/**
	 * Point one property at a different agent.
	 */
	private static function reassign_property() {
		$property_id = isset( $_POST['property_id'] ) ? (int) $_POST['property_id'] : 0;
		$agent_id    = isset( $_POST['new_agent_id'] ) ? (int) $_POST['new_agent_id'] : 0;

		$result = AGMGR_Agents::reassign_property( $property_id, $agent_id );

		if ( is_wp_error( $result ) ) {
			self::redirect( 'error', $result->get_error_message() );
		}

		$title = get_the_title( $property_id );

		if ( ! $agent_id ) {
			self::redirect(
				'success',
				sprintf(
					/* translators: %s: property title. */
					__( '%s now has no agent.', 'agent-manager' ),
					$title
				)
			);
		}

		self::redirect(
			'success',
			sprintf(
				/* translators: 1: property title, 2: agent name. */
				__( '%1$s was moved to %2$s.', 'agent-manager' ),
				$title,
				get_the_title( $agent_id )
			)
		);
	}

	/**
	 * Delete one leftover agent account from the cleanup list.
	 */
	private static function delete_orphan() {
		if ( ! current_user_can( 'manage_options' ) ) {
			self::redirect( 'error', __( 'Only a site administrator can delete accounts.', 'agent-manager' ) );
		}

		$user_id = isset( $_POST['user_id'] ) ? (int) $_POST['user_id'] : 0;
		$user    = $user_id ? get_userdata( $user_id ) : null;

		if ( ! $user ) {
			self::redirect( 'error', __( 'That user no longer exists.', 'agent-manager' ) );
		}

		// Refuse anything that is not actually orphaned, so this cannot be
		// pointed at a working account by editing the form.
		$is_orphan = false;

		foreach ( AGMGR_Users::orphans() as $orphan ) {
			if ( (int) $orphan['user']->ID === $user_id ) {
				$is_orphan = true;
				break;
			}
		}

		if ( ! $is_orphan ) {
			self::redirect( 'error', __( 'That account is linked to an agent, so it was not deleted.', 'agent-manager' ) );
		}

		$login   = $user->user_login;
		$deleted = AGMGR_Users::delete_account( $user_id );

		if ( is_wp_error( $deleted ) ) {
			self::redirect(
				'error',
				sprintf(
					/* translators: 1: user login, 2: reason. */
					__( '%1$s was kept because %2$s.', 'agent-manager' ),
					$login,
					$deleted->get_error_message()
				)
			);
		}

		self::redirect(
			'success',
			sprintf(
				/* translators: %s: user login. */
				__( 'The account %s was deleted.', 'agent-manager' ),
				$login
			)
		);
	}

	/**
	 * Create or update an agent.
	 */
	private static function save_agent() {
		$id   = isset( $_POST['agent_id'] ) ? (int) $_POST['agent_id'] : 0;
		$data = array(
			'name'       => isset( $_POST['name'] ) ? wp_unslash( $_POST['name'] ) : '',
			'bio'        => isset( $_POST['bio'] ) ? wp_unslash( $_POST['bio'] ) : '',
			'status'     => isset( $_POST['status'] ) ? wp_unslash( $_POST['status'] ) : 'draft',
			'menu_order' => isset( $_POST['menu_order'] ) ? (int) $_POST['menu_order'] : 0,
		);

		// The agent's own fields, as the post type registers them.
		foreach ( AGMGR_Agents::fields() as $key => $field ) {
			if ( isset( $_POST[ 'field_' . $key ] ) ) {
				$data[ $key ] = wp_unslash( $_POST[ 'field_' . $key ] );
			}
		}

		foreach ( AGMGR_Agents::taxonomies() as $taxonomy ) {
			$input = 'tax_' . $taxonomy->name;
			$data[ $input ] = isset( $_POST[ $input ] ) ? (array) wp_unslash( $_POST[ $input ] ) : array();
		}

		if ( $id ) {
			$result = AGMGR_Agents::update( $id, $data );
			$done   = __( 'Agent updated.', 'agent-manager' );
		} else {
			$result = AGMGR_Agents::create( $data );
			$done   = __( 'Agent created.', 'agent-manager' );
		}

		if ( is_wp_error( $result ) ) {
			self::redirect( 'error', $result->get_error_message() );
		}

		$agent_id = $id ? $id : (int) $result;
		$photo    = self::handle_photo( $agent_id );

		if ( is_wp_error( $photo ) ) {
			self::redirect( 'error', $photo->get_error_message() );
		}

		self::redirect( 'success', $done );
	}

	/**
	 * Set or clear the agent's profile picture, which is the post's featured
	 * image - the same one the theme already shows.
	 *
	 * @param int $agent_id Agent post id.
	 * @return true|WP_Error
	 */
	private static function handle_photo( $agent_id ) {
		if ( ! empty( $_POST['remove_photo'] ) ) {
			delete_post_thumbnail( $agent_id );
		}

		if ( empty( $_FILES['photo']['name'] ) ) {
			return true;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( isset( $_FILES['photo']['error'] ) && UPLOAD_ERR_OK !== (int) $_FILES['photo']['error'] ) {
			return new WP_Error( 'agmgr_upload_failed', __( 'The picture could not be uploaded.', 'agent-manager' ) );
		}

		if ( ! current_user_can( 'upload_files' ) ) {
			return new WP_Error( 'agmgr_upload_cap', __( 'Your account cannot upload files.', 'agent-manager' ) );
		}

		$type = wp_check_filetype( sanitize_file_name( wp_unslash( $_FILES['photo']['name'] ) ) );

		if ( ! $type['type'] || 0 !== strpos( $type['type'], 'image/' ) ) {
			return new WP_Error( 'agmgr_upload_type', __( 'Pick an image file for the profile picture.', 'agent-manager' ) );
		}

		// These live in wp-admin, and this also runs from the generated page.
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$attachment_id = media_handle_upload( 'photo', $agent_id );

		if ( is_wp_error( $attachment_id ) ) {
			return $attachment_id;
		}

		set_post_thumbnail( $agent_id, $attachment_id );

		return true;
	}

	/**
	 * Send an agent to the trash, and delete the user account linked to it.
	 */
	private static function delete_agent() {
		$id    = isset( $_POST['agent_id'] ) ? (int) $_POST['agent_id'] : 0;
		$agent = AGMGR_Agents::get( $id );

		if ( ! $agent ) {
			self::redirect( 'error', __( 'That agent no longer exists.', 'agent-manager' ) );
		}

		$name       = $agent->post_title;
		$user_id    = AGMGR_Agents::linked_user( $id );
		$user       = $user_id ? get_userdata( $user_id ) : null;
		$properties = AGMGR_Agents::property_count( $id );

		if ( ! AGMGR_Agents::delete( $id ) ) {
			self::redirect( 'error', __( 'That agent could not be deleted.', 'agent-manager' ) );
		}

		$stranded = $properties
			? ' ' . sprintf(
				/* translators: %d: number of properties. */
				_n(
					'%d property is now without an agent - reassign it from another agent\'s screen or the home editor.',
					'%d properties are now without an agent - reassign them from another agent\'s screen or the home editor.',
					$properties,
					'agent-manager'
				),
				$properties
			)
			: '';

		if ( ! $user ) {
			self::redirect(
				$properties ? 'error' : 'success',
				sprintf(
					/* translators: 1: agent name, 2: note about stranded properties. */
					__( '%1$s moved to the trash. There was no linked user account.%2$s', 'agent-manager' ),
					$name,
					$stranded
				)
			);
		}

		$deleted = AGMGR_Users::delete_account( $user_id );

		if ( is_wp_error( $deleted ) ) {
			self::redirect(
				'error',
				sprintf(
					/* translators: 1: agent name, 2: user login, 3: reason. */
					__( '%1$s moved to the trash, but the user %2$s was kept because %3$s.', 'agent-manager' ),
					$name,
					$user->user_login,
					$deleted->get_error_message()
				)
			);
		}

		self::redirect(
			$properties ? 'error' : 'success',
			sprintf(
				/* translators: 1: agent name, 2: user login, 3: note about stranded properties. */
				__( '%1$s moved to the trash and the user %2$s was deleted.%3$s', 'agent-manager' ),
				$name,
				$user->user_login,
				$stranded
			)
		);
	}

	/**
	 * Link an agent to a WordPress user.
	 */
	private static function assign_user() {
		$agent_id = isset( $_POST['agent_id'] ) ? (int) $_POST['agent_id'] : 0;
		$user_id  = isset( $_POST['user_id'] ) ? (int) $_POST['user_id'] : 0;

		$result = AGMGR_Agents::set_linked_user( $agent_id, $user_id );

		if ( is_wp_error( $result ) ) {
			self::redirect( 'error', $result->get_error_message() );
		}

		self::redirect( 'success', __( 'Agent linked to user.', 'agent-manager' ) );
	}

	/**
	 * Remove an agent's user link.
	 */
	private static function unassign_user() {
		$agent_id = isset( $_POST['agent_id'] ) ? (int) $_POST['agent_id'] : 0;

		if ( ! AGMGR_Agents::clear_linked_user( $agent_id ) ) {
			self::redirect( 'error', __( 'That link could not be removed.', 'agent-manager' ) );
		}

		self::redirect( 'success', __( 'User unlinked from agent.', 'agent-manager' ) );
	}

	/**
	 * Stash a notice and go back where the form was submitted from.
	 *
	 * @param string $type    'success' or 'error'.
	 * @param string $message Human readable message.
	 */
	private static function redirect( $type, $message ) {
		set_transient(
			'agmgr_notice_' . get_current_user_id(),
			array(
				'type'    => 'error' === $type ? 'error' : 'success',
				'message' => $message,
			),
			60
		);

		$target = wp_get_referer();

		if ( ! $target ) {
			$target = AGMGR_Admin::settings_url();
		}

		wp_safe_redirect( $target );
		exit;
	}

	/**
	 * Read and clear the stashed notice.
	 *
	 * @return array|null
	 */
	public static function take_notice() {
		$key    = 'agmgr_notice_' . get_current_user_id();
		$notice = get_transient( $key );

		if ( ! $notice ) {
			return null;
		}

		delete_transient( $key );

		return $notice;
	}
}
