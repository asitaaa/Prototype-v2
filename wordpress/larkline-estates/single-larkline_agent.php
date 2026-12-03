<?php
/**
 * One agent.
 *
 * The agent is a WordPress record: their name, photo and story belong to the
 * post, their details to the fields on their screen, and their listings to
 * the properties that point at them. Only the labels around all of that are
 * Pencilino fields, and they are shared by every agent.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

get_header( null, array( 'solid' => true ) );

while ( have_posts() ) :
	the_post();

	$agent_id    = get_the_ID();
	$edit        = larkline_edit_url( $agent_id );
	$role        = larkline_meta( $agent_id, 'role' );
	$area        = larkline_service_areas( $agent_id );
	$phone       = larkline_meta( $agent_id, 'phone' );
	$whatsapp    = larkline_meta( $agent_id, 'whatsapp' );
	$email       = larkline_meta( $agent_id, 'email' );
	$license     = larkline_meta( $agent_id, 'license' );
	$since       = larkline_meta( $agent_id, 'since' );
	$languages   = larkline_meta( $agent_id, 'languages' );
	$instagram   = larkline_meta( $agent_id, 'instagram' );
	$linkedin    = larkline_meta( $agent_id, 'linkedin' );
	$area_note   = larkline_meta( $agent_id, 'area_note' );
	$specialties = array_filter( array_map( 'trim', explode( "\n", (string) larkline_meta( $agent_id, 'specialties' ) ) ) );
	$listings    = larkline_agent_listings( $agent_id );
	?>

	<main id="content">

		<section data-header="light" class="pcl-bg-light-1 pcl-boxed-l pcl-pad-tb-48 pcl-flex-column pcl-gap-32" aria-labelledby="agent-title">
			<?php
			larkline_breadcrumb(
				array(
					array(
						'label' => larkline_get_text( 'agent.labels.breadcrumb_home', __( 'Home', 'larkline-estates' ) ),
						'url'   => home_url( '/' ),
					),
					array( 'label' => get_the_title() ),
				)
			);
			?>

			<div class="agent-header pcl-gap-40">
				<div class="photo-frame ratio-4-5 pcl-rounded-m agent-portrait">
					<?php
					larkline_region_open( 'wordpress', $edit, 'featured_image', __( 'Agent photo', 'larkline-estates' ) );
					echo get_the_post_thumbnail( $agent_id, 'larkline-portrait', array( 'fetchpriority' => 'high' ) );
					larkline_region_close();
					?>
				</div>

				<div class="pcl-flex-column pcl-gap-24">
					<div class="pcl-flex-column pcl-gap-12">
						<?php if ( '' !== (string) $area ) : ?>
							<p class="pcl-sub-title pcl-subtitle-on-light">
								<?php
								larkline_region_open( 'wordpress', $edit, 'name:tax_input[larkline_area][]', __( 'Service areas', 'larkline-estates' ) );
								echo esc_html( $area );
								larkline_region_close();
								?>
							</p>
						<?php endif; ?>

						<?php
						larkline_region_open( 'wordpress', $edit, 'title', __( 'Agent name', 'larkline-estates' ) );
						printf( '<h1 id="agent-title" class="pcl-title-2 pcl-heading-on-light">%s</h1>', esc_html( get_the_title() ) );
						larkline_region_close();

						if ( '' !== (string) $role ) {
							larkline_region_open( 'wordpress', $edit, 'name:_larkline_role', __( 'Role', 'larkline-estates' ) );
							printf( '<p class="pcl-body-l pcl-body-on-light">%s</p>', esc_html( $role ) );
							larkline_region_close();
						}
						?>
					</div>

					<ul class="contact-list pcl-flex-row pcl-flex-wrap pcl-gap-20">
						<?php if ( '' !== (string) $phone ) : ?>
							<li>
								<?php larkline_region_open( 'wordpress', $edit, 'name:_larkline_phone', __( 'Agent phone', 'larkline-estates' ) ); ?>
								<a class="contact-link" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) ); ?>">
									<?php larkline_icon( 'phone' ); ?><?php echo esc_html( $phone ); ?>
								</a>
								<?php larkline_region_close(); ?>
							</li>
						<?php endif; ?>

						<?php if ( '' !== (string) $whatsapp ) : ?>
							<li>
								<?php larkline_region_open( 'wordpress', $edit, 'name:_larkline_whatsapp', __( 'Agent WhatsApp', 'larkline-estates' ) ); ?>
								<a class="contact-link" href="<?php echo esc_url( 'https://wa.me/' . preg_replace( '/[^\d]/', '', $whatsapp ) ); ?>">
									<?php larkline_icon( 'chat' ); ?><?php esc_html_e( 'WhatsApp', 'larkline-estates' ); ?>
								</a>
								<?php larkline_region_close(); ?>
							</li>
						<?php endif; ?>

						<?php if ( '' !== (string) $email ) : ?>
							<li>
								<?php larkline_region_open( 'wordpress', $edit, 'name:_larkline_email', __( 'Agent email', 'larkline-estates' ) ); ?>
								<a class="contact-link" href="<?php echo esc_url( 'mailto:' . $email ); ?>">
									<?php larkline_icon( 'mail' ); ?><?php echo esc_html( $email ); ?>
								</a>
								<?php larkline_region_close(); ?>
							</li>
						<?php endif; ?>

						<?php if ( '' !== (string) $instagram ) : ?>
							<li>
								<?php larkline_region_open( 'wordpress', $edit, 'name:_larkline_instagram', __( 'Agent Instagram', 'larkline-estates' ) ); ?>
								<a class="contact-link" href="<?php echo esc_url( $instagram ); ?>" rel="noopener">
									<?php esc_html_e( 'Instagram', 'larkline-estates' ); ?>
								</a>
								<?php larkline_region_close(); ?>
							</li>
						<?php endif; ?>

						<?php if ( '' !== (string) $linkedin ) : ?>
							<li>
								<?php larkline_region_open( 'wordpress', $edit, 'name:_larkline_linkedin', __( 'Agent LinkedIn', 'larkline-estates' ) ); ?>
								<a class="contact-link" href="<?php echo esc_url( $linkedin ); ?>" rel="noopener">
									<?php esc_html_e( 'LinkedIn', 'larkline-estates' ); ?>
								</a>
								<?php larkline_region_close(); ?>
							</li>
						<?php endif; ?>
					</ul>
				</div>
			</div>
		</section>

		<section data-header="light" class="pcl-bg-light-1 pcl-boxed-l pcl-pad-tb-48" aria-label="<?php esc_attr_e( 'About this agent', 'larkline-estates' ); ?>">
			<div class="property-layout pcl-gap-40">

				<div class="pcl-flex-column pcl-gap-40">
					<?php if ( get_the_content() ) : ?>
						<div class="entry-content pcl-flex-column pcl-gap-20 pcl-body-on-light">
							<?php
							larkline_region_open( 'wordpress', $edit, 'content', __( 'Agent story', 'larkline-estates' ) );
							the_content();
							larkline_region_close();
							?>
						</div>
					<?php endif; ?>

					<?php if ( '' !== (string) $area_note ) : ?>
						<figure class="pcl-bg-light-2 pcl-rounded-l pcl-pad-32 pcl-flex-column pcl-gap-20">
							<p class="pcl-sub-title pcl-subtitle-on-light">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: agent first name */
										larkline_get_text( 'agent.labels.area_note', __( '%s on these streets', 'larkline-estates' ) ),
										strtok( get_the_title(), ' ' )
									)
								);
								?>
							</p>
							<?php larkline_region_open( 'wordpress', $edit, 'name:_larkline_area_note', __( 'About these streets', 'larkline-estates' ) ); ?>
							<blockquote class="pcl-body-l pcl-body-on-light"><?php echo esc_html( $area_note ); ?></blockquote>
							<?php larkline_region_close(); ?>
						</figure>
					<?php endif; ?>

					<?php if ( $specialties ) : ?>
						<div class="pcl-flex-column pcl-gap-20">
							<h2 class="pcl-title-5 pcl-heading-on-light">
								<?php
								larkline_text(
									'agent.labels.specialties',
									array(
										'label'   => __( 'Agent: known for heading', 'larkline-estates' ),
										'default' => __( 'Known for', 'larkline-estates' ),
									)
								);
								?>
							</h2>
							<?php larkline_region_open( 'wordpress', $edit, 'name:_larkline_specialties', __( 'Known for', 'larkline-estates' ) ); ?>
							<ul class="feature-list pcl-gap-12 pcl-body-m pcl-body-on-light">
								<?php foreach ( $specialties as $specialty ) : ?>
									<li><?php echo esc_html( $specialty ); ?></li>
								<?php endforeach; ?>
							</ul>
							<?php larkline_region_close(); ?>
						</div>
					<?php endif; ?>
				</div>

				<?php
				$larkline_credentials = array(
					array( $since, 'agent.details.since', __( 'Working these streets since', 'larkline-estates' ), 'name:_larkline_since' ),
					array( $languages, 'agent.details.languages', __( 'Languages', 'larkline-estates' ), 'name:_larkline_languages' ),
					array( $license, 'agent.details.license', __( 'DRE licence', 'larkline-estates' ), 'name:_larkline_license' ),
					array( $listings ? (string) count( $listings ) : '', 'agent.details.listings', __( 'Homes on the market', 'larkline-estates' ), '' ),
				);

				$larkline_credentials = array_values(
					array_filter(
						$larkline_credentials,
						function ( $row ) {
							return '' !== (string) $row[0];
						}
					)
				);

				if ( $larkline_credentials ) :
					?>
					<aside class="agent-panel pcl-card pcl-pad-32 pcl-flex-column pcl-gap-24 pcl-shadow-m" aria-labelledby="credentials-title">
						<h2 id="credentials-title" class="pcl-title-5 pcl-heading-on-light">
							<?php
							larkline_text(
								'agent.labels.credentials',
								array(
									'label'   => __( 'Agent: details heading', 'larkline-estates' ),
									'default' => __( 'The short version', 'larkline-estates' ),
								)
							);
							?>
						</h2>
						<dl class="agent-facts pcl-gap-16">
							<?php foreach ( $larkline_credentials as $larkline_credential ) : ?>
								<div class="agent-facts__row pcl-flex-column pcl-gap-4">
									<dt class="pcl-body-s pcl-detail-on-light">
										<?php
										larkline_text(
											$larkline_credential[1],
											array(
												'label'   => __( 'Agent detail label', 'larkline-estates' ),
												'default' => $larkline_credential[2],
											)
										);
										?>
									</dt>
									<?php
									if ( '' !== $larkline_credential[3] ) {
										larkline_region_open( 'wordpress', $edit, $larkline_credential[3], __( 'Agent detail', 'larkline-estates' ) );
									}
									?>
									<dd class="pcl-body-m pcl-heading-on-light"><?php echo esc_html( $larkline_credential[0] ); ?></dd>
									<?php
									if ( '' !== $larkline_credential[3] ) {
										larkline_region_close();
									}
									?>
								</div>
							<?php endforeach; ?>
						</dl>
					</aside>
				<?php endif; ?>
			</div>
		</section>

		<?php if ( $listings ) : ?>
			<section data-header="light" class="pcl-bg-light-2 pcl-boxed-l pcl-pad-tb-96 pcl-flex-column pcl-gap-40" aria-labelledby="listings-title">
				<div class="pcl-flex-column pcl-gap-12">
					<p class="pcl-sub-title pcl-subtitle-on-light">
						<?php
						larkline_text(
							'agent.labels.listings_label',
							array(
								'label'   => __( 'Agent: listings label', 'larkline-estates' ),
								'default' => __( 'On the market', 'larkline-estates' ),
							)
						);
						?>
					</p>
					<h2 id="listings-title" class="pcl-title-3 pcl-heading-on-light">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: agent first name */
								larkline_get_text( 'agent.labels.listings_title', __( 'Homes %s is listing', 'larkline-estates' ) ),
								strtok( get_the_title(), ' ' )
							)
						);
						?>
					</h2>
				</div>
				<ul class="homes-grid pcl-gap-24">
					<?php foreach ( $listings as $larkline_listing ) : ?>
						<li class="reveal">
							<?php
							get_template_part(
								'template-parts/components/home-card',
								null,
								array(
									'home_id'    => $larkline_listing->ID,
									'show_agent' => false,
								)
							);
							?>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

	</main>

	<?php
endwhile;

get_footer();
