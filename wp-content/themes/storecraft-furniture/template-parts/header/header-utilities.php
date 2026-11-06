<?php
/**
 * Header utility links — Help, account, wishlist, cart.
 *
 * @package Storecraft Furniture
 * @since 1.0
 */

$storecraft_furniture_cart_count  = 0;
$storecraft_furniture_cart_url    = home_url( '/' );
$storecraft_furniture_account_url = wp_login_url();

if ( class_exists( 'WooCommerce' ) ) {
	if ( function_exists( 'WC' ) && WC()->cart ) {
		$storecraft_furniture_cart_count = WC()->cart->get_cart_contents_count();
		$storecraft_furniture_cart_url   = wc_get_cart_url();
	}
	$storecraft_furniture_account_page = get_option( 'woocommerce_myaccount_page_id' );
	if ( $storecraft_furniture_account_page ) {
		$storecraft_furniture_account_url = get_permalink( $storecraft_furniture_account_page );
	}
}

$storecraft_furniture_wishlist_url = get_theme_mod( 'storecraft_furniture_wishlist_url', '' );
if ( empty( $storecraft_furniture_wishlist_url ) ) {
	$storecraft_furniture_wishlist_url = $storecraft_furniture_account_url;
}

$storecraft_furniture_help_links = array(
	array(
		'label' => __( 'FAQs', 'storecraft-furniture' ),
		'url'   => home_url( '/faqs/' ),
	),
	array(
		'label' => __( 'Contact Us', 'storecraft-furniture' ),
		'url'   => home_url( '/contact-us/' ),
	),
	array(
		'label' => __( 'Shipping & Returns', 'storecraft-furniture' ),
		'url'   => home_url( '/shipping-returns/' ),
	),
);
?>

<?php if ( get_theme_mod( 'storecraft_furniture_show_header_help', true ) ) : ?>
	<div class="hbs-h3-help">
		<button type="button" class="hbs-h3-help__toggle" aria-expanded="false" aria-haspopup="true">
			<i class="fas fa-headset" aria-hidden="true"></i>
			<span><?php esc_html_e( 'Help', 'storecraft-furniture' ); ?></span>
			<i class="fas fa-chevron-down hbs-h3-help__caret" aria-hidden="true"></i>
		</button>
		<div class="hbs-h3-help__dropdown" hidden>
			<?php foreach ( $storecraft_furniture_help_links as $storecraft_furniture_help_link ) : ?>
				<a href="<?php echo esc_url( $storecraft_furniture_help_link['url'] ); ?>"><?php echo esc_html( $storecraft_furniture_help_link['label'] ); ?></a>
			<?php endforeach; ?>
		</div>
	</div>
<?php endif; ?>

<?php if ( get_theme_mod( 'storecraft_furniture_show_account', true ) ) : ?>
	<a class="hbs-h3-utility hbs-h3-utility--login hbs-account" href="<?php echo esc_url( $storecraft_furniture_account_url ); ?>">
		<i class="far fa-user" aria-hidden="true"></i>
		<span><?php esc_html_e( 'Log in', 'storecraft-furniture' ); ?></span>
	</a>
<?php endif; ?>

<?php if ( get_theme_mod( 'storecraft_furniture_show_wishlist', true ) ) : ?>
	<a class="hbs-h3-utility hbs-h3-utility--wishlist hbs-wishlist" href="<?php echo esc_url( $storecraft_furniture_wishlist_url ); ?>">
		<i class="far fa-heart" aria-hidden="true"></i>
		<span><?php esc_html_e( 'Wishlist', 'storecraft-furniture' ); ?></span>
		<span class="screen-reader-text"><?php esc_html_e( 'Wishlist', 'storecraft-furniture' ); ?></span>
	</a>
<?php endif; ?>

<?php if ( get_theme_mod( 'storecraft_furniture_show_cart', true ) ) : ?>
	<a class="hbs-h3-utility hbs-h3-utility--cart hbs-cart cart-contents" href="<?php echo esc_url( $storecraft_furniture_cart_url ); ?>" aria-label="<?php esc_attr_e( 'Cart', 'storecraft-furniture' ); ?>">
		<i class="fas fa-shopping-cart" aria-hidden="true"></i>
		<span class="hbs-h3-utility__label"><?php esc_html_e( 'Cart', 'storecraft-furniture' ); ?></span>
		<span class="hbs-h3-utility__count hbs-badge count"><?php echo esc_html( $storecraft_furniture_cart_count ); ?></span>
	</a>
<?php endif; ?>
