<?php
/**
 * The search form.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

$larkline_id = 'search-' . wp_unique_id();
?>
<form class="search-form pcl-gap-12" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="visually-hidden" for="<?php echo esc_attr( $larkline_id ); ?>">
		<?php
		larkline_text(
			'search.form.label',
			array(
				'label'   => __( 'Search: field label', 'larkline-estates' ),
				'default' => __( 'Search this site', 'larkline-estates' ),
			)
		);
		?>
	</label>
	<input class="field" id="<?php echo esc_attr( $larkline_id ); ?>" type="search" name="s"
		value="<?php echo esc_attr( get_search_query() ); ?>"
		placeholder="<?php echo esc_attr( larkline_get_text( 'search.form.hint', __( 'Street, city or keyword', 'larkline-estates' ) ) ); ?>">
	<button class="pcl-btn-solid" type="submit">
		<?php larkline_icon( 'search' ); ?>
		<?php
		larkline_text(
			'search.form.button',
			array(
				'label'      => __( 'Search: button', 'larkline-estates' ),
				'default'    => __( 'Search', 'larkline-estates' ),
				'max_length' => 30,
			)
		);
		?>
	</button>
</form>
