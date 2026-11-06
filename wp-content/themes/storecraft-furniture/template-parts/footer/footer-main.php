<?php
/**
 * Main footer — Storecraft demo (footer-3) layout.
 *
 * @package Storecraft Furniture
 * @since 1.0
 */

$storecraft_furniture_news_kicker     = get_theme_mod( 'storecraft_furniture_footer_newsletter_kicker', __( 'Join our newsletter Get $10 Off', 'storecraft-furniture' ) );
$storecraft_furniture_news_heading    = get_theme_mod( 'storecraft_furniture_footer_newsletter_heading', __( 'Sign up for our newsletter and be the first to know about new arrivals', 'storecraft-furniture' ) );
$storecraft_furniture_news_placeholder = get_theme_mod( 'storecraft_furniture_footer_newsletter_placeholder', __( 'Email', 'storecraft-furniture' ) );
$storecraft_furniture_shop_heading    = get_theme_mod( 'storecraft_furniture_footer_shop_heading', __( 'Information', 'storecraft-furniture' ) );
$storecraft_furniture_service_heading = get_theme_mod( 'storecraft_furniture_footer_service_heading', __( 'Quick Links', 'storecraft-furniture' ) );
$storecraft_furniture_about_heading   = get_theme_mod( 'storecraft_furniture_footer_about_heading', __( 'Shop by Category', 'storecraft-furniture' ) );
$storecraft_furniture_phone           = get_theme_mod( 'storecraft_furniture_footer_phone', '+1 (800) 000-1234' );
$storecraft_furniture_support_text    = get_theme_mod( 'storecraft_furniture_footer_support_text', __( '24/7 customer support', 'storecraft-furniture' ) );
$storecraft_furniture_office_heading  = get_theme_mod( 'storecraft_furniture_footer_office_heading', __( 'Our Office', 'storecraft-furniture' ) );
$storecraft_furniture_office_address  = get_theme_mod( 'storecraft_furniture_footer_office_address', "74 Market Street, Suite 210,\nLos Angeles, CA 90017,\nUnited States" );
$storecraft_furniture_office_phone    = get_theme_mod( 'storecraft_furniture_footer_office_phone', '+1 (800) 456-7890' );
$storecraft_furniture_office_email    = get_theme_mod( 'storecraft_furniture_footer_office_email', 'demo@example.com' );
$storecraft_furniture_currency_text   = get_theme_mod( 'storecraft_furniture_header_language_text', __( 'USD', 'storecraft-furniture' ) );
$storecraft_furniture_social_links    = storecraft_furniture_get_footer_social_links();
$storecraft_furniture_privacy_url     = get_privacy_policy_url();
$storecraft_furniture_payment_image   = get_theme_mod( 'storecraft_furniture_footer_payment_image', '' );
?>

<div class="hbs-footer-v3__newsletter hbs-footer-newsletter">
	<div class="container hbs-footer-v3__newsletter-inner">
		<div class="hbs-footer-v3__newsletter-copy">
			<?php if ( ! empty( $storecraft_furniture_news_kicker ) ) : ?>
				<p class="hbs-footer-v3__newsletter-kicker"><?php echo esc_html( $storecraft_furniture_news_kicker ); ?></p>
			<?php endif; ?>
			<?php if ( ! empty( $storecraft_furniture_news_heading ) ) : ?>
				<h2 class="hbs-footer-v3__newsletter-title hbs-footer-newsletter-title"><?php echo esc_html( $storecraft_furniture_news_heading ); ?></h2>
			<?php endif; ?>
		</div>
		<div class="hbs-footer-v3__newsletter-form-wrap">
			<form class="hbs-footer-v3__newsletter-form hbs-footer-newsletter-form" action="#" method="post" onsubmit="return false;">
				<label class="screen-reader-text" for="hbs-footer-email"><?php esc_html_e( 'Email address', 'storecraft-furniture' ); ?></label>
				<input type="email" id="hbs-footer-email" name="hbs-footer-email" placeholder="<?php echo esc_attr( $storecraft_furniture_news_placeholder ); ?>" required />
				<button type="submit"><?php esc_html_e( 'Subscribe', 'storecraft-furniture' ); ?></button>
			</form>
			<p class="hbs-footer-v3__newsletter-consent">
				<?php esc_html_e( 'I agree to receive emails and accept the', 'storecraft-furniture' ); ?>
				<?php if ( $storecraft_furniture_privacy_url ) : ?>
					<a class="hbs-footer-v3__consent-link" href="<?php echo esc_url( $storecraft_furniture_privacy_url ); ?>"><?php esc_html_e( 'privacy policy', 'storecraft-furniture' ); ?></a>
				<?php else : ?>
					<?php esc_html_e( 'privacy policy', 'storecraft-furniture' ); ?>
				<?php endif; ?>.
			</p>
		</div>
	</div>
</div>

