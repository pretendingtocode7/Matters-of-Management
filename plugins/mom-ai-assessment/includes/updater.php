<?php
/**
 * Updates for the AI Readiness Assessment plugin from GitHub releases.
 *
 * WordPress asks this code for update information because the plugin carries an
 * "Update URI: https://github.com/..." header. A release is a Git tag such as
 * v1.0.1 with mom-ai-assessment.zip attached.
 * New versions then appear on Dashboard → Updates and install automatically
 * when automatic updates are on.
 *
 * @package MomAiAssessment
 */

defined( 'ABSPATH' ) || exit;

const MOM_AIA_UPDATER_CACHE = 'mom_aia_github_release';

/**
 * Request headers for the GitHub API.
 */
function mom_aia_github_headers(): array {
	$headers = array(
		'Accept'               => 'application/vnd.github+json',
		'X-GitHub-Api-Version' => '2022-11-28',
		'User-Agent'           => 'mom-ai-assessment/' . MOM_AIA_VERSION,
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
function mom_aia_latest_release(): ?array {
	if ( ! preg_match( '#^[A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+$#', MOM_AIA_GITHUB_REPO ) ) {
		return null;
	}

	$cached = get_site_transient( MOM_AIA_UPDATER_CACHE );
	if ( is_array( $cached ) ) {
		return empty( $cached['version'] ) ? null : $cached;
	}

	$response = wp_remote_get(
		'https://api.github.com/repos/' . MOM_AIA_GITHUB_REPO . '/releases/latest',
		array(
			'timeout' => 10,
			'headers' => mom_aia_github_headers(),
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
					'url'     => 'https://github.com/' . MOM_AIA_GITHUB_REPO . '/releases',
				);
			}
		}
	}

	// Failures are cached briefly so a GitHub outage cannot slow down wp-admin.
	set_site_transient( MOM_AIA_UPDATER_CACHE, $release, $release ? 6 * HOUR_IN_SECONDS : 30 * MINUTE_IN_SECONDS );

	return $release ? $release : null;
}

add_filter(
	'update_plugins_github.com',
	static function ( $update, array $plugin_data, string $plugin_file ) {
		if ( plugin_basename( MOM_AIA_FILE ) !== $plugin_file ) {
			return $update;
		}
		$release = mom_aia_latest_release();
		if ( ! $release || empty( $release['assets']['mom-ai-assessment.zip'] ) ) {
			return $update;
		}
		return array(
			'id'      => $plugin_data['UpdateURI'] ?? '',
			'slug'    => 'mom-ai-assessment',
			'version' => $release['version'],
			'url'     => $release['url'],
			'package' => $release['assets']['mom-ai-assessment.zip'],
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
		$prefix = 'https://api.github.com/repos/' . MOM_AIA_GITHUB_REPO . '/releases/assets/';
		// Another plugin from the same repository may already have fetched the file.
		if ( false !== $reply || ! is_string( $package ) || ! str_starts_with( $package, $prefix ) ) {
			return $reply;
		}

		$headers           = mom_aia_github_headers();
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
			return new WP_Error( 'mom_aia_update_download', 'GitHub did not return a download link for this release. If the repository is private, check MOM_GITHUB_TOKEN in wp-config.php.' );
		}

		return download_url( $location, 300 );
	},
	11,
	2
);

// "Check again" on the Updates screen should also re-check GitHub.
add_action(
	'load-update-core.php',
	static function (): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only clears a cache.
		if ( isset( $_GET['force-check'] ) ) {
			delete_site_transient( MOM_AIA_UPDATER_CACHE );
		}
	},
	1 // Before WordPress runs its own check on this screen, so that check sees the fresh answer.
);
