<?php

/**
 * Essenza Furniture Luxury Theme - Header Template
 *
 * @package Essenza_Theme
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>

<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="profile" href="https://gmpg.org/xfn/11">
    <?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>
    <?php wp_body_open(); ?>

    <!-- Main Sticky Header -->
    <header class="essenza-header site-header" id="masthead">
        <div class="essenza-container essenza-header-inner">

            <!-- Luxury Brand Logo -->
            <div class="essenza-logo">
                <a href="<?php echo esc_url(home_url('/')); ?>" rel="home">
                    ESSENZA
                </a>
                <span class="tagline">FURNITURE &bull; AUSTRALIA</span>
            </div>

            <!-- Primary Luxury Navigation -->
            <?php
            $office_cat_link = essenza_product_cat_url( 'office-furniture' );
            $is_office_active = function_exists( 'is_product_category' ) && is_product_category( 'office-furniture' );
            $office_columns = essenza_get_office_furniture_menu_columns();
            ?>
            <nav class="essenza-nav" aria-label="<?php esc_attr_e('Primary Menu', 'essenza-theme'); ?>">
                <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">All Furniture</a>
                <a href="<?php echo esc_url(home_url('/#living')); ?>">Living</a>
                <a href="<?php echo esc_url(home_url('/#dining')); ?>">Dining</a>
                <div class="essenza-mega-item" id="essenza-office-mega-item">
                    <a href="<?php echo esc_url($office_cat_link); ?>"
                       class="essenza-mega-trigger<?php echo $is_office_active ? ' current-menu-item' : ''; ?>"
                       aria-expanded="false"
                       aria-controls="essenza-office-mega-menu">
                        Office Furniture
                    </a>
                    <div class="essenza-mega-menu" id="essenza-office-mega-menu" role="region" aria-label="<?php esc_attr_e('Office Furniture Categories', 'essenza-theme'); ?>">
                        <div class="essenza-mega-inner essenza-container">
                            <div class="essenza-mega-grid">
                                <?php foreach ( $office_columns as $col_groups ) : ?>
                                    <div class="essenza-mega-col">
                                        <?php foreach ( $col_groups as $group ) : ?>
                                            <div class="essenza-mega-group">
                                                <a href="<?php echo esc_url( essenza_product_cat_url( $group['slug'] ) ); ?>" class="essenza-mega-group-title">
                                                    <?php echo esc_html( $group['label'] ); ?>
                                                </a>
                                                <ul class="essenza-mega-list">
                                                    <?php foreach ( $group['items'] as $sub ) : ?>
                                                        <li>
                                                            <a href="<?php echo esc_url( essenza_product_cat_url( $sub['slug'] ) ); ?>">
                                                                <?php echo esc_html( $sub['label'] ); ?>
                                                            </a>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <a href="<?php echo esc_url(home_url('/#bespoke')); ?>">Bespoke Orders</a>
            </nav>

            <!-- Right User Actions (Search, Account & Cart Trigger) -->
            <div class="essenza-actions">
                <!-- Search Trigger Button -->
                <button type="button" class="essenza-action-btn essenza-search-trigger" id="essenza-search-toggle" aria-label="<?php esc_attr_e('Search Furniture', 'essenza-theme'); ?>" aria-expanded="false" aria-controls="essenza-search-bar">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <span class="essenza-search-label">Search</span>
                </button>

                <!-- Account Button -->
                <a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>" class="essenza-action-btn" title="<?php esc_attr_e('My Account', 'essenza-theme'); ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                    <span>Account</span>
                </a>

                <!-- Cart Trigger Button -->
                <button type="button" class="essenza-action-btn essenza-cart-trigger" id="essenza-cart-toggle" aria-label="<?php esc_attr_e('Open Cart Drawer', 'essenza-theme'); ?>">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <path d="M16 10a4 4 0 0 1-8 0"></path>
                    </svg>
                    <span>Bag</span>
                    <span class="essenza-cart-count"><?php echo WC()->cart ? esc_html(WC()->cart->get_cart_contents_count()) : '0'; ?></span>
                </button>

                <!-- Mobile Navigation Toggle -->
                <button type="button" class="essenza-action-btn essenza-mobile-menu-btn" id="essenza-mobile-menu-toggle" aria-label="<?php esc_attr_e('Open Menu', 'essenza-theme'); ?>" aria-expanded="false" aria-controls="essenza-mobile-drawer">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <line x1="3" y1="12" x2="21" y2="12"></line>
                        <line x1="3" y1="18" x2="21" y2="18"></line>
                    </svg>
                </button>
            </div>

        </div>

        <!-- Expandable Luxury Live Search Bar & Dropdown -->
        <div class="essenza-search-bar" id="essenza-search-bar" hidden>
            <div class="essenza-container essenza-search-bar-inner">
                <form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="essenza-search-form" id="essenza-search-form">
                    <input type="hidden" name="post_type" value="product" />
                    <svg class="essenza-search-form-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input
                        type="search"
                        name="s"
                        id="essenza-search-input"
                        class="essenza-search-input"
                        placeholder="<?php esc_attr_e('Search armchairs, dining tables, marble consoles...', 'essenza-theme'); ?>"
                        autocomplete="off"
                        aria-label="<?php esc_attr_e('Search Furniture', 'essenza-theme'); ?>"
                    />
                    <button type="button" class="essenza-search-clear" id="essenza-search-clear" aria-label="<?php esc_attr_e('Close Search', 'essenza-theme'); ?>">&#10005;</button>
                </form>
                <div class="essenza-search-results" id="essenza-search-results" role="region" aria-live="polite" hidden></div>
            </div>
        </div>
    </header>

    <!-- Off-Canvas Mobile Navigation Drawer -->
    <div class="essenza-mobile-drawer" id="essenza-mobile-drawer" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e('Mobile Navigation', 'essenza-theme'); ?>">
        <div class="essenza-drawer-header">
            <h3>Menu</h3>
            <button type="button" class="essenza-drawer-close" id="essenza-mobile-drawer-close" aria-label="<?php esc_attr_e('Close Menu', 'essenza-theme'); ?>">&times;</button>
        </div>
        <nav class="essenza-mobile-nav" aria-label="<?php esc_attr_e('Mobile Primary Menu', 'essenza-theme'); ?>">
            <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">All Furniture</a>
            <a href="<?php echo esc_url(home_url('/#living')); ?>">Living</a>
            <a href="<?php echo esc_url(home_url('/#dining')); ?>">Dining</a>
            <div class="essenza-mobile-accordion">
                <div class="essenza-mobile-acc-row">
                    <a href="<?php echo esc_url($office_cat_link); ?>"<?php echo $is_office_active ? ' class="current-menu-item"' : ''; ?>>Office Furniture</a>
                    <button type="button" class="essenza-mobile-acc-toggle" id="essenza-mobile-office-toggle" aria-expanded="false" aria-controls="essenza-mobile-office-panel" aria-label="<?php esc_attr_e('Toggle Office Furniture Categories', 'essenza-theme'); ?>">+</button>
                </div>
                <div class="essenza-mobile-acc-panel" id="essenza-mobile-office-panel" hidden>
                    <?php foreach ( $office_columns as $col_groups ) : ?>
                        <?php foreach ( $col_groups as $group ) : ?>
                            <div class="essenza-mobile-acc-group">
                                <a href="<?php echo esc_url( essenza_product_cat_url( $group['slug'] ) ); ?>" class="essenza-mobile-acc-group-title">
                                    <?php echo esc_html( $group['label'] ); ?>
                                </a>
                                <div class="essenza-mobile-acc-links">
                                    <?php foreach ( $group['items'] as $sub ) : ?>
                                        <a href="<?php echo esc_url( essenza_product_cat_url( $sub['slug'] ) ); ?>">
                                            <?php echo esc_html( $sub['label'] ); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <a href="<?php echo esc_url(home_url('/#bespoke')); ?>">Bespoke Orders</a>
            <a href="<?php echo esc_url(wc_get_page_permalink('myaccount')); ?>">My Account</a>
        </nav>
    </div>
    <script>
    (function() {
        var toggle = document.getElementById('essenza-mobile-menu-toggle');
        var drawer = document.getElementById('essenza-mobile-drawer');
        var closeBtn = document.getElementById('essenza-mobile-drawer-close');
        var backdrop = document.getElementById('essenza-drawer-backdrop');
        if (!toggle || !drawer) return;

        function openMobileMenu() {
            drawer.classList.add('open');
            if (backdrop) backdrop.classList.add('open');
            toggle.setAttribute('aria-expanded', 'true');
        }
        function closeMobileMenu() {
            drawer.classList.remove('open');
            if (backdrop) backdrop.classList.remove('open');
            toggle.setAttribute('aria-expanded', 'false');
        }

        toggle.addEventListener('click', function() {
            if (drawer.classList.contains('open')) {
                closeMobileMenu();
            } else {
                openMobileMenu();
            }
        });
        if (closeBtn) closeBtn.addEventListener('click', closeMobileMenu);
        if (backdrop) backdrop.addEventListener('click', closeMobileMenu);
        drawer.querySelectorAll('a').forEach(function(link) {
            link.addEventListener('click', closeMobileMenu);
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && drawer.classList.contains('open')) {
                closeMobileMenu();
            }
        });

        var officeToggle = document.getElementById('essenza-mobile-office-toggle');
        var officePanel  = document.getElementById('essenza-mobile-office-panel');
        if (officeToggle && officePanel) {
            officeToggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                var expanded = officeToggle.getAttribute('aria-expanded') === 'true';
                officeToggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                officeToggle.textContent = expanded ? '+' : '−';
                officePanel.hidden = expanded;
            });
        }

        var megaItem    = document.getElementById('essenza-office-mega-item');
        var megaTrigger = megaItem ? megaItem.querySelector('.essenza-mega-trigger') : null;
        if (megaItem && megaTrigger) {
            megaTrigger.addEventListener('click', function(e) {
                if (window.innerWidth > 992 && !megaItem.classList.contains('is-open')) {
                    e.preventDefault();
                    megaItem.classList.add('is-open');
                    megaTrigger.setAttribute('aria-expanded', 'true');
                }
            });
            document.addEventListener('click', function(e) {
                if (!megaItem.contains(e.target)) {
                    megaItem.classList.remove('is-open');
                    megaTrigger.setAttribute('aria-expanded', 'false');
                }
            });
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    megaItem.classList.remove('is-open');
                    megaTrigger.setAttribute('aria-expanded', 'false');
                }
            });
        }
    })();
    </script>

    <!-- Off-Canvas Cart Backdrop -->
    <div class="essenza-drawer-backdrop" id="essenza-drawer-backdrop"></div>

    <!-- Off-Canvas Cart Drawer -->
    <div class="essenza-cart-drawer" id="essenza-cart-drawer" role="dialog" aria-modal="true" tabindex="-1" aria-label="<?php esc_attr_e('Shopping Bag', 'essenza-theme'); ?>">
        <div class="essenza-drawer-header">
            <h3>Shopping Bag</h3>
            <button type="button" class="essenza-drawer-close" id="essenza-drawer-close" aria-label="<?php esc_attr_e('Close Bag', 'essenza-theme'); ?>">&times;</button>
        </div>
        <div class="essenza-drawer-body">
            <div class="widget_shopping_cart_content">
                <?php woocommerce_mini_cart(); ?>
            </div>
        </div>
    </div>