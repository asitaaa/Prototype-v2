<?php
/**
 * Template Name: My properties
 *
 * An agent's own dashboard. Everything on it belongs to WordPress: the
 * properties, their status and when they were last touched. Only the labels
 * around them are Pencilino fields, and they read the same for every agent.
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
$larkline_ready = larkline_has_dashboard() && larkline_has_homes();
$larkline_may   = $larkline_ready && larkline_dashboard_user_may_use( $larkline_user );
?>
<main id="content">
	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-l pcl-pad-tb-48 pcl-flex-column pcl-gap-32" aria-labelledby="dash-title">

		<div class="dash-head pcl-flex-row pcl-flex-wrap pcl-flex-align-end pcl-flex-justify-between pcl-gap-24">
			<div class="pcl-flex-column pcl-gap-12">
				<p class="pcl-sub-title pcl-subtitle-on-light">
					<?php
					larkline_text(
						'dashboard.label',
						array(
							'label'   => __( 'Dashboard: label', 'larkline-estates' ),
							'default' => __( 'Your desk', 'larkline-estates' ),
						)
					);
					?>
				</p>
				<h1 id="dash-title" class="pcl-title-2 pcl-heading-on-light">
					<?php
					larkline_text(
						'dashboard.title',
						array(
							'label'   => __( 'Dashboard: heading', 'larkline-estates' ),
							'default' => __( 'My properties', 'larkline-estates' ),
						)
					);
					?>
				</h1>
			</div>

			<?php if ( $larkline_may ) : ?>
				<a class="pcl-btn-solid" href="<?php echo esc_url( larkline_dashboard_link( 'editor' ) ); ?>">
					<?php
					larkline_text(
						'dashboard.add',
						array(
							'label'   => __( 'Dashboard: add button', 'larkline-estates' ),
							'default' => __( 'Add a property', 'larkline-estates' ),
						)
					);
					?>
				</a>
			<?php endif; ?>
		</div>

		<?php if ( isset( $_GET['password'] ) && 'changed' === sanitize_key( $_GET['password'] ) ) : ?>
			<p class="form-note form-note--good pcl-body-m pcl-rounded-m pcl-pad-20 narrow" role="status">
				<?php
				larkline_text(
					'dashboard.password_changed',
					array(
						'label'   => __( 'Dashboard: password changed', 'larkline-estates' ),
						'default' => __( 'Your new password is set. Your other devices have been signed out.', 'larkline-estates' ),
					)
				);
				?>
			</p>
		<?php endif; ?>

		<?php if ( isset( $_GET['deleted'] ) ) : ?>
			<p class="form-note form-note--good pcl-body-m pcl-rounded-m pcl-pad-20 narrow" role="status">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: name of the property */
						larkline_get_text( 'dashboard.deleted', __( '%s is in the trash. The office can put it back from WordPress.', 'larkline-estates' ) ),
						sanitize_text_field( wp_unslash( $_GET['deleted'] ) )
					)
				);
				?>
			</p>
		<?php endif; ?>

		<?php if ( isset( $_GET['problem'] ) && 'delete' === sanitize_key( $_GET['problem'] ) ) : ?>
			<p class="form-note form-note--snag pcl-body-m pcl-rounded-m pcl-pad-20 narrow" role="alert">
				<?php
				larkline_text(
					'dashboard.delete_failed',
					array(
						'label'   => __( 'Dashboard: delete failed', 'larkline-estates' ),
						'default' => __( 'That property could not be moved to the trash. Nothing has changed.', 'larkline-estates' ),
					)
				);
				?>
			</p>
		<?php endif; ?>

		<?php
		if ( ! $larkline_ready ) :
			?>
			<p class="pcl-body-m pcl-body-on-light narrow">
				<?php esc_html_e( 'The properties collection is switched off at the moment, so there is nothing to show here.', 'larkline-estates' ); ?>
			</p>
			<?php
		elseif ( ! $larkline_may ) :
			?>
			<p class="pcl-body-m pcl-body-on-light narrow">
				<?php larkline_dashboard_blocked_text( larkline_dashboard_why_blocked( $larkline_user ) ); ?>
			</p>
			<?php
		else :
			$larkline_properties = larkline_dashboard_properties( $larkline_user );
			$larkline_live       = 0;
			$larkline_waiting    = 0;

			foreach ( $larkline_properties as $larkline_row ) {
				if ( 'publish' === $larkline_row->post_status ) {
					++$larkline_live;
				} else {
					++$larkline_waiting;
				}
			}
			?>

			<ul class="key-facts pcl-gap-12">
				<?php
				$larkline_counts = array(
					array( (string) count( $larkline_properties ), 'dashboard.count.all', __( 'Properties in all', 'larkline-estates' ) ),
					array( (string) $larkline_live, 'dashboard.count.live', __( 'Live on the site', 'larkline-estates' ) ),
					array( (string) $larkline_waiting, 'dashboard.count.waiting', __( 'Drafts, not visible yet', 'larkline-estates' ) ),
				);

				foreach ( $larkline_counts as $larkline_count ) :
					?>
					<li class="pcl-bg-light-2 pcl-rounded-m pcl-pad-20 pcl-flex-column pcl-gap-4">
						<span class="pcl-title-4 pcl-use-heading-font pcl-heading-on-light"><?php echo esc_html( $larkline_count[0] ); ?></span>
						<span class="pcl-body-s pcl-detail-on-light">
							<?php
							larkline_text(
								$larkline_count[1],
								array(
									'label'   => __( 'Dashboard count label', 'larkline-estates' ),
									'default' => $larkline_count[2],
								)
							);
							?>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>

			<?php if ( ! $larkline_properties ) : ?>
				<p class="pcl-body-m pcl-body-on-light narrow">
					<?php
					larkline_text(
						'dashboard.empty',
						array(
							'label'   => __( 'Dashboard: nothing yet', 'larkline-estates' ),
							'default' => __( 'Nothing here yet. Add your first property and it will be saved as a draft for the office to look over.', 'larkline-estates' ),
						)
					);
					?>
				</p>
			<?php else : ?>
				<ul class="dash-list pcl-flex-column pcl-gap-12">
					<?php
					foreach ( $larkline_properties as $larkline_row ) :
						$larkline_state = larkline_dashboard_state( $larkline_row );
						$larkline_price = larkline_home_price( $larkline_row->ID );
						$larkline_size  = array_filter(
							array(
								larkline_meta( $larkline_row->ID, 'beds' ) ? larkline_meta( $larkline_row->ID, 'beds' ) . ' ' . __( 'bed', 'larkline-estates' ) : '',
								larkline_meta( $larkline_row->ID, 'baths' ) ? larkline_meta( $larkline_row->ID, 'baths' ) . ' ' . __( 'bath', 'larkline-estates' ) : '',
								larkline_meta( $larkline_row->ID, 'sqft' ) ? number_format_i18n( (float) larkline_meta( $larkline_row->ID, 'sqft' ) ) . ' ' . __( 'sq ft', 'larkline-estates' ) : '',
							)
						);
						?>
						<li class="dash-row pcl-gap-16 pcl-rounded-m">
							<div class="pcl-flex-column pcl-gap-4">
								<a class="dash-row__title pcl-title-5 pcl-heading-on-light" href="<?php echo esc_url( larkline_dashboard_link( 'editor', array( 'property' => $larkline_row->ID ) ) ); ?>">
									<?php echo esc_html( get_the_title( $larkline_row->ID ) ); ?>
								</a>
								<?php if ( $larkline_size ) : ?>
									<span class="pcl-body-s pcl-detail-on-light"><?php echo esc_html( implode( ' · ', $larkline_size ) ); ?></span>
								<?php endif; ?>
							</div>

							<span class="<?php echo esc_attr( $larkline_state['badge'] ); ?>"><?php echo esc_html( $larkline_state['label'] ); ?></span>

							<span class="pcl-body-m pcl-heading-on-light"><?php echo esc_html( $larkline_price ); ?></span>

							<span class="pcl-body-s pcl-detail-on-light">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: how long ago, such as 2 days */
										__( 'Edited %s ago', 'larkline-estates' ),
										human_time_diff( (int) get_post_modified_time( 'U', true, $larkline_row->ID ) )
									)
								);
								?>
							</span>

							<span class="dash-row__actions pcl-flex-row pcl-gap-12">
								<a class="pcl-text-link pcl-link-on-light" href="<?php echo esc_url( larkline_dashboard_link( 'editor', array( 'property' => $larkline_row->ID ) ) ); ?>">
									<?php esc_html_e( 'Edit', 'larkline-estates' ); ?>
								</a>
								<?php if ( 'publish' === $larkline_row->post_status ) : ?>
									<a class="pcl-text-link pcl-link-on-light" href="<?php echo esc_url( (string) get_permalink( $larkline_row->ID ) ); ?>">
										<?php esc_html_e( 'View', 'larkline-estates' ); ?>
									</a>
								<?php endif; ?>
								<a class="delete-link pcl-text-link" href="<?php echo esc_url( larkline_dashboard_link( 'editor', array( 'property' => $larkline_row->ID, 'confirm' => 'delete' ) ) ); ?>">
									<?php esc_html_e( 'Delete', 'larkline-estates' ); ?>
								</a>
							</span>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		<?php endif; ?>
	</section>
</main>
<?php
get_footer();
