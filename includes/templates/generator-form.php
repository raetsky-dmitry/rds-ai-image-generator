<?php

/**
 * Generator form template - ОДИН ШАБЛОН ДЛЯ ВСЕХ
 * 
 * @param array $args {
 *     @type bool $modal     Whether this is in a modal
 *     @type bool $iframe    Whether this is in an iframe (устарело, теперь всегда modal)
 *     @type bool $standalone Whether this is a standalone page
 * }
 */
$args = wp_parse_args($args, array(
	'modal' => false,
	'iframe' => false,
	'standalone' => false
));

// Для совместимости: если iframe=true, то modal тоже true
$iframe = isset($args['iframe']) ? $args['iframe'] : false;
if ($iframe) {
	$args['modal'] = true;
}

// Получаем настройки по умолчанию
$default_style = get_option('rds_default_style', 'digital-art');
$default_size = get_option('rds_default_size', '1024x1024');
$rds_image_model_id = get_option('rds_image_model_id', 0);
?>
<div class="rds-image-generator-tab">
	<?php if (!$args['standalone']): ?>
		<div class="rds-modal-header">
			<h2><?php esc_html_e('RDS AI Image Generator', 'rds-image-generator'); ?></h2>
			<p class="rds-modal-subtitle">
				<?php esc_html_e('Create unique images with artificial intelligence', 'rds-image-generator'); ?>
			</p>
		</div>
	<?php endif; ?>

	<div class="rds-content">
		<div class="rds-generator-form-container">
			<?php if ($args['standalone']): ?>
				<h1 class="rds-tab-title">
					<?php esc_html_e('RDS AI Image Generator', 'rds-image-generator'); ?>
				</h1>
			<?php endif; ?>

			<div class="rds-form-section">
				<div class="rds-form-group">
					<label for="rds-image-model">
						<span class="dashicons dashicons-admin-generic"></span>
						<?php esc_html_e('Image Generation Model', 'rds-image-generator'); ?>
					</label>
					<select id="rds-image-model" class="rds-model-select">
						<?php
						// Get available image models from RDS AI Engine
						if (function_exists('rds_aie_get_models_by_type')) {
							$image_models = rds_aie_get_models_by_type('image');

							if (!empty($image_models)) {
								foreach ($image_models as $model) {
									$selected = selected($rds_image_model_id, $model->id, false);
									echo '<option value="' . esc_attr($model->id) . '" ' . $selected . '>' . esc_html($model->name) . '</option>';
								}
							} else {
								echo '<option value="">' . __('No image models available', 'rds-image-generator') . '</option>';
							}
						} else {
							echo '<option value="">' . __('RDS AI Engine not available', 'rds-image-generator') . '</option>';
						}
						?>
					</select>
				</div>

				<div class="rds-form-group">
					<label for="rds-prompt">
						<span class="dashicons dashicons-edit"></span>
						<?php esc_html_e('Image Description', 'rds-image-generator'); ?>
						<span class="required">*</span>
					</label>
					<textarea
						id="rds-prompt"
						class="rds-prompt-input"
						placeholder="<?php esc_attr_e('A beautiful sunset over mountains with a lake, digital art style, vibrant colors...', 'rds-image-generator'); ?>"
						rows="4"></textarea>
					<div class="rds-prompt-enhance-wrapper">
						<button type="button" id="rds-enhance-prompt-btn" class="button button-secondary rds-enhance-prompt-btn">
							<?php esc_html_e('Enhance Prompt', 'rds-image-generator'); ?>
						</button>
					</div>
					<p class="description">
						<?php esc_html_e('Be as detailed as possible for better results.', 'rds-image-generator'); ?>
					</p>
				</div>

				<div class="rds-form-row">
					<div class="rds-form-group rds-form-col">
						<label for="rds-style">
							<span class="dashicons dashicons-art"></span>
							<?php esc_html_e('Style', 'rds-image-generator'); ?>
						</label>
						<select id="rds-style" class="rds-style-select">
							<option value="realistic" <?php selected($default_style, 'realistic'); ?>><?php esc_html_e('Realistic', 'rds-image-generator'); ?></option>
							<option value="digital-art" <?php selected($default_style, 'digital-art'); ?>><?php esc_html_e('Digital Art', 'rds-image-generator'); ?></option>
							<option value="anime" <?php selected($default_style, 'anime'); ?>><?php esc_html_e('Anime', 'rds-image-generator'); ?></option>
							<option value="painting" <?php selected($default_style, 'painting'); ?>><?php esc_html_e('Painting', 'rds-image-generator'); ?></option>
							<option value="minimalist" <?php selected($default_style, 'minimalist'); ?>><?php esc_html_e('Minimalist', 'rds-image-generator'); ?></option>
							<option value="tech-art" <?php selected($default_style, 'tech-art'); ?>><?php esc_html_e('Tech Art', 'rds-image-generator'); ?></option>
							<option value="futuristic" <?php selected($default_style, 'futuristic'); ?>><?php esc_html_e('Futuristic', 'rds-image-generator'); ?></option>
							<option value="3d-render" <?php selected($default_style, '3d-render'); ?>><?php esc_html_e('3D Render', 'rds-image-generator'); ?></option>
						</select>
					</div>

					<div class="rds-form-group rds-form-col">
						<label for="rds-size">
							<span class="dashicons dashicons-layout"></span>
							<?php esc_html_e('Size', 'rds-image-generator'); ?>
						</label>
						<select id="rds-size" class="rds-size-select">
							<option value="1024x1024" <?php selected($default_size, '1024x1024'); ?>>1024x1024 px (Square)</option>
							<option value="768x768" <?php selected($default_size, '768x768'); ?>>768x768 px (Square)</option>
							<option value="512x512" <?php selected($default_size, '512x512'); ?>>512x512 px (Square)</option>

							<option value="768x1024" <?php selected($default_size, '768x1024'); ?>>768x1024 px (Portrait 3:4)</option>
							<option value="1024x1365" <?php selected($default_size, '1024x1365'); ?>>1024x1365 px (Portrait 3:4)</option>
							<option value="512x683" <?php selected($default_size, '512x683'); ?>>512x683 px (Portrait 3:4)</option>

							<option value="1024x768" <?php selected($default_size, '1024x768'); ?>>1024x768 px (Landscape 4:3)</option>
							<option value="1365x1024" <?php selected($default_size, '1365x1024'); ?>>1365x1024 px (Landscape 4:3)</option>
							<option value="683x512" <?php selected($default_size, '683x512'); ?>>683x512 px (Landscape 4:3)</option>

							<option value="1024x576" <?php selected($default_size, '1024x576'); ?>>1024x576 px (Landscape 16:9)</option>
							<option value="1280x720" <?php selected($default_size, '1280x720'); ?>>1280x720 px (Landscape 16:9)</option>
							<option value="1920x1080" <?php selected($default_size, '1920x1080'); ?>>1920x1080 px (Landscape 16:9)</option>

							<option value="576x1024" <?php selected($default_size, '576x1024'); ?>>576x1024 px (Portrait 9:16)</option>
							<option value="720x1280" <?php selected($default_size, '720x1280'); ?>>720x1280 px (Portrait 9:16)</option>
						</select>
					</div>
				</div>

				<div class="rds-form-actions">
					<button type="button" id="rds-generate-btn" class="button button-primary button-hero rds-generate-button">
						<?php esc_html_e('Generate Image', 'rds-image-generator'); ?>
					</button>

					<div class="rds-loading" id="rds-loading" style="display: none;">
						<span class="spinner is-active"></span>
						<span><?php esc_html_e('Generating image... This may take a moment.', 'rds-image-generator'); ?></span>
					</div>
				</div>
			</div>

			<div class="rds-results-section" id="rds-results" style="display: none;">
				<h3>
					<span class="dashicons dashicons-format-gallery"></span>
					<?php esc_html_e('Generated Image', 'rds-image-generator'); ?>
				</h3>
				<div class="rds-results-grid" id="rds-results-grid">
					<!-- Results will appear here -->
				</div>
			</div>
		</div>
	</div>
