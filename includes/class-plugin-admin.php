<?php

/**
 * Plugin admin interface class
 */
class RDS_Image_Generator_Admin
{

	public function __construct()
	{
		// Check dependencies before initializing
		if (!rds_image_generator_check_dependencies()) {
			return;
		}

		$this->init_hooks();
	}

	private function init_hooks()
	{
		// Add media library tab (редактор постов)
		add_filter('media_upload_tabs', array($this, 'add_media_tab'));

		// Render tab content
		add_action('media_upload_rds_image_generator', array($this, 'render_tab_content'));

		// Add button to media library page (медиабиблиотека)
		add_action('admin_footer-upload.php', array($this, 'add_media_library_button'));

		// Add admin menu
		add_action('admin_menu', array($this, 'add_admin_menu'));

		// Enqueue admin scripts and styles
		add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'), 100);

		// Add thickbox support
		add_action('admin_head', array($this, 'add_thickbox_support'));

		// Add AJAX handlers
		add_action('wp_ajax_rds_generate_image', array($this, 'ajax_generate_image'));
		add_action('wp_ajax_rds_test_api', array($this, 'ajax_test_api'));
		add_action('wp_ajax_rds_save_to_media_library', array($this, 'ajax_save_to_media_library'));
		add_action('wp_ajax_rds_enhance_prompt', array($this, 'ajax_enhance_prompt'));

		// Add custom columns to media library
		add_filter('manage_media_columns', array($this, 'add_media_library_columns'));
		add_action('manage_media_custom_column', array($this, 'add_media_library_custom_column'), 10, 2);

		// Add meta box to attachment edit screen
		add_action('add_meta_boxes_attachment', array($this, 'add_attachment_meta_box'));
	}

