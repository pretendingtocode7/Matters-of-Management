<?php
/**
 * "Trusted by the profession" logos.
 *
 * The logos of the organizations Rachel has spoken or written for are fetched
 * once from each organization's own website and kept in this site's uploads
 * folder. Until a logo has been fetched, its name is shown as text instead.
 *
 * @package MomCore
 */

defined( 'ABSPATH' ) || exit;

const MOM_LOGOS_OPTION = 'mom_proof_logos';
const MOM_LOGOS_HOOK   = 'mom_fetch_logos';

/**
 * The organizations in the strip, in order. Those without a "url" stay as text.
 *
 * @return array<string,array{name:string,url?:string}>
 */
function mom_proof_orgs(): array {
	return array(
		'accounting-today' => array(
			'name' => 'Accounting Today Firm Growth Forum',
			'url'  => 'https://www.accountingtoday.com/wp-content/uploads/sites/5/2026/10/act-logo.svg',
		),
		'nysscpa'          => array(
			'name' => 'NYSSCPA',
			'url'  => 'https://cdn.sailamx.com/7/media/f29c21d4897f78948b91f03172341b7b/NYCPA-wName_horizontal.png',
		),
		'cpa-trendlines'   => array(
			'name' => 'CPA Trendlines',
			'url'  => 'https://cpatrendlines.com/wp-content/themes/cpat/assets/img/cpat-header-logo.jpg',
		),
		'cpaacademy'       => array(
			'name' => 'CPAacademy',
			'url'  => 'https://www.cpaacademy.org/file-asset/logo',
		),
		'ipa'              => array(
			'name' => 'INSIDE Public Accounting',
			'url'  => 'https://insidepublicaccounting.com/wp-content/uploads/2019/12/IPA-Logo-Main-Color.png',
		),
		'navi'             => array( 'name' => 'NAVI' ),
	);
}

/**
 * Whether an SVG is a plain drawing: no scripts, event handlers, embedded pages or outside references.
 * Styles and internal references (href="#id", url(#id)) are allowed.
 *
 * @param string $svg File contents.
 */
function mom_svg_is_plain( string $svg ): bool {
	if ( strlen( $svg ) > 300 * KB_IN_BYTES || ! preg_match( '~<svg[\s>]~i', $svg ) ) {
		return false;
	}
	return ! preg_match( '~<\s*(script|foreignObject|iframe|embed|object|image|a|animate|set|handler|listener)\b|\son[a-z]+\s*=|javascript:|data:|<!ENTITY|<!DOCTYPE[^>]*\[|href\s*=\s*["\'](?!#)|@import|url\(\s*["\']?(?!#)~i', $svg );
}

/**
 * Download one logo into uploads/mom-logos and return its details.
 *
 * @param string $key Organization key from mom_proof_orgs().
 * @param string $url Address of the logo on the organization's own site.
 * @return array{file:string,width:int,height:int}|null
 */
function mom_fetch_logo( string $key, string $url ): ?array {
	$response = wp_safe_remote_get(
		$url,
		array(
			'timeout'             => 15,
			'limit_response_size' => 4 * MB_IN_BYTES,
			'user-agent'          => 'Mozilla/5.0 (compatible; MattersOfManagement/' . MOM_CORE_VERSION . '; +' . home_url( '/' ) . ')',
		)
	);
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return null;
	}
	$body = (string) wp_remote_retrieve_body( $response );
	if ( '' === $body ) {
		return null;
	}

	$uploads = wp_upload_dir();
	if ( ! empty( $uploads['error'] ) ) {
		return null;
	}
	$dir = trailingslashit( $uploads['basedir'] ) . 'mom-logos';
	if ( ! wp_mkdir_p( $dir ) ) {
		return null;
	}

	// SVG: kept only when it is a plain drawing.
	if ( 'svg' === strtolower( (string) pathinfo( (string) wp_parse_url( $url, PHP_URL_PATH ), PATHINFO_EXTENSION ) ) ) {
		if ( ! mom_svg_is_plain( $body ) ) {
			return null;
		}
		$width  = 300;
		$height = 60;
		if ( preg_match( '~viewBox\s*=\s*["\']\s*[\d.\-]+[\s,]+[\d.\-]+[\s,]+([\d.]+)[\s,]+([\d.]+)~i', $body, $box ) && (float) $box[2] > 0 ) {
			$width  = (int) round( 60 * (float) $box[1] / (float) $box[2] );
			$height = 60;
		}
		$file = $key . '.svg';
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- a small file in the uploads folder.
		if ( false === file_put_contents( $dir . '/' . $file, $body ) ) {
			return null;
		}
		return array(
			'file'   => 'mom-logos/' . $file,
			'width'  => $width,
			'height' => $height,
		);
	}

	// PNG or JPEG: checked as a real image, then scaled down to strip size.
	$size = @getimagesizefromstring( $body ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a bad download is expected to fail here.
	$type = is_array( $size ) ? ( $size['mime'] ?? '' ) : '';
	$ext  = array(
		'image/png'  => 'png',
		'image/jpeg' => 'jpg',
	)[ $type ] ?? '';
	if ( '' === $ext || $size[0] < 20 || $size[1] < 10 ) {
		return null;
	}
	$file = $key . '.' . $ext;
	$path = $dir . '/' . $file;
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- a small file in the uploads folder.
	if ( false === file_put_contents( $path, $body ) ) {
		return null;
	}
	$width  = (int) $size[0];
	$height = (int) $size[1];
	if ( $height > 160 ) {
		$editor = wp_get_image_editor( $path );
		if ( ! is_wp_error( $editor ) && ! is_wp_error( $editor->resize( null, 160 ) ) ) {
			$saved = $editor->save( $path );
			if ( ! is_wp_error( $saved ) && ! empty( $saved['width'] ) ) {
				$width  = (int) $saved['width'];
				$height = (int) $saved['height'];
				if ( ! empty( $saved['path'] ) && $saved['path'] !== $path ) {
					$file = basename( $saved['path'] );
				}
			}
		}
	}
	return array(
		'file'   => 'mom-logos/' . $file,
		'width'  => $width,
		'height' => $height,
	);
}

