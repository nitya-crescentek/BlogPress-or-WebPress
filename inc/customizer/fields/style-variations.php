<?php
/**
 * This file handles the Customizer fields for style variations and font pairings.
 *
 * @package WebPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access, please.
}

$style_labels = array(
	'warm-serif' => __( 'Warm Serif', 'webpress' ),
	'forest' => __( 'Forest', 'webpress' ),
	'midnight' => __( 'Midnight', 'webpress' ),
	'rose' => __( 'Rose', 'webpress' ),
);

$font_labels = array(
	'inter' => 'Inter',
	'lora' => 'Lora',
	'merriweather' => 'Merriweather',
	'playfair-display' => 'Playfair Display',
	'poppins' => 'Poppins',
	'montserrat' => 'Montserrat',
	'playfair-lora' => 'Playfair Display + Lora',
);

$default_palette = wp_list_pluck( $defaults['global_colors'], 'color', 'slug' );

$style_choices = array(
	'' => array(
		'label' => __( 'Default', 'webpress' ),
		'font' => webpress_get_system_default_font(),
		'background' => isset( $default_palette['base-3'] ) ? $default_palette['base-3'] : '#ffffff',
		'text' => isset( $default_palette['contrast'] ) ? $default_palette['contrast'] : '#222222',
		'colors' => isset( $default_palette['accent'], $default_palette['base'] ) ? array( $default_palette['accent'], $default_palette['base'] ) : array(),
	),
);

foreach ( webpress_get_style_variations() as $slug => $variation ) {
	$variation_settings = webpress_get_style_variation_settings( $variation['file'] );
	$variation_palette = webpress_get_style_variation_palette( $variation_settings );

	if ( ! $variation_palette ) {
		continue;
	}

	$style_choices[ $slug ] = array(
		'label' => $style_labels[ $slug ],
		'font' => $variation_settings['custom']['webpress']['headingFont'],
		'weight' => $variation_settings['custom']['webpress']['headingWeight'],
		'background' => $variation_palette['base-3'],
		'text' => $variation_palette['contrast'],
		'colors' => array( $variation_palette['accent'], $variation_palette['base'] ),
	);
}

$font_choices = array(
	'' => array(
		'label' => __( 'System fonts', 'webpress' ),
		'font' => webpress_get_system_default_font(),
	),
);

foreach ( webpress_get_font_pairings() as $slug => $file ) {
	$variation_settings = webpress_get_style_variation_settings( $file );

	if ( ! $variation_settings ) {
		continue;
	}

	$font_choices[ $slug ] = array(
		'label' => $font_labels[ $slug ],
		'font' => $variation_settings['custom']['webpress']['headingFont'],
		'weight' => $variation_settings['custom']['webpress']['headingWeight'],
	);
}

$wp_customize->add_section(
	'webpress_style_variations_section',
	array(
		'title' => __( 'Style Variations', 'webpress' ),
		'priority' => 24,
	)
);

WebPress_Customize_Field::add_field(
	'webpress_settings[style_variation]',
	'WebPress_Customize_Style_Card_Control',
	array(
		'default' => '',
		'sanitize_callback' => 'webpress_sanitize_choices',
	),
	array(
		'type' => 'webpress-style-card',
		'label' => __( 'Style', 'webpress' ),
		'description' => __( 'Changes your global colors, button colors and fonts together. You can still adjust each one afterwards.', 'webpress' ),
		'section' => 'webpress_style_variations_section',
		'choices' => $style_choices,
	)
);

WebPress_Customize_Field::add_field(
	'webpress_settings[font_pairing]',
	'WebPress_Customize_Style_Card_Control',
	array(
		'default' => '',
		'sanitize_callback' => 'webpress_sanitize_choices',
	),
	array(
		'type' => 'webpress-style-card',
		'label' => __( 'Fonts', 'webpress' ),
		'description' => __( 'These fonts load from your own site. System fonts are the fastest choice. Fonts set under Typography are used first.', 'webpress' ),
		'section' => 'webpress_style_variations_section',
		'choices' => $font_choices,
	)
);
