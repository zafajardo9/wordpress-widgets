<?php
namespace Omni\ImageQuality;

defined( 'ABSPATH' ) || exit;

final class Admin {
	const PAGE = 'omni-image-quality';

	/** Narrower uploads look soft across a full-width section. */
	const SMALL = 1200;

	public static function hooks() {
		add_action( 'admin_enqueue_scripts', [ self::class, 'media_assets' ] );
		add_action( 'wp_ajax_oiq_lossless', [ self::class, 'lossless' ] );
		add_action( 'admin_menu', [ self::class, 'menu' ] );
		add_action( 'admin_init', [ self::class, 'register' ] );
		add_action( 'wp_ajax_oiq_optimize', [ self::class, 'optimize' ] );
		add_action( 'wp_ajax_oiq_convert', [ self::class, 'convert' ] );
		add_filter( 'bulk_actions-upload', [ self::class, 'bulk_action' ] );
		add_filter( 'handle_bulk_actions-upload', [ self::class, 'handle_bulk' ], 10, 3 );
		add_filter( 'media_row_actions', [ self::class, 'row_action' ], 10, 2 );
		add_action( 'update_option_' . Settings::OPTION, [ Frontend::class, 'refresh_caches' ] );
		add_action( 'add_option_' . Settings::OPTION, [ Frontend::class, 'refresh_caches' ] );
		add_filter( 'manage_media_columns', [ self::class, 'column' ] );
		add_action( 'manage_media_custom_column', [ self::class, 'column_value' ], 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( OIQ_FILE ), [ self::class, 'link' ] );
	}

	public static function media_assets( $hook ) {
		if ( 'upload.php' === $hook ) {
			wp_enqueue_script( 'oiq-lossless', plugins_url( 'assets/lossless.js', OIQ_FILE ), [ 'wp-i18n' ], OIQ_VERSION, true );
			wp_set_script_translations( 'oiq-lossless', 'omni-image-quality' );
		}
	}

	public static function lossless() {
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		check_ajax_referer( 'oiq_lossless_' . $id );
		if ( ! $id || ! Library::user_can( $id ) || 'attachment' !== get_post_type( $id ) || 'image/png' !== get_post_mime_type( $id ) ) {
			wp_send_json_error( [ 'message' => __( 'You cannot change this image.', 'omni-image-quality' ) ], 403 );
		}
		$mode = $_POST['mode'] ?? '';
		if ( ! in_array( $mode, [ 'lossless', 'auto' ], true ) || ( 'lossless' === $mode && ! Settings::all()['webp'] ) ) {
			wp_send_json_error( [ 'message' => __( 'Check the WebP delivery setting and try again.', 'omni-image-quality' ) ], 400 );
		}
		wp_raise_memory_limit( 'image' );
		if ( ! Converter::set_lossless( get_attached_file( $id ), 'lossless' === $mode ) ) {
			wp_send_json_error( [ 'message' => __( 'Could not change the copy. Check file permissions and server support for lossless WebP.', 'omni-image-quality' ) ] );
		}
		if ( 'auto' === $mode ) {
			update_post_meta( $id, Converter::HERO_OPT_OUT, 1 );
		} else {
			delete_post_meta( $id, Converter::HERO_OPT_OUT );
		}
		delete_post_meta( $id, Converter::SIGNATURE );
		Frontend::refresh_caches();
		wp_send_json_success();
	}

	public static function menu() {
		$hook = add_menu_page( __( 'Omni Image Quality', 'omni-image-quality' ), __( 'Image Quality', 'omni-image-quality' ), 'upload_files', self::PAGE, [ self::class, 'page' ], 'dashicons-format-image', 11 );
		if ( $hook ) {
			add_action( 'load-' . $hook, [ self::class, 'assets' ] );
		}
	}

	public static function register() {
		register_setting( 'oiq', Settings::OPTION, [ 'type' => 'array', 'sanitize_callback' => [ Settings::class, 'sanitize' ] ] );
	}

