<?php
/**
 * Essenza Furniture - Shop Archive Catalog Template
 *
 * @package Essenza_Theme
 * @see     https://woocommerce.com/document/template-structure/
 */

defined( 'ABSPATH' ) || exit;

get_header( 'shop' ); ?>

<main id="primary" class="site-main essenza-shop-archive">
    <div class="essenza-container" style="padding-top: 48px; padding-bottom: 96px;">
        
        <?php if ( apply_filters( 'woocommerce_show_page_title', true ) ) : ?>
            <header class="woocommerce-products-header" style="margin-bottom: 32px;">
                <span class="essenza-section-tag" style="font-size: 11px; font-weight: 600; letter-spacing: 0.16em; text-transform: uppercase; color: var(--color-accent); display: block; margin-bottom: 8px;">
                    <?php esc_html_e( 'Architectural Catalog', 'essenza-theme' ); ?>
                </span>
                <h1 class="woocommerce-products-header__title page-title" style="font-family: var(--font-serif); font-size: 42px; font-weight: 500; color: var(--color-dark); margin: 0 0 12px 0;">
                    <?php woocommerce_page_title(); ?>
                </h1>
                <?php
                /**
                 * Hook: woocommerce_archive_description.
                 */
                do_action( 'woocommerce_archive_description' );
                ?>
            </header>
        <?php endif; ?>

        <?php
        if ( woocommerce_product_loop() ) {

            /**
             * Hook: woocommerce_before_shop_loop.
             */
            ?>
            <div class="essenza-shop-toolbar" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px; margin-bottom: 32px; padding-bottom: 20px; border-bottom: 1px solid var(--color-border-light);">
                <?php do_action( 'woocommerce_before_shop_loop' ); ?>
            </div>

            <?php
            woocommerce_product_loop_start();

            if ( wc_get_loop_prop( 'total' ) ) {
                while ( have_posts() ) {
                    the_post();

                    /**
                     * Hook: woocommerce_shop_loop.
                     */
                    do_action( 'woocommerce_shop_loop' );

                    wc_get_template_part( 'content', 'product' );
                }
            }

            woocommerce_product_loop_end();

            /**
             * Hook: woocommerce_after_shop_loop.
             */
            do_action( 'woocommerce_after_shop_loop' );

        } else {
            /**
             * Hook: woocommerce_no_products_found.
             */
            do_action( 'woocommerce_no_products_found' );
        }
        ?>

    </div>
</main>

<?php
get_footer( 'shop' );