</div>

<script type="text/javascript">
	(function() {
		console.log("RDS Image Generator: saved script loaded");

		function showNotification(message, type) {
			// Remove existing notifications
			var existingNotices = document.querySelectorAll(".rds-notification");
			existingNotices.forEach(function(notice) {
				notice.remove();
			});

			// Create notification
			var notice = document.createElement("div");
			notice.className = "rds-notification notice notice-" + type + " is-dismissible";
			notice.innerHTML = "<p>" + message + "</p>";

			// Insert at top of form
			var formContainer = document.querySelector(".rds-generator-form-container");
			if (formContainer) {
				formContainer.insertBefore(notice, formContainer.firstChild);
			}

			// Auto dismiss after 3 seconds
			setTimeout(function() {
				if (notice.parentNode) {
					notice.remove();
				}
			}, 3000);
		}

		// Wait for DOM to be ready
		function initSaveButtons() {
			var buttons = document.querySelectorAll(".rds-save-image");
			var loadingText = "<?php echo __('Saving...', 'rds-image-generator') ?>";
			var savedText = "<?php echo __('Saved!', 'rds-image-generator') ?>";
			var errorText = "<?php echo __('Error saving image', 'rds-image-generator') ?>";
			var nonce = "<?php echo wp_create_nonce('rds_generate_image') ?>";

			buttons.forEach(function(btn) {
				// Remove existing listeners to avoid duplicates
				btn.removeEventListener("click", handleSaveClick);
				btn.addEventListener("click", handleSaveClick);
			});

			function handleSaveClick(e) {
				e.preventDefault();

				console.log("RDS: Save button clicked");
				console.log("RDS: ajaxurl =", ajaxurl);

				var btn = e.target;
				var generationId = btn.getAttribute("data-generation-id");
				var prompt = btn.getAttribute("data-prompt");
				var modelId = btn.getAttribute("data-model-id");
				var width = btn.getAttribute("data-width");
				var height = btn.getAttribute("data-height");
				var style = btn.getAttribute("data-style");
				var generateExtra = document.getElementById("rds-generate-extra-fields") ?
					document.getElementById("rds-generate-extra-fields").checked : false;

				console.log("RDS: Saving generation ID:", generationId);
				console.log("RDS: Prompt:", prompt);

				if (!generationId || generationId === '0') {
					console.error("RDS: No generation ID available");
					alert("Error: No generation ID found. Please regenerate the image.");
					return;
				}

				// Save original text
				var originalText = btn.textContent;

				// Show loading state
				btn.disabled = true;
				btn.textContent = loadingText;

				// Prepare form data - только ID, без base64
				var formData = new FormData();
				formData.append("action", "rds_save_to_media_library");
				formData.append("generation_id", generationId);
				formData.append("prompt", prompt);
				formData.append("model_id", modelId);
				formData.append("width", width);
				formData.append("height", height);
				formData.append("style", style);
				formData.append("generate_extra", generateExtra ? "1" : "0");
				formData.append("nonce", nonce);

				// Log form data size
				var totalSize = 0;
				for (var pair of formData.entries()) {
					var value = pair[1];
					var size = typeof value === 'string' ? value.length : 0;
					totalSize += size;
					console.log("RDS: FormData -", pair[0] + ":",
						pair[0] === 'nonce' ? '[hidden]' : value.substring(0, 30) + "...");
				}
				console.log("RDS: Total request size:", (totalSize / 1024).toFixed(2), "KB");

				// Send AJAX request
				var xhr = new XMLHttpRequest();
				xhr.open("POST", ajaxurl, true);
				xhr.onload = function() {
					console.log("RDS: AJAX response received, status:", xhr.status);

					btn.disabled = false;

					if (xhr.status === 200) {
						try {
							var response = JSON.parse(xhr.responseText);
							console.log("RDS: Parsed response:", response);
							if (response.success) {
								btn.textContent = savedText;
								btn.classList.remove("button-primary");
								btn.disabled = true;

								// Show success message
								showNotification(response.data.message, "success");
							} else {
								btn.textContent = originalText;
								showNotification(response.data || errorText, "error");
							}
						} catch (e) {
							console.error("RDS: Parse error:", e);
							console.error("RDS: Raw response:", xhr.responseText);
							btn.textContent = originalText;
							showNotification("Invalid server response", "error");
						}
					} else {
						console.error("RDS: HTTP error:", xhr.status, xhr.statusText);
						btn.textContent = originalText;
						showNotification("Server error: " + xhr.status, "error");
					}
				};
				xhr.onerror = function() {
					console.error("RDS: Network error occurred");
					btn.disabled = false;
					btn.textContent = originalText;
					showNotification("Network error occurred", "error");
				};
				xhr.send(formData);
			}

			function showNotification(message, type) {
				// Remove existing notifications
				var existingNotices = document.querySelectorAll(".rds-notification");
				existingNotices.forEach(function(notice) {
					notice.remove();
				});

				// Create notification
				var notice = document.createElement("div");
				notice.className = "rds-notification notice notice-" + type + " is-dismissible";
				notice.innerHTML = "<p>" + message + "</p>";

				// Insert at top of results
				var results = document.getElementById("rds-results");
				if (results) {
					results.insertBefore(notice, results.firstChild);
				}

				// Auto dismiss after 3 seconds
				setTimeout(function() {
					if (notice.parentNode) {
						notice.remove();
					}
				}, 3000);
			}
		}

		// Initialize when DOM is ready
		if (document.readyState === "loading") {
			document.addEventListener("DOMContentLoaded", initSaveButtons);
		} else {
			initSaveButtons();
		}

		// Re-initialize when new content is loaded (for future generations)
		var observer = new MutationObserver(function(mutations) {
			mutations.forEach(function(mutation) {
				if (mutation.addedNodes.length) {
					initSaveButtons();
				}
			});
		});

		var resultsGrid = document.getElementById("rds-results-grid");
		if (resultsGrid) {
			observer.observe(resultsGrid, {
				childList: true,
				subtree: true
			});
		}

		// Enhance prompt button
		var enhancePromptBtn = document.getElementById('rds-enhance-prompt-btn');
		if (enhancePromptBtn) {
			enhancePromptBtn.addEventListener('click', function(e) {
				e.preventDefault();

				var promptInput = document.getElementById('rds-prompt');
				var prompt = promptInput ? promptInput.value.trim() : '';

				if (!prompt) {
					alert('<?php echo esc_js(__('Please enter a prompt to enhance', 'rds-image-generator')); ?>');
					return;
				}

				var style = document.getElementById('rds-style').value;
				var size = document.getElementById('rds-size').value;
				var nonce = '<?php echo wp_create_nonce('rds_generate_image'); ?>';

				// Disable button and show loading state
				var originalText = enhancePromptBtn.textContent;
				enhancePromptBtn.disabled = true;
				enhancePromptBtn.textContent = '<?php echo esc_js(__('Enhancing...', 'rds-image-generator')); ?>';

				// Prepare form data
				var formData = new FormData();
				formData.append('action', 'rds_enhance_prompt');
				formData.append('prompt', prompt);
				formData.append('style', style);
				formData.append('size', size);
				formData.append('nonce', nonce);

				console.log('RDS: Sending enhance request');

				// Send AJAX request
				var xhr = new XMLHttpRequest();
				xhr.open('POST', ajaxurl, true);
				xhr.onload = function() {
					enhancePromptBtn.disabled = false;
					enhancePromptBtn.textContent = originalText;

					if (xhr.status === 200) {
						try {
							var response = JSON.parse(xhr.responseText);
							console.log('RDS: Enhance response:', response);

							if (response.success) {
								// Replace prompt in textarea
								if (promptInput) {
									promptInput.value = response.data.enhanced_prompt;

									// Optional: highlight the change
									promptInput.style.transition = 'background-color 0.5s';
									promptInput.style.backgroundColor = '#ffffe0';
									setTimeout(function() {
										promptInput.style.backgroundColor = '';
									}, 1000);
								}

								// Show success message
								showNotification('<?php echo esc_js(__('Prompt enhanced successfully!', 'rds-image-generator')); ?>', 'success');
							} else {
								showNotification(response.data || '<?php echo esc_js(__('Error enhancing prompt', 'rds-image-generator')); ?>', 'error');
							}
						} catch (e) {
							console.error('RDS: Parse error:', e);
							showNotification('<?php echo esc_js(__('Invalid server response', 'rds-image-generator')); ?>', 'error');
						}
					} else {
						console.error('RDS: HTTP error:', xhr.status);
						showNotification('<?php echo esc_js(__('Server error: ', 'rds-image-generator')); ?>' + xhr.status, 'error');
					}
				};
				xhr.onerror = function() {
					enhancePromptBtn.disabled = false;
					enhancePromptBtn.textContent = originalText;
					showNotification('<?php echo esc_js(__('Network error occurred', 'rds-image-generator')); ?>', 'error');
				};
				xhr.send(formData);
			});
		}
	})();
</script>