<?php
/**
 * [ai_readiness_assessment] shortcode. [mom_assessment] is the same thing under its earlier name.
 *
 * @package MomAiAssessment
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings handed to the script.
 *
 * @return array{contactUrl:string,contactEmail:string,sheetEndpoint:string,embedded:bool}
 */
function mom_aia_config(): array {
	$url = mom_aia_setting( 'contact_url' );
	if ( '' === $url ) {
		$url = home_url( '/contact/' );
	}

	$email = mom_aia_setting( 'contact_email' );
	if ( '' === $email && function_exists( 'mom_setting' ) ) {
		$email = (string) mom_setting( 'public_email' );
	}
	if ( ! is_email( $email ) ) {
		$email = 'info@mattersofmanagement.com';
	}

	return array(
		'contactUrl'    => $url,
		'contactEmail'  => $email,
		'sheetEndpoint' => mom_aia_setting( 'sheet_url' ),
		'embedded'      => true,
		'lead'          => mom_aia_zoho(),
	);
}

/**
 * Output the assessment and load its files on this page only.
 */
function mom_aia_shortcode(): string {
	$base = plugin_dir_url( MOM_AIA_FILE ) . 'assets/';
	wp_enqueue_style( 'mom-ai-assessment', $base . 'assessment.css', array(), MOM_AIA_VERSION );
	wp_enqueue_script( 'mom-ai-assessment-data', $base . 'assessment-data.js', array(), MOM_AIA_VERSION, true );
	wp_enqueue_script( 'mom-ai-assessment', $base . 'assessment.js', array( 'mom-ai-assessment-data' ), MOM_AIA_VERSION, true );

	$config = mom_aia_config();
	wp_add_inline_script( 'mom-ai-assessment', 'window.MRA_CONFIG = ' . wp_json_encode( $config ) . ';', 'before' );

	$wording = mom_aia_wording_script();
	if ( '' !== $wording ) {
		wp_add_inline_script( 'mom-ai-assessment-data', $wording, 'after' );
	}

	return '<div class="mra" id="mra-app"><noscript>The assessment needs JavaScript. Please turn it on in your browser, or <a href="' . esc_url( $config['contactUrl'] ) . '">contact us</a> and we will send it another way.</noscript></div>';
}

add_shortcode( 'ai_readiness_assessment', 'mom_aia_shortcode' );
add_shortcode( 'mom_assessment', 'mom_aia_shortcode' );
