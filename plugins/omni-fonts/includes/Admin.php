<?php
namespace Omni\Fonts;

defined( 'ABSPATH' ) || exit;

final class Admin {
	private const WEIGHTS = [ '100', '200', '300', '400', '500', '600', '700', '800', '900', '100 900' ];

	public static function menu() {
		$hook = add_theme_page( 'Omni Fonts', 'Omni Fonts', 'manage_options', 'omni-fonts', [ self::class, 'page' ] );
		if ( $hook ) {
			add_action( 'load-' . $hook, [ self::class, 'assets' ] );
		}
	}

	public static function assets() {
		wp_enqueue_media();
		$base = plugins_url( 'assets/', dirname( __DIR__ ) . '/omni-fonts.php' );
		wp_enqueue_script( 'omf-admin', $base . 'admin.js', [ 'media-editor' ], OMF_VERSION, true );
		wp_enqueue_style( 'omf-admin', $base . 'admin.css', [], OMF_VERSION );
		add_action( 'admin_head', 'wp_print_font_faces' );
	}

	private static function value( $key ) {
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	public static function save() {
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'upload_files' ) ) {
			wp_die( esc_html__( 'You cannot manage fonts.', 'omni-fonts' ), '', [ 'response' => 403 ] );
		}
		check_admin_referer( 'omf_save' );
		$task = self::value( 'task' );
		$id = absint( self::value( 'attachment_id' ) );
		$faces = Fonts::faces();
		if ( 'add' === $task ) {
			$name = self::value( 'family' );
			$weight = self::value( 'weight' );
			$style = self::value( 'style' );
			if ( ! preg_match( '/^[\p{L}][\p{L}\p{M}\p{N} ._-]{0,79}$/uD', $name )
				|| ! in_array( $weight, self::WEIGHTS, true ) || ! in_array( $style, [ 'normal', 'italic' ], true )
				|| ! Fonts::can_register( $id ) ) {
				wp_die( esc_html__( 'Select a valid font and enter a family name starting with a letter. Use letters, numbers, spaces, periods, underscores or hyphens.', 'omni-fonts' ), '', [ 'back_link' => true ] );
			}
			if ( isset( $faces[ $id ] ) ) {
				wp_die( esc_html__( 'This file is already registered. Remove its entry before reusing it.', 'omni-fonts' ), '', [ 'back_link' => true ] );
			}
			foreach ( $faces as $face ) {
				if ( 0 !== strcasecmp( $name, $face['family'] ) ) {
					continue;
				}
				$name = $face['family'];
				if ( $style === $face['style'] && ( $weight === $face['weight'] || '100 900' === $weight || '100 900' === $face['weight'] ) ) {
					wp_die( esc_html__( 'This family already has a font for that weight and style.', 'omni-fonts' ), '', [ 'back_link' => true ] );
				}
			}
			$faces[ $id ] = [ 'family' => $name, 'weight' => $weight, 'style' => $style ];
			update_option( 'omf_faces', $faces );
		} elseif ( 'remove' === $task ) {
			Fonts::forget( $id );
		} elseif ( 'defaults' === $task ) {
			$chosen = [ 'body' => self::value( 'body' ), 'headings' => self::value( 'headings' ) ];
			update_option( 'omf_defaults', array_intersect( $chosen, array_column( $faces, 'family' ) ) );
		} else {
			wp_die( esc_html__( 'Unknown font action.', 'omni-fonts' ) );
		}
		wp_safe_redirect( admin_url( 'themes.php?page=omni-fonts&saved=1' ) );
		exit;
	}

	private static function form( $task ) {
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="omf_save">
			<input type="hidden" name="task" value="<?php echo esc_attr( $task ); ?>">
			<input type="hidden" name="_wpnonce" value="<?php echo esc_attr( wp_create_nonce( 'omf_save' ) ); ?>">
		<?php
	}

	public static function page() {
		$faces = Fonts::faces();
		$defaults = get_option( 'omf_defaults', [] );
		$labels = [
			'400'     => __( '400 Regular', 'omni-fonts' ),
			'700'     => __( '700 Bold', 'omni-fonts' ),
			'100 900' => __( 'Variable (100-900)', 'omni-fonts' ),
		];
		?>
		<div class="wrap omf">
			<h1>Omni Fonts</h1>
			<?php if ( isset( $_GET['saved'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Font settings saved.', 'omni-fonts' ); ?></p></div>
			<?php endif; ?>
			<section>
				<h2><?php esc_html_e( 'Add a font', 'omni-fonts' ); ?></h2>
				<p><?php esc_html_e( 'Choose a WOFF2, WOFF, TTF or OTF file you have permission to use. Use the same family name for each weight and style.', 'omni-fonts' ); ?></p>
				<?php self::form( 'add' ); ?>
					<input type="hidden" name="attachment_id" id="omf-id">
					<button type="button" id="omf-select" class="button" data-error="<?php esc_attr_e( 'Choose a WOFF2, WOFF, TTF or OTF file.', 'omni-fonts' ); ?>"><?php esc_html_e( 'Upload or choose font', 'omni-fonts' ); ?></button>
					<span id="omf-file" aria-live="polite"></span>
					<div class="omf-row">
						<label><?php esc_html_e( 'Family name', 'omni-fonts' ); ?><input name="family" id="omf-family" required maxlength="80" placeholder="Example Sans"></label>
						<label><?php esc_html_e( 'Weight', 'omni-fonts' ); ?><select name="weight">
						<?php foreach ( self::WEIGHTS as $weight ) : ?>
							<option value="<?php echo esc_attr( $weight ); ?>" <?php selected( $weight, '400' ); ?>><?php echo esc_html( $labels[ $weight ] ?? $weight ); ?></option>
						<?php endforeach; ?>
						</select></label>
						<label><?php esc_html_e( 'Style', 'omni-fonts' ); ?><select name="style">
							<option value="normal"><?php esc_html_e( 'Normal', 'omni-fonts' ); ?></option>
							<option value="italic"><?php esc_html_e( 'Italic', 'omni-fonts' ); ?></option>
						</select></label>
						<button class="button button-primary" id="omf-add" disabled><?php esc_html_e( 'Add font', 'omni-fonts' ); ?></button>
					</div>
				</form>
			</section>
			<?php if ( $faces ) : ?>
				<section>
					<h2><?php esc_html_e( 'Your fonts', 'omni-fonts' ); ?></h2>
					<p><?php esc_html_e( 'Choose these families in Elementor or the block editor under Typography. Removing a font here keeps its file in the Media Library.', 'omni-fonts' ); ?></p>
					<?php foreach ( $faces as $id => $face ) :
						$preview = sprintf( 'font-family:"%s";font-style:%s;font-weight:%d', $face['family'], $face['style'], '100 900' === $face['weight'] ? 400 : $face['weight'] );
						?>
						<div class="omf-face">
							<div>
								<strong><?php echo esc_html( $face['family'] . ' / ' . $face['weight'] . ' / ' . $face['style'] ); ?></strong>
								<p style="<?php echo esc_attr( $preview ); ?>"><?php esc_html_e( 'The quick brown fox jumps over the lazy dog. 0123456789', 'omni-fonts' ); ?></p>
							</div>
							<?php self::form( 'remove' ); ?>
								<input type="hidden" name="attachment_id" value="<?php echo absint( $id ); ?>">
								<button class="button"><?php esc_html_e( 'Remove', 'omni-fonts' ); ?></button>
							</form>
						</div>
					<?php endforeach; ?>
				</section>
				<section>
					<h2><?php esc_html_e( 'Site defaults', 'omni-fonts' ); ?></h2>
					<p><?php esc_html_e( 'Individual blocks, widgets and theme styles can override these defaults.', 'omni-fonts' ); ?></p>
					<?php self::form( 'defaults' ); ?>
						<div class="omf-row">
						<?php foreach ( [ 'body' => __( 'Body text', 'omni-fonts' ), 'headings' => __( 'Headings', 'omni-fonts' ) ] as $key => $label ) : ?>
							<label><?php echo esc_html( $label ); ?><select name="<?php echo esc_attr( $key ); ?>">
								<option value=""><?php esc_html_e( 'Theme default', 'omni-fonts' ); ?></option>
								<?php foreach ( array_unique( array_column( $faces, 'family' ) ) as $name ) : ?>
									<option <?php selected( $defaults[ $key ] ?? '', $name ); ?>><?php echo esc_html( $name ); ?></option>
								<?php endforeach; ?>
							</select></label>
						<?php endforeach; ?>
							<button class="button button-primary"><?php esc_html_e( 'Save defaults', 'omni-fonts' ); ?></button>
						</div>
					</form>
				</section>
			<?php endif; ?>
		</div>
		<?php
	}
}
