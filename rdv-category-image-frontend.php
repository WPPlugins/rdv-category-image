<?php
/**
 * RDV Category Image: Frontend display
 **/

/*
* Category image shortcode
* @since 1.0.0
*/

if ( ! defined( 'ABSPATH' ) ) {
    return;
}

add_shortcode('rdv_category_image', 'rdv_category_thumbnail_shortcode');
function rdv_category_thumbnail_shortcode($atts) {
    $atts = shortcode_atts(
            array(
                'term_id' => '',
                'size'    => '',
                'class'   => '',
                'alt'     => null,
                'link'    => '',
                'target'  => '',
                'source'  => '',
            ), $atts, 'rdv_category_image' );

    $category_id = isset( $atts['term_id'] ) ? wp_unslash( $atts['term_id'] ) : '';
    $category_thumbnail = isset( $atts['size'] ) ? sanitize_key( wp_unslash( $atts['size'] ) ) : '';

    if ( '' === $category_thumbnail ) {
        $size = 'full';
    } else {
        $size = $category_thumbnail;
    }

    if ( ! empty( $category_id ) && 'current-page' !== $category_id ) {
        $term_id = absint( $category_id );
    } elseif ( is_archive() ) {
        $term_object = get_queried_object();
        $term_id     = ( $term_object && isset( $term_object->term_id ) ) ? absint( $term_object->term_id ) : 0;
    } else {
        $term_id = 0;
    }

    $source   = sanitize_key( wp_unslash( $atts['source'] ) );
    $image_id = rdv_category_image_get_image_id( $term_id, $source );
    if ( $image_id <= 0 ) {
        // Keep a predictable empty return value when there is no valid image.
        return '';
    }

    // Optional image attributes (since 1.1.3).
    $attr = array();

    $extra_classes = rdv_category_image_sanitize_classes( $atts['class'] );
    if ( '' !== $extra_classes ) {
        // Keep the core classes and add the custom ones after them.
        $attr['class'] = 'attachment-' . $size . ' size-' . $size . ' ' . $extra_classes;
    }

    if ( null !== $atts['alt'] ) {
        $attr['alt'] = sanitize_text_field( wp_unslash( $atts['alt'] ) );
    }

    $taxonomy_image = wp_get_attachment_image( $image_id, $size, false, $attr );

    if ( '' !== $taxonomy_image && rdv_category_image_is_truthy( $atts['link'] ) ) {
        $term_link = get_term_link( get_term( $term_id ) );
        if ( is_string( $term_link ) && '' !== $term_link ) {
            // Link target: only _blank (new tab) is added; anything else keeps the same tab.
            $target_attr = ( '_blank' === strtolower( trim( (string) $atts['target'] ) ) ) ? ' target="_blank" rel="noopener noreferrer"' : '';
            $taxonomy_image = '<a class="rdv-ci-image-link rdv-ci-term-' . absint( $term_id ) . '" href="' . esc_url( $term_link ) . '"' . $target_attr . '>' . $taxonomy_image . '</a>';
        }
    }

    return $taxonomy_image;
}

/*
* Get the image ID for a term
* $source '' = RDV Category Image (default), 'woocommerce' = WooCommerce product category thumbnail
* @since 1.1.3
*/
if ( ! function_exists( 'rdv_category_image_get_image_id' ) ) {
    function rdv_category_image_get_image_id( $term_id, $source = '' ) {
        $term_id = absint( $term_id );
        if ( $term_id <= 0 ) {
            return 0;
        }

        if ( 'woocommerce' === $source ) {
            $term     = get_term( $term_id );
            $image_id = ( $term && ! is_wp_error( $term ) && 'product_cat' === $term->taxonomy ) ? absint( get_term_meta( $term_id, 'thumbnail_id', true ) ) : 0;
        } else {
            $image_id = absint( get_term_meta( $term_id, 'rdv_category_image_id', true ) );
        }

        if ( $image_id > 0 && wp_attachment_is_image( $image_id ) ) {
            return $image_id;
        }

        return 0;
    }
}

/*
* Sanitize a space separated list of CSS classes
* @since 1.1.3
*/
if ( ! function_exists( 'rdv_category_image_sanitize_classes' ) ) {
    function rdv_category_image_sanitize_classes( $classes ) {
        $classes = preg_split( '/\s+/', (string) $classes, -1, PREG_SPLIT_NO_EMPTY );
        $classes = array_filter( array_map( 'sanitize_html_class', $classes ) );
        return implode( ' ', array_unique( $classes ) );
    }
}

/*
* Read a yes/no shortcode attribute
* @since 1.1.3
*/
if ( ! function_exists( 'rdv_category_image_is_truthy' ) ) {
    function rdv_category_image_is_truthy( $value ) {
        return in_array( strtolower( trim( (string) $value ) ), array( '1', 'yes', 'true', 'on' ), true );
    }
}

/*
* Category image template tag (echo or return)
* @since 1.0.0
*/
if ( ! function_exists( 'rdv_category_image' ) ) {
    function rdv_category_image($term_id = null, $size = 'full', $attr = null, $echo = true) {
        if ( ! $term_id ) {
            if ( is_category() ) {
                $term_id = get_query_var('cat');
            } elseif ( is_tag() ) {
                $term_id = get_query_var('tag_id');
            } elseif ( is_tax() ) {
                $current_term = get_term_by( 'slug', get_query_var( 'term' ), get_query_var( 'taxonomy' ) );
                if ( $current_term && ! is_wp_error( $current_term ) ) {
                    $term_id = $current_term->term_id;
                }
            }
        }

        $image_id = rdv_category_image_get_image_id( $term_id );
        if ( $image_id > 0 ) {
            $taxonomy_image = wp_get_attachment_image( $image_id, $size, false, $attr );
        } else {
            // Keep a predictable empty return value when there is no valid image.
            $taxonomy_image = '';
        }

        if ( $echo ) {
            echo $taxonomy_image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_get_attachment_image output is safe HTML
        } else {
            return $taxonomy_image;
        }
    }
}

/*
* Category image URL helper
* @since 1.0.0
*/
if ( ! function_exists( 'rdv_category_image_url' ) ) {
    function rdv_category_image_url($term_id = null, $size = 'full') {
        if ( ! $term_id ) {
            if ( is_category() ) {
                $term_id = get_query_var('cat');
            } elseif ( is_tag() ) {
                $term_id = get_query_var('tag_id');
            } elseif ( is_tax() ) {
                $current_term = get_term_by( 'slug', get_query_var( 'term' ), get_query_var( 'taxonomy' ) );
                if ( $current_term && ! is_wp_error( $current_term ) ) {
                    $term_id = $current_term->term_id;
                }
            }
        }

        $image_id = rdv_category_image_get_image_id( $term_id );
        if ( $image_id > 0 ) {
            $image_url = wp_get_attachment_image_url( $image_id, $size, false );
            $taxonomy_image_url = $image_url ? $image_url : '';
        } else {
            // Keep a predictable empty return value when there is no valid image.
            $taxonomy_image_url = '';
        }
        return $taxonomy_image_url; 
    }
}