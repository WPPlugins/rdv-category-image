<?php
/**
 * RDV Category Image: Admin page
 **/

if ( ! defined( 'ABSPATH' ) ) {
    return;
}

if ( ! class_exists( 'RDV_Category_Image' ) ) {
    
    class RDV_Category_Image {
        
        private static $instance = null;
        
        public $rdv_image_placeholder;
        public $rdv_category_image_version = '1.1.3';
        
        /**
         * Get singleton instance
         * @since 1.1.0
         */
        public static function get_instance() {
            if ( null === self::$instance ) {
                self::$instance = new self();
            }
            return self::$instance;
        }
		
        public function __construct() {
            // Load selected taxonomies and attach hooks during init.
            add_action('init', array($this, 'init_rdv_category_image'), 99);
            add_action( 'current_screen', array( $this, 'register_column_filters_conditionally' ) );
            add_action( 'admin_init', array( $this, 'register_column_filters_for_ajax' ) );
            
            $this->rdv_image_placeholder = $this->get_placeholder_image_url();
            
            add_action('admin_menu', array($this,'rdv_category_image_menu_actions'));
            add_action('admin_init', array($this,'register_rdv_category_image_plugin_settings'));
            
            // Settings page link in plugins list
            add_filter( 'plugin_action_links_' . plugin_basename( __DIR__ . '/rdv-category-image.php' ), array( $this, 'rdv_category_image_plugin_page_link' ) );
            
            // Load admin CSS/JS assets.
            add_action('admin_enqueue_scripts', array($this, 'rdv_load_admin_styles_scripts') );
        }
        
        /*
        * Get placeholder image URL
        * @since 1.1.0
        */
        private function get_placeholder_image_url() {
            return plugin_dir_url( __FILE__ ) . 'images/rdv-placeholder.png';
        }

        /*
        * Get registered image size dimensions
        * @since 1.1.1
        */
        private function get_registered_image_size_dimensions( $size ) {
            global $_wp_additional_image_sizes;

            if ( 'full' === $size ) {
                return array( 0, 0 );
            }

            $width  = 0;
            $height = 0;

            if ( isset( $_wp_additional_image_sizes[ $size ] ) ) {
                $width  = isset( $_wp_additional_image_sizes[ $size ]['width'] ) ? absint( $_wp_additional_image_sizes[ $size ]['width'] ) : 0;
                $height = isset( $_wp_additional_image_sizes[ $size ]['height'] ) ? absint( $_wp_additional_image_sizes[ $size ]['height'] ) : 0;
            } else {
                $width  = absint( get_option( "{$size}_size_w", 0 ) );
                $height = absint( get_option( "{$size}_size_h", 0 ) );
            }

            return array( $width, $height );
        }

        /*
        * Format width/height for size labels
        * @since 1.1.1
        */
        private function format_image_size_dimensions( $width, $height ) {
            $width  = absint( $width );
            $height = absint( $height );

            if ( $width > 0 && $height > 0 ) {
                return sprintf( ' (%1$d x %2$d)', $width, $height );
            }

            if ( $width > 0 ) {
                return sprintf( ' (%dw)', $width );
            }

            if ( $height > 0 ) {
                return sprintf( ' (%dh)', $height );
            }

            return '';
        }

        /*
        * Build image size option label with dimensions
        * @since 1.1.1
        */
        private function get_image_size_option_label( $size, $image_meta ) {
            $label  = ucwords( str_replace( array( '-', '_' ), ' ', $size ) );
            $width  = 0;
            $height = 0;

            if ( 'full' === $size && is_array( $image_meta ) ) {
                $width  = isset( $image_meta['width'] ) ? absint( $image_meta['width'] ) : 0;
                $height = isset( $image_meta['height'] ) ? absint( $image_meta['height'] ) : 0;
            } elseif ( is_array( $image_meta ) && ! empty( $image_meta['sizes'][ $size ] ) && is_array( $image_meta['sizes'][ $size ] ) ) {
                $width  = isset( $image_meta['sizes'][ $size ]['width'] ) ? absint( $image_meta['sizes'][ $size ]['width'] ) : 0;
                $height = isset( $image_meta['sizes'][ $size ]['height'] ) ? absint( $image_meta['sizes'][ $size ]['height'] ) : 0;
            } else {
                list( $width, $height ) = $this->get_registered_image_size_dimensions( $size );
            }

            return $label . $this->format_image_size_dimensions( $width, $height );
        }
        
        /*
        * Load admin CSS/JS assets
        * @since 1.0.0
        */
        public function rdv_load_admin_styles_scripts( $hook ) {
            $is_plugin_page   = ( strpos( (string) $hook, 'rdv-category-image' ) !== false );
            $is_taxonomy_page = in_array( $hook, array( 'edit-tags.php', 'term.php' ), true );

            if ( ! $is_plugin_page && ! $is_taxonomy_page ) {
                return;
            }

            if ( $is_taxonomy_page ) {
                $screen = get_current_screen();
                $taxonomy = ( $screen && isset( $screen->taxonomy ) ) ? sanitize_key( $screen->taxonomy ) : '';
                if ( ! in_array( $taxonomy, $this->get_enabled_taxonomies(), true ) ) {
                    return;
                }
            }

            wp_enqueue_style( 'rdv-category-image-admin-style', plugin_dir_url( __FILE__ ) . 'css/style.css', false, $this->rdv_category_image_version );
            wp_enqueue_script( 'rdv-category-image-admin-script', plugin_dir_url( __FILE__ ) . 'js/script.js', array( 'jquery' ), $this->rdv_category_image_version, true );
            wp_localize_script(
                'rdv-category-image-admin-script',
                'rdvCategoryImageL10n',
                array(
                    'frameTitle'  => __( 'Choose an image', 'rdv-category-image' ),
                    'frameButton' => __( 'Set category image', 'rdv-category-image' ),
                    'addImage'    => __( 'Add Image', 'rdv-category-image' ),
                    'changeImage' => __( 'Change Image', 'rdv-category-image' ),
                    'copied'      => __( 'Copied', 'rdv-category-image' ),
                    'copyFailed'  => __( 'Copy failed', 'rdv-category-image' ),
                )
            );
        }
		
        /*
        * Admin menu settings page
        * @since 1.0.0
        */
        // Add admin menu
        public function rdv_category_image_menu_actions(){
            add_menu_page( 
                __( 'RDV Category Image', 'rdv-category-image' ),
                __( 'RDV Category Image', 'rdv-category-image' ),
                'manage_options', 
                'rdv-category-image', 
                array($this, 'rdv_category_image_menu_seetings'), 
                'dashicons-format-image' 
            );
        }
        
        /*
        * Display settings link in plugins list page
        * @since 1.0.0
        */
        public function rdv_category_image_plugin_page_link($links) {
            $settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=rdv-category-image' ) ) . '">' . esc_html__( 'Settings', 'rdv-category-image' ) . '</a>';
            array_push($links, $settings_link);
            return $links;
        }
        
        /*
        * Render plugin settings page for taxonomy selection
        * @since 1.0.0
        */
        public function rdv_category_image_menu_seetings() {
        ?>
            <div class="rdv-admin-section">
                <div class="rdv-admin-wrapper">
                    <h1>RDV Category Image</h1>
					<div class="rdv-admin-notice">
                        <?php settings_errors( 'rdv_category_image_options' ); ?>
                    </div>
                    <div class="rdv-admin-content">
                        <h3><?php esc_html_e( 'Select categories/taxonomies from the below list and set the category image.', 'rdv-category-image' ); ?></h3>
                        <form method="post" action="options.php" id="rdv_category_image_options_form">
                            <?php 
                                // Capability check for safety
                                if ( ! current_user_can( 'manage_options' ) ) {
                                    wp_die( esc_html__( 'Unauthorized', 'rdv-category-image' ) );
                                }
                            ?>
                            <div class="rdv-admin-fields-row">
                                <?php 
                                    settings_fields( 'rdv_plugin_settings_group' ); 
                                    do_settings_sections( 'rdv_plugin_settings_group' );
                                    $rdv_category_image_options = get_option( 'rdv_category_image_options' );
                                    $remove_taxonomies          = array(
                                        'nav_menu',
                                        'link_category',
                                        'post_format',
                                        'author',
                                        'wp_theme',
                                        'product_type',
                                        'product_visibility',
                                        'product_shipping_class',
                                        'wp_template_part_area',
                                        'wp_pattern_category',
                                        'elementor_library_type',
                                        'elementor_library_category',
                                        'et_code_snippet_type',
                                        'et_tb_item_type',
                                        'layout_category',
                                        'layout_tag',
                                    );
                                    $public_taxonomies          = get_taxonomies( array( 'public' => true, 'show_in_nav_menus' => true ), 'objects' );

                                    foreach ( $public_taxonomies as $tax ) :
                                        if ( in_array( $tax->name, $remove_taxonomies, true ) ) {
                                            continue;
                                        }
                                        ?>
                                        <div class="rdv-admin-field">
                                            <input class="rdv-admin-checkbox" type="checkbox" id="slug_<?php echo esc_attr( $tax->name ); ?>" name="rdv_category_image_options[rdv_cat_img_checked][<?php echo esc_attr( $tax->name ); ?>]" value="<?php echo esc_attr( $tax->name ); ?>" <?php checked( isset( $rdv_category_image_options['rdv_cat_img_checked'][ $tax->name ] ) ); ?> /> 
                                            <label class="rdv-admin-label" for="slug_<?php echo esc_attr( $tax->name ); ?>"><?php echo esc_html( $tax->label . ' (' . $tax->name . ')' ); ?></label>
                                        </div>
                                    <?php 
                                    endforeach;

                                    submit_button(); 
                            ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php
        }
        
        /*
        * Register plugin settings in options table
        * @since 1.0.0
        */        
        public function register_rdv_category_image_plugin_settings(){
            // Save option data with sanitization callback
            register_setting(
                'rdv_plugin_settings_group',
                'rdv_category_image_options',
                array(
                    'sanitize_callback' => array( $this, 'sanitize_settings' ),
                    'type' => 'array',
                    'default' => array(),
                )
            );
        }
        
        /*
        * Sanitize settings input
        * @since 1.1.0
        */
        public function sanitize_settings( $input ) {
            if ( !is_array( $input ) ) {
                return array();
            }
            
            $sanitized = array();
            if ( isset( $input['rdv_cat_img_checked'] ) && is_array( $input['rdv_cat_img_checked'] ) ) {
                // Sanitize each taxonomy name
                $sanitized['rdv_cat_img_checked'] = array_map( 'sanitize_key', $input['rdv_cat_img_checked'] );
            }

            add_settings_error(
                'rdv_category_image_options',
                'rdv_category_image_saved',
                esc_html__( 'Settings saved successfully.', 'rdv-category-image' ),
                'updated'
            );
            
            return $sanitized;
        }

        /*
        * Get enabled taxonomies from plugin settings
        * @since 1.1.1
        */
        private function get_enabled_taxonomies() {
            $rdv_category_image_options = (array) get_option( 'rdv_category_image_options', array() );

            if ( ! empty( $rdv_category_image_options['rdv_cat_img_checked'] ) && is_array( $rdv_category_image_options['rdv_cat_img_checked'] ) ) {
                return array_keys( $rdv_category_image_options['rdv_cat_img_checked'] );
            }

            return array();
        }

        /*
        * Initialize the class and start calling hooks and filters
        * @since 1.0.0
        */
        public function init_rdv_category_image() {
            add_action( 'admin_enqueue_scripts', array( $this, 'rdv_load_media' ) );

            $rdv_categories = $this->get_enabled_taxonomies();

            foreach( $rdv_categories as $category ) {
                add_action( $category . '_add_form_fields', array( $this, 'add_rdv_category_image' ), 10, 2 );
                add_action( $category . '_edit_form_fields', array( $this, 'update_rdv_category_image' ), 10, 2 );
                add_action( 'created_' . $category, array( $this, 'save_rdv_category_image' ), 10, 2 );
                add_action( 'edited_' . $category, array( $this, 'updated_rdv_category_image' ), 10, 2 );
            }
        }

        /*
        * Register taxonomy column filters only on relevant admin screens
        * @since 1.1.1
        */
        public function register_column_filters_conditionally( $screen ) {
            if ( ! is_object( $screen ) || ! isset( $screen->base ) ) {
                return;
            }

            if ( 'edit-tags' !== $screen->base ) {
                return;
            }

            $taxonomy = isset( $screen->taxonomy ) ? sanitize_key( $screen->taxonomy ) : '';
            if ( '' === $taxonomy ) {
                return;
            }

            if ( ! in_array( $taxonomy, $this->get_enabled_taxonomies(), true ) ) {
                return;
            }

            $this->register_taxonomy_column_filters( $taxonomy );
        }

        /*
        * Register taxonomy column filters for Quick Edit AJAX updates
        * @since 1.1.1
        */
        public function register_column_filters_for_ajax() {
            if ( ! wp_doing_ajax() ) {
                return;
            }

            $action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
            if ( 'inline-save-tax' !== $action && 'add-tag' !== $action ) {
                return;
            }

            // Validate core nonces used by taxonomy quick edit and add term AJAX actions.
            $is_inline_save_tax = ( 'inline-save-tax' === $action && false !== check_ajax_referer( 'taxinlineeditnonce', '_inline_edit', false ) );
            $is_add_tag         = ( 'add-tag' === $action && false !== check_ajax_referer( 'add-tag', '_wpnonce_add-tag', false ) );

            if ( ! $is_inline_save_tax && ! $is_add_tag ) {
                return;
            }

            $taxonomy = isset( $_REQUEST['taxonomy'] ) ? sanitize_key( wp_unslash( $_REQUEST['taxonomy'] ) ) : '';
            if ( '' === $taxonomy ) {
                return;
            }

            if ( ! in_array( $taxonomy, $this->get_enabled_taxonomies(), true ) ) {
                return;
            }

            $this->register_taxonomy_column_filters( $taxonomy );
        }

        /*
        * Attach taxonomy list column filters
        * @since 1.1.1
        */
        private function register_taxonomy_column_filters( $taxonomy ) {
            $taxonomy = sanitize_key( $taxonomy );
            if ( '' === $taxonomy ) {
                return;
            }

            add_filter( 'manage_edit-' . $taxonomy . '_columns', array( $this, 'rdv_categories_column_image' ), 5 );
            add_filter( 'manage_' . $taxonomy . '_custom_column', array( $this, 'rdv_categories_column_image_field' ), 5, 3 );
            add_action( 'quick_edit_custom_box', array( $this, 'rdv_categories_column_image_quick_edit' ), 10, 3 );
        }

        /*
        * Load WP media script for image selection 
        * @since 1.0.0
        */
        public function rdv_load_media( $hook ) {
            $is_plugin_page   = ( strpos( (string) $hook, 'rdv-category-image' ) !== false );
            $is_taxonomy_page = in_array( $hook, array( 'edit-tags.php', 'term.php' ), true );

            if ( ! $is_plugin_page && ! $is_taxonomy_page ) {
                return;
            }

            if ( $is_taxonomy_page ) {
                $screen = get_current_screen();
                $taxonomy = ( $screen && isset( $screen->taxonomy ) ) ? sanitize_key( $screen->taxonomy ) : '';
                if ( ! in_array( $taxonomy, $this->get_enabled_taxonomies(), true ) ) {
                    return;
                }
            }

            wp_enqueue_media();
        }

        /*
        * Add a form field in the new category page
        * @since 1.0.0
        */
        public function add_rdv_category_image ( $taxonomy ) { ?>
            <div class="form-field term-group rdv-cat-img-fields rdv-cat-img-new rdv-cat-img-row">
                <label class="rdv-label"><?php esc_html_e('Category Image', 'rdv-category-image'); ?></label>
                <?php wp_nonce_field( 'rdv_cat_image_action', 'rdv_cat_image_nonce' ); ?>
                <input type="hidden" class="rdv-category-image-id" name="rdv_category_image_id" value="">
                <div id="rdv_category_thumbnail_new" class="rdv-category-thumbnail">
                    <img src="<?php echo esc_url( $this->rdv_image_placeholder ); ?>" width="100" />
                    <input class="rdv-image-placeholder-input" type="hidden" value="<?php echo esc_url( $this->rdv_image_placeholder ); ?>">
                </div>
                <div class="rdv-ci-buttons">
                    <input type="button" class="button button-secondary rdv_cat_tax_media_button" value="<?php esc_attr_e( 'Add Image', 'rdv-category-image' ); ?>" data-label-add="<?php esc_attr_e( 'Add Image', 'rdv-category-image' ); ?>" data-label-change="<?php esc_attr_e( 'Change Image', 'rdv-category-image' ); ?>" />
                    <input type="button" class="button button-secondary rdv_cat_tax_media_remove" value="<?php esc_attr_e( 'Remove Image', 'rdv-category-image' ); ?>" />
                </div>
            </div>
        <?php
        }

        /*
        * Save the form field
        * @since 1.0.0
        */
        public function save_rdv_category_image ( $term_id, $tt_id ) {
            // Capability check
            if ( ! current_user_can( 'manage_categories' ) ) {
                return;
            }
            // Nonce verification
            $nonce = isset( $_POST['rdv_cat_image_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['rdv_cat_image_nonce'] ) ) : '';
            if ( ! wp_verify_nonce( $nonce, 'rdv_cat_image_action' ) ) {
                return;
            }
            $raw_image_id = isset( $_POST['rdv_category_image_id'] ) ? sanitize_text_field( wp_unslash( $_POST['rdv_category_image_id'] ) ) : '';
            $image_id     = absint( $raw_image_id );
            if ( $image_id > 0 ) {
                add_term_meta( $term_id, 'rdv_category_image_id', $image_id, true );
            }
        }

        /*
        * Edit the form field
        * @since 1.0.0
        * Category Image Shortcode 
        * @since 1.1.0
        */
        public function update_rdv_category_image ( $term, $taxonomy ) { ?>
            <tr class="form-field term-group-wrap rdv-cat-img-edit">
                <th scope="row">
                    <label class="rdv-label"><?php esc_html_e( 'Edit Category Image', 'rdv-category-image' ); ?></label>
                </th>
                <td class="rdv-cat-img-row">
                    <?php 
                    $image_id = get_term_meta ( $term -> term_id, 'rdv_category_image_id', true ); 
                    $size = 'thumbnail';
                    $image_src = wp_get_attachment_image_src( $image_id, $size );
                    $image_meta = wp_get_attachment_metadata( $image_id );
                    $available_sizes = array( 'full' );

                    if ( is_array( $image_meta ) && ! empty( $image_meta['sizes'] ) && is_array( $image_meta['sizes'] ) ) {
                        $available_sizes = array_merge( $available_sizes, array_keys( $image_meta['sizes'] ) );
                    }

                    $available_sizes = array_values( array_unique( array_map( 'sanitize_key', $available_sizes ) ) );
                    ?>
                    <?php wp_nonce_field( 'rdv_cat_image_action', 'rdv_cat_image_nonce' ); ?>
                    <input type="hidden" class="rdv-category-image-id" name="rdv_category_image_id" value="<?php echo esc_attr( $image_id ); ?>">
                    <div id="rdv_category_thumbnail_edit" class="rdv-category-thumbnail">
                        <img src="<?php  if ( $image_id && is_array( $image_src ) && isset( $image_src[0] ) ) { echo esc_url( $image_src[0] ); } else {echo esc_url( $this->rdv_image_placeholder );} ?>" />
                        <input type="hidden" class="rdv-image-placeholder-input"  value="<?php echo esc_url( $this->rdv_image_placeholder ); ?>">
                    </div>

                    <div class="rdv-ci-buttons">
                        <input type="button" class="button button-secondary rdv_cat_tax_media_button" value="<?php esc_attr_e( 'Change Image', 'rdv-category-image' ); ?>" data-label-add="<?php esc_attr_e( 'Add Image', 'rdv-category-image' ); ?>" data-label-change="<?php esc_attr_e( 'Change Image', 'rdv-category-image' ); ?>" />
                        <input type="button" class="button button-secondary rdv_cat_tax_media_remove" value="<?php esc_attr_e( 'Remove Image', 'rdv-category-image' ); ?>" />
                    </div>
                </td>
            </tr>
            <?php if(!empty($image_src[0])) {
                $sizes = get_intermediate_image_sizes();
                $term_id = $term -> term_id;
                $unique_id = 'term_' . $term_id;
            ?>
            <tr class="form-field term-group-wrap rdv-cat-img-size">
                <th><?php esc_html_e( 'Category Image Size', 'rdv-category-image' ); ?></th>
                <td>
                    <select class="select-category-thumbnail" data-term-id="<?php echo esc_attr( $term_id ); ?>" id="select-<?php echo esc_attr( $unique_id ); ?>" name="select_category_thumbnail">
                        <option value="" data-available="1"><?php echo esc_html( esc_html__( 'Default - Full', 'rdv-category-image' ) . $this->format_image_size_dimensions( isset( $image_meta['width'] ) ? absint( $image_meta['width'] ) : 0, isset( $image_meta['height'] ) ? absint( $image_meta['height'] ) : 0 ) ); ?></option>
                        <?php foreach ( $sizes as $size ) : ?>
                            <?php $is_available = in_array( $size, $available_sizes, true ); ?>
                            <option value="<?php echo esc_attr( $size ); ?>" data-available="<?php echo $is_available ? '1' : '0'; ?>" <?php disabled( ! $is_available ); ?>><?php echo $is_available ? '' : '✕ '; ?><?php echo esc_html( $this->get_image_size_option_label( $size, $image_meta ) ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr class="form-field term-group-wrap rdv-cat-img-shortcode">
                <th><?php esc_html_e( 'Category Image Shortcode', 'rdv-category-image' ); ?></th>
                <td>
                    <div class="rdv-category-image-shortcode">
                        <span class="rdv-copy-text" id="category-shortcode-<?php echo esc_attr( $unique_id ); ?>" aria-live="polite" tabindex="0" role="button" data-tip-copy="<?php esc_attr_e( 'Click to copy', 'rdv-category-image' ); ?>" data-tip-copied="<?php esc_attr_e( 'Copied!', 'rdv-category-image' ); ?>">
                            [rdv_category_image term_id="<?php echo esc_attr( $term_id ); ?>"]
                        </span>
                    </div>
                </td>
            </tr>
         <?php
            }
        }
        
        /*
        * Quick Edit category image field
        * @since 1.1.2
        */
        public function rdv_categories_column_image_quick_edit( $column_name, $screen, $taxonomy = '' ) {
            if ( 'rdv_category_image' !== $column_name ) {
                return;
            }

            if ( ! in_array( $taxonomy, $this->get_enabled_taxonomies(), true ) ) {
                return;
            }
            ?>
            <fieldset class="inline-edit-col-left rdv-cat-img-quick-edit-fieldset">
                <div class="inline-edit-col rdv-cat-img-row">
                    <span class="title inline-edit-legend"><?php esc_html_e( 'Category Image', 'rdv-category-image' ); ?></span>
                    <div class="rdv-cat-img-quick-edit-wrap">
                        <?php wp_nonce_field( 'rdv_cat_image_action', 'rdv_cat_image_nonce' ); ?>
                        <input type="hidden" class="rdv-category-image-id" name="rdv_category_image_id" value="" />
                        <div class="rdv-category-thumbnail">
                            <img class="rdv-category-image-thumb" src="<?php echo esc_url( $this->rdv_image_placeholder ); ?>" width="100" />
                            <input type="hidden" class="rdv-image-placeholder-input" value="<?php echo esc_url( $this->rdv_image_placeholder ); ?>" />
                        </div>
                        <div class="rdv-ci-buttons">
                            <input type="button" class="button button-secondary rdv_cat_tax_media_button" value="<?php esc_attr_e( 'Add Image', 'rdv-category-image' ); ?>" data-label-add="<?php esc_attr_e( 'Add Image', 'rdv-category-image' ); ?>" data-label-change="<?php esc_attr_e( 'Change Image', 'rdv-category-image' ); ?>" />
                            <input type="button" class="button button-secondary rdv_cat_tax_media_remove" value="<?php esc_attr_e( 'Remove Image', 'rdv-category-image' ); ?>" style="display:none;" />
                        </div>
                    </div>
                </div>
            </fieldset>
            <?php
        }

        /*
        * Update the form field value
        * @since 1.0.0
        */
        public function updated_rdv_category_image ( $term_id, $tt_id ) {
            // Capability check
            if ( ! current_user_can( 'manage_categories' ) ) {
                return;
            }
            // Nonce verification: accept either our form nonce or WP core inline-edit nonce
            $nonce                 = isset( $_POST['rdv_cat_image_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['rdv_cat_image_nonce'] ) ) : '';
            $is_valid_custom_nonce = wp_verify_nonce( $nonce, 'rdv_cat_image_action' );
            $is_valid_quick_edit   = ( wp_doing_ajax() && isset( $_REQUEST['action'] ) && 'inline-save-tax' === $_REQUEST['action'] && false !== check_ajax_referer( 'taxinlineeditnonce', '_inline_edit', false ) );

            if ( ! $is_valid_custom_nonce && ! $is_valid_quick_edit ) {
                return;
            }

            $raw_image_id = isset( $_POST['rdv_category_image_id'] ) ? sanitize_text_field( wp_unslash( $_POST['rdv_category_image_id'] ) ) : null;

            // Update meta from edit page or quick edit
            if ( null !== $raw_image_id && '' !== $raw_image_id ) {
                $image_id = absint( $raw_image_id );
                if ( $image_id > 0 ) {
                    update_term_meta ( $term_id, 'rdv_category_image_id', $image_id );
                }
            } elseif ( '' === $raw_image_id ) {
                if ( metadata_exists( 'term', $term_id, 'rdv_category_image_id' ) ) {
                    update_term_meta ( $term_id, 'rdv_category_image_id', '' );
                }
            }
        }

        /*
        * Add column in category page
        * @since 1.0.0
        */
        public function rdv_categories_column_image( $columns ) {
            $columns['rdv_category_image'] = esc_html__( 'Image', 'rdv-category-image' );
            return $columns;
        }
        
        /*
        * Display images in category list page
        * @since 1.0.0
        */
        public function rdv_categories_column_image_field( $value, $column_name, $term_id ) {
            if ( 'rdv_category_image' === $column_name ) {
                $size      = 'thumbnail';
                $image_id  = absint( get_term_meta( $term_id, 'rdv_category_image_id', true ) );
                $image_url = $image_id ? wp_get_attachment_image_url( $image_id, $size ) : '';

                $html  = '<div class="rdv-category-image-wrapper" data-image-id="' . esc_attr( $image_id ? $image_id : '' ) . '" data-image-url="' . esc_url( $image_url ) . '">';
                if ( $image_id && $image_url ) {
                    $html .= '<img class="rdv-category-image-thumb" src="' . esc_url( $image_url ) . '" width="50" height="50" />';
                } else {
                    $html .= '<img class="rdv-category-image-placeholder" src="' . esc_url( $this->rdv_image_placeholder ) . '" width="50" height="50" />';
                }
                $html .= '</div>';

                return $html;
            }

            return $value;
        }

    } // RDV_Category_Image end
    RDV_Category_Image::get_instance();
}  // RDV_Category_Image if exist end.
?>