<?php
/**
 * Template Name: My profile
 *
 * An agent's own details, on the front end, so they never need wp-admin to
 * fix a phone number or put a face to their name. The fields are the same
 * ones the WordPress agent screen declares, laid out in the same groups, so
 * the two screens can never drift apart.
 *
 * The photo is uploaded from the agent's own computer with a plain file
 * input, not the Media Library: an agent only sees their own uploads there,
 * so the picker would look empty to someone new.
 *
 * What the office keeps is shown but not editable: the job title it gives
 * someone, which login this profile belongs to, and the cities it covers.
 * Those decide what an account is called, what it may do and where it
 * appears, so none of them is an agent's to change. The list of office-owned
 * fields comes from the dashboard snippet, so adding one there moves it from
 * the form to the read-only section on its own.
 *
 * Keep this page Published but out of every menu. It sends anyone who is not
 * signed in to the login screen.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_user_logged_in() ) {
	wp_safe_redirect( wp_login_url( (string) get_permalink() ) );
	exit;
}

get_header( null, array( 'solid' => true ) );

$larkline_user  = get_current_user_id();
$larkline_ready = larkline_has_dashboard() && function_exists( 'larkline_agent_field_list' );
$larkline_may   = $larkline_ready && larkline_dashboard_user_may_use( $larkline_user );
$larkline_agent = $larkline_may && function_exists( 'larkline_dashboard_agent_for_user' )
	? larkline_dashboard_agent_for_user( $larkline_user )
	: null;
$larkline_saved = isset( $_GET['saved'] );
$larkline_snag  = isset( $_GET['problem'] ) ? sanitize_key( $_GET['problem'] ) : '';
?>
<main id="content">
	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-48 pcl-flex-column pcl-gap-32" aria-labelledby="profile-title">

		<?php
		larkline_breadcrumb(
			array(
				array(
					'label' => larkline_get_text( 'profile.breadcrumb', __( 'My properties', 'larkline-estates' ) ),
					'url'   => larkline_dashboard_link( 'dashboard' ),
				),
				array( 'label' => __( 'My profile', 'larkline-estates' ) ),
			)
		);
		?>

		<h1 id="profile-title" class="pcl-title-3 pcl-heading-on-light">
			<?php
			larkline_text(
				'profile.title',
				array(
					'label'   => __( 'Profile: heading', 'larkline-estates' ),
					'default' => __( 'My profile', 'larkline-estates' ),
				)
			);
			?>
		</h1>

		<?php
		if ( ! $larkline_ready || ! $larkline_may ) :
			?>
			<p class="pcl-body-m pcl-body-on-light narrow">
				<?php larkline_dashboard_blocked_text( larkline_dashboard_why_blocked( $larkline_user ) ); ?>
			</p>
			<?php
		elseif ( ! $larkline_agent ) :
			/*
			 * An administrator or editor may use the dashboard without being an
			 * agent themselves. There is no profile of their own to show, so say
			 * that rather than handing them somebody else's.
			 */
			?>
			<p class="pcl-body-m pcl-body-on-light narrow">
				<?php
				larkline_text(
					'profile.not_an_agent',
					array(
						'label'   => __( 'Profile: not an agent', 'larkline-estates' ),
						'default' => __( 'This account manages the site rather than listing homes, so it has no agent profile of its own. Agent profiles are edited under Agents in WordPress.', 'larkline-estates' ),
					)
				);
				?>
			</p>
			<p>
				<a class="pcl-btn-outline" href="<?php echo esc_url( larkline_dashboard_link( 'dashboard' ) ); ?>">
					<?php esc_html_e( 'Back to my properties', 'larkline-estates' ); ?>
				</a>
			</p>
			<?php
		else :
			$larkline_id       = (int) $larkline_agent->ID;
			$larkline_fields   = larkline_agent_field_list();
			$larkline_editable = function_exists( 'larkline_profile_editable_fields' )
				? larkline_profile_editable_fields()
				: array_keys( $larkline_fields );
			$larkline_groups   = function_exists( 'larkline_agent_field_groups' )
				? larkline_agent_field_groups()
				: array();
			$larkline_photo    = has_post_thumbnail( $larkline_id );
			$larkline_areas    = function_exists( 'larkline_service_areas' )
				? larkline_service_areas( $larkline_id, ', ' )
				: '';
			$larkline_login    = get_userdata( $larkline_user );
			$larkline_office   = function_exists( 'larkline_profile_office_fields' )
				? larkline_profile_office_fields()
				: array();
			?>

			<?php if ( $larkline_saved ) : ?>
				<p class="form-note form-note--good pcl-body-m pcl-rounded-m pcl-pad-20" role="status">
					<?php
					larkline_text(
						'profile.saved',
						array(
							'label'   => __( 'Profile: saved message', 'larkline-estates' ),
							'default' => __( 'Saved. Your page on the site shows the new details.', 'larkline-estates' ),
						)
					);
					?>
				</p>
			<?php endif; ?>

			<?php
			if ( '' !== $larkline_snag ) :
				$larkline_snags = array(
					'name'        => __( 'Your profile needs a name, so nothing was saved. Put your name back and save again.', 'larkline-estates' ),
					'photo'       => __( 'The photo could not be saved, so the rest of your details were saved without it. Try again, or ask the office to add it.', 'larkline-estates' ),
					'photo_type'  => __( 'That file is not a picture. Choose a JPEG, PNG, WebP or GIF. The rest of your details were saved.', 'larkline-estates' ),
					'photo_size'  => __( 'That picture is too big for the server to accept. Save a smaller copy and try again. The rest of your details were saved.', 'larkline-estates' ),
					'photo_perm'  => __( 'This account is not allowed to upload files, so the photo was not saved. Ask the office to check its role.', 'larkline-estates' ),
				);

				if ( isset( $larkline_snags[ $larkline_snag ] ) ) :
					?>
					<p class="form-note form-note--snag pcl-body-m pcl-rounded-m pcl-pad-20" role="alert">
						<?php echo esc_html( $larkline_snags[ $larkline_snag ] ); ?>
					</p>
					<?php
				endif;
			endif;
			?>

			<form class="property-form pcl-flex-column pcl-gap-40" method="post" enctype="multipart/form-data"
				action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="larkline_save_profile">
				<?php wp_nonce_field( 'larkline_profile_save', 'larkline_profile_nonce' ); ?>

				<section class="form-section pcl-flex-column pcl-gap-20" aria-labelledby="section-you">
					<h2 id="section-you" class="form-section__title pcl-title-5 pcl-heading-on-light">
						<?php
						larkline_text(
							'profile.section.you',
							array(
								'label'   => __( 'Profile: name section', 'larkline-estates' ),
								'default' => __( 'Your name and photo', 'larkline-estates' ),
							)
						);
						?>
					</h2>

					<div class="form-row pcl-gap-16" style="--form-cols:1">
						<div class="form-field pcl-flex-column pcl-gap-4">
							<label class="form-label pcl-body-s" for="post_title">
								<?php esc_html_e( 'Your name', 'larkline-estates' ); ?>
							</label>
							<span class="form-help pcl-body-s pcl-detail-on-light">
								<?php esc_html_e( 'How it reads on the site and beside your listings.', 'larkline-estates' ); ?>
							</span>
							<input class="form-input" type="text" id="post_title" name="post_title" required
								value="<?php echo esc_attr( get_the_title( $larkline_agent ) ); ?>">
						</div>
					</div>

					<div class="profile-photo pcl-flex-row pcl-flex-wrap pcl-gap-24">
						<span class="profile-photo__now pcl-rounded-m">
							<?php
							if ( $larkline_photo ) {
								echo get_the_post_thumbnail(
									$larkline_id,
									'larkline-avatar',
									array(
										'class' => 'profile-photo__img',
										'alt'   => '',
									)
								);
							} else {
								printf(
									'<span class="pcl-body-s pcl-detail-on-light">%s</span>',
									esc_html__( 'No photo yet', 'larkline-estates' )
								);
							}
							?>
						</span>

						<div class="profile-photo__pick pcl-flex-column pcl-gap-8">
							<label class="form-label pcl-body-s" for="larkline_photo">
								<?php esc_html_e( 'Your photo', 'larkline-estates' ); ?>
							</label>
							<span class="form-help pcl-body-s pcl-detail-on-light">
								<?php esc_html_e( 'Choose a picture from your computer or phone. A square one looks best. JPEG, PNG, WebP or GIF.', 'larkline-estates' ); ?>
							</span>
							<input class="form-input" type="file" id="larkline_photo" name="larkline_photo"
								accept="image/jpeg,image/png,image/webp,image/gif">

							<?php if ( $larkline_photo ) : ?>
								<label class="profile-photo__drop pcl-body-s pcl-flex-row pcl-flex-align-center pcl-gap-8">
									<input type="checkbox" name="larkline_photo_remove" value="1">
									<?php esc_html_e( 'Take my photo off the site', 'larkline-estates' ); ?>
								</label>
							<?php endif; ?>
						</div>
					</div>
				</section>

				<?php
				foreach ( $larkline_groups as $larkline_group ) :
					// Only the rows that still have a field this agent may edit.
					$larkline_rows = array();

					foreach ( $larkline_group['rows'] as $larkline_row_def ) {
						$larkline_keep = array_values(
							array_filter(
								$larkline_row_def['fields'],
								function ( $key ) use ( $larkline_fields, $larkline_editable ) {
									return isset( $larkline_fields[ $key ] ) && in_array( $key, $larkline_editable, true );
								}
							)
						);

						if ( $larkline_keep ) {
							$larkline_rows[] = array(
								'cols'   => min( (int) $larkline_row_def['cols'], count( $larkline_keep ) ),
								'fields' => $larkline_keep,
							);
						}
					}

					if ( ! $larkline_rows ) {
						continue;
					}
					?>
					<section class="form-section pcl-flex-column pcl-gap-20">
						<h2 class="form-section__title pcl-title-5 pcl-heading-on-light">
							<?php echo esc_html( $larkline_group['title'] ); ?>
						</h2>

						<?php foreach ( $larkline_rows as $larkline_row ) : ?>
							<div class="form-row pcl-gap-16" style="--form-cols:<?php echo (int) $larkline_row['cols']; ?>">
								<?php
								foreach ( $larkline_row['fields'] as $larkline_key ) {
									larkline_form_field( $larkline_id, $larkline_key, $larkline_fields[ $larkline_key ] );
								}
								?>
							</div>
						<?php endforeach; ?>
					</section>
				<?php endforeach; ?>

				<section class="form-section pcl-flex-column pcl-gap-20" aria-labelledby="section-office">
					<h2 id="section-office" class="form-section__title pcl-title-5 pcl-heading-on-light">
						<?php
						larkline_text(
							'profile.section.office',
							array(
								'label'   => __( 'Profile: office section', 'larkline-estates' ),
								'default' => __( 'Set by the office', 'larkline-estates' ),
							)
						);
						?>
					</h2>
					<span class="form-help pcl-body-s pcl-detail-on-light">
						<?php
						larkline_text(
							'profile.office_help',
							array(
								'label'   => __( 'Profile: office note', 'larkline-estates' ),
								'default' => __( 'These decide what your account can do and where you appear, so the office keeps them. Ask them to change one.', 'larkline-estates' ),
							)
						);
						?>
					</span>

					<dl class="particulars pcl-gap-20 pcl-body-m pcl-body-on-light">
						<?php
						foreach ( $larkline_office as $larkline_key ) :
							if ( ! isset( $larkline_fields[ $larkline_key ] ) ) {
								continue;
							}

							$larkline_held = larkline_meta( $larkline_id, $larkline_key );
							?>
							<div class="particulars__row pcl-flex-column pcl-gap-4">
								<dt class="pcl-body-s pcl-detail-on-light">
									<?php echo esc_html( $larkline_fields[ $larkline_key ]['label'] ); ?>
								</dt>
								<dd class="pcl-body-m pcl-heading-on-light">
									<?php
									echo '' !== (string) $larkline_held
										? esc_html( $larkline_held )
										: esc_html__( 'Not set yet', 'larkline-estates' );
									?>
								</dd>
							</div>
						<?php endforeach; ?>

						<div class="particulars__row pcl-flex-column pcl-gap-4">
							<dt class="pcl-body-s pcl-detail-on-light"><?php esc_html_e( 'You sign in as', 'larkline-estates' ); ?></dt>
							<dd class="pcl-body-m pcl-heading-on-light">
								<?php echo esc_html( $larkline_login ? $larkline_login->user_login : '' ); ?>
							</dd>
						</div>

						<div class="particulars__row pcl-flex-column pcl-gap-4">
							<dt class="pcl-body-s pcl-detail-on-light"><?php esc_html_e( 'Your streets', 'larkline-estates' ); ?></dt>
							<dd class="pcl-body-m pcl-heading-on-light">
								<?php
								echo '' !== (string) $larkline_areas
									? esc_html( $larkline_areas )
									: esc_html__( 'None set yet', 'larkline-estates' );
								?>
							</dd>
						</div>
					</dl>

					<p class="pcl-body-s">
						<a class="pcl-text-link pcl-link-on-light" href="<?php echo esc_url( wp_lostpassword_url( (string) get_permalink() ) ); ?>">
							<?php esc_html_e( 'Change my password', 'larkline-estates' ); ?>
						</a>
					</p>
				</section>

				<div class="form-actions pcl-flex-row pcl-flex-wrap pcl-flex-align-center pcl-gap-16">
					<button type="submit" class="pcl-btn-solid">
						<?php
						larkline_text(
							'profile.save',
							array(
								'label'   => __( 'Profile: save button', 'larkline-estates' ),
								'default' => __( 'Save my profile', 'larkline-estates' ),
							)
						);
						?>
					</button>
					<a class="pcl-text-link pcl-link-on-light" href="<?php echo esc_url( larkline_dashboard_link( 'dashboard' ) ); ?>">
						<?php esc_html_e( 'Back to my properties', 'larkline-estates' ); ?>
					</a>
					<?php if ( 'publish' === $larkline_agent->post_status ) : ?>
						<a class="pcl-text-link pcl-body-s" href="<?php echo esc_url( (string) get_permalink( $larkline_id ) ); ?>">
							<?php esc_html_e( 'See my page on the site', 'larkline-estates' ); ?>
						</a>
					<?php endif; ?>
				</div>
			</form>
		<?php endif; ?>
	</section>
</main>
<?php
get_footer();
