<?php
/**
 * WordPress hooks handler class
 *
 * @package Resin
 */

namespace Resin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resin_Hooks class
 * Manages WordPress hooks for automatic markdown generation
 */
class Resin_Hooks {

	/**
	 * Converter instance
	 *
	 * @var Resin_Converter
	 */
	private $converter;

	/**
	 * File manager instance
	 *
	 * @var Resin_File_Manager
	 */
	private $file_manager;

	/**
	 * Metadata manager instance
	 *
	 * @var Resin_Metadata
	 */
	private $metadata;

	/**
	 * Constructor
	 *
	 * @param Resin_Converter    $converter    Converter instance.
	 * @param Resin_File_Manager $file_manager File manager instance.
	 * @param Resin_Metadata     $metadata     Metadata manager instance.
	 */
	public function __construct( $converter, $file_manager, $metadata ) {
		$this->converter = $converter;
		$this->file_manager = $file_manager;
		$this->metadata = $metadata;

		$this->register_hooks();
	}

	/**
	 * Register WordPress hooks
	 */
	private function register_hooks() {
		// Post save/update hook
		add_action( 'save_post', array( $this, 'on_save_post' ), 10, 3 );

		// Post delete hook
		add_action( 'before_delete_post', array( $this, 'on_delete_post' ), 10, 1 );

		// Transition post status hook (for publish/unpublish)
		add_action( 'transition_post_status', array( $this, 'on_transition_post_status' ), 10, 3 );
	}

	/**
	 * Handle post save
	 *
	 * @param int      $post_id Post ID.
	 * @param \WP_Post $post    Post object.
	 * @param bool     $update  Whether this is an update.
	 */
	public function on_save_post( $post_id, $post, $update ) {
		// Skip autosaves
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Skip revisions
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		// Skip if user doesn't have permission to edit
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Check if this post type is enabled
		$enabled_types = get_option( 'resin_enabled_post_types', array( 'post', 'page' ) );
		if ( ! in_array( $post->post_type, $enabled_types, true ) ) {
			return;
		}

		// Only process published posts
		if ( 'publish' !== $post->post_status ) {
			// If post is not published, delete markdown file if it exists
			$this->file_manager->delete_markdown( $post_id );
			return;
		}

		// Convert to markdown
		$success = $this->converter->convert_post_to_markdown( $post_id );

		// Update llm.txt if conversion was successful
		if ( $success ) {
			$this->metadata->update_llm_txt();
		}
	}

	/**
	 * Handle post deletion
	 *
	 * @param int $post_id Post ID.
	 */
	public function on_delete_post( $post_id ) {
		// Delete markdown file
		$this->file_manager->delete_markdown( $post_id );

		// Update llm.txt
		$this->metadata->update_llm_txt();
	}

	/**
	 * Handle post status transition
	 *
	 * @param string   $new_status New post status.
	 * @param string   $old_status Old post status.
	 * @param \WP_Post $post       Post object.
	 */
	public function on_transition_post_status( $new_status, $old_status, $post ) {
		// Check if this post type is enabled
		$enabled_types = get_option( 'resin_enabled_post_types', array( 'post', 'page' ) );
		if ( ! in_array( $post->post_type, $enabled_types, true ) ) {
			return;
		}

		// If transitioning to publish, generate markdown
		if ( 'publish' === $new_status && 'publish' !== $old_status ) {
			$this->converter->convert_post_to_markdown( $post->ID );
			$this->metadata->update_llm_txt();
		}

		// If transitioning from publish to something else, delete markdown
		if ( 'publish' === $old_status && 'publish' !== $new_status ) {
			$this->file_manager->delete_markdown( $post->ID );
			$this->metadata->update_llm_txt();
		}
	}
}
