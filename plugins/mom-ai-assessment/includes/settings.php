<?php
/**
 * Settings → AI Readiness Assessment.
 *
 * @package MomAiAssessment
 */

defined( 'ABSPATH' ) || exit;

const MOM_AIA_OPTION = 'mom_aia_settings';

/**
 * Setting fields.
 *
 * @return array<string,array{label:string,type:string,help:string}>
 */
function mom_aia_fields(): array {
	return array(
		'contact_url'   => array(
			'label' => 'Contact page address',
			'type'  => 'url',
			'help'  => 'Where the "Start a conversation" button on the results goes. Leave empty to use /contact/ on this site.',
		),
		'contact_email' => array(
			'label' => 'Contact email',
			'type'  => 'email',
			'help'  => 'Shown on the results and in the PDF. Leave empty to use the public email from the Matters of Management settings.',
		),
		'sheet_url'     => array(
			'label' => 'Results sheet (optional)',
			'type'  => 'url',
			'help'  => 'A Google Apps Script web app address starting with https://. When set, each completed assessment sends its role and scores there (no names or written answers), and a team dashboard link appears on the assessment. Leave empty and nothing is stored or sent.',
		),
	);
}

/**
 * One saved setting, or an empty string.
 *
 * @param string $key Field key.
 */
function mom_aia_setting( string $key ): string {
	$all = (array) get_option( MOM_AIA_OPTION, array() );
	return isset( $all[ $key ] ) && is_string( $all[ $key ] ) ? $all[ $key ] : '';
}

/**
 * Clean submitted settings.
 *
 * @param mixed $input Submitted values.
 * @return array<string,string>
 */
function mom_aia_sanitize( $input ): array {
	$input = is_array( $input ) ? $input : array();
	$clean = array();
	foreach ( mom_aia_fields() as $key => $field ) {
		$value = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? trim( $input[ $key ] ) : '';
		if ( 'email' === $field['type'] ) {
			$clean[ $key ] = sanitize_email( $value );
		} else {
			$clean[ $key ] = esc_url_raw( $value, array( 'https', 'http' ) );
		}
	}
	// Results are only ever sent over an encrypted connection.
	if ( '' !== $clean['sheet_url'] && ! str_starts_with( $clean['sheet_url'], 'https://' ) ) {
		$clean['sheet_url'] = '';
	}
	return $clean;
}

add_action(
	'admin_init',
	static function (): void {
		register_setting(
			'mom_aia',
			MOM_AIA_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'mom_aia_sanitize',
				'default'           => array(),
			)
		);
	}
);

add_action(
	'admin_menu',
	static function (): void {
		add_options_page( 'AI Readiness Assessment', 'AI Readiness Assessment', 'manage_options', 'mom-ai-assessment', 'mom_aia_render_settings' );
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( MOM_AIA_FILE ),
	static function ( array $links ): array {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=mom-ai-assessment' ) ) . '">Settings</a>', '<a href="' . esc_url( admin_url( 'options-general.php?page=mom-ai-assessment&tab=wording' ) ) . '">Wording</a>' );
		return $links;
	}
);

/**
 * Settings screen.
 */
function mom_aia_render_settings(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only chooses which tab to show.
	$tab  = isset( $_GET['tab'] ) && 'wording' === sanitize_key( wp_unslash( $_GET['tab'] ) ) ? 'wording' : 'settings';
	$base = admin_url( 'options-general.php?page=mom-ai-assessment' );
	?>
	<div class="wrap">
		<h1>AI Readiness Assessment</h1>
		<nav class="nav-tab-wrapper">
			<a class="nav-tab <?php echo 'settings' === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( $base ); ?>">Settings</a>
			<a class="nav-tab <?php echo 'wording' === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'wording', $base ) ); ?>">Wording</a>
		</nav>
		<?php
		if ( 'wording' === $tab ) {
			mom_aia_render_wording();
			echo '</div>';
			return;
		}
		?>
		<p>Version <?php echo esc_html( MOM_AIA_VERSION ); ?>. Add the assessment to any page with the shortcode <code>[ai_readiness_assessment]</code>.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'mom_aia' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( mom_aia_fields() as $key => $field ) : ?>
					<tr>
						<th scope="row"><label for="mom-aia-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
						<td>
							<input class="regular-text" type="<?php echo esc_attr( $field['type'] ); ?>" id="mom-aia-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( MOM_AIA_OPTION . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( mom_aia_setting( $key ) ); ?>">
							<p class="description"><?php echo esc_html( $field['help'] ); ?></p>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>
		<h2>Updates</h2>
		<p>New versions arrive from GitHub releases and show on Dashboard → Updates like any other plugin. Changes made on the Wording tab are kept when the plugin updates.</p>
	</div>
	<?php
}
