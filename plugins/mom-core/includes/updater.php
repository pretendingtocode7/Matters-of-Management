<?php
/**
 * Updates for this plugin and the Matters of Management theme from GitHub releases.
 *
 * WordPress asks this code for update information because both carry an
 * "Update URI: https://github.com/..." header. A release is a Git tag such as
 * v1.0.1 with two attached files: mom-core.zip and matters-of-management.zip.
 * New versions appear on Dashboard → Updates, and are also installed twice a
 * day by this plugin's own scheduled check (see the end of this file), which
 * does not depend on the host leaving WordPress's automatic updater switched on.
 *
 * @package MomCore
 */

defined( 'ABSPATH' ) || exit;

const MOM_UPDATER_CACHE = 'mom_github_release';

/**
 * Request headers for the GitHub API.
 */
function mom_github_headers(): array {
	$headers = array(
		'Accept'               => 'application/vnd.github+json',
		'X-GitHub-Api-Version' => '2022-11-28',
		'User-Agent'           => 'mom-core/' . MOM_CORE_VERSION,
	);
	if ( defined( 'MOM_GITHUB_TOKEN' ) && is_string( MOM_GITHUB_TOKEN ) && '' !== MOM_GITHUB_TOKEN ) {
		$headers['Authorization'] = 'Bearer ' . MOM_GITHUB_TOKEN;
	}
	return $headers;
}

/**
 * Latest release: version plus a map of asset name to API URL. Cached for six hours.
 *
 * @return array{version:string,assets:array<string,string>,url:string}|null
 */
function mom_github_latest_release(): ?array {
	if ( ! preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', MOM_GITHUB_REPO ) ) {
		return null;
	}

	$cached = get_site_transient( MOM_UPDATER_CACHE );
	if ( is_array( $cached ) ) {
		return empty( $cached['version'] ) ? null : $cached;
	}

	$response = wp_remote_get(
		'https://api.github.com/repos/' . MOM_GITHUB_REPO . '/releases/latest',
		array(
			'timeout' => 10,
			'headers' => mom_github_headers(),
		)
	);

	$release = array();
	if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( is_array( $data ) && ! empty( $data['tag_name'] ) && empty( $data['draft'] ) && empty( $data['prerelease'] ) ) {
			$assets = array();
			foreach ( (array) ( $data['assets'] ?? array() ) as $asset ) {
				if ( isset( $asset['name'], $asset['url'] ) && is_string( $asset['name'] ) && is_string( $asset['url'] ) ) {
					$assets[ $asset['name'] ] = $asset['url'];
				}
			}
			$version = ltrim( (string) $data['tag_name'], 'vV' );
			if ( preg_match( '/^\d+(\.\d+){1,3}$/', $version ) ) {
				$release = array(
					'version' => $version,
					'assets'  => $assets,
					'url'     => 'https://github.com/' . MOM_GITHUB_REPO . '/releases',
				);
			}
		}
	}

	// Failures are cached briefly so a GitHub outage cannot slow down wp-admin.
	set_site_transient( MOM_UPDATER_CACHE, $release, $release ? 6 * HOUR_IN_SECONDS : 30 * MINUTE_IN_SECONDS );

	return $release ? $release : null;
}

add_filter(
	'update_plugins_github.com',
	static function ( $update, array $plugin_data, string $plugin_file ) {
		if ( plugin_basename( MOM_CORE_FILE ) !== $plugin_file ) {
			return $update;
		}
		$release = mom_github_latest_release();
		if ( ! $release || empty( $release['assets']['mom-core.zip'] ) ) {
			return $update;
		}
		return array(
			'id'      => $plugin_data['UpdateURI'] ?? '',
			'slug'    => 'mom-core',
			'version' => $release['version'],
			'url'     => $release['url'],
			'package' => $release['assets']['mom-core.zip'],
		);
	},
	10,
	3
);

add_filter(
	'update_themes_github.com',
	static function ( $update, array $theme_data, string $stylesheet ) {
		if ( 'matters-of-management' !== $stylesheet ) {
			return $update;
		}
		$release = mom_github_latest_release();
		if ( ! $release || empty( $release['assets']['matters-of-management.zip'] ) ) {
			return $update;
		}
		return array(
			'id'      => $theme_data['UpdateURI'] ?? '',
			'theme'   => 'matters-of-management',
			'version' => $release['version'],
			'url'     => $release['url'],
			'package' => $release['assets']['matters-of-management.zip'],
		);
	},
	10,
	3
);

/*
 * Download the release file ourselves.
 *
 * GitHub answers an asset request with a redirect to a short-lived signed URL.
 * The token must be sent on the first request only, so the redirect is followed
 * by hand instead of letting the token travel to the second host.
 */
