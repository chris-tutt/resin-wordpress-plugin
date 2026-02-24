<?php
/**
 * Metadata manager class for JSON-LD and llm.txt
 *
 * @package Resin
 */

namespace Resin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resin_Metadata class
 * Handles JSON-LD and llm.txt generation
 */
class Resin_Metadata {

	/**
	 * File manager instance
	 *
	 * @var Resin_File_Manager
	 */
	private $file_manager;

	/**
	 * Constructor
	 *
	 * @param Resin_File_Manager $file_manager File manager instance.
	 */
	public function __construct( $file_manager ) {
		$this->file_manager = $file_manager;

		// Hook into wp_head if JSON-LD is enabled
		$json_ld_mode = get_option( 'resin_json_ld_mode', 'generate' );
		if ( 'disabled' !== $json_ld_mode ) {
			add_action( 'wp_head', array( $this, 'inject_json_ld' ), 10 );
		}
	}

	/**
	 * Update JSON-LD for a post
	 *
	 * @param int $post_id Post ID.
	 * @return array|false JSON-LD data or false on failure.
	 */
	public function update_json_ld( $post_id ) {
		$post = get_post( $post_id );

		if ( ! $post ) {
			return false;
		}

		$markdown_url = $this->file_manager->get_markdown_url( $post_id );

		if ( ! $markdown_url ) {
			return false;
		}

		$json_ld = array(
			'@context' => 'https://schema.org',
			'@type' => $this->get_schema_type( $post ),
			'name' => get_the_title( $post ),
			'url' => get_permalink( $post ),
			'datePublished' => get_the_date( 'c', $post ),
			'dateModified' => get_the_modified_date( 'c', $post ),
			'associatedMedia' => array(
				'@type' => 'MediaObject',
				'contentUrl' => $markdown_url,
				'encodingFormat' => 'text/markdown',
				'description' => 'Markdown version of this content',
			),
		);

		// Add author if available
		$author_id = $post->post_author;
		if ( $author_id ) {
			$json_ld['author'] = array(
				'@type' => 'Person',
				'name' => get_the_author_meta( 'display_name', $author_id ),
			);
		}

		// Add excerpt if available
		$excerpt = get_the_excerpt( $post );
		if ( ! empty( $excerpt ) ) {
			$json_ld['description'] = $excerpt;
		}

		return $json_ld;
	}

	/**
	 * Get Schema.org type for a post
	 *
	 * @param \WP_Post $post Post object.
	 * @return string Schema.org type.
	 */
	private function get_schema_type( $post ) {
		$type_map = array(
			'post' => 'BlogPosting',
			'page' => 'WebPage',
			'product' => 'Product',
		);

		return isset( $type_map[ $post->post_type ] ) ? $type_map[ $post->post_type ] : 'Article';
	}

	/**
	 * Inject JSON-LD into page head
	 */
	public function inject_json_ld() {
		if ( ! is_singular() ) {
			return;
		}

		$post_id = get_the_ID();
		$enabled_types = get_option( 'resin_enabled_post_types', array( 'post', 'page' ) );

		if ( ! in_array( get_post_type( $post_id ), $enabled_types, true ) ) {
			return;
		}

		$json_ld = $this->update_json_ld( $post_id );

		if ( $json_ld ) {
			echo '<script type="application/ld+json">' . "\n";
			echo wp_json_encode( $json_ld, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) . "\n";
			echo '</script>' . "\n";
		}
	}

	/**
	 * Update llm.txt file
	 *
	 * @return bool True on success, false on failure.
	 */
	public function update_llm_txt() {
		$mode = get_option( 'resin_llm_txt_mode', 'generate' );

		if ( 'disabled' === $mode ) {
			return false;
		}

		$enabled_types = get_option( 'resin_enabled_post_types', array( 'post', 'page' ) );
		$content = $this->generate_llm_txt_content( $enabled_types );

		// Determine where to save llm.txt
		$file_path = ABSPATH . 'llm.txt';

		// If appending mode, read existing content
		if ( 'append' === $mode && file_exists( $file_path ) ) {
			$existing = file_get_contents( $file_path );

			// Remove existing Resin section if present
			$existing = preg_replace( '/# Resin Plugin - Markdown Content.*?(?=\n#|\z)/s', '', $existing );

			$content = trim( $existing ) . "\n\n" . $content;
		}

		// Use WordPress filesystem API
		global $wp_filesystem;

		if ( empty( $wp_filesystem ) ) {
			require_once ABSPATH . '/wp-admin/includes/file.php';
			WP_Filesystem();
		}

		return $wp_filesystem->put_contents( $file_path, $content, FS_CHMOD_FILE );
	}

	/**
	 * Generate llm.txt content
	 *
	 * @param array $post_types Post types to include.
	 * @return string llm.txt content.
	 */
	private function generate_llm_txt_content( $post_types ) {
		$content = "# Resin Plugin - Markdown Content\n";
		$content .= "# Generated: " . current_time( 'Y-m-d H:i:s' ) . "\n";
		$content .= "# Privacy-first LLM discoverability for WordPress\n\n";

		foreach ( $post_types as $post_type ) {
			$post_type_obj = get_post_type_object( $post_type );
			if ( ! $post_type_obj ) {
				continue;
			}

			$content .= "## " . $post_type_obj->labels->name . "\n\n";

			$args = array(
				'post_type' => $post_type,
				'post_status' => 'publish',
				'posts_per_page' => -1,
				'orderby' => 'date',
				'order' => 'DESC',
			);

			$posts = get_posts( $args );

			foreach ( $posts as $post ) {
				$markdown_url = $this->file_manager->get_markdown_url( $post->ID );
				if ( $markdown_url ) {
					$content .= "- " . esc_html( $post->post_title ) . ": " . $markdown_url . "\n";
				}
			}

			$content .= "\n";
		}

		$content .= "---\n";
		$content .= "Powered by Resin - https://bigpinemarketing.com/resin\n";

		return $content;
	}

	/**
	 * Get admin mode for JSON-LD
	 *
	 * @return string Mode: 'generate', 'append', or 'disabled'.
	 */
	public function get_json_ld_mode() {
		return get_option( 'resin_json_ld_mode', 'generate' );
	}

	/**
	 * Get admin mode for llm.txt
	 *
	 * @return string Mode: 'generate', 'append', or 'disabled'.
	 */
	public function get_llm_txt_mode() {
		return get_option( 'resin_llm_txt_mode', 'generate' );
	}
}
