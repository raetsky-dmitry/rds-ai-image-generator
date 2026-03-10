<?php

/**
 * Settings page template
 */
?>
<div class="wrap">
	<h1><?php esc_html_e('RDS AI Image Generator Settings', 'rds-image-generator'); ?></h1>

	<div class="rds-settings-container">
		<div class="rds-settings-header">
			<div class="rds-header-content">
				<h2><?php esc_html_e('Configure AI Image Generation', 'rds-image-generator'); ?></h2>
				<p class="description">
					<?php esc_html_e('Set up API connections and configure image generation settings.', 'rds-image-generator'); ?>
				</p>
			</div>
			<div class="rds-header-actions">
				<a href="<?php echo esc_url(admin_url('admin.php?page=rds-image-generator-generate')); ?>"
					class="button button-primary">
					<span class="dashicons dashicons-format-image"></span>
					<?php esc_html_e('Generate Images', 'rds-image-generator'); ?>
				</a>
			</div>
		</div>

		<div class="rds-settings-tabs">
			<nav class="nav-tab-wrapper">
				<a href="#api-settings" class="nav-tab nav-tab-active">
					<?php esc_html_e('API Settings', 'rds-image-generator'); ?>
				</a>
				<a href="#generation-settings" class="nav-tab">
					<?php esc_html_e('Generation Settings', 'rds-image-generator'); ?>
				</a>
				<a href="#advanced" class="nav-tab">
					<?php esc_html_e('Advanced', 'rds-image-generator'); ?>
				</a>
				<a href="#usage" class="nav-tab">
					<?php esc_html_e('Usage', 'rds-image-generator'); ?>
				</a>
			</nav>

			<div class="rds-tab-content">
				<!-- API Settings Tab -->
				<div id="api-settings" class="tab-pane active">
					<form method="post" action="options.php">
						<?php settings_fields('rds_image_generator_api'); ?>
						<?php do_settings_sections('rds_image_generator_api'); ?>

						<table class="form-table">
							<tr>
								<th scope="row">
									<label for="rds_api_provider">
										<?php esc_html_e('AI Provider', 'rds-image-generator'); ?>
									</label>
								</th>
								<td>
									<select name="rds_api_provider" id="rds_api_provider" class="regular-text">
										<option value="openai">OpenAI DALL-E</option>
										<option value="stability">Stability AI</option>
										<option value="midjourney">Midjourney (API)</option>
										<option value="custom">Custom API</option>
									</select>
									<p class="description">
										<?php esc_html_e('Select the AI image generation service to use.', 'rds-image-generator'); ?>
									</p>
								</td>
							</tr>

							<tr>
								<th scope="row">
									<label for="rds_api_key">
										<?php esc_html_e('API Key', 'rds-image-generator'); ?>
									</label>
								</th>
								<td>
									<input type="password"
										name="rds_api_key"
										id="rds_api_key"
										class="regular-text"
										value="<?php echo esc_attr(get_option('rds_api_key')); ?>">
									<p class="description">
										<?php esc_html_e('Your API key for the selected provider. Keep this secure.', 'rds-image-generator'); ?>
									</p>
								</td>
							</tr>

							<tr>
								<th scope="row">
									<label for="rds_api_endpoint">
										<?php esc_html_e('API Endpoint', 'rds-image-generator'); ?>
									</label>
								</th>
								<td>
									<input type="url"
										name="rds_api_endpoint"
										id="rds_api_endpoint"
										class="regular-text"
										value="<?php echo esc_attr(get_option('rds_api_endpoint', 'https://api.openai.com/v1/images/generations')); ?>">
									<p class="description">
										<?php esc_html_e('Custom API endpoint (for custom providers).', 'rds-image-generator'); ?>
									</p>
								</td>
							</tr>

							<tr>
								<th scope="row">
									<label for="rds_test_api">
										<?php esc_html_e('Test Connection', 'rds-image-generator'); ?>
									</label>
								</th>
								<td>
									<button type="button" id="rds-test-api" class="button button-secondary">
										<?php esc_html_e('Test API Connection', 'rds-image-generator'); ?>
									</button>
									<span id="rds-test-result" class="rds-test-result"></span>
								</td>
							</tr>
						</table>

						<?php submit_button(esc_html__('Save API Settings', 'rds-image-generator')); ?>
					</form>
				</div>

				<!-- Generation Settings Tab -->
				<div id="generation-settings" class="tab-pane">
					<form method="post" action="options.php">
						<?php settings_fields('rds_image_generator_settings'); ?>
						<?php do_settings_sections('rds_image_generator_settings'); ?>

						<table class="form-table">
							<tr>
								<th scope="row">
									<label for="rds_default_style">
										<?php esc_html_e('Default Style', 'rds-image-generator'); ?>
									</label>
								</th>
								<td>
									<select name="rds_default_style" id="rds_default_style" class="regular-text">
										<option value="realistic"><?php esc_html_e('Realistic', 'rds-image-generator'); ?></option>
										<option value="digital-art"><?php esc_html_e('Digital Art', 'rds-image-generator'); ?></option>
										<option value="anime"><?php esc_html_e('Anime', 'rds-image-generator'); ?></option>
										<option value="painting"><?php esc_html_e('Painting', 'rds-image-generator'); ?></option>
									</select>
								</td>
							</tr>

							<tr>
								<th scope="row">
									<label for="rds_default_size">
										<?php esc_html_e('Default Size', 'rds-image-generator'); ?>
									</label>
								</th>
								<td>
									<select name="rds_default_size" id="rds_default_size" class="regular-text">
										<option value="512x512">512x512 px</option>
										<option value="768x768">768x768 px</option>
										<option value="1024x1024">1024x1024 px</option>
									</select>
								</td>
							</tr>

							<tr>
								<th scope="row">
									<label for="rds_image_quality">
										<?php esc_html_e('Image Quality', 'rds-image-generator'); ?>
									</label>
								</th>
								<td>
									<select name="rds_image_quality" id="rds_image_quality" class="regular-text">
										<option value="standard"><?php esc_html_e('Standard', 'rds-image-generator'); ?></option>
										<option value="hd"><?php esc_html_e('HD', 'rds-image-generator'); ?></option>
									</select>
								</td>
							</tr>

							<tr>
								<th scope="row">
									<label for="rds_max_images">
										<?php esc_html_e('Maximum Images per Generation', 'rds-image-generator'); ?>
									</label>
								</th>
								<td>
									<input type="number"
										name="rds_max_images"
										id="rds_max_images"
										class="small-text"
										min="1"
										max="10"
										value="<?php echo esc_attr(get_option('rds_max_images', '4')); ?>">
									<p class="description">
										<?php esc_html_e('Maximum number of images to generate per request.', 'rds-image-generator'); ?>
									</p>
								</td>
							</tr>
						</table>

						<?php submit_button(esc_html__('Save Generation Settings', 'rds-image-generator')); ?>
					</form>
				</div>

				<!-- Advanced Tab -->
				<div id="advanced" class="tab-pane">
					<form method="post" action="options.php">
						<?php settings_fields('rds_image_generator_advanced'); ?>
						<?php do_settings_sections('rds_image_generator_advanced'); ?>

						<table class="form-table">
							<tr>
								<th scope="row">
									<label for="rds_enable_logging">
										<?php esc_html_e('Enable Logging', 'rds-image-generator'); ?>
									</label>
								</th>
								<td>
									<input type="checkbox"
										name="rds_enable_logging"
										id="rds_enable_logging"
										value="1"
										<?php checked(get_option('rds_enable_logging'), 1); ?>>
									<label for="rds_enable_logging">
										<?php esc_html_e('Log API requests and responses', 'rds-image-generator'); ?>
									</label>
								</td>
							</tr>

							<tr>
								<th scope="row">
									<label for="rds_cache_time">
										<?php esc_html_e('Cache Duration', 'rds-image-generator'); ?>
									</label>
								</th>
								<td>
									<input type="number"
										name="rds_cache_time"
										id="rds_cache_time"
										class="small-text"
										min="0"
										value="<?php echo esc_attr(get_option('rds_cache_time', '3600')); ?>">
									<span><?php esc_html_e('seconds', 'rds-image-generator'); ?></span>
									<p class="description">
										<?php esc_html_e('Cache generated images (0 to disable caching).', 'rds-image-generator'); ?>
									</p>
								</td>
							</tr>

							<tr>
								<th scope="row">
									<label for="rds_timeout">
										<?php esc_html_e('API Timeout', 'rds-image-generator'); ?>
									</label>
								</th>
								<td>
									<input type="number"
										name="rds_timeout"
										id="rds_timeout"
										class="small-text"
										min="10"
										max="300"
										value="<?php echo esc_attr(get_option('rds_timeout', '30')); ?>">
									<span><?php esc_html_e('seconds', 'rds-image-generator'); ?></span>
									<p class="description">
										<?php esc_html_e('Maximum time to wait for API response.', 'rds-image-generator'); ?>
									</p>
								</td>
							</tr>
						</table>

						<?php submit_button(esc_html__('Save Advanced Settings', 'rds-image-generator')); ?>
					</form>
				</div>

				<!-- Usage Tab -->
				<div id="usage" class="tab-pane">
					<div class="rds-usage-content">
						<h3><?php esc_html_e('How to Use', 'rds-image-generator'); ?></h3>

						<div class="rds-usage-steps">
							<div class="rds-step">
								<div class="rds-step-number">1</div>
								<div class="rds-step-content">
									<h4><?php esc_html_e('Configure API Settings', 'rds-image-generator'); ?></h4>
									<p><?php esc_html_e('Go to the API Settings tab and enter your AI provider API key.', 'rds-image-generator'); ?></p>
								</div>
							</div>

							<div class="rds-step">
								<div class="rds-step-number">2</div>
								<div class="rds-step-content">
									<h4><?php esc_html_e('Access the Generator', 'rds-image-generator'); ?></h4>
									<p><?php esc_html_e('You can access the generator from:', 'rds-image-generator'); ?></p>
									<ul>
										<li><?php esc_html_e('Media Library page (button in toolbar)', 'rds-image-generator'); ?></li>
										<li><?php esc_html_e('"Add Media" button in post editor (RDS Image Generator tab)', 'rds-image-generator'); ?></li>
										<li><?php esc_html_e('Admin menu: RDS AI Images → Generate', 'rds-image-generator'); ?></li>
									</ul>
								</div>
							</div>

							<div class="rds-step">
								<div class="rds-step-number">3</div>
								<div class="rds-step-content">
									<h4><?php esc_html_e('Generate Images', 'rds-image-generator'); ?></h4>
									<p><?php esc_html_e('Enter a detailed description, select style and size, then click Generate.', 'rds-image-generator'); ?></p>
								</div>
							</div>

							<div class="rds-step">
								<div class="rds-step-number">4</div>
								<div class="rds-step-content">
									<h4><?php esc_html_e('Use Generated Images', 'rds-image-generator'); ?></h4>
									<p><?php esc_html_e('Generated images can be inserted into posts or saved to the media library.', 'rds-image-generator'); ?></p>
								</div>
							</div>
						</div>

						<div class="rds-tips">
							<h3><?php esc_html_e('Tips for Best Results', 'rds-image-generator'); ?></h3>
							<ul>
								<li><?php esc_html_e('Be specific in your descriptions', 'rds-image-generator'); ?></li>
								<li><?php esc_html_e('Use adjectives to describe style and mood', 'rds-image-generator'); ?></li>
								<li><?php esc_html_e('Experiment with different styles for the same prompt', 'rds-image-generator'); ?></li>
								<li><?php esc_html_e('Use negative prompts to exclude unwanted elements', 'rds-image-generator'); ?></li>
							</ul>
						</div>
					</div>
				</div>
			</div>
		</div>

		<div class="rds-settings-sidebar">
			<div class="rds-sidebar-box">
				<h3><span class="dashicons dashicons-admin-plugins"></span> <?php esc_html_e('Plugin Info', 'rds-image-generator'); ?></h3>
				<p><strong><?php esc_html_e('Version:', 'rds-image-generator'); ?></strong> <?php echo esc_html(RDS_IMAGE_GENERATOR_VERSION); ?></p>
				<p><strong><?php esc_html_e('Status:', 'rds-image-generator'); ?></strong> <span class="rds-status-active"><?php esc_html_e('Active', 'rds-image-generator'); ?></span></p>
			</div>

			<div class="rds-sidebar-box">
				<h3><span class="dashicons dashicons-sos"></span> <?php esc_html_e('Need Help?', 'rds-image-generator'); ?></h3>
				<p><?php esc_html_e('Check the Usage tab for instructions.', 'rds-image-generator'); ?></p>
				<p><?php esc_html_e('For support, visit the plugin page.', 'rds-image-generator'); ?></p>
			</div>
		</div>
	</div>
</div>