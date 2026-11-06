<?php
/**
 * Essenza Furniture - Luxury Empty Cart Template
 *
 * @package Essenza_Theme
 * @version 7.0.1
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_cart_is_empty' );
?>

<div class="essenza-empty-cart-state" style="text-align:center;padding:5rem 1.5rem;max-width:680px;margin:0 auto;">
    <div style="font-size:3rem;margin-bottom:1.5rem;opacity:0.8;">🛋️</div>
    
    <h2 style="font-family:var(--font-serif, 'Cormorant Garamond', serif);font-size:2.4rem;font-weight:500;color:var(--color-dark, #1C1C1C);margin-bottom:1rem;">
        <?php esc_html_e( 'Your Curated Bag is Empty', 'essenza-theme' ); ?>
    </h2>
    
    <p style="font-size:1.05rem;line-height:1.7;color:#666;margin-bottom:2.5rem;">
        <?php esc_html_e( 'Explore our architectural collections celebrating timeless Italian lines, honest natural materials, and transparent multi-origin fulfillment across Australia.', 'essenza-theme' ); ?>
    </p>

    <?php if ( wc_get_page_id( 'shop' ) > 0 ) : ?>
        <p class="return-to-shop">
            <a class="button wc-backward essenza-btn-primary" href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>" style="display:inline-block;background:#1C1C1C;color:#FFFFFF;padding:1rem 2.5rem;text-decoration:none;font-weight:600;letter-spacing:1px;text-transform:uppercase;font-size:0.85rem;border-radius:4px;transition:background 0.2s ease;">
                <?php echo esc_html( apply_filters( 'woocommerce_return_to_shop_text', __( 'Explore Curated Collections', 'essenza-theme' ) ) ); ?>
            </a>
        </p>
    <?php endif; ?>
</div>

