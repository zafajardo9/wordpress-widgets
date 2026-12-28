<?php
namespace Omni\WidgetPack;

defined( 'ABSPATH' ) || exit;

final class ButtonStyles {
	const OPTION = 'owp_button_styles';

	public static function variants() {
		return array(
			'primary' => __( 'Primary', 'omni-widget-pack' ),
			'secondary' => __( 'Secondary', 'omni-widget-pack' ),
			'accent' => __( 'Accent', 'omni-widget-pack' ),
			'ghost' => __( 'Ghost', 'omni-widget-pack' ),
			'text' => __( 'Text Link with Arrow', 'omni-widget-pack' ),
		);
	}

	public static function register_setting() {
		register_setting( self::OPTION, self::OPTION, array(
			'type' => 'array',
			'sanitize_callback' => array( self::class, 'sanitize' ),
		) );
	}

	private static function arrow_options() {
		return array(
			'' => __( 'Preset', 'omni-widget-pack' ),
			'none' => __( 'No Arrow', 'omni-widget-pack' ),
			'thin' => __( 'Thin Arrow', 'omni-widget-pack' ),
			'bold' => __( 'Bold Arrow', 'omni-widget-pack' ),
		);
	}

	public static function trailing_arrow( $class ) {
		if ( ! preg_match( '/(?:^|\s)owp-action--([a-z]+)(?:\s|$)/', $class, $matches ) ) {
			return '';
		}
		$variant = 'custom' === $matches[1] ? 'primary' : $matches[1];
		$settings = get_option( self::OPTION, array() );
		$arrow = $settings[ $variant ]['arrow'] ?? '';
		return isset( self::variants()[ $variant ] ) && is_string( $arrow ) && isset( self::arrow_options()[ $arrow ] ) ? $arrow : '';
	}

	public static function sanitize( $input ) {
		$styles = array();
		foreach ( self::variants() as $variant => $label ) {
			$properties = 'text' === $variant ? array( 'fg' ) : array( 'bg', 'fg' );
			foreach ( $properties as $property ) {
				$value = $input[ $variant ][ $property ] ?? '';
				$color = is_string( $value ) ? sanitize_hex_color( trim( $value ) ) : '';
				if ( $color ) {
					$styles[ $variant ][ $property ] = $color;
				}
			}
			$arrow = $input[ $variant ]['arrow'] ?? '';
			if ( is_string( $arrow ) && '' !== $arrow && isset( self::arrow_options()[ $arrow ] ) ) {
				$styles[ $variant ]['arrow'] = $arrow;
			}
		}
		return $styles;
	}

	public static function add_styles() {
		$declarations = array();
		foreach ( self::sanitize( get_option( self::OPTION, array() ) ) as $variant => $colors ) {
			foreach ( $colors as $property => $color ) {
				if ( 'arrow' === $property ) {
					continue;
				}
				$declarations[] = '--owp-button-' . $variant . '-' . $property . ':' . $color;
			}
		}
		if ( $declarations ) {
			wp_add_inline_style( Plugin::STYLE_HANDLE, ':root{' . implode( ';', $declarations ) . '}' );
		}
	}

	public static function render_settings() {
		$styles = self::sanitize( get_option( self::OPTION, array() ) );
		$properties = array(
			'bg' => __( 'Background', 'omni-widget-pack' ),
			'fg' => __( 'Text', 'omni-widget-pack' ),
		);
		?>
		<h2><?php esc_html_e( 'Button Styles', 'omni-widget-pack' ); ?></h2>
		<p><?php esc_html_e( 'Set site-wide colors for each Omni button variant using hex values such as #F9C32E. Leave a field blank to use the preset. Custom buttons inherit Primary wherever their own colors are blank.', 'omni-widget-pack' ); ?></p>
		<?php settings_errors(); ?>
		<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post">
			<?php settings_fields( self::OPTION ); ?>
			<table class="widefat striped">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'Variant', 'omni-widget-pack' ); ?></th>
					<?php foreach ( $properties as $label ) : ?>
						<th scope="col"><?php echo esc_html( $label ); ?></th>
					<?php endforeach; ?>
					<th scope="col"><?php esc_html_e( 'Arrow After Text', 'omni-widget-pack' ); ?></th>
				</tr></thead>
				<tbody>
					<?php foreach ( self::variants() as $variant => $label ) : ?>
						<tr>
							<th scope="row"><?php echo esc_html( $label ); ?></th>
							<?php foreach ( $properties as $property => $property_label ) : ?>
								<td>
									<?php if ( 'text' !== $variant || 'bg' !== $property ) : ?>
										<input type="text" size="10" pattern="#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})"
											name="<?php echo esc_attr( self::OPTION . '[' . $variant . '][' . $property . ']' ); ?>"
											value="<?php echo esc_attr( $styles[ $variant ][ $property ] ?? '' ); ?>"
											aria-label="<?php echo esc_attr( $label . ' · ' . $property_label ); ?>">
									<?php endif; ?>
								</td>
							<?php endforeach; ?>
							<td>
								<select name="<?php echo esc_attr( self::OPTION . '[' . $variant . '][arrow]' ); ?>"
									aria-label="<?php echo esc_attr( $label . ' · ' . __( 'Arrow After Text', 'omni-widget-pack' ) ); ?>">
									<?php foreach ( self::arrow_options() as $arrow => $arrow_label ) : ?>
										<option value="<?php echo esc_attr( $arrow ); ?>" <?php selected( $styles[ $variant ]['arrow'] ?? '', $arrow ); ?>>
											<?php echo esc_html( $arrow_label ); ?>
										</option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php submit_button( __( 'Save Button Styles', 'omni-widget-pack' ) ); ?>
		</form>
		<?php
	}
}
