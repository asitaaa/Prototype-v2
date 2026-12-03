<?php
/**
 * The signed-in strip across the top of every page.
 *
 * Who is signed in belongs to WordPress and, when they are an agent, to the
 * agent record: the photo and the name are marked as managed regions and
 * edited on the agent's own screen. Only the two labels are Pencilino
 * fields, and they read the same everywhere because this part lives in one
 * file.
 *
 * The photo is a link: to their own profile for an agent, to the Agents
 * screen for the office. The office has no agent record, so what it sees
 * under that link is the initials and never a managed region; the region
 * only appears for an agent, who has no Dev mode to click it with.
 *
 * Renders nothing for a visitor who is not signed in.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_user_logged_in() ) {
	return;
}

$larkline_me    = wp_get_current_user();
$larkline_agent = function_exists( 'larkline_dashboard_agent_for_user' )
	? larkline_dashboard_agent_for_user( $larkline_me->ID )
	: null;

$larkline_name = $larkline_agent ? get_the_title( $larkline_agent ) : $larkline_me->display_name;
$larkline_role = $larkline_agent ? larkline_meta( $larkline_agent->ID, 'role' ) : '';
$larkline_desk = larkline_has_dashboard() && larkline_dashboard_user_may_use( $larkline_me->ID );

/*
 * Where the photo goes. An agent has a profile of their own, on the front
 * end. The office has no agent record, so it goes to the Agents screen and
 * picks one there: the same place it already edits them, rather than a
 * second way into the same fields.
 */
$larkline_profile = '';
$larkline_profile_label = '';

if ( $larkline_desk && $larkline_agent ) {
	$larkline_profile       = larkline_dashboard_link( 'profile' );
	$larkline_profile_label = __( 'Edit my profile', 'larkline-estates' );
} elseif ( current_user_can( 'edit_others_posts' ) && post_type_exists( 'larkline_agent' ) ) {
	$larkline_profile       = admin_url( 'edit.php?post_type=larkline_agent' );
	$larkline_profile_label = __( 'Edit agents', 'larkline-estates' );
}

// Initials rather than a Gravatar: no request leaves the site for a photo.
$larkline_initials = '';

foreach ( preg_split( '/\s+/', trim( (string) $larkline_name ) ) as $larkline_word ) {
	if ( '' !== $larkline_word && mb_strlen( $larkline_initials ) < 2 ) {
		$larkline_initials .= mb_strtoupper( mb_substr( $larkline_word, 0, 1 ) );
	}
}
?>
<div class="account-strip pcl-boxed-l pcl-flex-row pcl-flex-align-center pcl-flex-justify-between pcl-gap-16">

	<div class="account-strip__who pcl-flex-row pcl-flex-align-center pcl-gap-12">
		<?php
		/*
		 * The photo is the way to your own details. Only an agent gets the
		 * link: the office has no agent record of its own, so for the people
		 * who use Dev mode the picture is still a plain managed region with
		 * nothing wrapped around it.
		 */
		if ( '' !== $larkline_profile ) {
			printf(
				'<a class="account-strip__me" href="%s" title="%s">',
				esc_url( $larkline_profile ),
				esc_attr( $larkline_profile_label )
			);
		}

		if ( $larkline_agent && has_post_thumbnail( $larkline_agent->ID ) ) {
			larkline_region_open(
				'wordpress',
				larkline_edit_url( $larkline_agent->ID ),
				'featured_image',
				__( 'Agent photo', 'larkline-estates' )
			);
			echo get_the_post_thumbnail(
				$larkline_agent->ID,
				'larkline-avatar',
				array(
					'class'   => 'avatar-s',
					'alt'     => '',
					'loading' => 'lazy',
				)
			);
			larkline_region_close();
		} else {
			printf(
				'<span class="account-strip__initials avatar-s" aria-hidden="true">%s</span>',
				esc_html( $larkline_initials )
			);
		}

		if ( '' !== $larkline_profile ) {
			// The picture itself has no alt text, so the link says where it goes.
			printf(
				'<span class="visually-hidden">%s</span></a>',
				esc_html( $larkline_profile_label )
			);
		}
		?>

		<span class="pcl-flex-row pcl-flex-wrap pcl-flex-align-center pcl-gap-8">
			<?php
			if ( $larkline_agent ) {
				larkline_region_open(
					'wordpress',
					larkline_edit_url( $larkline_agent->ID ),
					'title',
					__( 'Agent name', 'larkline-estates' )
				);
			}
			?>
			<span class="account-strip__name pcl-body-s"><?php echo esc_html( $larkline_name ); ?></span>
			<?php
			if ( $larkline_agent ) {
				larkline_region_close();
			}

			if ( '' !== (string) $larkline_role ) {
				printf(
					'<span class="account-strip__role pcl-body-s">%s</span>',
					esc_html( $larkline_role )
				);
			}
			?>
		</span>
	</div>

	<div class="account-strip__actions pcl-flex-row pcl-flex-align-center pcl-gap-16">
		<?php if ( $larkline_desk ) : ?>
			<a class="account-strip__link pcl-body-s" href="<?php echo esc_url( larkline_dashboard_link( 'dashboard' ) ); ?>">
				<?php
				larkline_text(
					'global.account.desk',
					array(
						'label'   => __( 'Signed-in strip: link to the dashboard', 'larkline-estates' ),
						'default' => __( 'My properties', 'larkline-estates' ),
					)
				);
				?>
			</a>
		<?php endif; ?>

		<a class="account-strip__out pcl-body-s" href="<?php echo esc_url( wp_logout_url() ); ?>">
			<?php
			larkline_text(
				'global.account.logout',
				array(
					'label'   => __( 'Signed-in strip: log out', 'larkline-estates' ),
					'default' => __( 'Log out', 'larkline-estates' ),
				)
			);
			?>
		</a>
	</div>
</div>
