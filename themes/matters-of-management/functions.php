<?php
/**
 * Matters of Management theme.
 *
 * @package MattersOfManagement
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'after_setup_theme',
	static function (): void {
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'style.css' );
	}
);

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		wp_enqueue_style( 'matters-of-management', get_stylesheet_uri(), array(), wp_get_theme()->get( 'Version' ) );
	}
);

add_action(
	'init',
	static function (): void {
		register_block_pattern_category( 'matters-of-management', array( 'label' => 'Matters of Management' ) );
	}
);
