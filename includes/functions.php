<?php

/**
 * Helper functions for RDS Image Generator
 */

if (!function_exists('rds_image_generator_get_option')) {
	/**
	 * Get plugin option with default value
	 */
	function rds_image_generator_get_option($key, $default = '')
	{
		return get_option('rds_' . $key, $default);
	}
}

if (!function_exists('rds_image_generator_update_option')) {
	/**
	 * Update plugin option
	 */
	function rds_image_generator_update_option($key, $value)
	{
		return update_option('rds_' . $key, $value);
	}
}

if (!function_exists('rds_image_generator_delete_option')) {
	/**
	 * Delete plugin option
	 */
	function rds_image_generator_delete_option($key)
	{
		return delete_option('rds_' . $key);
	}
}

if (!function_exists('rds_image_generator_register_settings')) {
	/**
	 * Register plugin settings
	 */
	function rds_image_generator_register_settings()
	{
		// API Settings
		register_setting('rds_image_generator_api', 'rds_api_provider');
		register_setting('rds_image_generator_api', 'rds_api_key');
		register_setting('rds_image_generator_api', 'rds_api_endpoint');

		// Generation Settings
		register_setting('rds_image_generator_settings', 'rds_default_style');
		register_setting('rds_image_generator_settings', 'rds_default_size');
		register_setting('rds_image_generator_settings', 'rds_image_quality');
		register_setting('rds_image_generator_settings', 'rds_max_images');

		// Advanced Settings
		register_setting('rds_image_generator_advanced', 'rds_enable_logging');
		register_setting('rds_image_generator_advanced', 'rds_cache_time');
		register_setting('rds_image_generator_advanced', 'rds_timeout');
	}
	add_action('admin_init', 'rds_image_generator_register_settings');
}
