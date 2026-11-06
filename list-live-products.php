<?php
require_once __DIR__ . '/wp-load.php';

$query = new WP_Query( [
    'post_type'      => 'product',
    'posts_per_page' => 15,
    'orderby'        => 'ID',
    'order'          => 'DESC',
] );

echo "LIVE WOOCOMMERCE CATALOG INVENTORY:\n";
echo str_repeat( '=', 85 ) . "\n";
printf( "%-4s | %-32s | %-14s | %-10s | %-10s\n", "ID", "Product Title", "SKU", "Origin", "Price" );
echo str_repeat( '-', 85 ) . "\n";

while ( $query->have_posts() ) {
    $query->the_post();
    $pid    = get_the_ID();
    $p_obj  = wc_get_product( $pid );
    $origin = get_post_meta( $pid, '_essenza_origin_type', true ) ?: 'in_house';
    $sku    = $p_obj ? $p_obj->get_sku() : '';
    $price  = $p_obj ? $p_obj->get_price() : 0;

    printf( "%-4d | %-32s | %-14s | %-10s | $%-9.2f\n",
        $pid,
        substr( get_the_title(), 0, 32 ),
        $sku ?: '—',
        $origin,
        floatval( $price )
    );
}
echo str_repeat( '=', 85 ) . "\n";
exit(0);
