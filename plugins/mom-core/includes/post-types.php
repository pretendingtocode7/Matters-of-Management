<?php
/**
 * Post types and taxonomies.
 *
 * None of these have their own public pages. They are lists that are shown
 * on the Speaking, Published works and Partner network pages.
 *
 * @package MomCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shared arguments for the list-style post types.
 *
 * @param string $singular Singular label.
 * @param string $plural   Plural label.
 * @param string $icon     Dashicon.
 * @param array  $supports Editor features.
 * @return array
 */
function mom_list_type_args( string $singular, string $plural, string $icon, array $supports ): array {
	return array(
		'labels'              => array(
			'name'          => $plural,
			'singular_name' => $singular,
			'add_new_item'  => sprintf( 'Add %s', strtolower( $singular ) ),
			'edit_item'     => sprintf( 'Edit %s', strtolower( $singular ) ),
			'new_item'      => sprintf( 'New %s', strtolower( $singular ) ),
			'search_items'  => sprintf( 'Search %s', strtolower( $plural ) ),
			'not_found'     => sprintf( 'No %s yet.', strtolower( $plural ) ),
			'menu_name'     => $plural,
		),
		'public'              => false,
		'show_ui'             => true,
		'show_in_menu'        => true,
		'show_in_rest'        => true,
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'has_archive'         => false,
		'rewrite'             => false,
		'menu_icon'           => $icon,
		'menu_position'       => 21,
		'supports'            => $supports,
	);
}

/**
 * Register post types, taxonomy and meta.
 */
function mom_register_post_types(): void {
	register_post_type( 'mom_event', mom_list_type_args( 'Speaking engagement', 'Speaking', 'dashicons-megaphone', array( 'title' ) ) );
	register_post_type( 'mom_work', mom_list_type_args( 'Published work', 'Published works', 'dashicons-book-alt', array( 'title', 'excerpt', 'thumbnail' ) ) );
	register_post_type( 'mom_partner', mom_list_type_args( 'Partner', 'Partner network', 'dashicons-networking', array( 'title', 'excerpt', 'thumbnail' ) ) );

	register_taxonomy(
		'mom_work_type',
		'mom_work',
		array(
			'labels'            => array(
				'name'          => 'Work types',
				'singular_name' => 'Work type',
				'add_new_item'  => 'Add work type',
			),
			'public'            => false,
			'show_ui'           => true,
			'show_in_rest'      => true,
			'show_admin_column' => true,
			'hierarchical'      => true,
			'rewrite'           => false,
		)
	);

	foreach ( mom_meta_fields() as $post_type => $fields ) {
		foreach ( $fields as $key => $field ) {
			register_post_meta(
				$post_type,
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'show_in_rest'      => false,
					'sanitize_callback' => $field['sanitize'],
					'auth_callback'     => static fn() => current_user_can( 'edit_posts' ),
				)
			);
		}
	}
}
add_action( 'init', 'mom_register_post_types' );

/**
 * Field definitions used by the meta boxes and the front-end lists.
 *
 * @return array<string, array<string, array{label:string,type:string,help:string,sanitize:callable,options?:array<string,string>}>>
 */
function mom_meta_fields(): array {
	return array(
		'mom_event'   => array(
			'_mom_event_date'     => array(
				'label'    => 'Date',
				'type'     => 'date',
				'help'     => 'The engagement moves to "Past engagements" on its own the day after this date.',
				'sanitize' => 'mom_sanitize_date',
			),
			'_mom_event_end_date' => array(
				'label'    => 'End date (multi-day events only)',
				'type'     => 'date',
				'help'     => '',
				'sanitize' => 'mom_sanitize_date',
			),
			'_mom_event_time'     => array(
				'label'    => 'Time',
				'type'     => 'text',
				'help'     => 'For example "1:00 pm". Eastern Time (ET) is added automatically unless you type a different zone, such as "1:00 pm PT". Optional.',
				'sanitize' => 'sanitize_text_field',
			),
			'_mom_event_kind'     => array(
				'label'    => 'Type of event',
				'type'     => 'select',
				'options'  => array(
					''       => 'Speaking engagement',
					'collab' => 'People Leaders Collab session',
				),
				'help'     => 'Collab sessions are listed on the People Leaders Collab page with a sign-up link. Everything is listed on the Events page.',
				'sanitize' => 'mom_sanitize_event_kind',
			),
			'_mom_event_session'  => array(
				'label'    => 'Session or talk title',
				'type'     => 'text',
				'help'     => 'The post title above is the event or host name.',
				'sanitize' => 'sanitize_text_field',
			),
			'_mom_event_location' => array(
				'label'    => 'Location',
				'type'     => 'text',
				'help'     => 'City and state, or "Virtual".',
				'sanitize' => 'sanitize_text_field',
			),
			'_mom_event_url'      => array(
				'label'    => 'Event link',
				'type'     => 'url',
				'help'     => 'Registration or event page. Optional.',
				'sanitize' => 'esc_url_raw',
			),
		),
		'mom_work'    => array(
			'_mom_work_source' => array(
				'label'    => 'Publisher or publication',
				'type'     => 'text',
				'help'     => '',
				'sanitize' => 'sanitize_text_field',
			),
			'_mom_work_year'   => array(
				'label'    => 'Year',
				'type'     => 'text',
				'help'     => 'Used to sort the list, newest first.',
				'sanitize' => 'mom_sanitize_year',
			),
			'_mom_work_url'    => array(
				'label'    => 'Link',
				'type'     => 'url',
				'help'     => 'Where a visitor can read or buy it.',
				'sanitize' => 'esc_url_raw',
			),
		),
		'mom_partner' => array(
			'_mom_partner_specialty' => array(
				'label'    => 'Specialty',
				'type'     => 'text',
				'help'     => 'For example "Fractional CFO" or "Fractional marketing".',
				'sanitize' => 'sanitize_text_field',
			),
			'_mom_partner_url'       => array(
				'label'    => 'Website',
				'type'     => 'url',
				'help'     => '',
				'sanitize' => 'esc_url_raw',
			),
		),
	);
}

/**
 * Accept only Y-m-d dates.
 *
 * @param mixed $value Raw value.
 */
function mom_sanitize_date( $value ): string {
	$value = is_string( $value ) ? trim( $value ) : '';
	$date  = DateTimeImmutable::createFromFormat( '!Y-m-d', $value );
	return ( $date && $date->format( 'Y-m-d' ) === $value ) ? $value : '';
}

/**
 * Accept only known event types.
 *
 * @param mixed $value Raw value.
 */
function mom_sanitize_event_kind( $value ): string {
	return 'collab' === $value ? 'collab' : '';
}

/**
 * Accept only four-digit years.
 *
 * @param mixed $value Raw value.
 */
function mom_sanitize_year( $value ): string {
	$value = is_string( $value ) ? trim( $value ) : '';
	return preg_match( '/^(19|20)\d{2}$/', $value ) ? $value : '';
}
