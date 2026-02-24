<?php
/**
 * HTML to Markdown converter class
 *
 * @package Resin
 */

namespace Resin;

use League\HTMLToMarkdown\HtmlConverter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resin_Converter class
 * Handles conversion of WordPress content to markdown
 */
class Resin_Converter {

	/**
	 * File manager instance
	 *
	 * @var Resin_File_Manager
	 */
	private $file_manager;

	/**
	 * HTML to Markdown converter
	 *
	 * @var HtmlConverter
	 */
	private $converter;

	/**
	 * Constructor
	 *
	 * @param Resin_File_Manager $file_manager File manager instance.
	 */
	public function __construct( $file_manager ) {
		$this->file_manager = $file_manager;

		// Initialize HTML to Markdown converter
		$this->converter = new HtmlConverter( array(
			'strip_tags' => true,
			'remove_nodes' => 'script style nav footer aside',
			'hard_break' => true,
		) );
	}

	/**
	 * Convert a post to markdown and save it
	 *
	 * @param int $post_id Post ID.
	 * @return bool True on success, false on failure.
	 */
	public function convert_post_to_markdown( $post_id ) {
		$post = get_post( $post_id );

		if ( ! $post ) {
			return false;
		}

		// Skip if post is not published
		if ( 'publish' !== $post->post_status ) {
			return false;
		}

		// Skip password-protected posts
		if ( post_password_required( $post ) ) {
			return false;
		}

		// Get rendered HTML content
		$html = $this->get_rendered_content( $post_id );

		if ( empty( $html ) ) {
			return false;
		}

		// Clean HTML
		$html = $this->clean_html( $html );

		// Convert to markdown
		$markdown = $this->converter->convert( $html );

		// Apply custom rules
		$markdown = $this->apply_custom_rules( $markdown );

		// Add frontmatter
		$markdown = $this->add_frontmatter( $post, $markdown );

		// Save to file
		return $this->file_manager->save_markdown( $post_id, $markdown );
	}

	/**
	 * Get rendered HTML content for a post
	 * This ensures compatibility with page builders
	 *
	 * @param int $post_id Post ID.
	 * @return string Rendered HTML content.
	 */
	private function get_rendered_content( $post_id ) {
		$post = get_post( $post_id );

		if ( ! $post ) {
			return '';
		}

		// Setup post data for proper rendering
		setup_postdata( $post );

		// Apply the_content filter to get fully rendered HTML
		$content = apply_filters( 'the_content', $post->post_content );

		// Reset post data
		wp_reset_postdata();

		return $content;
	}

	/**
	 * Clean HTML before conversion
	 * Removes unwanted elements and attributes
	 *
	 * @param string $html HTML content.
	 * @return string Cleaned HTML.
	 */
	private function clean_html( $html ) {
		// Remove navigation, scripts, styles, and other non-content elements
		$patterns = array(
			'/<script\b[^>]*>.*?<\/script>/is',
			'/<style\b[^>]*>.*?<\/style>/is',
			'/<nav\b[^>]*>.*?<\/nav>/is',
			'/<footer\b[^>]*>.*?<\/footer>/is',
			'/<aside\b[^>]*>.*?<\/aside>/is',
			'/<header\b[^>]*>.*?<\/header>/is',
			'/<!--.*?-->/s',
		);

		$html = preg_replace( $patterns, '', $html );

		// Remove inline styles and event handlers
		$html = preg_replace( '/\s*style\s*=\s*"[^"]*"/i', '', $html );
		$html = preg_replace( '/\s*on\w+\s*=\s*"[^"]*"/i', '', $html );

		// Remove empty paragraphs and divs
		$html = preg_replace( '/<p[^>]*>\s*<\/p>/i', '', $html );
		$html = preg_replace( '/<div[^>]*>\s*<\/div>/i', '', $html );

		return trim( $html );
	}

	/**
	 * Apply custom rules to improve markdown quality
	 *
	 * @param string $markdown Markdown content.
	 * @return string Improved markdown.
	 */
	private function apply_custom_rules( $markdown ) {
		// Remove excessive blank lines (more than 2 consecutive)
		$markdown = preg_replace( "/\n{3,}/", "\n\n", $markdown );

		// Fix spacing around headings
		$markdown = preg_replace( "/\n(#{1,6}\s)/", "\n\n$1", $markdown );
		$markdown = preg_replace( "/(#{1,6}\s.*)\n([^\n])/", "$1\n\n$2", $markdown );

		// Trim whitespace
		$markdown = trim( $markdown );

		return $markdown;
	}

	/**
	 * Add YAML frontmatter to markdown
	 *
	 * @param \WP_Post $post Post object.
	 * @param string   $markdown Markdown content.
	 * @return string Markdown with frontmatter.
	 */
	private function add_frontmatter( $post, $markdown ) {
		$frontmatter = "---\n";
		$frontmatter .= "title: " . $this->escape_yaml_value( $post->post_title ) . "\n";
		$frontmatter .= "date: " . get_the_date( 'Y-m-d H:i:s', $post ) . "\n";
		$frontmatter .= "modified: " . get_the_modified_date( 'Y-m-d H:i:s', $post ) . "\n";
		$frontmatter .= "url: " . get_permalink( $post ) . "\n";
		$frontmatter .= "type: " . $post->post_type . "\n";
		$frontmatter .= "status: " . $post->post_status . "\n";

		// Add categories if it's a post
		if ( 'post' === $post->post_type ) {
			$categories = get_the_category( $post->ID );
			if ( ! empty( $categories ) ) {
				$cat_names = array_map( function( $cat ) {
					return $cat->name;
				}, $categories );
				$frontmatter .= "categories: [" . implode( ', ', $cat_names ) . "]\n";
			}

			// Add tags
			$tags = get_the_tags( $post->ID );
			if ( ! empty( $tags ) ) {
				$tag_names = array_map( function( $tag ) {
					return $tag->name;
				}, $tags );
				$frontmatter .= "tags: [" . implode( ', ', $tag_names ) . "]\n";
			}
		}

		$frontmatter .= "---\n\n";

		return $frontmatter . $markdown;
	}

	/**
	 * Escape YAML values
	 *
	 * @param string $value Value to escape.
	 * @return string Escaped value.
	 */
	private function escape_yaml_value( $value ) {
		// If value contains special characters, wrap in quotes
		if ( preg_match( '/[:\{\}\[\],&*#?|\-<>=!%@`"]/', $value ) ) {
			return '"' . str_replace( '"', '\\"', $value ) . '"';
		}
		return $value;
	}
}