add_filter(
	'upgrader_pre_download',
	static function ( $reply, $package ) {
		$prefix = 'https://api.github.com/repos/' . MOM_GITHUB_REPO . '/releases/assets/';
		if ( ! is_string( $package ) || ! str_starts_with( $package, $prefix ) ) {
			return $reply;
		}

		$headers           = mom_github_headers();
		$headers['Accept'] = 'application/octet-stream';
		$response          = wp_remote_get(
			$package,
			array(
				'timeout'     => 15,
				'redirection' => 0,
				'headers'     => $headers,
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$location = wp_remote_retrieve_header( $response, 'location' );
		$host     = is_string( $location ) ? wp_parse_url( $location, PHP_URL_HOST ) : '';
		if ( ! $host || ! preg_match( '/(^|\.)githubusercontent\.com$/', $host ) ) {
			return new WP_Error( 'mom_update_download', 'GitHub did not return a download link for this release. If the repository is private, check MOM_GITHUB_TOKEN in wp-config.php.' );
		}

		return download_url( $location, 300 );
	},
	10,
	2
);

// "Check again" on the Updates screen should also re-check GitHub.
add_action(
	'load-update-core.php',
	static function (): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only clears a cache.
		if ( isset( $_GET['force-check'] ) ) {
			delete_site_transient( MOM_UPDATER_CACHE );
		}
	},
	1 // Before WordPress runs its own check on this screen, so that check sees the fresh answer.
);

/*
 * Automatic updates.
 *
 * Some hosts switch WordPress's background updater off, which also hides the
 * "Enable auto-updates" links. So this plugin runs its own check twice a day
 * and installs a new release of the theme and both plugins when there is one.
 * It can be switched off under Settings → Matters of Management.
 */

const MOM_AUTO_UPDATE_HOOK = 'mom_auto_update';

/**
 * Plugin files this site updates from the Matters of Management repository. The core plugin goes last.
 *
 * @return string[]
 */
function mom_auto_update_plugins(): array {
	return array( 'mom-ai-assessment/mom-ai-assessment.php', plugin_basename( MOM_CORE_FILE ) );
}

/**
 * Whether new releases install themselves.
 */
function mom_auto_update_on(): bool {
	return '1' !== mom_setting( 'auto_update_off' ) && wp_is_file_mod_allowed( 'mom_auto_update' );
}

// Where the host leaves WordPress's own automatic updater on, opt these three in to it as well.
add_filter(
	'auto_update_plugin',
	static function ( $update, $item ) {
		return ( isset( $item->plugin ) && in_array( $item->plugin, mom_auto_update_plugins(), true ) && mom_auto_update_on() ) ? true : $update;
	},
	10,
	2
);

add_filter(
	'auto_update_theme',
	static function ( $update, $item ) {
		return ( isset( $item->theme ) && 'matters-of-management' === $item->theme && mom_auto_update_on() ) ? true : $update;
	},
	10,
	2
);

// Keep the twice-daily check scheduled while automatic updates are on, and remove it when they are off.
add_action(
	'init',
	static function (): void {
		$next = wp_next_scheduled( MOM_AUTO_UPDATE_HOOK );
		if ( mom_auto_update_on() ) {
			if ( ! $next ) {
				wp_schedule_event( time() + 10 * MINUTE_IN_SECONDS, 'twicedaily', MOM_AUTO_UPDATE_HOOK );
			}
		} elseif ( $next ) {
			wp_clear_scheduled_hook( MOM_AUTO_UPDATE_HOOK );
		}
	}
);

add_action( MOM_AUTO_UPDATE_HOOK, 'mom_run_auto_update' );

/**
 * Check GitHub and install a new release of the theme and plugins, if there is one.
 *
 * @return string[] One line per thing that was updated or failed. Empty when everything is current.
 */
function mom_run_auto_update(): array {
	if ( ! mom_auto_update_on() || get_transient( 'mom_auto_update_lock' ) ) {
		return array();
	}
	set_transient( 'mom_auto_update_lock', 1, 15 * MINUTE_IN_SECONDS );

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	require_once ABSPATH . 'wp-admin/includes/theme.php';
	require_once ABSPATH . 'wp-admin/includes/misc.php';
	require_once ABSPATH . 'wp-admin/includes/update.php';
	require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

	// Ask GitHub afresh, then let WordPress work out what is out of date.
	delete_site_transient( MOM_UPDATER_CACHE );
	delete_site_transient( 'mom_aia_github_release' );
	wp_update_themes();
	wp_update_plugins();

	$report = array();

	$themes = get_site_transient( 'update_themes' );
	if ( isset( $themes->response['matters-of-management'] ) ) {
		$upgrader = new Theme_Upgrader( new Automatic_Upgrader_Skin() );
		$result   = $upgrader->bulk_upgrade( array( 'matters-of-management' ) );
		$report[] = 'Theme: ' . ( ! empty( $result['matters-of-management'] ) && ! is_wp_error( $result['matters-of-management'] ) ? 'updated' : 'update failed' );
	}

	$plugins = get_site_transient( 'update_plugins' );
	$due     = array();
	foreach ( mom_auto_update_plugins() as $file ) {
		if ( isset( $plugins->response[ $file ] ) ) {
			$due[] = $file;
		}
	}
	if ( $due ) {
		$upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
		$result   = $upgrader->bulk_upgrade( $due );
		foreach ( $due as $file ) {
			$report[] = dirname( $file ) . ': ' . ( is_array( $result ) && ! empty( $result[ $file ] ) && ! is_wp_error( $result[ $file ] ) ? 'updated' : 'update failed' );
		}
	}

	update_option(
		'mom_auto_update_last',
		array(
			'time'   => time(),
			'report' => $report,
		),
		false
	);
	delete_transient( 'mom_auto_update_lock' );
	return $report;
}

/**
 * One sentence on the last automatic check, for the settings page.
 */
function mom_auto_update_status(): string {
	if ( ! wp_is_file_mod_allowed( 'mom_auto_update' ) ) {
		return 'This host does not allow WordPress to change its own files, so updates have to be installed by hand.';
	}
	$last = get_option( 'mom_auto_update_last' );
	if ( ! is_array( $last ) || empty( $last['time'] ) ) {
		return 'No automatic check has run yet. The first one runs within a few minutes of a visit to the site.';
	}
	$when = wp_date( 'F j, Y \\a\\t g:i a', (int) $last['time'] );
	return 'Last checked ' . $when . '. ' . ( empty( $last['report'] ) ? 'Everything was up to date.' : implode( '; ', array_map( 'strval', (array) $last['report'] ) ) . '.' );
}
