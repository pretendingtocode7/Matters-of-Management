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
		'zoho_form'      => array(
			'label' => 'Zoho contact form',
			'type'  => 'embed',
			'help'  => 'Paste the embed code from Zoho CRM (Setup → Webforms → Embed options → Source code). When this is filled in, the Contact page shows the Zoho form in place of the built-in one. Empty it to bring the built-in form back.',
		),
		'zoho_speaker'   => array(
			'label' => 'Zoho speaker booking form',
			'type'  => 'embed',
			'help'  => 'Paste the Embed code for the Speaker Booking form from Zoho CRM (Setup → Webforms → the form → Publish Options → Embed). It appears on the Speaking page. Empty it to show a link to the Contact page instead.',
		),
		'event_timezone' => array(
			'label' => 'Event time zone',
			'type'  => 'text',
			'help'  => 'Added after event and session times that have no zone of their own. Leave empty for ET.',
		),
		'newsletter_off' => array(
			'label' => 'Newsletter sign-up',
			'type'  => 'checkbox',
			'help'  => 'Hide the Zoho Campaigns newsletter sign-up in the footer.',
		),
		'pages_follow'    => array(
			'label' => 'Page content',
			'type'  => 'checkbox',
			'help'  => 'Replace the starter pages with the latest layout on every update, even when a page was edited on this site. The earlier version stays in the page\'s revision history. Leave unticked to keep hand-edited pages as they are.',
		),
		'auto_update_off' => array(
			'label' => 'Automatic updates',
			'type'  => 'checkbox',
			'help'  => 'Stop installing new versions automatically. When this is unticked, the site checks GitHub twice a day and installs any new release of the theme and both plugins. ' . ( function_exists( 'mom_auto_update_status' ) ? mom_auto_update_status() : '' ),
		),
		'assessment_url' => array(
			'label' => 'AI assessment address (optional)',
			'type'  => 'url',
			'help'  => 'Leave empty to use the assessment on this site at /ai-assessment/ (AI Readiness Assessment plugin). Fill in only to send assessment buttons somewhere else.',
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
 * Pull the form id and address out of a Zoho CRM web form embed code.
 *
 * Only those two values are kept, and only when the script comes from Zoho CRM
 * itself, so nothing else pasted into the box can reach the page.
 *
 * @param string $code Embed code, or the stored "id address" pair.
 * @return array{id:string,src:string}|null
 */
function mom_parse_zoho_embed( string $code ): ?array {
	$code = html_entity_decode( $code, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	if ( ! preg_match( '/\bformScript\d{6,30}\b/', $code, $id ) ) {
		return null;
	}
	if ( ! preg_match( '~https://crm\.zoho\.(?:com|eu|in|com\.au|com\.cn|jp|ca|sa)/crm/WebFormServeServlet\?[A-Za-z0-9=&$%._\-]{20,600}~', $code, $src ) ) {
		return null;
	}
	return array(
		'id'  => $id[0],
		'src' => $src[0],
	);
}

/**
 * A Zoho CRM form saved in settings, if there is one.
 *
 * @param string $key Setting that holds the form: zoho_form (contact) or zoho_speaker.
 * @return array{id:string,src:string}|null
 */
function mom_zoho_form( string $key = 'zoho_form' ): ?array {
	$saved = mom_setting( $key );
	return '' === $saved ? null : mom_parse_zoho_embed( $saved );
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
			case 'checkbox':
				$clean[ $key ] = '1' === $raw ? '1' : '';
				break;
			case 'embed':
				$form          = mom_parse_zoho_embed( $raw );
				$clean[ $key ] = $form ? $form['id'] . ' ' . $form['src'] : '';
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
							<?php if ( 'embed' === $field['type'] ) : ?>
								<?php $mom_form = mom_zoho_form(); ?>
								<textarea class="large-text code" rows="4" id="mom-<?php echo esc_attr( $key ); ?>" name="mom_settings[<?php echo esc_attr( $key ); ?>]"><?php echo $mom_form ? esc_textarea( '<script id="' . $mom_form['id'] . '" src="' . $mom_form['src'] . '"></script>' ) : ''; ?></textarea>
							<?php elseif ( 'checkbox' === $field['type'] ) : ?>
								<label><input type="checkbox" id="mom-<?php echo esc_attr( $key ); ?>" name="mom_settings[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( '1', mom_setting( $key ) ); ?> /> <?php echo esc_html( $field['help'] ); ?></label>
							<?php else : ?>
								<input class="regular-text" type="<?php echo esc_attr( $field['type'] ); ?>" id="mom-<?php echo esc_attr( $key ); ?>" name="mom_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( mom_setting( $key ) ); ?>" />
							<?php endif; ?>
							<?php if ( $field['help'] && 'checkbox' !== $field['type'] ) : ?>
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
