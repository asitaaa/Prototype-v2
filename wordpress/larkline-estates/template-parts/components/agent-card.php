<?php
/**
 * Agent card for the team grid.
 *
 * The agent is a WordPress record, so every value is marked as its own
 * managed region and edited on the agent's own screen. A region is a <div>,
 * so it goes around the element that holds the value, never inside it.
 *
 * @param int $args['agent_id'] Agent post ID.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

$args     = wp_parse_args( $args, array( 'agent_id' => 0 ) );
$agent_id = (int) $args['agent_id'];

if ( ! $agent_id ) {
	return;
}

$edit     = larkline_edit_url( $agent_id );
$role     = larkline_meta( $agent_id, 'role' );
$area     = larkline_service_areas( $agent_id );
$phone    = larkline_meta( $agent_id, 'phone' );
$whatsapp = larkline_meta( $agent_id, 'whatsapp' );
$email    = larkline_meta( $agent_id, 'email' );
$line     = trim( $role . ( $role && $area ? ' · ' : '' ) . $area );
?>
<li class="agent-card pcl-flex-column pcl-gap-16 reveal">
	<div class="photo-frame ratio-4-5 pcl-rounded-m agent-photo">
		<?php
		larkline_region_open( 'wordpress', $edit, 'featured_image', __( 'Agent photo', 'larkline-estates' ) );
		echo get_the_post_thumbnail( $agent_id, 'larkline-portrait', array( 'loading' => 'lazy' ) );
		larkline_region_close();
		?>
	</div>

	<div class="pcl-flex-column pcl-gap-4">
		<?php larkline_region_open( 'wordpress', $edit, 'title', __( 'Agent name', 'larkline-estates' ) ); ?>
		<h3 class="pcl-title-5 pcl-heading-on-light"><a class="agent-link" href="<?php echo esc_url( (string) get_permalink( $agent_id ) ); ?>"><?php echo esc_html( get_the_title( $agent_id ) ); ?></a></h3>
		<?php
		larkline_region_close();

		if ( '' !== $line ) {
			larkline_region_open( 'wordpress', $edit, 'name:_larkline_role', __( 'Role and area', 'larkline-estates' ) );
			printf( '<p class="pcl-body-s pcl-detail-on-light">%s</p>', esc_html( $line ) );
			larkline_region_close();
		}
		?>
	</div>

	<ul class="contact-list pcl-flex-column pcl-gap-8">
		<?php if ( $phone ) : ?>
			<li>
				<?php larkline_region_open( 'wordpress', $edit, 'name:_larkline_phone', __( 'Agent phone', 'larkline-estates' ) ); ?>
				<a class="contact-link" href="<?php echo esc_url( 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) ); ?>">
					<?php larkline_icon( 'phone' ); ?><?php echo esc_html( $phone ); ?>
				</a>
				<?php larkline_region_close(); ?>
			</li>
		<?php endif; ?>

		<?php if ( $whatsapp ) : ?>
			<li>
				<?php larkline_region_open( 'wordpress', $edit, 'name:_larkline_whatsapp', __( 'Agent WhatsApp', 'larkline-estates' ) ); ?>
				<a class="contact-link" href="<?php echo esc_url( 'https://wa.me/' . preg_replace( '/[^\d]/', '', $whatsapp ) ); ?>">
					<?php larkline_icon( 'chat' ); ?><?php esc_html_e( 'WhatsApp', 'larkline-estates' ); ?>
				</a>
				<?php larkline_region_close(); ?>
			</li>
		<?php endif; ?>

		<?php if ( $email ) : ?>
			<li>
				<?php larkline_region_open( 'wordpress', $edit, 'name:_larkline_email', __( 'Agent email', 'larkline-estates' ) ); ?>
				<a class="contact-link" href="<?php echo esc_url( 'mailto:' . $email ); ?>">
					<?php larkline_icon( 'mail' ); ?><?php echo esc_html( $email ); ?>
				</a>
				<?php larkline_region_close(); ?>
			</li>
		<?php endif; ?>
	</ul>
</li>
