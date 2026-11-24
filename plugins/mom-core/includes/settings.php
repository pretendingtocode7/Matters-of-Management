<?php
/**
 * Settings → Matters of Management.
 *
 * @package MomCore
 */

defined( 'ABSPATH' ) || exit;

/**
 * Setting definitions.
 *
 * @return array<string, array{label:string,type:string,help:string}>
 */
function mom_setting_fields(): array {
	return array(
		'contact_email'  => array(
			'label' => 'Contact form recipient',
			'type'  => 'email',
			'help'  => 'Contact form messages are sent here. Leave empty to use the site admin email.',
		),
		'public_email'   => array(
			'label' => 'Public email address',
			'type'  => 'email',
			'help'  => 'Shown on the Contact page and in the footer. Leave empty to show none.',
		),
		'address'        => array(
			'label' => 'Location',
			'type'  => 'text',
			'help'  => 'Town and state shown in the footer, for example "Wayne, NJ 07470".',
		),
		'phone'          => array(
			'label' => 'Phone',
			'type'  => 'text',
			'help'  => 'Shown on the Contact page and in the footer.',
		),
		'linkedin_url'   => array(
			'label' => 'LinkedIn URL',
			'type'  => 'url',
			'help'  => '',
		),
		'assessment_url' => array(
			'label' => 'AI assessment address (optional)',
			'type'  => 'url',
			'help'  => 'Leave empty to use the assessment built into this site at /ai-assessment/. Fill in only to send assessment buttons somewhere else.',
		),
		'assessment_sheet_url' => array(
			'label' => 'Assessment results sheet (optional)',
			'type'  => 'url',
			'help'  => 'A Google Apps Script web app address. When set, each completed assessment sends its role and scores there (no names or written answers), and a team dashboard link appears on the assessment.',
		),
	);
}

/**
 * Read one setting.
 *
 * @param string $key Setting key.
 */
function mom_setting( string $key ): string {
	$settings = get_option( 'mom_settings', array() );
	return is_array( $settings ) && isset( $settings[ $key ] ) && is_string( $settings[ $key ] ) ? $settings[ $key ] : '';
}

/**
 * Sanitize the whole settings array.
 *
 * @param mixed $input Raw input.
 */
function mom_sanitize_settings( $input ): array {
	$input = is_array( $input ) ? $input : array();
	$clean = array();
	foreach ( mom_setting_fields() as $key => $field ) {
		$raw = isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? trim( $input[ $key ] ) : '';
		switch ( $field['type'] ) {
			case 'email':
				$clean[ $key ] = sanitize_email( $raw );
				break;
			case 'url':
				$clean[ $key ] = esc_url_raw( $raw, array( 'https', 'http' ) );
				break;
			default:
				$clean[ $key ] = sanitize_text_field( $raw );
		}
	}
	return $clean;
}

add_action(
	'admin_init',
	static function (): void {
		register_setting(
			'mom_settings_group',
			'mom_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'mom_sanitize_settings',
				'default'           => array(),
			)
		);
	}
);

add_action(
	'admin_menu',
	static function (): void {
		add_options_page( 'Matters of Management', 'Matters of Management', 'manage_options', 'mom-settings', 'mom_render_settings_page' );
	}
);

/**
 * Settings screen.
 */
function mom_render_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1>Matters of Management</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'mom_settings_group' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( mom_setting_fields() as $key => $field ) : ?>
					<tr>
						<th scope="row"><label for="mom-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
						<td>
							<input class="regular-text" type="<?php echo esc_attr( $field['type'] ); ?>" id="mom-<?php echo esc_attr( $key ); ?>" name="mom_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( mom_setting( $key ) ); ?>" />
							<?php if ( $field['help'] ) : ?>
								<p class="description"><?php echo esc_html( $field['help'] ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>

		<hr />
		<h2>Site setup</h2>
		<p>Setup creates any of the standard pages that are missing and sets the home page and Insights page. It never overwrites or deletes a page that already exists, so it is safe to run again.</p>
		<?php mom_render_page_status(); ?>
		<h3>Last setup run</h3>
		<?php mom_render_setup_report(); ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="mom_run_setup" />
			<?php wp_nonce_field( 'mom_run_setup' ); ?>
			<?php submit_button( 'Run setup again', 'secondary' ); ?>
		</form>

		<hr />
		<h2>Updates</h2>
		<p>
			<?php
			printf(
				'Installed version %1$s. This plugin and the Matters of Management theme update from GitHub releases at %2$s, through the normal Dashboard → Updates screen.',
				esc_html( MOM_CORE_VERSION ),
				'<code>' . esc_html( MOM_GITHUB_REPO ) . '</code>'
			);
			?>
		</p>
	</div>
	<?php
}
