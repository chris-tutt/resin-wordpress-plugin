<?php
/**
 * File system operations class
 *
 * @package Resin
 */

namespace Resin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resin_File_Manager class
 * Handles all file system operations for markdown files
 */
class Resin_File_Manager {

	/**
	 * Get the base directory for markdown files
	 *
	 * @return string Directory path.
	 */
	private function get_base_dir() {
		$upload_dir = wp_upload_dir();
		return trailingslashit( $upload_dir['basedir'] ) . RESIN_UPLOAD_DIR;
	}

	/**
	 * Get the base URL for markdown files
	 *
	 * @return string Base URL.
	 */
	private function get_base_url() {
		$upload_dir = wp_upload_dir();
		return trailingslashit( $upload_dir['baseurl'] ) . RESIN_UPLOAD_DIR;
	}

	/**
	 * Save markdown content to file
	 *
	 * @param int    $post_id  Post ID.
	 * @param string $markdown Markdown content.
	 * @return bool True on success, false on failure.
	 */
	public function save_markdown( $post_id, $markdown ) {
		$file_path = $this->get_markdown_path( $post_id );

		if ( ! $file_path ) {
			return false;
		}

		// Ensure directory exists
		$dir = dirname( $file_path );
		if ( ! $this->ensure_directory_exists( $dir ) ) {
			return false;
		}

		// Use WordPress filesystem API
		global $wp_filesystem;

		if ( empty( $wp_filesystem ) ) {
			require_once ABSPATH . '/wp-admin/includes/file.php';
			WP_Filesystem();
		}

		// Save file
		$result = $wp_filesystem->put_contents( $file_path, $markdown, FS_CHMOD_FILE );

		return false !== $result;
	}

	/**
	 * Delete markdown file for a post
	 *
	 * @param int $post_id Post ID.
	 * @return bool True on success, false on failure.
	 */
	public function delete_markdown( $post_id ) {
		$file_path = $this->get_markdown_path( $post_id );

		if ( ! $file_path || ! file_exists( $file_path ) ) {
			return false;
		}

		// Use WordPress filesystem API
		global $wp_filesystem;

		if ( empty( $wp_filesystem ) ) {
			require_once ABSPATH . '/wp-admin/includes/file.php';
			WP_Filesystem();
		}

		return $wp_filesystem->delete( $file_path );
	}

	/**
	 * Get file system path for a post's markdown file
	 *
	 * @param int $post_id Post ID.
	 * @return string|false File path or false on failure.
	 */
	public function get_markdown_path( $post_id ) {
		$post = get_post( $post_id );

		if ( ! $post ) {
			return false;
		}

		$base_dir = $this->get_base_dir();
		$post_type = $post->post_type;

		// Use plural form for directory name
		$type_dir = $this->get_type_directory( $post_type );

		// Use post slug for filename
		$filename = $post->post_name . '.md';

		return trailingslashit( $base_dir ) . trailingslashit( $type_dir ) . $filename;
	}

	/**
	 * Get public URL for a post's markdown file
	 *
	 * @param int $post_id Post ID.
	 * @return string|false URL or false on failure.
	 */
	public function get_markdown_url( $post_id ) {
		$post = get_post( $post_id );

		if ( ! $post ) {
			return false;
		}

		$base_url = $this->get_base_url();
		$post_type = $post->post_type;
		$type_dir = $this->get_type_directory( $post_type );
		$filename = $post->post_name . '.md';

		return trailingslashit( $base_url ) . trailingslashit( $type_dir ) . $filename;
	}

	/**
	 * Get directory name for a post type
	 *
	 * @param string $post_type Post type.
	 * @return string Directory name.
	 */
	private function get_type_directory( $post_type ) {
		// Convert post type to plural form for directory
		$type_dir = $post_type;

		// Add 's' for common post types if not already plural
		if ( ! in_array( substr( $type_dir, -1 ), array( 's', 'x', 'z' ), true ) ) {
			$type_dir .= 's';
		}

		return $type_dir;
	}

	/**
	 * Ensure directory exists, create if it doesn't
	 *
	 * @param string $path Directory path.
	 * @return bool True on success, false on failure.
	 */
	public function ensure_directory_exists( $path ) {
		if ( file_exists( $path ) ) {
			return true;
		}

		return wp_mkdir_p( $path );
	}

	/**
	 * Bulk regenerate all markdown files
	 *
	 * @param array $post_types Array of post types to regenerate.
	 * @return array Array with 'success' and 'failed' counts.
	 */
	public function bulk_regenerate( $post_types = array() ) {
		if ( empty( $post_types ) ) {
			$post_types = get_option( 'resin_enabled_post_types', array( 'post', 'page' ) );
		}

		$results = array(
			'success' => 0,
			'failed' => 0,
		);

		foreach ( $post_types as $post_type ) {
			$args = array(
				'post_type' => $post_type,
				'post_status' => 'publish',
				'posts_per_page' => -1,
				'fields' => 'ids',
			);

			$posts = get_posts( $args );

			foreach ( $posts as $post_id ) {
				// Use converter through the main plugin instance
				$resin = \Resin\Resin::get_instance();
				if ( $resin->converter->convert_post_to_markdown( $post_id ) ) {
					$results['success']++;
				} else {
					$results['failed']++;
				}
			}
		}

		// Update last regeneration timestamp
		update_option( 'resin_last_regeneration', current_time( 'mysql' ) );

		return $results;
	}

	/**
	 * Get all markdown files
	 *
	 * @return array Array of file information.
	 */
	public function get_all_markdown_files() {
		$base_dir = $this->get_base_dir();
		$files = array();

		if ( ! is_dir( $base_dir ) ) {
			return $files;
		}

		// Scan directories
		$directories = glob( $base_dir . '/*', GLOB_ONLYDIR );

		foreach ( $directories as $directory ) {
			$md_files = glob( $directory . '/*.md' );

			foreach ( $md_files as $file ) {
				$files[] = array(
					'path' => $file,
					'size' => filesize( $file ),
					'modified' => filemtime( $file ),
					'type' => basename( $directory ),
					'name' => basename( $file, '.md' ),
				);
			}
		}

		return $files;
	}

	/**
	 * Get storage statistics
	 *
	 * @return array Storage statistics.
	 */
	public function get_storage_stats() {
		$files = $this->get_all_markdown_files();
		$total_size = 0;

		foreach ( $files as $file ) {
			$total_size += $file['size'];
		}

		return array(
			'file_count' => count( $files ),
			'total_size' => $total_size,
			'formatted_size' => size_format( $total_size, 2 ),
		);
	}
}
