/**
 * RDS Image Generator - Gutenberg Sidebar Integration (Minimal Version)
 */
(function (wp) {
  "use strict";

  // Check if required components are available
  if (!wp.plugins || !wp.editPost || !wp.element || !wp.components) {
    console.log("RDS: Gutenberg components not available");
    return;
  }

  var __ = wp.i18n.__;
  var registerPlugin = wp.plugins.registerPlugin;
  var PluginDocumentSettingPanel = wp.editPost.PluginDocumentSettingPanel;
  var Element = wp.element;
  var Button = wp.components.Button;

  // Create the sidebar component
  var RDSImageGeneratorWidget = function () {
    // Open generator in modal
    var openGeneratorModal = function () {
      var title = __("RDS AI Image Generator", "rds-image-generator");
      var url = rdsGutenberg.generator_url;
      var width = 900;
      var height = 700;

      // Calculate appropriate size based on viewport
      var viewportWidth = window.innerWidth;
      var viewportHeight = window.innerHeight;

      width = Math.min(width, viewportWidth - 40);
      height = Math.min(height, viewportHeight - 100);

      // Add dimensions to URL
      var modalUrl = url + "&width=" + width + "&height=" + height;

      // Show thickbox modal
      if (typeof tb_show === "function") {
        tb_show(title, modalUrl);

        // Adjust modal position
        setTimeout(function () {
          adjustModalPosition();
        }, 100);
      } else {
        // Fallback to new window
        window.open(
          url,
          "rds_image_generator",
          "width=" +
            width +
            ",height=" +
            height +
            ",resizable=yes,scrollbars=yes",
        );
      }
    };

    // Adjust modal position
    var adjustModalPosition = function () {
      var windowEl = document.getElementById("TB_window");
      var iframeEl = document.getElementById("TB_iframeContent");

      if (!windowEl) return;

      // Add custom class
      windowEl.classList.add("rds-generator-modal");

      var viewportWidth = window.innerWidth;
      var viewportHeight = window.innerHeight;

      // Calculate dimensions
      var width = Math.min(900, viewportWidth - 40);
      var height = Math.min(700, viewportHeight - 100);

      // Position modal
      windowEl.style.cssText = [
        "width: " + width + "px",
        "height: " + height + "px",
        "top: 50px",
        "left: 50%",
        "margin-left: -" + width / 2 + "px",
        "max-height: 90vh",
        "overflow: hidden",
      ].join("; ");

      if (iframeEl) {
        iframeEl.style.cssText =
          "max-height: calc(100% - 30px); overflow-y: auto; padding: 0";
      }
    };

    return Element.createElement(
      "div",
      {
        className: "rds-gutenberg-widget",
      },

      // Description text
      Element.createElement(
        "p",
        {},
        __("Create images with artificial intelligence", "rds-image-generator"),
      ),

      // Colorful Generate Button
      Element.createElement(
        Button,
        {
          isPrimary: true,
          isLarge: true,
          onClick: openGeneratorModal,
          className: "rds-generate-button",
        },
        Element.createElement("span", {
          className: "dashicons dashicons-format-image",
        }),
        __("Generate Image", "rds-image-generator"),
      ),
    );
  };

  // Register the document setting panel
  registerPlugin("rds-image-generator-document-panel", {
    icon: function () {
      return Element.createElement("span", {
        className: "dashicons dashicons-format-image",
        style: {
          fontSize: "20px",
          color: "#764ba2",
        },
      });
    },
    render: function () {
      return Element.createElement(
        PluginDocumentSettingPanel,
        {
          name: "rds-image-generator-panel",
          title: __("RDS AI Image Generator", "rds-image-generator"),
          className: "rds-document-panel",
        },
        Element.createElement(RDSImageGeneratorWidget, null),
      );
    },
  });

  console.log("RDS: Gutenberg widget loaded");
})(window.wp);
