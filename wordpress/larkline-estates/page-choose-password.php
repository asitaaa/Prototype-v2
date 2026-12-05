<?php
/**
 * Template Name: Choose a new password
 *
 * Where an agent lands when the office has ticked "Make this agent choose a
 * new password" in the Signing in box. Until they save one, the dashboard
 * snippet sends every other front-end page back here.
 *
 * The same screen works when nobody is forcing anything, so an agent who
 * simply wants a new password has somewhere to go. The wording changes; the
 * form does not.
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

$larkline_user   = get_current_user_id();
$larkline_ready  = function_exists( 'larkline_dashboard_user_may_use' );
$larkline_may    = $larkline_ready && larkline_dashboard_user_may_use( $larkline_user );
$larkline_forced = function_exists( 'larkline_dashboard_must_change_password' )
	&& larkline_dashboard_must_change_password( $larkline_user );
$larkline_snag   = isset( $_GET['problem'] ) ? sanitize_key( $_GET['problem'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
?>
<main id="content">
	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-s pcl-pad-tb-64 pcl-flex-column pcl-gap-32" aria-labelledby="password-title">

		<?php if ( ! $larkline_may ) : ?>

			<h1 id="password-title" class="pcl-title-3 pcl-heading-on-light">
				<?php
				larkline_text(
					'password.blocked.title',
					array(
						'label'   => __( 'Password screen: wrong account heading', 'larkline-estates' ),
						'default' => __( 'This is not your screen', 'larkline-estates' ),
					)
				);
				?>
			</h1>
			<?php
			larkline_richtext(
				'password.blocked.text',
				array(
					'label'   => __( 'Password screen: wrong account text', 'larkline-estates' ),
					'class'   => 'pcl-body-m pcl-body-on-light',
					'default' => __( 'This account does not manage properties, so there is nothing to set here. Change your password in WordPress instead.', 'larkline-estates' ),
				)
			);
			?>

		<?php else : ?>

			<div class="pcl-flex-column pcl-gap-16">
				<p class="pcl-sub-title pcl-subtitle-on-light">
					<?php
					larkline_text(
						'password.subtitle',
						array(
							'label'   => __( 'Password screen: label', 'larkline-estates' ),
							'default' => __( 'Your account', 'larkline-estates' ),
						)
					);
					?>
				</p>

				<h1 id="password-title" class="pcl-title-3 pcl-heading-on-light">
					<?php
					larkline_text(
						$larkline_forced ? 'password.forced.title' : 'password.title',
						array(
							'label'   => __( 'Password screen: heading', 'larkline-estates' ),
							'default' => $larkline_forced
								? __( 'Choose a new password to carry on', 'larkline-estates' )
								: __( 'Change your password', 'larkline-estates' ),
						)
					);
					?>
				</h1>

				<?php
				larkline_richtext(
					$larkline_forced ? 'password.forced.text' : 'password.text',
					array(
						'label'   => __( 'Password screen: text', 'larkline-estates' ),
						'class'   => 'pcl-body-l pcl-body-on-light',
						'default' => $larkline_forced
							? __( 'The office has asked you to pick your own password before you go any further. Choose something only you know. Nobody at Larkline can see it once it is set.', 'larkline-estates' )
							: __( 'Choose something only you know. Nobody at Larkline can see it once it is set.', 'larkline-estates' ),
					)
				);
				?>
			</div>

			<?php if ( '' !== $larkline_snag ) : ?>
				<?php
				$larkline_problems = array(
					'empty'    => __( 'Type a password before saving.', 'larkline-estates' ),
					'mismatch' => __( 'The two passwords are not the same. Type the same one in both boxes.', 'larkline-estates' ),
					'short'    => __( 'That is too short. Use at least ten characters.', 'larkline-estates' ),
					'obvious'  => __( 'That is your login or your email address, which is the first thing anyone would try. Choose something else.', 'larkline-estates' ),
					'same'     => __( 'That is the password you already have. Choose a different one.', 'larkline-estates' ),
				);
				?>
				<div class="form-note form-note--snag pcl-rounded-m pcl-pad-24 pcl-body-m" role="alert">
					<?php
					echo esc_html(
						isset( $larkline_problems[ $larkline_snag ] )
							? $larkline_problems[ $larkline_snag ]
							: __( 'That did not save. Try again.', 'larkline-estates' )
					);
					?>
				</div>
			<?php endif; ?>

			<form class="pcl-card pcl-pad-32 pcl-flex-column pcl-gap-24" data-password-form method="post"
				action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">

				<input type="hidden" name="action" value="larkline_change_password">
				<?php wp_nonce_field( 'larkline_password_save', 'larkline_password_nonce' ); ?>

				<?php
				// Here so a password manager knows which account it belongs to.
				$larkline_account = wp_get_current_user();
				?>
				<input type="hidden" name="username" autocomplete="username"
					value="<?php echo esc_attr( $larkline_account->user_login ); ?>">

				<div class="field-group pcl-gap-8">
					<label class="field-label" for="larkline-new-password">
						<?php
						larkline_text(
							'password.field_new',
							array(
								'label'   => __( 'Password screen: new password label', 'larkline-estates' ),
								'default' => __( 'New password', 'larkline-estates' ),
							)
						);
						?>
					</label>
					<input class="field" id="larkline-new-password" name="larkline_new_password"
						type="password" autocomplete="new-password" required minlength="10">

					<?php /* Filled in by the script, using WordPress's own scoring. */ ?>
					<span class="strength" data-strength hidden>
						<span class="strength-track" aria-hidden="true"><span class="strength-bar" data-strength-bar></span></span>
						<span class="strength-readout pcl-body-s" data-strength-readout role="status" aria-live="polite"></span>
					</span>

					<?php
					/* The five words the meter can say, kept in the HTML so a
					   translation plugin finds them and the office can reword
					   them. The script only chooses between them. */
					$larkline_strengths = array(
						'short'    => array( 'password.strength_weakest', __( 'Very weak', 'larkline-estates' ) ),
						'bad'      => array( 'password.strength_weak', __( 'Weak', 'larkline-estates' ) ),
						'good'     => array( 'password.strength_medium', __( 'Medium', 'larkline-estates' ) ),
						'strong'   => array( 'password.strength_strong', __( 'Strong', 'larkline-estates' ) ),
						'mismatch' => array( 'password.strength_mismatch', __( 'The two do not match', 'larkline-estates' ) ),
					);
					?>
					<span class="pencil-reveal" hidden>
						<?php foreach ( $larkline_strengths as $larkline_key => $larkline_word ) : ?>
							<span data-strength-label="<?php echo esc_attr( $larkline_key ); ?>"><?php
								larkline_text(
									$larkline_word[0],
									array(
										'label'      => __( 'Password screen: strength word', 'larkline-estates' ),
										'default'    => $larkline_word[1],
										'max_length' => 40,
									)
								);
							?></span>
						<?php endforeach; ?>
					</span>

					<p class="pcl-body-s pcl-detail-on-light">
						<?php
						larkline_text(
							'password.hint',
							array(
								'label'      => __( 'Password screen: hint', 'larkline-estates' ),
								'default'    => __( 'At least ten characters. A few words you will remember beats a short tangle you will not.', 'larkline-estates' ),
								'max_length' => 160,
							)
						);
						?>
					</p>
				</div>

				<?php /* Shown only once the script has generated some. Nothing here is required. */ ?>
				<div class="suggestions pcl-flex-column pcl-gap-12" data-suggestions hidden>
					<p class="pcl-body-s pcl-detail-on-light">
						<?php
						larkline_text(
							'password.suggest_intro',
							array(
								'label'      => __( 'Password screen: suggestions intro', 'larkline-estates' ),
								'default'    => __( 'Stuck for one? Take any of these, or ignore them.', 'larkline-estates' ),
								'max_length' => 120,
							)
						);
						?>
					</p>
					<ul class="suggestion-list pcl-flex-column pcl-gap-8" data-suggestion-list></ul>
					<button class="btn-plain" type="button" data-suggest-more>
						<?php
						larkline_text(
							'password.suggest_more',
							array(
								'label'      => __( 'Password screen: another set of suggestions', 'larkline-estates' ),
								'default'    => __( 'Show me different ones', 'larkline-estates' ),
								'max_length' => 40,
							)
						);
						?>
					</button>
				</div>

				<div class="field-group pcl-gap-8">
					<label class="field-label" for="larkline-new-password-repeat">
						<?php
						larkline_text(
							'password.field_repeat',
							array(
								'label'   => __( 'Password screen: repeat label', 'larkline-estates' ),
								'default' => __( 'Type it again', 'larkline-estates' ),
							)
						);
						?>
					</label>
					<input class="field" id="larkline-new-password-repeat" name="larkline_new_password_repeat"
						type="password" autocomplete="new-password" required minlength="10">
				</div>

				<div class="pcl-flex-row pcl-flex-wrap pcl-flex-align-center pcl-gap-16">
					<button class="pcl-btn-solid" type="submit">
						<?php
						larkline_text(
							'password.save',
							array(
								'label'      => __( 'Password screen: save button', 'larkline-estates' ),
								'default'    => __( 'Save my new password', 'larkline-estates' ),
								'max_length' => 40,
							)
						);
						?>
					</button>

					<?php if ( ! $larkline_forced ) : ?>
						<a class="pcl-text-link pcl-link-on-light" href="<?php echo esc_url( larkline_dashboard_link( 'dashboard' ) ); ?>">
							<?php
							larkline_text(
								'password.cancel',
								array(
									'label'      => __( 'Password screen: leave it link', 'larkline-estates' ),
									'default'    => __( 'Leave it as it is', 'larkline-estates' ),
									'max_length' => 40,
								)
							);
							?>
						</a>
					<?php endif; ?>
				</div>

				<p class="pcl-body-s pcl-detail-on-light">
					<?php
					larkline_text(
						'password.signout_note',
						array(
							'label'      => __( 'Password screen: note about other devices', 'larkline-estates' ),
							'default'    => __( 'Saving signs you out on your other devices. This one stays signed in.', 'larkline-estates' ),
							'max_length' => 160,
						)
					);
					?>
				</p>
			</form>

		<?php endif; ?>
	</section>
</main>
<?php
get_footer();