	/**
	 * AJAX handler for enhancing prompt
	 */
	public function ajax_enhance_prompt()
	{
		// Log incoming request
		error_log('RDS Image Generator: ajax_enhance_prompt called');
		error_log('POST data: ' . print_r($_POST, true));

		// Verify nonce
		if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'rds_generate_image')) {
			error_log('RDS Image Generator: Security check failed');
			wp_send_json_error('Security check failed');
		}

		// Check dependencies
		if (!rds_image_generator_check_dependencies()) {
			error_log('RDS Image Generator: Dependencies check failed');
			wp_send_json_error(__('RDS AI Engine is not available. Please install and activate it to use this feature.', 'rds-image-generator'));
		}

		// Check user permissions
		$capability = get_option('rds_default_capability', 'publish_posts');
		if (!current_user_can($capability)) {
			error_log('RDS Image Generator: User permissions check failed');
			wp_send_json_error(__('You do not have permission to enhance prompts.', 'rds-image-generator'));
		}

		// Get parameters
		$prompt = isset($_POST['prompt']) ? sanitize_textarea_field($_POST['prompt']) : '';
		$style = isset($_POST['style']) ? sanitize_text_field($_POST['style']) : '';
		$size = isset($_POST['size']) ? sanitize_text_field($_POST['size']) : '';

		error_log("RDS Image Generator: Enhance params - prompt: $prompt, style: $style, size: $size");

		if (empty($prompt)) {
			error_log('RDS Image Generator: Prompt is required');
			wp_send_json_error(__('Prompt is required', 'rds-image-generator'));
		}

		// Get text model ID from settings
		$text_model_id = get_option('rds_text_model_id', 0);
		$language = get_option('rds_default_language', 'English');

		if (!$text_model_id || $text_model_id == 0) {
			error_log('RDS Image Generator: No text model selected');
			wp_send_json_error(__('No text model selected for prompt enhancement. Please configure your settings.', 'rds-image-generator'));
		}

		try {
			// Parse size for better context
			$size_parts = explode('x', $size);
			$width = isset($size_parts[0]) ? $size_parts[0] : '1024';
			$height = isset($size_parts[1]) ? $size_parts[1] : '1024';

			// Формируем системный промпт для улучшения
			$system_prompt = "You are an AI assistant specialized in enhancing image generation prompts. 
        Your task is to take a basic image description and make it more detailed, vivid, and effective for AI image generation.
        
        Rules for enhancement:
        1. Add descriptive adjectives and artistic terms
        2. Specify lighting, mood, and atmosphere if not mentioned
        3. Include composition details (close-up, wide shot, etc.)
        4. Add style-specific keywords based on the chosen style
        5. Keep the original meaning and subject intact
        6. Make it more detailed but don't exceed 200 words
        7. Response should be ONLY the enhanced prompt, no explanations or additional text
        8. Response language: English.
        
        Current image description: " . $prompt;

			error_log('RDS Image Generator: Sending to text model - System prompt: ' . $system_prompt);

			// Вызываем текстовую модель
			$enhanced_prompt = rds_aie_generate($system_prompt, array(
				'type' => 'text',
				'model_id' => $text_model_id,
				'session_id' => 'rds_enhance_' . get_current_user_id() . '_' . time(),
				'plugin_id' => 'rds_image_generator'
			));

			error_log('RDS Image Generator: Enhanced prompt response: ' . print_r($enhanced_prompt, true));

			// Обрабатываем ответ
			if (is_string($enhanced_prompt)) {
				// Очищаем от возможных кавычек и лишнего текста
				$enhanced_prompt = trim($enhanced_prompt, '"\'');
				$enhanced_prompt = preg_replace('/^enhanced prompt:?\s*/i', '', $enhanced_prompt);

				// Если ответ слишком длинный, обрезаем (но обычно это не нужно)
				if (strlen($enhanced_prompt) > 1000) {
					$enhanced_prompt = substr($enhanced_prompt, 0, 1000);
				}

				wp_send_json_success(array(
					'enhanced_prompt' => $enhanced_prompt,
					'original_prompt' => $prompt
				));
			} elseif (is_array($enhanced_prompt) && isset($enhanced_prompt['text'])) {
				wp_send_json_success(array(
					'enhanced_prompt' => $enhanced_prompt['text'],
					'original_prompt' => $prompt
				));
			} else {
				error_log('RDS Image Generator: Unexpected response format');
				wp_send_json_error(__('Unexpected response format from AI service.', 'rds-image-generator'));
			}
		} catch (Exception $e) {
			error_log('RDS Image Generator: Enhance failed: ' . $e->getMessage());
			wp_send_json_error($e->getMessage());
		}
	}

	/**
	 * Add new tab to media library
	 */
	public function add_media_tab($tabs)
	{
		// Check dependencies before adding tab
		if (!rds_image_generator_check_dependencies()) {
			return $tabs;
		}

		$tabs['rds_image_generator'] = esc_html__('RDS Image Generator', 'rds-image-generator');
		return $tabs;
	}

	/**
	 * Render tab content in iframe
	 */
	public function render_tab_content()
	{
		// Check dependencies before rendering
		if (!rds_image_generator_check_dependencies()) {
			echo '<div class="error"><p>' . __('RDS AI Engine is not available. Please install and activate it to use this feature.', 'rds-image-generator') . '</p></div>';
			return;
		}

		// Add safety measures for iframe
		add_action('admin_head', array($this, 'add_iframe_safety'), 999);

		// Render iframe content
		wp_iframe(array($this, 'render_tab_iframe_content'));
	}

	/**
	 * Add safety measures for iframe
	 */
	public function add_iframe_safety()
	{
?>
		<script>
			// Safe initialization for iframe
			(function() {
				// Define globalVars if it doesn't exist
				if (typeof window.globalVars === 'undefined') {
					window.globalVars = {};
				}
			})();
		</script>
	<?php
	}

	/**
	 * Add thickbox support for modal
	 */
	public function add_thickbox_support()
	{
		add_thickbox();
	}

	/**
	 * Add button to media library page via JavaScript
	 */
	public function add_media_library_button()
	{
		// Check dependencies before adding button
		if (!rds_image_generator_check_dependencies()) {
			return;
		}

		// Генерируем URL той же страницы, что и во вкладке
		$generator_url = $this->get_generator_url();
	?>
		<script>
			jQuery(document).ready(function($) {
				// Ждем загрузки DOM
				setTimeout(function() {
					// Находим контейнер для кнопки
					var $wpbodyContent = $('#wpbody-content');

					if ($wpbodyContent.length) {
						// Создаем наш баннер
						var bannerHTML = `
                    <div class="rds-media-library-banner">
                        <div class="rds-media-library-banner__body">
						<div>
							<h3 class="rds-media-library-banner__title"><?php echo esc_js(__('RDS AI Image Generator', 'rds-image-generator')); ?></h3>    
							<p  class="rds-media-library-banner__desc">
									<?php echo esc_js(__('Create images with artificial intelligence', 'rds-image-generator')); ?>
							</p>
						</div>
                            <button type="button" 
                                    class="button rds-open-modal"
                                    data-url="<?php echo esc_url($generator_url); ?>"
                                    data-title="<?php echo esc_js(__('RDS AI Image Generator', 'rds-image-generator')); ?>"
                                    >
                                <span class="dashicons dashicons-format-image" style="
                                    font-size: 16px;
                                    width: 16px;
                                    height: 16px;
                                    vertical-align: middle;
                                    margin-right: 8px;
                                "></span>
                                <?php echo esc_js(__('Generate Image', 'rds-image-generator')); ?>
                            </button>
                        </div>
                        <div style="
                            position: absolute;
                            top: -30%;
                            right: -30%;
                            width: 160%;
                            height: 160%;
                            background: radial-gradient(circle at 30% 30%, rgba(255,255,255,0.1) 1%, transparent 1%);
                            background-size: 20px 20px;
                            opacity: 0.3;
                            pointer-events: none;
                        "></div>
                    </div>`;

						// Вставляем баннер после заголовка h1 или в начало
						var $firstH1 = $wpbodyContent.find('h1').first();
						if ($firstH1.length) {
							$firstH1.after(bannerHTML);
						} else {
							// Если h1 не найден, вставляем после .wrap
							var $wrap = $wpbodyContent.find('.wrap').first();
							if ($wrap.length) {
								$wrap.prepend(bannerHTML);
							} else {
								$wpbodyContent.prepend(bannerHTML);
							}
						}
					}
				}, 100);
			});
		</script>
	<?php
	}

	/**
	 * Render modal HTML in footer
	 */
	public function render_modal_html()
	{
		// Now modal window will open iframe with the same page
	?>
		<script>
			jQuery(document).ready(function($) {
				// Open modal when button is clicked
				$(document).on('click', '.rds-open-modal', function(e) {
					e.preventDefault();

					var $button = $(this);
					var url = $button.data('url');
					var title = $button.data('title') || '<?php esc_js(__("RDS AI Image Generator", "rds-image-generator")); ?>';
					var width = 900;
					var height = 700;

					// Calculate appropriate size based on viewport
					var viewportWidth = $(window).width();
					var viewportHeight = $(window).height();

					width = Math.min(width, viewportWidth - 40);
					height = Math.min(height, viewportHeight - 100);

					// Add dimensions to URL
					var modalUrl = url + '&width=' + width + '&height=' + height;

					// Show thickbox modal with iframe
					tb_show(title, modalUrl);

					// Wait a bit for modal to initialize, then adjust
					setTimeout(function() {
						adjustModalPosition();
					}, 100);
				});

				/**
				 * Adjust modal position
				 */
				function adjustModalPosition() {
					var $window = $('#TB_window');
					var $iframe = $('#TB_iframeContent');

					if (!$window.length) return;

					// Add custom class
					$window.addClass('rds-generator-modal');

					var viewportWidth = $(window).width();
					var viewportHeight = $(window).height();

					// Calculate dimensions
					var width = Math.min(900, viewportWidth - 40);
					var height = Math.min(700, viewportHeight - 100);

					// Position modal
					$window.css({
						'width': width + 'px',
						'height': height + 'px',
						'top': '50px',
						'left': '50%',
						'marginLeft': -(width / 2) + 'px',
						'maxHeight': '90vh',
						'overflow': 'hidden'
					});

					// Adjust iframe
					if ($iframe.length) {
						$iframe.css({
							'width': '100%',
							'height': '100%',
							'maxHeight': 'calc(100% - 30px)'
						});
					}

					// Handle window resize
					$(window).on('resize.rds-modal', function() {
						adjustModalPosition();
					});

					// Clean up
					$(document).on('tb_unload', function() {
						$(window).off('resize.rds-modal');
					});
				}
			});
		</script>
		<?php
	}

	/**
	 * Get generator URL for iframe
	 */
	private function get_generator_url()
	{
		return add_query_arg(
			array(
				'tab' => 'rds_image_generator',
				'post_id' => isset($_GET['post']) ? (int) $_GET['post'] : 0,
				'_wpnonce' => wp_create_nonce('rds_image_generator'),
				'TB_iframe' => 'true',
				'width' => '900',
				'height' => '700'
			),
			admin_url('media-upload.php')
		);
	}

	/**
	 * Add admin menu - ТОЛЬКО СТРАНИЦА НАСТРОЕК
	 */
	public function add_admin_menu()
	{
		// Check dependencies before adding menu
		if (!rds_image_generator_check_dependencies()) {
			return;
		}

		// Add main menu item
		add_menu_page(
			esc_html__('RDS Image Generator Settings', 'rds-image-generator'), // Page title
			esc_html__('RDS AI Images', 'rds-image-generator'), // Menu title
			'manage_options', // Capability
			'rds-image-generator', // Menu slug
			array($this, 'render_settings_page'), // Callback
			'dashicons-format-image', // Icon
			30 // Position
		);

		// УБИРАЕМ все подменю - только главная страница настроек
	}

	/**
	 * Render settings page - УПРОЩЕННАЯ СТРАНИЦА БЕЗ ВКЛАДОК
	 */
	public function render_settings_page()
	{
		// Check dependencies before rendering
		if (!rds_image_generator_check_dependencies()) {
		?>
			<div class="wrap">
				<h1><?php esc_html_e('RDS Image Generator Settings', 'rds-image-generator'); ?></h1>
				<div class="notice notice-error">
					<p><?php _e('RDS AI Engine is not available. Please install and activate it to use this feature.', 'rds-image-generator'); ?></p>
				</div>
			</div>
		<?php
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e('RDS Image Generator Settings', 'rds-image-generator'); ?></h1>

			<?php
			// Проверяем, есть ли доступные модели в RDS AI Engine
			$has_image_models = false;
			$has_text_models = false;

			if (function_exists('rds_aie_get_models_by_type')) {
				$image_models = rds_aie_get_models_by_type('image');
				$text_models = rds_aie_get_models_by_type('text');

				$has_image_models = !empty($image_models);
				$has_text_models = !empty($text_models);
			}

			if (!$has_image_models || !$has_text_models) {
			?>
				<div class="notice notice-error">
					<p><?php
						if (!$has_image_models && !$has_text_models) {
							_e('No image or text models found in RDS AI Engine. Please configure models in RDS AI Engine settings.', 'rds-image-generator');
						} elseif (!$has_image_models) {
							_e('No image models found in RDS AI Engine. Please configure image models in RDS AI Engine settings.', 'rds-image-generator');
						} else {
							_e('No text models found in RDS AI Engine. Please configure text models in RDS AI Engine settings.', 'rds-image-generator');
						}
						?></p>
					<p><a href="<?php echo admin_url('admin.php?page=rds-ai-engine'); ?>"><?php _e('Go to RDS AI Engine Settings', 'rds-image-generator'); ?></a></p>
				</div>
			<?php
			}
			?>

			<div class="rds-settings-simple">
				<div class="rds-settings-card">
					<h2><?php esc_html_e('Model Configuration', 'rds-image-generator'); ?></h2>

					<form method="post" action="options.php">
						<?php
						settings_fields('rds_image_generator_settings');
						?>

						<table class="form-table">
							<tr>
								<th scope="row">
									<label for="rds_image_model_id"><?php esc_html_e('Image Generation Model', 'rds-image-generator'); ?></label>
								</th>
								<td>
									<select name="rds_image_model_id" id="rds_image_model_id" class="regular-text">
										<?php
										// Get available image models from RDS AI Engine
										if (function_exists('rds_aie_get_models_by_type')) {
											$image_models = rds_aie_get_models_by_type('image');

											if (!empty($image_models)) {
												foreach ($image_models as $model) {
													$selected = selected(get_option('rds_image_model_id'), $model->id, false);
													echo '<option value="' . esc_attr($model->id) . '" ' . $selected . '>' . esc_html($model->name) . '</option>';
												}
											} else {
												echo '<option value="0">' . __('No image models available', 'rds-image-generator') . '</option>';
											}
										} else {
											echo '<option value="0">' . __('RDS AI Engine not available', 'rds-image-generator') . '</option>';
										}
										?>
									</select>
									<p class="description">
										<?php esc_html_e('Select the model to use for image generation.', 'rds-image-generator'); ?>
									</p>
								</td>
							</tr>

							<tr>
								<th scope="row">
									<label for="rds_text_model_id"><?php esc_html_e('Text Generation Model', 'rds-image-generator'); ?></label>
								</th>
								<td>
									<select name="rds_text_model_id" id="rds_text_model_id" class="regular-text">
										<?php
										// Get available text models from RDS AI Engine
										if (function_exists('rds_aie_get_models_by_type')) {
											$text_models = rds_aie_get_models_by_type('text');

											if (!empty($text_models)) {
												foreach ($text_models as $model) {
													$selected = selected(get_option('rds_text_model_id'), $model->id, false);
													echo '<option value="' . esc_attr($model->id) . '" ' . $selected . '>' . esc_html($model->name) . '</option>';
												}
											} else {
												echo '<option value="0">' . __('No text models available', 'rds-image-generator') . '</option>';
											}
										} else {
											echo '<option value="0">' . __('RDS AI Engine not available', 'rds-image-generator') . '</option>';
										}
										?>
									</select>
									<p class="description">
										<?php esc_html_e('Select the model that will be used to improve tooltips and generate title/alt/caption for image.', 'rds-image-generator'); ?>
									</p>
								</td>
							</tr>

							<tr>
								<th scope="row">
									<label for="rds_default_language"><?php esc_html_e('Metadata Language', 'rds-image-generator'); ?></label>
								</th>
								<td>
									<select name="rds_default_language" id="rds_default_language" class="regular-text">
										<option value="English" <?php selected(get_option('rds_default_language'), 'English'); ?>><?php esc_html_e('English', 'rds-image-generator'); ?></option>
										<option value="Russian" <?php selected(get_option('rds_default_language'), 'Russian'); ?>><?php esc_html_e('Russian', 'rds-image-generator'); ?></option>
										<option value="Ukrainian" <?php selected(get_option('rds_default_language'), 'Ukrainian'); ?>><?php esc_html_e('Ukrainian', 'rds-image-generator'); ?></option>
										<option value="German" <?php selected(get_option('rds_default_language'), 'German'); ?>><?php esc_html_e('German', 'rds-image-generator'); ?></option>
										<option value="French" <?php selected(get_option('rds_default_language'), 'French'); ?>><?php esc_html_e('French', 'rds-image-generator'); ?></option>
										<option value="Spanish" <?php selected(get_option('rds_default_language'), 'Spanish'); ?>><?php esc_html_e('Spanish', 'rds-image-generator'); ?></option>
										<option value="Italian" <?php selected(get_option('rds_default_language'), 'Italian'); ?>><?php esc_html_e('Italian', 'rds-image-generator'); ?></option>
										<option value="Chinese" <?php selected(get_option('rds_default_language'), 'Chinese'); ?>><?php esc_html_e('Chinese', 'rds-image-generator'); ?></option>
										<option value="Japanese" <?php selected(get_option('rds_default_language'), 'Japanese'); ?>><?php esc_html_e('Japanese', 'rds-image-generator'); ?></option>
										<option value="Korean" <?php selected(get_option('rds_default_language'), 'Korean'); ?>><?php esc_html_e('Korean', 'rds-image-generator'); ?></option>
									</select>
									<p class="description">
										<?php esc_html_e('Select the language for automatically generated title, alt text, and caption.', 'rds-image-generator'); ?>
									</p>
								</td>
							</tr>

							<tr>
								<th scope="row">
									<label for="rds_default_style"><?php esc_html_e('Default Style', 'rds-image-generator'); ?></label>
								</th>
								<td>
									<select name="rds_default_style" id="rds_default_style" class="regular-text">
										<option value="realistic" <?php selected(get_option('rds_default_style'), 'realistic'); ?>><?php esc_html_e('Realistic', 'rds-image-generator'); ?></option>
										<option value="digital-art" <?php selected(get_option('rds_default_style'), 'digital-art'); ?>><?php esc_html_e('Digital Art', 'rds-image-generator'); ?></option>
										<option value="anime" <?php selected(get_option('rds_default_style'), 'anime'); ?>><?php esc_html_e('Anime', 'rds-image-generator'); ?></option>
										<option value="painting" <?php selected(get_option('rds_default_style'), 'painting'); ?>><?php esc_html_e('Painting', 'rds-image-generator'); ?></option>
										<option value="minimalist" <?php selected(get_option('rds_default_style'), 'minimalist'); ?>><?php esc_html_e('Minimalist', 'rds-image-generator'); ?></option>
										<option value="tech-art" <?php selected(get_option('rds_default_style'), 'tech-art'); ?>><?php esc_html_e('Tech Art', 'rds-image-generator'); ?></option>
										<option value="futuristic" <?php selected(get_option('rds_default_style'), 'futuristic'); ?>><?php esc_html_e('Futuristic', 'rds-image-generator'); ?></option>
										<option value="3d-render" <?php selected(get_option('rds_default_style'), '3d-render'); ?>><?php esc_html_e('3D Render', 'rds-image-generator'); ?></option>
									</select>
								</td>
							</tr>

							<tr>
								<th scope="row">
									<label for="rds_default_size"><?php esc_html_e('Default Size', 'rds-image-generator'); ?></label>
								</th>
								<td>
									<select name="rds_default_size" id="rds_default_size" class="regular-text">
										<option value="1024x1024" <?php selected(get_option('rds_default_size'), '1024x1024'); ?>>1024x1024 px (Square)</option>
										<option value="768x768" <?php selected(get_option('rds_default_size'), '768x768'); ?>>768x768 px (Square)</option>
										<option value="512x512" <?php selected(get_option('rds_default_size'), '512x512'); ?>>512x512 px (Square)</option>

										<option value="768x1024" <?php selected(get_option('rds_default_size'), '768x1024'); ?>>768x1024 px (Portrait 3:4)</option>
										<option value="1024x1365" <?php selected(get_option('rds_default_size'), '1024x1365'); ?>>1024x1365 px (Portrait 3:4)</option>
										<option value="512x683" <?php selected(get_option('rds_default_size'), '512x683'); ?>>512x683 px (Portrait 3:4)</option>

										<option value="1024x768" <?php selected(get_option('rds_default_size'), '1024x768'); ?>>1024x768 px (Landscape 4:3)</option>
										<option value="1365x1024" <?php selected(get_option('rds_default_size'), '1365x1024'); ?>>1365x1024 px (Landscape 4:3)</option>
										<option value="683x512" <?php selected(get_option('rds_default_size'), '683x512'); ?>>683x512 px (Landscape 4:3)</option>

										<option value="1024x576" <?php selected(get_option('rds_default_size'), '1024x576'); ?>>1024x576 px (Landscape 16:9)</option>
										<option value="1280x720" <?php selected(get_option('rds_default_size'), '1280x720'); ?>>1280x720 px (Landscape 16:9)</option>
										<option value="1920x1080" <?php selected(get_option('rds_default_size'), '1920x1080'); ?>>1920x1080 px (Landscape 16:9)</option>

										<option value="576x1024" <?php selected(get_option('rds_default_size'), '576x1024'); ?>>576x1024 px (Portrait 9:16)</option>
										<option value="720x1280" <?php selected(get_option('rds_default_size'), '720x1280'); ?>>720x1280 px (Portrait 9:16)</option>
									</select>
								</td>
							</tr>

							<tr>
								<th scope="row">
									<label for="rds_default_capability"><?php esc_html_e('Minimum Capability', 'rds-image-generator'); ?></label>
								</th>
								<td>
									<select name="rds_default_capability" id="rds_default_capability" class="regular-text">
										<option value="manage_options" <?php selected(get_option('rds_default_capability'), 'manage_options'); ?>><?php esc_html_e('Administrator', 'rds-image-generator'); ?></option>
										<option value="edit_others_posts" <?php selected(get_option('rds_default_capability'), 'edit_others_posts'); ?>><?php esc_html_e('Editor', 'rds-image-generator'); ?></option>
										<option value="publish_posts" <?php selected(get_option('rds_default_capability'), 'publish_posts'); ?>><?php esc_html_e('Author', 'rds-image-generator'); ?></option>
										<option value="edit_posts" <?php selected(get_option('rds_default_capability'), 'edit_posts'); ?>><?php esc_html_e('Contributor', 'rds-image-generator'); ?></option>
										<option value="read" <?php selected(get_option('rds_default_capability'), 'read'); ?>><?php esc_html_e('Subscriber', 'rds-image-generator'); ?></option>
									</select>
									<p class="description">
										<?php esc_html_e('Minimum user capability required to generate images.', 'rds-image-generator'); ?>
									</p>
								</td>
							</tr>
						</table>

						<?php submit_button(esc_html__('Save Settings', 'rds-image-generator')); ?>
					</form>
				</div>

				<div class="rds-settings-card">
					<h2><?php esc_html_e('How to Use', 'rds-image-generator'); ?></h2>

					<div class="rds-usage-steps">
						<div class="rds-step">
							<div class="rds-step-icon">
								<span class="dashicons dashicons-admin-media"></span>
							</div>
							<div class="rds-step-content">
								<h3><?php esc_html_e('From Media Library', 'rds-image-generator'); ?></h3>
								<p><?php esc_html_e('Go to Media → Library and click the "Generate AI Image" button.', 'rds-image-generator'); ?></p>
							</div>
						</div>

						<div class="rds-step">
							<div class="rds-step-icon">
								<span class="dashicons dashicons-edit"></span>
							</div>
							<div class="rds-step-content">
								<h3><?php esc_html_e('From Post Editor', 'rds-image-generator'); ?></h3>
								<p><?php esc_html_e('While editing a post/page, click "Add Media" and select the "RDS Image Generator" tab.', 'rds-image-generator'); ?></p>
							</div>
						</div>

						<div class="rds-step">
							<div class="rds-step-icon">
								<span class="dashicons dashicons-format-image"></span>
							</div>
							<div class="rds-step-content">
								<h3><?php esc_html_e('Generate Images', 'rds-image-generator'); ?></h3>
								<p><?php esc_html_e('Describe your image, choose style and size, then click Generate.', 'rds-image-generator'); ?></p>
							</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	<?php
	}

	/**
	 * Render tab iframe content (для редактора постов)
	 */
	public function render_tab_iframe_content()
	{
		// Check dependencies before rendering
		if (!rds_image_generator_check_dependencies()) {
			echo '<div class="error"><p>' . __('RDS AI Engine is not available. Please install and activate it to use this feature.', 'rds-image-generator') . '</p></div>';
			return;
		}

		$core = RDS_Image_Generator_Core::get_instance();
		$core->include_template('generator-form.php', array(
			'modal' => true
		));

		// Add JavaScript for form functionality
	?>
		<script>
			// Safe initialization
			(function() {
				// Define ajaxurl if not exists
				if (typeof ajaxurl === 'undefined') {
					window.ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
				}

				// Wait for DOM
				document.addEventListener('DOMContentLoaded', function() {
					console.log('RDS AI Image Generator loaded');

					// Add loaded class
					var tab = document.querySelector('.rds-image-generator-tab');
					if (tab) {
						tab.classList.add('rds-loaded');
					}

					// Initialize form functionality
					initRDSGeneratorForm();
				});

				/**
				 * Initialize generator form functionality
				 */
				function initRDSGeneratorForm() {
					// Generate button click
					var generateBtn = document.getElementById('rds-generate-btn');
					var promptInput = document.getElementById('rds-prompt');
					var loadingDiv = document.getElementById('rds-loading');
					var resultsDiv = document.getElementById('rds-results');

					if (generateBtn && promptInput) {
						generateBtn.addEventListener('click', function(e) {
							e.preventDefault();

							var prompt = promptInput.value.trim();

							if (!prompt) {
								alert('<?php esc_html_e('Please enter an image description', 'rds-image-generator'); ?>');
								return;
							}

							// Show loading
							generateBtn.disabled = true;
							generateBtn.textContent = '<?php esc_html_e('Generating...', 'rds-image-generator'); ?>';
							if (loadingDiv) loadingDiv.style.display = 'block';
							if (resultsDiv) resultsDiv.style.display = 'none';

							// Prepare form data
							var formData = new FormData();
							formData.append('action', 'rds_generate_image');
							formData.append('nonce', '<?php echo wp_create_nonce('rds_generate_image'); ?>');
							formData.append('prompt', prompt);
							formData.append('model_id', document.getElementById('rds-image-model').value);
							formData.append('style', document.getElementById('rds-style').value);
							formData.append('size', document.getElementById('rds-size').value);

							// Debug logging
							console.log('Sending AJAX request with data:');
							console.log('Action:', 'rds_generate_image');
							console.log('Nonce:', '<?php echo wp_create_nonce('rds_generate_image'); ?>');
							console.log('Prompt:', prompt);
							console.log('Model ID:', document.getElementById('rds-image-model').value);
							console.log('Style:', document.getElementById('rds-style').value);
							console.log('Size:', document.getElementById('rds-size').value);

							// AJAX request
							var xhr = new XMLHttpRequest();
							xhr.open('POST', '<?php echo admin_url('admin-ajax.php'); ?>');
							xhr.onload = function() {
								console.log('Response received:', xhr.status, xhr.responseText);

								generateBtn.disabled = false;
								generateBtn.textContent = '<?php esc_html_e('Generate Image', 'rds-image-generator'); ?>';
								if (loadingDiv) loadingDiv.style.display = 'none';

								if (xhr.status === 200) {
									var response = JSON.parse(xhr.responseText);
									if (response.success) {
										// Display results
										var resultsGrid = document.getElementById('rds-results-grid');
										if (resultsGrid) {
											resultsGrid.innerHTML = response.data.html;
										}
										if (resultsDiv) {
											resultsDiv.style.display = 'block';
											resultsDiv.scrollIntoView({
												behavior: 'smooth',
												block: 'start'
											});
										}
									} else {
										console.error('Error response:', response.data);
										alert('Error: ' + response.data);
									}
								} else {
									console.error('Server error:', xhr.status, xhr.statusText);
									alert('<?php esc_html_e('Server error. Please try again.', 'rds-image-generator'); ?>' + ' (' + xhr.status + ')');
								}
							};
							xhr.onerror = function() {
								generateBtn.disabled = false;
								generateBtn.textContent = '<?php esc_html_e('Generate Image', 'rds-image-generator'); ?>';
								if (loadingDiv) loadingDiv.style.display = 'none';
								console.error('Network error occurred');
								alert('<?php esc_html_e('Network error. Please try again.', 'rds-image-generator'); ?>');
							};
							xhr.send(formData);
						});
					}


					// Ctrl+Enter in textarea
					if (promptInput) {
						promptInput.addEventListener('keydown', function(e) {
							if (e.ctrlKey && e.key === 'Enter') {
								e.preventDefault();
								if (generateBtn) generateBtn.click();
							}
						});
					}

					// Focus on textarea
					setTimeout(function() {
						if (promptInput) promptInput.focus();
					}, 100);
				}
			})();
		</script>
	<?php
	}

	/**
	 * AJAX handler for image generation
	 */
	public function ajax_generate_image()
	{
		// Log incoming request
		error_log('RDS Image Generator: ajax_generate_image called');
		error_log('POST data: ' . print_r($_POST, true));

		// Verify nonce
		if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'rds_generate_image')) {
			error_log('RDS Image Generator: Security check failed');
			wp_send_json_error('Security check failed');
		}

		// Check dependencies before processing
		if (!rds_image_generator_check_dependencies()) {
			error_log('RDS Image Generator: Dependencies check failed');
			wp_send_json_error(__('RDS AI Engine is not available. Please install and activate it to use this feature.', 'rds-image-generator'));
		}

		// Check user permissions
		$capability = get_option('rds_default_capability', 'publish_posts'); // author and above can generate images
		if (!current_user_can($capability)) {
			error_log('RDS Image Generator: User permissions check failed');
			wp_send_json_error(__('You do not have permission to generate images.', 'rds-image-generator'));
		}

		// Get parameters safely
		$prompt = isset($_POST['prompt']) ? sanitize_text_field($_POST['prompt']) : '';
		$model_id = isset($_POST['model_id']) ? intval($_POST['model_id']) : 0;
		$style = isset($_POST['style']) ? sanitize_text_field($_POST['style']) : '';
		$size = isset($_POST['size']) ? sanitize_text_field($_POST['size']) : '';

		error_log("RDS Image Generator: Received params - prompt: $prompt, model_id: $model_id, style: $style, size: $size");

		// Validate required parameters
		if (empty($prompt)) {
			error_log('RDS Image Generator: Prompt is required');
			wp_send_json_error(__('Prompt is required.', 'rds-image-generator'));
		}

		// Attempt to generate image using RDS AI Engine
		try {
			// If model_id is not provided, use the one from settings
			if (!$model_id || $model_id == 0) {
				$model_id = get_option('rds_image_model_id', 0);
				error_log("RDS Image Generator: Using default model_id from settings: $model_id");
			}

			if (!$model_id || $model_id == 0) {
				error_log('RDS Image Generator: No image model selected');
				throw new Exception(__('No image model selected. Please configure your settings.', 'rds-image-generator'));
			}

			// Parse size into width and height
			$size_parts = explode('x', $size);
			$width = isset($size_parts[0]) ? intval($size_parts[0]) : 1024;
			$height = isset($size_parts[1]) ? intval($size_parts[1]) : 1024;

			// Prepare full prompt with style
			$full_prompt = $prompt;
			if (!empty($style) && $style !== 'none') {
				$style_prompts = array(
					'realistic' => 'realistic, photorealistic, highly detailed, natural lighting, ',
					'digital-art' => 'digital art, vibrant colors, crisp lines, modern digital illustration, ',
					'anime' => 'anime style, japanese animation, manga aesthetic, cel-shaded, ',
					'painting' => 'oil painting, artistic, textured brushstrokes, canvas texture, ',
					'3d-render' => '3D render, high quality, octane render, cinematic lighting, ',
					'minimalist' => 'minimalist, simple, clean design, minimal details, negative space, ',
					'tech-art' => 'tech art, cyberpunk aesthetic, neon lights, technological, futuristic interface, ',
					'futuristic' => 'futuristic, sci-fi, advanced technology, cybernetic, utopian, '
				);

				if (isset($style_prompts[$style])) {
					$full_prompt = $style_prompts[$style] . $full_prompt;
				}
			}

			error_log("RDS Image Generator: Calling rds_aie_generate with prompt: $full_prompt, model_id: $model_id, width: $width, height: $height");

			$session_id = 'rds_image_gen_' . get_current_user_id() . '_' . time();
			$plugin_id = 'rds_image_generator';

			// Call RDS AI Engine to generate image
			$images = rds_aie_generate($full_prompt, array(
				'type' => 'image',
				'model_id' => $model_id,
				'override_params' => [
					'width' => $width,
					'height' => $height,
				],
				'session_id' => $session_id,
				'plugin_id' => $plugin_id
			));

			// error_log('RDS Image Generator: Raw response from rds_aie_generate: ' . print_r($images, true));

			if (empty($images)) {
				throw new Exception(__('No images were generated by the AI service.', 'rds-image-generator'));
			}

			// Handle different response formats
			$processed_images = array();

			if (is_array($images)) {
				foreach ($images as $key => $image) {
					// OpenRouter format: возвращает data URL напрямую как строку
					if (is_string($image) && strpos($image, 'data:image') === 0) {
						$processed_images[] = $image;
					}
					// If it's an array with 'b64_json' key
					elseif (is_array($image) && isset($image['b64_json'])) {
						$processed_images[] = 'data:image/png;base64,' . $image['b64_json'];
					}
					// If it's an array with 'url' key
					elseif (is_array($image) && isset($image['url'])) {
						$processed_images[] = $image['url'];
					}
					// If it's a string
					elseif (is_string($image)) {
						if (strpos($image, 'data:image') === 0) {
							$processed_images[] = $image;
						} elseif (preg_match('/^[a-zA-Z0-9\/\r\n+]*={0,2}$/', $image)) {
							$processed_images[] = 'data:image/png;base64,' . $image;
						} else {
							$processed_images[] = $image;
						}
					}
				}
			} elseif (is_string($images) && strpos($images, 'data:image') === 0) {
				$processed_images[] = $images;
			}

			// error_log('RDS Image Generator: Processed images: ' . print_r($processed_images, true));

			if (empty($processed_images)) {
				throw new Exception(__('Could not process the generated images.', 'rds-image-generator'));
			}

			// Get the generation ID from the database
			global $wpdb;
			$generation_id = 0;

			// Ищем напрямую в БД
			$table_name = $wpdb->prefix . 'rds_aie_generations';

			// Проверяем существует ли таблица
			$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") === $table_name;

			if ($table_exists) {
				$generation = $wpdb->get_row($wpdb->prepare(
					"SELECT id FROM {$table_name} 
						WHERE session_id = %s 
						AND plugin_id = %s 
						AND user_id = %d 
						AND type = 'image'
						ORDER BY id DESC 
						LIMIT 1",
					$session_id,
					$plugin_id,
					get_current_user_id()
				));

				if ($generation && isset($generation->id)) {
					$generation_id = $generation->id;
					error_log('RDS Image Generator: Found generation ID from DB: ' . $generation_id);
				} else {
					error_log('RDS Image Generator: No generation record found in DB');
				}
			} else {
				error_log('RDS Image Generator: Table ' . $table_name . ' does not exist');
			}

			// Build HTML response with generation ID instead of base64
			$html = '<div class="rds-generated-result">';
			$html .= '<div class="rds-generated-images">';

			foreach ($processed_images as $idx => $image_url) {
				// Create a thumbnail version for preview (still need base64 for preview)
				// But for saving we'll use generation ID
				$html .= '<div class="rds-generated-image-item">';
				$html .= '<img src="' . esc_attr($image_url) . '" alt="' . esc_attr__('Generated Image', 'rds-image-generator') . '" class="rds-generated-preview" />';
				$html .= '<div class="rds-image-actions">';
				$html .= '<div style="margin: 10px 0;">';
				$html .= '<input type="checkbox" id="rds-generate-extra-fields" />';
				$html .= '<label for="rds-generate-extra-fields">' . __('Generate Title, Alt, Caption', 'rds-image-generator') . '</label>';
				$html .= '</div>';
				$html .= '<button type="button" class="button button-primary rds-save-image" ';
				$html .= 'data-generation-id="' . esc_attr($generation_id) . '" ';
				$html .= 'data-prompt="' . esc_attr($prompt) . '" ';
				$html .= 'data-model-id="' . esc_attr($model_id) . '" ';
				$html .= 'data-width="' . esc_attr($width) . '" ';
				$html .= 'data-height="' . esc_attr($height) . '" ';
				$html .= 'data-style="' . esc_attr($style) . '">';
				$html .= esc_html__('Save to Media Library', 'rds-image-generator');
				$html .= '</button>';
				$html .= '</div>';
				$html .= '</div>';
			}

			$html .= '</div>';
			$html .= '</div>';

			wp_send_json_success(array(
				'html' => $html,
				'prompt' => $prompt,
				'style' => $style,
				'size' => $size,
				'model_id' => $model_id,
				'generation_id' => $generation_id,
				'images' => $processed_images
			));
		} catch (Exception $e) {
			$error_message = 'RDS Image Generator Error: ' . $e->getMessage();
			$error_message .= ' Trace: ' . $e->getTraceAsString();
			error_log($error_message);
			// Return error message
			wp_send_json_error($e->getMessage());
		}
	}


	/**
	 * AJAX handler for saving image to media library
	 */
	public function ajax_save_to_media_library()
	{
		// Log all received data for debugging
		error_log('RDS Image Generator: ajax_save_to_media_library called');
		error_log('POST data: ' . print_r($_POST, true));

		// Verify nonce
		if (!wp_verify_nonce($_POST['nonce'], 'rds_generate_image')) {
			error_log('RDS Image Generator: Nonce verification failed');
			wp_send_json_error(__('Security check failed', 'rds-image-generator'));
		}

		// Check dependencies
		if (!rds_image_generator_check_dependencies()) {
			error_log('RDS Image Generator: Dependencies check failed');
			wp_send_json_error(__('RDS AI Engine is not available. Please install and activate it to use this feature.', 'rds-image-generator'));
		}

		// Check user permissions
		$capability = get_option('rds_default_capability', 'publish_posts');
		if (!current_user_can($capability)) {
			error_log('RDS Image Generator: User permissions check failed');
			wp_send_json_error(__('You do not have permission to save images.', 'rds-image-generator'));
		}

		// Get parameters
		$generation_id = isset($_POST['generation_id']) ? intval($_POST['generation_id']) : 0;
		$prompt = isset($_POST['prompt']) ? sanitize_textarea_field($_POST['prompt']) : '';
		$model_id = isset($_POST['model_id']) ? intval($_POST['model_id']) : 0;
		$width = isset($_POST['width']) ? intval($_POST['width']) : 0;
		$height = isset($_POST['height']) ? intval($_POST['height']) : 0;
		$style = isset($_POST['style']) ? sanitize_text_field($_POST['style']) : '';
		$generate_extra = isset($_POST['generate_extra']) ? (bool)$_POST['generate_extra'] : false;

		error_log("RDS Image Generator: Save params - generation_id: $generation_id, prompt: $prompt, model_id: $model_id, width: $width, height: $height, style: $style, generate_extra: " . ($generate_extra ? 'yes' : 'no'));

		if (empty($generation_id)) {
			error_log('RDS Image Generator: Generation ID is required');
			wp_send_json_error(__('Generation ID is required', 'rds-image-generator'));
		}

		if (empty($prompt)) {
			error_log('RDS Image Generator: Prompt is required');
			wp_send_json_error(__('Prompt is required', 'rds-image-generator'));
		}

		// Get the image data from database
		global $wpdb;
		$table_name = $wpdb->prefix . 'rds_aie_generations';

		// Проверяем существует ли таблица
		$table_exists = $wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") === $table_name;

		if (!$table_exists) {
			error_log('RDS Image Generator: Table ' . $table_name . ' does not exist');
			wp_send_json_error(__('Database table not found. Please check RDS AI Engine installation.', 'rds-image-generator'));
		}

		$generation = $wpdb->get_row($wpdb->prepare(
			"SELECT * FROM {$table_name} 
         WHERE id = %d 
         AND plugin_id = 'rds_image_generator' 
         AND user_id = %d 
         AND type = 'image'",
			$generation_id,
			get_current_user_id()
		));

		if (!$generation) {
			error_log('RDS Image Generator: Generation record not found for ID: ' . $generation_id);
			wp_send_json_error(__('Image data not found in database. It may have been cleaned up. Please regenerate the image.', 'rds-image-generator'));
		}

		error_log('RDS Image Generator: Found generation record with ID: ' . $generation->id);

		// Extract seed from parameters
		$seed = null;
		if (!empty($generation->parameters)) {
			$parameters = json_decode($generation->parameters, true);
			if (json_last_error() === JSON_ERROR_NONE && isset($parameters['seed'])) {
				$seed = $parameters['seed'];
				error_log('RDS Image Generator: Found seed: ' . $seed);
			}
		}

		// Get model name from ID
		$model_name = '';
		if (function_exists('rds_aie_get_models_by_type')) {
			$models = rds_aie_get_models_by_type('image');
			foreach ($models as $model) {
				if ($model->id == $model_id) {
					$model_name = $model->name;
					break;
				}
			}
		}

		// If model name not found, use ID as string
		if (empty($model_name)) {
			$model_name = 'Model ID: ' . $model_id;
		}

		// Extract the image data from response_data
		$image_data = null;

		if (!empty($generation->response_data)) {
			error_log('RDS Image Generator: Raw response_data: ' . substr($generation->response_data, 0, 200));

			// Пробуем распарсить JSON
			$response_data = json_decode($generation->response_data, true);

			if (json_last_error() === JSON_ERROR_NONE) {
				// Успешно распарсили JSON
				if (is_array($response_data)) {
					// Берем первый элемент массива
					$image_data = reset($response_data);
					error_log('RDS Image Generator: Image data from JSON array, length: ' . strlen($image_data));
				} elseif (is_string($response_data)) {
					$image_data = $response_data;
					error_log('RDS Image Generator: Image data from JSON string, length: ' . strlen($image_data));
				}
			} else {
				error_log('RDS Image Generator: JSON decode failed: ' . json_last_error_msg());

				// Если не JSON, пробуем maybe_unserialize (для обратной совместимости)
				$response_data = maybe_unserialize($generation->response_data);

				if (is_array($response_data)) {
					$image_data = reset($response_data);
					error_log('RDS Image Generator: Image data from serialized array, length: ' . strlen($image_data));
				} elseif (is_string($response_data)) {
					$image_data = $response_data;
					error_log('RDS Image Generator: Image data from serialized string, length: ' . strlen($image_data));
				} else {
					// Если ничего не помогло, используем как есть
					$image_data = $generation->response_data;
					error_log('RDS Image Generator: Using raw response_data, length: ' . strlen($image_data));
				}
			}

			// Очищаем данные от экранированных слешей
			if ($image_data) {
				$image_data = stripslashes($image_data);
				error_log('RDS Image Generator: After stripslashes, length: ' . strlen($image_data));
			}
		}

		if (empty($image_data)) {
			error_log('RDS Image Generator: No image data in generation record');
			wp_send_json_error(__('No image data found in database.', 'rds-image-generator'));
		}

		// Проверяем, что это похоже на изображение
		if (strpos($image_data, 'data:image') !== 0) {
			// Если это не data URL, возможно это просто base64
			if (preg_match('/^[a-zA-Z0-9\/\r\n+]*={0,2}$/', $image_data)) {
				// Это чистый base64, добавляем префикс
				$image_data = 'data:image/jpeg;base64,' . $image_data;
				error_log('RDS Image Generator: Added data URL prefix');
			}
		}

		error_log('RDS Image Generator: Final image data preview: ' . substr($image_data, 0, 200));

		// Generate title, alt, caption if requested
		$generated_data = array(
			'title' => '',
			'alt' => '',
			'caption' => ''
		);

		if ($generate_extra) {
			error_log('RDS Image Generator: Generating title, alt, caption for prompt: ' . $prompt);

			$text_model_id = get_option('rds_text_model_id', 0);
			$language = get_option('rds_default_language', 'English'); // Получаем выбранный язык

			if (!$text_model_id) {
				error_log('RDS Image Generator: No text model selected for prompt enhancement');
				// Продолжаем без генерации, просто предупреждаем
			} else {
				// Формируем системный промпт для генерации метаданных
				$system_prompt = "You are an AI assistant that generates metadata for images based on the image description. 
            Based on the given image description, generate:
            1. A concise title (max 75 characters)
            2. Alt text (max 125 characters) - describe the image content for accessibility
            3. A caption (max 150 characters) - a short description that could accompany the image
            
            Format your response as JSON with keys: title, alt, caption.
            Make sure the response is valid JSON and nothing else.
			No markup or additional text. Just valid JSON.
			Response language: " . $language . ".";

				$user_prompt = "Image description: " . $prompt . "\n\nStyle: " . $style . "\nDimensions: " . $width . "x" . $height;

				try {
					// Вызываем текстовую модель через RDS AI Engine
					$text_response = rds_aie_generate($system_prompt . "\n\n" . $user_prompt, array(
						'type' => 'text',
						'model_id' => $text_model_id,
						'session_id' => 'rds_image_meta_' . get_current_user_id() . '_' . time(),
						'plugin_id' => 'rds_image_generator'
					));

					error_log('RDS Image Generator: Text model response: ' . print_r($text_response, true));

					// Парсим JSON ответ
					if (is_string($text_response)) {
						// Пробуем найти JSON в строке
						preg_match('/\{.*\}/s', $text_response, $matches);
						if (!empty($matches)) {
							$json_data = json_decode($matches[0], true);
							if (json_last_error() === JSON_ERROR_NONE) {
								$generated_data['title'] = isset($json_data['title']) ? sanitize_text_field($json_data['title']) : '';
								$generated_data['alt'] = isset($json_data['alt']) ? sanitize_text_field($json_data['alt']) : '';
								$generated_data['caption'] = isset($json_data['caption']) ? sanitize_text_field($json_data['caption']) : '';

								error_log('RDS Image Generator: Generated metadata: ' . print_r($generated_data, true));
							}
						}
					} elseif (is_array($text_response)) {
						// Если ответ уже массив
						$generated_data['title'] = isset($text_response['title']) ? sanitize_text_field($text_response['title']) : '';
						$generated_data['alt'] = isset($text_response['alt']) ? sanitize_text_field($text_response['alt']) : '';
						$generated_data['caption'] = isset($text_response['caption']) ? sanitize_text_field($text_response['caption']) : '';
					}
				} catch (Exception $e) {
					error_log('RDS Image Generator: Text generation failed: ' . $e->getMessage());
					// Продолжаем без сгенерированных данных
				}
			}
		}

		// Save image to media library with enhanced metadata
		$image_id = $this->save_image_to_media_library($image_data, $prompt, array(
			'model_id' => $model_id,
			'model_name' => $model_name,
			'width' => $width,
			'height' => $height,
			'style' => $style,
			'seed' => $seed,
			'generated_title' => $generated_data['title'],
			'generated_alt' => $generated_data['alt'],
			'generated_caption' => $generated_data['caption']
		));

		if (is_wp_error($image_id)) {
			error_log('RDS Image Generator: Save failed: ' . $image_id->get_error_message());
			wp_send_json_error($image_id->get_error_message());
		}

		// Get the attachment URL
		$attachment_url = wp_get_attachment_url($image_id);

		error_log("RDS Image Generator: Image saved successfully with ID: $image_id");

		// Return success with attachment info
		wp_send_json_success(array(
			'message' => __('Image saved to media library successfully!', 'rds-image-generator'),
			'image_id' => $image_id,
			'attachment_url' => $attachment_url,
			'edit_link' => get_edit_post_link($image_id),
			'generated' => $generated_data
		));
	}
	/**
	 * Save image from URL to WordPress media library
	 */
	private function save_image_to_media_library($image_data, $prompt, $metadata = array())
	{
		// Include media handling functions
		if (!function_exists('media_handle_sideload')) {
			require_once ABSPATH . 'wp-admin/includes/image.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/media.php';
		}

		// Check if it's a base64 image
		if (strpos($image_data, 'base64') !== false || preg_match('/^data:image\//', $image_data)) {
			return $this->save_base64_image_to_media_library($image_data, $prompt, $metadata);
		}

		// If it's a URL, download it
		$temp_file = download_url($image_data);
		if (is_wp_error($temp_file)) {
			error_log('RDS Image Generator: download_url failed: ' . $temp_file->get_error_message());
			return $temp_file;
		}

		// Move temp file to unique filename
		$file_array = array();
		$file_array['name'] = 'ai-generated-' . date('Y-m-d-H-i-s') . '.png';
		$file_array['tmp_name'] = $temp_file;

		// Validate file type
		$filetype = wp_check_filetype_and_ext($temp_file, $file_array['name']);
		if (!$filetype['ext']) {
			$file_array['name'] = 'ai-generated-' . date('Y-m-d-H-i-s') . '.png';
		}

		// Do the validation and storage stuff
		$id = media_handle_sideload($file_array, 0);

		// If error storing permanently, unlink
		if (is_wp_error($id)) {
			@unlink($file_array['tmp_name']);
			error_log('RDS Image Generator: media_handle_sideload failed: ' . $id->get_error_message());
			return $id;
		}

		// Prepare metadata for JSON storage
		$generation_data = array(
			'ai_generated' => true,
			'prompt' => $prompt,
			'generated_at' => current_time('mysql'),
			'width' => isset($metadata['width']) ? $metadata['width'] : '',
			'height' => isset($metadata['height']) ? $metadata['height'] : '',
			'style' => isset($metadata['style']) ? $metadata['style'] : '',
			'model_id' => isset($metadata['model_id']) ? $metadata['model_id'] : '',
			'model_name' => isset($metadata['model_name']) ? $metadata['model_name'] : '',
			'seed' => isset($metadata['seed']) ? $metadata['seed'] : ''
		);

		// Prepare readable description
		$readable_description = sprintf(
			"AI Generated Image\nPrompt: %s\nStyle: %s\nDimensions: %s\nModel: %s\nSeed: %s\nGenerated: %s",
			$prompt,
			isset($metadata['style']) ? $metadata['style'] : 'default',
			(isset($metadata['width']) && isset($metadata['height'])) ? $metadata['width'] . 'x' . $metadata['height'] : 'unknown',
			isset($metadata['model_name']) ? $metadata['model_name'] : 'unknown',
			isset($metadata['seed']) ? $metadata['seed'] : 'N/A',
			current_time('mysql')
		);

		error_log('RDS Image Generator: Generated metadata from save_image_to_media_library: ' . print_r($metadata, true));

		// Determine title and caption
		$title = isset($metadata['generated_title']) && !empty($metadata['generated_title'])
			? $metadata['generated_title']
			: substr($prompt, 0, 75) . (strlen($prompt) > 75 ? '...' : '');

		$caption = isset($metadata['generated_caption']) ? $metadata['generated_caption'] : '';
		$alt = isset($metadata['generated_alt']) ? $metadata['generated_alt'] : $prompt;


		// Update attachment
		$update_result = wp_update_post(array(
			'ID' => $id,
			'post_content' => $readable_description,
			'post_excerpt' => $caption,
			'post_title' => $title
		), true);

		if (is_wp_error($update_result)) {
			error_log('RDS Image Generator: wp_update_post failed: ' . $update_result->get_error_message());
		}

		// Save alt text
		update_post_meta($id, '_wp_attachment_image_alt', $alt);

		// Save metadata
		update_post_meta($id, '_rds_ai_generation_data', $generation_data);
		update_post_meta($id, '_rds_ai_prompt', $prompt);
		update_post_meta($id, '_rds_ai_generated', true);
		update_post_meta($id, '_rds_ai_model_id', $metadata['model_id']);
		update_post_meta($id, '_rds_ai_model_name', $metadata['model_name']);
		update_post_meta($id, '_rds_ai_style', $metadata['style']);
		update_post_meta($id, '_rds_ai_dimensions', $metadata['width'] . 'x' . $metadata['height']);
		update_post_meta($id, '_rds_ai_seed', $metadata['seed']);

		// Save generated metadata separately
		if (!empty($metadata['generated_title'])) {
			update_post_meta($id, '_rds_ai_generated_title', $metadata['generated_title']);
		}
		if (!empty($metadata['generated_alt'])) {
			update_post_meta($id, '_rds_ai_generated_alt', $metadata['generated_alt']);
		}
		if (!empty($metadata['generated_caption'])) {
			update_post_meta($id, '_rds_ai_generated_caption', $metadata['generated_caption']);
		}

		error_log("RDS Image Generator: Image saved with ID: $id with title: $title");
		return $id;
	}

	/**
	 * Save base64 image to media library
	 */
	private function save_base64_image_to_media_library($base64_data, $prompt, $metadata = array())
	{
		error_log('RDS Image Generator: save_base64_image_to_media_library called');
		error_log('RDS Image Generator: Base64 data length: ' . strlen($base64_data));
		error_log('RDS Image Generator: Metadata received: ' . print_r($metadata, true));
		error_log('RDS Image Generator: Base64 data preview: ' . substr($base64_data, 0, 200));

		// Если данные приходят в виде JSON массива, извлекаем
		if (is_array($base64_data)) {
			$base64_data = reset($base64_data);
			error_log('RDS Image Generator: Extracted from array, new length: ' . strlen($base64_data));
		}

		// Убираем экранирование слешей
		$base64_data = stripslashes($base64_data);

		// Если это data URL, извлекаем base64 часть
		if (strpos($base64_data, 'data:image') === 0) {
			// Извлекаем base64 часть
			$base64_data = preg_replace('/^data:image\/[^;]+;base64,/', '', $base64_data);
			error_log('RDS Image Generator: Extracted base64 from data URL, new length: ' . strlen($base64_data));
		}

		// Очищаем от возможных кавычек в начале и конце
		$base64_data = trim($base64_data, '"\'');

		// Убираем все пробельные символы
		$base64_data = preg_replace('/\s+/', '', $base64_data);

		// Декодируем
		$image_data = base64_decode($base64_data, true);

		if (!$image_data) {
			error_log('RDS Image Generator: Failed to decode base64 data');
			error_log('RDS Image Generator: First 100 chars of cleaned data: ' . substr($base64_data, 0, 100));
			return new WP_Error('invalid_base64', __('Invalid base64 image data', 'rds-image-generator'));
		}

		// Verify it's a valid image using getimagesize from string
		$image_info = @getimagesizefromstring($image_data);
		if ($image_info === false) {
			error_log('RDS Image Generator: Invalid image data - not a valid image');
			// Try to continue anyway - maybe it's still valid
		} else {
			$mime_type = $image_info['mime'];
			error_log('RDS Image Generator: Image MIME type from getimagesize: ' . $mime_type);
		}

		// Determine file extension based on image content or default to png
		$extension = 'png';
		if (function_exists('finfo_open')) {
			$finfo = finfo_open(FILEINFO_MIME_TYPE);
			if ($finfo) {
				$mime_type = finfo_buffer($finfo, $image_data);
				error_log('RDS Image Generator: Image MIME type from finfo: ' . $mime_type);

				if ($mime_type === 'image/jpeg' || $mime_type === 'image/jpg') {
					$extension = 'jpg';
				} elseif ($mime_type === 'image/gif') {
					$extension = 'gif';
				} elseif ($mime_type === 'image/webp') {
					$extension = 'webp';
				} elseif ($mime_type === 'image/png') {
					$extension = 'png';
				}

				// Close finfo if it's a resource (for older PHP versions)
				if (is_resource($finfo)) {
					finfo_close($finfo);
				}
			}
		}

		// Create temporary file
		$temp_file = wp_tempnam('ai-image-');
		if (!$temp_file) {
			error_log('RDS Image Generator: Failed to create temp file');
			return new WP_Error('temp_file', __('Failed to create temporary file', 'rds-image-generator'));
		}

		$result = file_put_contents($temp_file, $image_data);
		if ($result === false) {
			error_log('RDS Image Generator: Failed to write to temp file');
			@unlink($temp_file);
			return new WP_Error('write_error', __('Failed to write image data', 'rds-image-generator'));
		}

		// Prepare file array
		$file_array = array(
			'name' => 'ai-generated-' . date('Y-m-d-H-i-s') . '.' . $extension,
			'tmp_name' => $temp_file
		);

		error_log('RDS Image Generator: Temp file: ' . $temp_file);
		error_log('RDS Image Generator: Target filename: ' . $file_array['name']);

		// Include required files
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';

		// Handle sideload
		$id = media_handle_sideload($file_array, 0);

		// Clean up temp file
		@unlink($temp_file);

		if (is_wp_error($id)) {
			error_log('RDS Image Generator: media_handle_sideload failed: ' . $id->get_error_message());
			return $id;
		}

		error_log('RDS Image Generator: Image saved with ID: ' . $id);

		// Prepare metadata for JSON storage
		$generation_data = array(
			'ai_generated' => true,
			'prompt' => $prompt,
			'generated_at' => current_time('mysql'),
			'width' => isset($metadata['width']) ? $metadata['width'] : '',
			'height' => isset($metadata['height']) ? $metadata['height'] : '',
			'style' => isset($metadata['style']) ? $metadata['style'] : '',
			'model_id' => isset($metadata['model_id']) ? $metadata['model_id'] : '',
			'model_name' => isset($metadata['model_name']) ? $metadata['model_name'] : '',
			'seed' => isset($metadata['seed']) ? $metadata['seed'] : ''
		);

		// Prepare readable description
		$readable_description = sprintf(
			"AI Generated Image\nPrompt: %s\nStyle: %s\nDimensions: %s\nModel: %s\nSeed: %s\nGenerated: %s",
			$prompt,
			isset($metadata['style']) ? $metadata['style'] : 'default',
			(isset($metadata['width']) && isset($metadata['height'])) ? $metadata['width'] . 'x' . $metadata['height'] : 'unknown',
			isset($metadata['model_name']) ? $metadata['model_name'] : 'unknown',
			isset($metadata['seed']) ? $metadata['seed'] : 'N/A',
			current_time('mysql')
		);

		// Determine title and caption
		error_log('RDS Image Generator: metadata[generated_title] = ' . (isset($metadata['generated_title']) ? $metadata['generated_title'] : 'NOT SET'));
		error_log('RDS Image Generator: metadata[generated_caption] = ' . (isset($metadata['generated_caption']) ? $metadata['generated_caption'] : 'NOT SET'));
		error_log('RDS Image Generator: metadata[generated_alt] = ' . (isset($metadata['generated_alt']) ? $metadata['generated_alt'] : 'NOT SET'));

		$title = isset($metadata['generated_title']) && !empty($metadata['generated_title'])
			? $metadata['generated_title']
			: substr($prompt, 0, 75) . (strlen($prompt) > 75 ? '...' : '');

		$caption = isset($metadata['generated_caption']) ? $metadata['generated_caption'] : '';
		$alt = isset($metadata['generated_alt']) ? $metadata['generated_alt'] : $prompt;

		error_log('RDS Image Generator: Using title: ' . $title);
		error_log('RDS Image Generator: Using caption: ' . $caption);
		error_log('RDS Image Generator: Using alt: ' . $alt);

		// Update attachment
		$update_result = wp_update_post(array(
			'ID' => $id,
			'post_content' => $readable_description,
			'post_excerpt' => $caption,
			'post_title' => $title
		), true);

		if (is_wp_error($update_result)) {
			error_log('RDS Image Generator: wp_update_post failed: ' . $update_result->get_error_message());
		} else {
			error_log('RDS Image Generator: wp_update_post successful, post_excerpt set to: ' . $caption);
			error_log('RDS Image Generator: wp_update_post successful, post_title set to: ' . $title);
		}

		// Save alt text
		update_post_meta($id, '_wp_attachment_image_alt', $alt);
		$saved_alt = get_post_meta($id, '_wp_attachment_image_alt', true);
		error_log('RDS Image Generator: Alt text saved: ' . $saved_alt);

		// Save metadata
		update_post_meta($id, '_rds_ai_generation_data', $generation_data);
		update_post_meta($id, '_rds_ai_prompt', $prompt);
		update_post_meta($id, '_rds_ai_generated', true);
		update_post_meta($id, '_rds_ai_model_id', $metadata['model_id']);
		update_post_meta($id, '_rds_ai_model_name', $metadata['model_name']);
		update_post_meta($id, '_rds_ai_style', $metadata['style']);
		update_post_meta($id, '_rds_ai_dimensions', $metadata['width'] . 'x' . $metadata['height']);
		update_post_meta($id, '_rds_ai_seed', $metadata['seed']);

		// Save generated metadata separately
		if (!empty($metadata['generated_title'])) {
			update_post_meta($id, '_rds_ai_generated_title', $metadata['generated_title']);
		}
		if (!empty($metadata['generated_alt'])) {
			update_post_meta($id, '_rds_ai_generated_alt', $metadata['generated_alt']);
		}
		if (!empty($metadata['generated_caption'])) {
			update_post_meta($id, '_rds_ai_generated_caption', $metadata['generated_caption']);
		}

		return $id;
	}

	/**
	 * AJAX handler for API testing
	 */
	public function ajax_test_api()
	{
		// Verify nonce
		if (!wp_verify_nonce($_POST['nonce'], 'rds_test_api')) {
			wp_send_json_error('Security check failed');
		}

		// Check dependencies
		if (!rds_image_generator_check_dependencies()) {
			wp_send_json_error(__('RDS AI Engine is not available. Please install and activate it to use this feature.', 'rds-image-generator'));
		}

		// This would test the actual API connection
		wp_send_json_success(__('RDS AI Engine is properly configured and available.', 'rds-image-generator'));
	}

	/**
	 * Enqueue admin scripts and styles
	 */
	public function enqueue_admin_assets($hook)
	{
		// Check dependencies before enqueuing
		if (!rds_image_generator_check_dependencies()) {
			return;
		}

		// Load on settings page
		if ($hook === 'toplevel_page_rds-image-generator') {
			wp_enqueue_style(
				'rds-image-generator-admin',
				RDS_IMAGE_GENERATOR_URL . 'assets/css/admin.css',
				array(),
				RDS_IMAGE_GENERATOR_VERSION
			);

			// Enqueue admin JS
			wp_enqueue_script(
				'rds-image-generator-admin-js',
				RDS_IMAGE_GENERATOR_URL . 'assets/js/admin.js',
				array('jquery'),
				RDS_IMAGE_GENERATOR_VERSION,
				true
			);
		}

		// Load on media library page
		if ($hook === 'upload.php') {
			wp_enqueue_style(
				'rds-image-generator-admin',
				RDS_IMAGE_GENERATOR_URL . 'assets/css/admin.css',
				array(),
				RDS_IMAGE_GENERATOR_VERSION
			);

			// Enqueue thickbox if not already loaded
			wp_enqueue_script('thickbox');
			wp_enqueue_style('thickbox');

			// Enqueue our scripts
			wp_enqueue_script(
				'rds-image-generator-media',
				RDS_IMAGE_GENERATOR_URL . 'assets/js/media-library.js',
				array('jquery', 'thickbox'),
				RDS_IMAGE_GENERATOR_VERSION,
				true
			);

			// Add modal HTML to footer
			add_action('admin_footer', array($this, 'render_modal_html'));
		}

		// Load on media upload iframe (редактор постов)
		if ($hook === 'media-upload-popup') {
			wp_enqueue_style(
				'rds-image-generator-admin',
				RDS_IMAGE_GENERATOR_URL . 'assets/css/admin.css',
				array(),
				RDS_IMAGE_GENERATOR_VERSION
			);

			// Enqueue admin JS
			wp_enqueue_script(
				'rds-image-generator-admin-js',
				RDS_IMAGE_GENERATOR_URL . 'assets/js/admin.js',
				array('jquery'),
				RDS_IMAGE_GENERATOR_VERSION,
				true
			);

			// Localize script with translations
			wp_localize_script('rds-image-generator-admin-js', 'rdsImageGen', array(
				'nonce' => wp_create_nonce('rds_generate_image'),
				'image_saved_msg' => __('Image saved to media library!', 'rds-image-generator'),
				'save_to_media_label' => __('Save to Media Library', 'rds-image-generator'),
				'loadingText' => __('Saving...', 'rds-image-generator'),
				'savedText' => __('Saved!', 'rds-image-generator')
			));
		}

		// Load on post editor pages (для стилей вкладки и Gutenberg)
		if (in_array($hook, array('post.php', 'post-new.php'))) {
			wp_enqueue_style(
				'rds-image-generator-admin',
				RDS_IMAGE_GENERATOR_URL . 'assets/css/admin.css',
				array(),
				RDS_IMAGE_GENERATOR_VERSION
			);

			// Добавляем Thickbox для Gutenberg
			add_thickbox();

			// Добавляем модальное окно HTML
			add_action('admin_footer', array($this, 'render_gutenberg_modal_script'));
		}
	}

	/**
	 * Render modal script for Gutenberg
	 */
	public function render_gutenberg_modal_script()
	{
		// Проверяем, используем ли мы Gutenberg
		if (!function_exists('use_block_editor_for_post') || !use_block_editor_for_post(get_post())) {
			return;
		}
	?>
		<script>
			// Thickbox modal для Gutenberg
			jQuery(document).ready(function($) {
				// Ensure thickbox is available
				if (typeof tb_show !== 'function') {
					console.log('RDS: Thickbox not available');
					return;
				}
			});
		</script>
<?php
	}

	/**
	 * Add custom columns to media library
	 */
	public function add_media_library_columns($columns)
	{
		$columns['rds_ai_info'] = __('AI Info', 'rds-image-generator');
		return $columns;
	}

	/**
	 * Display custom column content
	 */
	public function add_media_library_custom_column($column_name, $post_id)
	{
		if ('rds_ai_info' === $column_name) {
			$is_ai = get_post_meta($post_id, '_rds_ai_generated', true);
			if ($is_ai) {
				echo '<span style="color: #2271b1; display: flex; align-items: center; gap: 4px;">';
				echo '<span class="dashicons dashicons-format-image"></span>';
				echo __('AI Generated', 'rds-image-generator');
				echo '</span>';
			}
		}
	}

	/**
	 * Add AI generation meta box to attachment edit screen
	 */
	public function add_attachment_meta_box()
	{
		add_meta_box(
			'rds_ai_generation_data',
			__('AI Generation Data', 'rds-image-generator'),
			array($this, 'render_attachment_meta_box'),
			'attachment',
			'normal',
			'high'
		);
	}

	/**
	 * Render AI generation meta box
	 */
	public function render_attachment_meta_box($post)
	{
		$generation_data = get_post_meta($post->ID, '_rds_ai_generation_data', true);
		if (!$generation_data) {
			echo '<p>' . __('No AI generation data found.', 'rds-image-generator') . '</p>';
			return;
		}

		echo '<div style="background: #f0f0f1; padding: 15px; border-radius: 4px;">';

		// Выводим в читаемом формате
		echo '<table style="width: 100%; border-collapse: collapse;">';
		echo '<tr><th style="text-align: left; padding: 8px; background: #fff;">Prompt:</th><td style="padding: 8px;">' . esc_html($generation_data['prompt']) . '</td></tr>';
		echo '<tr><th style="text-align: left; padding: 8px; background: #f9f9f9;">Style:</th><td style="padding: 8px;">' . esc_html($generation_data['style']) . '</td></tr>';
		echo '<tr><th style="text-align: left; padding: 8px; background: #fff;">Dimensions:</th><td style="padding: 8px;">' . esc_html($generation_data['width'] . 'x' . $generation_data['height']) . '</td></tr>';
		echo '<tr><th style="text-align: left; padding: 8px; background: #f9f9f9;">Model:</th><td style="padding: 8px;">' . esc_html($generation_data['model_name']) . ' (ID: ' . $generation_data['model_id'] . ')</td></tr>';
		echo '<tr><th style="text-align: left; padding: 8px; background: #fff;">Seed:</th><td style="padding: 8px;">' . esc_html($generation_data['seed']) . '</td></tr>';
		echo '<tr><th style="text-align: left; padding: 8px; background: #f9f9f9;">Generated:</th><td style="padding: 8px;">' . esc_html($generation_data['generated_at']) . '</td></tr>';
		echo '</table>';

		// Также показываем сырые данные
		echo '<details style="margin-top: 15px;">';
		echo '<summary style="cursor: pointer; color: #2271b1;">' . __('Show raw data', 'rds-image-generator') . '</summary>';
		echo '<pre style="margin: 10px 0 0 0; white-space: pre-wrap; word-wrap: break-word; background: #fff; padding: 10px; border: 1px solid #ddd;">';
		echo esc_html(print_r($generation_data, true));
		echo '</pre>';
		echo '</details>';

		echo '</div>';
	}
}
