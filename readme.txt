=== RDV Category Image ===
Contributors: rdvinfotech
Tags: category image, taxonomy image, woocommerce category, product category image, tag image
Requires at least: 5.0
Tested up to: 7.2
Stable tag: 1.1.3
Requires PHP: 7.4
License: GPLv2 or later

Add an image to a category or taxonomy. Display a category image using either a template tag or a shortcode.

== Description ==

The RDV Category Image plugin allows adding an image to a category, tag, or custom taxonomy. Please review the code snippets below to display a category image on a category page template, page, or post.

- Use the template tag `rdv_category_image_url();` with the PHP `echo` function to retrieve the category image URL, and then use it in an image tag.

    `<?php if(function_exists('rdv_category_image_url')){ echo rdv_category_image_url(); } ?>`

- Use the template tag `rdv_category_image();` in the category template file to display the category image directly.

    `<?php if(function_exists('rdv_category_image')){ rdv_category_image(); } ?>`

- Use the shortcode in a page, post, or page builder template to display a category image. The basic shortcode without attributes `[rdv_category_image]` displays the image on a category archive page. Use the shortcode attributes `term_id` and `size` to display a specific category image and size on any page or post.
	
    `
    [rdv_category_image]
    [rdv_category_image term_id="10"]
    [rdv_category_image size="thumbnail"]
    [rdv_category_image term_id="10" size="thumbnail"]
    [rdv_category_image term_id="10" class="category-banner" alt="Featured collection" link="yes"]
    [rdv_category_image term_id="10" link="yes" target="_blank"]
    [rdv_category_image term_id="10" source="woocommerce"]
    `

- Optional shortcode attributes:
    - `class` adds your own CSS classes to the image.
    - `alt` sets the image alt text (otherwise the alt text from the Media Library is used).
    - `link="yes"` links the image to the category archive page. The link has the classes `rdv-ci-image-link` and `rdv-ci-term-{term ID}` (for example `rdv-ci-term-10`).
    - `target="_blank"` opens the category link in a new tab (use together with `link="yes"`).
    - `source="woocommerce"` shows the WooCommerce product category thumbnail instead of the RDV Category Image.

== Frequently Asked Questions ==

= Where can I find the shortcode for my category? =

When you edit a category that has an image, a shortcode automatically appears on the edit page like this: `[rdv_category_image term_id="10"]`

Simply click the shortcode to copy it to your clipboard, then paste it anywhere on your site (posts, pages, widgets).

= The image isn't showing on my site. What should I check? =

Please check these three items:
1. Go to **RDV Category Image** settings and verify that the taxonomy (Categories, Tags, etc.) is checked and saved.
2. Confirm you've uploaded an image for that specific category.
3. Clear your site cache and refresh the page.

= Does this work with WooCommerce product categories? =

Yes! WooCommerce product categories are fully supported:

1. Go to **RDV Category Image** settings.
2. Check **"Product categories (product_cat)"**.
3. Click **Save Changes**.
4. Edit any product category and upload an image.

Use the shortcode displayed on the edit page to show the image anywhere in your store.

To show the WooCommerce category thumbnail (the image set in WooCommerce itself) instead, add `source="woocommerce"` to the shortcode, for example `[rdv_category_image term_id="10" source="woocommerce"]`. Both images can be set on the same category and shown separately.

= Will this plugin slow down my website? =

No, the plugin is lightweight and will not affect your site's performance. It only loads administrative scripts on relevant category edit screens.

= Do I need to edit my theme files to use this plugin? =

No! Editing files is not required for most users. Simply use the shortcode that appears when editing a category and paste it into:
- Pages or posts (using the shortcode with the `term_id` attribute).
- Page builder modules (such as Elementor, Divi, or Beaver Builder).
- Page builder category archive templates.

Advanced users who want more control can optionally add template tags to child theme files - see the template tag examples in the Description section above.

== Screenshots ==

1. Settings page.
2. Categories list and Add New Category page.
3. Quick Edit category image directly from the taxonomy term list table.
4. Edit Category page - setting image, selecting size, and copying shortcode.

== Installation ==

1. Go to the WordPress admin area and select Plugins > Add New from the menu.
2. Search for "RDV Category Image".
3. Click install.
4. Click activate.