	public static function link( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'omni-image-quality' ) . '</a>' );
		return $links;
	}

	private static function url( array $ids = [] ) {
		return admin_url( 'admin.php?page=' . self::PAGE . ( $ids ? '&oiq_ids=' . implode( ',', $ids ) : '' ) );
	}

	public static function bulk_action( $actions ) {
		$actions['oiq_convert'] = __( 'Convert to WebP', 'omni-image-quality' );
		return $actions;
	}

	/** Lists the selection on our screen; nothing is converted until the user clicks Convert. */
	public static function handle_bulk( $redirect, $action, $ids ) {
		return 'oiq_convert' === $action ? self::url( array_map( 'absint', $ids ) ) : $redirect;
	}

	public static function row_action( $actions, $post ) {
		if ( in_array( $post->post_mime_type, Library::TYPES, true ) && Library::user_can( $post->ID ) ) {
			$actions['oiq_convert'] = '<a href="' . esc_url( self::url( [ $post->ID ] ) ) . '">' . esc_html__( 'Convert to WebP', 'omni-image-quality' ) . '</a>';
		}
		return $actions;
	}

	public static function convert() {
		check_ajax_referer( 'oiq_convert' );
		$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
		if ( ! $id || ! Library::user_can( $id ) ) {
			wp_send_json_error( [ 'message' => __( 'You cannot convert this image.', 'omni-image-quality' ) ], 403 );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 120 );
		}
		$result = Library::convert( $id );
		$result['link'] = $result['item'] ? (string) get_edit_post_link( $result['item'], 'raw' ) : '';
		$result['before'] = $result['before'] ? size_format( $result['before'], 1 ) : '';
		$result['after'] = $result['after'] ? size_format( $result['after'], 1 ) : '';
		wp_send_json_success( $result );
	}

	/** Images passed from the Media Library list, limited to ones this user may convert. */
	private static function preselected() {
		$ids = isset( $_GET['oiq_ids'] ) && is_string( $_GET['oiq_ids'] ) ? wp_parse_id_list( wp_unslash( $_GET['oiq_ids'] ) ) : []; // phpcs:ignore WordPress.Security
		$images = [];
		foreach ( $ids as $id ) {
			if ( 'attachment' === get_post_type( $id ) && Library::user_can( $id ) ) {
				$images[] = [ 'id' => $id, 'title' => html_entity_decode( get_the_title( $id ), ENT_QUOTES ), 'thumb' => (string) wp_get_attachment_image_url( $id ) ];
			}
		}
		return $images;
	}

	public static function assets() {
		wp_enqueue_media();
		wp_enqueue_style( 'oiq-admin', plugins_url( 'assets/admin.css', OIQ_FILE ), [], OIQ_VERSION );
		wp_enqueue_script( 'oiq-admin', plugins_url( 'assets/admin.js', OIQ_FILE ), [ 'wp-i18n', 'media-editor' ], OIQ_VERSION, true );
		wp_set_script_translations( 'oiq-admin', 'omni-image-quality' );
		wp_localize_script( 'oiq-admin', 'oiq', [
			'url'   => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'oiq_optimize' ),
			'convertNonce' => wp_create_nonce( 'oiq_convert' ),
			'images' => self::preselected(),
		] );
	}

	private static function where() {
		return "FROM {$GLOBALS['wpdb']->posts} p WHERE p.post_type = 'attachment' AND p.post_mime_type IN ('" . implode( "','", Converter::TYPES ) . "')";
	}

	private static function done_clause() {
		global $wpdb;
		return $wpdb->prepare( "EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id = p.ID AND m.meta_key = %s AND m.meta_value = %s)", Converter::SIGNATURE, Settings::signature() );
	}

	// phpcs:disable WordPress.DB.PreparedSQL -- Fixed fragments and prepared clauses only.
	private static function counts() {
		global $wpdb;
		return [
			'total' => (int) $wpdb->get_var( 'SELECT COUNT(*) ' . self::where() ),
			'done'  => (int) $wpdb->get_var( 'SELECT COUNT(*) ' . self::where() . ' AND ' . self::done_clause() ),
		];
	}

	/** Handle one image per request so large libraries never hit a time limit. */
	public static function optimize() {
		check_ajax_referer( 'oiq_optimize' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		global $wpdb;
		$after = isset( $_POST['after'] ) ? absint( $_POST['after'] ) : 0;
		$all = ! empty( $_POST['all'] );
		$id = (int) $wpdb->get_var( 'SELECT p.ID ' . self::where() . $wpdb->prepare( ' AND p.ID > %d', $after ) . ( $all ? '' : ' AND NOT ' . self::done_clause() ) . ' ORDER BY p.ID LIMIT 1' );
		if ( ! $id ) {
			Frontend::refresh_caches();
			wp_send_json_success( [ 'finished' => true ] + self::counts() );
		}
		if ( ! empty( $_POST['skip'] ) ) {
			// The server stopped while working on this image; report it and carry on.
			wp_send_json_success( [ 'id' => $id, 'title' => get_the_title( $id ), 'error' => __( 'The server ran out of memory or time.', 'omni-image-quality' ) ] );
		}
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 120 );
		}
		$result = Converter::rebuild( $id );
		wp_send_json_success( [
			'id'     => $id,
			'title'  => get_the_title( $id ),
			'error'  => is_wp_error( $result ) ? $result->get_error_message() : '',
			'before' => is_wp_error( $result ) ? 0 : $result['before'],
			'after'  => is_wp_error( $result ) ? 0 : $result['after'],
		] );
	}
	// phpcs:enable

	public static function column( $columns ) {
		$columns['oiq'] = __( 'Image quality', 'omni-image-quality' );
		return $columns;
	}

	public static function column_value( $name, $id ) {
		if ( 'oiq' !== $name || ! in_array( get_post_mime_type( $id ), Converter::TYPES, true ) ) {
			return;
		}
		$metadata = wp_get_attachment_metadata( $id );
		$width = (int) ( $metadata['width'] ?? 0 );
		if ( $width ) {
			echo esc_html( $width . ' × ' . (int) $metadata['height'] ) . '<br>';
		}
		if ( 'image/png' === get_post_mime_type( $id ) && Library::user_can( $id ) ) {
			$file = get_attached_file( $id );
			$lossless = Converter::has_lossless( $file );
			if ( $lossless ) {
				echo esc_html( sprintf( __( 'Lossless WebP (%s)', 'omni-image-quality' ), size_format( filesize( $file . Converter::LOSSLESS ), 1 ) ) ) . '<br>';
			}
			if ( $lossless || Settings::all()['webp'] ) {
				printf(
					'<button type="button" class="button-link oiq-lossless" data-id="%d" data-nonce="%s" data-mode="%s">%s</button><br>',
					$id,
					esc_attr( wp_create_nonce( 'oiq_lossless_' . $id ) ),
					$lossless ? 'auto' : 'lossless',
					$lossless ? esc_html__( 'Restore automatic compression', 'omni-image-quality' ) : esc_html__( 'Use lossless WebP', 'omni-image-quality' )
				);
			}
			if ( $lossless ) {
				return;
			}
		}
		$stats = get_post_meta( $id, Converter::STATS, true );
		if ( get_post_meta( $id, Converter::SIGNATURE, true ) !== Settings::signature() ) {
			esc_html_e( 'Not optimized yet', 'omni-image-quality' );
		} elseif ( ! empty( $stats['before'] ) && $stats['after'] < $stats['before'] ) {
			/* translators: %d: percentage saved. */
			printf( esc_html__( '%d%% smaller', 'omni-image-quality' ), (int) round( 100 - 100 * $stats['after'] / $stats['before'] ) );
		} else {
			esc_html_e( 'Optimized', 'omni-image-quality' );
		}
		if ( $width && $width < self::SMALL ) {
			echo '<br><strong>' . esc_html__( 'Small: may look soft in wide sections', 'omni-image-quality' ) . '</strong>';
		}
	}

	private static function select( $key, $label, $options, $value, $help ) {
		?>
		<tr>
			<th scope="row"><label for="oiq-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
			<td>
				<select id="oiq-<?php echo esc_attr( $key ); ?>" name="<?php echo esc_attr( Settings::OPTION . "[$key]" ); ?>">
					<?php foreach ( $options as $option => $text ) : ?>
						<option value="<?php echo esc_attr( $option ); ?>" <?php selected( $value, $option ); ?>><?php echo esc_html( $text ); ?></option>
					<?php endforeach; ?>
				</select>
				<p class="description"><?php echo esc_html( $help ); ?></p>
			</td>
		</tr>
		<?php
	}

	private static function checkbox( $key, $label, $text, $value, $help ) {
		?>
		<tr>
			<th scope="row"><?php echo esc_html( $label ); ?></th>
			<td>
				<label><input type="checkbox" name="<?php echo esc_attr( Settings::OPTION . "[$key]" ); ?>" value="1" <?php checked( $value ); ?>> <?php echo esc_html( $text ); ?></label>
				<p class="description"><?php echo esc_html( $help ); ?></p>
			</td>
		</tr>
		<?php
	}

	public static function page() {
		$manage = current_user_can( 'manage_options' );
		$settings = Settings::all();
		$counts = $manage ? self::counts() : [];
		?>
		<div class="wrap oiq">
			<h1><?php esc_html_e( 'Omni Image Quality', 'omni-image-quality' ); ?></h1>
			<?php settings_errors(); ?>
			<?php if ( ! Converter::can_convert() ) : ?>
				<div class="notice notice-error inline"><p><?php esc_html_e( 'This server cannot create WebP images. Ask your host to enable WebP support in Imagick or GD. Sharper sizes still work.', 'omni-image-quality' ); ?></p></div>
			<?php endif; ?>

			<?php if ( $manage ) : ?>
			<section>
				<h2><?php esc_html_e( 'Your images', 'omni-image-quality' ); ?></h2>
				<p id="oiq-count"><?php
					/* translators: 1: optimized images, 2: all images. */
					echo esc_html( sprintf( __( '%1$d of %2$d images optimized', 'omni-image-quality' ), $counts['done'], $counts['total'] ) );
				?></p>
				<progress id="oiq-progress" max="<?php echo esc_attr( max( 1, $counts['total'] ) ); ?>" value="<?php echo esc_attr( $counts['done'] ); ?>" aria-labelledby="oiq-count"></progress>
				<p>
					<button type="button" class="button button-primary" id="oiq-start" data-total="<?php echo esc_attr( $counts['total'] ); ?>" data-done="<?php echo esc_attr( $counts['done'] ); ?>"><?php esc_html_e( 'Optimize images', 'omni-image-quality' ); ?></button>
					<button type="button" class="button" id="oiq-stop" hidden><?php esc_html_e( 'Stop', 'omni-image-quality' ); ?></button>
					<label><input type="checkbox" id="oiq-all"> <?php esc_html_e( 'Redo images that are already optimized', 'omni-image-quality' ); ?></label>
				</p>
				<p class="description"><?php esc_html_e( 'Rebuilds every size from your original upload. Originals are not changed. Keep this page open; you can stop and continue later. New uploads are optimized automatically.', 'omni-image-quality' ); ?></p>
				<p id="oiq-status" role="status"></p>
				<ul id="oiq-errors"></ul>
			</section>
			<?php endif; ?>

			<section>
				<h2><?php esc_html_e( 'WebP files for the media picker', 'omni-image-quality' ); ?></h2>
				<p><?php esc_html_e( 'Save chosen JPEG and PNG images as separate WebP items you can insert in WordPress and Elementor. Your originals and existing pages stay the same.', 'omni-image-quality' ); ?></p>
				<p>
					<button type="button" class="button" id="oiq-choose"><?php esc_html_e( 'Choose images', 'omni-image-quality' ); ?></button>
					<button type="button" class="button button-primary" id="oiq-convert" disabled><?php esc_html_e( 'Convert to WebP', 'omni-image-quality' ); ?></button>
				</p>
				<p id="oiq-convert-status" role="status"></p>
				<table class="widefat striped" id="oiq-list" hidden>
					<thead><tr>
						<th scope="col"><?php esc_html_e( 'Image', 'omni-image-quality' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Before', 'omni-image-quality' ); ?></th>
						<th scope="col"><?php esc_html_e( 'WebP', 'omni-image-quality' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Result', 'omni-image-quality' ); ?></th>
					</tr></thead>
					<tbody></tbody>
				</table>
			</section>

			<?php if ( $manage ) : ?>
			<section>
				<h2><?php esc_html_e( 'Settings', 'omni-image-quality' ); ?></h2>
				<form method="post" action="options.php">
					<?php settings_fields( 'oiq' ); ?>
					<table class="form-table" role="presentation">
						<?php
						self::select( 'level', __( 'Quality', 'omni-image-quality' ), [
							'balanced' => __( 'Balanced: smallest files', 'omni-image-quality' ),
							'high'     => __( 'High (recommended)', 'omni-image-quality' ),
							'maximum'  => __( 'Maximum: largest files', 'omni-image-quality' ),
						], $settings['level'], __( 'After changing this, run Optimize images again.', 'omni-image-quality' ) );
						self::select( 'limit', __( 'Largest image', 'omni-image-quality' ), [
							2560 => __( '2560 pixels (recommended)', 'omni-image-quality' ),
							3840 => __( '3840 pixels, for 4K screens', 'omni-image-quality' ),
						], $settings['limit'], __( 'Background images always load at this size, so 3840 makes them slower.', 'omni-image-quality' ) );
						self::checkbox( 'webp', __( 'WebP', 'omni-image-quality' ), __( 'Show the smaller WebP copy on the website', 'omni-image-quality' ), $settings['webp'], __( 'Turn this off to show your JPEG and PNG files again straight away.', 'omni-image-quality' ) );
						self::checkbox( 'sharpen_layout', __( 'Blurry images', 'omni-image-quality' ), __( 'Load a larger file when an image is stretched', 'omni-image-quality' ), $settings['sharpen_layout'], __( 'Fixes images in any theme or widget that were given a size too small for their space.', 'omni-image-quality' ) );
						self::checkbox( 'library', __( 'New uploads', 'omni-image-quality' ), __( 'Also save each new JPEG and PNG as a separate WebP item', 'omni-image-quality' ), $settings['library'], __( 'The WebP item appears in the Media Library shortly after the upload. Not needed for speed, because the WebP option above already covers your pages.', 'omni-image-quality' ) );
						?>
					</table>
					<?php submit_button(); ?>
				</form>
			</section>
			<?php endif; ?>
		</div>
		<?php
	}
}
