<?php
/**
 * Lead capture: name, firm and email are asked for before the results and
 * sent, with the scores, to a Zoho CRM web form.
 *
 * @package MomAiAssessment
 */

defined( 'ABSPATH' ) || exit;

/**
 * Read the pieces the assessment needs out of a Zoho CRM web form's Source Code.
 *
 * Only the form address, its three hidden values and the two score field names
 * are kept, and only when the form posts to Zoho CRM itself, so nothing else
 * pasted into the box can reach the page.
 *
 * @param string $code Source Code copied from Zoho CRM (Publish Options → Source Code).
 * @return array<string,string>|null
 */
function mom_aia_parse_zoho( string $code ): ?array {
	if ( ! preg_match( '~action\s*=\s*[\'"](https://crm\.zoho\.(?:com|eu|in|com\.au|com\.cn|jp|ca|sa)/crm/WebTo(?:Contact|Lead)Form)[\'"]~', $code, $action ) ) {
		return null;
	}
	$form = array( 'action' => $action[1] );
	foreach ( array( 'xnQsjsdp', 'xmIwtLD', 'actionType', 'returnURL' ) as $name ) {
		if ( ! preg_match( '~name\s*=\s*[\'"]' . $name . '[\'"]\s+value\s*=\s*[\'"]([A-Za-z0-9+/=_.:\-]{1,300})[\'"]~', $code, $value ) ) {
			return null;
		}
		$form[ $name ] = $value[1];
	}
	// The score and level fields are found by their labels.
	foreach (
		array(
			'score' => 'Score',
			'level' => 'Level',
		) as $key => $word
	) {
		$form[ $key ] = '';
		if ( preg_match( '~<label\s+for\s*=\s*[\'"]([A-Za-z0-9_]{1,40})[\'"]\s*>[^<]*' . $word . '~i', $code, $field ) ) {
			$form[ $key ] = $field[1];
		}
	}
	$form['firm'] = preg_match( '~name\s*=\s*[\'"]Company[\'"]~', $code ) ? 'Company' : 'Account Name';
	return $form;
}

/**
 * The Matters of Management "AI Readiness Assessment" web form, used until another is saved.
 *
 * @return array<string,string>
 */
function mom_aia_default_zoho(): array {
	return array(
		'action'     => 'https://crm.zoho.com/crm/WebToContactForm',
		'xnQsjsdp'   => 'a437643038260c8dfb0bbc584c6bf2ddad7d65a086989ef319aa84ffe45ae022',
		'xmIwtLD'    => 'ac67694594ae6ce91b2b1735ac0528898b405629439639f3ba04f951d1c38272a6497ed3c61c13f17ae66a0db4a0745e',
		'actionType' => 'Q29udGFjdHM=',
		'returnURL'  => 'null',
		'score'      => 'CONTACTCF52',
		'level'      => 'CONTACTCF9',
		'firm'       => 'Account Name',
	);
}

/**
 * The Zoho form results are sent to, or null when lead capture is off.
 *
 * @return array<string,string>|null
 */
function mom_aia_zoho(): ?array {
	if ( '1' === mom_aia_setting( 'lead_off' ) ) {
		return null;
	}
	$saved = json_decode( mom_aia_setting( 'zoho' ), true );
	if ( is_array( $saved ) && ! empty( $saved['action'] ) && ! empty( $saved['xnQsjsdp'] ) && ! empty( $saved['xmIwtLD'] ) ) {
		return array_map( 'strval', $saved );
	}
	return mom_aia_default_zoho();
}
