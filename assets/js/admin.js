/**
 * RDS Image Generator Admin JavaScript - Iframe version
 */
(function ($) {
  "use strict";

  // Safe initialization function
  var initializeRDS = function () {
    console.log("RDS AI Image Generator iframe loaded");

    // Ensure globalVars exists
    if (typeof window.globalVars === "undefined") {
      window.globalVars = {};
    }

    // Mark as loaded
    $("body").addClass("rds-loaded");

    // Initialize textarea interaction
    var $textarea = $("#rds-prompt-input");
    var $button = $(".rds-generate-button");

    if ($textarea.length && $button.length) {
      $textarea.on("input", function () {
        var hasText = $(this).val().trim().length > 0;

        if (hasText) {
          $button
            .prop("disabled", false)
            .text(rdsImageGenerator.strings.generate || "Generate Image");
        } else {
          $button
            .prop("disabled", true)
            .text(
              rdsImageGenerator.strings.coming_soon ||
                "Generate Image (Coming Soon)",
            );
        }
      });
    }

    // Handle generate button click
    $(".rds-generate-button").on("click", function (e) {
      e.preventDefault();

      if ($(this).prop("disabled")) {
        return;
      }

      var prompt = $textarea.val().trim();
      var modelSelect = $("#rds-model-select");
      var modelId = modelSelect.length > 0 ? modelSelect.val() : null;

      if (prompt) {
        console.log(
          "RDS: Would generate image for:",
          prompt.substring(0, 50) + "...",
          "Model ID:",
          modelId,
        );

        // Show loading state
        var $btn = $(this);
        var originalText = $btn.text();

        $btn
          .prop("disabled", true)
          .text(rdsImageGenerator.strings.generating || "Generating...");

        // Simulate API call
        setTimeout(function () {
          alert(
            rdsImageGenerator.strings.demo_message ||
              "This is a demo. Real AI generation will be implemented soon.",
          );
          $btn.prop("disabled", false).text(originalText);
        }, 1000);
      }
    });
  };

  // Wait for safe environment
  $(document).ready(function () {
    // Wait a bit for other scripts
    setTimeout(initializeRDS, 100);
  });
})(jQuery);

jQuery(document).ready(function ($) {
  // Handle saving generated images to media library
  $(document).on("click", ".rds-save-image", function () {
    var $btn = $(this);
    var imageUrl = $btn.data("image-url");
    var prompt = $btn.data("prompt");
    var modelId = $btn.data("model-id");
    var width = $btn.data("width");
    var height = $btn.data("height");
    var style = $btn.data("style");

    // Show loading state
    $btn.prop("disabled", true).text(rdsImageGen.loadingText || "Saving...");

    // Prepare data for AJAX
    var data = {
      action: "rds_save_to_media_library",
      image_url: imageUrl,
      prompt: prompt,
      model_id: modelId,
      width: width,
      height: height,
      style: style,
      nonce: rdsImageGen.nonce,
    };

    // Send AJAX request
    $.post(ajaxurl, data, function (response) {
      if (response.success) {
        // Show success message
        $btn
          .text(rdsImageGen.savedText || "Saved!")
          .removeClass("button-primary")
          .addClass("button-disabled");

        // If we're in media upload iframe, add to selection
        if (typeof wp !== "undefined" && wp.media && wp.media.view) {
          // Try to add to media library
          setTimeout(function () {
            parent.tb_remove(); // Close thickbox if we're in one

            // Show notification
            alert(
              rdsImageGen.image_saved_msg || "Image saved to media library!",
            );

            // Reload media library if possible
            if (
              parent &&
              parent.location.href.indexOf("media-upload.php") > -1
            ) {
              parent.location.reload();
            }
          }, 1000);
        } else {
          // Show notification
          alert(rdsImageGen.image_saved_msg || "Image saved to media library!");
        }
      } else {
        // Show error
        alert(response.data || "Error saving image");
        $btn
          .prop("disabled", false)
          .text(rdsImageGen.save_to_media_label || "Save to Media Library");
      }
    }).fail(function () {
      // Show error
      alert("Server error. Please try again.");
      $btn
        .prop("disabled", false)
        .text(rdsImageGen.save_to_media_label || "Save to Media Library");
    });
  });
});
