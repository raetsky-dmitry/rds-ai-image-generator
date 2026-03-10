<?php

/**
 * Main plugin core class
 */
class RDS_Image_Generator_Core
{

	private static $instance = null;
	public $admin = null;

	public static function get_instance()
	{
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct()
	{
		// Check dependencies before initializing
		if (!rds_image_generator_check_dependencies()) {
			add_action('admin_notices', 'rds_image_generator_missing_dependencies_notice');
			return;
		}

		$this->init();
	}

	private function init()
	{
		// Initialize admin interface
		$this->admin = new RDS_Image_Generator_Admin();

		// Load textdomain
		add_action('plugins_loaded', array($this, 'load_textdomain'));

		// Register settings
		add_action('admin_init', array($this, 'register_settings'));
	}

	/**
	 * Load plugin textdomain for translation
	 */
	public function load_textdomain()
	{
		load_plugin_textdomain(
			'rds-image-generator',
			false,
			dirname(RDS_IMAGE_GENERATOR_BASENAME) . '/languages'
		);
	}

	/**
	 * Register plugin settings - УПРОЩЕННАЯ РЕГИСТРАЦИЯ
	 */
	public function register_settings()
	{
		// Все настройки в одной группе
		register_setting('rds_image_generator_settings', 'rds_api_provider');
		register_setting('rds_image_generator_settings', 'rds_api_key');
		register_setting('rds_image_generator_settings', 'rds_default_style');
		register_setting('rds_image_generator_settings', 'rds_default_size');
		register_setting('rds_image_generator_settings', 'rds_image_model_id');
		register_setting('rds_image_generator_settings', 'rds_text_model_id');
		register_setting('rds_image_generator_settings', 'rds_default_capability');
		register_setting('rds_image_generator_settings', 'rds_default_language');
	}

	/**
	 * Get template path
	 */
	public function get_template_path($template_name)
	{
		return RDS_IMAGE_GENERATOR_PATH . 'includes/templates/' . $template_name;
	}

	/**
	 * Include template
	 */
	public function include_template($template_name, $args = array())
	{
		$template_path = $this->get_template_path($template_name);

		if (file_exists($template_path)) {
			extract($args);
			include $template_path;
		} else {
			echo '<p>' . sprintf(
				esc_html__('Template %s not found.', 'rds-image-generator'),
				esc_html($template_name)
			) . '</p>';
		}
	}
}
