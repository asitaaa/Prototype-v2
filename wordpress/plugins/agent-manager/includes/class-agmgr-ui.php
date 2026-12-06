<?php
/**
 * Renders the settings screen and the agent manager, both of which are
 * admin-only and shared between wp-admin and the generated page.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AGMGR_UI {

	/**
	 * Load the plugin's stylesheet. Used by the generated page and the
	 * settings screen alike.
	 */
	public static function enqueue_styles() {
		wp_enqueue_style(
			'agmgr',
			plugins_url( 'assets/agmgr.css', AGMGR_FILE ),
			array(),
			AGMGR_VERSION
		);
	}

	/**
	 * Print the stashed notice, if any.
	 */
	public static function notice() {
		$notice = AGMGR_Controller::take_notice();

		if ( ! $notice ) {
			return;
		}

		printf(
			'<div class="notice notice-%1$s agmgr-notice agmgr-notice--%1$s"><p>%2$s</p></div>',
			'error' === $notice['type'] ? 'error' : 'success',
			esc_html( $notice['message'] )
		);
	}

	/**
	 * Hidden fields every Agent Manager form needs.
	 *
	 * @param string $op Operation key.
	 */
	private static function form_fields( $op ) {
		wp_nonce_field( 'agmgr_' . $op );
		printf( '<input type="hidden" name="action" value="%s" />', esc_attr( AGMGR_Controller::ACTION ) );
		printf( '<input type="hidden" name="agmgr_op" value="%s" />', esc_attr( $op ) );
	}

	/**
	 * A submit button. Plain markup, because WordPress's own submit_button()
	 * lives in wp-admin and the manager also renders on the front end.
	 *
	 * @param string $label Button label.
	 * @param string $class Button class.
	 * @param string $attrs Extra literal attributes.
	 */
	private static function button( $label, $class = 'button-primary', $attrs = '' ) {
		printf(
			'<p class="submit"><button type="submit" class="button %1$s"%2$s>%3$s</button></p>',
			esc_attr( $class ),
			$attrs, // phpcs:ignore WordPress.Security.EscapeOutput -- internal literal.
			esc_html( $label )
		);
	}

	/**
	 * The admin-post endpoint all forms submit to.
	 *
	 * @return string
	 */
	private static function endpoint() {
		return esc_url( admin_url( 'admin-post.php' ) );
	}

	/**
	 * Settings screen: admin user, generate page, reset page.
	 */
	public static function settings_screen() {
		AGMGR_Access::require_admin_user();
		self::enqueue_styles();

		$settings = AGMGR_Settings::all();
		$page_id  = AGMGR_Settings::page_id();
		?>
		<div class="wrap agmgr-wrap">
			<h1><?php esc_html_e( 'Agent Manager Settings', 'agent-manager' ); ?></h1>
			<?php self::notice(); ?>

			<?php if ( AGMGR_Agents::post_type_exists() ) : ?>
				<p class="description">
					<?php
					$pt_object = get_post_type_object( AGMGR_Agents::post_type() );
					printf(
						/* translators: %s: post type label. */
						esc_html__( 'Manages this site\'s existing %s records - the same ones wp-admin edits. This plugin stores no agents of its own.', 'agent-manager' ),
						esc_html( $pt_object ? $pt_object->labels->name : AGMGR_Agents::post_type() )
					);
					?>
				</p>

				<?php if ( ! AGMGR_Users::supports_forced_reset() ) : ?>
					<p class="description">
						<strong><?php esc_html_e( 'Note:', 'agent-manager' ); ?></strong>
						<?php esc_html_e( 'this site has no "choose a new password at first sign-in" mechanism, so accounts created here keep the password you give them. Use your own process for getting agents onto a password of their own.', 'agent-manager' ); ?>
					</p>
				<?php endif; ?>
			<?php else : ?>
				<div class="notice notice-error agmgr-notice agmgr-notice--error">
					<p><?php esc_html_e( 'This site has no agent post type, so there is nothing for this plugin to manage.', 'agent-manager' ); ?></p>
				</div>
			<?php endif; ?>

			<?php self::agent_role_panel( 'admin' ); ?>

			<hr />

			<h2><?php esc_html_e( 'Admin user', 'agent-manager' ); ?></h2>
			<p class="description">
				<?php esc_html_e( 'This user may manage agents in addition to any site administrator. It defaults to the account that activated the plugin.', 'agent-manager' ); ?>
			</p>
			<form method="post" action="<?php echo self::endpoint(); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
				<?php self::form_fields( 'save_settings' ); ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row">
							<label for="agmgr_admin_user_id"><?php esc_html_e( 'Admin user', 'agent-manager' ); ?></label>
						</th>
						<td>
							<?php
							wp_dropdown_users(
								array(
									'id'       => 'agmgr_admin_user_id',
									'name'     => 'agmgr_admin_user_id',
									'selected' => AGMGR_Settings::admin_user_id(),
									'show'     => 'display_name_with_login',
								)
							);
							?>
							<?php if ( ! AGMGR_Settings::is_configured() ) : ?>
								<p class="description">
									<?php esc_html_e( 'Not saved yet — the current login is pre-selected.', 'agent-manager' ); ?>
								</p>
							<?php endif; ?>
						</td>
					</tr>
				</table>
				<?php self::button( __( 'Save admin user', 'agent-manager' ) ); ?>
			</form>

			<hr />

			<h2><?php esc_html_e( 'Leftover agent accounts', 'agent-manager' ); ?></h2>
			<?php $orphans = AGMGR_Agents::post_type_exists() ? AGMGR_Users::orphans() : array(); ?>
			<p class="description">
				<?php esc_html_e( 'Agent accounts that belong to no agent - created here for an agent that was since deleted, never linked, or given the agent role elsewhere. Deleting one removes the WordPress user; anything they authored is reassigned to the admin user.', 'agent-manager' ); ?>
			</p>
			<?php if ( ! $orphans ) : ?>
				<p><em><?php esc_html_e( 'Nothing to clean up.', 'agent-manager' ); ?></em></p>
			<?php else : ?>
				<table class="wp-list-table widefat fixed striped" style="max-width:860px">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Account', 'agent-manager' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Email', 'agent-manager' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Origin', 'agent-manager' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Action', 'agent-manager' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $orphans as $orphan ) : ?>
							<?php $account = $orphan['user']; ?>
							<tr>
								<td>
									<strong><?php echo esc_html( $account->user_login ); ?></strong><br />
									<small><?php echo esc_html( implode( ', ', $account->roles ) ); ?></small>
								</td>
								<td><?php echo esc_html( $account->user_email ); ?></td>
								<td>
									<?php if ( $orphan['created_here'] && $orphan['agent_gone'] ) : ?>
										<?php
										printf(
											/* translators: %s: date. */
											esc_html__( 'Created here on %s for an agent that no longer exists', 'agent-manager' ),
											esc_html( wp_date( get_option( 'date_format' ), $orphan['created_at'] ) )
										);
										?>
									<?php elseif ( $orphan['created_here'] ) : ?>
										<?php
										printf(
											/* translators: %s: date. */
											esc_html__( 'Created here on %s, never linked', 'agent-manager' ),
											esc_html( wp_date( get_option( 'date_format' ), $orphan['created_at'] ) )
										);
										?>
									<?php else : ?>
										<?php esc_html_e( 'Has the agent role but is linked to no agent', 'agent-manager' ); ?>
									<?php endif; ?>
								</td>
								<td>
									<form method="post" action="<?php echo self::endpoint(); // phpcs:ignore WordPress.Security.EscapeOutput ?>"
										onsubmit="return confirm('<?php
											echo esc_js(
												sprintf(
													/* translators: %s: user login. */
													__( 'Permanently delete the WordPress user %s? This cannot be undone.', 'agent-manager' ),
													$account->user_login
												)
											);
										?>');">
										<?php self::form_fields( 'delete_orphan' ); ?>
										<input type="hidden" name="user_id" value="<?php echo (int) $account->ID; ?>" />
										<button type="submit" class="button-link delete"><?php esc_html_e( 'Delete account', 'agent-manager' ); ?></button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>

			<hr />

			<h2><?php esc_html_e( 'Management page', 'agent-manager' ); ?></h2>
			<?php if ( $page_id ) : ?>
				<p>
					<?php esc_html_e( 'Generated page:', 'agent-manager' ); ?>
					<a href="<?php echo esc_url( get_permalink( $page_id ) ); ?>"><?php echo esc_html( get_the_title( $page_id ) ); ?></a>
					&middot;
					<a href="<?php echo esc_url( get_edit_post_link( $page_id ) ); ?>"><?php esc_html_e( 'Edit page', 'agent-manager' ); ?></a>
				</p>
				<p class="description">
					<?php esc_html_e( 'The page is private and the shortcode checks permissions again, so only admins and the designated admin user can use it.', 'agent-manager' ); ?>
				</p>
				<form method="post" action="<?php echo self::endpoint(); // phpcs:ignore WordPress.Security.EscapeOutput ?>"
					onsubmit="return confirm('<?php echo esc_js( __( 'Delete the generated page? Agents and assignments are kept.', 'agent-manager' ) ); ?>');">
					<?php self::form_fields( 'reset_page' ); ?>
					<?php self::button( __( 'Reset — delete generated page', 'agent-manager' ), 'button-secondary agmgr-button-delete' ); ?>
				</form>
			<?php else : ?>
				<p class="description">
					<?php esc_html_e( 'Generates a private page holding the agent management shortcode.', 'agent-manager' ); ?>
					<code>[<?php echo esc_html( AGMGR_SHORTCODE ); ?>]</code>
				</p>
				<form method="post" action="<?php echo self::endpoint(); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
					<?php self::form_fields( 'generate_page' ); ?>
					<?php
					self::button(
						__( 'Generate page', 'agent-manager' ),
						'button-primary',
						AGMGR_Settings::is_configured() ? '' : ' disabled="disabled"'
					);
					?>
					<?php if ( ! AGMGR_Settings::is_configured() ) : ?>
						<p class="description"><?php esc_html_e( 'Save the admin user first.', 'agent-manager' ); ?></p>
					<?php endif; ?>
				</form>
			<?php endif; ?>
		</div>
		<?php
		unset( $settings );
	}

	/**
	 * The agent role panel: says whether the role an agent signs in with
	 * exists, and offers to create it when it does not.
	 *
	 * Shared by the settings screen and the agent manager, because the missing
	 * role is noticed in one place and fixed by whoever is in front of the
	 * other. The button is always drawn and only enabled when the role is
	 * missing, so the mechanism stays visible on a healthy site.
	 *
	 * @param string $style 'admin' for wp-admin markup, 'app' for the generated page.
	 */
	private static function agent_role_panel( $style = 'admin' ) {
		$slug = AGMGR_Users::agent_role_slug();

		// A site that names no agent role has opted out; offering to create a
		// nameless one would make no sense.
		if ( '' === $slug ) {
			return;
		}

		$exists = AGMGR_Users::agent_role_exists();
		$label  = AGMGR_Users::agent_role_label();
		$caps   = AGMGR_Users::agent_role_caps();
		$may    = current_user_can( 'manage_options' );
		$app    = 'app' === $style;

		// The office roles that lost the same capability, by their display names.
		$role_names     = wp_roles()->get_names();
		$office_missing = array();

		foreach ( AGMGR_Users::office_roles_missing_cap() as $name ) {
			$office_missing[] = isset( $role_names[ $name ] ) ? translate_user_role( $role_names[ $name ] ) : $name;
		}
		?>
		<?php if ( $app ) : ?>
			<section class="agmgr-card agmgr-card--role">
			<h2 class="agmgr-card__title"><?php esc_html_e( 'Agent user role', 'agent-manager' ); ?></h2>
		<?php else : ?>
			<h2><?php esc_html_e( 'Agent user role', 'agent-manager' ); ?></h2>
		<?php endif; ?>

		<?php if ( ! $exists ) : ?>
			<div class="<?php echo $app ? 'agmgr-notice agmgr-notice--info' : 'notice notice-warning agmgr-notice agmgr-notice--info'; ?>">
				<p>
					<strong>
						<?php
						printf(
							/* translators: 1: role name, 2: role slug. */
							esc_html__( 'The %1$s role (%2$s) does not exist on this site.', 'agent-manager' ),
							esc_html( $label ),
							esc_html( $slug )
						);
						?>
					</strong>
					<?php esc_html_e( 'Until it does, the linked-user dropdown lists every user not already linked, and an account created here is made a subscriber - which cannot reach the agent dashboard.', 'agent-manager' ); ?>
					<?php
					if ( $may ) {
						esc_html_e( 'Create it with the button below.', 'agent-manager' );
					} else {
						esc_html_e( 'Ask a site administrator to create it.', 'agent-manager' );
					}
					?>
				</p>
			</div>
		<?php else : ?>
			<p class="<?php echo $app ? 'agmgr-hint' : 'description'; ?>">
				<?php
				printf(
					/* translators: 1: role name, 2: role slug. */
					esc_html__( 'The %1$s role (%2$s) exists, so new agent accounts get it. There is nothing to create.', 'agent-manager' ),
					esc_html( $label ),
					esc_html( $slug )
				);
				?>
			</p>
		<?php endif; ?>

		<?php if ( $may ) : ?>
			<form method="post" action="<?php echo self::endpoint(); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
				<?php self::form_fields( 'create_agent_role' ); ?>
				<p class="<?php echo $app ? 'agmgr-hint' : 'description'; ?>">
					<?php
					printf(
						/* translators: %s: comma separated capability list. */
						esc_html__( 'It is created with %s and nothing else, so WordPress shows an agent no Posts, Pages, Comments, Tools or Settings.', 'agent-manager' ),
						esc_html( implode( ', ', $caps ) )
					);
					?>
					<?php if ( ! $exists && $office_missing ) : ?>
						<?php
						printf(
							/* translators: 1: capability name, 2: comma separated role names. */
							esc_html__( 'The theme grants %1$s to the office as well, and that is missing here too, so creating the role also gives it back to %2$s.', 'agent-manager' ),
							esc_html( AGMGR_Users::manage_cap() ),
							esc_html( implode( ', ', $office_missing ) )
						);
						?>
					<?php endif; ?>
				</p>
				<?php
				$create_label = sprintf(
					/* translators: %s: role name. */
					__( 'Create the %s role', 'agent-manager' ),
					$label
				);

				// Disabled rather than hidden, so the mechanism stays visible on a
				// healthy site. The handler refuses it again server-side.
				$attrs = $exists ? ' disabled aria-disabled="true"' : '';

				if ( $app ) {
					printf(
						'<div class="agmgr-actions"><button type="submit" class="agmgr-btn agmgr-btn--primary"%1$s>%2$s</button></div>',
						$attrs, // phpcs:ignore WordPress.Security.EscapeOutput -- internal literal.
						esc_html( $create_label )
					);
				} else {
					self::button( $create_label, 'button-primary', $attrs );
				}
				?>
			</form>
		<?php endif; ?>

		<?php if ( $app ) : ?>
			</section>
		<?php endif; ?>
		<?php
	}

	/**
	 * How the agent's fields are grouped on the form, so related fields sit
	 * side by side instead of in one long column.
	 *
	 * @return array
	 */
	private static function field_groups() {
		return apply_filters(
			'agmgr_field_groups',
			array(
				'identity' => array(
					'label' => __( 'Identity', 'agent-manager' ),
					'keys'  => array( 'role' ),
				),
				'contact'  => array(
					'label' => __( 'Contact', 'agent-manager' ),
					'keys'  => array( 'email', 'phone', 'whatsapp' ),
				),
				'practice' => array(
					'label' => __( 'Practice', 'agent-manager' ),
					'keys'  => array( 'license', 'since', 'languages', 'specialties' ),
				),
				'online'   => array(
					'label' => __( 'Online', 'agent-manager' ),
					'keys'  => array( 'instagram', 'linkedin' ),
				),
				'coverage' => array(
					'label' => __( 'Coverage', 'agent-manager' ),
					'keys'  => array( 'area_note' ),
				),
			)
		);
	}

	/**
	 * One field control.
	 *
	 * @param string  $key     Field key.
	 * @param array   $field   Field definition.
	 * @param WP_Post $editing Agent being edited, or null.
	 */
	private static function field_control( $key, $field, $editing ) {
		$value = $editing ? AGMGR_Agents::field_value( $editing->ID, $key ) : '';
		$id    = 'agmgr-field-' . $key;
		$wide  = 'textarea' === $field['input'];
		?>
		<p class="agmgr-field<?php echo $wide ? ' agmgr-field--wide' : ''; ?>">
			<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
			<?php if ( $wide ) : ?>
				<textarea id="<?php echo esc_attr( $id ); ?>" name="field_<?php echo esc_attr( $key ); ?>" rows="2"><?php
					echo esc_textarea( $value );
				?></textarea>
			<?php else : ?>
				<input type="<?php echo esc_attr( 'email' === $field['input'] ? 'email' : ( 'url' === $field['input'] ? 'url' : 'text' ) ); ?>"
					id="<?php echo esc_attr( $id ); ?>" name="field_<?php echo esc_attr( $key ); ?>"
					value="<?php echo esc_attr( $value ); ?>" />
			<?php endif; ?>
		</p>
		<?php
	}

	/**
	 * The agent CRUD screen: the site's own agent records, their own fields,
	 * their photo, and the user each agent belongs to.
	 *
	 * @param string $base_url URL of the screen currently rendering this.
	 */
	public static function manager_screen( $base_url ) {
		AGMGR_Access::require_admin_user();

		if ( ! AGMGR_Agents::post_type_exists() ) {
			echo '<div class="agmgr-app"><p>' . esc_html__( 'This site has no agent post type, so there is nothing to manage.', 'agent-manager' ) . '</p></div>';
			return;
		}

		$edit_id = isset( $_GET['agmgr_agent'] ) ? (int) $_GET['agmgr_agent'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
		$editing = $edit_id ? AGMGR_Agents::get( $edit_id ) : null;
		$agents  = AGMGR_Agents::all();
		$fields  = AGMGR_Agents::fields();
		$groups  = self::field_groups();

		// Any field the post type registers that no group claims.
		$claimed = array();
		foreach ( $groups as $group ) {
			$claimed = array_merge( $claimed, $group['keys'] );
		}
		$leftover = array_diff( array_keys( $fields ), $claimed );
		if ( $leftover ) {
			$groups['details'] = array(
				'label' => __( 'Details', 'agent-manager' ),
				'keys'  => $leftover,
			);
		}

		$thumb_id  = $editing ? get_post_thumbnail_id( $editing->ID ) : 0;
		$thumb_url = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'thumbnail' ) : '';
		$statuses  = AGMGR_Agents::statuses();
		?>
		<div class="agmgr-app">
			<header class="agmgr-topbar">
				<div>
					<h1><?php esc_html_e( 'Agents', 'agent-manager' ); ?></h1>
					<p class="agmgr-sub">
						<?php
						printf(
							/* translators: %d: number of agents. */
							esc_html( _n( '%d agent', '%d agents', count( $agents ), 'agent-manager' ) ),
							count( $agents )
						);
						?>
					</p>
				</div>
				<?php if ( $editing ) : ?>
					<a class="agmgr-btn agmgr-btn--ghost" href="<?php echo esc_url( $base_url ); ?>">
						<?php esc_html_e( '+ New agent', 'agent-manager' ); ?>
					</a>
				<?php endif; ?>
			</header>

			<?php self::notice(); ?>

			<?php self::agent_role_panel( 'app' ); ?>

			<div class="agmgr-layout">
				<section class="agmgr-card agmgr-card--form">
					<h2 class="agmgr-card__title">
						<?php echo $editing ? esc_html( $editing->post_title ) : esc_html__( 'Add an agent', 'agent-manager' ); ?>
						<?php if ( $editing ) : ?>
							<span class="agmgr-pill agmgr-pill--<?php echo esc_attr( $editing->post_status ); ?>">
								<?php echo esc_html( isset( $statuses[ $editing->post_status ] ) ? $statuses[ $editing->post_status ] : $editing->post_status ); ?>
							</span>
						<?php endif; ?>
					</h2>

					<form method="post" enctype="multipart/form-data"
						action="<?php echo self::endpoint(); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
						<?php self::form_fields( 'save_agent' ); ?>
						<input type="hidden" name="agent_id" value="<?php echo (int) ( $editing ? $editing->ID : 0 ); ?>" />

						<div class="agmgr-identity">
							<div class="agmgr-photo">
								<?php if ( $thumb_url ) : ?>
									<img src="<?php echo esc_url( $thumb_url ); ?>" alt="" />
								<?php else : ?>
									<span class="agmgr-photo__empty"><?php esc_html_e( 'No photo', 'agent-manager' ); ?></span>
								<?php endif; ?>
							</div>
							<div class="agmgr-identity__fields">
								<p class="agmgr-field">
									<label for="agmgr-name"><?php esc_html_e( 'Name', 'agent-manager' ); ?></label>
									<input type="text" id="agmgr-name" name="name" required
										value="<?php echo esc_attr( $editing ? $editing->post_title : '' ); ?>" />
								</p>
								<p class="agmgr-field">
									<label for="agmgr-photo-file"><?php esc_html_e( 'Profile picture', 'agent-manager' ); ?></label>
									<input type="file" id="agmgr-photo-file" name="photo" accept="image/*" />
								</p>
								<?php if ( $thumb_id ) : ?>
									<p class="agmgr-check">
										<label>
											<input type="checkbox" name="remove_photo" value="1" />
											<?php esc_html_e( 'Remove the current photo', 'agent-manager' ); ?>
										</label>
									</p>
								<?php endif; ?>
								<div class="agmgr-row">
									<p class="agmgr-field">
										<label for="agmgr-status"><?php esc_html_e( 'Status', 'agent-manager' ); ?></label>
										<select id="agmgr-status" name="status">
											<?php foreach ( $statuses as $key => $label ) : ?>
												<option value="<?php echo esc_attr( $key ); ?>"
													<?php selected( $editing ? $editing->post_status : 'draft', $key ); ?>>
													<?php echo esc_html( $label ); ?>
												</option>
											<?php endforeach; ?>
										</select>
									</p>
									<p class="agmgr-field agmgr-field--narrow">
										<label for="agmgr-order"><?php esc_html_e( 'Order', 'agent-manager' ); ?></label>
										<input type="number" id="agmgr-order" name="menu_order"
											value="<?php echo (int) ( $editing ? $editing->menu_order : 0 ); ?>" />
									</p>
								</div>
								<?php if ( $editing && 'publish' !== $editing->post_status ) : ?>
									<p class="agmgr-hint">
										<?php esc_html_e( 'Only published agents appear on the website.', 'agent-manager' ); ?>
									</p>
								<?php endif; ?>
							</div>
						</div>

						<?php foreach ( $groups as $group ) : ?>
							<?php
							$group_fields = array_intersect_key( $fields, array_flip( $group['keys'] ) );

							if ( ! $group_fields ) {
								continue;
							}
							?>
							<fieldset class="agmgr-group">
								<legend><?php echo esc_html( $group['label'] ); ?></legend>
								<div class="agmgr-group__grid">
									<?php foreach ( $group['keys'] as $key ) : ?>
										<?php if ( isset( $fields[ $key ] ) ) : ?>
											<?php self::field_control( $key, $fields[ $key ], $editing ); ?>
										<?php endif; ?>
									<?php endforeach; ?>
								</div>
							</fieldset>
						<?php endforeach; ?>

						<?php foreach ( AGMGR_Agents::taxonomies() as $taxonomy ) : ?>
							<?php
							$terms    = get_terms( array( 'taxonomy' => $taxonomy->name, 'hide_empty' => false ) );
							$selected = $editing ? wp_get_object_terms( $editing->ID, $taxonomy->name, array( 'fields' => 'ids' ) ) : array();
							$selected = is_wp_error( $selected ) ? array() : array_map( 'intval', $selected );
							?>
							<fieldset class="agmgr-group">
								<legend><?php echo esc_html( $taxonomy->labels->name ); ?></legend>
								<?php if ( is_wp_error( $terms ) || ! $terms ) : ?>
									<p class="agmgr-hint"><?php esc_html_e( 'None defined yet.', 'agent-manager' ); ?></p>
								<?php else : ?>
									<div class="agmgr-tags">
										<?php foreach ( $terms as $term ) : ?>
											<label class="agmgr-tag">
												<input type="checkbox" name="tax_<?php echo esc_attr( $taxonomy->name ); ?>[]"
													value="<?php echo (int) $term->term_id; ?>"
													<?php checked( in_array( (int) $term->term_id, $selected, true ) ); ?> />
												<span><?php echo esc_html( $term->name ); ?></span>
											</label>
										<?php endforeach; ?>
									</div>
								<?php endif; ?>
							</fieldset>
						<?php endforeach; ?>

						<fieldset class="agmgr-group">
							<legend><?php esc_html_e( 'Bio', 'agent-manager' ); ?></legend>
							<p class="agmgr-field agmgr-field--wide">
								<label for="agmgr-bio" class="screen-reader-text"><?php esc_html_e( 'Bio', 'agent-manager' ); ?></label>
								<textarea id="agmgr-bio" name="bio" rows="4"><?php
									echo esc_textarea( $editing ? $editing->post_content : '' );
								?></textarea>
							</p>
						</fieldset>

						<div class="agmgr-actions">
							<button type="submit" class="agmgr-btn agmgr-btn--primary">
								<?php echo $editing ? esc_html__( 'Save changes', 'agent-manager' ) : esc_html__( 'Create agent', 'agent-manager' ); ?>
							</button>
							<?php if ( $editing ) : ?>
								<a class="agmgr-btn agmgr-btn--ghost" href="<?php echo esc_url( get_permalink( $editing->ID ) ); ?>">
									<?php esc_html_e( 'View', 'agent-manager' ); ?>
								</a>
							<?php endif; ?>
						</div>
					</form>

					<?php if ( $editing ) : ?>
						<div class="agmgr-linkbox">
							<h3><?php esc_html_e( 'Linked WordPress user', 'agent-manager' ); ?></h3>
							<?php self::relationships( $editing, $base_url ); ?>
						</div>
						<?php self::properties( $editing, $base_url, $agents ); ?>
					<?php endif; ?>
				</section>

				<aside class="agmgr-card agmgr-card--list">
					<h2 class="agmgr-card__title"><?php esc_html_e( 'All agents', 'agent-manager' ); ?></h2>
					<ul class="agmgr-list">
						<?php if ( ! $agents ) : ?>
							<li class="agmgr-hint"><?php esc_html_e( 'No agents yet.', 'agent-manager' ); ?></li>
						<?php endif; ?>
						<?php
						foreach ( $agents as $agent ) :
							$user_id  = AGMGR_Agents::linked_user( $agent->ID );
							$user     = $user_id ? get_userdata( $user_id ) : null;
							$avatar   = get_the_post_thumbnail_url( $agent->ID, 'thumbnail' );
							$is_open  = $editing && (int) $editing->ID === (int) $agent->ID;
							$listings = AGMGR_Agents::property_count( $agent->ID );
							?>
							<li class="agmgr-list__item<?php echo $is_open ? ' is-current' : ''; ?>">
								<a class="agmgr-list__main" href="<?php echo esc_url( add_query_arg( 'agmgr_agent', (int) $agent->ID, $base_url ) ); ?>">
									<span class="agmgr-avatar">
										<?php if ( $avatar ) : ?>
											<img src="<?php echo esc_url( $avatar ); ?>" alt="" />
										<?php else : ?>
											<span class="agmgr-avatar__initial"><?php echo esc_html( mb_substr( $agent->post_title, 0, 1 ) ); ?></span>
										<?php endif; ?>
									</span>
									<span class="agmgr-list__text">
										<strong><?php echo esc_html( $agent->post_title ); ?></strong>
										<small>
											<?php
											$role = isset( $fields['role'] ) ? AGMGR_Agents::field_value( $agent->ID, 'role' ) : '';
											echo esc_html( $role ? $role : '—' );
											echo $user ? ' · ' . esc_html( $user->user_login ) : '';
											if ( $listings ) {
												echo ' · ' . esc_html(
													sprintf(
														/* translators: %d: number of properties. */
														_n( '%d listing', '%d listings', $listings, 'agent-manager' ),
														$listings
													)
												);
											}
											?>
										</small>
									</span>
									<span class="agmgr-pill agmgr-pill--<?php echo esc_attr( $agent->post_status ); ?>">
										<?php echo esc_html( isset( $statuses[ $agent->post_status ] ) ? $statuses[ $agent->post_status ] : $agent->post_status ); ?>
									</span>
								</a>
								<?php
								$warn = $listings
									? ' ' . sprintf(
										/* translators: %d: number of properties. */
										_n(
											'%d property still points at this agent and will be left without one.',
											'%d properties still point at this agent and will be left without one.',
											$listings,
											'agent-manager'
										),
										$listings
									)
									: '';
								$confirm = $user
									? sprintf(
										/* translators: 1: agent name, 2: user login. */
										__( 'Move %1$s to the trash and permanently delete their WordPress user %2$s? Deleting the account cannot be undone.', 'agent-manager' ),
										$agent->post_title,
										$user->user_login
									)
									: sprintf(
										/* translators: %s: agent name. */
										__( 'Move %s to the trash? There is no linked user account to delete.', 'agent-manager' ),
										$agent->post_title
									);
								$confirm .= $warn;
								?>
								<form method="post" action="<?php echo self::endpoint(); // phpcs:ignore WordPress.Security.EscapeOutput ?>"
									onsubmit="return confirm('<?php echo esc_js( $confirm ); ?>');">
									<?php self::form_fields( 'delete_agent' ); ?>
									<input type="hidden" name="agent_id" value="<?php echo (int) $agent->ID; ?>" />
									<button type="submit" class="agmgr-trash" title="<?php esc_attr_e( 'Move to trash', 'agent-manager' ); ?>">&times;</button>
								</form>
							</li>
						<?php endforeach; ?>
					</ul>
				</aside>
			</div>
		</div>
		<?php
	}

	/**
	 * The agent-to-user link for one agent: a dropdown of agent-role users who
	 * are not already taken, and a dialog for creating one.
	 *
	 * @param WP_Post $agent    Agent post.
	 * @param string  $base_url Current screen URL.
	 */
	private static function relationships( $agent, $base_url ) {
		$user_id   = AGMGR_Agents::linked_user( $agent->ID );
		$user      = $user_id ? get_userdata( $user_id ) : null;
		$return    = add_query_arg( 'agmgr_agent', (int) $agent->ID, $base_url );
		$linkable  = AGMGR_Users::linkable( $agent->ID );
		$suggested = AGMGR_Users::suggested_account( $agent );
		$role      = AGMGR_Users::agent_role();
		$can_add   = current_user_can( 'create_users' );
		?>
		<form class="agmgr-linkform" id="agmgr-link-form" method="post"
			action="<?php echo self::endpoint(); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
			<?php self::form_fields( 'assign_user' ); ?>
			<input type="hidden" name="agent_id" value="<?php echo (int) $agent->ID; ?>" />
			<input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr( $return ); ?>" />
			<label for="agmgr-user-id" class="screen-reader-text"><?php esc_html_e( 'User', 'agent-manager' ); ?></label>
			<select id="agmgr-user-id" name="user_id">
				<option value="0"><?php esc_html_e( '— Select a user —', 'agent-manager' ); ?></option>
				<?php foreach ( $linkable as $candidate ) : ?>
					<option value="<?php echo (int) $candidate->ID; ?>" <?php selected( (int) $candidate->ID, (int) $user_id ); ?>>
						<?php echo esc_html( AGMGR_Users::label( $candidate ) ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="agmgr-btn agmgr-btn--ghost"><?php esc_html_e( 'Link', 'agent-manager' ); ?></button>
			<?php if ( $can_add ) : ?>
				<button type="button" id="agmgr-new-user" class="agmgr-btn agmgr-btn--ghost">
					<?php esc_html_e( '+ New user', 'agent-manager' ); ?>
				</button>
			<?php endif; ?>
		</form>

		<?php if ( $user ) : ?>
			<form class="agmgr-linkform" method="post"
				action="<?php echo self::endpoint(); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
				<?php self::form_fields( 'unassign_user' ); ?>
				<input type="hidden" name="agent_id" value="<?php echo (int) $agent->ID; ?>" />
				<input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr( $return ); ?>" />
				<span class="agmgr-hint">
					<?php
					printf(
						/* translators: 1: user display name, 2: user login. */
						esc_html__( 'Linked to %1$s (%2$s).', 'agent-manager' ),
						esc_html( $user->display_name ),
						esc_html( $user->user_login )
					);
					?>
				</span>
				<button type="submit" class="agmgr-unlink"><?php esc_html_e( 'Unlink', 'agent-manager' ); ?></button>
			</form>
		<?php elseif ( ! $role ) : ?>
			<p class="agmgr-dialog__warn">
				<?php esc_html_e( 'This site has no agent user role, so every user not already linked is listed. A user of the agent type should exist for linking to work as intended.', 'agent-manager' ); ?>
			</p>
		<?php elseif ( ! $linkable ) : ?>
			<p class="agmgr-dialog__warn">
				<?php esc_html_e( 'No agent user is available to link. A user of the agent type must exist for linking to work - create one below, or give an existing user that role.', 'agent-manager' ); ?>
			</p>
		<?php else : ?>
			<p class="agmgr-hint">
				<?php esc_html_e( 'Agent accounts not already linked to another agent.', 'agent-manager' ); ?>
			</p>
		<?php endif; ?>

		<?php if ( $can_add ) : ?>
			<dialog id="agmgr-user-dialog" class="agmgr-dialog">
				<h3><?php esc_html_e( 'New agent account', 'agent-manager' ); ?></h3>
				<p class="agmgr-hint">
					<?php
					printf(
						/* translators: %s: agent name. */
						esc_html__( 'Creates a WordPress user for %s and links it. Every value can be changed.', 'agent-manager' ),
						esc_html( $agent->post_title )
					);
					?>
				</p>
				<p class="agmgr-field">
					<label for="agmgr-new-login"><?php esc_html_e( 'Username', 'agent-manager' ); ?></label>
					<input type="text" id="agmgr-new-login" value="<?php echo esc_attr( $suggested['login'] ); ?>" />
				</p>
				<p class="agmgr-field">
					<label for="agmgr-new-email"><?php esc_html_e( 'Email', 'agent-manager' ); ?></label>
					<input type="email" id="agmgr-new-email" value="<?php echo esc_attr( $suggested['email'] ); ?>" />
				</p>
				<p class="agmgr-field">
					<label for="agmgr-new-password"><?php esc_html_e( 'Password', 'agent-manager' ); ?></label>
					<input type="text" id="agmgr-new-password" value="<?php echo esc_attr( $suggested['password'] ); ?>" />
				</p>
				<?php if ( AGMGR_Users::supports_forced_reset() ) : ?>
					<p class="agmgr-check">
						<label>
							<input type="checkbox" id="agmgr-new-force" checked />
							<?php esc_html_e( 'Make them choose a new password at first sign-in', 'agent-manager' ); ?>
						</label>
					</p>
				<?php else : ?>
					<p class="agmgr-dialog__warn">
						<?php esc_html_e( 'This site has no built-in "choose a new password at first sign-in" step, so the account will keep the password you set here. Hand it over securely and have them change it - or send them a password reset from Users - as soon as they sign in.', 'agent-manager' ); ?>
					</p>
				<?php endif; ?>
				<p class="agmgr-hint">
					<?php if ( $role ) : ?>
						<?php
						printf(
							/* translators: %s: role name. */
							esc_html__( 'The account gets the %s role.', 'agent-manager' ),
							esc_html( $role )
						);
						?>
					<?php else : ?>
						<?php esc_html_e( 'This site has no agent role, so the account is created as a subscriber. Give it the role your site uses for agents afterwards.', 'agent-manager' ); ?>
					<?php endif; ?>
				</p>
				<p class="agmgr-dialog__error" data-agmgr-error hidden></p>
				<div class="agmgr-actions">
					<button type="button" class="agmgr-btn agmgr-btn--primary" data-agmgr-create>
						<?php esc_html_e( 'Create user and link', 'agent-manager' ); ?>
					</button>
					<button type="button" class="agmgr-btn agmgr-btn--ghost" data-agmgr-close>
						<?php esc_html_e( 'Cancel', 'agent-manager' ); ?>
					</button>
				</div>
			</dialog>
			<?php self::enqueue_dialog( $agent ); ?>
		<?php endif; ?>
		<?php
	}

	/**
	 * Script for the create-user dialog.
	 *
	 * @param WP_Post $agent Agent being edited.
	 */
	private static function enqueue_dialog( $agent ) {
		wp_enqueue_script(
			'agmgr',
			plugins_url( 'assets/agmgr.js', AGMGR_FILE ),
			array(),
			AGMGR_VERSION,
			true
		);

		wp_localize_script(
			'agmgr',
			'agmgrSettings',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'agmgr_create_user' ),
				'agentName'    => $agent->post_title,
				'agentId'      => (int) $agent->ID,
				'genericError' => __( 'The user could not be created.', 'agent-manager' ),
			)
		);
	}
	/**
	 * An agent's properties, each movable to another agent.
	 *
	 * @param WP_Post $agent    Agent post.
	 * @param string  $base_url Current screen URL.
	 * @param array   $agents   All agents, for the move dropdown.
	 */
	private static function properties( $agent, $base_url, $agents ) {
		if ( ! AGMGR_Agents::supports_properties() ) {
			return;
		}

		$properties = AGMGR_Agents::properties_for( $agent->ID );
		$return     = add_query_arg( 'agmgr_agent', (int) $agent->ID, $base_url );
		$type       = get_post_type_object( AGMGR_Agents::property_post_type() );
		$label      = $type ? $type->labels->name : __( 'Properties', 'agent-manager' );
		?>
		<div class="agmgr-linkbox">
			<h3><?php echo esc_html( $label ); ?></h3>

			<?php if ( ! $properties ) : ?>
				<p class="agmgr-hint"><?php esc_html_e( 'Nothing points at this agent yet.', 'agent-manager' ); ?></p>
			<?php else : ?>
				<p class="agmgr-hint">
					<?php esc_html_e( 'Move a listing to another agent. Deleting this agent would leave these without one.', 'agent-manager' ); ?>
				</p>
				<?php foreach ( $properties as $property ) : ?>
					<form class="agmgr-linkform" method="post"
						action="<?php echo self::endpoint(); // phpcs:ignore WordPress.Security.EscapeOutput ?>">
						<?php self::form_fields( 'reassign_property' ); ?>
						<input type="hidden" name="property_id" value="<?php echo (int) $property->ID; ?>" />
						<input type="hidden" name="_wp_http_referer" value="<?php echo esc_attr( $return ); ?>" />
						<span class="agmgr-prop"><?php echo esc_html( $property->post_title ); ?></span>
						<label for="agmgr-move-<?php echo (int) $property->ID; ?>" class="screen-reader-text">
							<?php esc_html_e( 'Move to', 'agent-manager' ); ?>
						</label>
						<select id="agmgr-move-<?php echo (int) $property->ID; ?>" name="new_agent_id">
							<?php foreach ( $agents as $candidate ) : ?>
								<option value="<?php echo (int) $candidate->ID; ?>" <?php selected( (int) $candidate->ID, (int) $agent->ID ); ?>>
									<?php echo esc_html( $candidate->post_title ); ?>
								</option>
							<?php endforeach; ?>
							<option value="0"><?php esc_html_e( '— No agent —', 'agent-manager' ); ?></option>
						</select>
						<button type="submit" class="agmgr-btn agmgr-btn--ghost"><?php esc_html_e( 'Move', 'agent-manager' ); ?></button>
					</form>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
		<?php
	}
}
