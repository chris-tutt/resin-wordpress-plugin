<?php
/**
 * Admin settings interface class
 *
 * @package Resin
 */

namespace Resin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Resin_Admin class
 * Handles admin interface and settings
 */
class Resin_Admin {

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

		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_resin_bulk_regenerate', array( $this, 'handle_bulk_regenerate' ) );
	}

	/**
	 * Add admin menu
	 */
	public function add_admin_menu() {
		add_options_page(
			'Resin Settings',
			'Resin',
			'manage_options',
			'resin-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register settings
	 */
	public function register_settings() {
		// Register settings
		register_setting( 'resin_settings', 'resin_enabled_post_types' );
		register_setting( 'resin_settings', 'resin_json_ld_mode' );
		register_setting( 'resin_settings', 'resin_llm_txt_mode' );

		// Add settings sections
		add_settings_section(
			'resin_post_types_section',
			'Enabled Post Types',
			array( $this, 'render_post_types_section_description' ),
			'resin-settings'
		);

		add_settings_section(
			'resin_metadata_section',
			'Metadata Settings',
			array( $this, 'render_metadata_section_description' ),
			'resin-settings'
		);

		add_settings_section(
			'resin_bulk_section',
			'Bulk Operations',
			array( $this, 'render_bulk_section_description' ),
			'resin-settings'
		);

		// Add settings fields
		add_settings_field(
			'resin_enabled_post_types',
			'Post Types',
			array( $this, 'render_post_types_field' ),
			'resin-settings',
			'resin_post_types_section'
		);

		add_settings_field(
			'resin_json_ld_mode',
			'JSON-LD Mode',
			array( $this, 'render_json_ld_mode_field' ),
			'resin-settings',
			'resin_metadata_section'
		);

		add_settings_field(
			'resin_llm_txt_mode',
			'llm.txt Mode',
			array( $this, 'render_llm_txt_mode_field' ),
			'resin-settings',
			'resin_metadata_section'
		);
	}

	/**
	 * Enqueue admin assets
	 *
	 * @param string $hook Page hook.
	 */
	public function enqueue_admin_assets( $hook ) {
		if ( 'settings_page_resin-settings' !== $hook ) {
			return;
		}

		wp_enqueue_style(
			'resin-admin',
			RESIN_PLUGIN_URL . 'admin/css/resin-admin.css',
			array(),
			RESIN_VERSION
		);

		wp_enqueue_script(
			'resin-admin',
			RESIN_PLUGIN_URL . 'admin/js/resin-admin.js',
			array( 'jquery' ),
			RESIN_VERSION,
			true
		);
	}

	/**
	 * Render settings page
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle bulk regeneration notice
		if ( isset( $_GET['regenerated'] ) ) {
			$success = intval( $_GET['success'] );
			$failed = intval( $_GET['failed'] );
			?>
			<div class="notice notice-success is-dismissible">
				<p>
					<strong>Bulk regeneration complete!</strong><br>
					Successfully generated: <?php echo esc_html( $success ); ?><br>
					<?php if ( $failed > 0 ) : ?>
						Failed: <?php echo esc_html( $failed ); ?>
					<?php endif; ?>
				</p>
			</div>
			<?php
		}

		$stats = $this->file_manager->get_storage_stats();
		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<div class="resin-header">
				<p class="description">
					Privacy-first WordPress plugin that converts your content to markdown for LLM discoverability.<br>
					No data collection, no tracking, no phone-home.
				</p>
			</div>

			<div class="resin-stats">
				<h2>Status</h2>
				<table class="widefat">
					<tbody>
						<tr>
							<td><strong>Markdown Files:</strong></td>
							<td><?php echo esc_html( $stats['file_count'] ); ?></td>
						</tr>
						<tr>
							<td><strong>Storage Used:</strong></td>
							<td><?php echo esc_html( $stats['formatted_size'] ); ?></td>
						</tr>
						<tr>
							<td><strong>Last Regeneration:</strong></td>
							<td>
								<?php
								$last_regen = get_option( 'resin_last_regeneration' );
								echo $last_regen ? esc_html( $last_regen ) : 'Never';
								?>
							</td>
						</tr>
					</tbody>
				</table>
			</div>

			<form action="options.php" method="post">
				<?php
				settings_fields( 'resin_settings' );
				do_settings_sections( 'resin-settings' );
				submit_button( 'Save Settings' );
				?>
			</form>

			<?php $this->render_branding_footer(); ?>
		</div>
		<?php
	}

	/**
	 * Render post types section description
	 */
	public function render_post_types_section_description() {
		echo '<p>Select which post types should be converted to markdown.</p>';
	}

	/**
	 * Render metadata section description
	 */
	public function render_metadata_section_description() {
		echo '<p>Configure how Resin handles JSON-LD and llm.txt generation.</p>';
	}

	/**
	 * Render bulk section description
	 */
	public function render_bulk_section_description() {
		echo '<p>Regenerate all markdown files for enabled post types.</p>';
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top: 20px;">
			<input type="hidden" name="action" value="resin_bulk_regenerate">
			<?php wp_nonce_field( 'resin_bulk_regenerate', 'resin_nonce' ); ?>
			<?php submit_button( 'Regenerate All Markdown Files', 'secondary', 'submit', false ); ?>
			<span class="description" style="margin-left: 10px;">This may take a while for large sites.</span>
		</form>
		<?php
	}

	/**
	 * Render post types field
	 */
	public function render_post_types_field() {
		$enabled_types = get_option( 'resin_enabled_post_types', array( 'post', 'page' ) );
		$post_types = get_post_types( array( 'public' => true ), 'objects' );

		foreach ( $post_types as $post_type ) {
			$checked = in_array( $post_type->name, $enabled_types, true ) ? 'checked' : '';
			?>
			<label style="display: block; margin-bottom: 8px;">
				<input
					type="checkbox"
					name="resin_enabled_post_types[]"
					value="<?php echo esc_attr( $post_type->name ); ?>"
					<?php echo $checked; ?>
				>
				<?php echo esc_html( $post_type->labels->name ); ?>
				<span class="description">(<?php echo esc_html( $post_type->name ); ?>)</span>
			</label>
			<?php
		}
	}

	/**
	 * Render JSON-LD mode field
	 */
	public function render_json_ld_mode_field() {
		$mode = get_option( 'resin_json_ld_mode', 'generate' );
		?>
		<fieldset>
			<label style="display: block; margin-bottom: 8px;">
				<input
					type="radio"
					name="resin_json_ld_mode"
					value="generate"
					<?php checked( $mode, 'generate' ); ?>
				>
				Generate new JSON-LD
				<span class="description">- Resin will add JSON-LD to post headers</span>
			</label>
			<label style="display: block; margin-bottom: 8px;">
				<input
					type="radio"
					name="resin_json_ld_mode"
					value="append"
					<?php checked( $mode, 'append' ); ?>
				>
				Append to existing JSON-LD
				<span class="description">- Works with existing SEO plugins</span>
			</label>
			<label style="display: block; margin-bottom: 8px;">
				<input
					type="radio"
					name="resin_json_ld_mode"
					value="disabled"
					<?php checked( $mode, 'disabled' ); ?>
				>
				Disabled
				<span class="description">- No JSON-LD generation</span>
			</label>
		</fieldset>
		<?php
	}

	/**
	 * Render llm.txt mode field
	 */
	public function render_llm_txt_mode_field() {
		$mode = get_option( 'resin_llm_txt_mode', 'generate' );
		?>
		<fieldset>
			<label style="display: block; margin-bottom: 8px;">
				<input
					type="radio"
					name="resin_llm_txt_mode"
					value="generate"
					<?php checked( $mode, 'generate' ); ?>
				>
				Generate new llm.txt
				<span class="description">- Create/overwrite /llm.txt</span>
			</label>
			<label style="display: block; margin-bottom: 8px;">
				<input
					type="radio"
					name="resin_llm_txt_mode"
					value="append"
					<?php checked( $mode, 'append' ); ?>
				>
				Append to existing llm.txt
				<span class="description">- Add Resin section to existing file</span>
			</label>
			<label style="display: block; margin-bottom: 8px;">
				<input
					type="radio"
					name="resin_llm_txt_mode"
					value="disabled"
					<?php checked( $mode, 'disabled' ); ?>
				>
				Disabled
				<span class="description">- No llm.txt generation</span>
			</label>
		</fieldset>
		<?php
	}

	/**
	 * Handle bulk regeneration
	 */
	public function handle_bulk_regenerate() {
		// Check permissions
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized', 'Error', array( 'response' => 403 ) );
		}

		// Verify nonce
		if ( ! isset( $_POST['resin_nonce'] ) || ! wp_verify_nonce( $_POST['resin_nonce'], 'resin_bulk_regenerate' ) ) {
			wp_die( 'Invalid nonce', 'Error', array( 'response' => 403 ) );
		}

		// Perform bulk regeneration
		$results = $this->file_manager->bulk_regenerate();

		// Update llm.txt
		$this->metadata->update_llm_txt();

		// Redirect with results
		$redirect_url = add_query_arg(
			array(
				'page' => 'resin-settings',
				'regenerated' => '1',
				'success' => $results['success'],
				'failed' => $results['failed'],
			),
			admin_url( 'options-general.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}

	/**
	 * Render branding footer
	 */
	private function render_branding_footer() {
		?>
		<div class="resin-branding">
			<hr style="margin: 40px 0 20px 0;">
			<p style="text-align: center; color: #666;">
				Built with care by <a href="https://bigpinemarketing.com" target="_blank" rel="noopener">Big Pine Marketing</a>
				|
				<a href="https://wordpress.org/support/plugin/resin/reviews/#new-post" target="_blank" rel="noopener">Rate this plugin ★★★★★</a>
				|
				<a href="https://github.com/bigpinemarketing/resin/issues" target="_blank" rel="noopener">Report an issue</a>
			</p>
		</div>
		<?php
	}
}
