<?php
/**
 * The logged-in dashboard: how its form fields look.
 *
 * The "Larkline agent dashboard" snippet decides who may edit what and does
 * the saving. This file only renders, in the theme's own classes, the fields
 * that snippet declares. Every reader checks that the snippet is active, so
 * the site keeps working when it is switched off.
 *
 * @package Larkline_Estates
 */

defined( 'ABSPATH' ) || exit;

/**
 * Is the dashboard available? (Registered by the agent dashboard snippet.)
 *
 * @return bool
 */
function larkline_has_dashboard() {
	return function_exists( 'larkline_dashboard_user_may_use' );
}

/**
 * The address of a dashboard page, or the homepage when the snippet is off.
 *
 * @param string $which dashboard or editor.
 * @param array  $args  Query arguments.
 * @return string
 */
function larkline_dashboard_link( $which, $args = array() ) {
	if ( ! function_exists( 'larkline_dashboard_url' ) ) {
		return home_url( '/' );
	}

	return larkline_dashboard_url( $which, $args );
}

/**
 * Why the person looking at a dashboard page cannot use it.
 *
 * @param int $user_id WordPress user ID.
 * @return string '', 'signed_out', 'capability' or 'link'.
 */
function larkline_dashboard_why_blocked( $user_id ) {
	if ( ! function_exists( 'larkline_dashboard_blocked_reason' ) ) {
		return 'capability';
	}

	return larkline_dashboard_blocked_reason( $user_id );
}

/**
 * The sentence that explains it, said accurately for each cause.
 *
 * @param string $reason From larkline_dashboard_why_blocked().
 */
function larkline_dashboard_blocked_text( $reason ) {
	if ( 'link' === $reason ) {
		larkline_text(
			'dashboard.no_link',
			array(
				'label'   => __( 'Dashboard: no agent linked', 'larkline-estates' ),
				'default' => __( 'This account has the right role, but no agent profile points at it yet. Ask the office to open your agent profile and choose your login under Signing in.', 'larkline-estates' ),
			)
		);

		return;
	}

	larkline_text(
		'dashboard.no_role',
		array(
			'label'   => __( 'Dashboard: wrong role', 'larkline-estates' ),
			'default' => __( 'This account is signed in, but it does not have the Larkline agent role, so it cannot manage properties. Ask the office to change its role in WordPress under Users.', 'larkline-estates' ),
		)
	);
}

/**
 * One field on the property form.
 *
 * @param int    $home_id Property post ID, or 0 for a new one.
 * @param string $key     Field key.
 * @param array  $field   Field definition from the snippet.
 */
function larkline_form_field( $home_id, $key, $field ) {
	$name  = '_larkline_' . $key;
	$value = $home_id ? get_post_meta( $home_id, $name, true ) : '';
	$help  = isset( $field['help'] ) ? $field['help'] : '';
	$id    = 'field-' . $key;
	?>
	<div class="form-field pcl-flex-column pcl-gap-4">
		<label class="form-label pcl-body-s" for="<?php echo esc_attr( $id ); ?>">
			<?php echo esc_html( $field['label'] ); ?>
		</label>

		<?php if ( '' !== $help ) : ?>
			<span class="form-help pcl-body-s pcl-detail-on-light"><?php echo esc_html( $help ); ?></span>
		<?php endif; ?>

		<?php
		switch ( $field['input'] ) {
			case 'multiline':
				printf(
					'<textarea class="form-input" id="%1$s" name="%2$s" rows="5">%3$s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_textarea( $value )
				);
				break;

			case 'select':
				printf( '<select class="form-input" id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $field['options'] as $option_value => $option_label ) {
					printf(
						'<option value="%1$s"%2$s>%3$s</option>',
						esc_attr( $option_value ),
						selected( $value, $option_value, false ),
						esc_html( $option_label )
					);
				}
				echo '</select>';
				break;

			case 'number':
				printf(
					'<input class="form-input" type="number" id="%1$s" name="%2$s" value="%3$s"%4$s%5$s%6$s inputmode="decimal">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					isset( $field['min'] ) ? ' min="' . esc_attr( $field['min'] ) . '"' : '',
					isset( $field['max'] ) ? ' max="' . esc_attr( $field['max'] ) . '"' : '',
					isset( $field['step'] ) ? ' step="' . esc_attr( $field['step'] ) . '"' : ''
				);
				break;

			case 'date':
				printf(
					'<input class="form-input" type="date" id="%1$s" name="%2$s" value="%3$s">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value )
				);
				break;

			default:
				// tel, email and url get the input type that matches, so a
				// phone brings up a keypad and a browser can check an address.
				$types = array(
					'tel'   => 'tel',
					'email' => 'email',
					'url'   => 'url',
				);

				printf(
					'<input class="form-input" type="%1$s" id="%2$s" name="%3$s" value="%4$s"%5$s>',
					esc_attr( isset( $types[ $field['input'] ] ) ? $types[ $field['input'] ] : 'text' ),
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					isset( $field['placeholder'] ) ? ' placeholder="' . esc_attr( $field['placeholder'] ) . '"' : ''
				);
		}
		?>
	</div>
	<?php
}

