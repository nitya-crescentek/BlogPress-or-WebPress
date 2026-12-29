<?php
/**
 * Add compatibility for some popular third party plugins.
 *
 * @package WebPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

add_action( 'after_setup_theme', 'webpress_setup_woocommerce' );
/**
 * Set up WooCommerce
 *
 * @since 1.0.0
 */
function webpress_setup_woocommerce() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	// Add support for WC features.
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );

	/**
	 * Image sizes and grid defaults so a fresh install looks right without
	 * any setup. Runs after webpress_setup(), so these arguments are added
	 * to the existing woocommerce support.
	 */
	add_theme_support(
		'woocommerce',
		array(
			'thumbnail_image_width' => 400,
			'single_image_width' => 800,
			'product_grid' => array(
				'default_columns' => 3,
				'min_columns' => 1,
				'max_columns' => 6,
			),
		)
	);

	// Remove default WooCommerce wrappers.
	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
	add_action( 'woocommerce_sidebar', 'webpress_construct_sidebars' );
}

/**
 * Get the tag name for our WooCommerce wrappers.
 *
 * @since 1.0.0
 */
function webpress_get_woocommerce_wrapper_tagname() {
	echo is_singular()
		? 'article'
		: 'div';
}

if ( ! function_exists( 'webpress_woocommerce_start' ) ) {
	add_action( 'woocommerce_before_main_content', 'webpress_woocommerce_start', 10 );
	/**
	 * Add WooCommerce starting wrappers
	 *
	 * @since 1.0.0
	 */
	function webpress_woocommerce_start() {
		?>
		<div <?php webpress_do_attr( 'content' ); ?>>
			<main <?php webpress_do_attr( 'main' ); ?>>
				<?php
				/** This action is documented in content.php */
				do_action( 'webpress_before_content', 'woocommerce' );
				?>
				<<?php webpress_get_woocommerce_wrapper_tagname(); ?> <?php webpress_do_attr( 'woocommerce-content' ); ?>>
					<div class="inside-article">
						<?php
						webpress_featured_page_header_inside_single();

						$itemprop = '';

						if ( 'microdata' === webpress_get_schema_type() ) {
							$itemprop = ' itemprop="text"';
						}
						?>
						<div class="entry-content"<?php echo $itemprop; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Literal attribute string built above; escaping would break the markup. ?>>
		<?php
	}
}

if ( ! function_exists( 'webpress_woocommerce_end' ) ) {
	add_action( 'woocommerce_after_main_content', 'webpress_woocommerce_end', 10 );
	/**
	 * Add WooCommerce ending wrappers
	 *
	 * @since 1.0.0
	 */
	function webpress_woocommerce_end() {
		?>
						</div>
						<?php
						/** This action is documented in content.php */
						do_action( 'webpress_after_entry_content', 'woocommerce' );
						?>
					</div>
				</<?php webpress_get_woocommerce_wrapper_tagname(); ?>>
				<?php
				/** This action is documented in content.php */
				do_action( 'webpress_after_content', 'woocommerce' );
				?>
			</main>
		</div>
		<?php
	}
}

if ( ! function_exists( 'webpress_woocommerce_css' ) ) {
	add_action( 'wp_enqueue_scripts', 'webpress_woocommerce_css', 100 );
	/**
	 * Add WooCommerce CSS
	 *
	 * @since 1.0.0
	 */
	function webpress_woocommerce_css() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		$mobile = webpress_get_media_query( 'mobile' );

		$css = '.woocommerce .page-header-image-single {
			display: none;
		}

		.woocommerce .entry-content,
		.woocommerce .product .entry-summary {
			margin-top: 0;
		}

		.related.products {
			clear: both;
		}

		.checkout-subscribe-prompt.clear {
			visibility: visible;
			height: initial;
			width: initial;
		}

		@media ' . esc_attr( $mobile ) . ' {
			.woocommerce .woocommerce-ordering,
			.woocommerce-page .woocommerce-ordering {
				float: none;
			}

			.woocommerce .woocommerce-ordering select {
				max-width: 100%;
			}

			.woocommerce ul.products li.product,
			.woocommerce-page ul.products li.product,
			.woocommerce-page[class*=columns-] ul.products li.product,
			.woocommerce[class*=columns-] ul.products li.product {
				width: 100%;
				float: none;
			}
		}';

		$css = str_replace( array( "\r", "\n", "\t" ), '', $css );
		wp_add_inline_style( 'woocommerce-general', $css );
	}
}

