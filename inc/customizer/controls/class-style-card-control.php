<?php
/**
 * A radio control that shows each choice as a color and font sample.
 *
 * @package WebPress
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

if ( ! class_exists( 'WP_Customize_Control' ) ) {
	return;
}

/**
 * Style picker for the Customizer.
 *
 * Renders real radio inputs, so the core Customizer binds the setting with
 * no extra JavaScript, and the choices stay keyboard and screen reader
 * friendly.
 *
 * Each choice is an array with a label and, optionally, font, weight,
 * background, text and colors.
 *
 * @since 1.1.0
 */
class WebPress_Customize_Style_Card_Control extends WP_Customize_Control {
	/**
	 * The control type.
	 *
	 * @access public
	 * @var string
	 */
	public $type = 'webpress-style-card';

	/**
	 * Enqueue the control stylesheet.
	 */
	public function enqueue() {
		wp_enqueue_style(
			'webpress-style-card-control',
			trailingslashit( get_template_directory_uri() ) . 'inc/customizer/controls/css/style-card.css',
			array(),
			WEBPRESS_VERSION
		);
	}

	/**
	 * Render the control.
	 */
	protected function render_content() {
		if ( empty( $this->choices ) ) {
			return;
		}

		$name = '_customize-radio-' . $this->id;
		$label_id = '_customize-label-' . $this->id;
		$description_id = '_customize-description-' . $this->id;
		?>
		<span id="<?php echo esc_attr( $label_id ); ?>" class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>

		<?php if ( ! empty( $this->description ) ) : ?>
			<span id="<?php echo esc_attr( $description_id ); ?>" class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
		<?php endif; ?>

		<div class="webpress-style-card" role="radiogroup" aria-labelledby="<?php echo esc_attr( $label_id ); ?>" <?php echo $this->description ? 'aria-describedby="' . esc_attr( $description_id ) . '"' : ''; ?>>
			<?php
			foreach ( $this->choices as $value => $choice ) :
				$choice = wp_parse_args(
					$choice,
					array(
						'label' => '',
						'font' => 'inherit',
						'weight' => '400',
						'background' => '#ffffff',
						'text' => '#222222',
						'colors' => array(),
					)
				);

				$style = sprintf(
					'background-color:%1$s;color:%2$s;font-family:%3$s;font-weight:%4$s',
					$choice['background'],
					$choice['text'],
					$choice['font'],
					$choice['weight']
				);
				?>
				<label class="webpress-style-card__choice">
					<input class="screen-reader-text" type="radio" value="<?php echo esc_attr( $value ); ?>" name="<?php echo esc_attr( $name ); ?>" <?php $this->link(); ?> <?php checked( $this->value(), $value ); ?> />
					<span class="webpress-style-card__sample" style="<?php echo esc_attr( $style ); ?>" aria-hidden="true">
						<span>Aa</span>
						<?php if ( $choice['colors'] ) : ?>
							<span class="webpress-style-card__colors">
								<?php foreach ( $choice['colors'] as $color ) : ?>
									<span style="<?php echo esc_attr( 'background-color:' . $color ); ?>"></span>
								<?php endforeach; ?>
							</span>
						<?php endif; ?>
					</span>
					<span class="webpress-style-card__label"><?php echo esc_html( $choice['label'] ); ?></span>
				</label>
			<?php endforeach; ?>
		</div>
		<?php
	}
}
