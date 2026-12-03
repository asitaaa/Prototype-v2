<?php
/**
 * The homepage.
 *
 * The layout is the theme's, the static content is Pencilino's, and the homes,
 * agents and journal posts come from WordPress.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

get_header();

$larkline_agents = larkline_has_agents()
	? get_posts(
		array(
			'post_type'      => 'larkline_agent',
			'posts_per_page' => 8,
			'orderby'        => 'menu_order title',
			'order'          => 'ASC',
		)
	)
	: array();

$larkline_homes = larkline_has_homes()
	? get_posts(
		array(
			'post_type'      => 'larkline_home',
			'posts_per_page' => 6,
			'orderby'        => 'menu_order date',
			'order'          => 'ASC',
		)
	)
	: array();

$larkline_posts = get_posts( array( 'posts_per_page' => 3 ) );
?>

<main id="content">

	<section data-header="dark" class="hero pcl-boxed-l pcl-pad-tb-128 pcl-body-on-dark" aria-labelledby="hero-title">
		<div class="hero-media">
			<?php
			larkline_image(
				'home.hero.image',
				array(
					'label'         => __( 'Hero photo', 'larkline-estates' ),
					'default'       => 8,
					'size'          => 'larkline-wide',
					'aspect_ratio'  => '16/9',
					'object_fit'    => 'cover',
					'fetchpriority' => 'high',
				)
			);
			?>
		</div>
		<div class="hero-shade"></div>

		<div class="hero-grid pcl-gap-40">
			<div class="hero-copy pcl-flex-column pcl-gap-24">
				<p class="pcl-sub-title pcl-subtitle-on-dark">
					<?php
					larkline_text(
						'home.hero.subtitle',
						array(
							'label'   => __( 'Hero label', 'larkline-estates' ),
							'default' => __( 'Cypress & north Orange County', 'larkline-estates' ),
						)
					);
					?>
				</p>

				<h1 id="hero-title" class="pcl-title-1 pcl-heading-on-dark">
					<?php
					larkline_text(
						'home.hero.title',
						array(
							'label'      => __( 'Hero heading', 'larkline-estates' ),
							'default'    => __( 'One agent, from the first coffee to the closing', 'larkline-estates' ),
							'max_length' => 90,
						)
					);
					?>
				</h1>

				<?php
				larkline_richtext(
					'home.hero.description',
					array(
						'label'   => __( 'Hero text', 'larkline-estates' ),
						'class'   => 'pcl-body-l',
						'default' => __( "We're a small Cypress agency that helps homeowners sell. We take on fewer clients, so every seller gets someone who knows their street and stays with them all the way.", 'larkline-estates' ),
					)
				);
				?>

				<div class="pcl-flex-row pcl-flex-wrap pcl-flex-align-center pcl-gap-24">
					<?php
					larkline_button(
						'home.hero.cta',
						array(
							'label'   => __( 'Hero button', 'larkline-estates' ),
							'class'   => 'pcl-btn-solid',
							'default' => array(
								'text' => __( 'Ask what your home is worth', 'larkline-estates' ),
								'url'  => '#valuation',
							),
							'after'   => '<svg class="icon icon-arrow" aria-hidden="true"><use href="#i-arrow"></use></svg>',
						)
					);

					larkline_button(
						'home.hero.secondary',
						array(
							'label'   => __( 'Hero second link', 'larkline-estates' ),
							'class'   => 'pcl-text-link pcl-link-on-dark',
							'default' => array(
								'text' => __( 'Or see homes for sale', 'larkline-estates' ),
								'url'  => '#homes',
							),
						)
					);
					?>
				</div>
			</div>

			<figure class="hero-quote pcl-card pcl-pad-24 pcl-flex-column pcl-gap-16 pcl-shadow-l">
				<blockquote class="pcl-body-m pcl-body-on-light">
					<?php
					larkline_richtext(
						'home.hero.quote',
						array(
							'label'   => __( 'Hero quote', 'larkline-estates' ),
							'default' => __( '"I left a big firm because clients were passed around. We take on fewer clients so we can really guide them."', 'larkline-estates' ),
						)
					);
					?>
				</blockquote>
				<figcaption class="pcl-flex-row pcl-flex-align-center pcl-gap-12">
					<?php
					larkline_image(
						'home.hero.quote_photo',
						array(
							'label'        => __( 'Hero quote: photo', 'larkline-estates' ),
							'default'      => 9,
							'class'        => 'avatar-m',
							'size'         => 'larkline-avatar',
							'aspect_ratio' => '1/1',
							'object_fit'   => 'cover',
						)
					);
					?>
					<span class="pcl-flex-column">
						<span class="pcl-body-m pcl-heading-on-light"><strong><?php
							larkline_text(
								'home.hero.quote_name',
								array(
									'label'   => __( 'Hero quote: name', 'larkline-estates' ),
									'default' => 'Claire Morgan',
								)
							);
						?></strong></span>
						<span class="pcl-body-s pcl-detail-on-light"><?php
							larkline_text(
								'home.hero.quote_role',
								array(
									'label'   => __( 'Hero quote: role', 'larkline-estates' ),
									'default' => __( 'Founder & managing director', 'larkline-estates' ),
								)
							);
						?></span>
					</span>
				</figcaption>
			</figure>
		</div>
	</section>

	<section data-header="light" class="pcl-bg-light-1 pcl-boxed-l pcl-pad-tb-48" aria-label="<?php esc_attr_e( 'Larkline in numbers', 'larkline-estates' ); ?>">
		<ul class="facts-grid pcl-gap-32">
			<?php
			$larkline_facts = array(
				array( 'home.facts.1', '9 years', __( 'Selling homes from our office on Lincoln Avenue', 'larkline-estates' ), true ),
				array( 'home.facts.2', '1 agent', __( 'Stays with you from the first call to the keys', 'larkline-estates' ), true ),
				array( 'home.facts.3', '4 agents', __( 'Each covers the three cities they know best', 'larkline-estates' ), true ),
				array( 'home.facts.4', __( 'Sales only', 'larkline-estates' ), __( 'No rentals, so selling and buying get our full attention', 'larkline-estates' ), false ),
			);

			foreach ( $larkline_facts as $larkline_fact ) {
				get_template_part(
					'template-parts/components/fact',
					null,
					array(
						'field' => $larkline_fact[0],
						'value' => $larkline_fact[1],
						'label' => $larkline_fact[2],
						'count' => $larkline_fact[3],
					)
				);
			}
			?>
		</ul>
	</section>

	<section id="selling" data-header="dark" class="pcl-bg-dark-1 pcl-boxed-l pcl-pad-tb-128 pcl-body-on-dark" aria-labelledby="selling-title">
		<div class="split-grid pcl-gap-40">
			<div class="pcl-flex-column pcl-gap-40">
				<div class="pcl-flex-column pcl-gap-20">
					<p class="pcl-sub-title pcl-subtitle-on-dark">
						<?php
						larkline_text(
							'home.selling.subtitle',
							array(
								'label'   => __( 'Selling: label', 'larkline-estates' ),
								'default' => __( 'Selling with Larkline', 'larkline-estates' ),
							)
						);
						?>
					</p>
					<h2 id="selling-title" class="pcl-title-2 pcl-heading-on-dark">
						<?php
						larkline_text(
							'home.selling.title',
							array(
								'label'      => __( 'Selling: heading', 'larkline-estates' ),
								'default'    => __( 'Find out what your home is worth from someone who knows your street', 'larkline-estates' ),
								'max_length' => 120,
							)
						);
						?>
					</h2>
				</div>

				<ol class="steps pcl-flex-column pcl-gap-32">
					<?php
					$larkline_steps = array(
						array( 'home.selling.step1', __( 'Tell us about your home', 'larkline-estates' ), __( 'Three short steps, about two minutes. No obligation and no newsletter.', 'larkline-estates' ) ),
						array( 'home.selling.step2', __( 'Meet the agent for your area', 'larkline-estates' ), __( "They walk through the home with you and price it on what's actually sold nearby.", 'larkline-estates' ) ),
						array( 'home.selling.step3', __( 'Sell with one person beside you', 'larkline-estates' ), __( 'The same agent handles photos, viewings, offers and closing. You always know who to call.', 'larkline-estates' ) ),
					);

					foreach ( $larkline_steps as $larkline_index => $larkline_step ) {
						get_template_part(
							'template-parts/components/step',
							null,
							array(
								'field'  => $larkline_step[0],
								'number' => $larkline_index + 1,
								'title'  => $larkline_step[1],
								'text'   => $larkline_step[2],
							)
						);
					}
					?>
				</ol>

				<figure class="placeholder-note pcl-pad-24 pcl-flex-column pcl-gap-12">
					<p class="pcl-sub-title pcl-subtitle-on-dark">
						<?php
						larkline_text(
							'home.selling.quote_label',
							array(
								'label'   => __( 'Seller quote: label', 'larkline-estates' ),
								'default' => __( 'Client quote needed', 'larkline-estates' ),
							)
						);
						?>
					</p>
					<blockquote class="pcl-body-m">
						<?php
						larkline_richtext(
							'home.selling.quote',
							array(
								'label'   => __( 'Seller quote', 'larkline-estates' ),
								'default' => __( 'A short quote from a recent Cypress seller goes here, in their own words, with first name and street.', 'larkline-estates' ),
							)
						);
						?>
					</blockquote>
				</figure>
			</div>

			<?php get_template_part( 'template-parts/valuation-form' ); ?>
		</div>
	</section>

	<section id="homes" data-header="light" class="pcl-bg-light-2 pcl-boxed-l pcl-pad-tb-128 pcl-flex-column pcl-gap-40" aria-labelledby="homes-title">
		<div class="pcl-flex-row pcl-flex-wrap pcl-flex-align-end pcl-flex-justify-between pcl-gap-24">
			<div class="pcl-flex-column pcl-gap-16">
				<p class="pcl-sub-title pcl-subtitle-on-light">
					<?php
					larkline_text(
						'home.homes.subtitle',
						array(
							'label'   => __( 'Homes: label', 'larkline-estates' ),
							'default' => __( 'Homes for sale', 'larkline-estates' ),
						)
					);
					?>
				</p>
				<h2 id="homes-title" class="pcl-title-2 pcl-heading-on-light">
					<?php
					larkline_text(
						'home.homes.title',
						array(
							'label'   => __( 'Homes: heading', 'larkline-estates' ),
							'default' => __( 'On the market right now', 'larkline-estates' ),
						)
					);
					?>
				</h2>
			</div>
			<?php
			larkline_button(
				'home.homes.cta',
				array(
					'label'   => __( 'Homes: button', 'larkline-estates' ),
					'class'   => 'pcl-btn-outline',
					'default' => array(
						'text' => __( 'See all homes', 'larkline-estates' ),
						'url'  => larkline_has_homes() ? get_post_type_archive_link( 'larkline_home' ) : '#homes',
					),
					'after'   => '<svg class="icon icon-arrow" aria-hidden="true"><use href="#i-arrow"></use></svg>',
				)
			);
			?>
		</div>

		<?php if ( $larkline_homes ) : ?>
			<ul class="homes-grid pcl-gap-24">
				<?php foreach ( $larkline_homes as $larkline_home ) : ?>
					<li class="reveal">
						<?php
						get_template_part(
							'template-parts/components/home-card',
							null,
							array( 'home_id' => $larkline_home->ID )
						);
						?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>

	<section id="team" data-header="light" class="pcl-bg-light-2 pcl-boxed-l pcl-pad-tb-128 pcl-flex-column pcl-gap-40" aria-labelledby="team-title">
		<div class="about-grid pcl-gap-40">
			<figure class="photo-frame ratio-3-2 pcl-rounded-l reveal">
				<?php
				larkline_image(
					'home.about.image',
					array(
						'label'           => __( 'About photo', 'larkline-estates' ),
						'default'         => 31,
						'size'            => 'larkline-landscape',
						'aspect_ratio'    => '3/2',
						'object_fit'      => 'cover',
						'object_position' => 'center bottom',
						'loading'         => 'lazy',
					)
				);
				?>
			</figure>
			<div class="pcl-flex-column pcl-gap-20">
				<p class="pcl-sub-title pcl-subtitle-on-light">
					<?php
					larkline_text(
						'home.about.subtitle',
						array(
							'label'   => __( 'About: label', 'larkline-estates' ),
							'default' => __( 'About Larkline', 'larkline-estates' ),
						)
					);
					?>
				</p>
				<h2 id="team-title" class="pcl-title-2 pcl-heading-on-light">
					<?php
					larkline_text(
						'home.about.title',
						array(
							'label'   => __( 'About: heading', 'larkline-estates' ),
							'default' => __( 'Small on purpose', 'larkline-estates' ),
						)
					);
					?>
				</h2>
				<?php
				larkline_richtext(
					'home.about.intro',
					array(
						'label'   => __( 'About: opening line', 'larkline-estates' ),
						'class'   => 'pcl-body-l pcl-body-on-light',
						'default' => __( 'Claire Morgan started Larkline nine years ago, after years at a big firm where clients were handed from desk to desk.', 'larkline-estates' ),
					)
				);

				larkline_richtext(
					'home.about.text',
					array(
						'label'   => __( 'About: text', 'larkline-estates' ),
						'class'   => 'pcl-body-m pcl-body-on-light',
						'default' => __( "Today it's Claire, four agents and Dana in our office on Lincoln Avenue. We take on fewer clients so we can really guide each one, and every client works with one agent from the first conversation to the closing.", 'larkline-estates' ),
					)
				);
				?>
			</div>
		</div>

		<?php if ( $larkline_agents ) : ?>
			<hr class="divider">
			<ul class="team-grid pcl-gap-24">
				<?php foreach ( $larkline_agents as $larkline_agent ) : ?>
					<?php
					get_template_part(
						'template-parts/components/agent-card',
						null,
						array( 'agent_id' => $larkline_agent->ID )
					);
					?>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>

	<?php if ( $larkline_posts ) : ?>
		<section id="journal" data-header="light" class="pcl-bg-light-1 pcl-boxed-m pcl-pad-tb-128 pcl-flex-column pcl-gap-40" aria-labelledby="journal-title">
			<div class="pcl-flex-column pcl-gap-16">
				<p class="pcl-sub-title pcl-subtitle-on-light">
					<?php
					larkline_text(
						'home.journal.subtitle',
						array(
							'label'   => __( 'Journal: label', 'larkline-estates' ),
							'default' => __( 'Journal', 'larkline-estates' ),
						)
					);
					?>
				</p>
				<h2 id="journal-title" class="pcl-title-2 pcl-heading-on-light">
					<?php
					larkline_text(
						'home.journal.title',
						array(
							'label'   => __( 'Journal: heading', 'larkline-estates' ),
							'default' => __( 'Notes from the streets we work', 'larkline-estates' ),
						)
					);
					?>
				</h2>
			</div>

			<ul class="article-list">
				<?php
				foreach ( $larkline_posts as $larkline_post ) :
					$larkline_cats = get_the_category( $larkline_post->ID );
					?>
					<li>
						<a class="article-row pcl-pad-tb-24 pcl-gap-24" href="<?php echo esc_url( get_permalink( $larkline_post ) ); ?>">
							<span class="article-label pcl-sub-title pcl-subtitle-on-light">
								<?php echo esc_html( $larkline_cats ? $larkline_cats[0]->name : get_the_date( '', $larkline_post ) ); ?>
							</span>
							<?php
							larkline_region_open( 'wordpress', larkline_edit_url( $larkline_post->ID ), 'title', __( 'Post title', 'larkline-estates' ) );
							printf(
								'<span class="article-title pcl-title-5 pcl-use-heading-font pcl-heading-on-light">%s</span>',
								esc_html( get_the_title( $larkline_post ) )
							);
							larkline_region_close();
							?>
							<span class="article-arrow" aria-hidden="true"><?php larkline_icon( 'arrow', 'icon-arrow' ); ?></span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

</main>

<?php /* The sticky "Our streets" stack runs on into the footer, which is its last layer. */ ?>
<div class="stack" data-stack>
	<?php
	get_template_part(
		'template-parts/components/street-panel',
		null,
		array(
			'field'   => 'home.streets.intro',
			'image'   => 22,
			'heading' => 'h2',
			'title'   => __( 'Every agent knows three cities by heart', 'larkline-estates' ),
			'text'    => __( "We don't cover all of Southern California. Each agent sticks to the streets they know, so the price on your home comes from someone who's walked the block.", 'larkline-estates' ),
			'label'   => __( 'Our streets', 'larkline-estates' ),
		)
	);


	$larkline_street_images = array( 23, 24, 25, 26 );

	foreach ( array_slice( $larkline_agents, 0, 4 ) as $larkline_index => $larkline_agent ) {
		get_template_part(
			'template-parts/components/street-panel',
			null,
			array(
				'field' => 'home.streets.' . ( $larkline_index + 1 ),
				'image' => isset( $larkline_street_images[ $larkline_index ] ) ? $larkline_street_images[ $larkline_index ] : 0,
				'agent' => $larkline_agent->ID,
				'title' => larkline_service_areas(
					$larkline_agent->ID,
					', ',
					/* translators: joins the last two city names in a heading, as in "Cypress, La Palma & Buena Park". */
					_x( '&', 'city list conjunction', 'larkline-estates' )
				),
				'text'  => (string) larkline_meta( $larkline_agent->ID, 'area_note' ),
				'enter' => 3 === $larkline_index ? 'left' : '',
				'label' => larkline_service_areas( $larkline_agent->ID, ', ' ),
			)
		);
	}
	?>

	<section data-header="dark" data-enter="right" class="stack-panel pcl-bg-dark-1" aria-label="<?php esc_attr_e( 'Thinking of selling?', 'larkline-estates' ); ?>">
		<div class="stack-inner">
			<div class="stack-media">
				<?php
				larkline_image(
					'home.closing.image',
					array(
						'label'        => __( 'Closing band photo', 'larkline-estates' ),
						'default'      => 8,
						'size'         => 'larkline-wide',
						'aspect_ratio' => '16/9',
						'object_fit'   => 'cover',
						'loading'      => 'lazy',
					)
				);
				?>
			</div>
			<div class="stack-shade-top"></div>
			<div class="stack-content-top pcl-boxed-l pcl-pad-tb-128 pcl-flex-column pcl-gap-20 pcl-body-on-dark pcl-flex-align-center pcl-text-center">
				<p class="pcl-sub-title pcl-subtitle-on-dark">
					<?php
					larkline_text(
						'home.closing.subtitle',
						array(
							'label'   => __( 'Closing band: label', 'larkline-estates' ),
							'default' => __( 'Thinking of selling?', 'larkline-estates' ),
						)
					);
					?>
				</p>
				<h2 class="pcl-title-2 pcl-heading-on-dark stack-title narrow">
					<?php
					larkline_text(
						'home.closing.title',
						array(
							'label'      => __( 'Closing band: heading', 'larkline-estates' ),
							'default'    => __( 'Start with a number from someone who knows your street', 'larkline-estates' ),
							'max_length' => 100,
						)
					);
					?>
				</h2>
				<?php
				larkline_button(
					'home.closing.cta',
					array(
						'label'   => __( 'Closing band: button', 'larkline-estates' ),
						'class'   => 'pcl-btn-solid',
						'default' => array(
							'text' => __( 'Ask what your home is worth', 'larkline-estates' ),
							'url'  => '#valuation',
						),
						'after'   => '<svg class="icon icon-arrow" aria-hidden="true"><use href="#i-arrow"></use></svg>',
					)
				);
				?>
			</div>
		</div>
		<div class="stack-dim" aria-hidden="true"></div>
	</section>

<?php
get_footer( null, array( 'in_stack' => true ) );
