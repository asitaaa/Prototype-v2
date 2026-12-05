<?php
/**
 * The three-step valuation form.
 *
 * The markup and styling are the theme's. The handling (sending, saving and
 * the spam layers) is the "Larkline valuation form" snippet. The city list
 * comes from the service area taxonomy, so the cities are managed in one
 * place and never copied into Pencilino.
 *
 * Every label is real text in the HTML, including the ones only shown later,
 * so a translation plugin finds them and JavaScript only switches which one
 * is visible.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

$larkline_areas = taxonomy_exists( 'larkline_area' )
	? get_terms(
		array(
			'taxonomy'   => 'larkline_area',
			'hide_empty' => false,
		)
	)
	: array();

if ( is_wp_error( $larkline_areas ) ) {
	$larkline_areas = array();
}
?>
<form id="valuation" class="valuation-form pcl-card pcl-pad-32 pcl-flex-column pcl-gap-24 pcl-shadow-l"
	data-step="1" novalidate aria-labelledby="form-title">

	<div class="form-progress-wrap pcl-flex-column pcl-gap-12">
		<div class="pcl-flex-row pcl-flex-justify-between pcl-flex-align-center pcl-gap-12">
			<h3 id="form-title" class="pcl-title-5 pcl-heading-on-light">
				<?php
				larkline_text(
					'home.valuation.title',
					array(
						'label'   => __( 'Form: heading', 'larkline-estates' ),
						'default' => __( 'Free home valuation', 'larkline-estates' ),
					)
				);
				?>
			</h3>
			<span class="pcl-body-s pcl-detail-on-light" data-step-label>
				<?php
				larkline_text(
					'home.valuation.step_label',
					array(
						'label'      => __( 'Form: step counter (%s is the step number)', 'larkline-estates' ),
						'default'    => __( 'Step %s of 3', 'larkline-estates' ),
						'max_length' => 40,
					)
				);
				?>
			</span>
		</div>
		<div class="form-progress pcl-gap-8" aria-hidden="true">
			<span class="progress-step"></span><span class="progress-step"></span><span class="progress-step"></span>
		</div>
	</div>

	<fieldset class="form-step pcl-gap-20" data-for="1">
		<legend class="pcl-body-m pcl-body-on-light pcl-pad-tb-8">
			<?php
			larkline_text(
				'home.valuation.step1_legend',
				array(
					'label'   => __( 'Form: step 1 question', 'larkline-estates' ),
					'default' => __( 'Where is the home?', 'larkline-estates' ),
				)
			);
			?>
		</legend>

		<div class="field-group pcl-gap-8">
			<label class="field-label" for="f-street">
				<?php
				larkline_text(
					'home.valuation.street_label',
					array(
						'label'   => __( 'Form: street label', 'larkline-estates' ),
						'default' => __( 'Street address', 'larkline-estates' ),
					)
				);
				?>
			</label>
			<input class="field" id="f-street" name="street" autocomplete="street-address"
				placeholder="<?php echo esc_attr( larkline_get_text( 'home.valuation.street_hint', __( 'e.g. 5432 Orange Ave', 'larkline-estates' ) ) ); ?>" required>
			<p class="field-error pencil-reveal" id="e-street" hidden>
				<?php
				larkline_text(
					'home.valuation.street_error',
					array(
						'label'   => __( 'Form: street error', 'larkline-estates' ),
						'default' => __( 'Add the street address so we know which home it is.', 'larkline-estates' ),
					)
				);
				?>
			</p>
		</div>

		<div class="field-row pcl-gap-16">
			<div class="field-group pcl-gap-8">
				<label class="field-label" for="f-city">
					<?php
					larkline_text(
						'home.valuation.city_label',
						array(
							'label'   => __( 'Form: city label', 'larkline-estates' ),
							'default' => __( 'City', 'larkline-estates' ),
						)
					);
					?>
				</label>
				<?php
				larkline_region_open(
					'wordpress',
					admin_url( 'edit-tags.php?taxonomy=larkline_area&post_type=larkline_home' ),
					'name:tag-name',
					__( 'Cities come from Service areas', 'larkline-estates' )
				);
				?>
				<select class="field" id="f-city" name="city" required>
					<option value=""><?php echo esc_html( larkline_get_text( 'home.valuation.city_placeholder', __( 'Choose a city', 'larkline-estates' ) ) ); ?></option>
					<?php foreach ( $larkline_areas as $larkline_area ) : ?>
						<option value="<?php echo esc_attr( $larkline_area->name ); ?>"><?php echo esc_html( $larkline_area->name ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php larkline_region_close(); ?>
				<p class="field-error pencil-reveal" id="e-city" hidden>
					<?php
					larkline_text(
						'home.valuation.city_error',
						array(
							'label'   => __( 'Form: city error', 'larkline-estates' ),
							'default' => __( 'Choose the city.', 'larkline-estates' ),
						)
					);
					?>
				</p>
			</div>

			<div class="field-group pcl-gap-8">
				<label class="field-label" for="f-zip">
					<?php
					larkline_text(
						'home.valuation.zip_label',
						array(
							'label'   => __( 'Form: ZIP label', 'larkline-estates' ),
							'default' => __( 'ZIP code', 'larkline-estates' ),
						)
					);
					?>
				</label>
				<input class="field" id="f-zip" name="zip" inputmode="numeric" autocomplete="postal-code"
					placeholder="<?php echo esc_attr( larkline_get_text( 'home.valuation.zip_hint', '90630' ) ); ?>">
			</div>
		</div>
	</fieldset>

	<fieldset class="form-step pcl-gap-20" data-for="2">
		<legend class="pcl-body-m pcl-body-on-light pcl-pad-tb-8">
			<?php
			larkline_text(
				'home.valuation.step2_legend',
				array(
					'label'   => __( 'Form: step 2 question', 'larkline-estates' ),
					'default' => __( 'About the home', 'larkline-estates' ),
				)
			);
			?>
		</legend>

		<div class="field-group pcl-gap-8">
			<span class="field-label" id="l-type">
				<?php
				larkline_text(
					'home.valuation.type_label',
					array(
						'label'   => __( 'Form: home type label', 'larkline-estates' ),
						'default' => __( 'Type of home', 'larkline-estates' ),
					)
				);
				?>
			</span>
			<div class="choice-group pcl-gap-8" role="radiogroup" aria-labelledby="l-type">
				<?php
				$larkline_types = array(
					'house'    => array( 'home.valuation.type_house', __( 'House', 'larkline-estates' ) ),
					'townhome' => array( 'home.valuation.type_townhome', __( 'Townhome', 'larkline-estates' ) ),
					'condo'    => array( 'home.valuation.type_condo', __( 'Condo', 'larkline-estates' ) ),
				);
				$larkline_first = true;

				foreach ( $larkline_types as $larkline_value => $larkline_type ) :
					?>
					<label class="choice">
						<input type="radio" name="type" value="<?php echo esc_attr( $larkline_value ); ?>" <?php checked( $larkline_first ); ?>>
						<?php
						larkline_text(
							$larkline_type[0],
							array(
								'label'      => __( 'Form: home type option', 'larkline-estates' ),
								'default'    => $larkline_type[1],
								'max_length' => 30,
							)
						);
						?>
					</label>
					<?php
					$larkline_first = false;
				endforeach;
				?>
			</div>
		</div>

		<div class="field-row pcl-gap-16">
			<div class="field-group pcl-gap-8">
				<label class="field-label" for="f-beds">
					<?php
					larkline_text(
						'home.valuation.beds_label',
						array(
							'label'   => __( 'Form: bedrooms label', 'larkline-estates' ),
							'default' => __( 'Bedrooms', 'larkline-estates' ),
						)
					);
					?>
				</label>
				<select class="field" id="f-beds" name="beds">
					<?php foreach ( array( '1', '2', '3', '4', '5+' ) as $larkline_beds ) : ?>
						<option<?php selected( '3', $larkline_beds ); ?>><?php echo esc_html( $larkline_beds ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>

			<div class="field-group pcl-gap-8">
				<label class="field-label" for="f-when">
					<?php
					larkline_text(
						'home.valuation.when_label',
						array(
							'label'   => __( 'Form: timing label', 'larkline-estates' ),
							'default' => __( 'When would you like to sell?', 'larkline-estates' ),
						)
					);
					?>
				</label>
				<select class="field" id="f-when" name="when">
					<?php
					$larkline_when = array(
						'home.valuation.when_1' => __( 'Just curious', 'larkline-estates' ),
						'home.valuation.when_2' => __( 'Within 3 months', 'larkline-estates' ),
						'home.valuation.when_3' => __( '3 to 12 months', 'larkline-estates' ),
						'home.valuation.when_4' => __( 'Later than that', 'larkline-estates' ),
					);

					foreach ( $larkline_when as $larkline_field => $larkline_default ) :
						?>
						<option><?php echo esc_html( larkline_get_text( $larkline_field, $larkline_default ) ); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
	</fieldset>

	<fieldset class="form-step pcl-gap-20" data-for="3">
		<legend class="pcl-body-m pcl-body-on-light pcl-pad-tb-8">
			<?php
			larkline_text(
				'home.valuation.step3_legend',
				array(
					'label'   => __( 'Form: step 3 question', 'larkline-estates' ),
					'default' => __( 'Who should we call?', 'larkline-estates' ),
				)
			);
			?>
		</legend>

		<div class="field-group pcl-gap-8">
			<label class="field-label" for="f-name">
				<?php
				larkline_text(
					'home.valuation.name_label',
					array(
						'label'   => __( 'Form: name label', 'larkline-estates' ),
						'default' => __( 'Your name', 'larkline-estates' ),
					)
				);
				?>
			</label>
			<input class="field" id="f-name" name="name" autocomplete="name" required>
			<p class="field-error pencil-reveal" id="e-name" hidden>
				<?php
				larkline_text(
					'home.valuation.name_error',
					array(
						'label'   => __( 'Form: name error', 'larkline-estates' ),
						'default' => __( 'Add your name so your agent knows who to ask for.', 'larkline-estates' ),
					)
				);
				?>
			</p>
		</div>

		<div class="field-row pcl-gap-16">
			<div class="field-group pcl-gap-8">
				<label class="field-label" for="f-phone">
					<?php
					larkline_text(
						'home.valuation.phone_label',
						array(
							'label'   => __( 'Form: phone label', 'larkline-estates' ),
							'default' => __( 'Phone', 'larkline-estates' ),
						)
					);
					?>
				</label>
				<input class="field" id="f-phone" name="phone" type="tel" autocomplete="tel" required>
				<p class="field-error pencil-reveal" id="e-phone" hidden>
					<?php
					larkline_text(
						'home.valuation.phone_error',
						array(
							'label'   => __( 'Form: phone error', 'larkline-estates' ),
							'default' => __( 'Add a phone number.', 'larkline-estates' ),
						)
					);
					?>
				</p>
			</div>

			<div class="field-group pcl-gap-8">
				<label class="field-label" for="f-email">
					<?php
					larkline_text(
						'home.valuation.email_label',
						array(
							'label'   => __( 'Form: email label', 'larkline-estates' ),
							'default' => __( 'Email', 'larkline-estates' ),
						)
					);
					?>
				</label>
				<input class="field" id="f-email" name="email" type="email" autocomplete="email" required>
				<p class="field-error pencil-reveal" id="e-email" hidden>
					<?php
					larkline_text(
						'home.valuation.email_error',
						array(
							'label'   => __( 'Form: email error', 'larkline-estates' ),
							'default' => __( 'Check the email address.', 'larkline-estates' ),
						)
					);
					?>
				</p>
			</div>
		</div>

		<?php /* Honeypot: people never see this, so anything in it is a robot. */ ?>
		<div class="visually-hidden" aria-hidden="true">
			<label for="f-website"><?php esc_html_e( 'Leave this field empty', 'larkline-estates' ); ?></label>
			<input id="f-website" name="website" type="text" tabindex="-1" autocomplete="off">
		</div>
	</fieldset>

	<div class="form-step pcl-gap-16 pencil-reveal" data-for="done" role="status">
		<span class="done-mark"><?php larkline_icon( 'check' ); ?></span>
		<h3 class="pcl-title-4 pcl-heading-on-light">
			<?php
			larkline_text(
				'home.valuation.done_title',
				array(
					'label'   => __( 'Form: thank you heading', 'larkline-estates' ),
					'default' => __( "Thanks, we've got it", 'larkline-estates' ),
				)
			);
			?>
		</h3>
		<?php
		larkline_richtext(
			'home.valuation.done_text',
			array(
				'label'   => __( 'Form: thank you text', 'larkline-estates' ),
				'class'   => 'pcl-body-m pcl-body-on-light',
				'default' => __( 'Your request goes straight to the agent for your area, who will call you to set up a visit. Dana checks that every request gets an answer.', 'larkline-estates' ),
			)
		);

		larkline_richtext(
			'home.valuation.done_note',
			array(
				'label'   => __( 'Form: thank you note', 'larkline-estates' ),
				'class'   => 'pcl-body-s pcl-detail-on-light',
				'default' => __( 'Prefer to talk now? Call the office on <a href="tel:+17145550100">714-555-0100</a>.', 'larkline-estates' ),
			)
		);
		?>
	</div>

	<p class="field-error pencil-reveal" data-send-error role="alert" hidden>
		<?php
		larkline_text(
			'home.valuation.send_error',
			array(
				'label'      => __( 'Form: could not send message', 'larkline-estates' ),
				'default'    => __( 'That did not go through. Please try again, or call the office.', 'larkline-estates' ),
				'max_length' => 200,
			)
		);
		?>
	</p>

	<div class="form-nav pcl-flex-row pcl-flex-justify-between pcl-flex-align-center pcl-gap-12" data-form-nav>
		<button class="btn-plain" type="button" data-back hidden>
			<?php
			larkline_text(
				'home.valuation.back',
				array(
					'label'      => __( 'Form: back button', 'larkline-estates' ),
					'default'    => __( 'Back', 'larkline-estates' ),
					'max_length' => 30,
				)
			);
			?>
		</button>
		<span></span>
		<button class="pcl-btn-solid" type="submit" data-next>
			<span data-label="next"><?php
				larkline_text(
					'home.valuation.next',
					array(
						'label'      => __( 'Form: next button', 'larkline-estates' ),
						'default'    => __( 'Next', 'larkline-estates' ),
						'max_length' => 30,
					)
				);
			?></span>
			<span data-label="send" class="pencil-reveal" hidden><?php
				larkline_text(
					'home.valuation.send',
					array(
						'label'      => __( 'Form: send button on the last step', 'larkline-estates' ),
						'default'    => __( 'Send my request', 'larkline-estates' ),
						'max_length' => 30,
					)
				);
			?></span>
			<span data-label="sending" class="pencil-reveal" hidden><?php
				larkline_text(
					'home.valuation.sending',
					array(
						'label'      => __( 'Form: button while it is sending', 'larkline-estates' ),
						'default'    => __( 'Sending', 'larkline-estates' ),
						'max_length' => 30,
					)
				);
			?></span>
			<?php larkline_icon( 'arrow', 'icon-arrow' ); ?>
		</button>
	</div>

	<?php
	// Only shown once a privacy policy is actually published, so the link is
	// never dead. The URL is WordPress's; only the wording is editable.
	$larkline_privacy_url = get_privacy_policy_url();

	if ( $larkline_privacy_url ) :
		?>
		<p class="pcl-body-s pcl-detail-on-light">
			<?php
			larkline_text(
				'home.valuation.privacy_note',
				array(
					'label'      => __( 'Form: what happens to their details', 'larkline-estates' ),
					'default'    => __( 'We use your details only to answer this request.', 'larkline-estates' ),
					'max_length' => 160,
				)
			);
			?>
			<a class="pcl-text-link pcl-link-on-light" href="<?php echo esc_url( $larkline_privacy_url ); ?>">
				<?php
				larkline_text(
					'home.valuation.privacy_link',
					array(
						'label'      => __( 'Form: link to the privacy policy', 'larkline-estates' ),
						'default'    => __( 'How we handle them', 'larkline-estates' ),
						'max_length' => 60,
					)
				);
				?>
			</a>
		</p>
	<?php endif; ?>
</form>
