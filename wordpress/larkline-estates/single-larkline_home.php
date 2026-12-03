<?php
/**
 * One home for sale.
 *
 * Almost everything here belongs to WordPress: the listing is a post, its
 * details are its fields, and its agent is another post. Only the labels
 * around those values are static site content, so those are Pencilino fields
 * shared by every listing.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

get_header( null, array( 'solid' => true ) );

while ( have_posts() ) :
	the_post();

	$home_id   = get_the_ID();
	$edit      = larkline_edit_url( $home_id );
	$status    = larkline_home_status( $home_id );
	$price     = larkline_home_price( $home_id );
	$area      = larkline_service_areas( $home_id );
	$crossing  = larkline_meta( $home_id, 'cross_streets' );
	$kind      = larkline_meta( $home_id, 'kind' );
	$zip       = larkline_meta( $home_id, 'zip' );
	$beds      = larkline_meta( $home_id, 'beds' );
	$baths     = larkline_meta( $home_id, 'baths' );
	$sqft      = larkline_meta( $home_id, 'sqft' );
	$style     = larkline_meta( $home_id, 'style' );
	$features  = array_filter( array_map( 'trim', explode( "\n", (string) larkline_meta( $home_id, 'features' ) ) ) );
	$around    = array_filter( array_map( 'trim', explode( "\n", (string) larkline_meta( $home_id, 'around' ) ) ) );
	$note      = larkline_meta( $home_id, 'agent_note' );
	$rooms     = function_exists( 'larkline_home_rooms' ) ? larkline_home_rooms( $home_id ) : array();
	$spots     = array_filter( $rooms, 'larkline_room_has_spot' );
	$plan_rest_id = has_post_thumbnail( $home_id ) ? (int) get_post_thumbnail_id( $home_id ) : ( $rooms ? (int) $rooms[0]['image'] : 0 );
	$plan_id   = (int) larkline_meta( $home_id, 'floor_plan', 0 );
	$plan_note = larkline_meta( $home_id, 'floor_plan_note' );
	$gallery   = array_filter( array_map( 'absint', explode( ',', (string) larkline_meta( $home_id, 'gallery' ) ) ) );
	$street    = larkline_meta( $home_id, 'street' );
	$mls       = larkline_meta( $home_id, 'mls' );
	$listed    = larkline_meta( $home_id, 'listed' );
	$lot       = larkline_meta( $home_id, 'lot_sqft' );
	$built     = larkline_meta( $home_id, 'year_built' );
	$stories   = larkline_meta( $home_id, 'stories' );
	$garage    = larkline_meta( $home_id, 'garage' );
	$hoa       = larkline_meta( $home_id, 'hoa' );
	$taxes     = larkline_meta( $home_id, 'taxes' );
	$open_house = larkline_meta( $home_id, 'open_house' );
	$agent     = larkline_home_agent( $home_id );
	$whatsapp  = $agent ? larkline_meta( $agent->ID, 'whatsapp' ) : '';
	$phone     = $agent ? larkline_meta( $agent->ID, 'phone' ) : '';
	$email     = $agent ? larkline_meta( $agent->ID, 'email' ) : '';

	if ( has_post_thumbnail( $home_id ) ) {
		array_unshift( $gallery, (int) get_post_thumbnail_id( $home_id ) );
	}

	$gallery = array_slice( array_unique( $gallery ), 0, 5 );
	?>

	<main id="content">

		<section data-header="light" class="pcl-bg-light-1 pcl-boxed-l pcl-pad-tb-40 pcl-flex-column pcl-gap-32" aria-labelledby="home-title">
			<?php
			larkline_breadcrumb(
				array(
					array(
						'label' => larkline_get_text( 'property.labels.breadcrumb_homes', __( 'Homes for sale', 'larkline-estates' ) ),
						'url'   => get_post_type_archive_link( 'larkline_home' ),
					),
					array( 'label' => get_the_title() ),
				)
			);
			?>

			<div class="pcl-flex-row pcl-flex-wrap pcl-flex-align-end pcl-flex-justify-between pcl-gap-24">
				<div class="pcl-flex-column pcl-gap-12">
					<div class="status-line pcl-gap-12">
						<?php
						larkline_region_open( 'wordpress', $edit, 'name:_larkline_status', __( 'Listing status', 'larkline-estates' ) );
						printf( '<span class="pcl-badge-1">%s</span>', esc_html( $status['label'] ) );
						larkline_region_close();

						larkline_region_open( 'wordpress', $edit, 'name:_larkline_kind,name:_larkline_zip', __( 'Type and place', 'larkline-estates' ) );
						printf( '<span class="pcl-body-s pcl-detail-on-light">%s</span>', esc_html( trim( implode( ' · ', array_filter( array( $kind, trim( $area . ' ' . $zip ) ) ) ) ) ) );
						larkline_region_close();
						?>
					</div>

					<?php
					larkline_region_open( 'wordpress', $edit, 'title', __( 'Listing name', 'larkline-estates' ) );
					the_title( '<h1 id="home-title" class="pcl-title-2 pcl-heading-on-light">', '</h1>' );
					larkline_region_close();
					?>

					<?php
					if ( $crossing ) {
						larkline_region_open( 'wordpress', $edit, 'name:_larkline_cross_streets', __( 'Location', 'larkline-estates' ) );
						printf( '<p class="pcl-body-l pcl-body-on-light">%s</p>', esc_html( $crossing ) );
						larkline_region_close();
					}
					?>
				</div>

				<?php
				if ( '' !== $price ) {
					larkline_region_open( 'wordpress', $edit, 'name:_larkline_price', __( 'Asking price', 'larkline-estates' ) );
					printf( '<p class="pcl-title-3 pcl-use-heading-font pcl-heading-on-light">%s</p>', esc_html( $price ) );
					larkline_region_close();
				}
				?>
			</div>

			<?php if ( $gallery ) : ?>
				<ul class="gallery pcl-gap-12">
					<?php foreach ( $gallery as $index => $attachment_id ) : ?>
						<li>
							<div class="photo-frame">
								<?php
								larkline_region_open(
									'wordpress',
									$edit,
									0 === $index ? 'featured_image' : 'name:_larkline_gallery',
									__( 'Listing photo', 'larkline-estates' )
								);
								echo wp_get_attachment_image(
									$attachment_id,
									'larkline-gallery',
									false,
									array( 'loading' => 0 === $index ? 'eager' : 'lazy' )
								);
								larkline_region_close();
								?>
							</div>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</section>

		<section data-header="light" class="pcl-bg-light-1 pcl-boxed-l pcl-pad-tb-48" aria-label="<?php esc_attr_e( 'About this home', 'larkline-estates' ); ?>">
			<div class="property-layout pcl-gap-40">

				<div class="pcl-flex-column pcl-gap-40">

					<ul class="key-facts pcl-gap-12">
						<?php
						$larkline_key_facts = array(
							array( $beds, 'property.labels.beds', __( 'Bedrooms', 'larkline-estates' ), 'name:_larkline_beds' ),
							array( $baths, 'property.labels.baths', __( 'Bathrooms', 'larkline-estates' ), 'name:_larkline_baths' ),
							array( $sqft ? number_format_i18n( (float) $sqft ) : '', 'property.labels.sqft', __( 'Square feet', 'larkline-estates' ), 'name:_larkline_sqft' ),
							array( $style, 'property.labels.style', __( 'Style of home', 'larkline-estates' ), 'name:_larkline_style' ),
						);

						foreach ( $larkline_key_facts as $larkline_fact ) :
							if ( '' === (string) $larkline_fact[0] ) {
								continue;
							}
							?>
							<li class="pcl-bg-light-2 pcl-rounded-m pcl-pad-20 pcl-flex-column pcl-gap-4">
								<?php
								larkline_region_open( 'wordpress', $edit, $larkline_fact[3], __( 'Listing detail', 'larkline-estates' ) );
								printf( '<span class="pcl-title-4 pcl-use-heading-font pcl-heading-on-light">%s</span>', esc_html( $larkline_fact[0] ) );
								larkline_region_close();
								?>
								<span class="pcl-body-s pcl-detail-on-light">
									<?php
									larkline_text(
										$larkline_fact[1],
										array(
											'label'   => __( 'Property label', 'larkline-estates' ),
											'default' => $larkline_fact[2],
										)
									);
									?>
								</span>
							</li>
						<?php endforeach; ?>
					</ul>

					<?php if ( get_the_content() ) : ?>
						<div class="entry-content pcl-flex-column pcl-gap-20 pcl-body-on-light">
							<?php
							larkline_region_open( 'wordpress', $edit, 'content', __( 'Listing description', 'larkline-estates' ) );
							the_content();
							larkline_region_close();
							?>
						</div>
					<?php endif; ?>

					<?php
					$larkline_details = array(
						array( $street, 'property.details.street', __( 'Address', 'larkline-estates' ), 'name:_larkline_street' ),
						array( $built, 'property.details.built', __( 'Year built', 'larkline-estates' ), 'name:_larkline_year_built' ),
						array( $lot ? number_format_i18n( (float) $lot ) . ' ' . larkline_get_text( 'property.details.sqft_unit', __( 'sq ft', 'larkline-estates' ) ) : '', 'property.details.lot', __( 'Lot size', 'larkline-estates' ), 'name:_larkline_lot_sqft' ),
						array( $stories, 'property.details.stories', __( 'Stories', 'larkline-estates' ), 'name:_larkline_stories' ),
						array( $garage, 'property.details.garage', __( 'Parking', 'larkline-estates' ), 'name:_larkline_garage' ),
						array( '' !== (string) $hoa ? '$' . number_format_i18n( (float) $hoa ) . ' ' . larkline_get_text( 'property.details.per_month', __( 'a month', 'larkline-estates' ) ) : '', 'property.details.hoa', __( 'HOA dues', 'larkline-estates' ), 'name:_larkline_hoa' ),
						array( '' !== (string) $taxes ? '$' . number_format_i18n( (float) $taxes ) . ' ' . larkline_get_text( 'property.details.per_year', __( 'a year', 'larkline-estates' ) ) : '', 'property.details.taxes', __( 'Property tax', 'larkline-estates' ), 'name:_larkline_taxes' ),
						array( $open_house, 'property.details.open_house', __( 'Next open house', 'larkline-estates' ), 'name:_larkline_open_house' ),
						array( $mls, 'property.details.mls', __( 'MLS number', 'larkline-estates' ), 'name:_larkline_mls' ),
						array( $listed ? date_i18n( get_option( 'date_format' ), strtotime( (string) $listed ) ) : '', 'property.details.listed', __( 'Listed on', 'larkline-estates' ), 'name:_larkline_listed' ),
					);

					$larkline_details = array_values(
						array_filter(
							$larkline_details,
							function ( $row ) {
								return '' !== (string) $row[0];
							}
						)
					);

					if ( $larkline_details ) :
						?>
						<div class="pcl-flex-column pcl-gap-20">
							<h2 class="pcl-title-5 pcl-heading-on-light">
								<?php
								larkline_text(
									'property.labels.details',
									array(
										'label'   => __( 'Property: details heading', 'larkline-estates' ),
										'default' => __( 'The particulars', 'larkline-estates' ),
									)
								);
								?>
							</h2>
							<dl class="particulars pcl-gap-20 pcl-body-m pcl-body-on-light">
								<?php foreach ( $larkline_details as $larkline_detail ) : ?>
									<div class="particulars__row pcl-flex-column pcl-gap-4">
										<dt class="pcl-body-s pcl-detail-on-light">
											<?php
											larkline_text(
												$larkline_detail[1],
												array(
													'label'   => __( 'Property detail label', 'larkline-estates' ),
													'default' => $larkline_detail[2],
												)
											);
											?>
										</dt>
										<?php larkline_region_open( 'wordpress', $edit, $larkline_detail[3], __( 'Listing detail', 'larkline-estates' ) ); ?>
										<dd class="pcl-body-m pcl-heading-on-light"><?php echo esc_html( $larkline_detail[0] ); ?></dd>
										<?php larkline_region_close(); ?>
									</div>
								<?php endforeach; ?>
							</dl>
						</div>
					<?php endif; ?>

					<?php if ( $features ) : ?>
						<div class="pcl-flex-column pcl-gap-20">
							<h2 class="pcl-title-5 pcl-heading-on-light">
								<?php
								larkline_text(
									'property.labels.features',
									array(
										'label'   => __( 'Property: features heading', 'larkline-estates' ),
										'default' => __( 'Inside and out', 'larkline-estates' ),
									)
								);
								?>
							</h2>
							<?php larkline_region_open( 'wordpress', $edit, 'name:_larkline_features', __( 'Features', 'larkline-estates' ) ); ?>
							<ul class="feature-list pcl-gap-12 pcl-body-m pcl-body-on-light">
								<?php foreach ( $features as $feature ) : ?>
									<li><?php echo esc_html( $feature ); ?></li>
								<?php endforeach; ?>
							</ul>
							<?php larkline_region_close(); ?>
						</div>
					<?php endif; ?>

					<?php if ( $note && $agent ) : ?>
						<figure class="pcl-bg-light-2 pcl-rounded-l pcl-pad-32 pcl-flex-column pcl-gap-20">
							<p class="pcl-sub-title pcl-subtitle-on-light">
								<?php
								echo esc_html(
									sprintf(
										/* translators: %s: agent first name */
										larkline_get_text( 'property.labels.agent_note', __( '%s on this street', 'larkline-estates' ) ),
										strtok( get_the_title( $agent ), ' ' )
									)
								);
								?>
							</p>
							<?php
							larkline_region_open( 'wordpress', $edit, 'name:_larkline_agent_note', __( 'Agent note', 'larkline-estates' ) );
							printf( '<blockquote class="pcl-title-5 pcl-use-heading-font pcl-heading-on-light"><p>%s</p></blockquote>', esc_html( $note ) );
							larkline_region_close();
							?>
							<figcaption class="pcl-flex-row pcl-flex-align-center pcl-gap-12">
								<?php echo get_the_post_thumbnail( $agent->ID, 'larkline-avatar', array( 'class' => 'avatar-s', 'alt' => '', 'loading' => 'lazy' ) ); ?>
								<span class="pcl-body-s pcl-detail-on-light">
									<?php echo esc_html( trim( get_the_title( $agent ) . ', ' . larkline_meta( $agent->ID, 'role' ) ) ); ?>
								</span>
							</figcaption>
						</figure>
					<?php endif; ?>

					<?php if ( $around ) : ?>
						<div class="pcl-flex-column pcl-gap-20">
							<h2 class="pcl-title-5 pcl-heading-on-light">
								<?php
								larkline_text(
									'property.labels.around',
									array(
										'label'   => __( 'Property: neighbourhood heading', 'larkline-estates' ),
										'default' => __( 'Around the house', 'larkline-estates' ),
									)
								);
								?>
							</h2>
							<?php larkline_region_open( 'wordpress', $edit, 'name:_larkline_around', __( 'Around the house', 'larkline-estates' ) ); ?>
							<ul class="feature-list pcl-gap-12 pcl-body-m pcl-body-on-light">
								<?php foreach ( $around as $place ) : ?>
									<li><?php echo esc_html( $place ); ?></li>
								<?php endforeach; ?>
							</ul>
							<?php larkline_region_close(); ?>
						</div>
					<?php endif; ?>

					<?php if ( $plan_id ) : ?>
						<div class="pcl-flex-column pcl-gap-20">
							<h2 class="pcl-title-5 pcl-heading-on-light">
								<?php
								larkline_text(
									'property.labels.floor_plan',
									array(
										'label'   => __( 'Property: floor plan heading', 'larkline-estates' ),
										'default' => __( 'Floor plan', 'larkline-estates' ),
									)
								);
								?>
							</h2>
							<figure class="pcl-bg-light-2 pcl-rounded-l pcl-pad-24 pcl-flex-column pcl-gap-16">
								<div class="plan-layout pcl-gap-24"<?php echo $spots ? ' data-plan' : ''; ?>>
									<div class="plan-frame">
										<div class="plan-stage">
											<?php
											larkline_region_open( 'wordpress', $edit, 'name:_larkline_floor_plan', __( 'Floor plan', 'larkline-estates' ) );
											echo wp_get_attachment_image( $plan_id, 'large', false, array( 'class' => 'plan-image', 'loading' => 'lazy' ) );
											larkline_region_close();
											?>

											<?php if ( $spots ) : ?>
												<?php
												larkline_region_open( 'wordpress', $edit, 'name:_larkline_rooms', __( 'Rooms on the plan', 'larkline-estates' ) );
												?>
												<div class="plan-spots">
													<?php foreach ( $spots as $index => $room ) : ?>
														<button class="plan-spot" type="button" data-room="<?php echo esc_attr( $index ); ?>" data-src="<?php echo esc_url( (string) wp_get_attachment_image_url( $room['image'], 'larkline-card' ) ); ?>" data-label="<?php echo esc_attr( $room['label'] ); ?>" data-note="<?php echo esc_attr( $room['note'] ); ?>" style="<?php printf( 'left:%1$s%%;top:%2$s%%;width:%3$s%%;height:%4$s%%', esc_attr( $room['x'] ), esc_attr( $room['y'] ), esc_attr( $room['w'] ), esc_attr( $room['h'] ) ); ?>">
															<span class="visually-hidden"><?php echo esc_html( $room['label'] ); ?></span>
														</button>
													<?php endforeach; ?>
												</div>
												<?php larkline_region_close(); ?>
											<?php endif; ?>
										</div>
									</div>

									<?php if ( $spots ) : ?>
										<div class="plan-preview pcl-gap-20">
											<div class="plan-preview-media ratio-4-3 pcl-rounded-m">
												<?php
												echo wp_get_attachment_image(
													$plan_rest_id,
													'larkline-card',
													false,
													array( 'data-plan-img' => '1', 'loading' => 'lazy', 'decoding' => 'async' )
												);
												?>
											</div>
											<div class="plan-preview-copy pcl-flex-column pcl-gap-8">
												<p class="pcl-title-6 pcl-heading-on-light" data-plan-title>
													<?php
													larkline_text(
														'property.labels.plan_rest_title',
														array(
															'label'   => __( 'Property: floor plan preview title', 'larkline-estates' ),
															'default' => __( 'The whole house', 'larkline-estates' ),
														)
													);
													?>
												</p>
												<p class="pcl-body-s pcl-detail-on-light" data-plan-text aria-live="polite">
													<?php
													larkline_text(
														'property.labels.plan_rest_text',
														array(
															'label'   => __( 'Property: floor plan preview text', 'larkline-estates' ),
															'default' => __( 'Point at a room on the plan to see how that space could look once it is furnished.', 'larkline-estates' ),
														)
													);
													?>
												</p>
											</div>
										</div>
									<?php endif; ?>
								</div>

								<?php
								if ( $plan_note ) {
									larkline_region_open( 'wordpress', $edit, 'name:_larkline_floor_plan_note', __( 'Floor plan note', 'larkline-estates' ) );
									printf( '<figcaption class="pcl-body-s pcl-detail-on-light">%s</figcaption>', esc_html( $plan_note ) );
									larkline_region_close();
								}
								?>
							</figure>

						</div>
					<?php endif; ?>

					<?php if ( $rooms ) : ?>
						<p class="pcl-body-s pcl-body-on-light">
							<button class="pcl-text-link pcl-link-on-light tour-open" type="button" command="show-modal" commandfor="tour-dialog" data-tour-open>
						<?php larkline_icon( 'tour' ); ?>
						<?php
						larkline_text(
							'property.labels.virtual_tour_link',
							array(
								'label'   => __( 'Property: virtual tour link', 'larkline-estates' ),
								'default' => __( 'Walk through the house in a virtual tour', 'larkline-estates' ),
							)
						);
						?>
							</button>
						</p>
					<?php endif; ?>
				</div>

				<?php if ( $agent ) : ?>
					<aside class="agent-panel pcl-card pcl-pad-32 pcl-flex-column pcl-gap-24 pcl-shadow-m" aria-labelledby="agent-title">
						<div class="pcl-flex-row pcl-flex-align-center pcl-gap-16">
							<?php
							larkline_region_open( 'wordpress', larkline_edit_url( $agent->ID ), 'featured_image', __( 'Agent photo', 'larkline-estates' ) );
							echo get_the_post_thumbnail( $agent->ID, 'larkline-avatar', array( 'class' => 'avatar-m' ) );
							larkline_region_close();
							?>
							<div class="pcl-flex-column">
								<p class="pcl-body-s pcl-detail-on-light">
									<?php
									larkline_text(
										'property.labels.agent_intro',
										array(
											'label'   => __( 'Property: agent label', 'larkline-estates' ),
											'default' => __( 'Your agent for this home', 'larkline-estates' ),
										)
									);
									?>
								</p>
								<?php
								larkline_region_open( 'wordpress', larkline_edit_url( $agent->ID ), 'title', __( 'Agent name', 'larkline-estates' ) );
								printf(
									'<h2 id="agent-title" class="pcl-title-5 pcl-heading-on-light"><a class="agent-link" href="%1$s">%2$s</a></h2>',
									esc_url( (string) get_permalink( $agent->ID ) ),
									esc_html( get_the_title( $agent ) )
								);
								larkline_region_close();
								?>
							</div>
						</div>

						<?php
						larkline_richtext(
							'property.labels.agent_text',
							array(
								'label'   => __( 'Property: agent text', 'larkline-estates' ),
								'class'   => 'pcl-body-m pcl-body-on-light',
								'default' => __( 'Questions about this home? Message or call your agent directly. They answer themselves, no call center and no forms.', 'larkline-estates' ),
							)
						);
						?>

						<div class="panel-buttons pcl-gap-12">
							<?php if ( $whatsapp ) : ?>
								<a class="pcl-btn-solid" href="<?php echo esc_url( 'https://wa.me/' . preg_replace( '/[^\d]/', '', $whatsapp ) . '?text=' . rawurlencode( sprintf( /* translators: %s: listing name */ __( "Hi, I'm interested in %s.", 'larkline-estates' ), get_the_title() ) ) ); ?>">
									<?php larkline_icon( 'chat' ); ?>
									<?php
									echo esc_html(
										sprintf(
											/* translators: %s: agent first name */
											larkline_get_text( 'property.labels.whatsapp', __( 'WhatsApp %s', 'larkline-estates' ) ),
											strtok( get_the_title( $agent ), ' ' )
										)
									);
									?>
								</a>
							<?php endif; ?>

							<?php if ( $phone ) : ?>
								<?php larkline_region_open( 'wordpress', larkline_edit_url( $agent->ID ), 'name:_larkline_phone', __( 'Agent phone', 'larkline-estates' ) ); ?>
								<a class="pcl-btn-outline" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) ); ?>">
									<?php larkline_icon( 'phone' ); ?>
									<?php echo esc_html( sprintf( /* translators: %s: phone number */ larkline_get_text( 'property.labels.call', __( 'Call %s', 'larkline-estates' ) ), $phone ) ); ?>
								</a>
								<?php larkline_region_close(); ?>
							<?php endif; ?>
						</div>

						<?php if ( $email ) : ?>
							<?php larkline_region_open( 'wordpress', larkline_edit_url( $agent->ID ), 'name:_larkline_email', __( 'Agent email', 'larkline-estates' ) ); ?>
							<a class="pcl-text-link pcl-link-on-light pcl-body-s" href="<?php echo esc_url( 'mailto:' . $email . '?subject=' . rawurlencode( get_the_title() ) ); ?>">
								<?php echo esc_html( sprintf( /* translators: %s: email address */ larkline_get_text( 'property.labels.email', __( 'Or email %s', 'larkline-estates' ) ), $email ) ); ?>
							</a>
							<?php larkline_region_close(); ?>
						<?php endif; ?>
					</aside>
				<?php endif; ?>
			</div>
		</section>

		<?php
		$larkline_more = $agent ? larkline_agent_listings(
			$agent->ID,
			array(
				'limit'   => 3,
				'exclude' => array( $home_id ),
			)
		) : array();

		if ( $larkline_more ) :
			?>
			<section data-header="light" class="pcl-bg-light-2 pcl-boxed-l pcl-pad-tb-96 pcl-flex-column pcl-gap-40" aria-labelledby="more-title">
				<div class="pcl-flex-column pcl-gap-12">
					<p class="pcl-sub-title pcl-subtitle-on-light">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: agent first name */
								larkline_get_text( 'property.labels.more_label', __( 'More from %s', 'larkline-estates' ) ),
								strtok( get_the_title( $agent ), ' ' )
							)
						);
						?>
					</p>
					<h2 id="more-title" class="pcl-title-3 pcl-heading-on-light">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: list of cities */
								larkline_get_text( 'property.labels.more_title', __( 'Other homes in %s', 'larkline-estates' ) ),
								larkline_service_areas(
									$agent->ID,
									', ',
									/* translators: joins the last two city names in a sentence, as in "Cypress, La Palma and Buena Park". */
									_x( 'and', 'city list conjunction', 'larkline-estates' )
								)
							)
						);
						?>
					</h2>
				</div>
				<ul class="homes-grid pcl-gap-24">
					<?php foreach ( $larkline_more as $larkline_home ) : ?>
						<li class="reveal">
							<?php
							get_template_part(
								'template-parts/components/home-card',
								null,
								array(
									'home_id'    => $larkline_home->ID,
									'show_agent' => false,
								)
							);
							?>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>

		<section data-header="dark" class="pcl-bg-dark-1 pcl-boxed-m pcl-pad-tb-96 pcl-body-on-dark" aria-labelledby="seller-title">
			<div class="pcl-flex-row pcl-flex-wrap pcl-flex-align-center pcl-flex-justify-between pcl-gap-32">
				<div class="pcl-flex-column pcl-gap-12 narrow">
					<p class="pcl-sub-title pcl-subtitle-on-dark">
						<?php
						larkline_text(
							'property.labels.seller_subtitle',
							array(
								'label'   => __( 'Property: seller band label', 'larkline-estates' ),
								'default' => __( 'Own a home nearby?', 'larkline-estates' ),
							)
						);
						?>
					</p>
					<h2 id="seller-title" class="pcl-title-3 pcl-heading-on-dark">
						<?php
						larkline_text(
							'property.labels.seller_title',
							array(
								'label'      => __( 'Property: seller band heading', 'larkline-estates' ),
								'default'    => __( 'Find out what a home on a street like this is worth', 'larkline-estates' ),
								'max_length' => 100,
							)
						);
						?>
					</h2>
				</div>
				<?php
				larkline_button(
					'property.labels.seller_cta',
					array(
						'label'   => __( 'Property: seller band button', 'larkline-estates' ),
						'class'   => 'pcl-btn-solid',
						'default' => array(
							'text' => __( 'Ask what your home is worth', 'larkline-estates' ),
							'url'  => home_url( '/#valuation' ),
						),
						'after'   => '<svg class="icon icon-arrow" aria-hidden="true"><use href="#i-arrow"></use></svg>',
					)
				);
				?>
			</div>
		</section>
	</main>

	<?php if ( $rooms ) : ?>
		<?php $first = $rooms[0]; ?>
		<dialog class="tour-dialog" id="tour-dialog" closedby="any" aria-labelledby="tour-title">
			<div class="tour-head pcl-flex-row pcl-flex-align-center pcl-flex-justify-between pcl-gap-16">
				<div class="pcl-flex-column pcl-gap-4">
					<h2 id="tour-title" class="pcl-title-6 pcl-heading-on-light">
						<?php
						larkline_text(
							'property.labels.virtual_tour_heading',
							array(
								'label'   => __( 'Property: virtual tour heading', 'larkline-estates' ),
								'default' => __( 'Virtual tour', 'larkline-estates' ),
							)
						);
						?>
					</h2>
					<p class="pcl-body-s pcl-detail-on-light">
						<?php
						echo esc_html( get_the_title() ) . ' &#183; ';
						larkline_text(
							'property.labels.virtual_tour_hint',
							array(
								'label'   => __( 'Property: virtual tour hint', 'larkline-estates' ),
								'default' => __( 'pick a room to see it', 'larkline-estates' ),
							)
						);
						?>
					</p>
				</div>
				<button class="tour-close" type="button" autofocus command="close" commandfor="tour-dialog" data-tour-close aria-label="<?php echo esc_attr( larkline_get_text( 'property.labels.virtual_tour_close', __( 'Close the virtual tour', 'larkline-estates' ) ) ); ?>">
					<?php larkline_icon( 'close' ); ?>
				</button>
			</div>

			<div class="tour-stage" data-tour-stage>
				<?php
				larkline_region_open( 'wordpress', $edit, 'name:_larkline_tour', __( 'Virtual tour', 'larkline-estates' ) );
				echo wp_get_attachment_image(
					$first['image'],
					'full',
					false,
					array( 'class' => 'tour-photo', 'data-tour-photo' => '1', 'decoding' => 'async' )
				);
				larkline_region_close();
				?>
			</div>

			<div class="tour-foot pcl-flex-column pcl-gap-12">
				<?php if ( count( $rooms ) > 1 ) : ?>
					<ul class="tour-stops pcl-flex-row pcl-flex-wrap pcl-gap-8">
						<?php foreach ( $rooms as $index => $stop ) : ?>
							<li>
								<button class="tour-stop" type="button" data-tour-stop="<?php echo esc_attr( $index ); ?>" data-src="<?php echo esc_url( (string) wp_get_attachment_image_url( $stop['image'], 'full' ) ); ?>" data-alt="<?php echo esc_attr( (string) get_post_meta( $stop['image'], '_wp_attachment_image_alt', true ) ); ?>"<?php echo 0 === $index ? ' data-active="true"' : ''; ?>>
									<?php echo esc_html( '' !== $stop['label'] ? $stop['label'] : sprintf( /* translators: %d: stop number */ __( 'Stop %d', 'larkline-estates' ), $index + 1 ) ); ?>
								</button>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<p class="pcl-body-s pcl-detail-on-light">
					<?php
					larkline_text(
						'property.labels.virtual_tour_note',
						array(
							'label'   => __( 'Property: virtual tour note', 'larkline-estates' ),
							'default' => __( 'Room photos supplied by the seller.', 'larkline-estates' ),
						)
					);
					?>
				</p>
			</div>
		</dialog>
	<?php endif; ?>

	<?php if ( $agent && ( $whatsapp || $phone ) ) : ?>
		<div class="contact-bar pcl-boxed-full pcl-pad-tb-12 pcl-gap-12" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: agent name */ __( 'Contact %s', 'larkline-estates' ), get_the_title( $agent ) ) ); ?>">
			<?php if ( $whatsapp ) : ?>
				<a class="pcl-btn-solid" href="<?php echo esc_url( 'https://wa.me/' . preg_replace( '/[^\d]/', '', $whatsapp ) ); ?>">
					<?php larkline_icon( 'chat' ); ?><?php esc_html_e( 'WhatsApp', 'larkline-estates' ); ?>
				</a>
			<?php endif; ?>
			<?php if ( $phone ) : ?>
				<a class="pcl-btn-outline" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) ); ?>">
					<?php larkline_icon( 'phone' ); ?><?php esc_html_e( 'Call', 'larkline-estates' ); ?>
				</a>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<?php
endwhile;

get_footer();
