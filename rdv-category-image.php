<?php
/**
 * Plugin Name: RDV Category Image
 * Description: Add an image to a category or taxonomy. Display a category image using either a template tag or shortcode.
 * Version: 1.1.0
 * Author: RDV InfoTech
 * Author URI: https://rdvinfotech.com/
 * Text Domain: rdv-category-image
 * License: GPLv2 or later
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

/*
* Load template files
* @since 1.0.0
*/

// Ensure WordPress is loaded
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Initialize plugin on plugins_loaded hook for proper WordPress integration
 * @since 1.1.0
 */
function rdv_category_image_init() {
    require_once plugin_dir_path( __FILE__ ) . 'rdv-category-image-admin.php';
    require_once plugin_dir_path( __FILE__ ) . 'rdv-category-image-frontend.php';
}
add_action( 'plugins_loaded', 'rdv_category_image_init', 10 );