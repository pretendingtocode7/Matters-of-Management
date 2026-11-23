<?php
/**
 * Contact form: [mom_contact_form].
 *
 * Messages are emailed and never stored in the database. Spam is limited with
 * a hidden field, a signed time stamp and a per-visitor hourly limit, so no
 * third-party service or tracking script is needed.
 *
 * @package MomCore
 */

defined( 'ABSPATH' ) || exit;

const MOM_CONTACT_MIN_SECONDS = 3;
const MOM_CONTACT_MAX_AGE     = 30 * DAY_IN_SECONDS;
const MOM_CONTACT_HOURLY_MAX  = 5;

/**
 * Signed time stamp proving the form was rendered by this site.
 */
function mom_contact_token(): string {
	$time = (string) time();
	return $time . '.' . wp_hash( 'mom_contact|' . $time );
}

/**
 * Check a token and return its age in seconds, or -1 when invalid.
 *
 * @param string $token Submitted token.
 */
function mom_contact_token_age( string $token ): int {
	$parts = explode( '.', $token, 2 );
	if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
		return -1;
	}
	if ( ! hash_equals( wp_hash( 'mom_contact|' . $parts[0] ), $parts[1] ) ) {
		return -1;
	}
	return time() - (int) $parts[0];
}

add_shortcode(
	'mom_contact_form',
	static function (): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only status flag.
		$status   = isset( $_GET['mom_contact'] ) ? sanitize_key( wp_unslash( $_GET['mom_contact'] ) ) : '';
		$messages = array(
			'sent'    => array( 'success', 'Thank you. Your message has been sent and we will be in touch soon.' ),
			'invalid' => array( 'error', 'Please add your name, a valid email address and a message, then send again.' ),
			'limit'   => array( 'error', 'Several messages have been sent from this connection in the last hour. Please try again later.' ),
			'failed'  => array( 'error', 'The message could not be sent. Please try again in a few minutes.' ),
		);

		$out = '<div class="mom-contact-form" id="contact-form">';
		if ( isset( $messages[ $status ] ) ) {
			$out .= sprintf(
				'<p class="mom-form-notice mom-form-notice--%s" role="status">%s</p>',
				esc_attr( $messages[ $status ][0] ),
				esc_html( $messages[ $status ][1] )
			);
			if ( 'sent' === $status ) {
				return $out . '</div>';
			}
		}

		$out .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		$out .= '<input type="hidden" name="action" value="mom_contact" />';
		$out .= '<input type="hidden" name="mom_token" value="' . esc_attr( mom_contact_token() ) . '" />';
		$out .= '<p class="mom-field"><label for="mom-name">Name</label><input type="text" id="mom-name" name="mom_name" required maxlength="100" autocomplete="name" /></p>';
		$out .= '<p class="mom-field"><label for="mom-email">Email</label><input type="email" id="mom-email" name="mom_email" required maxlength="150" autocomplete="email" /></p>';
		$out .= '<p class="mom-field"><label for="mom-firm">Firm <span class="mom-optional">(optional)</span></label><input type="text" id="mom-firm" name="mom_firm" maxlength="150" autocomplete="organization" /></p>';
		$out .= '<p class="mom-field"><label for="mom-message">What would you like to talk about?</label><textarea id="mom-message" name="mom_message" rows="6" required maxlength="5000"></textarea></p>';
		// Hidden from people; bots that fill every field give themselves away.
		$out .= '<p class="mom-field-extra" aria-hidden="true"><label for="mom-website">Leave this field empty</label><input type="text" id="mom-website" name="mom_website" tabindex="-1" autocomplete="off" /></p>';
		$out .= '<p class="mom-field"><button type="submit" class="wp-block-button__link wp-element-button">Send message</button></p>';
		$out .= '</form></div>';

		return $out;
	}
);

/**
 * Read one posted text field.
 *
 * @param string $key      Field name.
 * @param int    $max      Maximum length.
 * @param bool   $textarea Keep line breaks.
 */
function mom_contact_field( string $key, int $max, bool $textarea = false ): string {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- public form; verified with a signed token in mom_handle_contact().
	if ( ! isset( $_POST[ $key ] ) || ! is_string( $_POST[ $key ] ) ) {
		return '';
	}
	$raw = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized below.
	// phpcs:enable
	$value = $textarea ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );
	return mb_substr( $value, 0, $max );
}

/**
 * Handle a submission, then redirect back to the form.
 */
function mom_handle_contact(): void {
	$back = wp_get_referer();
	$back = $back ? $back : home_url( '/contact/' );
	$done = static function ( string $status ) use ( $back ): void {
		wp_safe_redirect( add_query_arg( 'mom_contact', $status, remove_query_arg( 'mom_contact', $back ) ) . '#contact-form' );
		exit;
	};

	$age = mom_contact_token_age( mom_contact_field( 'mom_token', 200 ) );

	// A filled hidden field, a missing token or an instant submission is a bot. Report success and send nothing.
	if ( '' !== mom_contact_field( 'mom_website', 200 ) || $age < MOM_CONTACT_MIN_SECONDS || $age > MOM_CONTACT_MAX_AGE ) {
		$done( 'sent' );
	}

	$name    = mom_contact_field( 'mom_name', 100 );
	$email   = sanitize_email( mom_contact_field( 'mom_email', 150 ) );
	$firm    = mom_contact_field( 'mom_firm', 150 );
	$message = mom_contact_field( 'mom_message', 5000, true );

	if ( '' === $name || '' === $message || ! is_email( $email ) ) {
		$done( 'invalid' );
	}

	// Per-visitor limit. Only a hash of the address is kept, and only for an hour.
	$remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key    = 'mom_contact_' . substr( wp_hash( 'rate|' . $remote ), 0, 20 );
	$count  = (int) get_transient( $key );
	if ( $count >= MOM_CONTACT_HOURLY_MAX ) {
		$done( 'limit' );
	}
	set_transient( $key, $count + 1, HOUR_IN_SECONDS );

	$to = mom_setting( 'contact_email' );
	$to = is_email( $to ) ? $to : get_option( 'admin_email' );

	// Names go into mail headers, so strip anything that could start a new header.
	$header_name = trim( preg_replace( '/[^\p{L}\p{N} .\'-]/u', '', $name ) );
	$subject     = sprintf( 'Website enquiry from %s', $header_name ? $header_name : 'a visitor' );
	$body        = "Name: {$name}\nEmail: {$email}\n" . ( $firm ? "Firm: {$firm}\n" : '' ) . "\n{$message}\n\n--\nSent from the contact form at " . home_url( '/' );
	$headers     = array( sprintf( 'Reply-To: %s <%s>', $header_name ? $header_name : 'Website visitor', $email ) );

	$done( wp_mail( $to, $subject, $body, $headers ) ? 'sent' : 'failed' );
}
add_action( 'admin_post_nopriv_mom_contact', 'mom_handle_contact' );
add_action( 'admin_post_mom_contact', 'mom_handle_contact' );
