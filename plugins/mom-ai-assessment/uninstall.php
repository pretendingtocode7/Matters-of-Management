<?php
/**
 * Remove this plugin's settings when it is deleted.
 *
 * @package MomAiAssessment
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'mom_aia_settings' );
delete_option( 'mom_aia_wording' );
delete_site_transient( 'mom_aia_github_release' );
