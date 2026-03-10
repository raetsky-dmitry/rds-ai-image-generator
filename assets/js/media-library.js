/**
 * RDS Image Generator - Media Library Integration
 */
(function ($) {
  "use strict";

  // Initialize when ready
  $(document).ready(function () {
    console.log("RDS Media Library integration loaded");

    // Add keyboard shortcut
    addKeyboardShortcut();
  });

  /**
   * Add keyboard shortcut
   */
  function addKeyboardShortcut() {
    $(document).on("keydown", function (e) {
      // Alt + G to open generator (when not in input)
      if (
        e.altKey &&
        e.key === "g" &&
        !$(e.target).is("input, textarea, select")
      ) {
        e.preventDefault();
        $(".rds-open-modal").first().click();
      }
    });
  }
})(jQuery);
