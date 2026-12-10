<?php
/**
 * Essenza Furniture - Instant AJAX Live Product Search Endpoint
 *
 * @package Essenza_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handle wp_ajax_essenza_live_search & wp_ajax_nopriv_essenza_live_search
 */
function essenza_handle_live_search(): void {
    $nonce = isset( $_REQUEST['nonce'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) ) : '';
    if ( ! wp_verify_nonce( $nonce, 'essenza_live_search_nonce' ) ) {
        wp_send_json_error( [ 'message' => __( 'Invalid search token.', 'essenza-theme' ) ], 403 );
    }

    $query_str = isset( $_REQUEST['q'] ) ? trim( sanitize_text_field( wp_unslash( $_REQUEST['q'] ) ) ) : '';
    if ( mb_strlen( $query_str ) < 2 ) {
        wp_send_json_success( [
            'query'   => $query_str,
            'results' => [],
            'all_url' => home_url( '/' ),
        ] );
    }

    $limit = 6;
    $matched_ids = [];

    // 1. Standard WP_Query search across title, short description (post_excerpt), and content
    $text_q = new WP_Query( [
        'post_type'              => 'product',
        'post_status'            => 'publish',
        'posts_per_page'         => $limit,
        's'                      => $query_str,
        'fields'                 => 'ids',
        'no_found_rows'          => true,
        'update_post_meta_cache' => false,
        'update_post_term_cache' => false,
    ] );
    if ( ! empty( $text_q->posts ) ) {
        $matched_ids = array_merge( $matched_ids, $text_q->posts );
    }

    // 2. SKU match if fewer than $limit matches so far
    if ( count( $matched_ids ) < $limit ) {
        $sku_q = new WP_Query( [
            'post_type'              => 'product',
            'post_status'            => 'publish',
            'posts_per_page'         => $limit,
            'fields'                 => 'ids',
            'no_found_rows'          => true,
            'post__not_in'           => $matched_ids ?: [ 0 ],
            'meta_query'             => [
                [
                    'key'     => '_sku',
                    'value'   => $query_str,
                    'compare' => 'LIKE',
                ],
            ],
        ] );
        if ( ! empty( $sku_q->posts ) ) {
            $matched_ids = array_merge( $matched_ids, $sku_q->posts );
        }
    }

    // 3. Category name match if fewer than $limit matches so far
    if ( count( $matched_ids ) < $limit ) {
        $cat_terms = get_terms( [
            'taxonomy'   => 'product_cat',
            'hide_empty' => true,
            'name__like' => $query_str,
            'fields'     => 'ids',
            'number'     => 5,
        ] );
        if ( ! is_wp_error( $cat_terms ) && ! empty( $cat_terms ) ) {
            $cat_q = new WP_Query( [
                'post_type'      => 'product',
                'post_status'    => 'publish',
                'posts_per_page' => $limit,
                'fields'         => 'ids',
                'no_found_rows'  => true,
                'post__not_in'   => $matched_ids ?: [ 0 ],
                'tax_query'      => [
                    [
                        'taxonomy' => 'product_cat',
                        'field'    => 'term_id',
                        'terms'    => $cat_terms,
                    ],
                ],
            ] );
            if ( ! empty( $cat_q->posts ) ) {
                $matched_ids = array_merge( $matched_ids, $cat_q->posts );
            }
        }
    }

    $matched_ids = array_slice( array_values( array_unique( array_map( 'intval', $matched_ids ) ) ), 0, $limit );
    $results     = [];

    foreach ( $matched_ids as $pid ) {
        $product = wc_get_product( $pid );
        if ( ! $product || ! $product->is_visible() ) {
            continue;
        }

        $thumb_id  = $product->get_image_id();
        $thumb_url = $thumb_id ? wp_get_attachment_image_url( $thumb_id, 'woocommerce_thumbnail' ) : '';
        if ( ! $thumb_url ) {
            $thumb_url = wc_placeholder_img_src( 'woocommerce_thumbnail' );
        }

        $origin_raw = get_post_meta( $pid, '_essenza_origin_type', true )
            ?: get_post_meta( $pid, '_essenza_origin_source', true )
            ?: 'in_house';

        $origin_label = match ( $origin_raw ) {
            'overseas_import', 'import'           => __( 'Overseas Import', 'essenza-theme' ),
            'external_supplier', 'local_supplier' => __( 'External Supplier', 'essenza-theme' ),
            default                               => __( 'In Stock — Sydney Warehouse', 'essenza-theme' ),
        };

        $price_html = $product->get_price_html();
        if ( empty( $price_html ) ) {
            $price_html = '<span class="essenza-price-poa">' . esc_html__( 'Request Quote', 'essenza-theme' ) . '</span>';
        }

        $results[] = [
            'id'           => $pid,
            'title'        => html_entity_decode( $product->get_name(), ENT_QUOTES, 'UTF-8' ),
            'url'          => get_permalink( $pid ),
            'thumbnail'    => $thumb_url,
            'price_html'   => wp_kses_post( $price_html ),
            'origin_label' => $origin_label,
            'origin_key'   => esc_attr( $origin_raw ),
            'sku'          => $product->get_sku(),
        ];
    }

    wp_send_json_success( [
        'query'   => $query_str,
        'results' => $results,
        'all_url' => add_query_arg(
            [
                's'         => $query_str,
                'post_type' => 'product',
            ],
            home_url( '/' )
        ),
    ] );
}
add_action( 'wp_ajax_essenza_live_search', 'essenza_handle_live_search' );
add_action( 'wp_ajax_nopriv_essenza_live_search', 'essenza_handle_live_search' );
