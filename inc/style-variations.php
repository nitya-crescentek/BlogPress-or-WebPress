<?php
/**
 * Style variations and bundled font pairings.
 *
 * Each variation is a JSON file in the styles folder, so WordPress.org can list
 * and preview it. The Customizer reads the same files, which keeps the preview
 * and the installed theme in step.
 *
 * Nothing here adds to the page unless a variation or font pairing is in use.
 *
 * @package WebPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Get the style variations offered in the Customizer.
 *
 * @since 1.1.0
 *
 * @return array Style slugs, each with its file and the font pairing it uses.
 */
function webpress_get_style_variations() {
	return array(
		'warm-serif' => array(
			'file' => 'styles/warm-serif.json',
			'fonts' => 'lora',
		),
		'forest' => array(
			'file' => 'styles/forest.json',
			'fonts' => 'merriweather',
		),
		'midnight' => array(
			'file' => 'styles/midnight.json',
			'fonts' => 'inter',
		),
		'rose' => array(
			'file' => 'styles/rose.json',
			'fonts' => 'playfair-display',
		),
	);
}

/**
 * Get the file that holds each font pairing.
 *
 * @since 1.1.0
 *
 * @return array Font pairing slugs and their files.
 */
function webpress_get_font_pairings() {
	return array(
		'inter' => 'styles/midnight.json',
		'lora' => 'styles/warm-serif.json',
		'merriweather' => 'styles/forest.json',
		'playfair-display' => 'styles/rose.json',
		'poppins' => 'styles/typography/friendly-sans.json',
		'montserrat' => 'styles/typography/bold-sans.json',
		'playfair-lora' => 'styles/typography/editorial-serif.json',
	);
}

/**
 * Get the settings from a variation file.
 *
 * @since 1.1.0
 *
 * @param string $file File path relative to the theme folder.
 * @return array The settings, or an empty array if the file can't be read.
 */
function webpress_get_style_variation_settings( $file ) {
	static $cache = array();

	if ( ! isset( $cache[ $file ] ) ) {
		$path = get_theme_file_path( $file );
		$data = is_readable( $path ) ? wp_json_file_decode( $path, array( 'associative' => true ) ) : null;

		$cache[ $file ] = isset( $data['settings'] ) && is_array( $data['settings'] ) ? $data['settings'] : array();
	}

	return $cache[ $file ];
}

/**
 * Get the color palette from a variation's settings.
 *
 * @since 1.1.0
 *
 * @param array $settings The variation settings.
 * @return array Color values keyed by slug.
 */
function webpress_get_style_variation_palette( $settings ) {
	return isset( $settings['color']['palette'] ) ? wp_list_pluck( $settings['color']['palette'], 'color', 'slug' ) : array();
}

add_filter( 'wp_theme_json_data_theme', 'webpress_add_style_variation_to_theme_json', 20 );
/**
 * Add the chosen fonts and line colors to theme.json.
 *
 * WordPress prints the @font-face rules for the fonts listed here, on the front
 * end and in the editor. Only the chosen fonts are added.
 *
 * @since 1.1.0
 *
 * @param WP_Theme_JSON_Data $theme_json The theme.json data object.
 * @return WP_Theme_JSON_Data The updated data object.
 */
function webpress_add_style_variation_to_theme_json( $theme_json ) {
	$settings = array();
	$custom = array();

	$pairings = webpress_get_font_pairings();
	$pairing = webpress_get_option( 'font_pairing' );

	if ( $pairing && isset( $pairings[ $pairing ] ) ) {
		$font_settings = webpress_get_style_variation_settings( $pairings[ $pairing ] );

		if ( ! empty( $font_settings['typography']['fontFamilies'] ) ) {
			$settings['typography']['fontFamilies'] = $font_settings['typography']['fontFamilies'];

			$custom = array_intersect_key(
				$font_settings['custom']['webpress'],
				array_flip( array( 'headingFont', 'headingWeight', 'bodyFont' ) )
			);
		}
	}

	$styles = webpress_get_style_variations();
	$style = webpress_get_option( 'style_variation' );

	if ( $style && isset( $styles[ $style ] ) ) {
		$style_settings = webpress_get_style_variation_settings( $styles[ $style ]['file'] );
		$style_palette = webpress_get_style_variation_palette( $style_settings );
		$colors = wp_list_pluck( webpress_get_global_colors(), 'color', 'slug' );

		// The line colors only suit the background they were made for.
		if (
			isset( $style_settings['custom']['webpress']['line'], $style_palette['base-3'], $colors['base-3'] ) &&
			strtolower( $style_palette['base-3'] ) === strtolower( $colors['base-3'] )
		) {
			$custom['line'] = $style_settings['custom']['webpress']['line'];
			$custom['lineSoft'] = $style_settings['custom']['webpress']['lineSoft'];
		}
	}

	if ( $custom ) {
		$settings['custom']['webpress'] = $custom;
	}

	if ( ! $settings ) {
		return $theme_json;
	}

	return $theme_json->update_with(
		array(
			'version' => 3,
			'settings' => $settings,
		)
	);
}

add_action( 'customize_preview_init', 'webpress_refresh_theme_json_in_preview' );
/**
 * Rebuild the theme.json data once the Customizer has applied unsaved changes.
 *
 * WordPress can build it earlier in the request, from the saved settings.
 *
 * @since 1.1.0
 */
function webpress_refresh_theme_json_in_preview() {
	wp_clean_theme_json_cache();
}

