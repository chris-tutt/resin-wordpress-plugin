<?php
/**
 * Plugin Name: Resin
 * Plugin URI: https://bigpinemarketing.com/resin
 * Description: Privacy-first WordPress plugin that converts content to markdown for LLM discoverability. No tracking, no data collection.
 * Version: 1.0.0
 * Author: Big Pine Marketing
 * Author URI: https://bigpinemarketing.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: resin
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Plugin version
define( 'RESIN_VERSION', '1.0.0' );

// Plugin directory path
define( 'RESIN_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

// Plugin directory URL
define( 'RESIN_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Upload directory for markdown files
define( 'RESIN_UPLOAD_DIR', 'resin' );

/**
 * Load Composer autoloader
 */
require_once RESIN_PLUGIN_DIR . 'vendor/autoload.php';

/**
 * Activation hook
 * Creates necessary directories and sets default options
 */
function resin_activate() {
	// Create upload directory
	$upload_dir = wp_upload_dir();
	$resin_dir = trailingslashit( $upload_dir['basedir'] ) . RESIN_UPLOAD_DIR;

	if ( ! file_exists( $resin_dir ) ) {
		wp_mkdir_p( $resin_dir );
	}

	// Create subdirectories for common post types
	$post_types = array( 'posts', 'pages' );
	foreach ( $post_types as $type ) {
		$type_dir = trailingslashit( $resin_dir ) . $type;
		if ( ! file_exists( $type_dir ) ) {
			wp_mkdir_p( $type_dir );
		}
	}

	// Set default options
	$defaults = array(
		'enabled_post_types' => array( 'post', 'page' ),
		'json_ld_mode' => 'generate',
		'llm_txt_mode' => 'generate',
		'last_regeneration' => '',
	);

	foreach ( $defaults as $key => $value ) {
		if ( false === get_option( 'resin_' . $key ) ) {
			add_option( 'resin_' . $key, $value );
		}
	}

	// Create .htaccess to allow markdown file access
	$htaccess_content = "# Allow access to markdown files\n";
	$htaccess_content .= "<FilesMatch \"\\.md$\">\n";
	$htaccess_content .= "    Header set Content-Type \"text/markdown; charset=utf-8\"\n";
	$htaccess_content .= "    Header set Access-Control-Allow-Origin \"*\"\n";
	$htaccess_content .= "</FilesMatch>\n";

	$htaccess_file = trailingslashit( $resin_dir ) . '.htaccess';
	if ( ! file_exists( $htaccess_file ) ) {
		file_put_contents( $htaccess_file, $htaccess_content );
	}

	// Flush rewrite rules
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'resin_activate' );

/**
 * Deactivation hook
 */
function resin_deactivate() {
	// Flush rewrite rules
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'resin_deactivate' );

/**
 * Load plugin classes
 */
require_once RESIN_PLUGIN_DIR . 'includes/class-resin.php';
require_once RESIN_PLUGIN_DIR . 'includes/class-resin-converter.php';
require_once RESIN_PLUGIN_DIR . 'includes/class-resin-file-manager.php';
require_once RESIN_PLUGIN_DIR . 'includes/class-resin-metadata.php';
require_once RESIN_PLUGIN_DIR . 'includes/class-resin-admin.php';
require_once RESIN_PLUGIN_DIR . 'includes/class-resin-hooks.php';

/**
 * Initialize the plugin
 */
function resin_init() {
	Resin\Resin::get_instance();
}
add_action( 'plugins_loaded', 'resin_init' );