if ( ! function_exists( 'webpress_woocommerce_loop_toolbar_open' ) ) {
	add_action( 'woocommerce_before_shop_loop', 'webpress_woocommerce_loop_toolbar_open', 19 );
	/**
	 * Open a wrapper around the result count and catalog ordering.
	 *
	 * WooCommerce floats those two elements. Wrapping them lets us lay the row
	 * out with flexbox instead, which keeps them aligned on any screen size.
	 *
	 * @since 1.0.0
	 */
	function webpress_woocommerce_loop_toolbar_open() {
		echo '<div class="webpress-shop-toolbar">';
	}
}

if ( ! function_exists( 'webpress_woocommerce_loop_toolbar_close' ) ) {
	add_action( 'woocommerce_before_shop_loop', 'webpress_woocommerce_loop_toolbar_close', 31 );
	/**
	 * Close the result count and catalog ordering wrapper.
	 *
	 * @since 1.0.0
	 */
	function webpress_woocommerce_loop_toolbar_close() {
		echo '</div>';
	}
}

if ( ! function_exists( 'webpress_woocommerce_theme_css' ) ) {
	add_action( 'wp_enqueue_scripts', 'webpress_woocommerce_theme_css', 100 );
	/**
	 * Enqueue our WooCommerce stylesheet and the colors it can't know about.
	 *
	 * WooCommerce ships its own button colors, and its selectors are more
	 * specific than ours, so the theme's form button settings are re-applied
	 * to the matching WooCommerce selectors here.
	 *
	 * @since 1.0.0
	 */
	function webpress_woocommerce_theme_css() {
		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}

		$suffix = defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ? '' : '.min';

		/*
		 * Load after WooCommerce so we can override it without !important.
		 * woocommerce-layout carries the 48% float columns on the single
		 * product template, so it has to be listed too — depending on
		 * woocommerce-general alone left the ordering to chance.
		 */
		$deps = array();

		foreach ( array( 'woocommerce-layout', 'woocommerce-smallscreen', 'woocommerce-general' ) as $handle ) {
			if ( wp_style_is( $handle, 'registered' ) ) {
				$deps[] = $handle;
			}
		}

		wp_enqueue_style(
			'webpress-woocommerce',
			get_template_directory_uri() . "/assets/css/components/woocommerce{$suffix}.css",
			$deps,
			WEBPRESS_VERSION,
			'all'
		);

		$settings = wp_parse_args(
			get_option( 'webpress_settings', array() ),
			webpress_get_color_defaults()
		);

		$buttons = array(
			'.woocommerce a.button',
			'.woocommerce button.button',
			'.woocommerce input.button',
			'.woocommerce a.button.alt',
			'.woocommerce button.button.alt',
			'.woocommerce input.button.alt',
			'.woocommerce #respond input#submit',
			'.woocommerce #respond input#submit.alt',
			'.woocommerce .widget_shopping_cart a.button',
			'.woocommerce .widget_price_filter .price_slider_amount .button',
			// Block cart and checkout, excluding the outlined/link variants.
			'.woocommerce-page .wc-block-components-button:not(.is-link):not(.is-style-outline):not(.outlined)',
		);

		$buttons_hover = array();

		foreach ( $buttons as $button ) {
			$buttons_hover[] = $button . ':hover';
			$buttons_hover[] = $button . ':focus';
		}

		$css = new WebPress_CSS();

		$css->set_selector( implode( ',', $buttons ) );
		$css->add_property( 'color', $settings['form_button_text_color'] );
		$css->add_property( 'background-color', $settings['form_button_background_color'] );

		$css->set_selector( implode( ',', $buttons_hover ) );
		$css->add_property( 'color', $settings['form_button_text_color_hover'] );
		$css->add_property( 'background-color', $settings['form_button_background_color_hover'] );

		// WooCommerce uses fixed grays and white here, which only suit a white background.
		if ( webpress_get_option( 'style_variation' ) ) {
			$css->set_selector( '.woocommerce-message,.woocommerce-info,.woocommerce-error' );
			$css->add_property( 'color', 'var(--contrast)' );

			$css->set_selector( '.woocommerce div.product .woocommerce-tabs ul.tabs li.active' );
			$css->add_property( 'background', 'none' );

			$css->set_selector( '.woocommerce .woocommerce-breadcrumb a:not(:hover),.woocommerce div.product .woocommerce-tabs ul.tabs li:not(.active) a:not(:hover)' );
			$css->add_property( 'color', 'var(--contrast-2)' );
		}

		if ( $css->css_output() ) {
			wp_add_inline_style( 'webpress-woocommerce', $css->css_output() );
		}
	}
}

