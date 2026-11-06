<?php
/**
 * The header for our theme — Storecraft demo (header-3) layout.
 *
 * @package Storecraft Furniture
 * @since 1.0
 */

?><!DOCTYPE html>
<html <?php language_attributes(); ?> class="no-js no-svg">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>

<body <?php body_class(); ?>>

<?php
if ( function_exists( 'wp_body_open' ) ) {
	wp_body_open();
} else {
	do_action( 'wp_body_open' );
}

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

$storecraft_furniture_currency_text   = get_theme_mod( 'storecraft_furniture_header_language_text', __( 'USD', 'storecraft-furniture' ) );
$storecraft_furniture_wishlist_url      = get_theme_mod( 'storecraft_furniture_wishlist_url', '' );
$storecraft_furniture_topbar_text       = get_theme_mod( 'storecraft_furniture_topbar_text', __( 'Free Shipping on Orders Over $59', 'storecraft-furniture' ) );
$storecraft_furniture_show_topbar       = get_theme_mod( 'storecraft_furniture_show_topbar', true );
$storecraft_furniture_promo_title       = get_theme_mod( 'storecraft_furniture_header_promo_title', __( 'Extra 20% Off*', 'storecraft-furniture' ) );
$storecraft_furniture_promo_subtitle    = get_theme_mod( 'storecraft_furniture_header_promo_subtitle', __( 'Limited Time Only', 'storecraft-furniture' ) );
$storecraft_furniture_social_links      = storecraft_furniture_get_footer_social_links();
$storecraft_furniture_header_class      = storecraft_furniture_get_header_modifier_class();

if ( empty( $storecraft_furniture_wishlist_url ) ) {
	$storecraft_furniture_wishlist_url = $storecraft_furniture_account_url;
}
?>

<a class="screen-reader-text skip-link" href="#skip-content"><?php esc_html_e( 'Skip to content', 'storecraft-furniture' ); ?></a>

