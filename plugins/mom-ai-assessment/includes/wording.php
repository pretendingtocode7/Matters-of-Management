<?php
/**
 * Wording editor: change questions, summaries and next steps from wp-admin.
 *
 * The original wording ships in assets/assessment-data.js. Only the lines
 * someone has changed are saved, as a list of "where => new text", and laid
 * over the original when the assessment loads. Plugin updates therefore never
 * overwrite edits, and "Reset" simply removes the saved line.
 *
 * @package MomAiAssessment
 */

defined( 'ABSPATH' ) || exit;

const MOM_AIA_WORDING_OPTION = 'mom_aia_wording';
const MOM_AIA_WORDING_MAX    = 700;

/**
 * Is this a line that may be edited?
 *
 * @param string $path Dotted location inside the assessment content.
 */
function mom_aia_wording_path_ok( string $path ): bool {
	$band     = '(building|progressing|leading)';
	$patterns = array(
		'/^(INDIVIDUAL_QUESTIONS|FIRM_QUESTIONS)\.\d{1,2}\.text$/',
		'/^(INDIVIDUAL_DIMENSIONS|FIRM_DIMENSIONS)\.\d\.name$/',
		'/^RECOMMENDATIONS\.[a-z_]{1,40}\.' . $band . '$/',
		'/^NEXT_STEPS\.[a-z_]{1,40}\.' . $band . '\.[0-2]\.(when|text)$/',
		'/^(OVERALL_SUMMARY|INDIVIDUAL_OVERALL_SUMMARY)\.' . $band . '$/',
		'/^ROLE_INSIGHT\.[a-z_]{1,40}$/',
	);
	foreach ( $patterns as $pattern ) {
		if ( preg_match( $pattern, $path ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Clean a set of edits. Anything unexpected is dropped.
 *
 * @param mixed $input Decoded edits.
 * @return array<string,string>
 */
function mom_aia_sanitize_wording( $input ): array {
	$clean = array();
	if ( ! is_array( $input ) ) {
		return $clean;
	}
	foreach ( $input as $path => $value ) {
		if ( count( $clean ) >= 400 ) {
			break;
		}
		if ( ! is_string( $path ) || ! is_string( $value ) || ! mom_aia_wording_path_ok( $path ) ) {
			continue;
		}
		$value = trim( (string) preg_replace( '/\s+/u', ' ', sanitize_textarea_field( $value ) ) );
		if ( '' === $value ) {
			continue;
		}
		if ( function_exists( 'mb_substr' ) ) {
			$value = mb_substr( $value, 0, MOM_AIA_WORDING_MAX );
		} else {
			$value = substr( $value, 0, MOM_AIA_WORDING_MAX );
		}
		$clean[ $path ] = $value;
	}
	return $clean;
}

/**
 * Saved edits.
 *
 * @return array<string,string>
 */
function mom_aia_wording(): array {
	return mom_aia_sanitize_wording( get_option( MOM_AIA_WORDING_OPTION, array() ) );
}

/**
 * Script that lays the saved edits over the original wording.
 */
function mom_aia_wording_script(): string {
	$edits = mom_aia_wording();
	if ( ! $edits ) {
		return '';
	}
	return '(function(o){var D=window.MRA_DATA;if(!D){return;}Object.keys(o).forEach(function(p){var k=p.split("."),t=D,i;for(i=0;i<k.length-1;i++){if(!t||!Object.prototype.hasOwnProperty.call(t,k[i])){return;}t=t[k[i]];}var l=k[k.length-1];if(t&&Object.prototype.hasOwnProperty.call(t,l)&&typeof t[l]==="string"){t[l]=o[p];}});})(' . wp_json_encode( $edits ) . ');';
}

add_action(
	'admin_post_mom_aia_save_wording',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'You do not have permission to change the assessment wording.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'mom_aia_save_wording' );

		$back = admin_url( 'options-general.php?page=mom-ai-assessment&tab=wording' );

		if ( isset( $_POST['mom_aia_reset_all'] ) ) {
			delete_option( MOM_AIA_WORDING_OPTION );
			wp_safe_redirect( add_query_arg( 'mom_aia_notice', 'reset', $back ) );
			exit;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON; every key and value is checked in mom_aia_sanitize_wording().
		$raw   = isset( $_POST['mom_aia_wording'] ) && is_string( $_POST['mom_aia_wording'] ) ? wp_unslash( $_POST['mom_aia_wording'] ) : '';
		$edits = strlen( $raw ) <= 400000 ? json_decode( $raw, true ) : null;
		if ( ! is_array( $edits ) ) {
			wp_safe_redirect( add_query_arg( 'mom_aia_notice', 'error', $back ) );
			exit;
		}

		update_option( MOM_AIA_WORDING_OPTION, mom_aia_sanitize_wording( $edits ), false );
		wp_safe_redirect( add_query_arg( 'mom_aia_notice', 'saved', $back ) );
		exit;
	}
);

add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only chooses which screen to show.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		if ( 'settings_page_mom-ai-assessment' !== $hook || 'wording' !== $tab ) {
			return;
		}
		$base = plugin_dir_url( MOM_AIA_FILE ) . 'assets/';
		wp_enqueue_style( 'mom-aia-wording', $base . 'admin-wording.css', array(), MOM_AIA_VERSION );
		wp_enqueue_script( 'mom-ai-assessment-data', $base . 'assessment-data.js', array(), MOM_AIA_VERSION, true );
		wp_enqueue_script( 'mom-aia-wording', $base . 'admin-wording.js', array( 'mom-ai-assessment-data' ), MOM_AIA_VERSION, true );
		wp_add_inline_script(
			'mom-aia-wording',
			'window.MRA_WORDING = ' . wp_json_encode(
				array(
					'edits' => (object) mom_aia_wording(),
					'max'   => MOM_AIA_WORDING_MAX,
				)
			) . ';',
			'before'
		);
	}
);

/**
 * The Wording tab.
 */
function mom_aia_render_wording(): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only chooses which message to show.
	$notice   = isset( $_GET['mom_aia_notice'] ) ? sanitize_key( wp_unslash( $_GET['mom_aia_notice'] ) ) : '';
	$messages = array(
		'saved' => array( 'success', 'Wording saved. The assessment now uses it.' ),
		'reset' => array( 'success', 'All wording is back to the original.' ),
		'error' => array( 'error', 'The wording could not be saved. Nothing was changed. Please try again.' ),
	);
	if ( isset( $messages[ $notice ] ) ) {
		printf( '<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr( $messages[ $notice ][0] ), esc_html( $messages[ $notice ][1] ) );
	}
	?>
	<p class="mom-aia-intro">Change any question, score summary or next step, then save. Lines you have changed are marked, and each has a link to put the original back. The number of questions and the scoring stay fixed, so results remain comparable over time.</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="mom-aia-wording-form">
		<input type="hidden" name="action" value="mom_aia_save_wording">
		<?php wp_nonce_field( 'mom_aia_save_wording' ); ?>
		<input type="hidden" name="mom_aia_wording" id="mom-aia-wording-data" value="">
		<div id="mom-aia-wording-app"><p>Loading the wording…</p></div>
		<noscript><p>This screen needs JavaScript.</p></noscript>
		<div class="mom-aia-bar">
			<button type="submit" class="button button-primary" id="mom-aia-save">Save wording</button>
			<span id="mom-aia-count" aria-live="polite"></span>
			<button type="submit" name="mom_aia_reset_all" value="1" class="button-link button-link-delete" id="mom-aia-reset-all">Put all wording back to the original</button>
		</div>
	</form>
	<?php
}
