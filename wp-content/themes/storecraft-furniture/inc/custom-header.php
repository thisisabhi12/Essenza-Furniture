<?php
/**
 * Custom header implementation
 */

function storecraft_furniture_custom_header_setup() {
	add_theme_support( 'custom-header', apply_filters( 'storecraft_furniture_custom_header_args', array(
		'default-text-color' => 'fff',
		'header-text' 	     =>	false,
		'width'              => 1200,
		'height'             => 90,
		'flex-width'         => true,
		'flex-height'        => true,
		'wp-head-callback'   => 'storecraft_furniture_header_style',
	) ) );
}

add_action( 'after_setup_theme', 'storecraft_furniture_custom_header_setup' );

if ( ! function_exists( 'storecraft_furniture_header_style' ) ) :
/**
 * Styles the header image and text displayed on the blog
 *
 * @see storecraft_furniture_custom_header_setup().
 */
add_action( 'wp_enqueue_scripts', 'storecraft_furniture_header_style' );
function storecraft_furniture_header_style() {
	//Check if user has defined any header image.
	if ( get_header_image() ) :
	$storecraft_furniture_custom_css = "
        .main-header {
			background-image:url('".esc_url(get_header_image())."');
			background-position: bottom center;
			background-size: 100% 100%;
		}";
   	wp_add_inline_style( 'storecraft-furniture-basic-style', $storecraft_furniture_custom_css );
	endif;
}
endif; // storecraft_furniture_header_style