== Changelog ==

= 1.1.3 =
* Compatibility: Tested up to WordPress 7.2
* New: Shortcode attributes `class`, `alt`, `link="yes"` and `target="_blank"` to add CSS classes, set the alt text and link the image to its category page (optionally in a new tab).
* New: Shortcode attribute `source="woocommerce"` to show the WooCommerce product category thumbnail.
* Tweak: Media picker, copy tooltip and button text in the admin are now translatable.

= 1.1.2 =
* Compatibility: Tested up to WordPress 7.1
* New: Added Quick Edit support to set, change, or remove category and taxonomy images directly from the term list table.
* Security: Hardened nonce validation for AJAX taxonomy inline saves (`inline-save-tax`) and term updates.
* Tweak: Optimized admin layout styling and button spacing across category edit and Quick Edit screens.
* Tweak: Refactored internal class naming and admin settings code for improved WordPress integration.

= 1.1.1 =
* Compatibility: Tested up to WordPress 7.0
* Security: Replaced direct-access guards with the `return;` pattern.
* Security: Removed the redundant manual nonce field on the settings page, as the WordPress Settings API handles this automatically.
* Security: Hardened term image save/update sanitization using `absint( wp_unslash(...) )`.
* Security: Updated admin page capability checks and requirements to `manage_options` for consistency with settings access.
* Security: Added defensive checks in frontend helpers to prevent edge-case PHP notices.
* Fix: Defined helper functions in `function_exists` checks to prevent conflicts.
* Fix: Maintained taxonomy image column output after Quick Edit and Add Term AJAX refreshes.
* Fix: Updated category list thumbnail column output to return HTML.
* Enhancement: Limited admin and media asset loading to the plugin settings and taxonomy edit screens for improved performance.
* Enhancement: Added a scoped success notice (`Settings saved successfully.`) on the plugin settings page.
* Enhancement: Improved the category image edit screen with dynamic `Add Image` and `Change Image` button labels.
* Enhancement: Updated the category image size dropdown to display dimensions and disable unavailable sizes.
* Enhancement: Optimized column filter registration to only run on active taxonomy list pages.
* Enhancement: Updated settings page instructions to support translation.
* Enhancement: Added keyboard support (Enter/Space) to the click-to-copy shortcode.
* Tweak: Localized the media frame handling in the admin JavaScript to prevent global variable conflicts.
* Tweak: Improved media frame image URL fallback logic when certain attachment sizes are unavailable.
* Tweak: Removed unnecessary output buffering in the shortcode flow.

= 1.1.0 =
* Compatibility: Tested up to WordPress 6.9
* New: Added shortcode preview on category edit page with click-to-copy functionality.
* Security: Added nonces and capability checks for term image add/edit.
* Security: Sanitized inputs (use `intval()` for image IDs) and improved attribute/URL escaping.
* Security: Added a sanitize callback for plugin options.
* Fix: Handled missing/invalid attachments to avoid PHP notices.
* Enhancement: Refactored JavaScript to eliminate global variables and use targeted event handlers for improved reliability.
* Enhancement: Initialize plugin on `plugins_loaded` hook for proper WordPress integration.
* Tweak: Preselect the existing image in the media modal when editing a category image.
* Docs: Added FAQ section to readme.txt.

= 1.0.10 =
* Compatibility: Tested up to WordPress 6.8.1
* Tweak: Minor adjustments to code.

= 1.0.9 =
* Compatibility: Tested up to WordPress 6.5.2
* Tweak: Minor adjustments to CSS and code.

= 1.0.8 =
* Compatibility: Tested up to WordPress 6.4.2

= 1.0.7 =
* Compatibility: Tested up to WordPress 6.2.2
* Tweak: Added notice - Settings saved.
* Tweak: Added categories/taxonomies labels.

= 1.0.6 =
* Compatibility: Tested up to WordPress 6.1.1

= 1.0.5 =
* Compatibility: Tested up to WordPress 6.1

= 1.0.4 =
* Compatibility: Tested up to WordPress 6.0.1

= 1.0.3 =
* Documentation Update

= 1.0.2 =
* Documentation Update

= 1.0.1 =
* Updated documentation

= 1.0.0 =
* The First Release