/**
 * One detail row: a room of the property.
 *
 * @param int   $index Row position, or -1 for the blank template row.
 * @param array $room  Saved values.
 */
function larkline_form_room_row( $index, $room = array() ) {
	$room  = wp_parse_args(
		$room,
		array( 'image' => 0, 'label' => '', 'note' => '', 'x' => '', 'y' => '', 'w' => '', 'h' => '' )
	);
	$slot  = ( $index < 0 ) ? '__i__' : (int) $index;
	$name  = '_larkline_rooms[' . $slot . ']';
	$uid   = 'room-' . ( $index < 0 ? 'x' : (int) $index );
	$image = (int) $room['image'];
	$thumb = $image ? wp_get_attachment_image( $image, 'thumbnail' ) : '';
	?>
	<li class="room-row pcl-gap-16">
		<div class="room-photo pcl-flex-column pcl-gap-8">
			<span class="room-thumb pcl-rounded-s" data-room-thumb data-empty="<?php esc_attr_e( 'No photo', 'larkline-estates' ); ?>">
				<?php
				echo $thumb
					? wp_kses_post( $thumb )
					: '<span class="pcl-body-s pcl-detail-on-light">' . esc_html__( 'No photo', 'larkline-estates' ) . '</span>';
				?>
			</span>
			<div class="pcl-flex-row pcl-gap-8">
				<button type="button" class="room-action pcl-body-s" data-room-choose>
					<?php esc_html_e( 'Choose', 'larkline-estates' ); ?>
				</button>
				<button type="button" class="room-action pcl-body-s" data-room-clear>
					<?php esc_html_e( 'Remove', 'larkline-estates' ); ?>
				</button>
			</div>
			<input type="hidden" data-room-field="image" name="<?php echo esc_attr( $name . '[image]' ); ?>" value="<?php echo esc_attr( $image ? $image : '' ); ?>">
		</div>

		<div class="room-fields pcl-gap-16">
			<div class="form-field pcl-flex-column pcl-gap-4">
				<label class="form-label pcl-body-s" for="<?php echo esc_attr( $uid . '-label' ); ?>">
					<?php esc_html_e( 'Room', 'larkline-estates' ); ?>
				</label>
				<input class="form-input" type="text" id="<?php echo esc_attr( $uid . '-label' ); ?>" data-room-field="label" name="<?php echo esc_attr( $name . '[label]' ); ?>" value="<?php echo esc_attr( $room['label'] ); ?>" placeholder="<?php esc_attr_e( 'Kitchen', 'larkline-estates' ); ?>">
			</div>

			<div class="form-field pcl-flex-column pcl-gap-4">
				<label class="form-label pcl-body-s" for="<?php echo esc_attr( $uid . '-note' ); ?>">
					<?php esc_html_e( 'What to say about it', 'larkline-estates' ); ?>
				</label>
				<input class="form-input" type="text" id="<?php echo esc_attr( $uid . '-note' ); ?>" data-room-field="note" name="<?php echo esc_attr( $name . '[note]' ); ?>" value="<?php echo esc_attr( $room['note'] ); ?>" placeholder="<?php esc_attr_e( 'Counters down both long walls.', 'larkline-estates' ); ?>">
			</div>

			<div class="room-spot pcl-flex-column pcl-gap-4">
				<span class="form-label pcl-body-s"><?php esc_html_e( 'Where it is on the floor plan', 'larkline-estates' ); ?></span>
				<span class="form-help pcl-body-s pcl-detail-on-light">
					<?php esc_html_e( 'Percentages of the plan image. Leave width or height empty and the room has no spot on the plan; it still shows in the tour.', 'larkline-estates' ); ?>
				</span>
				<div class="room-spot__inputs pcl-gap-8">
					<?php
					$sides = array(
						'x' => __( 'Left %', 'larkline-estates' ),
						'y' => __( 'Top %', 'larkline-estates' ),
						'w' => __( 'Width %', 'larkline-estates' ),
						'h' => __( 'Height %', 'larkline-estates' ),
					);

					foreach ( $sides as $side => $side_label ) :
						$shown = ( '' === $room[ $side ] || 0 == $room[ $side ] ) ? '' : $room[ $side ];
						?>
						<span class="pcl-flex-column pcl-gap-4">
							<label class="form-label pcl-body-s" for="<?php echo esc_attr( $uid . '-' . $side ); ?>">
								<?php echo esc_html( $side_label ); ?>
							</label>
							<input class="form-input" type="number" id="<?php echo esc_attr( $uid . '-' . $side ); ?>" data-room-field="<?php echo esc_attr( $side ); ?>" name="<?php echo esc_attr( $name . '[' . $side . ']' ); ?>" value="<?php echo esc_attr( $shown ); ?>" min="0" max="100" step="0.01" inputmode="decimal">
						</span>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<div class="room-actions pcl-flex-column pcl-gap-8">
			<button type="button" class="room-action pcl-body-s" data-room-move="up" aria-label="<?php esc_attr_e( 'Move room up', 'larkline-estates' ); ?>">&uarr;</button>
			<button type="button" class="room-action pcl-body-s" data-room-move="down" aria-label="<?php esc_attr_e( 'Move room down', 'larkline-estates' ); ?>">&darr;</button>
			<button type="button" class="room-action pcl-body-s" data-room-remove aria-label="<?php esc_attr_e( 'Delete room', 'larkline-estates' ); ?>">&times;</button>
		</div>
	</li>
	<?php
}

/**
 * The status of a property, said plainly for its own agent.
 *
 * @param WP_Post $home Property.
 * @return array{label:string,badge:string}
 */
function larkline_dashboard_state( $home ) {
	if ( 'publish' === $home->post_status ) {
		$status = larkline_home_status( $home->ID );

		return array(
			'label' => sprintf(
				/* translators: %s: listing status, such as For sale */
				__( 'Live · %s', 'larkline-estates' ),
				$status['label']
			),
			'badge' => $status['badge'],
		);
	}

	$map = array(
		'draft'   => __( 'Draft · not visible yet', 'larkline-estates' ),
		'pending' => __( 'Waiting for review', 'larkline-estates' ),
		'future'  => __( 'Scheduled', 'larkline-estates' ),
		'private' => __( 'Private', 'larkline-estates' ),
	);

	return array(
		'label' => isset( $map[ $home->post_status ] ) ? $map[ $home->post_status ] : ucfirst( $home->post_status ),
		'badge' => 'pcl-badge-1',
	);
}
