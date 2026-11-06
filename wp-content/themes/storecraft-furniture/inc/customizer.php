<?php
/**
 * storecraft-furniture: Customizer
 *
 * @subpackage storecraft-furniture
 * @since 1.0
 */

/**
 * Register a color control.
 *
 * @param WP_Customize_Manager $wp_customize Customizer object.
 * @param string               $id           Setting ID.
 * @param string               $label        Control label.
 * @param string               $section      Section ID.
 */
function storecraft_furniture_customize_color( $wp_customize, $id, $label, $section ) {
	$wp_customize->add_setting(
		$id,
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_hex_color',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Color_Control(
			$wp_customize,
			$id,
			array(
				'label'   => $label,
				'section' => $section,
			)
		)
	);
}

function storecraft_furniture_customize_register( $wp_customize ) {

	if ( ! class_exists( 'storecraft_furniture_Pro_Section' ) ) {

		/**
		 * Customizer section with an external Go Pro link.
		 */
		class storecraft_furniture_Pro_Section extends WP_Customize_Section {

			public $type = 'huda-pro-button';

			public $button_text = '';

			public $button_url = '';

			public function json() {
				$json                = parent::json();
				$json['button_text'] = $this->button_text;
				$json['button_url']  = esc_url( $this->button_url );

				return $json;
			}

			protected function render_template() {
				?>
				<li id="accordion-section-{{ data.id }}" class="accordion-section control-section control-section-{{ data.type }} cannot-expand">
					<h3 class="accordion-section-title">
						{{ data.title }}
						<# if ( data.button_text && data.button_url ) { #>
							<a href="{{ data.button_url }}" class="button button-secondary alignright" target="_blank" rel="noopener noreferrer">{{ data.button_text }}</a>
						<# } #>
					</h3>
				</li>
				<?php
			}
		}
	}

	$wp_customize->register_section_type( 'storecraft_furniture_Pro_Section' );

	$wp_customize->add_section(
		new storecraft_furniture_Pro_Section(
			$wp_customize,
			'storecraft_furniture_pro',
			array(
				'title'       => __( 'Storecraft Furniture Pro', 'storecraft-furniture' ),
				'priority'    => 0,
				'button_text' => __( 'Go Pro', 'storecraft-furniture' ),
				'button_url'  => 'https://hudawp.com/product/storecraft-multipurpose-woocommerce-wordpress-theme/',
			)
		)
	);

	$wp_customize->add_setting('storecraft_furniture_logo_size',array(
		'sanitize_callback'	=> 'storecraft_furniture_sanitize_float'
	));
	$wp_customize->add_control('storecraft_furniture_logo_size',array(
		'type' => 'range',
		'label' => __('Logo Size','storecraft-furniture'),
		'section' => 'title_tagline'
	));

	$wp_customize->add_setting('storecraft_furniture_logo_padding',array(
		'sanitize_callback'	=> 'esc_html'
	));
	$wp_customize->add_control('storecraft_furniture_logo_padding',array(
		'label' => __('Logo Margin','storecraft-furniture'),
		'section' => 'title_tagline'
	));

	$wp_customize->add_setting('storecraft_furniture_logo_top_padding',array(
		'default' => '',
		'sanitize_callback'	=> 'storecraft_furniture_sanitize_float'
	));
	$wp_customize->add_control('storecraft_furniture_logo_top_padding',array(
		'type' => 'number',
		'description' => __('Top','storecraft-furniture'),
		'section' => 'title_tagline',
	));

	$wp_customize->add_setting('storecraft_furniture_logo_bottom_padding',array(
		'default' => '',
		'sanitize_callback'	=> 'storecraft_furniture_sanitize_float'
	));
	$wp_customize->add_control('storecraft_furniture_logo_bottom_padding',array(
		'type' => 'number',
		'description' => __('Bottom','storecraft-furniture'),
		'section' => 'title_tagline',
	));

	$wp_customize->add_setting('storecraft_furniture_logo_left_padding',array(
		'default' => '',
		'sanitize_callback'	=> 'storecraft_furniture_sanitize_float'
	));
	$wp_customize->add_control('storecraft_furniture_logo_left_padding',array(
		'type' => 'number',
		'description' => __('Left','storecraft-furniture'),
		'section' => 'title_tagline',
	));

	$wp_customize->add_setting('storecraft_furniture_logo_right_padding',array(
		'default' => '',
		'sanitize_callback'	=> 'storecraft_furniture_sanitize_float'
 	));
 	$wp_customize->add_control('storecraft_furniture_logo_right_padding',array(
		'type' => 'number',
		'description' => __('Right','storecraft-furniture'),
		'section' => 'title_tagline',
    ));

	$wp_customize->add_setting('storecraft_furniture_show_site_title',array(
		'default' => true,
		'sanitize_callback'	=> 'storecraft_furniture_sanitize_checkbox'
	));
	$wp_customize->add_control('storecraft_furniture_show_site_title',array(
		'type' => 'checkbox',
		'label' => __('Show / Hide Site Title','storecraft-furniture'),
		'section' => 'title_tagline'
	));

	$wp_customize->add_setting( 'storecraft_furniture_site_title_color', array(
		'default' => '',
		'sanitize_callback' => 'sanitize_hex_color'
	));
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'storecraft_furniture_site_title_color', array(
		'label' => 'Title Color',
		'section' => 'title_tagline',
	)));

	$wp_customize->add_setting('storecraft_furniture_show_tagline',array(
		'default' => true,
		'sanitize_callback'	=> 'storecraft_furniture_sanitize_checkbox'
	));
	$wp_customize->add_control('storecraft_furniture_show_tagline',array(
		'type' => 'checkbox',
		'label' => __('Show / Hide Site Tagline','storecraft-furniture'),
		'section' => 'title_tagline'
	));

	$wp_customize->add_setting( 'storecraft_furniture_site_tagline_color', array(
		'default' => '',
		'sanitize_callback' => 'sanitize_hex_color'
	));
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'storecraft_furniture_site_tagline_color', array(
		'label' => 'Tagline Color',
		'section' => 'title_tagline',
	)));

	$wp_customize->add_panel( 'storecraft_furniture_panel_id', array(
		'priority' => 10,
		'capability' => 'edit_theme_options',
		'theme_supports' => '',
		'title' => __( 'Theme Settings', 'storecraft-furniture' ),
		'description' => __( 'Description of what this panel does.', 'storecraft-furniture' ),
	) );

	$wp_customize->add_section( 'storecraft_furniture_theme_options_section', array(
    	'title'      => __( 'General Settings', 'storecraft-furniture' ),
		'priority'   => 30,
		'panel' => 'storecraft_furniture_panel_id'
	) );

	$wp_customize->add_setting('storecraft_furniture_theme_options',array(
		'default' => 'One Column',
		'sanitize_callback' => 'storecraft_furniture_sanitize_choices'
	));
	$wp_customize->add_control('storecraft_furniture_theme_options',array(
		'type' => 'select',
		'label' => __('Blog Page Sidebar Layout','storecraft-furniture'),
		'section' => 'storecraft_furniture_theme_options_section',
		'choices' => array(
		   'Left Sidebar' => __('Left Sidebar','storecraft-furniture'),
		   'Right Sidebar' => __('Right Sidebar','storecraft-furniture'),
		   'One Column' => __('One Column','storecraft-furniture'),
		   'Grid Layout' => __('Grid Layout','storecraft-furniture')
		),
	));

	$wp_customize->add_setting('storecraft_furniture_single_post_sidebar',array(
		'default' => 'Right Sidebar',
		'sanitize_callback' => 'storecraft_furniture_sanitize_choices'
	));
	$wp_customize->add_control('storecraft_furniture_single_post_sidebar',array(
        'type' => 'select',
        'label' => __('Single Post Sidebar Layout','storecraft-furniture'),
        'section' => 'storecraft_furniture_theme_options_section',
        'choices' => array(
            'Left Sidebar' => __('Left Sidebar','storecraft-furniture'),
            'Right Sidebar' => __('Right Sidebar','storecraft-furniture'),
            'One Column' => __('One Column','storecraft-furniture')
        ),
	));

	$wp_customize->add_setting('storecraft_furniture_page_sidebar',array(
		'default' => 'One Column',
		'sanitize_callback' => 'storecraft_furniture_sanitize_choices'
	));
	$wp_customize->add_control('storecraft_furniture_page_sidebar',array(
        'type' => 'select',
        'label' => __('Page Sidebar Layout','storecraft-furniture'),
        'section' => 'storecraft_furniture_theme_options_section',
        'choices' => array(
            'Left Sidebar' => __('Left Sidebar','storecraft-furniture'),
            'Right Sidebar' => __('Right Sidebar','storecraft-furniture'),
            'One Column' => __('One Column','storecraft-furniture')
        ),
	));

	$wp_customize->add_setting('storecraft_furniture_archive_page_sidebar',array(
		'default' => 'One Column',
		'sanitize_callback' => 'storecraft_furniture_sanitize_choices'
	));
	$wp_customize->add_control('storecraft_furniture_archive_page_sidebar',array(
        'type' => 'select',
        'label' => __('Archive & Search Page Sidebar Layout','storecraft-furniture'),
        'section' => 'storecraft_furniture_theme_options_section',
        'choices' => array(
            'Left Sidebar' => __('Left Sidebar','storecraft-furniture'),
            'Right Sidebar' => __('Right Sidebar','storecraft-furniture'),
            'One Column' => __('One Column','storecraft-furniture'),
            'Grid Layout' => __('Grid Layout','storecraft-furniture')
        ),
	));
 
	/* ---------- Header Settings (new Storecraft Furniture header) ---------- */
	$wp_customize->add_section(
		'storecraft_furniture_header',
		array(
			'title'       => __( 'Header Settings', 'storecraft-furniture' ),
			'description' => __( 'Top bar, header actions, menu colors, and mobile menu. Assign the Primary Menu under Appearance → Menus.', 'storecraft-furniture' ),
			'priority'    => null,
			'panel'       => 'storecraft_furniture_panel_id',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_header_search_placeholder',
		array(
			'default'           => __( "Search 'Armchairs'", 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_header_search_placeholder',
		array(
			'label'   => __( 'Search Placeholder', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_show_header_promo',
		array(
			'default'           => true,
			'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_show_header_promo',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Show Promo Box', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_header_promo_title',
		array(
			'default'           => __( 'Extra 20% Off*', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_header_promo_title',
		array(
			'label'   => __( 'Promo Box Title', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_header_promo_subtitle',
		array(
			'default'           => __( 'Limited Time Only', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_header_promo_subtitle',
		array(
			'label'   => __( 'Promo Box Subtitle', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
			'type'    => 'text',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_show_header_help',
		array(
			'default'           => true,
			'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_show_header_help',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Show Help Menu', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	/* Top bar */
	$wp_customize->add_setting(
		'storecraft_furniture_show_topbar',
		array(
			'default'           => true,
			'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_show_topbar',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Show Top Bar', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_topbar_text',
		array(
			'default'           => __( 'Free Shipping on Orders Over $59', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_topbar_text',
		array(
			'type'    => 'text',
			'label'   => __( 'Top Bar Text', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_topbar_bg_color', __( 'Top Bar Background Color', 'storecraft-furniture' ), 'storecraft_furniture_header' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_topbar_text_color', __( 'Top Bar Text Color', 'storecraft-furniture' ), 'storecraft_furniture_header' );

	/* Header actions */
	$wp_customize->add_setting(
		'storecraft_furniture_show_currency',
		array(
			'default'           => true,
			'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_show_currency',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Show Currency Label', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_header_language_text',
		array(
			'default'           => 'USD',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_header_language_text',
		array(
			'type'    => 'text',
			'label'   => __( 'Currency Label Text', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_show_search',
		array(
			'default'           => true,
			'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_show_search',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Show Search Icon', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_show_account',
		array(
			'default'           => true,
			'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_show_account',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Show Account Icon', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_show_wishlist',
		array(
			'default'           => true,
			'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_show_wishlist',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Show Wishlist Icon', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_wishlist_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'storecraft_furniture_sanitize_url',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_wishlist_url',
		array(
			'type'        => 'url',
			'label'       => __( 'Wishlist Link', 'storecraft-furniture' ),
			'description' => __( 'Leave empty to use the My Account page.', 'storecraft-furniture' ),
			'section'     => 'storecraft_furniture_header',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_show_cart',
		array(
			'default'           => true,
			'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_show_cart',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Show Cart Icon', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	/* Header / menu colors */
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_header_bg_color', __( 'Header Background Color', 'storecraft-furniture' ), 'storecraft_furniture_header' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_header_title_color', __( 'Site Title Color', 'storecraft-furniture' ), 'storecraft_furniture_header' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_header_menu_color', __( 'Menu Link Color', 'storecraft-furniture' ), 'storecraft_furniture_header' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_header_menu_hover_color', __( 'Menu Hover / Active Color', 'storecraft-furniture' ), 'storecraft_furniture_header' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_headeraccicon_col', __( 'Header Icons Color', 'storecraft-furniture' ), 'storecraft_furniture_header' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_headercartnumbg_col', __( 'Cart Badge Background', 'storecraft-furniture' ), 'storecraft_furniture_header' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_headercartnum_col', __( 'Cart Badge Text Color', 'storecraft-furniture' ), 'storecraft_furniture_header' );

	/* Mobile menu */
	$wp_customize->add_setting(
		'storecraft_furniture_sidebar_show_account',
		array(
			'default'           => true,
			'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_sidebar_show_account',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Mobile Menu: Show Account Links', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_sidebar_show_currency',
		array(
			'default'           => true,
			'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_sidebar_show_currency',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Mobile Menu: Show Currency', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_sidebar_email',
		array(
			'default'           => get_option( 'admin_email' ),
			'sanitize_callback' => 'sanitize_email',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_sidebar_email',
		array(
			'type'    => 'email',
			'label'   => __( 'Mobile Menu Contact Email', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_sidebar_social_instagram',
		array(
			'default'           => '',
			'sanitize_callback' => 'storecraft_furniture_sanitize_url',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_sidebar_social_instagram',
		array(
			'type'    => 'url',
			'label'   => __( 'Mobile Menu Instagram URL', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_sidebar_social_facebook',
		array(
			'default'           => '',
			'sanitize_callback' => 'storecraft_furniture_sanitize_url',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_sidebar_social_facebook',
		array(
			'type'    => 'url',
			'label'   => __( 'Mobile Menu Facebook URL', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_sidebar_social_pinterest',
		array(
			'default'           => '',
			'sanitize_callback' => 'storecraft_furniture_sanitize_url',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_sidebar_social_pinterest',
		array(
			'type'    => 'url',
			'label'   => __( 'Mobile Menu Pinterest URL', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_header',
		)
	);

	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_sidebar_bg_color', __( 'Mobile Menu Background', 'storecraft-furniture' ), 'storecraft_furniture_header' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_sidebar_menu_color', __( 'Mobile Menu Text Color', 'storecraft-furniture' ), 'storecraft_furniture_header' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_sidebar_menu_active_bg_color', __( 'Mobile Menu Active Background', 'storecraft-furniture' ), 'storecraft_furniture_header' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_sidebar_social_color', __( 'Mobile Menu Social Icon Color', 'storecraft-furniture' ), 'storecraft_furniture_header' );

	/* ---------- Slider Settings ---------- */
	$wp_customize->add_section(
		'storecraft_furniture_slider_section',
		array(
			'title'       => __( 'Slider Settings', 'storecraft-furniture' ),
			'description' => __( 'Select pages for slider slides. Use page title, excerpt, and featured image.', 'storecraft-furniture' ),
			'panel'       => 'storecraft_furniture_panel_id',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_slider_show',
		array(
			'default'           => true,
			'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_slider_show',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Show / Hide Slider', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_slider_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_slider_subheading',
		array(
			'default'           => __( 'New Arrivals', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_slider_subheading',
		array(
			'type'    => 'text',
			'label'   => __( 'Slider Subheading', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_slider_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_slider_btn_text',
		array(
			'default'           => __( 'Shop Now', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_slider_btn_text',
		array(
			'type'    => 'text',
			'label'   => __( 'Slider Button Text', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_slider_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_slider_btn2_text',
		array(
			'default'           => __( 'Explore Collection', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_slider_btn2_text',
		array(
			'type'        => 'text',
			'label'       => __( 'Secondary Slider Button Text', 'storecraft-furniture' ),
			'description' => __( 'Shown from the second slide onward.', 'storecraft-furniture' ),
			'section'     => 'storecraft_furniture_slider_section',
		)
	);

	for ( $storecraft_furniture_i = 1; $storecraft_furniture_i <= 3; $storecraft_furniture_i++ ) {
		$wp_customize->add_setting(
			'storecraft_furniture_slider_page' . $storecraft_furniture_i,
			array(
				'default'           => 0,
				'sanitize_callback' => 'storecraft_furniture_sanitize_dropdown_pages',
			)
		);
		$wp_customize->add_control(
			'storecraft_furniture_slider_page' . $storecraft_furniture_i,
			array(
				'type'    => 'dropdown-pages',
				'label'   => sprintf(
					/* translators: %d: slide number */
					__( 'Select Slide Page %d', 'storecraft-furniture' ),
					$storecraft_furniture_i
				),
				'section' => 'storecraft_furniture_slider_section',
			)
		);
	}

	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_slider_title_color', __( 'Slider Title Color', 'storecraft-furniture' ), 'storecraft_furniture_slider_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_slider_subheading_color', __( 'Slider Subheading Color', 'storecraft-furniture' ), 'storecraft_furniture_slider_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_slider_text_color', __( 'Slider Description Color', 'storecraft-furniture' ), 'storecraft_furniture_slider_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_slider_btn_color', __( 'Slider Button Text Color', 'storecraft-furniture' ), 'storecraft_furniture_slider_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_slider_btn_border_color', __( 'Slider Button Border Color', 'storecraft-furniture' ), 'storecraft_furniture_slider_section' );

	/* ---------- Product Category Settings ---------- */
	$wp_customize->add_section(
		'storecraft_furniture_category_section',
		array(
			'title'       => __( 'Product Category Settings', 'storecraft-furniture' ),
			'description' => __( 'Requires WooCommerce. Displays product categories on the homepage.', 'storecraft-furniture' ),
			'panel'       => 'storecraft_furniture_panel_id',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_category_show',
		array(
			'default'           => true,
			'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_category_show',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Show / Hide Product Categories', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_category_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_category_title',
		array(
			'default'           => __( 'Shop by category', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_category_title',
		array(
			'type'    => 'text',
			'label'   => __( 'Section Title', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_category_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_category_count',
		array(
			'default'           => 6,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_category_count',
		array(
			'type'        => 'number',
			'label'       => __( 'Number of Categories', 'storecraft-furniture' ),
			'section'     => 'storecraft_furniture_category_section',
			'input_attrs' => array(
				'min' => 1,
				'max' => 12,
			),
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_category_btn_text',
		array(
			'default'           => __( 'View All Categories', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_category_btn_text',
		array(
			'type'    => 'text',
			'label'   => __( 'Button Text', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_category_section',
		)
	);

	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_category_bg_color', __( 'Section Background Color', 'storecraft-furniture' ), 'storecraft_furniture_category_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_category_title_color', __( 'Section Title Color', 'storecraft-furniture' ), 'storecraft_furniture_category_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_category_name_color', __( 'Category Name Color', 'storecraft-furniture' ), 'storecraft_furniture_category_section' );

	/* ---------- Products Settings ---------- */
	$wp_customize->add_section(
		'storecraft_furniture_products_section',
		array(
			'title'       => __( 'Products Settings', 'storecraft-furniture' ),
			'description' => __( 'Requires WooCommerce. Displays all published products on the homepage.', 'storecraft-furniture' ),
			'panel'       => 'storecraft_furniture_panel_id',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_products_show',
		array(
			'default'           => true,
			'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_products_show',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Show / Hide Products', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_products_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_products_title',
		array(
			'default'           => __( 'Featured Products', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_products_title',
		array(
			'type'    => 'text',
			'label'   => __( 'Section Title', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_products_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_products_btn_text',
		array(
			'default'           => __( 'View all', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_products_btn_text',
		array(
			'type'    => 'text',
			'label'   => __( 'Button Text', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_products_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_products_promo_kicker',
		array(
			'default'           => __( 'Living Room Refresh', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_products_promo_kicker',
		array(
			'type'    => 'text',
			'label'   => __( 'Promo Card Kicker', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_products_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_products_promo_title',
		array(
			'default'           => __( 'Up to 30% Off on Sofas & Tables', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_products_promo_title',
		array(
			'type'    => 'text',
			'label'   => __( 'Promo Card Title', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_products_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_products_promo_btn',
		array(
			'default'           => __( 'Shop Collection', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_products_promo_btn',
		array(
			'type'    => 'text',
			'label'   => __( 'Promo Card Button', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_products_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_products_promo_image',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'storecraft_furniture_products_promo_image',
			array(
				'label'   => __( 'Promo Card Background Image', 'storecraft-furniture' ),
				'section' => 'storecraft_furniture_products_section',
			)
		)
	);

	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_products_bg_color', __( 'Section Background Color', 'storecraft-furniture' ), 'storecraft_furniture_products_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_products_title_color', __( 'Section Title Color', 'storecraft-furniture' ), 'storecraft_furniture_products_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_products_link_color', __( 'View All Link Color', 'storecraft-furniture' ), 'storecraft_furniture_products_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_products_item_title_color', __( 'Product Title Color', 'storecraft-furniture' ), 'storecraft_furniture_products_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_products_price_color', __( 'Product Price Color', 'storecraft-furniture' ), 'storecraft_furniture_products_section' );

	/* ---------- Banner Settings ---------- */
	$wp_customize->add_section(
		'storecraft_furniture_banner_section',
		array(
			'title' => __( 'Banner Settings', 'storecraft-furniture' ),
			'panel' => 'storecraft_furniture_panel_id',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_banner_show',
		array(
			'default'           => true,
			'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_banner_show',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Show / Hide Banner', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_banner_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_banner_kicker',
		array(
			'default'           => __( 'New Arrival 2025', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_banner_kicker',
		array(
			'type'    => 'text',
			'label'   => __( 'Banner Kicker', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_banner_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_banner_title',
		array(
			'default'           => __( 'Designed For Modern Living', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_banner_title',
		array(
			'type'    => 'text',
			'label'   => __( 'Banner Title', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_banner_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_banner_text',
		array(
			'default'           => __( 'Minimalist sofas with premium fabrics, crafted to complement every contemporary interior.', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_banner_text',
		array(
			'type'    => 'textarea',
			'label'   => __( 'Banner Text', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_banner_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_banner_btn_text',
		array(
			'default'           => __( 'Shop Sofas', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_banner_btn_text',
		array(
			'type'    => 'text',
			'label'   => __( 'Primary Button Text', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_banner_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_banner_btn2_text',
		array(
			'default'           => __( 'Discover More', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_banner_btn2_text',
		array(
			'type'    => 'text',
			'label'   => __( 'Secondary Button Text', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_banner_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_banner_btn_url',
		array(
			'default'           => '',
			'sanitize_callback' => 'storecraft_furniture_sanitize_url',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_banner_btn_url',
		array(
			'type'        => 'url',
			'label'       => __( 'Button URL', 'storecraft-furniture' ),
			'description' => __( 'Leave empty to use the shop page.', 'storecraft-furniture' ),
			'section'     => 'storecraft_furniture_banner_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_banner_image',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'storecraft_furniture_banner_image',
			array(
				'label'   => __( 'Banner Image', 'storecraft-furniture' ),
				'section' => 'storecraft_furniture_banner_section',
			)
		)
	);

	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_banner_bg_color', __( 'Section Background Color', 'storecraft-furniture' ), 'storecraft_furniture_banner_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_banner_kicker_color', __( 'Kicker Color', 'storecraft-furniture' ), 'storecraft_furniture_banner_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_banner_title_color', __( 'Title Color', 'storecraft-furniture' ), 'storecraft_furniture_banner_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_banner_text_color', __( 'Text Color', 'storecraft-furniture' ), 'storecraft_furniture_banner_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_banner_btn_bg_color', __( 'Primary Button Background', 'storecraft-furniture' ), 'storecraft_furniture_banner_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_banner_btn_text_color', __( 'Primary Button Text Color', 'storecraft-furniture' ), 'storecraft_furniture_banner_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_banner_btn2_color', __( 'Secondary Button Color', 'storecraft-furniture' ), 'storecraft_furniture_banner_section' );

	/* ---------- Blog Settings ---------- */
	$wp_customize->add_section(
		'storecraft_furniture_blog_section',
		array(
			'title' => __( 'Blog Settings', 'storecraft-furniture' ),
			'panel' => 'storecraft_furniture_panel_id',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_blog_show',
		array(
			'default'           => true,
			'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_blog_show',
		array(
			'type'    => 'checkbox',
			'label'   => __( 'Show / Hide Blog', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_blog_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_blog_title',
		array(
			'default'           => __( 'News and Updates', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_blog_title',
		array(
			'type'    => 'text',
			'label'   => __( 'Section Title', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_blog_section',
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_blog_count',
		array(
			'default'           => 8,
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_blog_count',
		array(
			'type'        => 'number',
			'label'       => __( 'Number of Posts', 'storecraft-furniture' ),
			'section'     => 'storecraft_furniture_blog_section',
			'input_attrs' => array(
				'min' => 1,
				'max' => 12,
			),
		)
	);

	$wp_customize->add_setting(
		'storecraft_furniture_blog_btn_text',
		array(
			'default'           => __( 'View all', 'storecraft-furniture' ),
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'storecraft_furniture_blog_btn_text',
		array(
			'type'    => 'text',
			'label'   => __( 'Button Text', 'storecraft-furniture' ),
			'section' => 'storecraft_furniture_blog_section',
		)
	);

	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_blog_bg_color', __( 'Section Background Color', 'storecraft-furniture' ), 'storecraft_furniture_blog_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_blog_title_color', __( 'Section Title Color', 'storecraft-furniture' ), 'storecraft_furniture_blog_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_blog_link_color', __( 'Visit Blog Link Color', 'storecraft-furniture' ), 'storecraft_furniture_blog_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_blog_post_title_color', __( 'Post Title Color', 'storecraft-furniture' ), 'storecraft_furniture_blog_section' );
	storecraft_furniture_customize_color( $wp_customize, 'storecraft_furniture_blog_excerpt_color', __( 'Post Excerpt Color', 'storecraft-furniture' ), 'storecraft_furniture_blog_section' );

	//Footer
    $wp_customize->add_section( 'storecraft_furniture_footer', array(
    	'title'  => __( 'Footer Settings', 'storecraft-furniture' ),
		'description' => __( 'Assign menus under Appearance → Menus to Footer Shop, Footer Customer Service, and Footer About locations.', 'storecraft-furniture' ),
		'priority' => null,
		'panel' => 'storecraft_furniture_panel_id'
	) );

	$wp_customize->add_setting('storecraft_furniture_show_back_totop',array(
       'default' => true,
       'sanitize_callback'	=> 'storecraft_furniture_sanitize_checkbox'
    ));
    $wp_customize->add_control('storecraft_furniture_show_back_totop',array(
       'type' => 'checkbox',
       'label' => __('Show / Hide Back to Top','storecraft-furniture'),
       'section' => 'storecraft_furniture_footer'
    ));

    $wp_customize->add_setting('storecraft_furniture_footer_copy',array(
		'default' => '',
		'sanitize_callback'	=> 'sanitize_text_field'
	));	
    $wp_customize->add_control('storecraft_furniture_footer_copy',array(
		'label'	=> __('Copyright Text','storecraft-furniture'),
		'description' => __( 'Leave empty to use the default copyright. On the homepage it appears as uppercase text in the minimal black footer bar.', 'storecraft-furniture' ),
		'section' => 'storecraft_furniture_footer',
		'setting' => 'storecraft_furniture_footer_copy',
		'type' => 'text'
	));

	$wp_customize->add_setting('storecraft_furniture_footer_about_text',array(
		'default' => 'Your one-stop destination for premium beauty products. Enhance your natural glow with trusted skincare, makeup, and more.',
		'sanitize_callback' => 'sanitize_textarea_field'
	));
	$wp_customize->add_control('storecraft_furniture_footer_about_text',array(
		'label' => __('Brand Description','storecraft-furniture'),
		'section' => 'storecraft_furniture_footer',
		'type' => 'textarea'
	));

	$wp_customize->add_setting('storecraft_furniture_footer_logo_tag',array(
		'default' => 'Beauty',
		'sanitize_callback' => 'sanitize_text_field'
	));
	$wp_customize->add_control('storecraft_furniture_footer_logo_tag',array(
		'label' => __('Logo Tagline','storecraft-furniture'),
		'description' => __('Shown below site title when no custom logo is set.','storecraft-furniture'),
		'section' => 'storecraft_furniture_footer',
		'type' => 'text'
	));

	$wp_customize->add_setting('storecraft_furniture_footer_shop_heading',array(
		'default' => __( 'Information', 'storecraft-furniture' ),
		'sanitize_callback' => 'sanitize_text_field'
	));
	$wp_customize->add_control('storecraft_furniture_footer_shop_heading',array(
		'label' => __('Quick Links Column Heading','storecraft-furniture'),
		'section' => 'storecraft_furniture_footer',
		'type' => 'text'
	));

	$wp_customize->add_setting('storecraft_furniture_footer_service_heading',array(
		'default' => __( 'Quick Links', 'storecraft-furniture' ),
		'sanitize_callback' => 'sanitize_text_field'
	));
	$wp_customize->add_control('storecraft_furniture_footer_service_heading',array(
		'label' => __('Store Links Column Heading','storecraft-furniture'),
		'section' => 'storecraft_furniture_footer',
		'type' => 'text'
	));

	$wp_customize->add_setting('storecraft_furniture_footer_about_heading',array(
		'default' => __( 'Shop by Category', 'storecraft-furniture' ),
		'sanitize_callback' => 'sanitize_text_field'
	));
	$wp_customize->add_control('storecraft_furniture_footer_about_heading',array(
		'label' => __('About Column Heading','storecraft-furniture'),
		'section' => 'storecraft_furniture_footer',
		'type' => 'text'
	));

	$wp_customize->add_setting('storecraft_furniture_footer_social_heading',array(
		'default' => __( 'Social Platform', 'storecraft-furniture' ),
		'sanitize_callback' => 'sanitize_text_field'
	));
	$wp_customize->add_control('storecraft_furniture_footer_social_heading',array(
		'label' => __('Social Column Heading','storecraft-furniture'),
		'section' => 'storecraft_furniture_footer',
		'type' => 'text'
	));

	$wp_customize->add_setting('storecraft_furniture_footer_newsletter_kicker',array(
		'default' => __( 'Join our newsletter Get $10 Off', 'storecraft-furniture' ),
		'sanitize_callback' => 'sanitize_text_field'
	));
	$wp_customize->add_control('storecraft_furniture_footer_newsletter_kicker',array(
		'label' => __('Newsletter Kicker','storecraft-furniture'),
		'section' => 'storecraft_furniture_footer',
		'type' => 'text'
	));

	$wp_customize->add_setting('storecraft_furniture_footer_newsletter_heading',array(
		'default' => __( 'Sign up for our newsletter and be the first to know about new arrivals', 'storecraft-furniture' ),
		'sanitize_callback' => 'sanitize_text_field'
	));
	$wp_customize->add_control('storecraft_furniture_footer_newsletter_heading',array(
		'label' => __('Newsletter Heading','storecraft-furniture'),
		'section' => 'storecraft_furniture_footer',
		'type' => 'text'
	));

	$wp_customize->add_setting('storecraft_furniture_footer_newsletter_placeholder',array(
		'default' => __( 'Enter your email address', 'storecraft-furniture' ),
		'sanitize_callback' => 'sanitize_text_field'
	));
	$wp_customize->add_control('storecraft_furniture_footer_newsletter_placeholder',array(
		'label' => __('Newsletter Placeholder','storecraft-furniture'),
		'section' => 'storecraft_furniture_footer',
		'type' => 'text'
	));

	$storecraft_furniture_footer_contact_settings = array(
		'storecraft_furniture_footer_phone'           => array( __( 'Footer Phone', 'storecraft-furniture' ), '+1 (800) 000-1234' ),
		'storecraft_furniture_footer_support_text'  => array( __( 'Support Text', 'storecraft-furniture' ), __( '24/7 customer support', 'storecraft-furniture' ) ),
		'storecraft_furniture_footer_office_heading'  => array( __( 'Office Column Heading', 'storecraft-furniture' ), __( 'Our Office', 'storecraft-furniture' ) ),
		'storecraft_furniture_footer_office_address'  => array( __( 'Office Address', 'storecraft-furniture' ), "74 Market Street, Suite 210,\nLos Angeles, CA 90017,\nUnited States" ),
		'storecraft_furniture_footer_office_phone'  => array( __( 'Office Phone', 'storecraft-furniture' ), '+1 (800) 456-7890' ),
		'storecraft_furniture_footer_office_email'   => array( __( 'Office Email', 'storecraft-furniture' ), 'demo@example.com' ),
	);

	foreach ( $storecraft_furniture_footer_contact_settings as $storecraft_furniture_setting_id => $storecraft_furniture_setting_data ) {
		$wp_customize->add_setting(
			$storecraft_furniture_setting_id,
			array(
				'default'           => $storecraft_furniture_setting_data[1],
				'sanitize_callback' => ( 'storecraft_furniture_footer_office_address' === $storecraft_furniture_setting_id ) ? 'sanitize_textarea_field' : 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			$storecraft_furniture_setting_id,
			array(
				'label'   => $storecraft_furniture_setting_data[0],
				'section' => 'storecraft_furniture_footer',
				'type'    => ( 'storecraft_furniture_footer_office_address' === $storecraft_furniture_setting_id ) ? 'textarea' : 'text',
			)
		);
	}

	$social_networks = array(
		'instagram' => 'Instagram URL',
		'facebook'  => 'Facebook URL',
		'twitter'   => 'Twitter / X URL',
		'pinterest' => 'Pinterest URL',
		'youtube'   => 'YouTube URL',
	);
	foreach ( $social_networks as $social_key => $social_label ) {
		$wp_customize->add_setting(
			'storecraft_furniture_footer_social_' . $social_key,
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			'storecraft_furniture_footer_social_' . $social_key,
			array(
				'label'   => $social_label,
				'section' => 'storecraft_furniture_footer',
				'type'    => 'url',
			)
		);
	}

	$wp_customize->add_setting('storecraft_furniture_footer_show_payments',array(
		'default' => true,
		'sanitize_callback' => 'storecraft_furniture_sanitize_checkbox'
	));
	$wp_customize->add_control('storecraft_furniture_footer_show_payments',array(
		'type' => 'checkbox',
		'label' => __('Show Payment Icons','storecraft-furniture'),
		'section' => 'storecraft_furniture_footer'
	));

	$wp_customize->add_setting(
		'storecraft_furniture_footer_payment_image',
		array(
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'storecraft_furniture_footer_payment_image',
			array(
				'label'       => __( 'Payment Icons Image', 'storecraft-furniture' ),
				'description' => __( 'Upload one image for payment methods. When set, default payment badges are hidden.', 'storecraft-furniture' ),
				'section'     => 'storecraft_furniture_footer',
			)
		)
	);

	$wp_customize->add_setting( 'storecraft_furniture_footertext_color', array(
		'default' => '',
		'sanitize_callback' => 'sanitize_hex_color'
	));
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'storecraft_furniture_footertext_color', array(
		'label' => __( 'Text Color', 'storecraft-furniture' ),
		'section' => 'storecraft_furniture_footer',
	)));

	$wp_customize->add_setting( 'storecraft_furniture_footerbg_color', array(
		'default' => '',
		'sanitize_callback' => 'sanitize_hex_color'
	));
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'storecraft_furniture_footerbg_color', array(
		'label' => __( 'Background Color', 'storecraft-furniture' ),
		'section' => 'storecraft_furniture_footer',
	)));

	$wp_customize->add_setting( 'storecraft_furniture_footercopyright_color', array(
		'default' => '',
		'sanitize_callback' => 'sanitize_hex_color'
	));
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'storecraft_furniture_footercopyright_color', array(
		'label' => __( 'Copyright Color', 'storecraft-furniture' ),
		'section' => 'storecraft_furniture_footer',
	)));

	$wp_customize->add_setting( 'storecraft_furniture_footercopyrightbg_color', array(
		'default' => '',
		'sanitize_callback' => 'sanitize_hex_color'
	));
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'storecraft_furniture_footercopyrightbg_color', array(
		'label' => __( 'Copyright Background Color', 'storecraft-furniture' ),
		'section' => 'storecraft_furniture_footer',
	)));

	$wp_customize->add_setting( 'storecraft_furniture_footerscrolltotoptext_color', array(
		'default' => '',
		'sanitize_callback' => 'sanitize_hex_color'
	));
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'storecraft_furniture_footerscrolltotoptext_color', array(
		'label' => __( 'Scroll To Top Text Color', 'storecraft-furniture' ),
		'section' => 'storecraft_furniture_footer',
	)));

	$wp_customize->add_setting( 'storecraft_furniture_footerscrolltotopbg_color', array(
		'default' => '',
		'sanitize_callback' => 'sanitize_hex_color'
	));
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'storecraft_furniture_footerscrolltotopbg_color', array(
		'label' => __( 'Scroll To Top Background Color', 'storecraft-furniture' ),
		'section' => 'storecraft_furniture_footer',
	)));

	$wp_customize->add_setting( 'storecraft_furniture_footerscrolltotoptexthover_color', array(
		'default' => '',
		'sanitize_callback' => 'sanitize_hex_color'
	));
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'storecraft_furniture_footerscrolltotoptexthover_color', array(
		'label' => __( 'Scroll To Top Text Hover Color', 'storecraft-furniture' ),
		'section' => 'storecraft_furniture_footer',
	)));

	$wp_customize->add_setting( 'storecraft_furniture_footerscrolltotophover_color', array(
		'default' => '',
		'sanitize_callback' => 'sanitize_hex_color'
	));
	$wp_customize->add_control( new WP_Customize_Color_Control( $wp_customize, 'storecraft_furniture_footerscrolltotophover_color', array(
		'label' => __( 'Scroll To Top Hover Background', 'storecraft-furniture' ),
		'section' => 'storecraft_furniture_footer',
	)));




	

	$wp_customize->get_setting( 'blogname' )->transport          = 'postMessage';
	$wp_customize->get_setting( 'blogdescription' )->transport   = 'postMessage';
	$wp_customize->get_setting( 'header_textcolor' )->transport  = 'postMessage';

	$wp_customize->selective_refresh->add_partial( 'blogname', array(
		'selector' => '.site-title a',
		'render_callback' => 'storecraft_furniture_customize_partial_blogname',
	) );
	$wp_customize->selective_refresh->add_partial( 'blogdescription', array(
		'selector' => '.site-description',
		'render_callback' => 'storecraft_furniture_customize_partial_blogdescription',
	) );
}
add_action( 'customize_register', 'storecraft_furniture_customize_register' );

function storecraft_furniture_customize_partial_blogname() {
	bloginfo( 'name' );
}

function storecraft_furniture_customize_partial_blogdescription() {
	bloginfo( 'description' );
}

if (class_exists('WP_Customize_Control')) {

   	class storecraft_furniture_Fontawesome_Icon_Chooser extends WP_Customize_Control {

      	public $type = 'icon';

      	public function render_content() { ?>
	     	<label>
	            <span class="customize-control-title">
	               <?php echo esc_html($this->label); ?>
	            </span>

	            <?php if ($this->description) { ?>
	                <span class="description customize-control-description">
	                   <?php echo wp_kses_post($this->description); ?>
	                </span>
	            <?php } ?>

	            <div class="storecraft-furniture-selected-icon">
	                <i class="fa <?php echo esc_attr($this->value()); ?>"></i>
	                <span><i class="fa fa-angle-down"></i></span>
	            </div>

	            <ul class="storecraft-furniture-icon-list clearfix">
	                <?php
	                $storecraft_furniture_font_awesome_icon_array = storecraft_furniture_font_awesome_icon_array();
	                foreach ($storecraft_furniture_font_awesome_icon_array as $storecraft_furniture_font_awesome_icon) {
	                   $storecraft_furniture_icon_class = $this->value() == $storecraft_furniture_font_awesome_icon ? 'icon-active' : '';
	                   echo '<li class="' . esc_attr( $storecraft_furniture_icon_class ) . '"><i class="' . esc_attr( $storecraft_furniture_font_awesome_icon ) . '"></i></li>';
	                }
	                ?>
	            </ul>
	            <input type="hidden" value="<?php echo esc_attr( $this->value() ); ?>" <?php $this->link(); ?> />
	        </label>
	        <?php
      	}
  	}
}
function storecraft_furniture_customizer_script() {
	$version = wp_get_theme()->get( 'Version' );

	wp_enqueue_style( 'storecraft-furniture-fontawesome', esc_url( get_template_directory_uri() ) . '/assets/css/fontawesome-all.css' );
	wp_enqueue_style(
		'storecraft-furniture-customize-controls',
		get_theme_file_uri( 'assets/css/customize-controls.css' ),
		array( 'customize-controls' ),
		$version
	);
	wp_enqueue_script(
		'storecraft-furniture-customize-pro-section',
		get_theme_file_uri( 'assets/js/customize-pro-section.js' ),
		array( 'customize-controls' ),
		$version,
		true
	);
}
add_action( 'customize_controls_enqueue_scripts', 'storecraft_furniture_customizer_script' );