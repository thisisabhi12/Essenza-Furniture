<?php
/**
 * Template Name: Custom Home
 *
 * @package Storecraft Furniture
 * @since 1.0
 */

get_header();
?>

<main id="skip-content" role="main">

	<?php
	/* ---------- Hero Slider ---------- */
	$storecraft_furniture_slider_show = get_theme_mod( 'storecraft_furniture_slider_show', true );
	if ( $storecraft_furniture_slider_show ) :

		$storecraft_furniture_slider_pages = array();
		for ( $storecraft_furniture_i = 1; $storecraft_furniture_i <= 3; $storecraft_furniture_i++ ) {
			$storecraft_furniture_mod = absint( get_theme_mod( 'storecraft_furniture_slider_page' . $storecraft_furniture_i ) );
			if ( $storecraft_furniture_mod > 0 ) {
				$storecraft_furniture_slider_pages[] = $storecraft_furniture_mod;
			}
		}

		if ( ! empty( $storecraft_furniture_slider_pages ) ) :
			$storecraft_furniture_slider_query = new WP_Query(
				array(
					'post_type'      => 'page',
					'post__in'       => $storecraft_furniture_slider_pages,
					'orderby'        => 'post__in',
					'posts_per_page' => 3,
				)
			);

			if ( $storecraft_furniture_slider_query->have_posts() ) :
				$storecraft_furniture_slides = array();
				while ( $storecraft_furniture_slider_query->have_posts() ) {
					$storecraft_furniture_slider_query->the_post();

					$storecraft_furniture_slide_excerpt = '';
					if ( has_excerpt() ) {
						$storecraft_furniture_slide_excerpt = get_the_excerpt();
					} else {
						$storecraft_furniture_slide_raw = get_post_field( 'post_content', get_the_ID() );
						if ( $storecraft_furniture_slide_raw ) {
							$storecraft_furniture_slide_excerpt = wp_strip_all_tags( $storecraft_furniture_slide_raw );
						}
					}
					$storecraft_furniture_slide_excerpt = $storecraft_furniture_slide_excerpt ? wp_trim_words( $storecraft_furniture_slide_excerpt, 28, '…' ) : '';

					$storecraft_furniture_slides[] = array(
						'id'      => get_the_ID(),
						'title'   => get_the_title(),
						'url'     => get_permalink(),
						'excerpt' => $storecraft_furniture_slide_excerpt,
						'image'   => get_the_post_thumbnail_url( get_the_ID(), 'full' ),
					);
				}
				wp_reset_postdata();

				$storecraft_furniture_slide_count = count( $storecraft_furniture_slides );
				$storecraft_furniture_btn_text    = get_theme_mod( 'storecraft_furniture_slider_btn_text', __( 'Shop Now', 'storecraft-furniture' ) );
				$storecraft_furniture_btn2_text   = get_theme_mod( 'storecraft_furniture_slider_btn2_text', __( 'Explore Collection', 'storecraft-furniture' ) );
				$storecraft_furniture_subheading  = get_theme_mod( 'storecraft_furniture_slider_subheading', __( 'New Arrival', 'storecraft-furniture' ) );
				?>
				<section id="slider" class="hbs-slider-section hbs-hero-demo hbs-hero-banner" aria-label="<?php esc_attr_e( 'Hero banner', 'storecraft-furniture' ); ?>">
					<div class="hbs-hero-demo__outer">
						<div id="carouselExampleIndicators" class="carousel slide hbs-hero-carousel hbs-hero-demo__viewport" data-ride="carousel">
							<?php if ( $storecraft_furniture_slide_count > 1 ) : ?>
								<ol class="carousel-indicators">
									<?php for ( $storecraft_furniture_i = 0; $storecraft_furniture_i < $storecraft_furniture_slide_count; $storecraft_furniture_i++ ) : ?>
										<li data-target="#carouselExampleIndicators" data-slide-to="<?php echo esc_attr( $storecraft_furniture_i ); ?>" class="<?php echo ( 0 === $storecraft_furniture_i ) ? 'active' : ''; ?>"></li>
									<?php endfor; ?>
								</ol>
							<?php endif; ?>

							<div class="carousel-inner" role="listbox">
								<?php foreach ( $storecraft_furniture_slides as $storecraft_furniture_index => $storecraft_furniture_slide ) : ?>
									<div class="carousel-item<?php echo ( 0 === $storecraft_furniture_index ) ? ' active' : ''; ?>">
										<div class="hbs-slider-slide"<?php echo $storecraft_furniture_slide['image'] ? ' style="background-image:url(' . esc_url( $storecraft_furniture_slide['image'] ) . ');"' : ''; ?>>
											<span class="hbs-slider-overlay" aria-hidden="true"></span>
											<div class="container hbs-slider-container">
												<div class="content hbs-slider-content">
													<?php if ( ! empty( $storecraft_furniture_subheading ) ) : ?>
														<p class="hbs-slider-subheading"><?php echo esc_html( $storecraft_furniture_subheading ); ?></p>
													<?php endif; ?>
													<h2 class="hbs-slider-title"><?php echo esc_html( $storecraft_furniture_slide['title'] ); ?></h2>
													<?php if ( ! empty( $storecraft_furniture_slide['excerpt'] ) ) : ?>
														<p class="hbs-slider-description"><?php echo esc_html( $storecraft_furniture_slide['excerpt'] ); ?></p>
													<?php endif; ?>
													<div class="hbs-slider-buttons read-btn">
														<?php if ( ! empty( $storecraft_furniture_btn_text ) ) : ?>
															<a class="sbtn1" href="<?php echo esc_url( $storecraft_furniture_slide['url'] ); ?>"><?php echo esc_html( $storecraft_furniture_btn_text ); ?></a>
														<?php endif; ?>
														<?php if ( ! empty( $storecraft_furniture_btn2_text ) && $storecraft_furniture_index > 0 ) : ?>
															<a class="sbtn1 sbtn1--ghost" href="<?php echo esc_url( $storecraft_furniture_slide['url'] ); ?>"><?php echo esc_html( $storecraft_furniture_btn2_text ); ?></a>
														<?php endif; ?>
													</div>
												</div>
											</div>
										</div>
									</div>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
				</section>
				<?php
			endif;
		endif;
	endif;
	?>

	<?php
	/* ---------- Product Categories Carousel ---------- */
	$storecraft_furniture_cat_show = get_theme_mod( 'storecraft_furniture_category_show', true );
	if ( $storecraft_furniture_cat_show && class_exists( 'WooCommerce' ) ) :

		$storecraft_furniture_cat_count = absint( get_theme_mod( 'storecraft_furniture_category_count', 10 ) );
		if ( $storecraft_furniture_cat_count < 1 ) {
			$storecraft_furniture_cat_count = 10;
		}

		$storecraft_furniture_exclude = array();
		$storecraft_furniture_uncat   = get_option( 'default_product_cat' );
		if ( $storecraft_furniture_uncat ) {
			$storecraft_furniture_exclude[] = (int) $storecraft_furniture_uncat;
		}

		$storecraft_furniture_product_cats = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'number'     => $storecraft_furniture_cat_count,
				'exclude'    => $storecraft_furniture_exclude,
			)
		);

		if ( ! empty( $storecraft_furniture_product_cats ) && ! is_wp_error( $storecraft_furniture_product_cats ) ) :
			?>
			<section id="productcategory-section" class="hbs-category-section hbs-cat-carousel-section" aria-label="<?php esc_attr_e( 'Product categories', 'storecraft-furniture' ); ?>" data-count="<?php echo esc_attr( count( $storecraft_furniture_product_cats ) ); ?>">
				<div class="container-fluid">
					<div class="hbs-cat-carousel__wrap" data-hbs-carousel="categories">
						<button type="button" class="hbs-cat-carousel__arrow hbs-cat-carousel__arrow--prev" aria-label="<?php esc_attr_e( 'Previous categories', 'storecraft-furniture' ); ?>" disabled>
							<i class="fas fa-chevron-left" aria-hidden="true"></i>
						</button>
						<div class="hbs-cat-carousel__viewport">
							<div class="hbs-cat-carousel__track">
								<?php foreach ( $storecraft_furniture_product_cats as $storecraft_furniture_term ) : ?>
									<?php
									$storecraft_furniture_thumb_id = get_term_meta( $storecraft_furniture_term->term_id, 'thumbnail_id', true );
									$storecraft_furniture_cat_link = get_term_link( $storecraft_furniture_term );
									if ( is_wp_error( $storecraft_furniture_cat_link ) ) {
										continue;
									}
									?>
									<a class="hbs-cat-carousel__card hbs-cat-card" href="<?php echo esc_url( $storecraft_furniture_cat_link ); ?>">
										<span class="hbs-cat-carousel__media hbs-cat-media">
											<?php
											if ( $storecraft_furniture_thumb_id ) {
												echo wp_get_attachment_image( $storecraft_furniture_thumb_id, 'woocommerce_thumbnail', false, array( 'alt' => esc_attr( $storecraft_furniture_term->name ) ) );
											} elseif ( function_exists( 'wc_placeholder_img' ) ) {
												echo wp_kses_post( wc_placeholder_img( 'woocommerce_thumbnail' ) );
											}
											?>
										</span>
										<span class="hbs-cat-carousel__name hbs-cat-name"><?php echo esc_html( $storecraft_furniture_term->name ); ?></span>
									</a>
								<?php endforeach; ?>
							</div>
						</div>
						<button type="button" class="hbs-cat-carousel__arrow hbs-cat-carousel__arrow--next" aria-label="<?php esc_attr_e( 'Next categories', 'storecraft-furniture' ); ?>">
							<i class="fas fa-chevron-right" aria-hidden="true"></i>
						</button>
					</div>
				</div>
			</section>
			<?php
		endif;
	endif;
	?>

	<?php
	/* ---------- Featured Products ---------- */
	$storecraft_furniture_products_show = get_theme_mod( 'storecraft_furniture_products_show', true );
	if ( $storecraft_furniture_products_show && class_exists( 'WooCommerce' ) ) :

		$storecraft_furniture_products_query = new WP_Query(
			array(
				'post_type'           => 'product',
				'post_status'         => 'publish',
				'posts_per_page'      => 12,
				'ignore_sticky_posts' => true,
				'orderby'             => 'menu_order title',
				'order'               => 'ASC',
				'tax_query'           => array(
					array(
						'taxonomy' => 'product_visibility',
						'field'    => 'name',
						'terms'    => array( 'exclude-from-catalog', 'exclude-from-search' ),
						'operator' => 'NOT IN',
					),
				),
			)
		);

		if ( $storecraft_furniture_products_query->have_posts() ) :
			$storecraft_furniture_products_title = get_theme_mod( 'storecraft_furniture_products_title', __( 'Featured Products', 'storecraft-furniture' ) );
			$storecraft_furniture_shop_url       = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : '';
			$storecraft_furniture_promo_kicker   = get_theme_mod( 'storecraft_furniture_products_promo_kicker', __( 'Living Room Refresh', 'storecraft-furniture' ) );
			$storecraft_furniture_promo_title    = get_theme_mod( 'storecraft_furniture_products_promo_title', __( 'Up to 30% Off on Sofas & Tables', 'storecraft-furniture' ) );
			$storecraft_furniture_promo_btn      = get_theme_mod( 'storecraft_furniture_products_promo_btn', __( 'Shop Collection', 'storecraft-furniture' ) );
			$storecraft_furniture_promo_image    = get_theme_mod( 'storecraft_furniture_products_promo_image', '' );
			?>
			<section id="products-section" class="hbs-products-section hbs-featured-section" aria-labelledby="hbs-featured-title">
				<div class="container-fluid">
					<?php if ( ! empty( $storecraft_furniture_products_title ) ) : ?>
						<h2 id="hbs-featured-title" class="hbs-featured-section__heading"><?php echo esc_html( $storecraft_furniture_products_title ); ?></h2>
					<?php endif; ?>

					<div class="hbs-featured-section__layout">
						<aside class="hbs-featured-promo">
							<?php if ( $storecraft_furniture_promo_image ) : ?>
								<div class="hbs-featured-promo__media" aria-hidden="true">
									<img src="<?php echo esc_url( $storecraft_furniture_promo_image ); ?>" alt="" loading="lazy" />
								</div>
							<?php endif; ?>
							<div class="hbs-featured-promo__body">
								<?php if ( ! empty( $storecraft_furniture_promo_kicker ) ) : ?>
									<p class="hbs-featured-promo__kicker"><?php echo esc_html( $storecraft_furniture_promo_kicker ); ?></p>
								<?php endif; ?>
								<?php if ( ! empty( $storecraft_furniture_promo_title ) ) : ?>
									<h3 class="hbs-featured-promo__title"><?php echo esc_html( $storecraft_furniture_promo_title ); ?></h3>
								<?php endif; ?>
								<?php if ( $storecraft_furniture_shop_url && ! empty( $storecraft_furniture_promo_btn ) ) : ?>
									<a class="hbs-featured-promo__btn" href="<?php echo esc_url( $storecraft_furniture_shop_url ); ?>"><?php echo esc_html( $storecraft_furniture_promo_btn ); ?></a>
								<?php endif; ?>
							</div>
						</aside>

						<div class="hbs-featured-slider" data-hbs-carousel="products">
							<button type="button" class="hbs-featured-slider__arrow hbs-featured-slider__arrow--prev" aria-label="<?php esc_attr_e( 'Previous products', 'storecraft-furniture' ); ?>" disabled>
								<i class="fas fa-chevron-left" aria-hidden="true"></i>
							</button>
							<div class="hbs-featured-slider__viewport">
								<div class="hbs-featured-slider__track">
									<?php
									while ( $storecraft_furniture_products_query->have_posts() ) :
										$storecraft_furniture_products_query->the_post();
										global $product;
										if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
											continue;
										}
										echo storecraft_furniture_get_featured_product_card_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
									endwhile;
									wp_reset_postdata();
									?>
								</div>
							</div>
							<button type="button" class="hbs-featured-slider__arrow hbs-featured-slider__arrow--next" aria-label="<?php esc_attr_e( 'Next products', 'storecraft-furniture' ); ?>">
								<i class="fas fa-chevron-right" aria-hidden="true"></i>
							</button>
						</div>
					</div>
				</div>
			</section>
			<?php
		endif;
	endif;
	?>

	<?php
	/* ---------- Banner / Living Section ---------- */
	$storecraft_furniture_banner_show = get_theme_mod( 'storecraft_furniture_banner_show', true );
	if ( $storecraft_furniture_banner_show ) :

		$storecraft_furniture_banner_kicker = get_theme_mod( 'storecraft_furniture_banner_kicker', __( 'New Arrival 2025', 'storecraft-furniture' ) );
		$storecraft_furniture_banner_title  = get_theme_mod( 'storecraft_furniture_banner_title', __( 'Designed For Modern Living', 'storecraft-furniture' ) );
		$storecraft_furniture_banner_text   = get_theme_mod( 'storecraft_furniture_banner_text', __( 'Minimalist sofas with premium fabrics, crafted to complement every contemporary interior.', 'storecraft-furniture' ) );
		$storecraft_furniture_banner_btn    = get_theme_mod( 'storecraft_furniture_banner_btn_text', __( 'Shop Sofas', 'storecraft-furniture' ) );
		$storecraft_furniture_banner_btn2   = get_theme_mod( 'storecraft_furniture_banner_btn2_text', __( 'Discover More', 'storecraft-furniture' ) );
		$storecraft_furniture_banner_url    = get_theme_mod( 'storecraft_furniture_banner_btn_url', '' );
		$storecraft_furniture_banner_img    = get_theme_mod( 'storecraft_furniture_banner_image', '' );

		if ( empty( $storecraft_furniture_banner_url ) && function_exists( 'wc_get_page_permalink' ) ) {
			$storecraft_furniture_banner_url = wc_get_page_permalink( 'shop' );
		}

		if ( ! empty( $storecraft_furniture_banner_title ) || ! empty( $storecraft_furniture_banner_img ) ) :
			?>
			<section id="banner-section" class="hbs-banner-section hbs-living-banner" aria-labelledby="hbs-living-title">
				<div class="container">
					<div class="hbs-living-banner__layout hbs-banner-inner<?php echo $storecraft_furniture_banner_img ? ' has-image' : ''; ?>">
						<?php if ( $storecraft_furniture_banner_img ) : ?>
							<div class="hbs-living-banner__media hbs-banner-media">
								<img src="<?php echo esc_url( $storecraft_furniture_banner_img ); ?>" alt="<?php echo esc_attr( $storecraft_furniture_banner_title ); ?>" loading="lazy" />
							</div>
						<?php endif; ?>
						<div class="hbs-living-banner__content hbs-banner-content">
							<?php if ( ! empty( $storecraft_furniture_banner_kicker ) ) : ?>
								<p class="hbs-living-banner__eyebrow hbs-banner-kicker"><?php echo esc_html( $storecraft_furniture_banner_kicker ); ?></p>
							<?php endif; ?>
							<?php if ( ! empty( $storecraft_furniture_banner_title ) ) : ?>
								<h2 id="hbs-living-title" class="hbs-living-banner__heading hbs-banner-title"><?php echo esc_html( $storecraft_furniture_banner_title ); ?></h2>
							<?php endif; ?>
							<?php if ( ! empty( $storecraft_furniture_banner_text ) ) : ?>
								<p class="hbs-living-banner__text hbs-banner-text"><?php echo esc_html( $storecraft_furniture_banner_text ); ?></p>
							<?php endif; ?>
							<div class="hbs-living-banner__actions hbs-banner-actions">
								<?php if ( ! empty( $storecraft_furniture_banner_btn ) && ! empty( $storecraft_furniture_banner_url ) ) : ?>
									<a class="hbs-living-banner__btn hbs-living-banner__btn--primary hbs-banner-btn hbs-banner-btn--primary" href="<?php echo esc_url( $storecraft_furniture_banner_url ); ?>"><?php echo esc_html( $storecraft_furniture_banner_btn ); ?></a>
								<?php endif; ?>
								<?php if ( ! empty( $storecraft_furniture_banner_btn2 ) && ! empty( $storecraft_furniture_banner_url ) ) : ?>
									<a class="hbs-living-banner__btn hbs-living-banner__btn--secondary hbs-banner-btn hbs-banner-btn--secondary" href="<?php echo esc_url( $storecraft_furniture_banner_url ); ?>"><?php echo esc_html( $storecraft_furniture_banner_btn2 ); ?></a>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
			</section>
			<?php
		endif;
	endif;
	?>

	<?php
	/* ---------- Blog Section ---------- */
	$storecraft_furniture_blog_show = get_theme_mod( 'storecraft_furniture_blog_show', true );
	if ( $storecraft_furniture_blog_show ) :

		$storecraft_furniture_blog_num = absint( get_theme_mod( 'storecraft_furniture_blog_count', 8 ) );
		if ( $storecraft_furniture_blog_num < 1 ) {
			$storecraft_furniture_blog_num = 8;
		}

		$storecraft_furniture_blog_query = new WP_Query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'posts_per_page'      => $storecraft_furniture_blog_num,
				'ignore_sticky_posts' => true,
			)
		);

		if ( $storecraft_furniture_blog_query->have_posts() ) :
			$storecraft_furniture_blog_title = get_theme_mod( 'storecraft_furniture_blog_title', __( 'News and Updates', 'storecraft-furniture' ) );
			$storecraft_furniture_blog_btn   = get_theme_mod( 'storecraft_furniture_blog_btn_text', __( 'View all', 'storecraft-furniture' ) );
			$storecraft_furniture_posts_url  = get_permalink( get_option( 'page_for_posts' ) );
			if ( ! $storecraft_furniture_posts_url ) {
				$storecraft_furniture_posts_url = home_url( '/' );
			}
			?>
			<section id="blogposts-section" class="hbs-blog-section hbs-blog-demo" aria-labelledby="hbs-blog-title">
				<div class="container">
					<header class="hbs-blog-demo__header hbs-section-header">
						<?php if ( ! empty( $storecraft_furniture_blog_title ) ) : ?>
							<h2 id="hbs-blog-title" class="hbs-blog-demo__heading hbs-section-title"><?php echo esc_html( $storecraft_furniture_blog_title ); ?></h2>
						<?php endif; ?>
						<?php if ( ! empty( $storecraft_furniture_blog_btn ) ) : ?>
							<a class="hbs-blog-demo__view-all hbs-view-all-link" href="<?php echo esc_url( $storecraft_furniture_posts_url ); ?>"><?php echo esc_html( $storecraft_furniture_blog_btn ); ?></a>
						<?php endif; ?>
					</header>

					<div class="hbs-blog-carousel" data-hbs-carousel="blog">
						<button type="button" class="hbs-blog-carousel__arrow hbs-blog-carousel__arrow--prev" aria-label="<?php esc_attr_e( 'Previous posts', 'storecraft-furniture' ); ?>" disabled>
							<i class="fas fa-chevron-left" aria-hidden="true"></i>
						</button>
						<div class="hbs-blog-carousel__viewport">
							<div class="hbs-blog-carousel__track">
						<?php
						while ( $storecraft_furniture_blog_query->have_posts() ) :
							$storecraft_furniture_blog_query->the_post();
							$storecraft_furniture_categories = get_the_category();
							$storecraft_furniture_cat_name   = ! empty( $storecraft_furniture_categories ) ? $storecraft_furniture_categories[0]->name : '';
							?>
							<article <?php post_class( 'hbs-blog-demo__card hbs-blog-card' ); ?>>
								<?php if ( has_post_thumbnail() ) : ?>
									<a class="hbs-blog-demo__media hbs-blog-card-image" href="<?php the_permalink(); ?>">
										<?php the_post_thumbnail( 'medium_large', array( 'alt' => the_title_attribute( array( 'echo' => false ) ), 'loading' => 'lazy' ) ); ?>
									</a>
								<?php endif; ?>
								<div class="hbs-blog-demo__meta">
									<?php if ( ! empty( $storecraft_furniture_cat_name ) ) : ?>
										<span class="hbs-blog-demo__category"><?php echo esc_html( $storecraft_furniture_cat_name ); ?></span>
									<?php endif; ?>
									<time class="hbs-blog-demo__date" datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>">
										<span class="hbs-blog-demo__date-icon" aria-hidden="true">
											<svg width="14" height="14" viewBox="0 0 24 24" fill="none"><path d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Z" stroke="currentColor" stroke-width="1.5"/><path d="M12 7v5l3 2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
										</span>
										<?php echo esc_html( get_the_date() ); ?>
									</time>
								</div>
								<h3 class="hbs-blog-demo__title hbs-blog-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
								<a class="hbs-blog-demo__btn" href="<?php the_permalink(); ?>"><?php esc_html_e( 'Read More', 'storecraft-furniture' ); ?></a>
							</article>
							<?php
						endwhile;
						wp_reset_postdata();
						?>
							</div>
						</div>
						<button type="button" class="hbs-blog-carousel__arrow hbs-blog-carousel__arrow--next" aria-label="<?php esc_attr_e( 'Next posts', 'storecraft-furniture' ); ?>">
							<i class="fas fa-chevron-right" aria-hidden="true"></i>
						</button>
					</div>
				</div>
			</section>
			<?php
		endif;
	endif;
	?>

	<?php get_template_part( 'template-parts/footer/footer', 'features' ); ?>

</main>

<?php
get_footer();
?>
