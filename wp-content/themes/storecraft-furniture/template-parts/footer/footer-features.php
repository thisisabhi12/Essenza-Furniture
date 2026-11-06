<?php
/**
 * Homepage features / USPs bar.
 *
 * @package Storecraft Furniture
 * @since 1.0
 */

$storecraft_furniture_features = storecraft_furniture_get_features_bar_items();

if ( empty( $storecraft_furniture_features ) ) {
	return;
}
?>

<section class="hbs-usps-bar" aria-label="<?php esc_attr_e( 'Store features', 'storecraft-furniture' ); ?>">
	<div class="container">
		<div class="hbs-usps-bar__grid">
			<?php foreach ( $storecraft_furniture_features as $storecraft_furniture_feature ) : ?>
				<div class="hbs-usps-bar__item">
					<span class="hbs-usps-bar__icon" aria-hidden="true">
						<?php echo wp_kses( storecraft_furniture_get_feature_icon_svg( $storecraft_furniture_feature['icon'] ), storecraft_furniture_get_svg_allowed_html() ); ?>
					</span>
					<?php if ( ! empty( $storecraft_furniture_feature['title'] ) ) : ?>
						<h3 class="hbs-usps-bar__title"><?php echo esc_html( $storecraft_furniture_feature['title'] ); ?></h3>
					<?php endif; ?>
					<?php if ( ! empty( $storecraft_furniture_feature['subtitle'] ) ) : ?>
						<p class="hbs-usps-bar__text"><?php echo esc_html( $storecraft_furniture_feature['subtitle'] ); ?></p>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
