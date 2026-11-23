<?php
/**
 * One-time site setup: creates the standard pages and wires up the home page.
 *
 * Setup only ever adds. A page whose address is already taken is left exactly
 * as it is, so running setup again cannot overwrite edits.
 *
 * @package MomCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Pages to create. Content comes from /content/{slug}.html.
 *
 * @return array<string, array{title:string,parent?:string}>
 */
function mom_seed_pages(): array {
	return array(
		'home'                 => array( 'title' => 'Home' ),
		'about'                => array( 'title' => 'About' ),
		'services'             => array( 'title' => 'Services' ),
		'who-we-serve'         => array( 'title' => 'Who we serve' ),
		'speaking'             => array( 'title' => 'Speaking' ),
		'thought-leadership'   => array( 'title' => 'Thought leadership' ),
		'insights'             => array( 'title' => 'Insights' ),
		'published-works'      => array( 'title' => 'Published works' ),
		'people-leaders-collab' => array( 'title' => 'CPA HR People Leaders Collab' ),
		'partner-network'      => array( 'title' => 'Partner network' ),
		'ai-assessment'        => array( 'title' => 'AI readiness assessment' ),
		'contact'              => array( 'title' => 'Contact' ),
	);
}

/**
 * Run setup and store a report of what happened.
 */
function mom_run_setup(): void {
	$report = array();

	$theme_path = wp_make_link_relative( get_theme_root_uri( 'matters-of-management' ) . '/matters-of-management' );

	foreach ( mom_seed_pages() as $slug => $page ) {
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		if ( $existing ) {
			$report[] = sprintf( 'Kept existing page "%s" (/%s/).', $existing->post_title, $slug );
			continue;
		}

		$file    = MOM_CORE_DIR . 'content/' . $slug . '.html';
		$content = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local bundled file.
		$content = str_replace( '{{theme}}', $theme_path, $content );

		$page_id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_name'    => $slug,
				'post_title'   => $page['title'],
				'post_content' => wp_slash( $content ),
				'meta_input'   => array(
					'_wp_page_template' => 'insights' === $slug ? 'default' : 'page-landing',
					'_mom_seeded'       => MOM_CORE_VERSION,
				),
			),
			true
		);

		$report[] = is_wp_error( $page_id )
			? sprintf( 'Could not create "%s": %s', $page['title'], $page_id->get_error_message() )
			: sprintf( 'Created page "%s" (/%s/).', $page['title'], $slug );
	}

	// Home page and Insights page, unless a static front page is already chosen.
	$home     = get_page_by_path( 'home', OBJECT, 'page' );
	$insights = get_page_by_path( 'insights', OBJECT, 'page' );
	$current  = (int) get_option( 'page_on_front' );
	if ( $home && ( 'page' !== get_option( 'show_on_front' ) || ! $current || ! get_post( $current ) ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $home->ID );
		$report[] = 'Set "Home" as the front page.';
	}
	if ( $insights && ! (int) get_option( 'page_for_posts' ) ) {
		update_option( 'page_for_posts', $insights->ID );
		$report[] = 'Set "Insights" as the articles page.';
	}

	// Readable addresses such as /services/.
	if ( '' === (string) get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
		$report[] = 'Switched permalinks to post name.';
	}

	if ( in_array( (string) get_option( 'blogdescription' ), array( '', 'Just another WordPress site' ), true ) ) {
		update_option( 'blogdescription', 'People, leadership and growth for professional-services firms' );
	}

	// WordPress ships with a sample post and page. Unpublish them if nobody has edited them.
	foreach ( array( array( 'hello-world', 'post' ), array( 'sample-page', 'page' ) ) as $sample ) {
		$found = get_page_by_path( $sample[0], OBJECT, $sample[1] );
		if ( $found && 'publish' === $found->post_status && $found->post_date_gmt === $found->post_modified_gmt ) {
			wp_update_post(
				array(
					'ID'          => $found->ID,
					'post_status' => 'draft',
				)
			);
			$report[] = sprintf( 'Moved the WordPress sample %s "%s" to drafts.', $sample[1], $found->post_title );
		}
	}

	foreach ( array( 'Books', 'Articles', 'Features and interviews', 'Reports' ) as $type ) {
		if ( ! term_exists( $type, 'mom_work_type' ) ) {
			wp_insert_term( $type, 'mom_work_type' );
		}
	}

	update_option(
		'mom_setup_report',
		array(
			'time'  => time(),
			'lines' => $report,
		),
		false
	);
}

/**
 * Print the last setup report on the settings screen.
 */
function mom_render_setup_report(): void {
	$report = get_option( 'mom_setup_report' );
	if ( ! is_array( $report ) || empty( $report['lines'] ) ) {
		echo '<p>Setup has not run yet.</p>';
		return;
	}
	printf( '<p><strong>Last run: %s</strong></p><ul class="ul-disc">', esc_html( wp_date( 'F j, Y g:i a', (int) $report['time'] ) ) );
	foreach ( (array) $report['lines'] as $line ) {
		echo '<li>' . esc_html( (string) $line ) . '</li>';
	}
	echo '</ul>';
}

add_action(
	'admin_post_mom_run_setup',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You do not have permission to run setup.', 403 );
		}
		check_admin_referer( 'mom_run_setup' );
		mom_run_setup();
		flush_rewrite_rules();
		wp_safe_redirect( admin_url( 'options-general.php?page=mom-settings' ) );
		exit;
	}
);

// Point new admins at the report once, right after activation.
add_action(
	'admin_notices',
	static function (): void {
		$report = get_option( 'mom_setup_report' );
		if ( ! is_array( $report ) || ! empty( $report['seen'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$report['seen'] = true;
		update_option( 'mom_setup_report', $report, false );
		printf(
			'<div class="notice notice-success is-dismissible"><p>Matters of Management setup finished. <a href="%s">See what it created</a>.</p></div>',
			esc_url( admin_url( 'options-general.php?page=mom-settings' ) )
		);
	}
);
