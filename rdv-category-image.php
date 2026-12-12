<?php
/**
 * Plugin Name: RDV Category Image
 * Description: Add an image to a category or taxonomy. Display a category image using either a template tag or a shortcode.
 * Version: 1.1.3
 * Author: RDV InfoTech
 * Author URI: https://rdvinfotech.com/
 * Text Domain: rdv-category-image
 * License: GPLv2 or later
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

/*
* Load plugin files
* @since 1.0.0
*/

// Ensure WordPress is loaded
if ( ! defined( 'ABSPATH' ) ) {
    return;
}

/**
 * Initialize plugin on plugins_loaded hook for proper WordPress integration
 * @since 1.1.0
 */
function rdv_category_image_init() {
    $admin_file    = plugin_dir_path( __FILE__ ) . 'rdv-category-image-admin.php';
    $frontend_file = plugin_dir_path( __FILE__ ) . 'rdv-category-image-frontend.php';

    if ( file_exists( $admin_file ) ) {
        require_once $admin_file;
    }

    if ( file_exists( $frontend_file ) ) {
        require_once $frontend_file;
    }
}
add_action( 'plugins_loaded', 'rdv_category_image_init', 10 );