/**
 * Fetch every logo that is not on this site yet. Tries on up to five separate days, then stops.
 */
function mom_fetch_logos(): void {
	$saved = get_option( MOM_LOGOS_OPTION );
	$saved = is_array( $saved ) ? $saved : array();
	$tries = (int) ( $saved['_tries'] ?? 0 ) + 1;
	foreach ( mom_proof_orgs() as $key => $org ) {
		if ( empty( $org['url'] ) || ! empty( $saved[ $key ]['file'] ) ) {
			continue;
		}
		$logo = mom_fetch_logo( $key, $org['url'] );
		if ( $logo ) {
			$saved[ $key ] = $logo;
		}
	}
	$saved['_tries'] = $tries;
	update_option( MOM_LOGOS_OPTION, $saved, false );
}
add_action( MOM_LOGOS_HOOK, 'mom_fetch_logos' );

/**
 * Whether any logo with an address is still missing.
 */
function mom_logos_pending(): bool {
	$saved = get_option( MOM_LOGOS_OPTION );
	$saved = is_array( $saved ) ? $saved : array();
	if ( (int) ( $saved['_tries'] ?? 0 ) >= 5 ) {
		return false;
	}
	foreach ( mom_proof_orgs() as $key => $org ) {
		if ( ! empty( $org['url'] ) && empty( $saved[ $key ]['file'] ) ) {
			return true;
		}
	}
	return false;
}

// Fetch in the background, never while a visitor waits for a page.
add_action(
	'init',
	static function (): void {
		if ( mom_logos_pending() && ! wp_next_scheduled( MOM_LOGOS_HOOK ) ) {
			$saved = get_option( MOM_LOGOS_OPTION );
			$first = ! is_array( $saved ) || empty( $saved['_tries'] );
			wp_schedule_single_event( time() + ( $first ? MINUTE_IN_SECONDS : DAY_IN_SECONDS ), MOM_LOGOS_HOOK );
		}
	}
);

/**
 * [mom_proof] The organizations as logos where a logo is on this site, and as names otherwise.
 */
add_shortcode(
	'mom_proof',
	static function (): string {
		$saved   = get_option( MOM_LOGOS_OPTION );
		$saved   = is_array( $saved ) ? $saved : array();
		$uploads = wp_upload_dir();
		$out     = '<ul class="mom-proof mom-proof--logos">';
		foreach ( mom_proof_orgs() as $key => $org ) {
			$logo = $saved[ $key ] ?? null;
			if ( is_array( $logo ) && ! empty( $logo['file'] ) && is_readable( trailingslashit( $uploads['basedir'] ) . $logo['file'] ) ) {
				$out .= sprintf(
					'<li class="mom-proof__logo"><img src="%s" alt="%s" width="%d" height="%d" loading="lazy" decoding="async" /></li>',
					esc_url( trailingslashit( $uploads['baseurl'] ) . $logo['file'] ),
					esc_attr( $org['name'] ),
					(int) $logo['width'],
					(int) $logo['height']
				);
			} else {
				$out .= '<li>' . esc_html( $org['name'] ) . '</li>';
			}
		}
		return $out . '</ul>';
	}
);
