<?php
/**
 * Plugin Name:       AI Readiness Assessment
 * Description:       A two-part AI readiness assessment for firm leaders. Scores the person and the firm, then gives a plan with three next steps for every area and a PDF to download. Add it to any page with [ai_readiness_assessment].
 * Version:           1.8.0
 * Requires at least: 6.6
 * Requires PHP:      8.1
 * Author:            Matters of Management
 * License:           GPL-2.0-or-later
 * Text Domain:       mom-ai-assessment
 * Update URI:        https://github.com/pretendingtocode7/Matters-of-Management
 *
 * @package MomAiAssessment
 */

defined( 'ABSPATH' ) || exit;

define( 'MOM_AIA_VERSION', '1.8.0' );
define( 'MOM_AIA_FILE', __FILE__ );
define( 'MOM_AIA_DIR', plugin_dir_path( __FILE__ ) );

/*
 * GitHub repository ("owner/name") that releases are published to.
 * Override in wp-config.php with: define( 'MOM_AIA_GITHUB_REPO', 'owner/name' );
 * For a private repository also define MOM_GITHUB_TOKEN with a read-only token.
 */
if ( ! defined( 'MOM_AIA_GITHUB_REPO' ) ) {
	define( 'MOM_AIA_GITHUB_REPO', defined( 'MOM_GITHUB_REPO' ) ? MOM_GITHUB_REPO : 'pretendingtocode7/Matters-of-Management' );
}

require_once MOM_AIA_DIR . 'includes/settings.php';
require_once MOM_AIA_DIR . 'includes/leads.php';
require_once MOM_AIA_DIR . 'includes/wording.php';
require_once MOM_AIA_DIR . 'includes/shortcode.php';
require_once MOM_AIA_DIR . 'includes/updater.php';
