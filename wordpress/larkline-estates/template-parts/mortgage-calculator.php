<?php
/**
 * The floating mortgage calculator. One file for the whole site: the footer
 * loads it on every page, so a visitor can work out a monthly payment wherever
 * they are.
 *
 * Closed it is a pill in the bottom-left corner. The pill and any link to
 * #mortgage-calculator (the menu item) open the same panel. The script writes
 * numbers only; every word a visitor reads is printed here, so it can be edited
 * and translated.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="calc" data-calc data-open="false">
	<button class="calc-launch" type="button" data-calc-open aria-expanded="false" aria-controls="mortgage-calculator">
		<?php larkline_icon( 'calc' ); ?>
		<?php
		larkline_text(
			'global.calculator.launch',
			array(
				'label'      => __( 'Calculator: corner button', 'larkline-estates' ),
				'default'    => __( 'Mortgage calculator', 'larkline-estates' ),
				'max_length' => 40,
			)
		);
		?>
	</button>

	<section class="calc-panel" id="mortgage-calculator" aria-labelledby="calc-title">
		<div class="pcl-flex-row pcl-flex-align-center pcl-flex-justify-between pcl-gap-16">
			<h2 class="pcl-title-6 pcl-heading-on-light" id="calc-title">
				<?php
				larkline_text(
					'global.calculator.heading',
					array(
						'label'   => __( 'Calculator: heading', 'larkline-estates' ),
						'default' => __( 'Mortgage calculator', 'larkline-estates' ),
					)
				);
				?>
			</h2>
			<button class="calc-close" type="button" data-calc-close>
				<?php larkline_icon( 'close' ); ?>
				<span class="visually-hidden"><?php esc_html_e( 'Close the mortgage calculator', 'larkline-estates' ); ?></span>
			</button>
		</div>

		<form class="pcl-flex-column pcl-gap-16" data-calc-form novalidate>
			<div class="field-row pcl-gap-16">
				<div class="field-group pcl-gap-8">
					<label class="field-label" for="calc-price">
						<?php
						larkline_text(
							'global.calculator.price_label',
							array(
								'label'   => __( 'Calculator: home price label', 'larkline-estates' ),
								'default' => __( 'Home price', 'larkline-estates' ),
							)
						);
						?>
					</label>
					<input class="field" id="calc-price" name="price" type="number" inputmode="numeric" min="0" step="1000" value="850000" data-calc-price>
				</div>
				<div class="field-group pcl-gap-8">
					<label class="field-label" for="calc-down">
						<?php
						larkline_text(
							'global.calculator.down_label',
							array(
								'label'   => __( 'Calculator: down payment label', 'larkline-estates' ),
								'default' => __( 'Down payment', 'larkline-estates' ),
							)
						);
						?>
					</label>
					<input class="field" id="calc-down" name="down" type="number" inputmode="numeric" min="0" step="1000" value="170000" data-calc-down>
				</div>
			</div>
			<div class="field-row pcl-gap-16">
				<div class="field-group pcl-gap-8">
					<label class="field-label" for="calc-rate">
						<?php
						larkline_text(
							'global.calculator.rate_label',
							array(
								'label'   => __( 'Calculator: interest rate label', 'larkline-estates' ),
								'default' => __( 'Interest rate %', 'larkline-estates' ),
							)
						);
						?>
					</label>
					<input class="field" id="calc-rate" name="rate" type="number" inputmode="decimal" min="0" max="25" step="0.05" value="6.5" data-calc-rate>
				</div>
				<div class="field-group pcl-gap-8">
					<label class="field-label" for="calc-years">
						<?php
						larkline_text(
							'global.calculator.years_label',
							array(
								'label'   => __( 'Calculator: years label', 'larkline-estates' ),
								'default' => __( 'Years', 'larkline-estates' ),
							)
						);
						?>
					</label>
					<input class="field" id="calc-years" name="years" type="number" inputmode="numeric" min="1" max="40" step="1" value="30" data-calc-years>
				</div>
			</div>
		</form>

		<div class="calc-result pcl-flex-column pcl-gap-8" aria-live="polite">
			<div class="pcl-flex-column pcl-gap-4">
				<p class="pcl-body-s pcl-detail-on-light">
					<?php
					larkline_text(
						'global.calculator.result_label',
						array(
							'label'   => __( 'Calculator: result label', 'larkline-estates' ),
							'default' => __( 'Estimated monthly payment', 'larkline-estates' ),
						)
					);
					?>
				</p>
				<p class="calc-amount" data-calc-amount></p>
			</div>
			<p class="pcl-flex-row pcl-flex-justify-between pcl-gap-16 pcl-body-s">
				<span class="pcl-detail-on-light">
					<?php
					larkline_text(
						'global.calculator.loan_label',
						array(
							'label'   => __( 'Calculator: loan amount label', 'larkline-estates' ),
							'default' => __( 'Loan amount', 'larkline-estates' ),
						)
					);
					?>
				</span>
				<span class="pcl-body-on-light" data-calc-loan></span>
			</p>
			<p class="pcl-flex-row pcl-flex-justify-between pcl-gap-16 pcl-body-s">
				<span class="pcl-detail-on-light">
					<?php
					larkline_text(
						'global.calculator.payments_label',
						array(
							'label'   => __( 'Calculator: number of payments label', 'larkline-estates' ),
							'default' => __( 'Number of payments', 'larkline-estates' ),
						)
					);
					?>
				</span>
				<span class="pcl-body-on-light" data-calc-term></span>
			</p>
		</div>

		<?php
		larkline_richtext(
			'global.calculator.note',
			array(
				'label'   => __( 'Calculator: small print', 'larkline-estates' ),
				'class'   => 'pcl-body-s pcl-detail-on-light',
				'default' => __( 'An estimate, not a loan offer. Property tax, insurance and HOA dues are not included.', 'larkline-estates' ),
			)
		);
		?>
	</section>
</div>
