<?php
/**
 * Customizer Upgrade To Premium popup.
 *
 * Self-contained module — copy this entire folder into another free theme,
 * update only HUDA_CUP_CONFIG below, then require this file once.
 *
 * Behavior:
 * - Shows when Customizer opens.
 * - After close, does not show again on refresh (same browser tab/session).
 * - Shows again when the Customizer tab is closed and reopened (new session).
 *
 * @package Huda_Customizer_Upgrade_Popup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Theme-specific settings — change these when reusing in another theme.
 *
 * @return array
 */
function huda_cup_config() {
	static $config = null;

	if ( null !== $config ) {
		return $config;
	}

	$theme = wp_get_theme();

	$config = array(
		'theme_slug'  => 'storecraft',
		'text_domain' => 'storecraft',
		'buy_url'     => defined( 'STORECRAFT_BUY_NOW' ) ? STORECRAFT_BUY_NOW : 'https://hudawp.com/product/storecraft-woocommerce-wordpress-theme/',
		'screenshot'  => get_template_directory_uri() . '/screenshot.png',
		'coupon_code' => 'SAVE10',
		'coupon_text' => __( 'Get 10% OFF on Premium — use code', 'storecraft' ),
		'title'       => __( 'Upgrade To Premium', 'storecraft' ),
		'features'    => array(
			__( 'Multi-Currency Switcher', 'storecraft' ),
			__( 'AJAX Add to Cart', 'storecraft' ),
			__( 'Smart Wishlist', 'storecraft' ),
			__( 'Free Shipping Bar/Nudge', 'storecraft' ),
			__( 'Mega Menu Support', 'storecraft' ),
			__( 'Core Web Vitals Optimized', 'storecraft' ),
			__( 'Multiple Widget Areas', 'storecraft' ),
			__( 'SEO Friendly Structure', 'storecraft' ),
			__( 'And More Features', 'storecraft' ),
		),
		'version'     => $theme->exists() ? $theme->get( 'Version' ) : '1.0.0',
	);

	/**
	 * Filter popup config when reusing or extending from a child theme.
	 *
	 * @param array $config Popup configuration.
	 */
	$config = apply_filters( 'huda_cup_config', $config );

	return $config;
}

/**
 * Enqueue popup assets in the Customizer controls frame.
 */
function huda_cup_enqueue_assets() {
	$config   = huda_cup_config();
	$base_uri = get_template_directory_uri() . '/get-started/customizer-upgrade-popup';
	$version  = isset( $config['version'] ) ? $config['version'] : '1.0.0';

	wp_enqueue_style( 'dashicons' );

	wp_enqueue_style(
		'huda-cup-style',
		$base_uri . '/customizer-upgrade-popup.css',
		array( 'dashicons' ),
		$version
	);

	wp_enqueue_script(
		'huda-cup-script',
		$base_uri . '/customizer-upgrade-popup.js',
		array(),
		$version,
		true
	);

	wp_localize_script(
		'huda-cup-script',
		'hudaCupData',
		array(
			'storageKey' => 'huda_cup_dismissed_' . sanitize_key( $config['theme_slug'] ),
		)
	);
}
add_action( 'customize_controls_enqueue_scripts', 'huda_cup_enqueue_assets' );

/**
 * Print popup markup in the Customizer controls footer.
 */
function huda_cup_print_markup() {
	$config = huda_cup_config();
	?>
	<div id="huda-cup-overlay" class="huda-cup-overlay" hidden aria-hidden="true">
		<div class="huda-cup-dialog" role="dialog" aria-modal="true" aria-labelledby="huda-cup-title">
			<button type="button" class="huda-cup-close" aria-label="<?php esc_attr_e( 'Close', 'storecraft' ); ?>">
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</button>

			<div class="huda-cup-highlight" role="status">
				<span class="huda-cup-highlight-text">
					<?php echo esc_html( $config['coupon_text'] ); ?>
					<strong class="huda-cup-coupon"><?php echo esc_html( $config['coupon_code'] ); ?></strong>
				</span>
			</div>

			<div class="huda-cup-body">
				<div class="huda-cup-content">
					<h2 id="huda-cup-title" class="huda-cup-title"><?php echo esc_html( $config['title'] ); ?></h2>

					<h3 class="huda-cup-features-heading"><?php esc_html_e( 'Theme Features', 'storecraft' ); ?></h3>
					<ul class="huda-cup-features">
						<?php foreach ( (array) $config['features'] as $feature ) : ?>
							<li>
								<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
								<span><?php echo esc_html( $feature ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>

					<a class="huda-cup-buy-btn" href="<?php echo esc_url( $config['buy_url'] ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Buy Now Premium Theme', 'storecraft' ); ?>
					</a>
				</div>

				<div class="huda-cup-screenshot">
					<img
						src="<?php echo esc_url( $config['screenshot'] ); ?>"
						alt="<?php echo esc_attr( $config['title'] ); ?>"
						loading="lazy"
						width="600"
						height="450"
					/>
				</div>
			</div>
		</div>
	</div>
	<?php
}
add_action( 'customize_controls_print_footer_scripts', 'huda_cup_print_markup' );
