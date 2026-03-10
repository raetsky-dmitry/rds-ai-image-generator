/**
 * RDS Image Generator - Iframe JavaScript
 */
(function ($) {
  "use strict";

  $(document).ready(function () {
    console.log("RDS Iframe loaded");

    // Initialize form in iframe
    initIframeForm();
  });

  /**
   * Initialize form in iframe
   */
  function initIframeForm() {
    // Generate button
    $("#rds-generate-btn").on("click", function (e) {
      e.preventDefault();

      var $button = $(this);
      var prompt = $("#rds-prompt").val().trim();

      if (!prompt) {
        alert("Please enter an image description");
        return;
      }

      // For iframe, we'll show a demo result
      $button.prop("disabled", true).text("Generating...");
      $("#rds-loading").show();

      // Simulate generation
      setTimeout(function () {
        var html = `
                <div class="rds-demo-result">
                    <div class="rds-demo-image">
                        <div class="rds-image-placeholder">
                            <span class="dashicons dashicons-format-image"></span>
                            <p>AI Generated Image Preview</p>
                        </div>
                        <div class="rds-image-info">
                            <p><strong>Prompt:</strong> ${prompt.substring(0, 100)}${prompt.length > 100 ? "..." : ""}</p>
                            <p><strong>Style:</strong> ${$("#rds-style").val()}</p>
                            <p><strong>Size:</strong> ${$("#rds-size").val()}</p>
                        </div>
                    </div>
                    <p class="rds-demo-notice">
                        <span class="dashicons dashicons-info"></span>
                        This is a demo. Real AI image generation will be implemented with API integration.
                    </p>
                </div>`;

        $("#rds-results-grid").html(html);
        $("#rds-results").show();
        $button.prop("disabled", false).text("Generate Image");
        $("#rds-loading").hide();
      }, 1500);
    });

    // Regenerate button
    $("#rds-regenerate").on("click", function () {
      $("#rds-prompt").focus();
      $("#rds-results").hide();
    });

    // Insert to media library (for iframe - communicate with parent)
    $("#rds-insert-media").on("click", function () {
      if (window.parent && window.parent.tb_remove) {
        alert("Image would be inserted into media library");
        // In real implementation, this would send the image to parent window
      }
    });
  }
})(jQuery);
