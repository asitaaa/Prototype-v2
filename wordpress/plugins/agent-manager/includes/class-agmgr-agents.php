<?php
/**
 * Data access for agents.
 *
 * Agents are the site's own agent post type (Larkline's larkline_agent) with the
 * fields that post type already registers. This plugin keeps no agent storage of
 * its own, so everything edited here is the same record wp-admin edits.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AGMGR_Agents {

	/**
	 * Meta key holding the WordPress user an agent belongs to. The theme already
	 * uses this key, so the relationship set here is the site's own.
	 */
	const USER_META = '_larkline_user_id';

	/**
	 * Meta keys that are the plumbing of the agent record rather than fields a
	 * person fills in.
	 */
	const SKIPPED_META = array( '_larkline_user_id', '_larkline_force_password_reset' );

	/**
	 * The agent post type, filterable for sites that name theirs differently.
	 *
	 * @return string
	 */
	public static function post_type() {
		return (string) apply_filters( 'agmgr_post_type', 'larkline_agent' );
	}

	/**
	 * Whether that post type actually exists on this site.
	 *
	 * @return bool
	 */
	public static function post_type_exists() {
		return post_type_exists( self::post_type() );
	}

	/**
	 * Taxonomies attached to the agent post type.
	 *
	 * @return array
	 */
	public static function taxonomies() {
		if ( ! self::post_type_exists() ) {
			return array();
		}

		return get_object_taxonomies( self::post_type(), 'objects' );
	}

	/**
	 * Statuses an agent can be saved with.
	 *
	 * @return array
	 */
	public static function statuses() {
		return array(
			'publish' => __( 'Published', 'agent-manager' ),
			'draft'   => __( 'Draft', 'agent-manager' ),
			'private' => __( 'Private', 'agent-manager' ),
			'pending' => __( 'Pending review', 'agent-manager' ),
		);
	}

	/**
	 * The agent's own fields, read from the meta the post type registers, so a
	 * field the theme adds later shows up here without touching this plugin.
	 *
	 * @return array key => array( label, input, meta_key )
	 */
	public static function fields() {
		$registered = get_registered_meta_keys( 'post', self::post_type() );
		$labels     = array(
			'role'         => __( 'Role', 'agent-manager' ),
			'license'      => __( 'License number', 'agent-manager' ),
			'since'        => __( 'With us since', 'agent-manager' ),
			'languages'    => __( 'Languages', 'agent-manager' ),
			'specialties'  => __( 'Specialties', 'agent-manager' ),
			'phone'        => __( 'Phone', 'agent-manager' ),
			'whatsapp'     => __( 'WhatsApp', 'agent-manager' ),
			'email'        => __( 'Email', 'agent-manager' ),
			'instagram'    => __( 'Instagram', 'agent-manager' ),
			'linkedin'     => __( 'LinkedIn', 'agent-manager' ),
			'area_note'    => __( 'Area note', 'agent-manager' ),
		);

		$fields = array();

		foreach ( $registered as $meta_key => $args ) {
			$skipped = array_merge( self::SKIPPED_META, array( AGMGR_Users::force_reset_meta_key() ) );

			if ( in_array( $meta_key, $skipped, true ) ) {
				continue;
			}

			$key       = ltrim( preg_replace( '/^_[a-z0-9]+_/', '', $meta_key ), '_' );
			$sanitizer = isset( $args['sanitize_callback'] ) && is_string( $args['sanitize_callback'] ) ? $args['sanitize_callback'] : '';

			if ( 'sanitize_textarea_field' === $sanitizer ) {
				$input = 'textarea';
			} elseif ( 'sanitize_email' === $sanitizer ) {
				$input = 'email';
			} elseif ( 'esc_url_raw' === $sanitizer ) {
				$input = 'url';
			} else {
				$input = 'text';
			}

			$fields[ $key ] = array(
				'label'    => isset( $labels[ $key ] ) ? $labels[ $key ] : ucfirst( str_replace( '_', ' ', $key ) ),
				'input'    => $input,
				'meta_key' => $meta_key,
			);
		}

		return apply_filters( 'agmgr_agent_fields', $fields );
	}

	/**
	 * Every agent, in the site's own agent order.
	 *
	 * @return array WP_Post[]
	 */
	public static function all() {
		if ( ! self::post_type_exists() ) {
			return array();
		}

		return get_posts(
			array(
				'post_type'        => self::post_type(),
				'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts'      => 200,
				'orderby'          => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'suppress_filters' => false,
			)
		);
	}

	/**
	 * One agent.
	 *
	 * @param int $id Post id.
	 * @return WP_Post|null
	 */
	public static function get( $id ) {
		$post = get_post( (int) $id );

		if ( ! $post || self::post_type() !== $post->post_type ) {
			return null;
		}

		return $post;
	}

	/**
	 * One field's stored value.
	 *
	 * @param int    $id  Post id.
	 * @param string $key Field key.
	 * @return string
	 */
	public static function field_value( $id, $key ) {
		$fields = self::fields();

		if ( ! isset( $fields[ $key ] ) ) {
			return '';
		}

		return (string) get_post_meta( (int) $id, $fields[ $key ]['meta_key'], true );
	}

	/**
	 * Create an agent.
	 *
	 * @param array $data Raw input.
	 * @return int|WP_Error
	 */
	public static function create( array $data ) {
		if ( ! self::post_type_exists() ) {
			return new WP_Error( 'agmgr_no_post_type', __( 'This site has no agent post type.', 'agent-manager' ) );
		}

		$name = isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '';

		if ( '' === $name ) {
			return new WP_Error( 'agmgr_name_required', __( 'An agent needs a name.', 'agent-manager' ) );
		}

		$id = wp_insert_post(
			array(
				'post_type'    => self::post_type(),
				'post_title'   => $name,
				'post_content' => isset( $data['bio'] ) ? wp_kses_post( $data['bio'] ) : '',
				'post_status'  => self::clean_status( isset( $data['status'] ) ? $data['status'] : 'draft' ),
				'menu_order'   => isset( $data['menu_order'] ) ? (int) $data['menu_order'] : 0,
			),
			true
		);

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		self::save_fields( $id, $data );

		return (int) $id;
	}

	/**
	 * Update an agent.
	 *
	 * @param int   $id   Post id.
	 * @param array $data Raw input.
	 * @return true|WP_Error
	 */
	public static function update( $id, array $data ) {
		$agent = self::get( $id );

		if ( ! $agent ) {
			return new WP_Error( 'agmgr_not_found', __( 'That agent no longer exists.', 'agent-manager' ) );
		}

		$name = isset( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '';

		if ( '' === $name ) {
			return new WP_Error( 'agmgr_name_required', __( 'An agent needs a name.', 'agent-manager' ) );
		}

		$result = wp_update_post(
			array(
				'ID'           => (int) $id,
				'post_title'   => $name,
				'post_content' => isset( $data['bio'] ) ? wp_kses_post( $data['bio'] ) : $agent->post_content,
				'post_status'  => self::clean_status( isset( $data['status'] ) ? $data['status'] : $agent->post_status ),
				'menu_order'   => isset( $data['menu_order'] ) ? (int) $data['menu_order'] : $agent->menu_order,
			),
			true
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		self::save_fields( $id, $data );

		return true;
	}

	/**
	 * Send an agent to the trash, so wp-admin can restore it.
	 *
	 * @param int $id Post id.
	 * @return bool
	 */
	public static function delete( $id ) {
		if ( ! self::get( $id ) ) {
			return false;
		}

		return (bool) wp_trash_post( (int) $id );
	}

	/**
	 * The WordPress user this agent belongs to.
	 *
	 * @param int $id Post id.
	 * @return int
	 */
	public static function linked_user( $id ) {
		return (int) get_post_meta( (int) $id, self::USER_META, true );
	}

	/**
	 * Link an agent to a user.
	 *
	 * @param int $id      Post id.
	 * @param int $user_id User id.
	 * @return true|WP_Error
	 */
	public static function set_linked_user( $id, $user_id ) {
		if ( ! self::get( $id ) ) {
			return new WP_Error( 'agmgr_not_found', __( 'That agent no longer exists.', 'agent-manager' ) );
		}

		$user_id = (int) $user_id;

		if ( ! $user_id || ! get_userdata( $user_id ) ) {
			return new WP_Error( 'agmgr_user_required', __( 'Pick a user to link.', 'agent-manager' ) );
		}

		$taken = self::agent_for_user( $user_id );

		if ( $taken && (int) $taken->ID !== (int) $id ) {
			return new WP_Error(
				'agmgr_user_taken',
				sprintf(
					/* translators: %s: agent name. */
					__( 'That user is already linked to %s.', 'agent-manager' ),
					$taken->post_title
				)
			);
		}

		update_post_meta( (int) $id, self::USER_META, $user_id );

		return true;
	}

	/**
	 * Remove an agent's user link.
	 *
	 * @param int $id Post id.
	 * @return bool
	 */
	public static function clear_linked_user( $id ) {
		if ( ! self::get( $id ) ) {
			return false;
		}

		return (bool) update_post_meta( (int) $id, self::USER_META, 0 );
	}

	/**
	 * The agent a user is already linked to, if any.
	 *
	 * @param int $user_id User id.
	 * @return WP_Post|null
	 */
	public static function agent_for_user( $user_id ) {
		if ( ! self::post_type_exists() ) {
			return null;
		}

		$found = get_posts(
			array(
				'post_type'   => self::post_type(),
				'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts' => 1,
				'meta_key'    => self::USER_META, // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'  => (int) $user_id,  // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);

		return $found ? $found[0] : null;
	}

	/**
	 * The post type holding properties, and the meta key on it that points at
	 * an agent. Both filterable, and the whole feature is skipped where the
	 * site has no such post type or meta key.
	 *
	 * @return string
	 */
	public static function property_post_type() {
		return (string) apply_filters( 'agmgr_property_post_type', 'larkline_home' );
	}

	/**
	 * Meta key on a property pointing at its agent.
	 *
	 * @return string
	 */
	public static function property_agent_meta_key() {
		return (string) apply_filters( 'agmgr_property_agent_meta_key', '_larkline_agent_id' );
	}

	/**
	 * Whether this site links properties to agents at all.
	 *
	 * @return bool
	 */
	public static function supports_properties() {
		$type = self::property_post_type();
		$key  = self::property_agent_meta_key();

		if ( ! $type || ! $key || ! post_type_exists( $type ) ) {
			return false;
		}

		$registered = get_registered_meta_keys( 'post', $type );

		return isset( $registered[ $key ] );
	}

	/**
	 * Properties assigned to an agent.
	 *
	 * @param int $agent_id Agent post id.
	 * @return array WP_Post[]
	 */
	public static function properties_for( $agent_id ) {
		if ( ! self::supports_properties() || ! (int) $agent_id ) {
			return array();
		}

		return get_posts(
			array(
				'post_type'      => self::property_post_type(),
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts'    => 100,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'meta_key'       => self::property_agent_meta_key(), // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => (int) $agent_id,                 // phpcs:ignore WordPress.DB.SlowDBQuery
			)
		);
	}

	/**
	 * How many properties point at an agent.
	 *
	 * @param int $agent_id Agent post id.
	 * @return int
	 */
	public static function property_count( $agent_id ) {
		return count( self::properties_for( $agent_id ) );
	}

	/**
	 * Point a property at a different agent, or at none.
	 *
	 * @param int $property_id Property post id.
	 * @param int $agent_id    New agent post id, or 0 to clear.
	 * @return true|WP_Error
	 */
	public static function reassign_property( $property_id, $agent_id ) {
		if ( ! self::supports_properties() ) {
			return new WP_Error( 'agmgr_no_properties', __( 'This site does not link properties to agents.', 'agent-manager' ) );
		}

		$property = get_post( (int) $property_id );

		if ( ! $property || self::property_post_type() !== $property->post_type ) {
			return new WP_Error( 'agmgr_property_not_found', __( 'That property no longer exists.', 'agent-manager' ) );
		}

		$agent_id = (int) $agent_id;

		if ( $agent_id && ! self::get( $agent_id ) ) {
			return new WP_Error( 'agmgr_not_found', __( 'That agent no longer exists.', 'agent-manager' ) );
		}

		if ( $agent_id ) {
			update_post_meta( $property->ID, self::property_agent_meta_key(), $agent_id );
		} else {
			delete_post_meta( $property->ID, self::property_agent_meta_key() );
		}

		return true;
	}

	/**
	 * Write the agent's own fields and its taxonomy terms.
	 *
	 * @param int   $id   Post id.
	 * @param array $data Raw input.
	 */
	private static function save_fields( $id, array $data ) {
		foreach ( self::fields() as $key => $field ) {
			if ( ! array_key_exists( $key, $data ) ) {
				continue;
			}

			// Registered meta runs the post type's own sanitize_callback.
			update_post_meta( (int) $id, $field['meta_key'], wp_unslash( $data[ $key ] ) );
		}

		foreach ( self::taxonomies() as $taxonomy ) {
			$input_key = 'tax_' . $taxonomy->name;

			if ( ! array_key_exists( $input_key, $data ) ) {
				continue;
			}

			$term_ids = array_filter( array_map( 'absint', (array) $data[ $input_key ] ) );

			wp_set_object_terms( (int) $id, $term_ids, $taxonomy->name, false );
		}
	}

	/**
	 * Keep the status to one this screen offers.
	 *
	 * @param string $status Raw status.
	 * @return string
	 */
	private static function clean_status( $status ) {
		$status = sanitize_key( $status );

		return array_key_exists( $status, self::statuses() ) ? $status : 'draft';
	}
}