<div class="hbs-footer-v3__main hbs-footer-main">
	<div class="container">
		<div class="hbs-footer-v3__grid hbs-footer-menus">
			<div class="hbs-footer-v3__contact-col hbs-footer-col">
				<?php if ( ! empty( $storecraft_furniture_phone ) ) : ?>
					<p class="hbs-footer-v3__contact-line hbs-footer-v3__contact-line--phone">
						<i class="fas fa-phone" aria-hidden="true"></i>
						<span>
							<strong><?php esc_html_e( 'Call us now', 'storecraft-furniture' ); ?></strong>
							<?php echo esc_html( $storecraft_furniture_phone ); ?>
						</span>
					</p>
				<?php endif; ?>
				<?php if ( ! empty( $storecraft_furniture_support_text ) ) : ?>
					<p class="hbs-footer-v3__contact-line">
						<i class="far fa-clock" aria-hidden="true"></i>
						<span><?php echo esc_html( $storecraft_furniture_support_text ); ?></span>
					</p>
				<?php endif; ?>
				<?php if ( ! empty( $storecraft_furniture_social_links ) ) : ?>
					<div class="hbs-footer-v3__social-block">
						<h3 class="hbs-footer-v3__social-title"><?php esc_html_e( 'Follow us', 'storecraft-furniture' ); ?></h3>
						<div class="hbs-footer-v3__socials hbs-footer-social">
							<?php foreach ( $storecraft_furniture_social_links as $storecraft_furniture_social ) : ?>
								<a href="<?php echo esc_url( $storecraft_furniture_social['url'] ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr( $storecraft_furniture_social['label'] ); ?>">
									<?php echo wp_kses( $storecraft_furniture_social['icon'], storecraft_furniture_get_svg_allowed_html() ); ?>
								</a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endif; ?>
				<?php if ( get_theme_mod( 'storecraft_furniture_show_currency', true ) ) : ?>
					<div class="hbs-footer-v3__currency">
						<span class="hbs-footer-v3__currency-pill"><?php echo esc_html( $storecraft_furniture_currency_text ); ?></span>
					</div>
				<?php endif; ?>
			</div>

			<div class="hbs-footer-v3__links-col hbs-footer-col">
				<?php if ( ! empty( $storecraft_furniture_shop_heading ) ) : ?>
					<h3 class="hbs-footer-v3__widget-title hbs-footer-heading"><?php echo esc_html( $storecraft_furniture_shop_heading ); ?></h3>
				<?php endif; ?>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer-shop',
						'container'      => false,
						'menu_class'     => 'hbs-footer-v3__menu hbs-footer-menu',
						'depth'          => 1,
						'fallback_cb'    => 'storecraft_furniture_footer_menu_fallback',
					)
				);
				?>
			</div>

			<div class="hbs-footer-v3__links-col hbs-footer-col">
				<?php if ( ! empty( $storecraft_furniture_service_heading ) ) : ?>
					<h3 class="hbs-footer-v3__widget-title hbs-footer-heading"><?php echo esc_html( $storecraft_furniture_service_heading ); ?></h3>
				<?php endif; ?>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer-service',
						'container'      => false,
						'menu_class'     => 'hbs-footer-v3__menu hbs-footer-menu',
						'depth'          => 1,
						'fallback_cb'    => 'storecraft_furniture_footer_menu_fallback',
					)
				);
				?>
			</div>

			<div class="hbs-footer-v3__links-col hbs-footer-col">
				<?php if ( ! empty( $storecraft_furniture_about_heading ) ) : ?>
					<h3 class="hbs-footer-v3__widget-title hbs-footer-heading"><?php echo esc_html( $storecraft_furniture_about_heading ); ?></h3>
				<?php endif; ?>
				<?php
				wp_nav_menu(
					array(
						'theme_location' => 'footer-about',
						'container'      => false,
						'menu_class'     => 'hbs-footer-v3__menu hbs-footer-menu',
						'depth'          => 1,
						'fallback_cb'    => 'storecraft_furniture_footer_menu_fallback',
					)
				);
				?>
			</div>

			<div class="hbs-footer-v3__office-col hbs-footer-col">
				<?php if ( ! empty( $storecraft_furniture_office_heading ) ) : ?>
					<h3 class="hbs-footer-v3__widget-title hbs-footer-heading"><?php echo esc_html( $storecraft_furniture_office_heading ); ?></h3>
				<?php endif; ?>
				<?php if ( ! empty( $storecraft_furniture_office_address ) ) : ?>
					<p class="hbs-footer-v3__office-address"><?php echo nl2br( esc_html( $storecraft_furniture_office_address ) ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $storecraft_furniture_office_phone ) ) : ?>
					<p class="hbs-footer-v3__office-line"><?php echo esc_html( $storecraft_furniture_office_phone ); ?></p>
				<?php endif; ?>
				<?php if ( ! empty( $storecraft_furniture_office_email ) ) : ?>
					<p class="hbs-footer-v3__office-line">
						<a href="<?php echo esc_url( 'mailto:' . sanitize_email( $storecraft_furniture_office_email ) ); ?>"><?php echo esc_html( $storecraft_furniture_office_email ); ?></a>
					</p>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>

<div class="hbs-footer-v3__bottom">
	<div class="container hbs-footer-v3__bottom-inner">
		<nav class="hbs-footer-v3__policies" aria-label="<?php esc_attr_e( 'Footer policies', 'storecraft-furniture' ); ?>">
			<?php storecraft_furniture_render_footer_policy_links(); ?>
		</nav>
		<p class="hbs-footer-v3__copyright"><?php echo esc_html( storecraft_furniture_get_footer_copyright_text() ); ?></p>
		<?php if ( get_theme_mod( 'storecraft_furniture_footer_show_payments', true ) && ! empty( $storecraft_furniture_payment_image ) ) : ?>
			<div class="hbs-footer-v3__payments">
				<img src="<?php echo esc_url( $storecraft_furniture_payment_image ); ?>" alt="<?php esc_attr_e( 'Accepted payment methods', 'storecraft-furniture' ); ?>" loading="lazy" />
			</div>
		<?php endif; ?>
	</div>
</div>
