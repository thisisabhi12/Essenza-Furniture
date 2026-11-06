<?php
/**
 * Essenza Furniture - Luxury My Account Dashboard Template
 *
 * Implements an architectural luxury client sanctuary:
 * - Refined client greeting (protecting against raw database usernames)
 * - Quick Sanctuary Status strip
 * - Editorial action cards with minimalist vector icons (zero system emojis)
 * - Private Architectural Concierge banner for split tracking & trade inquiries
 *
 * @package Essenza_Theme
 * @see     https://woocommerce.com/document/template-structure/
 */

defined( 'ABSPATH' ) || exit;

$current_user = wp_get_current_user();
$first_name   = trim( $current_user->first_name );
$display_name = $first_name ?: ( $current_user->display_name ?: $current_user->user_login );

if ( in_array( strtolower( $display_name ), [ 'root', 'admin', 'administrator' ], true ) ) {
    $greeting_name = __( 'Esteemed Client', 'essenza-theme' );
} else {
    $greeting_name = $display_name;
}

// Fetch active order count for client overview
$customer_orders = wc_get_orders( [
    'customer' => get_current_user_id(),
    'status'   => [ 'processing', 'on-hold', 'pending' ],
    'limit'    => 5,
] );
$active_order_count = count( $customer_orders );

$allowed_html = [
    'a' => [ 'href' => [], 'class' => [] ],
    'strong' => [],
];
?>

<div class="essenza-myaccount-dashboard">
    
    <!-- Editorial Dashboard Header -->
    <header class="essenza-dashboard-header">
        <span class="essenza-section-tag"><?php esc_html_e( 'Client Sanctuary • Architectural Living', 'essenza-theme' ); ?></span>
        <h2 class="essenza-dashboard-title">
            <?php
            printf(
                /* translators: %s: user greeting name */
                esc_html__( 'Welcome, %s', 'essenza-theme' ),
                esc_html( $greeting_name )
            );
            ?>
        </h2>
        <p class="essenza-dashboard-subtitle">
            <?php
            printf(
                /* translators: 1: logout url */
                wp_kses( __( 'Manage your furniture commissions, dispatch tracking, delivery residences, and account credentials. (Not you? <a href="%1$s" class="essenza-logout-link">Log out</a>)', 'essenza-theme' ), $allowed_html ),
                esc_url( wc_logout_url() )
            );
            ?>
        </p>
    </header>

    <!-- Sanctuary Status Strip -->
    <div class="essenza-dashboard-stats">
        <div class="stat-item">
            <span class="stat-label"><?php esc_html_e( 'Active Commissions', 'essenza-theme' ); ?></span>
            <strong class="stat-value"><?php echo esc_html( sprintf( _n( '%d In Production / Transit', '%d In Production / Transit', $active_order_count, 'essenza-theme' ), $active_order_count ) ); ?></strong>
        </div>
        <div class="stat-item">
            <span class="stat-label"><?php esc_html_e( 'Fulfillment Standard', 'essenza-theme' ); ?></span>
            <strong class="stat-value"><?php esc_html_e( 'Two-Person White-Glove Metro', 'essenza-theme' ); ?></strong>
        </div>
        <div class="stat-item">
            <span class="stat-label"><?php esc_html_e( 'Private Concierge', 'essenza-theme' ); ?></span>
            <strong class="stat-value"><?php esc_html_e( 'Sydney & Melbourne Desk', 'essenza-theme' ); ?></strong>
        </div>
    </div>

    <!-- Quick Action Editorial Cards -->
    <div class="essenza-dashboard-cards essenza-account-grid">
        
        <!-- Card 1: Commissions & Orders -->
        <a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>" class="essenza-dashboard-card">
            <div class="card-icon-badge">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                    <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                    <line x1="12" y1="22.08" x2="12" y2="12"></line>
                </svg>
            </div>
            <h4><?php esc_html_e( 'Recent Commissions', 'essenza-theme' ); ?></h4>
            <p><?php esc_html_e( 'Track multi-origin dispatch timelines, sea freight milestones, and download Master Tax Invoices.', 'essenza-theme' ); ?></p>
            <span class="card-link"><?php esc_html_e( 'View Orders &rarr;', 'essenza-theme' ); ?></span>
        </a>

        <!-- Card 2: Delivery Addresses -->
        <a href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-address' ) ); ?>" class="essenza-dashboard-card">
            <div class="card-icon-badge">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                    <circle cx="12" cy="10" r="3"></circle>
                </svg>
            </div>
            <h4><?php esc_html_e( 'Delivery Residences', 'essenza-theme' ); ?></h4>
            <p><?php esc_html_e( 'Manage primary residence addresses, freight access notes, and white-glove drop-off specifications.', 'essenza-theme' ); ?></p>
            <span class="card-link"><?php esc_html_e( 'Edit Addresses &rarr;', 'essenza-theme' ); ?></span>
        </a>

        <!-- Card 3: Account Security -->
        <a href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>" class="essenza-dashboard-card">
            <div class="card-icon-badge">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                    <circle cx="12" cy="7" r="4"></circle>
                </svg>
            </div>
            <h4><?php esc_html_e( 'Client Profile', 'essenza-theme' ); ?></h4>
            <p><?php esc_html_e( 'Update your verified consultation email, primary phone, and private account credentials.', 'essenza-theme' ); ?></p>
            <span class="card-link"><?php esc_html_e( 'Account Settings &rarr;', 'essenza-theme' ); ?></span>
        </a>

    </div>

    <!-- Private Architectural Concierge Banner -->
    <div class="essenza-concierge-card">
        <div class="concierge-content">
            <span class="concierge-tag"><?php esc_html_e( 'Private Concierge Desk', 'essenza-theme' ); ?></span>
            <h3 class="concierge-title"><?php esc_html_e( 'Bespoke Guidance & Split Tracking Support', 'essenza-theme' ); ?></h3>
            <p class="concierge-desc">
                <?php esc_html_e( 'Need assistance with custom Italian finishes, marble slab selections, or multi-package freight coordination? Our Australian concierge team is at your disposal.', 'essenza-theme' ); ?>
            </p>
        </div>
        <div class="concierge-actions">
            <a href="<?php echo esc_url( home_url( '/track-order/' ) ); ?>" class="btn-primary concierge-btn">
                <?php esc_html_e( 'Track Split Shipments', 'essenza-theme' ); ?>
            </a>
            <a href="<?php echo esc_url( home_url( '/#bespoke' ) ); ?>" class="btn-secondary concierge-btn">
                <?php esc_html_e( 'Studio Consultation', 'essenza-theme' ); ?>
            </a>
        </div>
    </div>

    <?php
    /**
     * My Account dashboard.
     *
     * @since 2.6.0
     */
    do_action( 'woocommerce_account_dashboard' );
    ?>
</div>