<header id="header" class="<?php echo esc_attr( 'hbs-header hbs-header-v3 hbs-luxury-header ' . $storecraft_furniture_header_class ); ?>">
	<?php if ( $storecraft_furniture_show_topbar && ! empty( $storecraft_furniture_topbar_text ) ) : ?>
		<div class="hbs-h3-topbar hbs-topbar">
			<div class="container hbs-h3-topbar__inner">
				<p class="hbs-h3-topbar__announcement hbs-topbar-text"><?php echo esc_html( $storecraft_furniture_topbar_text ); ?></p>
				<div class="hbs-h3-topbar__meta">
					<?php if ( ! empty( $storecraft_furniture_social_links ) ) : ?>
						<div class="hbs-h3-topbar__socials" aria-label="<?php esc_attr_e( 'Social links', 'storecraft-furniture' ); ?>">
							<?php foreach ( $storecraft_furniture_social_links as $storecraft_furniture_social ) : ?>
								<a href="<?php echo esc_url( $storecraft_furniture_social['url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $storecraft_furniture_social['label'] ); ?>">
									<?php echo wp_kses( $storecraft_furniture_social['icon'], storecraft_furniture_get_svg_allowed_html() ); ?>
								</a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<?php if ( get_theme_mod( 'storecraft_furniture_show_currency', true ) ) : ?>
						<div class="hbs-h3-topbar__currency">
							<span class="hbs-currency-label"><?php echo esc_html( $storecraft_furniture_currency_text ); ?></span>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	<?php endif; ?>

	<div class="hbs-header-sticky-wrap">
		<div class="hbs-h3-main hbs-header-bar">
			<div class="container hbs-h3-main__inner hbs-header-bar-inner">
				<button type="button" class="hbs-h3-mobile-toggle hbs-mobile-toggle toggle nav-toggle mobile-nav-toggle" data-toggle-target=".menu-modal" data-toggle-body-class="showing-menu-modal" aria-expanded="false" data-set-focus=".close-nav-toggle" aria-label="<?php esc_attr_e( 'Toggle menu', 'storecraft-furniture' ); ?>">
					<span></span><span></span><span></span>
				</button>

				<div class="hbs-h3-brand hbs-header-brand">
					<a class="hbs-h3-logo hbs-logo-link" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home">
						<?php if ( has_custom_logo() ) : ?>
							<span class="hbs-logo-image"><?php the_custom_logo(); ?></span>
						<?php endif; ?>
						<?php if ( get_theme_mod( 'storecraft_furniture_show_site_title', true ) ) : ?>
							<?php $storecraft_furniture_blog_info = get_bloginfo( 'name' ); ?>
							<?php if ( ! empty( $storecraft_furniture_blog_info ) ) : ?>
								<?php if ( is_front_page() ) : ?>
									<span class="hbs-h3-logo__title hbs-site-name site-title"><?php bloginfo( 'name' ); ?></span>
								<?php else : ?>
									<span class="hbs-h3-logo__title hbs-site-name site-title"><?php bloginfo( 'name' ); ?></span>
								<?php endif; ?>
							<?php endif; ?>
						<?php endif; ?>
					</a>
				</div>

				<div class="hbs-h3-utilities hbs-h3-utilities--mobile hbs-header-actions">
					<?php get_template_part( 'template-parts/header/header', 'utilities' ); ?>
				</div>

				<?php if ( get_theme_mod( 'storecraft_furniture_show_search', true ) ) : ?>
					<div class="hbs-h3-search hbs-header-search">
						<?php
						global $storecraft_furniture_search_form_location;
						$storecraft_furniture_search_form_location = 'header';
						get_search_form();
						$storecraft_furniture_search_form_location = '';
						?>
					</div>
				<?php endif; ?>

				<?php if ( get_theme_mod( 'storecraft_furniture_show_header_promo', true ) && ( ! empty( $storecraft_furniture_promo_title ) || ! empty( $storecraft_furniture_promo_subtitle ) ) ) : ?>
					<div class="hbs-h3-promo-wrap">
						<button type="button" class="hbs-h3-promo" aria-expanded="false" aria-haspopup="true">
							<span class="hbs-h3-promo__icon" aria-hidden="true"><i class="fas fa-percent"></i></span>
							<span class="hbs-h3-promo__text">
								<?php if ( ! empty( $storecraft_furniture_promo_title ) ) : ?>
									<strong><?php echo esc_html( $storecraft_furniture_promo_title ); ?></strong>
								<?php endif; ?>
								<?php if ( ! empty( $storecraft_furniture_promo_subtitle ) ) : ?>
									<small><?php echo esc_html( $storecraft_furniture_promo_subtitle ); ?></small>
								<?php endif; ?>
							</span>
							<i class="fas fa-chevron-down hbs-h3-promo__caret" aria-hidden="true"></i>
						</button>
					</div>
				<?php endif; ?>
			</div>
		</div>

		<div class="hbs-h3-navbar">
			<div class="container hbs-h3-navbar__inner">
				<nav id="site-navigation" class="hbs-h3-nav hbs-primary-nav main-navigation" aria-label="<?php esc_attr_e( 'Primary Menu', 'storecraft-furniture' ); ?>">
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'primary',
							'menu_id'        => 'primary-menu',
							'menu_class'     => 'hbs-nav-menu hbs-h3-nav__menu primary-menu',
							'container'      => false,
							'fallback_cb'    => 'wp_page_menu',
							'depth'          => 3,
						)
					);
					?>
				</nav>

				<div class="hbs-h3-utilities hbs-h3-utilities--desktop hbs-header-actions">
					<?php get_template_part( 'template-parts/header/header', 'utilities' ); ?>
				</div>
			</div>
		</div>
	</div>

	<?php get_template_part( '/inc/modal-menu' ); ?>
</header>

<?php
$storecraft_furniture_show_inner_header = ( is_singular() || is_archive() || is_search() || ( is_home() && ! is_front_page() ) ) && ! is_front_page() && ! ( function_exists( 'is_product' ) && is_product() );
if ( $storecraft_furniture_show_inner_header ) :
	$storecraft_furniture_inner_title = storecraft_furniture_get_inner_page_title();
	?>
	<div id="inner-pages-header" class="hbs-inner-header">
		<div class="header-overlay"></div>
		<div class="header-content">
			<div class="container">
				<h1><?php echo esc_html( $storecraft_furniture_inner_title ); ?></h1>
				<div class="innheader-border"></div>
				<div class="theme-breadcrumb mt-2">
					<?php storecraft_furniture_breadcrumb(); ?>
				</div>
			</div>
		</div>
	</div>
<?php endif; ?>
