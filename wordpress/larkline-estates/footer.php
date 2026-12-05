<?php
/**
 * The site footer. One file for the whole site.
 *
 * Accepts $args['in_stack'] = true on the homepage, where the footer is the
 * last layer of the sticky "Our streets" stack and closes that wrapper.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

$larkline_in_stack = ! empty( $args['in_stack'] );
?>
<footer id="contact" data-header="dark" class="<?php echo $larkline_in_stack ? 'stack-layer ' : ''; ?>pcl-bg-dark-1 pcl-boxed-l pcl-pad-tb-80 pcl-flex-column pcl-gap-40 pcl-body-on-dark">
	<div class="footer-grid pcl-gap-40">

		<div class="footer-brand pcl-flex-column pcl-gap-20">
			<?php
			larkline_image(
				'global.footer.logo',
				array(
					'label'           => __( 'Footer logo', 'larkline-estates' ),
					'default'         => 33,
					'class'           => 'logo-img',
					'aspect_ratio'    => '1707/305',
					'object_fit'      => 'contain',
					'object_position' => '0% 50%',
					'loading'         => 'lazy',
				)
			);

			larkline_richtext(
				'global.footer.about',
				array(
					'label'   => __( 'Footer description', 'larkline-estates' ),
					'class'   => 'pcl-body-m narrow',
					'default' => __( 'A small real estate agency in Cypress, California. We help people buy and sell homes across north and west Orange County. Sales only.', 'larkline-estates' ),
				)
			);
			?>
		</div>

		<div class="pcl-flex-column pcl-gap-16">
			<h2 class="pcl-sub-title pcl-subtitle-on-dark">
				<?php
				larkline_text(
					'global.footer.visit_title',
					array(
						'label'   => __( 'Footer: visit heading', 'larkline-estates' ),
						'default' => __( 'Visit', 'larkline-estates' ),
					)
				);
				?>
			</h2>
			<?php
			larkline_richtext(
				'global.footer.address',
				array(
					'label'   => __( 'Office address', 'larkline-estates' ),
					'class'   => 'pcl-body-m',
					'default' => __( 'Lincoln Avenue<br>Cypress, CA', 'larkline-estates' ),
				)
			);
			?>
		</div>

		<div class="pcl-flex-column pcl-gap-16">
			<h2 class="pcl-sub-title pcl-subtitle-on-dark">
				<?php
				larkline_text(
					'global.footer.contact_title',
					array(
						'label'   => __( 'Footer: contact heading', 'larkline-estates' ),
						'default' => __( 'Talk to us', 'larkline-estates' ),
					)
				);
				?>
			</h2>
			<ul class="footer-list pcl-flex-column pcl-gap-8 pcl-body-m">
				<li>
					<?php
					larkline_button(
						'global.contact.phone',
						array(
							'label'   => __( 'Office phone', 'larkline-estates' ),
							'class'   => 'pcl-text-link pcl-link-on-dark',
							'default' => array(
								'text' => '714-555-0100',
								'url'  => 'tel:+17145550100',
							),
						)
					);
					?>
				</li>
				<li>
					<?php
					larkline_button(
						'global.contact.email',
						array(
							'label'   => __( 'Office email', 'larkline-estates' ),
							'class'   => 'pcl-text-link pcl-link-on-dark',
							'default' => array(
								'text' => 'hello@larkline.example',
								'url'  => 'mailto:hello@larkline.example',
							),
						)
					);
					?>
				</li>
			</ul>
		</div>

		<div class="pcl-flex-column pcl-gap-16">
			<h2 class="pcl-sub-title pcl-subtitle-on-dark">
				<?php
				larkline_text(
					'global.footer.explore_title',
					array(
						'label'   => __( 'Footer: explore heading', 'larkline-estates' ),
						'default' => __( 'Explore', 'larkline-estates' ),
					)
				);
				?>
			</h2>
			<?php
			larkline_region_open(
				'wordpress',
				admin_url( 'nav-menus.php' ),
				'name:menu-name',
				__( 'Editable in WordPress Menus', 'larkline-estates' )
			);

			wp_nav_menu(
				array(
					'theme_location' => 'footer',
					'container'      => false,
					'menu_class'     => 'footer-list pcl-flex-column pcl-gap-8 pcl-body-m',
					'fallback_cb'    => false,
					'depth'          => 1,
				)
			);

			larkline_region_close();
			?>
		</div>
	</div>

	<div class="footer-bottom pcl-pad-tb-24 pcl-flex-row pcl-flex-wrap pcl-flex-justify-between pcl-gap-16 pcl-body-s pcl-detail-on-dark">
		<p class="pcl-flex-row pcl-flex-wrap pcl-gap-16">
			<?php
			larkline_text(
				'global.footer.copyright',
				array(
					'label'   => __( 'Copyright line', 'larkline-estates' ),
					'default' => __( '© 2026 Larkline Estates', 'larkline-estates' ),
				)
			);
			?>
			<?php
			// Published policies only, so the footer never carries a dead link.
			$larkline_privacy_url = get_privacy_policy_url();

			if ( $larkline_privacy_url ) :
				?>
				<a class="pcl-text-link pcl-link-on-dark" href="<?php echo esc_url( $larkline_privacy_url ); ?>"><?php
					larkline_text(
						'global.footer.privacy',
						array(
							'label'      => __( 'Footer: privacy link', 'larkline-estates' ),
							'default'    => __( 'Privacy', 'larkline-estates' ),
							'max_length' => 40,
						)
					);
				?></a>
			<?php endif; ?>
		</p>
		<p>
			<?php
			larkline_text(
				'global.footer.disclaimer',
				array(
					'label'      => __( 'Footer note', 'larkline-estates' ),
					'default'    => __( 'Larkline Estates is fictional; people, listings and contact details are made up.', 'larkline-estates' ),
					'max_length' => 200,
				)
			);
			?>
		</p>
	</div>
</footer>
<?php if ( $larkline_in_stack ) : ?>
</div><?php // closes the sticky stack the homepage opened ?>
<?php endif; ?>

<?php get_template_part( 'template-parts/mortgage-calculator' ); ?>

<button class="to-top" type="button" data-to-top data-visible="false">
	<?php larkline_icon( 'top' ); ?>
	<span class="visually-hidden"><?php esc_html_e( 'Back to top', 'larkline-estates' ); ?></span>
</button>

<?php wp_footer(); ?>
</body>
</html>
