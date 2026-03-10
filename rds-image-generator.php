<?php

/**
 * Plugin Name: RDS Image Generator
 * Plugin URI: https://github.com/your-username/rds-ai-image-generator
 * Description: AI Image Generator for WordPress with integration into media library
 * Version: 2.1.0
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: rds-image-generator
 * Domain Path: /languages
 * Requires Plugins: rds-ai-engine
 */

// Prevent direct access
if (!defined('ABSPATH')) {
	exit;
}

// Define plugin constants
define('RDS_IMAGE_GENERATOR_VERSION', '2.1.0');
define('RDS_IMAGE_GENERATOR_PATH', plugin_dir_path(__FILE__));
define('RDS_IMAGE_GENERATOR_URL', plugin_dir_url(__FILE__));
define('RDS_IMAGE_GENERATOR_BASENAME', plugin_basename(__FILE__));

/**
 * Check if RDS AI Engine is available
 */
function rds_image_generator_check_dependencies()
{
	// Check if RDS AI Engine class exists
	if (!class_exists('RDS_AIE_Main')) {
		return false;
	}

	// Check if required functions exist
	if (!function_exists('rds_aie_generate_image')) {
		return false;
	}

	return true;
}

/**
 * Show admin notice if dependencies are missing
 */
function rds_image_generator_missing_dependencies_notice()
{
?>
	<div class="notice notice-error">
		<p><strong><?php _e('RDS Image Generator:', 'rds-image-generator'); ?></strong>
			<?php _e('This plugin requires RDS AI Engine to be installed and activated.', 'rds-image-generator'); ?></p>
		<p><a href="<?php echo admin_url('plugin-install.php?s=RDS+AI+Engine&tab=search&type=term'); ?>">
				<?php _e('Install RDS AI Engine', 'rds-image-generator'); ?>
			</a></p>
	</div>
<?php
}

/**
 * Activation hook - check dependencies
 */
function rds_image_generator_activate()
{
	// Check dependencies
	if (!rds_image_generator_check_dependencies()) {
		// Show admin notice
		add_action('admin_notices', 'rds_image_generator_missing_dependencies_notice');

		// Deactivate plugin
		deactivate_plugins(plugin_basename(__FILE__));

		// Don't proceed with activation
		wp_die(
			__('RDS Image Generator requires RDS AI Engine plugin to be installed and activated.', 'rds-image-generator'),
			__('Plugin Activation Error', 'rds-image-generator'),
			array('back_link' => true)
		);
	}

	// Set default options
	add_option('rds_api_provider', 'openai');
	add_option('rds_api_key', '');
	add_option('rds_default_style', 'digital-art');
	add_option('rds_default_size', '1024x1024');
	add_option('rds_image_model_id', 0);
	add_option('rds_text_model_id', 0);
	add_option('rds_default_capability', 'publish_posts'); // author and above can generate images

	flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'rds_image_generator_activate');

/**
 * Initialize plugin - check dependencies first
 */
function rds_image_generator_init()
{
	// Check dependencies before initializing
	if (!rds_image_generator_check_dependencies()) {
		add_action('admin_notices', 'rds_image_generator_missing_dependencies_notice');
		return false;
	}

	// Load required files
	require_once RDS_IMAGE_GENERATOR_PATH . 'includes/class-plugin-core.php';
	require_once RDS_IMAGE_GENERATOR_PATH . 'includes/class-plugin-admin.php';

	return RDS_Image_Generator_Core::get_instance();
}

// Start the plugin
add_action('plugins_loaded', 'rds_image_generator_init');

/**
 * Check dependencies and show notice if not available
 */
add_action('admin_init', function () {
	if (!rds_image_generator_check_dependencies()) {
		add_action('admin_notices', 'rds_image_generator_missing_dependencies_notice');
	}
});

/**
 * Deactivation hook
 */
function rds_image_generator_deactivate()
{
	flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'rds_image_generator_deactivate');

/**
 * Check if Gutenberg is active
 */
function rds_is_gutenberg_active()
{
	return function_exists('register_block_type');
}

/**
 * Enqueue Gutenberg assets
 */
function rds_enqueue_gutenberg_assets()
{
	if (!rds_is_gutenberg_active()) {
		return;
	}

	// Only proceed if dependencies are available
	if (!rds_image_generator_check_dependencies()) {
		return;
	}

	wp_enqueue_script(
		'rds-gutenberg-sidebar',
		RDS_IMAGE_GENERATOR_URL . 'assets/js/gutenberg-sidebar.js',
		array(
			'wp-plugins',
			'wp-edit-post',
			'wp-element',
			'wp-components',
			'wp-data',
			'wp-i18n',
			'wp-api-fetch',
			'wp-url',
			'wp-block-editor'
		),
		RDS_IMAGE_GENERATOR_VERSION,
		true
	);

	// Localize script
	wp_localize_script('rds-gutenberg-sidebar', 'rdsGutenberg', array(
		'ajax_url' => admin_url('admin-ajax.php'),
		'nonce' => wp_create_nonce('rds_generate_image'),
		'generator_url' => add_query_arg(
			array(
				'tab' => 'rds_image_generator',
				'TB_iframe' => 'true',
				'width' => '900',
				'height' => '700'
			),
			admin_url('media-upload.php')
		),
		'strings' => array(
			'title' => __('RDS AI Image Generator', 'rds-image-generator'),
			'generate' => __('Generate AI Image', 'rds-image-generator'),
			'description' => __('Create images with artificial intelligence', 'rds-image-generator'),
		)
	));

	// Enqueue Gutenberg-specific styles
	wp_enqueue_style(
		'rds-gutenberg-styles',
		RDS_IMAGE_GENERATOR_URL . 'assets/css/gutenberg.css',
		array('wp-edit-post'),
		RDS_IMAGE_GENERATOR_VERSION
	);
}
add_action('enqueue_block_editor_assets', 'rds_enqueue_gutenberg_assets');

/**
 * Increase limits for AJAX requests
 */
function rds_image_generator_increase_limits()
{
	// Increase memory limit
	wp_raise_memory_limit('admin');

	// Increase execution time
	set_time_limit(300); // 5 minutes
}
add_action('wp_ajax_rds_save_to_media_library', 'rds_image_generator_increase_limits', 1);
add_action('wp_ajax_rds_generate_image', 'rds_image_generator_increase_limits', 1);
