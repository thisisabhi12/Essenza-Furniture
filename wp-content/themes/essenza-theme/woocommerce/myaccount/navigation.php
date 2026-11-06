<?php
/**
 * Essenza Furniture - Luxury My Account Navigation Template
 *
 * Implements a bespoke Italian luxury sidebar:
 * - Monogram avatar badge
 * - Polished client status & verified identity
 * - Minimalist SVG vector icons (zero system emojis)
 * - Clean active navigation states & subtle micro-interactions
 *
 * @package Essenza_Theme
 * @see     https://woocommerce.com/document/template-structure/
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_navigation' );

$current_user = wp_get_current_user();
$first_name   = trim( $current_user->first_name );
$last_name    = trim( $current_user->last_name );

if ( ! empty( $first_name ) ) {
    $display_name = $first_name . ( ! empty( $last_name ) ? ' ' . $last_name : '' );
} else {
    $display_name = $current_user->display_name ?: $current_user->user_login;
}

if ( in_array( strtolower( $display_name ), [ 'root', 'admin', 'administrator' ], true ) ) {
    $display_name = __( 'Private Client', 'essenza-theme' );
}

$initial = strtoupper( substr( $display_name, 0, 1 ) ?: 'E' );
?>

<nav class="woocommerce-MyAccount-navigation essenza-account-sidebar" aria-label="<?php esc_attr_e( 'Account Navigation', 'essenza-theme' ); ?>">
    
    <!-- User Card Summary -->
    <div class="essenza-account-user-card">
        <div class="essenza-account-avatar">
            <span class="essenza-avatar-initial"><?php echo esc_html( $initial ); ?></span>
        </div>
        <div class="essenza-account-user-meta">
            <span class="user-greeting"><?php esc_html_e( 'Client Sanctuary', 'essenza-theme' ); ?></span>
            <strong class="user-name"><?php echo esc_html( $display_name ); ?></strong>
        </div>
    </div>

    <!-- Navigation List (Strictly Bullet-Free with Vector Line Icons) -->
    <ul class="essenza-account-nav-list">
        <?php foreach ( wc_get_account_menu_items() as $endpoint => $label ) : 
            $is_active = wc_is_current_account_menu_item( $endpoint );
        ?>
            <li class="<?php echo esc_attr( wc_get_account_menu_item_classes( $endpoint ) ); ?>">
                <a href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>" <?php echo $is_active ? 'aria-current="page"' : ''; ?>>
                    <span class="nav-icon" aria-hidden="true">
                        <?php if ( 'dashboard' === $endpoint ) : ?>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="7" height="7"></rect>
                                <rect x="14" y="3" width="7" height="7"></rect>
                                <rect x="14" y="14" width="7" height="7"></rect>
                                <rect x="3" y="14" width="7" height="7"></rect>
                            </svg>
                        <?php elseif ( 'orders' === $endpoint ) : ?>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                                <line x1="12" y1="22.08" x2="12" y2="12"></line>
                            </svg>
                        <?php elseif ( 'edit-address' === $endpoint ) : ?>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                                <circle cx="12" cy="10" r="3"></circle>
                            </svg>
                        <?php elseif ( 'edit-account' === $endpoint ) : ?>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        <?php elseif ( 'customer-logout' === $endpoint ) : ?>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                <polyline points="16 17 21 12 16 7"></polyline>
                                <line x1="21" y1="12" x2="9" y2="12"></line>
                            </svg>
                        <?php else : ?>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="8" x2="12" y2="12"></line>
                                <line x1="12" y1="16" x2="12.01" y2="16"></line>
                            </svg>
                        <?php endif; ?>
                    </span>
                    <span class="nav-label"><?php echo esc_html( $label ); ?></span>
                    <span class="nav-arrow" aria-hidden="true">&rarr;</span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

</nav>

<?php do_action( 'woocommerce_after_account_navigation' ); ?>
