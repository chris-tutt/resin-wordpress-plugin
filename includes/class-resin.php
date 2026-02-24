<?php
/**
 * Core plugin class
 *
 * @package Resin
 */

namespace Resin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Resin class
 * Singleton pattern to ensure only one instance exists
 */
class Resin {

	/**
	 * The single instance of the class
	 *
	 * @var Resin
	 */
	private static $instance = null;

	/**
	 * Converter instance
	 *
	 * @var Resin_Converter
	 */
	public $converter;

	/**
	 * File manager instance
	 *
	 * @var Resin_File_Manager
	 */
	public $file_manager;

	/**
	 * Metadata manager instance
	 *
	 * @var Resin_Metadata
	 */
	public $metadata;

	/**
	 * Admin instance
	 *
	 * @var Resin_Admin
	 */
	public $admin;

	/**
	 * Hooks instance
	 *
	 * @var Resin_Hooks
	 */
	public $hooks;

	/**
	 * Get the singleton instance
	 *
	 * @return Resin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 * Private to prevent direct instantiation
	 */
	private function __construct() {
		$this->init();
	}

	/**
	 * Initialize plugin components
	 */
	private function init() {
		// Initialize subclasses
		$this->file_manager = new Resin_File_Manager();
		$this->converter = new Resin_Converter( $this->file_manager );
		$this->metadata = new Resin_Metadata( $this->file_manager );
		$this->hooks = new Resin_Hooks( $this->converter, $this->file_manager, $this->metadata );

		// Initialize admin only in admin context
		if ( is_admin() ) {
			$this->admin = new Resin_Admin( $this->converter, $this->file_manager, $this->metadata );
		}

		// Add custom rewrite rules
		add_action( 'init', array( $this, 'add_rewrite_rules' ) );
		add_action( 'template_redirect', array( $this, 'serve_markdown' ) );
	}

	/**
	 * Add custom rewrite rules for markdown files
	 */
	public function add_rewrite_rules() {
		// This allows accessing markdown files via a clean URL structure
		add_rewrite_rule( '^resin/(.+)\.md$', 'index.php?resin_markdown=$matches[1]', 'top' );
		add_rewrite_tag( '%resin_markdown%', '([^&]+)' );
	}

	/**
	 * Serve markdown files with proper headers
	 */
	public function serve_markdown() {
		$markdown_path = get_query_var( 'resin_markdown' );

		if ( ! empty( $markdown_path ) ) {
			$upload_dir = wp_upload_dir();
			$file_path = trailingslashit( $upload_dir['basedir'] ) . RESIN_UPLOAD_DIR . '/' . $markdown_path . '.md';

			// Security: Prevent directory traversal
			$real_path = realpath( $file_path );
			$base_path = realpath( trailingslashit( $upload_dir['basedir'] ) . RESIN_UPLOAD_DIR );

			if ( $real_path && $base_path && strpos( $real_path, $base_path ) === 0 && file_exists( $real_path ) ) {
				// Set headers
				header( 'Content-Type: text/markdown; charset=utf-8' );
				header( 'Access-Control-Allow-Origin: *' );
				header( 'Cache-Control: public, max-age=3600' );

				// Output file
				readfile( $real_path );
				exit;
			} else {
				// File not found
				wp_die( 'Markdown file not found', '404 Not Found', array( 'response' => 404 ) );
			}
		}
	}

	/**
	 * Prevent cloning
	 */
	private function __clone() {}

	/**
	 * Prevent unserialization
	 */
	public function __wakeup() {
		throw new \Exception( 'Cannot unserialize singleton' );
	}
}
