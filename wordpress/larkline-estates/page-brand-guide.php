<?php
/**
 * Template Name: Brand guide
 *
 * The design system as it really is in the CSS. Everything on this page is
 * read from assets/css/theme.css when the page renders, so it cannot drift
 * away from the stylesheet.
 *
 * Keep this page Private. It is never public, never in a menu or a sitemap.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read the stylesheet once.
 *
 * @return string
 */
function larkline_guide_css() {
	static $css = null;

	if ( null === $css ) {
		$path = LARKLINE_DIR . '/assets/css/theme.css';
		$css  = file_exists( $path ) ? (string) file_get_contents( $path ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
	}

	return $css;
}

/**
 * Every custom property declared on :root, in source order.
 *
 * @return array<string,string>
 */
function larkline_guide_variables() {
	$css = larkline_guide_css();

	if ( ! preg_match( '/:root\s*\{(.*?)\}/s', $css, $block ) ) {
		return array();
	}

	preg_match_all( '/(--[\w-]+)\s*:\s*([^;]+);/', $block[1], $found, PREG_SET_ORDER );

	$vars = array();

	foreach ( $found as $one ) {
		$vars[ $one[1] ] = trim( $one[2] );
	}

	return $vars;
}

/**
 * The variables whose name starts with a prefix.
 *
 * @param string $start Name start, such as --pcl-size-.
 * @return array<string,string>
 */
function larkline_guide_group( $start ) {
	$out = array();

	foreach ( larkline_guide_variables() as $name => $value ) {
		if ( 0 === strpos( $name, $start ) ) {
			$out[ $name ] = $value;
		}
	}

	return $out;
}

/**
 * Values written straight into a rule instead of coming from a variable.
 * This is the clean-up list, most used first.
 *
 * @return array<string,int>
 */
function larkline_guide_hardcoded() {
	$css = larkline_guide_css();

	// Only look at declarations, and only outside the :root block.
	$css = preg_replace( '/:root\s*\{.*?\}/s', '', $css );
	$css = preg_replace( '/\/\*.*?\*\//s', '', (string) $css );

	$patterns = array(
		'#[0-9a-fA-F]{3,8}\b',          // Colours.
		'\b\d+px\b',                     // Pixel values.
		'\brgba?\([^)]*\)',              // rgb and rgba colours.
	);

	$found = array();

	foreach ( $patterns as $pattern ) {
		preg_match_all( '/' . $pattern . '/', (string) $css, $hits );

		foreach ( $hits[0] as $hit ) {
			// 0px and 1px inside shorthand are shape, not design tokens worth a variable.
			if ( in_array( $hit, array( '0px', '1px', '2px' ), true ) ) {
				continue;
			}

			$found[ $hit ] = isset( $found[ $hit ] ) ? $found[ $hit ] + 1 : 1;
		}
	}

	arsort( $found );

	return $found;
}

/**
 * Framework and project classes defined in the stylesheet, with the first
 * property each one sets.
 *
 * @return array<string,string>
 */
function larkline_guide_classes() {
	$css = larkline_guide_css();

	preg_match_all( '/^\.([\w-]+)\s*(?:,[^{]*)?\{([^}]*)\}/m', $css, $found, PREG_SET_ORDER );

	$classes = array();

	foreach ( $found as $one ) {
		if ( isset( $classes[ $one[1] ] ) ) {
			continue;
		}

		preg_match_all( '/([a-z-]+)\s*:/', $one[2], $props );
		$classes[ $one[1] ] = implode( ', ', array_slice( array_unique( $props[1] ), 0, 4 ) );
	}

	ksort( $classes );

	return $classes;
}

get_header( null, array( 'solid' => true ) );

$larkline_vars    = larkline_guide_variables();
$larkline_hard    = larkline_guide_hardcoded();
$larkline_classes = larkline_guide_classes();
$larkline_prefixed = 0;

foreach ( $larkline_vars as $larkline_name => $larkline_value ) {
	if ( 0 === strpos( $larkline_name, '--pcl-' ) ) {
		$larkline_prefixed++;
	}
}
?>
<main id="content">
	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-64 pcl-flex-column pcl-gap-32">
		<p class="pcl-sub-title pcl-subtitle-on-light"><?php esc_html_e( 'Brand guide', 'larkline-estates' ); ?></p>
		<h1 class="pcl-title-2 pcl-heading-on-light"><?php esc_html_e( 'The Larkline design system', 'larkline-estates' ); ?></h1>

		<div class="pcl-body-l pcl-body-on-light narrow">
			<p>
				<?php
				printf(
					/* translators: 1: number of framework variables, 2: number of classes */
					esc_html__( 'In order: colours, fonts, spacing, radius and shadows all come from variables, %1$d of them carrying the pcl- framework prefix, and %2$d classes share the styling across the site. Text sizes come from one modular scale, and every section is built from the same four classes: a background, a container, vertical padding, and a flex direction with a gap.', 'larkline-estates' ),
					(int) $larkline_prefixed,
					count( $larkline_classes )
				);
				?>
			</p>
			<p class="pcl-pad-tb-12">
				<?php
				if ( $larkline_hard ) {
					printf(
						/* translators: %d: number of hard-coded values */
						esc_html__( 'To improve: %d values are still written straight into a rule instead of coming from a variable. They are listed under Still hard-coded at the bottom of this page.', 'larkline-estates' ),
						count( $larkline_hard )
					);
				} else {
					esc_html_e( 'To improve: nothing stands out. No colour, size or spacing is written straight into a rule.', 'larkline-estates' );
				}
				?>
			</p>
		</div>

		<?php if ( current_user_can( 'edit_pages' ) && function_exists( 'pencilino_cleanup_prompt' ) ) : ?>
			<div class="pcl-flex-row pcl-flex-align-center pcl-gap-16">
				<button class="pcl-btn-outline" type="button" data-copy-prompt>
					<?php esc_html_e( 'Copy the clean-up prompt', 'larkline-estates' ); ?>
				</button>
				<span class="pcl-body-s pcl-detail-on-light pencil-reveal" data-copy-done hidden>
					<?php esc_html_e( 'Copied', 'larkline-estates' ); ?>
				</span>
			</div>
			<textarea class="guide-prompt" data-prompt-text readonly tabindex="-1" aria-hidden="true"><?php echo esc_textarea( pencilino_cleanup_prompt() ); ?></textarea>
			<script>
			document.querySelector('[data-copy-prompt]').addEventListener('click', function () {
				var text = document.querySelector('[data-prompt-text]').value;
				var done = document.querySelector('[data-copy-done]');
				navigator.clipboard.writeText(text).then(function () {
					done.hidden = false;
					setTimeout(function () { done.hidden = true; }, 2000);
				});
			});
			</script>
		<?php endif; ?>
	</section>

	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-48 pcl-flex-column pcl-gap-32">
		<h2 class="pcl-title-3 pcl-heading-on-light"><?php esc_html_e( 'Colours', 'larkline-estates' ); ?></h2>
		<?php
		$larkline_colour_groups = array(
			__( 'Brand', 'larkline-estates' )  => '--pcl-primary-brand',
			__( 'Light', 'larkline-estates' )  => '--pcl-primary-light',
			__( 'Dark', 'larkline-estates' )   => '--pcl-primary-dark',
			__( 'Tinted', 'larkline-estates' ) => '--pcl-primary-transparent',
		);

		foreach ( $larkline_colour_groups as $larkline_title => $larkline_start ) :
			$larkline_set = larkline_guide_group( $larkline_start );

			if ( ! $larkline_set ) {
				continue;
			}
			?>
			<h3 class="pcl-title-6 pcl-heading-on-light"><?php echo esc_html( $larkline_title ); ?></h3>
			<ul class="guide-grid pcl-gap-16">
				<?php foreach ( $larkline_set as $larkline_name => $larkline_value ) : ?>
					<li class="pcl-flex-column pcl-gap-8">
						<span class="swatch" style="background-color: var(<?php echo esc_attr( $larkline_name ); ?>)"></span>
						<span class="guide-code"><?php echo esc_html( $larkline_name ); ?></span>
						<span class="pcl-body-s pcl-detail-on-light"><?php echo esc_html( $larkline_value ); ?></span>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endforeach; ?>

		<h3 class="pcl-title-6 pcl-heading-on-light"><?php esc_html_e( 'Project colours', 'larkline-estates' ); ?></h3>
		<p class="pcl-body-s pcl-detail-on-light"><?php esc_html_e( 'Overlays and tints this project added. They carry no prefix, because they are not part of the framework.', 'larkline-estates' ); ?></p>
		<ul class="guide-grid pcl-gap-16">
			<?php
			foreach ( $larkline_vars as $larkline_name => $larkline_value ) :
				if ( ! preg_match( '/^--(overlay|tint|shadow-tint)-/', $larkline_name ) ) {
					continue;
				}
				?>
				<li class="pcl-flex-column pcl-gap-8">
					<span class="swatch guide-dark" style="background-color: var(<?php echo esc_attr( $larkline_name ); ?>)"></span>
					<span class="guide-code"><?php echo esc_html( $larkline_name ); ?></span>
					<span class="pcl-body-s pcl-detail-on-light"><?php echo esc_html( $larkline_value ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>

	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-48 pcl-flex-column pcl-gap-32">
		<h2 class="pcl-title-3 pcl-heading-on-light"><?php esc_html_e( 'Typography', 'larkline-estates' ); ?></h2>
		<div class="pcl-flex-column pcl-gap-8">
			<p class="pcl-title-4 pcl-use-heading-font pcl-heading-on-light">Newsreader · <?php esc_html_e( 'headings', 'larkline-estates' ); ?></p>
			<p class="guide-code">--pcl-heading-font: <?php echo esc_html( isset( $larkline_vars['--pcl-heading-font'] ) ? $larkline_vars['--pcl-heading-font'] : '' ); ?></p>
			<p class="pcl-title-4 pcl-use-body-font pcl-heading-on-light">DM Sans · <?php esc_html_e( 'body', 'larkline-estates' ); ?></p>
			<p class="guide-code">--pcl-body-font: <?php echo esc_html( isset( $larkline_vars['--pcl-body-font'] ) ? $larkline_vars['--pcl-body-font'] : '' ); ?></p>
		</div>

		<div class="pcl-flex-column">
			<?php
			$larkline_type = array(
				'pcl-title-1' => '--pcl-title-size-1',
				'pcl-title-2' => '--pcl-title-size-2',
				'pcl-title-3' => '--pcl-title-size-3',
				'pcl-title-4' => '--pcl-title-size-4',
				'pcl-title-5' => '--pcl-title-size-5',
				'pcl-title-6' => '--pcl-title-size-6',
				'pcl-body-l'  => '--pcl-body-size-l',
				'pcl-body-m'  => '--pcl-body-size-m',
				'pcl-body-s'  => '--pcl-body-size-s',
				'pcl-sub-title' => '--pcl-title-subtitle',
			);

			foreach ( $larkline_type as $larkline_class => $larkline_var ) :
				?>
				<div class="guide-row pcl-gap-16">
					<span class="guide-code"><?php echo esc_html( '.' . $larkline_class . ' · ' . ( isset( $larkline_vars[ $larkline_var ] ) ? $larkline_vars[ $larkline_var ] : '' ) ); ?></span>
					<span class="<?php echo esc_attr( $larkline_class ); ?> pcl-heading-on-light"><?php esc_html_e( 'Homes on quiet streets', 'larkline-estates' ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-48 pcl-flex-column pcl-gap-32">
		<h2 class="pcl-title-3 pcl-heading-on-light"><?php esc_html_e( 'Spacing and radius', 'larkline-estates' ); ?></h2>
		<div class="pcl-flex-column">
			<?php foreach ( larkline_guide_group( '--pcl-size-' ) as $larkline_name => $larkline_value ) : ?>
				<div class="guide-row pcl-gap-16">
					<span class="guide-code"><?php echo esc_html( $larkline_name . ': ' . $larkline_value ); ?></span>
					<span class="guide-bar" style="width: var(<?php echo esc_attr( $larkline_name ); ?>)"></span>
				</div>
			<?php endforeach; ?>
		</div>

		<h3 class="pcl-title-6 pcl-heading-on-light"><?php esc_html_e( 'Corners', 'larkline-estates' ); ?></h3>
		<ul class="guide-grid pcl-gap-16">
			<?php
			foreach ( array( '--pcl-radius-s', '--pcl-radius-m', '--pcl-radius-l', '--pcl-radius-full', '--pcl-button-radius' ) as $larkline_name ) :
				if ( ! isset( $larkline_vars[ $larkline_name ] ) ) {
					continue;
				}
				?>
				<li class="pcl-flex-column pcl-gap-8">
					<span class="swatch pcl-bg-light-3" style="border-radius: var(<?php echo esc_attr( $larkline_name ); ?>)"></span>
					<span class="guide-code"><?php echo esc_html( $larkline_name . ': ' . $larkline_vars[ $larkline_name ] ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>

	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-48 pcl-flex-column pcl-gap-32">
		<h2 class="pcl-title-3 pcl-heading-on-light"><?php esc_html_e( 'Shadows', 'larkline-estates' ); ?></h2>
		<ul class="guide-grid pcl-gap-32">
			<?php foreach ( array( 'pcl-shadow-s', 'pcl-shadow-m', 'pcl-shadow-l' ) as $larkline_shadow ) : ?>
				<li class="pcl-flex-column pcl-gap-8">
					<span class="swatch pcl-bg-light-1 <?php echo esc_attr( $larkline_shadow ); ?>"></span>
					<span class="guide-code"><?php echo esc_html( '.' . $larkline_shadow ); ?></span>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>

	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-48 pcl-flex-column pcl-gap-32">
		<h2 class="pcl-title-3 pcl-heading-on-light"><?php esc_html_e( 'Components', 'larkline-estates' ); ?></h2>

		<h3 class="pcl-title-6 pcl-heading-on-light"><?php esc_html_e( 'Buttons on light', 'larkline-estates' ); ?></h3>
		<div class="pcl-flex-row pcl-flex-wrap pcl-flex-align-center pcl-gap-16">
			<span class="pcl-btn-solid"><?php esc_html_e( 'Solid button', 'larkline-estates' ); ?></span>
			<span class="pcl-btn-outline"><?php esc_html_e( 'Outline button', 'larkline-estates' ); ?></span>
			<span class="pcl-text-link pcl-link-on-light"><?php esc_html_e( 'Text link', 'larkline-estates' ); ?></span>
		</div>

		<h3 class="pcl-title-6 pcl-heading-on-light"><?php esc_html_e( 'Buttons on dark', 'larkline-estates' ); ?></h3>
		<div class="guide-dark pcl-pad-24 pcl-flex-row pcl-flex-wrap pcl-flex-align-center pcl-gap-16">
			<span class="pcl-btn-solid-on-dark"><?php esc_html_e( 'Solid button', 'larkline-estates' ); ?></span>
			<span class="pcl-btn-outline-on-dark"><?php esc_html_e( 'Outline button', 'larkline-estates' ); ?></span>
			<span class="pcl-text-link pcl-link-on-dark"><?php esc_html_e( 'Text link', 'larkline-estates' ); ?></span>
		</div>

		<h3 class="pcl-title-6 pcl-heading-on-light"><?php esc_html_e( 'Badges', 'larkline-estates' ); ?></h3>
		<div class="pcl-flex-row pcl-flex-wrap pcl-flex-align-center pcl-gap-16">
			<span class="pcl-badge-1"><?php esc_html_e( 'For sale', 'larkline-estates' ); ?></span>
			<span class="pcl-badge-2"><?php esc_html_e( 'For sale, on a photo', 'larkline-estates' ); ?></span>
			<span class="pcl-badge-3"><?php esc_html_e( 'Under contract', 'larkline-estates' ); ?></span>
			<span class="pcl-badge-4"><?php esc_html_e( 'Sold', 'larkline-estates' ); ?></span>
		</div>

		<h3 class="pcl-title-6 pcl-heading-on-light"><?php esc_html_e( 'Card and form field', 'larkline-estates' ); ?></h3>
		<div class="pcl-flex-row pcl-flex-wrap pcl-gap-24">
			<div class="pcl-card pcl-pad-24 pcl-flex-column pcl-gap-12">
				<span class="pcl-badge-1"><?php esc_html_e( 'Badge', 'larkline-estates' ); ?></span>
				<span class="pcl-title-4 pcl-heading-on-light"><?php esc_html_e( 'Card heading', 'larkline-estates' ); ?></span>
				<span class="pcl-body-m pcl-body-on-light"><?php esc_html_e( 'The card sets its own background, border, radius, padding and inner gap.', 'larkline-estates' ); ?></span>
			</div>
			<div class="field-group pcl-gap-8">
				<span class="field-label"><?php esc_html_e( 'Form field', 'larkline-estates' ); ?></span>
				<input class="field" type="text" value="<?php esc_attr_e( '5432 Orange Ave', 'larkline-estates' ); ?>" readonly>
			</div>
		</div>
	</section>

	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-48 pcl-flex-column pcl-gap-24">
		<h2 class="pcl-title-3 pcl-heading-on-light"><?php esc_html_e( 'Classes', 'larkline-estates' ); ?></h2>
		<p class="pcl-body-m pcl-body-on-light narrow"><?php esc_html_e( 'Every class defined in the stylesheet, with the properties it sets. Names starting with pcl- belong to the framework; the rest were added for this project.', 'larkline-estates' ); ?></p>
		<div class="pcl-flex-column">
			<?php foreach ( $larkline_classes as $larkline_class => $larkline_props ) : ?>
				<div class="guide-row pcl-gap-16">
					<span class="guide-code"><?php echo esc_html( '.' . $larkline_class ); ?></span>
					<span class="pcl-body-s pcl-detail-on-light"><?php echo esc_html( $larkline_props ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
	</section>

	<section data-header="light" class="pcl-bg-light-2 pcl-boxed-m pcl-pad-tb-48 pcl-flex-column pcl-gap-24">
		<h2 class="pcl-title-3 pcl-heading-on-light"><?php esc_html_e( 'Still hard-coded', 'larkline-estates' ); ?></h2>
		<p class="pcl-body-m pcl-body-on-light narrow"><?php esc_html_e( 'Colours, pixel values and sizes written straight into a rule instead of coming from a variable, most used first. This is the clean-up list. Border widths of 0, 1 and 2 pixels are left out, because those are shape rather than design tokens.', 'larkline-estates' ); ?></p>

		<?php if ( $larkline_hard ) : ?>
			<div class="pcl-flex-column">
				<?php foreach ( $larkline_hard as $larkline_value => $larkline_count ) : ?>
					<div class="guide-row pcl-gap-16">
						<span class="guide-code"><?php echo esc_html( $larkline_value ); ?></span>
						<span class="pcl-body-s pcl-detail-on-light">
							<?php
							printf(
								/* translators: %d: how many times the value appears */
								esc_html( _n( 'used %d time', 'used %d times', (int) $larkline_count, 'larkline-estates' ) ),
								(int) $larkline_count
							);
							?>
						</span>
					</div>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="pcl-body-m pcl-body-on-light"><?php esc_html_e( 'Nothing. Every colour, size and spacing value comes from a variable.', 'larkline-estates' ); ?></p>
		<?php endif; ?>
	</section>
</main>
<?php
get_footer();
