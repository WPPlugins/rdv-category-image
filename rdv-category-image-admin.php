<?php
/**
 * RDV Category Image: Admin page
 **/

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'RDVCategoryImage' ) ) {
    
    class RDVCategoryImage {
        
        private static $instance = null;
        
        public $rdv_image_placeholder;
        public $rdv_category_image_version = '1.1.0';
        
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
            // This action load all custom categories in function init()
            add_action('init', array($this, 'init_rdv_category_image'), 99);
            
            $this->rdv_image_placeholder = $this->get_placeholder_image_url();
            
            add_action('admin_menu', array($this,'rdv_category_image_menu_actions'));
            add_action('admin_init', array($this,'register_rdv_category_image_plugin_settings'));
            
            // Settings page link in plugins list
            add_filter('plugin_action_links_rdv-category-image/rdv-category-image.php', array($this, 'rdv_category_image_plugin_page_link'));
            
            // Load admin css/scripts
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
        * Load admin css/scripts
        * @since 1.0.0
        */
        public function rdv_load_admin_styles_scripts() {
            wp_enqueue_style( 'rdv-category-image-admin-style', plugin_dir_url( __FILE__ ) . 'css/style.css', false, $this->rdv_category_image_version );
            wp_enqueue_script( 'rdv-category-image-admin-script', plugin_dir_url( __FILE__ )  . 'js/script.js', array(), $this->rdv_category_image_version, true );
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
                'administrator', 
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
            $settings_link = '<a href="admin.php?page=rdv-category-image">Settings</a>';
            array_push($links, $settings_link);
            return $links;
        }
        
        /*
        * Save settings to displaty category image field on taxonomies
        * @since 1.0.0
        */
        public function rdv_category_image_menu_seetings() {
        ?>
            <div class="rdv-admin-section">
                <div class="rdv-admin-wrapper">
                    <h1>RDV Category Image</h1>
					<div class="rdv-admin-notice">
                        <?php settings_errors(); ?>
                    </div>
                    <div class="rdv-admin-content">
                        <h3>Select categories/taxonomies from the below list and set the category image.</h3>
                        <form method="post" action="options.php" id="rdv_category_image_options_form">
                            <?php 
                                // Capability check for safety
                                if ( ! current_user_can( 'manage_options' ) ) {
                                    wp_die( esc_html__( 'Unauthorized', 'rdv-category-image' ) );
                                }
                                // Nonce for settings save
                                wp_nonce_field( 'rdv_category_image_settings', 'rdv_category_image_settings_nonce' );
                            ?>
                            <div class="rdv-admin-fields-row">
                                <?php 
                                    settings_fields( 'rdv_plugin_settings_group' ); 
                                    do_settings_sections( 'rdv_plugin_settings_group' );
                                    $rdv_category_image_options = get_option('rdv_category_image_options');
									$remove_taxonomies = ['nav_menu','link_category','post_format','author','wp_theme','product_type','product_visibility','product_shipping_class','wp_template_part_area','wp_pattern_category','elementor_library_type','elementor_library_category','et_code_snippet_type','et_tb_item_type','layout_category','layout_tag'];
                                    foreach (get_taxonomies($args = array('public' => true, 'show_in_nav_menus' => true), $output = 'objects') as $tax) : if (in_array($tax->name, $remove_taxonomies)) continue; ?>
                                        <div class="rdv-admin-field">
                                            <input class="rdv-admin-checkbox" type="checkbox" id="slug_<?php echo esc_attr( $tax->name ); ?>" name="rdv_category_image_options[rdv_cat_img_checked][<?php echo esc_attr( $tax->name ); ?>]" value="<?php echo esc_attr( $tax->name ); ?>" <?php checked(isset($rdv_category_image_options['rdv_cat_img_checked'][$tax->name])); ?> /> 
                                            <label class="rdv-admin-label" for="slug_<?php echo esc_attr( $tax->name ); ?>"> <?php echo esc_html( $tax->label ). ' (' .esc_html( $tax->name ). ')'; ?></label>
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
        * Register settings in optipns table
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
            
            return $sanitized;
        }

        /*
        * Initialize the class and start calling hooks and filters
        * @since 1.0.0
        */
        public function init_rdv_category_image() {
            add_action( 'admin_enqueue_scripts', array( $this, 'rdv_load_media' ) );

            // Ensure $rdv_category_image_options is always an array to prevent undefined index warnings
            $rdv_category_image_options = (array) get_option( 'rdv_category_image_options', array() );

            $rdv_categories = array();
            if ( ! empty( $rdv_category_image_options['rdv_cat_img_checked'] ) && is_array( $rdv_category_image_options['rdv_cat_img_checked'] ) ) {
                // stored as associative array
                $rdv_categories = array_keys( $rdv_category_image_options['rdv_cat_img_checked'] );
            }

            foreach( $rdv_categories as $category ) {
                if( !empty( $rdv_category_image_options ) ) {
                    if( array_key_exists( 'rdv_cat_img_checked', $rdv_category_image_options ) ) {
                        $rdv_category_image_options_arr = $rdv_category_image_options['rdv_cat_img_checked'];
                        if( array_key_exists( $category, $rdv_category_image_options_arr ) ){
                            add_action( $category . '_add_form_fields', array( $this, 'add_rdv_category_image' ), 10, 2 );
                            add_action( $category . '_edit_form_fields', array( $this, 'update_rdv_category_image' ), 10, 2 );
                            add_action( 'created_' . $category, array( $this, 'save_rdv_category_image' ), 10, 2 );
                            add_action( 'edited_' . $category, array( $this, 'updated_rdv_category_image' ), 10, 2 );
                            add_filter( 'manage_edit-' . $category.'_columns', array( $this, 'rdv_categories_column_image'), 5 );
                            add_filter( 'manage_' . $category.'_custom_column', array( $this, 'rdv_categories_column_image_field' ), 5, 3 );
                        }
                    }
                }
            }
        }

        /*
        * Load WP media script for image selection 
        * @since 1.0.0
        */
        public function rdv_load_media() {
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
                    <img src="<?php echo esc_url( $this->rdv_image_placeholder ); ?>" width="100px" />
                    <input class="rdv-image-placeholder-input" type="hidden" value="<?php echo esc_url( $this->rdv_image_placeholder ); ?>">
                </div>
                <div class="rdv-ci-buttons">
                    <input type="button" class="button button-secondary rdv_cat_tax_media_button" id="rdv_cat_tax_media_button" name="rdv_cat_tax_media_button" value="<?php esc_attr_e( 'Add Image', 'rdv-category-image' ); ?>" />
                    <input type="button" class="button button-secondary rdv_cat_tax_media_remove" id="rdv_cat_tax_media_remove" name="rdv_cat_tax_media_remove" value="<?php esc_attr_e( 'Remove Image', 'rdv-category-image' ); ?>" />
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
            if ( isset( $_POST['rdv_category_image_id'] ) ){
                $image_id = intval( $_POST['rdv_category_image_id'] );
                if ( $image_id > 0 ) {
                    add_term_meta( $term_id, 'rdv_category_image_id', $image_id, true );
                }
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
                    ?>
                    <?php wp_nonce_field( 'rdv_cat_image_action', 'rdv_cat_image_nonce' ); ?>
                    <input type="hidden" class="rdv-category-image-id" name="rdv_category_image_id" value="<?php echo esc_attr( $image_id ); ?>">
                    <div id="rdv_category_thumbnail_edit" class="rdv-category-thumbnail">
                        <img src="<?php  if ( $image_id && is_array( $image_src ) && isset( $image_src[0] ) ) { echo esc_url( $image_src[0] ); } else {echo esc_url( $this->rdv_image_placeholder );} ?>" />
                        <input type="hidden" class="rdv-image-placeholder-input"  value="<?php echo esc_url( $this->rdv_image_placeholder ); ?>">
                    </div>

                    <div class="rdv-ci-buttons">
                        <input type="button" class="button button-secondary rdv_cat_tax_media_button" id="rdv_cat_tax_media_button" name="rdv_cat_tax_media_button" value="<?php esc_attr_e( 'Add Image', 'rdv-category-image' ); ?>" />
                        <input type="button" class="button button-secondary rdv_cat_tax_media_remove" id="rdv_cat_tax_media_remove" name="rdv_cat_tax_media_remove" value="<?php esc_attr_e( 'Remove Image', 'rdv-category-image' ); ?>" />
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
                        <option value="">Default - Full</option>
                        <?php foreach ( $sizes as $size ) : ?>
                            <option value="<?php echo esc_attr( $size ); ?>">
                                <?php echo esc_html( ucfirst( $size ) ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr class="form-field term-group-wrap rdv-cat-img-shortcode">
                <th><?php esc_html_e( 'Category Image Shortcode', 'rdv-category-image' ); ?></th>
                <td>
                    <div class="rdv-category-image-shortcode">
                        <span class="rdv-copy-text" id="category-shortcode-<?php echo esc_attr( $unique_id ); ?>" aria-live="polite">
                            [rdv_category_image term_id="<?php echo esc_attr( $term_id ); ?>"]
                        </span>
                    </div>
                </td>
            </tr>
         <?php
            }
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
            // Nonce verification
            $nonce = isset( $_POST['rdv_cat_image_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['rdv_cat_image_nonce'] ) ) : '';
            if ( ! wp_verify_nonce( $nonce, 'rdv_cat_image_action' ) ) {
                return;
            }
            // Update meta from individual edit page
            if( isset( $_POST['rdv_category_image_id'] ) && $_POST['rdv_category_image_id'] !== '' ){
                $image_id = intval( $_POST['rdv_category_image_id'] );
                if ( $image_id > 0 ) {
                    update_term_meta ( $term_id, 'rdv_category_image_id', $image_id );
                }
            } elseif ( isset( $_POST['rdv_category_image_id'] ) && $_POST['rdv_category_image_id'] === '' ) {
                if ( metadata_exists( 'term', $term_id, 'rdv_category_image_id' ) ) {
                    update_term_meta ( $term_id, 'rdv_category_image_id', '' );
                }
            }
        }

        /*
        * Add column in category page
        * @since 1.0.0
        */
        function rdv_categories_column_image( $columns ) {
            $columns['rdv_category_image'] = esc_html__( 'Image', 'rdv-category-image' );
            return $columns;
        }
        
        /*
        * Dispay images in category page
        * @since 1.0.0
        */
        function rdv_categories_column_image_field( $value, $column_name, $term_id ) {
            if($column_name == 'rdv_category_image') {
                ?>
                <?php 
                $size = 'thumbnail';
                $image_id = get_term_meta ( $term_id, 'rdv_category_image_id', true ); 
                $image_src = wp_get_attachment_image_src( $image_id, $size );
                $image_url = wp_get_attachment_image_url( $image_id, $size );
                ?>
                <div class="rdv-category-image-wrapper">
                    <?php if ( $image_id ) { ?>
                        <img class="rdv-category-image-thumb" src="<?php echo esc_url( $image_url ); ?>" width="50" height="50" >
                    <?php } else { ?>
                        <img class="rdv-category-image-placeholder" src="<?php echo esc_url( $this->rdv_image_placeholder ); ?>" width="50" height="50" >
                </div>
                <?php
                    }
            }
        }
    } // RDVCategoryImage end
    RDVCategoryImage::get_instance();
}  // RDVCategoryImage if exist end.
?>