<?php
/**
 * Plugin Name:       Matters of Management Core
 * Description:       Speaking engagements, published works, partner network, contact form and one-time site setup for the Matters of Management website.
 * Version:           1.8.3
 * Requires at least: 6.6
 * Requires PHP:      8.1
 * Author:            Matters of Management
 * License:           GPL-2.0-or-later
 * Text Domain:       mom-core
 * Update URI:        https://github.com/pretendingtocode7/Matters-of-Management
 *
 * @package MomCore
 */

defined( 'ABSPATH' ) || exit;

define( 'MOM_CORE_VERSION', '1.8.3' );
define( 'MOM_CORE_FILE', __FILE__ );
define( 'MOM_CORE_DIR', plugin_dir_path( __FILE__ ) );

/*
 * GitHub repository ("owner/name") that releases are published to.
 * Override in wp-config.php with: define( 'MOM_GITHUB_REPO', 'owner/name' );
 * For a private repository also define MOM_GITHUB_TOKEN with a read-only token.
 */
if ( ! defined( 'MOM_GITHUB_REPO' ) ) {
	define( 'MOM_GITHUB_REPO', 'pretendingtocode7/Matters-of-Management' );
}

require_once MOM_CORE_DIR . 'includes/post-types.php';
require_once MOM_CORE_DIR . 'includes/meta-boxes.php';
require_once MOM_CORE_DIR . 'includes/settings.php';
require_once MOM_CORE_DIR . 'includes/shortcodes.php';
require_once MOM_CORE_DIR . 'includes/contact-form.php';
require_once MOM_CORE_DIR . 'includes/setup.php';
require_once MOM_CORE_DIR . 'includes/updater.php';
require_once MOM_CORE_DIR . 'includes/logos.php';
require_once MOM_CORE_DIR . 'includes/hardening.php';

register_activation_hook(
	__FILE__,
	static function () {
		mom_register_post_types();
		mom_run_setup();
		update_option( 'mom_core_version', MOM_CORE_VERSION );
		flush_rewrite_rules();
	}
);

register_deactivation_hook(
	__FILE__,
	static function (): void {
		wp_clear_scheduled_hook( 'mom_auto_update' );
		wp_clear_scheduled_hook( 'mom_fetch_logos' );
		flush_rewrite_rules();
	}
);
