<?php
/**
 * Essenza Furniture - Custom Product Card Loop
 *
 * @package Essenza_Theme
 * @see     https://woocommerce.com/document/template-structure/
 */

defined( 'ABSPATH' ) || exit;

global $product;

// Ensure visibility
if ( empty( $product ) || ! $product->is_visible() ) {
    return;
}

$product_id = $product->get_id();
$permalink  = get_permalink( $product_id );
$title      = $product->get_name();
$price_html = $product->get_price_html();

// Sourcing Origin & Lead-Time Metadata (from essenza-fulfillment-core)
$origin     = get_post_meta( $product_id, '_essenza_origin_type', true ) ?: 'in_house';
$lead_label = get_post_meta( $product_id, '_essenza_lead_time_label', true );

if ( empty( $lead_label ) ) {
    $lead_label = match ( $origin ) {
        'overseas_import' => __( 'Estimated 8–10 weeks (Custom Import)', 'essenza-theme' ),
        'local_supplier'  => __( 'Dispatches in 2–3 weeks (Local Workshop)', 'essenza-theme' ),
        default           => __( 'In Stock &bull; Dispatches in 1–2 days', 'essenza-theme' ),
    };
}

// Badge determination: 'In Stock' vs 'Made to Order'
$stock_status = $product->get_stock_status();
if ( 'outofstock' === $stock_status || 'onbackorder' === $stock_status || 'overseas_import' === $origin ) {
    $badge_text  = __( 'Made to Order', 'essenza-theme' );
    $badge_class = 'origin-overseas_import badge-made-to-order';
    $badge_icon  = '🔨';
} elseif ( 'local_supplier' === $origin ) {
    $badge_text  = __( 'Made to Order', 'essenza-theme' );
    $badge_class = 'origin-local_supplier badge-made-to-order';
    $badge_icon  = '🏭';
} else {
    $badge_text  = __( 'In Stock', 'essenza-theme' );
    $badge_class = 'origin-in_house badge-in-stock';
    $badge_icon  = '⚡';
}
?>

<li <?php wc_product_class( 'product-card essenza-product-card', $product ); ?>>
    
    <!-- Image Container (1:1 Fixed Aspect Ratio, Overflow Hidden) -->
    <div class="product-image-container essenza-card-thumb-wrap">
        
        <!-- Sourcing & Stock Badge (Anchored via Position Absolute) -->
        <span class="product-badge essenza-origin-badge <?php echo esc_attr( $badge_class ); ?>">
            <span class="badge-icon" aria-hidden="true"><?php echo esc_html( $badge_icon ); ?></span>
            <span class="badge-text"><?php echo esc_html( $badge_text ); ?></span>
        </span>

        <a href="<?php echo esc_url( $permalink ); ?>" class="essenza-card-img-link" tabindex="-1" aria-hidden="true">
            <?php
            $thumb_id = get_post_thumbnail_id( $product_id ) ?: ( $product ? $product->get_image_id() : 0 );
            if ( $thumb_id ) {
                $img_html = wp_get_attachment_image( $thumb_id, 'woocommerce_thumbnail', false, [
                    'alt'   => esc_attr( $title ),
                    'class' => 'product-image essenza-product-thumb',
                ] );
                if ( empty( $img_html ) ) {
                    $img_html = wp_get_attachment_image( $thumb_id, 'full', false, [
                        'alt'   => esc_attr( $title ),
                        'class' => 'product-image essenza-product-thumb',
                    ] );
                }
                echo $img_html;
            } else {
                // Fallback elegant placeholder
                echo '<div class="product-image-placeholder" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:#f5f3ef;color:#9ca3af;font-size:32px;">🛋️</div>';
            }
            ?>
        </a>

        <!-- Quick Add Action Overlay -->
        <div class="essenza-card-action-overlay">
            <?php if ( $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) : ?>
                <a href="<?php echo esc_url( $product->add_to_cart_url() ); ?>"
                   data-quantity="1"
                   class="essenza-quick-add-btn button add_to_cart_button ajax_add_to_cart"
                   data-product_id="<?php echo esc_attr( $product_id ); ?>"
                   data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
                   aria-label="<?php echo esc_attr( $product->add_to_cart_description() ); ?>"
                   rel="nofollow">
                   <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                       <line x1="12" y1="5" x2="12" y2="19"></line>
                       <line x1="5" y1="12" x2="19" y2="12"></line>
                   </svg>
                   <span>Quick Add</span>
                </a>
            <?php else : ?>
                <a href="<?php echo esc_url( $permalink ); ?>" class="essenza-quick-add-btn">
                   <span>View Details</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Product Info Container (Vertically Stacked Details) -->
    <div class="product-info essenza-card-body">
        <?php
        $card_sku   = $product->get_sku();
        $card_terms = get_the_terms( $product_id, 'product_cat' );
        $card_cat   = '';
        if ( ! is_wp_error( $card_terms ) && ! empty( $card_terms ) ) {
            foreach ( $card_terms as $ct ) {
                if ( 'office-furniture' !== $ct->slug && 'uncategorized' !== $ct->slug ) {
                    $card_cat = $ct->name;
                    break;
                }
            }
            if ( '' === $card_cat ) {
                $card_cat = $card_terms[0]->name;
            }
        }
        ?>
        <div class="essenza-card-meta">
            <?php if ( $card_cat ) : ?>
                <span class="essenza-card-cat"><?php echo esc_html( $card_cat ); ?></span>
            <?php endif; ?>
            <?php if ( $card_sku ) : ?>
                <span class="essenza-card-sku"><?php echo esc_html( $card_sku ); ?></span>
            <?php endif; ?>
        </div>

        <h3 class="product-title essenza-card-title">
            <a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
        </h3>
        
        <div class="product-price essenza-card-price">
            <?php echo $price_html ? wp_kses_post( $price_html ) : '<span class="essenza-price-poa">' . esc_html__( 'Request Quote', 'essenza-theme' ) . '</span>'; ?>
        </div>

        <div class="product-dispatch essenza-card-lead-preview">
            <span class="dispatch-icon">🚚</span>
            <span class="dispatch-text"><?php echo esc_html( $lead_label ); ?></span>
        </div>
    </div>

</li>