add_filter( 'body_class', 'webpress_woocommerce_dark_controls_class' );
/**
 * Turn on WooCommerce's own dark form fields for dark style variations.
 *
 * Without it the cart and checkout blocks put light labels on white fields.
 *
 * @since 1.1.0
 *
 * @param array $classes The body classes.
 * @return array The updated body classes.
 */
function webpress_woocommerce_dark_controls_class( $classes ) {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return $classes;
	}

	$custom = webpress_get_style_variation_custom_settings();

	// Only dark variations set their own line color.
	if ( ! empty( $custom['line'] ) ) {
		$classes[] = 'has-dark-controls';
	}

	return $classes;
}

if ( ! function_exists( 'webpress_bbpress_css' ) ) {
	add_action( 'wp_enqueue_scripts', 'webpress_bbpress_css', 100 );
	/**
	 * Add bbPress CSS
	 *
	 * @since 1.0.0
	 */
	function webpress_bbpress_css() {
		if ( ! class_exists( 'bbPress' ) ) {
			return;
		}

		$css = '#bbpress-forums ul.bbp-lead-topic,
		#bbpress-forums ul.bbp-topics,
		#bbpress-forums ul.bbp-forums,
		#bbpress-forums ul.bbp-replies,
		#bbpress-forums ul.bbp-search-results,
		#bbpress-forums,
		div.bbp-breadcrumb,
		div.bbp-topic-tags {
			font-size: inherit;
		}

		.single-forum #subscription-toggle {
			display: block;
			margin: 1em 0;
			clear: left;
		}

		#bbpress-forums .bbp-search-form {
			margin-bottom: 10px;
		}

		.bbp-login-form fieldset {
			border: 0;
			padding: 0;
		}';

		$css = str_replace( array( "\r", "\n", "\t" ), '', $css );
		wp_add_inline_style( 'bbp-default', $css );
	}
}

if ( ! function_exists( 'webpress_buddypress_css' ) ) {
	add_action( 'wp_enqueue_scripts', 'webpress_buddypress_css', 100 );
	/**
	 * Add BuddyPress CSS
	 *
	 * @since 1.0.0
	 */
	function webpress_buddypress_css() {
		if ( ! class_exists( 'BuddyPress' ) ) {
			return;
		}

		$css = '#buddypress form#whats-new-form #whats-new-options[style] {
			min-height: 6rem;
			overflow: visible;
		}';

		$css = str_replace( array( "\r", "\n", "\t" ), '', $css );
		wp_add_inline_style( 'bp-legacy-css', $css );
	}
}

if ( ! function_exists( 'webpress_beaver_builder_css' ) ) {
	add_action( 'wp_enqueue_scripts', 'webpress_beaver_builder_css', 100 );
	/**
	 * Add Beaver Builder CSS
	 *
	 * Beaver Builder pages set to no sidebar used to automatically be full width, however
	 * now that we have the Page Builder Container meta box, we want to give the user
	 * the option to set the page to full width or contained.
	 *
	 * We can't remove this CSS as people who are depending on it will lose their full
	 * width layout when they update.
	 *
	 * So instead, we only apply this CSS to posts older than the date of this update.
	 *
	 * @since 1.0.0
	 */
	function webpress_beaver_builder_css() {
		return;

		$body_classes = get_body_class();

		// Check is Beaver Builder is active
		// If we have the full-width-content class, we don't need to do anything else.
		if ( in_array( 'fl-builder', $body_classes ) && ! in_array( 'full-width-content', $body_classes ) && ! in_array( 'contained-content', $body_classes ) ) {
			global $post;

			if ( ! isset( $post ) ) {
				return;
			}

			$compare_date = strtotime( '2017-03-14' );
			$post_date    = strtotime( $post->post_date );
			if ( $post_date < $compare_date ) {
				$css = '.fl-builder.no-sidebar .container.grid-container {
					max-width: 100%;
				}

				.fl-builder.one-container.no-sidebar .site-content {
					padding:0;
				}';
				$css = str_replace( array( "\r", "\n", "\t" ), '', $css );
				wp_add_inline_style( 'webpress-style', $css );
			}
		}
	}
}

add_action( 'wp_enqueue_scripts', 'webpress_do_third_party_plugin_css', 50 );
/**
 * Add CSS for third-party plugins.
 *
 * @since 1.0.0
 */
function webpress_do_third_party_plugin_css() {
	$css = new WebPress_CSS();

	if ( class_exists( 'Elementor\Plugin' ) ) {
		$css->set_selector( '.elementor-template-full-width .site-content' );
		$css->add_property( 'display', 'block' );
	}

	if ( $css->css_output() ) {
		wp_add_inline_style( 'webpress-style', $css->css_output() );
	}
}
