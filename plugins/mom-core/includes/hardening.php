<?php
/**
 * Security defaults: automatic updates and a smaller attack surface.
 *
 * Add define( 'MOM_DISABLE_AUTO_UPDATES', true ); to wp-config.php to manage
 * updates by hand instead.
 *
 * @package MomCore
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'MOM_DISABLE_AUTO_UPDATES' ) || ! MOM_DISABLE_AUTO_UPDATES ) {
	// WordPress core, including major releases, plus every plugin, theme and translation.
	add_filter( 'allow_major_auto_core_updates', '__return_true' );
	add_filter( 'allow_minor_auto_core_updates', '__return_true' );
	add_filter( 'auto_update_plugin', '__return_true' );
	add_filter( 'auto_update_theme', '__return_true' );
	add_filter( 'auto_update_translation', '__return_true' );
}

// XML-RPC is an old remote-access API that this site does not use and attackers probe constantly.
add_filter( 'xmlrpc_enabled', '__return_false' );
add_filter(
	'wp_headers',
	static function ( array $headers ): array {
		unset( $headers['X-Pingback'] );
		return $headers;
	}
);

// Do not advertise the WordPress version.
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );

// Stop logged-out visitors from listing usernames through the REST API.
add_filter(
	'rest_endpoints',
	static function ( array $endpoints ): array {
		if ( ! is_user_logged_in() ) {
			unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
		}
		return $endpoints;
	}
);

// Stop ?author=1 from revealing usernames.
add_action(
	'template_redirect',
	static function (): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check of a public query variable.
		if ( isset( $_GET['author'] ) && ! is_user_logged_in() ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}
	}
);

// Browser-side protections on every front-end page.
add_action(
	'send_headers',
	static function (): void {
		if ( is_admin() || headers_sent() ) {
			return;
		}
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: SAMEORIGIN' );
		header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
	}
);

// No theme or plugin code editing from wp-admin.
add_action(
	'plugins_loaded',
	static function (): void {
		if ( ! defined( 'DISALLOW_FILE_EDIT' ) ) {
			define( 'DISALLOW_FILE_EDIT', true );
		}
	},
	1
);
