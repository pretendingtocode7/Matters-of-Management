<?php
/**
 * Edit-screen fields for engagements, published works and partners.
 *
 * @package MomCore
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'add_meta_boxes',
	static function (): void {
		foreach ( array_keys( mom_meta_fields() ) as $post_type ) {
			add_meta_box( 'mom_details', 'Details', 'mom_render_meta_box', $post_type, 'normal', 'high' );
		}
	}
);

/**
 * Print the fields.
 *
 * @param WP_Post $post Post being edited.
 */
function mom_render_meta_box( WP_Post $post ): void {
	$fields = mom_meta_fields()[ $post->post_type ] ?? array();
	wp_nonce_field( 'mom_save_details_' . $post->ID, 'mom_details_nonce' );

	echo '<table class="form-table" role="presentation"><tbody>';
	foreach ( $fields as $key => $field ) {
		$id    = 'mom-field-' . sanitize_html_class( ltrim( $key, '_' ) );
		$value = (string) get_post_meta( $post->ID, $key, true );
		$help  = $field['help'] ? '<p class="description">' . esc_html( $field['help'] ) . '</p>' : '';

		if ( 'select' === $field['type'] ) {
			printf( '<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><select id="%1$s" name="%3$s">', esc_attr( $id ), esc_html( $field['label'] ), esc_attr( $key ) );
			foreach ( $field['options'] ?? array() as $option => $label ) {
				printf( '<option value="%s"%s>%s</option>', esc_attr( $option ), selected( $value, (string) $option, false ), esc_html( $label ) );
			}
			echo '</select>' . wp_kses_post( $help ) . '</td></tr>';
			continue;
		}
		printf(
			'<tr><th scope="row"><label for="%1$s">%2$s</label></th><td><input type="%3$s" id="%1$s" name="%4$s" value="%5$s" class="regular-text" />%6$s</td></tr>',
			esc_attr( $id ),
			esc_html( $field['label'] ),
			esc_attr( $field['type'] ),
			esc_attr( $key ),
			esc_attr( $value ),
			wp_kses_post( $help )
		);
	}
	echo '</tbody></table>';
}

add_action(
	'save_post',
	static function ( int $post_id, WP_Post $post ): void {
		$fields = mom_meta_fields()[ $post->post_type ] ?? null;
		if ( null === $fields || ! isset( $_POST['mom_details_nonce'] ) ) {
			return;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['mom_details_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, 'mom_save_details_' . $post_id ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( $fields as $key => $field ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by the field callback on the next line.
			$raw   = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
			$value = is_string( $raw ) ? call_user_func( $field['sanitize'], $raw ) : '';
			if ( '' === $value ) {
				delete_post_meta( $post_id, $key );
			} else {
				update_post_meta( $post_id, $key, $value );
			}
		}
	},
	10,
	2
);

/*
 * Show the date and location in the Speaking list so it can be scanned and sorted.
 */
add_filter(
	'manage_mom_event_posts_columns',
	static function ( array $columns ): array {
		$out = array();
		foreach ( $columns as $key => $label ) {
			if ( 'date' === $key ) {
				continue;
			}
			$out[ $key ] = 'title' === $key ? 'Event or host' : $label;
			if ( 'title' === $key ) {
				$out['mom_event_date']     = 'Event date';
				$out['mom_event_location'] = 'Location';
			}
		}
		return $out;
	}
);

add_action(
	'manage_mom_event_posts_custom_column',
	static function ( string $column, int $post_id ): void {
		if ( 'mom_event_date' === $column ) {
			$date = (string) get_post_meta( $post_id, '_mom_event_date', true );
			echo $date ? esc_html( wp_date( get_option( 'date_format' ), strtotime( $date . ' 12:00:00' ) ) ) : '<span aria-hidden="true">&mdash;</span><span class="screen-reader-text">No date set</span>';
		}
		if ( 'mom_event_location' === $column ) {
			echo esc_html( (string) get_post_meta( $post_id, '_mom_event_location', true ) );
		}
	},
	10,
	2
);

add_filter(
	'manage_edit-mom_event_sortable_columns',
	static function ( array $columns ): array {
		$columns['mom_event_date'] = 'mom_event_date';
		return $columns;
	}
);

add_action(
	'pre_get_posts',
	static function ( WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || 'mom_event' !== $query->get( 'post_type' ) ) {
			return;
		}
		$orderby = $query->get( 'orderby' );
		if ( '' === $orderby || 'mom_event_date' === $orderby ) {
			// The OR clause keeps engagements that have no date yet in the list.
			$query->set(
				'meta_query',
				array(
					'relation'      => 'OR',
					'mom_date'      => array(
						'key'     => '_mom_event_date',
						'compare' => 'EXISTS',
					),
					'mom_date_none' => array(
						'key'     => '_mom_event_date',
						'compare' => 'NOT EXISTS',
					),
				)
			);
			$query->set( 'orderby', 'mom_date' );
			if ( '' === $orderby ) {
				$query->set( 'order', 'DESC' );
			}
		}
	}
);
