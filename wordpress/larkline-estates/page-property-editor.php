<?php
/**
 * Template Name: Property editor
 *
 * One property on a header and detail screen: the property's own fields at
 * the top, its rooms as a list of detail rows underneath. The fields come
 * from the same definition the WordPress screen uses, so the two can never
 * drift apart, and the saving is done by the agent dashboard snippet.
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
$larkline_id    = isset( $_GET['property'] ) ? absint( $_GET['property'] ) : 0;
$larkline_home  = $larkline_id ? get_post( $larkline_id ) : null;
$larkline_owns  = ! $larkline_id || ( $larkline_may && larkline_dashboard_may_edit( $larkline_user, $larkline_id ) );
$larkline_saved = isset( $_GET['saved'] );
$larkline_snag  = isset( $_GET['problem'] ) ? sanitize_key( $_GET['problem'] ) : '';
$larkline_confirm = isset( $_GET['confirm'] ) && 'delete' === sanitize_key( $_GET['confirm'] );

if ( $larkline_id && ( ! $larkline_home || 'larkline_home' !== $larkline_home->post_type ) ) {
	$larkline_owns = false;
	$larkline_home = null;
}
?>
<main id="content">
	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-48 pcl-flex-column pcl-gap-32" aria-labelledby="editor-title">

		<?php
		larkline_breadcrumb(
			array(
				array(
					'label' => larkline_get_text( 'editor.breadcrumb', __( 'My properties', 'larkline-estates' ) ),
					'url'   => larkline_dashboard_link( 'dashboard' ),
				),
				array( 'label' => $larkline_home ? get_the_title( $larkline_home ) : __( 'New property', 'larkline-estates' ) ),
			)
		);
		?>

		<h1 id="editor-title" class="pcl-title-3 pcl-heading-on-light">
			<?php
			if ( $larkline_home ) {
				echo esc_html( get_the_title( $larkline_home ) );
			} else {
				larkline_text(
					'editor.new_title',
					array(
						'label'   => __( 'Editor: new property heading', 'larkline-estates' ),
						'default' => __( 'Add a property', 'larkline-estates' ),
					)
				);
			}
			?>
		</h1>

		<?php
		if ( ! $larkline_ready || ! $larkline_may ) :
			?>
			<p class="pcl-body-m pcl-body-on-light narrow">
				<?php
				larkline_text(
					'editor.no_access',
					array(
						'label'   => __( 'Editor: no access', 'larkline-estates' ),
						'default' => __( 'This account cannot edit properties. Ask the office to connect your login to your agent profile.', 'larkline-estates' ),
					)
				);
				?>
			</p>
			<?php
		elseif ( ! $larkline_owns ) :
			?>
			<p class="pcl-body-m pcl-body-on-light narrow">
				<?php
				larkline_text(
					'editor.not_yours',
					array(
						'label'   => __( 'Editor: not your property', 'larkline-estates' ),
						'default' => __( 'That property is not one of yours. Go back to your own list and pick one from there.', 'larkline-estates' ),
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
			$larkline_rooms = ( $larkline_home && function_exists( 'larkline_home_rooms' ) )
				? larkline_home_rooms( $larkline_home->ID )
				: array();
			$larkline_state = $larkline_home ? larkline_dashboard_state( $larkline_home ) : null;
			?>

			<?php if ( $larkline_saved ) : ?>
				<p class="form-note form-note--good pcl-body-m pcl-rounded-m pcl-pad-20" role="status">
					<?php
					larkline_text(
						'editor.saved',
						array(
							'label'   => __( 'Editor: saved message', 'larkline-estates' ),
							'default' => __( 'Saved.', 'larkline-estates' ),
						)
					);
					?>
				</p>
			<?php endif; ?>

			<?php if ( 'title' === $larkline_snag ) : ?>
				<p class="form-note form-note--snag pcl-body-m pcl-rounded-m pcl-pad-20" role="alert">
					<?php
					larkline_text(
						'editor.needs_title',
						array(
							'label'   => __( 'Editor: missing name', 'larkline-estates' ),
							'default' => __( 'A property needs a name before it can be saved. Nothing else was lost.', 'larkline-estates' ),
						)
					);
					?>
				</p>
			<?php endif; ?>

			<?php if ( $larkline_state ) : ?>
				<p class="pcl-flex-row pcl-flex-align-center pcl-gap-12">
					<span class="<?php echo esc_attr( $larkline_state['badge'] ); ?>"><?php echo esc_html( $larkline_state['label'] ); ?></span>
					<?php if ( 'publish' === $larkline_home->post_status ) : ?>
						<a class="pcl-text-link pcl-link-on-light pcl-body-s" href="<?php echo esc_url( (string) get_permalink( $larkline_home->ID ) ); ?>">
							<?php esc_html_e( 'See it on the site', 'larkline-estates' ); ?>
						</a>
					<?php endif; ?>
				</p>
			<?php endif; ?>

			<?php if ( $larkline_confirm && $larkline_home ) : ?>
				<div class="form-note form-note--snag pcl-rounded-m pcl-pad-32 pcl-flex-column pcl-gap-16" role="alertdialog" aria-labelledby="confirm-title">
					<h2 id="confirm-title" class="pcl-title-5 pcl-heading-on-light">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: name of the property */
								larkline_get_text( 'editor.delete_title', __( 'Delete %s?', 'larkline-estates' ) ),
								get_the_title( $larkline_home )
							)
						);
						?>
					</h2>
					<p class="pcl-body-m">
						<?php
						larkline_text(
							'editor.delete_explain',
							array(
								'label'   => __( 'Editor: delete explanation', 'larkline-estates' ),
								'default' => __( 'It moves to the WordPress trash, so the office can put it back. It comes off the site straight away.', 'larkline-estates' ),
							)
						);
						?>
					</p>
					<form class="pcl-flex-row pcl-flex-wrap pcl-flex-align-center pcl-gap-16" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="larkline_delete_property">
						<input type="hidden" name="property" value="<?php echo esc_attr( $larkline_home->ID ); ?>">
						<?php wp_nonce_field( 'larkline_property_delete', 'larkline_delete_nonce' ); ?>
						<button type="submit" class="pcl-btn-solid">
							<?php esc_html_e( 'Yes, move it to the trash', 'larkline-estates' ); ?>
						</button>
						<a class="pcl-text-link pcl-link-on-light" href="<?php echo esc_url( larkline_dashboard_link( 'editor', array( 'property' => $larkline_home->ID ) ) ); ?>">
							<?php esc_html_e( 'No, keep it', 'larkline-estates' ); ?>
						</a>
					</form>
				</div>
			<?php endif; ?>

			<form class="property-form pcl-flex-column pcl-gap-40" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="larkline_save_property">
				<input type="hidden" name="property" value="<?php echo esc_attr( $larkline_home ? $larkline_home->ID : 0 ); ?>">
				<?php wp_nonce_field( 'larkline_property_save', 'larkline_property_nonce' ); ?>

				<section class="form-section pcl-flex-column pcl-gap-20" aria-labelledby="section-name">
					<h2 id="section-name" class="form-section__title pcl-title-5 pcl-heading-on-light">
						<?php
						larkline_text(
							'editor.section.name',
							array(
								'label'   => __( 'Editor: name section', 'larkline-estates' ),
								'default' => __( 'The property', 'larkline-estates' ),
							)
						);
						?>
					</h2>

					<div class="form-row pcl-gap-16" style="--form-cols:1">
						<div class="form-field pcl-flex-column pcl-gap-4">
							<label class="form-label pcl-body-s" for="post_title">
								<?php esc_html_e( 'Name of the listing', 'larkline-estates' ); ?>
							</label>
							<span class="form-help pcl-body-s pcl-detail-on-light">
								<?php esc_html_e( 'How it reads on the site, such as Orange Avenue Ranch.', 'larkline-estates' ); ?>
							</span>
							<input class="form-input" type="text" id="post_title" name="post_title" required value="<?php echo esc_attr( $larkline_home ? $larkline_home->post_title : '' ); ?>">
						</div>
					</div>

					<div class="form-row pcl-gap-16" style="--form-cols:1">
						<div class="form-field pcl-flex-column pcl-gap-4">
							<label class="form-label pcl-body-s" for="post_content">
								<?php esc_html_e( 'Description', 'larkline-estates' ); ?>
							</label>
							<span class="form-help pcl-body-s pcl-detail-on-light">
								<?php esc_html_e( 'A few paragraphs about the house, in your own words.', 'larkline-estates' ); ?>
							</span>
							<textarea class="form-input" id="post_content" name="post_content" rows="8"><?php echo esc_textarea( $larkline_home ? $larkline_home->post_content : '' ); ?></textarea>
						</div>
					</div>
				</section>

				<?php foreach ( larkline_dashboard_header_groups() as $larkline_group ) : ?>
					<section class="form-section pcl-flex-column pcl-gap-20">
						<h2 class="form-section__title pcl-title-5 pcl-heading-on-light">
							<?php echo esc_html( $larkline_group['title'] ); ?>
						</h2>

						<?php
						$larkline_fields = larkline_home_field_list();

						foreach ( $larkline_group['rows'] as $larkline_row_def ) :
							?>
							<div class="form-row pcl-gap-16" style="--form-cols:<?php echo (int) $larkline_row_def['cols']; ?>">
								<?php
								foreach ( $larkline_row_def['fields'] as $larkline_key ) {
									if ( isset( $larkline_fields[ $larkline_key ] ) ) {
										larkline_form_field(
											$larkline_home ? $larkline_home->ID : 0,
											$larkline_key,
											$larkline_fields[ $larkline_key ]
										);
									}
								}
								?>
							</div>
						<?php endforeach; ?>
					</section>
				<?php endforeach; ?>

				<section class="form-section pcl-flex-column pcl-gap-20" aria-labelledby="section-rooms">
					<h2 id="section-rooms" class="form-section__title pcl-title-5 pcl-heading-on-light">
						<?php
						larkline_text(
							'editor.section.rooms',
							array(
								'label'   => __( 'Editor: rooms section', 'larkline-estates' ),
								'default' => __( 'Rooms', 'larkline-estates' ),
							)
						);
						?>
					</h2>

					<p class="form-help pcl-body-s pcl-detail-on-light">
						<?php
						larkline_text(
							'editor.rooms_help',
							array(
								'label'   => __( 'Editor: rooms help', 'larkline-estates' ),
								'default' => __( 'One row per room. Each is a stop in the virtual tour, and the ones given a place on the plan light up when a visitor points at them. With no rooms there is no tour link.', 'larkline-estates' ),
							)
						);
						?>
					</p>

					<div class="room-list" data-room-repeater data-name="_larkline_rooms" data-max="20">
						<input type="hidden" name="_larkline_rooms_present" value="1">

						<ul class="room-rows pcl-flex-column pcl-gap-12" data-room-rows>
							<?php foreach ( $larkline_rooms as $larkline_index => $larkline_room ) : ?>
								<?php larkline_form_room_row( $larkline_index, $larkline_room ); ?>
							<?php endforeach; ?>
						</ul>

						<p class="room-empty pcl-body-s pcl-detail-on-light"<?php echo $larkline_rooms ? ' hidden' : ''; ?> data-room-empty>
							<?php esc_html_e( 'No rooms yet. Add one to show the virtual tour link on this listing.', 'larkline-estates' ); ?>
						</p>

						<p class="pcl-flex-row pcl-flex-align-center pcl-gap-12">
							<button type="button" class="pcl-btn-outline" data-room-add>
								<?php esc_html_e( 'Add a room', 'larkline-estates' ); ?>
							</button>
							<button type="button" class="pcl-text-link pcl-link-on-light pcl-body-s" data-room-undo hidden>
								<?php esc_html_e( 'Undo delete', 'larkline-estates' ); ?>
							</button>
						</p>

						<template data-room-template><?php larkline_form_room_row( -1 ); ?></template>
					</div>
				</section>

				<div class="form-actions pcl-flex-row pcl-flex-wrap pcl-flex-align-center pcl-gap-16">
					<button type="submit" class="pcl-btn-solid">
						<?php
						larkline_text(
							'editor.save',
							array(
								'label'   => __( 'Editor: save button', 'larkline-estates' ),
								'default' => __( 'Save property', 'larkline-estates' ),
							)
						);
						?>
					</button>
					<a class="pcl-text-link pcl-link-on-light" href="<?php echo esc_url( larkline_dashboard_link( 'dashboard' ) ); ?>">
						<?php esc_html_e( 'Back to my properties', 'larkline-estates' ); ?>
					</a>
					<?php if ( $larkline_home && ! $larkline_confirm ) : ?>
						<a class="delete-link pcl-text-link pcl-body-s" href="<?php echo esc_url( larkline_dashboard_link( 'editor', array( 'property' => $larkline_home->ID, 'confirm' => 'delete' ) ) ); ?>">
							<?php esc_html_e( 'Delete this property', 'larkline-estates' ); ?>
						</a>
					<?php endif; ?>
					<?php if ( ! $larkline_home ) : ?>
						<span class="pcl-body-s pcl-detail-on-light">
							<?php
							larkline_text(
								'editor.draft_note',
								array(
									'label'   => __( 'Editor: draft note', 'larkline-estates' ),
									'default' => __( 'A new property is saved as a draft for the office to look over.', 'larkline-estates' ),
								)
							);
							?>
						</span>
					<?php endif; ?>
				</div>
			</form>
		<?php endif; ?>
	</section>
</main>
<?php
get_footer();