add_action( 'customize_controls_enqueue_scripts', 'webpress_enqueue_style_variation_controls', 110 );
/**
 * Load the script that applies a style in the Customizer.
 *
 * @since 1.1.0
 */
function webpress_enqueue_style_variation_controls() {
	$defaults = webpress_get_defaults();
	$color_defaults = webpress_get_color_defaults();
	$variations = array();

	foreach ( webpress_get_style_variations() as $slug => $variation ) {
		$settings = webpress_get_style_variation_settings( $variation['file'] );
		$palette = webpress_get_style_variation_palette( $settings );

		if ( ! $palette ) {
			continue;
		}

		$button = $settings['custom']['webpress']['button'];

		$variations[ $slug ] = array(
			'palette' => $palette,
			'fonts' => $variation['fonts'],
			'buttons' => array(
				'form_button_background_color' => $button['background'],
				'form_button_background_color_hover' => $button['backgroundHover'],
				'form_button_text_color' => $button['text'],
				'form_button_text_color_hover' => $button['textHover'],
			),
		);
	}

	wp_enqueue_script(
		'webpress-style-variations',
		trailingslashit( get_template_directory_uri() ) . 'inc/customizer/controls/js/style-variations.js',
		array( 'customize-controls', 'webpress-customizer-app' ),
		WEBPRESS_VERSION,
		true
	);

	wp_localize_script(
		'webpress-style-variations',
		'webpressStyleVariations',
		array(
			'variations' => $variations,
			'defaultPalette' => wp_list_pluck( $defaults['global_colors'], 'color', 'slug' ),
			'defaultButtons' => array(
				'form_button_background_color' => $color_defaults['form_button_background_color'],
				'form_button_background_color_hover' => $color_defaults['form_button_background_color_hover'],
				'form_button_text_color' => $color_defaults['form_button_text_color'],
				'form_button_text_color_hover' => $color_defaults['form_button_text_color_hover'],
			),
		)
	);
}

add_action( 'customize_controls_print_styles', 'webpress_print_style_variation_fonts' );
/**
 * Print the bundled @font-face rules in the Customizer, for the font samples.
 *
 * @since 1.1.0
 */
function webpress_print_style_variation_fonts() {
	if ( function_exists( 'wp_print_font_faces_from_style_variations' ) ) {
		wp_print_font_faces_from_style_variations();
	}
}

/**
 * Get the font, line and button values of the variation in use.
 *
 * @since 1.1.0
 *
 * @return array The values, or an empty array if no variation is in use.
 */
function webpress_get_style_variation_custom_settings() {
	// Asking for the path directly would return every setting when it doesn't exist.
	$settings = wp_get_global_settings();

	return isset( $settings['custom']['webpress'] ) ? $settings['custom']['webpress'] : array();
}

/**
 * Build the CSS for the variation in use.
 *
 * The stylesheets read these custom properties and fall back to the theme's
 * normal look when they aren't set. Values come from the merged theme.json data
 * so that a variation applied by WordPress itself, as in the WordPress.org
 * theme preview, works the same way as one chosen in the Customizer.
 *
 * @since 1.1.0
 *
 * @return string The CSS, or an empty string if no variation is in use.
 */
function webpress_get_style_variation_css() {
	$settings = wp_get_global_settings();
	$custom = webpress_get_style_variation_custom_settings();
	$palette = isset( $settings['color']['palette']['theme'] ) ? wp_list_pluck( $settings['color']['palette']['theme'], 'color', 'slug' ) : array();

	$css = new WebPress_CSS();
	$css->set_selector( ':root' );

	// The Customizer and theme.json only differ when WordPress applied a variation.
	foreach ( webpress_get_global_colors() as $color ) {
		if ( isset( $palette[ $color['slug'] ] ) && $palette[ $color['slug'] ] !== $color['color'] ) {
			$css->add_property( '--' . $color['slug'], $palette[ $color['slug'] ] );
		}
	}

	$properties = array(
		'bodyFont' => '--webpress-body-font',
		'headingFont' => '--webpress-heading-font',
		'headingWeight' => '--webpress-heading-weight',
		'line' => '--webpress-line',
		'lineSoft' => '--webpress-line-soft',
	);

	foreach ( $properties as $key => $property ) {
		if ( ! empty( $custom[ $key ] ) ) {
			$css->add_property( $property, $custom[ $key ] );
		}
	}

	// Only set when WordPress applied a variation. The Customizer saves its button colors as normal settings.
	if ( ! empty( $custom['button'] ) ) {
		$defaults = webpress_get_color_defaults();
		$colors = wp_parse_args( get_option( 'webpress_settings', array() ), $defaults );

		if ( $colors['form_button_background_color'] === $defaults['form_button_background_color'] ) {
			$css->set_selector( 'button,html input[type="button"],input[type="reset"],input[type="submit"],a.button,a.wp-block-button__link:not(.has-background)' );
			$css->add_property( 'color', $custom['button']['text'] );
			$css->add_property( 'background-color', $custom['button']['background'] );

			$css->set_selector( 'button:hover,html input[type="button"]:hover,input[type="reset"]:hover,input[type="submit"]:hover,a.button:hover,button:focus,html input[type="button"]:focus,input[type="reset"]:focus,input[type="submit"]:focus,a.button:focus,a.wp-block-button__link:not(.has-background):active,a.wp-block-button__link:not(.has-background):focus,a.wp-block-button__link:not(.has-background):hover' );
			$css->add_property( 'color', $custom['button']['textHover'] );
			$css->add_property( 'background-color', $custom['button']['backgroundHover'] );
		}
	}

	return (string) $css->css_output();
}
