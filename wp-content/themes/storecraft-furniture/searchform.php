<?php
/**
 * Template for displaying search forms in storecraft-furniture
 *
 * @subpackage storecraft-furniture
 * @since 1.0
 * @version 0.1
 */

global $storecraft_furniture_search_form_location;

if ( 'header' === $storecraft_furniture_search_form_location ) {
	$storecraft_furniture_search_placeholder = get_theme_mod(
		'storecraft_furniture_header_search_placeholder',
		__( "Search 'Armchairs'", 'storecraft-furniture' )
	);
	?>
	<form class="hbs-h3-search__form search-form" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<?php if ( class_exists( 'WooCommerce' ) ) : ?>
			<input type="hidden" name="post_type" value="product" />
		<?php endif; ?>
		<label class="screen-reader-text" for="hbs-header-search-field"><?php esc_html_e( 'Search for:', 'storecraft-furniture' ); ?></label>
		<input id="hbs-header-search-field" type="search" class="hbs-h3-search__input search-field" name="s" placeholder="<?php echo esc_attr( $storecraft_furniture_search_placeholder ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" />
		<button type="submit" class="hbs-h3-search__submit search-submit">
			<span class="hbs-h3-search__submit-text"><?php esc_html_e( 'Search', 'storecraft-furniture' ); ?></span>
			<i class="fas fa-search" aria-hidden="true"></i>
		</button>
	</form>
	<?php
	return;
}
?>

<form method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label>
		<span class="screen-reader-text"><?php esc_html_e( 'Search for:', 'storecraft-furniture' ); ?></span>
		<input type="search" class="search-field" placeholder="<?php echo esc_attr_x( 'Search', 'placeholder', 'storecraft-furniture' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" name="s" />
	</label>
	<button type="submit" class="search-submit"><?php echo esc_html_x( 'Search', 'submit button', 'storecraft-furniture' ); ?></button>
</form>
