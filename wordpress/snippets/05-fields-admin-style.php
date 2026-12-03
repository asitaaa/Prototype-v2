<?php
/**
 * Fields admin style.
 *
 * The shared look of every hand-built field group on this site: sections,
 * labels, help text, rows, repeaters and image pickers. One stylesheet so the
 * Homes and Agents screens cannot drift apart.
 *
 * Loads on post edit screens only. Colours come from the user's own admin
 * colour scheme, so nothing new is introduced.
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}

		wp_register_style( 'larkline-fields', false, array(), '1.1.0' );
		wp_enqueue_style( 'larkline-fields' );
		wp_add_inline_style( 'larkline-fields', larkline_fields_admin_css() );
	}
);

/**
 * The stylesheet itself.
 *
 * @return string
 */
function larkline_fields_admin_css() {
	return <<<'CSS'
.larkline-fields {
	--larkline-input-height: 36px;
	--larkline-radius: 4px;
	--larkline-icon: 16px;
	--larkline-line: #dcdcde;
	--larkline-muted: #646970;
	display: flex;
	flex-direction: column;
	gap: 24px;
	margin: 0;
}

/* Sections: a title with a thin divider under it, fields straight on the panel. */
.larkline-section { display: flex; flex-direction: column; gap: 12px; }
.larkline-section__title {
	margin: 0;
	padding-bottom: 8px;
	border-bottom: 1px solid var(--larkline-line);
	font-size: 16px;
	font-weight: 600;
	line-height: 1.4;
}

/* Rows: columns chosen per row, one column below 782px. */
.larkline-row { display: grid; grid-template-columns: repeat(var(--larkline-cols, 1), minmax(0, 1fr)); gap: 12px 16px; align-items: start; }
.larkline-field { display: flex; flex-direction: column; gap: 4px; min-width: 0; }
.larkline-field__label { font-size: 13px; font-weight: 600; line-height: 1.4; }
.larkline-field__help { font-size: 12px; color: var(--larkline-muted); line-height: 1.4; }
/* Single fields: help sits under the input, so labels in one row stay aligned. */
.larkline-field--block .larkline-field__help { order: -1; }

.larkline-fields input[type="text"],
.larkline-fields input[type="url"],
.larkline-fields input[type="number"],
.larkline-fields select {
	height: var(--larkline-input-height);
	border-radius: var(--larkline-radius);
	width: 100%;
	max-width: none;
	margin: 0;
}
.larkline-fields textarea { border-radius: var(--larkline-radius); width: 100%; margin: 0; }

/* Repeater: white rows with a thin border, directly on the panel. */
.larkline-repeater { display: flex; flex-direction: column; gap: 8px; }
.larkline-repeater__list { display: flex; flex-direction: column; gap: 8px; margin: 0; }
.larkline-repeater__row {
	display: grid;
	grid-template-columns: auto auto minmax(0, 1fr) auto;
	gap: 12px;
	align-items: center;
	padding: 10px 12px;
	background: #fff;
	border: 1px solid var(--larkline-line);
	border-radius: var(--larkline-radius);
}
.larkline-repeater__row.larkline-is-dragging { opacity: 0.6; }
.larkline-repeater__placeholder { height: 64px; border: 1px dashed var(--larkline-line); border-radius: var(--larkline-radius); }

.larkline-handle {
	display: grid;
	place-items: center;
	width: 24px;
	height: var(--larkline-input-height);
	color: var(--larkline-muted);
	cursor: grab;
}
.larkline-handle svg { width: var(--larkline-icon); height: var(--larkline-icon); fill: currentColor; }

.larkline-thumb {
	display: grid;
	place-items: center;
	width: 72px;
	height: 48px;
	overflow: hidden;
	background: #f0f0f1;
	border: 1px solid var(--larkline-line);
	border-radius: var(--larkline-radius);
	color: var(--larkline-muted);
	font-size: 11px;
}
.larkline-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
/* Thumbnail on the left, Choose and Remove beside it, centred together. */
.larkline-media { display: flex; align-items: center; gap: 8px; }

/* A room row carries more than a label, so its fields stack inside the row. */
.larkline-repeater__row--room { align-items: start; }
.larkline-repeater__row--room > .larkline-handle,
.larkline-repeater__row--room > .larkline-media,
.larkline-repeater__row--room > .larkline-row-actions { margin-top: 18px; }
.larkline-room-fields { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.4fr); gap: 12px 16px; min-width: 0; }
.larkline-spot { grid-column: 1 / -1; display: flex; flex-direction: column; gap: 4px; }
.larkline-spot__inputs { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 8px; }
.larkline-spot__one { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.larkline-spot__one label { font-size: 12px; color: var(--larkline-muted); }

.larkline-row-actions { display: flex; align-items: center; gap: 4px; }
.larkline-icon-btn {
	display: grid;
	place-items: center;
	width: var(--larkline-input-height);
	height: var(--larkline-input-height);
	padding: 0;
	color: var(--larkline-muted);
	background: none;
	border: 1px solid transparent;
	border-radius: var(--larkline-radius);
	cursor: pointer;
	text-decoration: none;
}
.larkline-icon-btn:hover { color: #1d2327; border-color: var(--larkline-line); }
.larkline-icon-btn:focus-visible { outline: 2px solid var(--wp-admin-theme-color, #2271b1); outline-offset: 1px; }
.larkline-icon-btn svg { width: var(--larkline-icon); height: var(--larkline-icon); fill: currentColor; }
.larkline-icon-btn[disabled] { opacity: 0.4; cursor: default; }

/* Related items shown from the other side of a relation: read-only rows. */
.larkline-related { display: flex; flex-direction: column; gap: 8px; margin: 0; list-style: none; }
.larkline-related__row {
	display: grid;
	grid-template-columns: minmax(0, 1fr) auto auto;
	gap: 12px;
	align-items: center;
	min-height: var(--larkline-input-height);
	padding: 6px 12px;
	background: #fff;
	border: 1px solid var(--larkline-line);
	border-radius: var(--larkline-radius);
}
.larkline-related__title { font-size: 13px; font-weight: 600; text-decoration: none; }
.larkline-related__meta { font-size: 12px; color: var(--larkline-muted); }
.larkline-related__view { font-size: 12px; }

.larkline-empty { font-size: 13px; color: var(--larkline-muted); }
.larkline-undo { font-size: 13px; color: var(--larkline-muted); }
.larkline-undo[hidden] { display: none; }

@media (max-width: 782px) {
	.larkline-row { grid-template-columns: minmax(0, 1fr); }
	.larkline-related__row { grid-template-columns: minmax(0, 1fr) auto; }
	.larkline-repeater__row { grid-template-columns: auto minmax(0, 1fr); grid-template-areas: "handle media" "field field" "actions actions"; }
	.larkline-room-fields { grid-template-columns: minmax(0, 1fr); }
	.larkline-spot__inputs { grid-template-columns: repeat(2, minmax(0, 1fr)); }
	.larkline-repeater__row > .larkline-handle { grid-area: handle; }
	.larkline-repeater__row > .larkline-media { grid-area: media; }
	.larkline-repeater__row > .larkline-field { grid-area: field; }
	.larkline-repeater__row > .larkline-room-fields { grid-area: field; }
	.larkline-repeater__row > .larkline-row-actions { grid-area: actions; justify-content: flex-end; }
}
CSS;
}
