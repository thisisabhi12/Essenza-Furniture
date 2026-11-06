<?php
/**
 * Essenza Furniture Luxury Theme - Front Page Template
 *
 * @package Essenza_Theme
 */

get_header(); ?>

<main id="primary" class="site-main">

    <!-- Hero Section -->
    <section class="essenza-hero">
        <div class="essenza-container">
            <div class="essenza-hero-grid">
                
                <!-- Hero Editorial Text -->
                <div class="essenza-hero-content">
                    <div class="essenza-hero-badge">
                        <span>⚡ Direct Architectural Sourcing</span>
                    </div>
                    <h1 class="essenza-hero-title">
                        Timeless Lines.<br>Honest Materials.<br>Australian Living.
                    </h1>
                    <p class="essenza-hero-subtitle">
                        Bespoke Italian craftsmanship and precision Melbourne workshop joinery delivered seamlessly across Australia with white-glove care.
                    </p>
                    <div class="essenza-hero-cta">
                        <a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="btn-primary">
                            Explore Portfolio &rarr;
                        </a>
                        <a href="<?php echo esc_url( home_url( '/#bespoke' ) ); ?>" class="btn-secondary">
                            Custom Commissions
                        </a>
                    </div>
                </div>

                <!-- Hero Visual & Floating Multi-Origin Badge -->
                <div class="essenza-hero-visual">
                    <div class="essenza-hero-image-wrap">
                        <img src="https://images.unsplash.com/photo-1555041469-a586c61ea9bc?auto=format&fit=crop&w=1200&q=80" alt="<?php esc_attr_e( 'Essenza Luxury Furniture Curated Living Room', 'essenza-theme' ); ?>" width="800" height="600" loading="eager">
                        
                        <!-- Floating Multi-Origin Badge Card -->
                        <div class="essenza-hero-floating-card multi-origin-delivery">
                            <span class="icon">📦</span>
                            <div class="text">
                                <strong>Multi-Origin Delivery</strong>
                                <span>Sydney Hub &bull; Melbourne Atelier &bull; Direct Import</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- Value Pillars Strip (Sourcing & Delivery Model) -->
    <section class="essenza-pillars" id="sourcing">
        <div class="essenza-container">
            <div class="essenza-pillars-grid">
                <div class="essenza-pillar-item">
                    <div class="essenza-pillar-icon">🚚</div>
                    <div class="essenza-pillar-text">
                        <h4>White-Glove Metro Delivery</h4>
                        <p>Complimentary placement &amp; packaging removal on orders over $2,500 AUD</p>
                    </div>
                </div>
                <div class="essenza-pillar-item">
                    <div class="essenza-pillar-icon">🏛️</div>
                    <div class="essenza-pillar-text">
                        <h4>Direct Sourcing Model</h4>
                        <p>No middlemen markup. Fair pricing direct from artisans &amp; quarries</p>
                    </div>
                </div>
                <div class="essenza-pillar-item">
                    <div class="essenza-pillar-icon">⏱️</div>
                    <div class="essenza-pillar-text">
                        <h4>Transparent Lead Times</h4>
                        <p>Live tracking across Sydney warehouse stock and Italian import shipments</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Curated Living Room Collection -->
    <section class="essenza-section" id="living">
        <div class="essenza-container">
            <?php
            $living_cat  = get_term_by( 'slug', 'living', 'product_cat' );
            $living_link = ( $living_cat && ! is_wp_error( $living_cat ) ) ? get_term_link( $living_cat ) : wc_get_page_permalink( 'shop' );
            ?>
            <div class="essenza-section-header">
                <div>
                    <span class="essenza-section-tag"><?php esc_html_e( 'Curated Living Portfolio', 'essenza-theme' ); ?></span>
                    <h2 class="essenza-section-title"><?php esc_html_e( 'Living & Modular Seating', 'essenza-theme' ); ?></h2>
                    <p style="font-size:14px;color:var(--color-text-muted);margin-top:6px;max-width:580px;">
                        <?php esc_html_e( 'Architectural Italian bouclé modular sofas, sculpted lounge chairs, and organic occasional pieces crafted for contemporary Australian spaces.', 'essenza-theme' ); ?>
                    </p>
                </div>
                <a href="<?php echo esc_url( $living_link ); ?>" class="essenza-section-link">
                    <?php esc_html_e( 'View Living Collection →', 'essenza-theme' ); ?>
                </a>
            </div>

            <?php
            $living_query = new WP_Query( [
                'post_type'      => 'product',
                'posts_per_page' => 4,
                'post_status'    => 'publish',
                'tax_query'      => [
                    [
                        'taxonomy' => 'product_cat',
                        'field'    => 'slug',
                        'terms'    => [ 'living', 'modular-seating', 'sofas', 'lounge' ],
                    ],
                ],
            ] );

            if ( ! $living_query->have_posts() ) {
                $living_query = new WP_Query( [
                    'post_type'      => 'product',
                    'posts_per_page' => 4,
                    'post_status'    => 'publish',
                    'orderby'        => 'date',
                    'order'          => 'DESC',
                ] );
            }

            if ( $living_query->have_posts() ) :
                echo '<ul class="essenza-product-grid products">';
                while ( $living_query->have_posts() ) :
                    $living_query->the_post();
                    wc_get_template_part( 'content', 'product' );
                endwhile;
                echo '</ul>';
                wp_reset_postdata();
            else :
                ?>
                <p style="text-align:center;color:var(--color-text-muted);padding:40px 0;">
                    <?php esc_html_e( 'Our latest living arrivals are being prepared by the concierge atelier.', 'essenza-theme' ); ?>
                </p>
                <?php
            endif;
            ?>
        </div>
    </section>

    <!-- Curated Dining Collection Focus -->
    <section class="essenza-section" id="dining" style="background-color: var(--color-surface); border-top: 1px solid var(--color-border); border-bottom: 1px solid var(--color-border);">
        <div class="essenza-container">
            <?php
            $dining_cat  = get_term_by( 'slug', 'dining', 'product_cat' );
            $dining_link = ( $dining_cat && ! is_wp_error( $dining_cat ) ) ? get_term_link( $dining_cat ) : wc_get_page_permalink( 'shop' );
            ?>
            <div class="essenza-section-header">
                <div>
                    <span class="essenza-section-tag"><?php esc_html_e( 'Architectural Dining Focus', 'essenza-theme' ); ?></span>
                    <h2 class="essenza-section-title"><?php esc_html_e( 'Dining Tables & Chairs', 'essenza-theme' ); ?></h2>
                    <p style="font-size:14px;color:var(--color-text-muted);margin-top:6px;max-width:580px;">
                        <?php esc_html_e( 'Monolithic Italian travertine, honed Carrara marble, and solid French oak dining tables paired with ergonomic handcrafted dining chairs.', 'essenza-theme' ); ?>
                    </p>
                </div>
                <a href="<?php echo esc_url( $dining_link ); ?>" class="essenza-section-link">
                    <?php esc_html_e( 'View Dining Collection →', 'essenza-theme' ); ?>
                </a>
            </div>

            <?php
            $dining_query = new WP_Query( [
                'post_type'      => 'product',
                'posts_per_page' => 4,
                'post_status'    => 'publish',
                'tax_query'      => [
                    [
                        'taxonomy' => 'product_cat',
                        'field'    => 'slug',
                        'terms'    => [ 'dining', 'dining-tables', 'dining-chairs', 'tables' ],
                    ],
                ],
            ] );

            if ( ! $dining_query->have_posts() ) {
                $dining_query = new WP_Query( [
                    'post_type'      => 'product',
                    'posts_per_page' => 4,
                    'post_status'    => 'publish',
                    'orderby'        => 'ID',
                    'order'          => 'ASC',
                ] );
            }

            if ( $dining_query->have_posts() ) :
                echo '<ul class="essenza-product-grid products">';
                while ( $dining_query->have_posts() ) :
                    $dining_query->the_post();
                    wc_get_template_part( 'content', 'product' );
                endwhile;
                echo '</ul>';
                wp_reset_postdata();
            else :
                ?>
                <p style="text-align:center;color:var(--color-text-muted);padding:40px 0;">
                    <?php esc_html_e( 'Our latest dining arrivals are being prepared by the concierge atelier.', 'essenza-theme' ); ?>
                </p>
                <?php
            endif;
            ?>
        </div>
    </section>

    <!-- Curated Bedroom Collection Focus -->
    <section class="essenza-section" id="bedroom">
        <div class="essenza-container">
            <?php
            $bedroom_cat  = get_term_by( 'slug', 'bedroom', 'product_cat' );
            $bedroom_link = ( $bedroom_cat && ! is_wp_error( $bedroom_cat ) ) ? get_term_link( $bedroom_cat ) : wc_get_page_permalink( 'shop' );
            ?>
            <div class="essenza-section-header">
                <div>
                    <span class="essenza-section-tag"><?php esc_html_e( 'Architectural Sanctuary', 'essenza-theme' ); ?></span>
                    <h2 class="essenza-section-title"><?php esc_html_e( 'Architectural Bedroom', 'essenza-theme' ); ?></h2>
                    <p style="font-size:14px;color:var(--color-text-muted);margin-top:6px;max-width:580px;">
                        <?php esc_html_e( 'Hand-upholstered bouclé bed frames, floating natural American oak bedside tables, and minimalist dressers celebrating European serenity.', 'essenza-theme' ); ?>
                    </p>
                </div>
                <a href="<?php echo esc_url( $bedroom_link ); ?>" class="essenza-section-link">
                    <?php esc_html_e( 'View Bedroom Collection →', 'essenza-theme' ); ?>
                </a>
            </div>

            <?php
            $bedroom_query = new WP_Query( [
                'post_type'      => 'product',
                'posts_per_page' => 4,
                'post_status'    => 'publish',
                'tax_query'      => [
                    [
                        'taxonomy' => 'product_cat',
                        'field'    => 'slug',
                        'terms'    => [ 'bedroom', 'beds', 'bedside-tables' ],
                    ],
                ],
            ] );

            if ( ! $bedroom_query->have_posts() ) {
                $bedroom_query = new WP_Query( [
                    'post_type'      => 'product',
                    'posts_per_page' => 4,
                    'post_status'    => 'publish',
                    'orderby'        => 'rand',
                ] );
            }

            if ( $bedroom_query->have_posts() ) :
                echo '<ul class="essenza-product-grid products">';
                while ( $bedroom_query->have_posts() ) :
                    $bedroom_query->the_post();
                    wc_get_template_part( 'content', 'product' );
                endwhile;
                echo '</ul>';
                wp_reset_postdata();
            else :
                ?>
                <p style="text-align:center;color:var(--color-text-muted);padding:40px 0;">
                    <?php esc_html_e( 'Our latest bedroom arrivals are being prepared by the concierge atelier.', 'essenza-theme' ); ?>
                </p>
                <?php
            endif;
            ?>
        </div>
    </section>

    <!-- Editorial Split Banner (Bespoke Commissions & Custom Pre-Orders) -->
    <span id="custom" style="position:relative;top:-110px;display:block;"></span>
    <section class="essenza-editorial-banner" id="bespoke">
        <div class="essenza-editorial-grid">
            <div class="essenza-editorial-content">
                <span class="tag">Bespoke Italian Commissions</span>
                <h2>Crafted to Measure for Australian Architecture</h2>
                <p>
                    From travertine dining tables quarried in Tivoli to hand-stitched aniline leather seating from Brianza, our bespoke service pairs your floorplan with master European craftspeople.
                </p>
                <div>
                    <a href="mailto:concierge@essenzafurniture.com.au" class="btn-primary">
                        Book Concierge Consultation &rarr;
                    </a>
                </div>
            </div>
            <div class="essenza-editorial-image">
                <img src="https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?auto=format&fit=crop&w=1200&q=80" alt="<?php esc_attr_e( 'Essenza Bespoke Architectural Joinery', 'essenza-theme' ); ?>" width="800" height="600" loading="lazy">
            </div>
        </div>
    </section>

</main>

<?php get_footer(); ?>

