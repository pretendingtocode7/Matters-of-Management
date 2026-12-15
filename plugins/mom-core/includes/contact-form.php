<?php
/**
 * Contact form: [mom_contact_form]. Collab sign-up form: [mom_signup_form].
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

		// A Zoho CRM form saved in settings takes the place of the built-in form.
		$zoho = mom_zoho_form();
		if ( $zoho ) {
			// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Zoho writes the form where this tag sits, so it cannot be moved to the footer.
			return '<div class="mom-contact-form mom-contact-form--zoho" id="contact-form"><script id="' . esc_attr( $zoho['id'] ) . '" src="' . esc_url( $zoho['src'], array( 'https' ) ) . '"></script></div>';
		}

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

add_shortcode(
	'mom_speaker_form',
	static function (): string {
		$zoho = mom_zoho_form( 'zoho_speaker' );
		if ( $zoho ) {
			// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript -- Zoho writes the form where this tag sits, so it cannot be moved to the footer.
			return '<div class="mom-contact-form mom-contact-form--zoho mom-speaker-form" id="request"><script id="' . esc_attr( $zoho['id'] ) . '" src="' . esc_url( $zoho['src'], array( 'https' ) ) . '"></script></div>';
		}
		// No form saved: point to the Contact page instead.
		return '<p class="mom-speaker-form" id="request"><a class="wp-element-button" href="' . esc_url( home_url( '/contact/' ) ) . '">Request a speaker</a></p>';
	}
);

add_shortcode(
	'mom_signup_form',
	static function (): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only status flag.
		$status   = isset( $_GET['mom_contact'] ) ? sanitize_key( wp_unslash( $_GET['mom_contact'] ) ) : '';
		$messages = array(
			'sent'    => array( 'success', 'Thank you. You are on the list, and we will email your registration details.' ),
			'invalid' => array( 'error', 'Please add your name, a valid email address and your firm, then send again.' ),
			'limit'   => array( 'error', 'Several sign-ups have been sent from this connection in the last hour. Please try again later.' ),
			'failed'  => array( 'error', 'Your sign-up could not be sent. Please try again in a few minutes.' ),
		);

		$out = '<div class="mom-contact-form" id="sign-up">';
		if ( isset( $messages[ $status ] ) ) {
			$out .= sprintf( '<p class="mom-form-notice mom-form-notice--%s" role="status">%s</p>', esc_attr( $messages[ $status ][0] ), esc_html( $messages[ $status ][1] ) );
			if ( 'sent' === $status ) {
				return $out . '</div>';
			}
		}

		$out .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		$out .= '<input type="hidden" name="action" value="mom_contact" />';
		$out .= '<input type="hidden" name="mom_form" value="signup" />';
		$out .= '<input type="hidden" name="mom_token" value="' . esc_attr( mom_contact_token() ) . '" />';

		$sessions = mom_get_events( 'upcoming', -1, 'collab' );
		if ( $sessions ) {
			$out .= '<p class="mom-field"><label for="mom-session">Session</label><select id="mom-session" name="mom_session">';
			foreach ( $sessions as $session ) {
				$out .= sprintf( '<option value="%d">%s</option>', $session->ID, esc_html( mom_session_label( $session ) ) );
			}
			$out .= '<option value="0">Keep me posted on future sessions</option></select></p>';
		}

		$out .= '<p class="mom-field"><label for="mom-name">Name</label><input type="text" id="mom-name" name="mom_name" required maxlength="100" autocomplete="name" /></p>';
		$out .= '<p class="mom-field"><label for="mom-email">Work email</label><input type="email" id="mom-email" name="mom_email" required maxlength="150" autocomplete="email" /></p>';
		$out .= '<p class="mom-field"><label for="mom-firm">Firm</label><input type="text" id="mom-firm" name="mom_firm" required maxlength="150" autocomplete="organization" /></p>';
		$out .= '<p class="mom-field"><label for="mom-role">Your role <span class="mom-optional">(optional)</span></label><input type="text" id="mom-role" name="mom_role" maxlength="150" autocomplete="organization-title" /></p>';
		$out .= '<p class="mom-field-extra" aria-hidden="true"><label for="mom-website">Leave this field empty</label><input type="text" id="mom-website" name="mom_website" tabindex="-1" autocomplete="off" /></p>';
		$out .= '<p class="mom-field"><button type="submit" class="wp-block-button__link wp-element-button">Sign up</button></p>';
		$out .= '</form></div>';

		return $out;
	}
);

/**
 * "December 1, 2026, 1:00 pm ET: Session title" for the sign-up form and the email.
 *
 * @param WP_Post $session Collab session.
 */
function mom_session_label( WP_Post $session ): string {
	$date  = (string) get_post_meta( $session->ID, '_mom_event_date', true );
	$time  = mom_event_time( $session->ID );
	$parts = array_filter( array( $date ? wp_date( 'F j, Y', strtotime( $date . ' 12:00:00' ) ) : '', $time ) );
	return implode( ', ', $parts ) . ': ' . get_the_title( $session );
}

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

	$is_signup = 'signup' === mom_contact_field( 'mom_form', 20 );
	$anchor    = $is_signup ? '#sign-up' : '#contact-form';
	$done      = static function ( string $status ) use ( $back, $anchor ): void {
		wp_safe_redirect( add_query_arg( 'mom_contact', $status, remove_query_arg( 'mom_contact', $back ) ) . $anchor );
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

	$missing = $is_signup ? '' === $firm : '' === $message;
	if ( '' === $name || $missing || ! is_email( $email ) ) {
		$done( 'invalid' );
	}

	// Sign-ups name a session. Only a published Collab session is accepted; anything else means "future sessions".
	$role    = '';
	$session = 'Future sessions';
	if ( $is_signup ) {
		$role       = mom_contact_field( 'mom_role', 150 );
		$session_id = absint( mom_contact_field( 'mom_session', 20 ) );
		$post       = $session_id ? get_post( $session_id ) : null;
		if ( $post && 'mom_event' === $post->post_type && 'publish' === $post->post_status && 'collab' === get_post_meta( $post->ID, '_mom_event_kind', true ) ) {
			$session = mom_session_label( $post );
		}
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
	if ( $is_signup ) {
		$subject = sprintf( 'People Leaders Collab sign-up from %s', $header_name ? $header_name : 'a visitor' );
		$body    = "Session: {$session}\nName: {$name}\nEmail: {$email}\nFirm: {$firm}\n" . ( $role ? "Role: {$role}\n" : '' ) . "\n--\nSent from the sign-up form at " . home_url( '/people-leaders-collab/' );
	} else {
		$subject = sprintf( 'Website enquiry from %s', $header_name ? $header_name : 'a visitor' );
		$body    = "Name: {$name}\nEmail: {$email}\n" . ( $firm ? "Firm: {$firm}\n" : '' ) . "\n{$message}\n\n--\nSent from the contact form at " . home_url( '/' );
	}
	$headers     = array( sprintf( 'Reply-To: %s <%s>', $header_name ? $header_name : 'Website visitor', $email ) );

	$done( wp_mail( $to, $subject, $body, $headers ) ? 'sent' : 'failed' );
}
add_action( 'admin_post_nopriv_mom_contact', 'mom_handle_contact' );
add_action( 'admin_post_mom_contact', 'mom_handle_contact' );
