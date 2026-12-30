<?php
namespace Omni\ImageQuality;

defined( 'ABSPATH' ) || exit;

/**
 * Builds image sizes and keeps a WebP copy beside each one. Originals are never changed.
 */
final class Converter {
	/** photo.jpg => photo.jpg.oiq.webp. Unique, so only our own files are ever removed. */
	const SUFFIX = '.oiq.webp';
	const LOSSLESS = '.lossless.oiq.webp';
	const HERO_EVENT = 'oiq_prepare_hero';
	const HERO_OPT_OUT = '_oiq_hero_auto_compression';
	const SIGNATURE = '_oiq_signature';
	const STATS = '_oiq_stats';
	const BACKUP = '_oiq_backup';
	const TYPES = [ 'image/jpeg', 'image/png', 'image/webp' ];

	public static function hooks() {
		add_action( 'owp_hero_attachment', [ self::class, 'queue_hero' ] );
		add_action( self::HERO_EVENT, [ self::class, 'prepare_hero' ] );
		add_action( 'init', [ self::class, 'add_sizes' ] );
		add_filter( 'big_image_size_threshold', [ self::class, 'limit' ], 20 );
		add_filter( 'wp_editor_set_quality', [ self::class, 'quality' ], 20, 2 );
		add_filter( 'wp_generate_attachment_metadata', [ self::class, 'after_upload' ], 100, 2 );
		add_filter( 'wp_delete_file', [ self::class, 'delete_copy' ] );
		add_filter( 'wp_save_image_editor_file', [ self::class, 'image_edited' ], 10, 5 );
	}

	/** Fills the gap between WordPress's 300 and 768 pixel sizes for cards and phones. */
	public static function add_sizes() {
		add_image_size( 'oiq-480', 480 );
	}

	public static function limit( $threshold ) {
		return false === $threshold ? false : Settings::all()['limit'];
	}

	public static function quality( $quality, $mime ) {
		if ( 'image/jpeg' === $mime ) {
			return Settings::jpeg_quality();
		}
		return 'image/webp' === $mime ? Settings::webp_quality() : $quality;
	}

	public static function after_upload( $metadata, $id ) {
		if ( is_array( $metadata ) && Settings::all()['webp'] && in_array( get_post_mime_type( $id ), self::TYPES, true ) ) {
			self::convert( $id, $metadata );
		}
		return $metadata;
	}

	/** Remove our copy whenever WordPress deletes the image it belongs to. */
	public static function delete_copy( $file ) {
		if ( is_string( $file ) && preg_match( '/\.(?:jpe?g|png)$/i', $file ) ) {
			foreach ( [ self::SUFFIX, self::LOSSLESS ] as $suffix ) {
				if ( is_file( $file . $suffix ) ) {
					unlink( $file . $suffix );
				}
			}
		}
		return $file;
	}

	/** Cropped or rotated images get new files; list them for the next optimization. */
	public static function image_edited( $saved, $filename, $image, $mime, $id ) {
		delete_post_meta( $id, self::SIGNATURE );
		return $saved;
	}

	/**
	 * Rebuild every size from the original upload, then create the WebP copies.
	 *
	 * @return array|\WP_Error Stats: before and after bytes.
	 */
	public static function rebuild( $id ) {
		wp_raise_memory_limit( 'image' );
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$metadata = wp_get_attachment_metadata( $id, true );
		$backup = get_post_meta( $id, self::BACKUP, true );
		if ( is_array( $backup ) && $backup ) {
			// The previous attempt was cut off, usually by low memory. Keep the old sizes this time.
			wp_update_attachment_metadata( $id, $backup['metadata'] );
			update_attached_file( $id, $backup['file'] );
			delete_post_meta( $id, self::BACKUP );
			return self::convert( $id, $backup['metadata'], true );
		}

		$original = wp_get_original_image_path( $id );
		// Rebuilding an image edited in WordPress would undo the crop or rotation.
		$edited = get_post_meta( $id, '_wp_attachment_backup_sizes', true );
		if ( $edited || ! $original || ! is_file( $original ) ) {
			if ( ! is_file( (string) get_attached_file( $id ) ) ) {
				return new \WP_Error( 'oiq_missing', __( 'The image file is not on this server.', 'omni-image-quality' ) );
			}
			return self::convert( $id, is_array( $metadata ) ? $metadata : [], true );
		}

		$file = get_post_meta( $id, '_wp_attached_file', true );
		if ( is_array( $metadata ) && $metadata ) {
			// add_post_meta() removes one level of slashes.
			update_post_meta( $id, self::BACKUP, wp_slash( [ 'metadata' => $metadata, 'file' => $file ] ) );
		}
		remove_filter( 'wp_generate_attachment_metadata', [ self::class, 'after_upload' ], 100 );
		$fresh = wp_generate_attachment_metadata( $id, $original );
		add_filter( 'wp_generate_attachment_metadata', [ self::class, 'after_upload' ], 100, 2 );

		if ( empty( $fresh['file'] ) || empty( $fresh['width'] ) || ( ! empty( $metadata['sizes'] ) && empty( $fresh['sizes'] ) ) ) {
			if ( is_array( $metadata ) && $metadata ) {
				wp_update_attachment_metadata( $id, $metadata );
				update_attached_file( $id, $file );
			}
			$fresh = is_array( $metadata ) ? $metadata : [];
		} elseif ( is_array( $metadata ) ) {
			// Keep other plugins' data, and sizes that are no longer registered but may still be linked.
			$fresh['sizes'] = ( $fresh['sizes'] ?? [] ) + ( $metadata['sizes'] ?? [] );
			$fresh += array_diff_key( $metadata, array_flip( [ 'width', 'height', 'file', 'filesize', 'sizes', 'image_meta', 'original_image' ] ) );
			wp_update_attachment_metadata( $id, $fresh );
		}
		delete_post_meta( $id, self::BACKUP );
		return self::convert( $id, $fresh, true );
	}

	/** Create WebP copies for the main file and all sizes. */
	public static function convert( $id, array $metadata, $force = false ) {
		$main = self::main_file( $id, $metadata );
		$files = [ $main ];
		foreach ( $metadata['sizes'] ?? [] as $size ) {
			if ( ! empty( $size['file'] ) ) {
				$files[] = dirname( $main ) . '/' . wp_basename( $size['file'] );
			}
		}
		$stats = [ 'before' => 0, 'after' => 0 ];
		foreach ( array_unique( $files ) as $file ) {
			if ( ! is_file( $file ) ) {
				continue;
			}
			$before = filesize( $file );
			$copy = preg_match( '/\.(?:jpe?g|png)$/i', $file ) ? self::copy( $file, $force ) : 0;
			if ( $file === $main && self::has_lossless( $file ) ) {
				$copy = filesize( $file . self::LOSSLESS );
			}
			$stats['before'] += $before;
			$stats['after'] += $copy ?: $before;
		}
		update_post_meta( $id, self::SIGNATURE, Settings::signature() );
		update_post_meta( $id, self::STATS, $stats );
		return $stats;
	}

	/** Never encode a large photo during page rendering. */
	public static function queue_hero( $id ) {
		if ( ! self::needs_hero( $id ) || get_transient( 'oiq_hero_retry_' . $id ) || wp_next_scheduled( self::HERO_EVENT, [ $id ] ) ) {
			return;
		}
		wp_schedule_single_event( time(), self::HERO_EVENT, [ $id ] );
	}

	private static function needs_hero( $id ) {
		return 'image/png' === get_post_mime_type( $id ) && Settings::all()['webp']
			&& ! get_post_meta( $id, self::HERO_OPT_OUT, true )
			&& ! self::has_lossless( get_attached_file( $id ) );
	}

	public static function prepare_hero( $id ) {
		if ( ! self::needs_hero( $id ) ) {
			return;
		}
		// Back off even if the encoder exhausts the worker's memory.
		set_transient( 'oiq_hero_retry_' . $id, 1, DAY_IN_SECONDS );
		wp_raise_memory_limit( 'image' );
		if ( self::set_lossless( get_attached_file( $id ), true ) ) {
			delete_transient( 'oiq_hero_retry_' . $id );
			Frontend::refresh_caches();
		}
	}

	public static function has_lossless( $file ) {
		$copy = $file . self::LOSSLESS;
		return $file && is_file( $copy ) && is_file( $file ) && filemtime( $copy ) >= filemtime( $file );
	}

	/** An explicit full-size override. Keep the automatic copy available for undo. */
	public static function set_lossless( $file, $enable ) {
		if ( ! $file || ! is_file( $file ) || ! preg_match( '/\.png$/i', $file ) ) {
			return false;
		}
		$copy = $file . self::LOSSLESS;
		if ( ! $enable ) {
			return ! is_file( $copy ) || unlink( $copy );
		}
		if ( self::has_lossless( $file ) ) {
			return true;
		}
		$temp = $copy . '.' . wp_generate_password( 12, false ) . '.tmp';
		try {
			$source = getimagesize( $file );
			if ( ! $source || IMAGETYPE_PNG !== $source[2] || ! self::is_convertible( $file ) || ! self::write( $file, $temp, 100, true ) ) {
				return false;
			}
			// A successful encoder return alone does not guarantee lossless output.
			$result = getimagesize( $temp );
			if ( ! $result || $source[0] !== $result[0] || $source[1] !== $result[1] || ! self::lossless_stream( $temp ) ) {
				return false;
			}
			return rename( $temp, $copy );
		} catch ( \Throwable $error ) {
			return false;
		} finally {
			if ( is_file( $temp ) ) {
				unlink( $temp );
			}
		}
	}

	/** Skip metadata chunks such as ICC profiles before the image bitstream. */
	private static function lossless_stream( $file ) {
		$handle = fopen( $file, 'rb' );
		if ( ! $handle ) {
			return false;
		}
		try {
			$header = fread( $handle, 12 );
			if ( 'RIFF' !== substr( $header, 0, 4 ) || 'WEBP' !== substr( $header, 8 ) ) {
				return false;
			}
			$size = filesize( $file );
			while ( ftell( $handle ) + 8 <= $size ) {
				$chunk = unpack( 'a4type/Vlength', fread( $handle, 8 ) );
				$length = $chunk['length'];
				if ( ftell( $handle ) + $length > $size || 'VP8 ' === $chunk['type'] ) {
					return false;
				}
				if ( 'VP8L' === $chunk['type'] ) {
					return $length >= 5 && "\x2f" === fread( $handle, 1 );
				}
				if ( fseek( $handle, $length + ( $length % 2 ), SEEK_CUR ) ) {
					return false;
				}
			}
			return false;
		} finally {
			fclose( $handle );
		}
	}

	private static function main_file( $id, array $metadata ) {
		$uploads = wp_get_upload_dir();
		$file = empty( $metadata['file'] ) ? '' : $uploads['basedir'] . '/' . $metadata['file'];
		return $file && is_file( $file ) ? $file : (string) get_attached_file( $id );
	}

	/** @return int Size of the usable copy, or 0 when the source should be served. */
	private static function copy( $file, $force ) {
		$copy = $file . self::SUFFIX;
		if ( ! $force && is_file( $copy ) && filemtime( $copy ) >= filemtime( $file ) ) {
			return filesize( $copy );
		}
		return self::create( $file, $copy );
	}

	/**
	 * Write a WebP version to $copy, replacing any older one.
	 *
	 * @return int Bytes written, or 0 when the source is unsuitable or already smaller.
	 */
	public static function create( $file, $copy ) {
		$temporary = $copy . '.tmp';
		$bytes = 0;
		try {
			if ( self::is_convertible( $file ) && self::encode( $file, $temporary ) ) {
				clearstatcache( true, $temporary );
				$bytes = (int) filesize( $temporary );
			}
		} catch ( \Throwable $error ) {
			$bytes = 0;
		}
		// Not worth serving unless it is clearly smaller.
		if ( $bytes > 0 && $bytes < filesize( $file ) * .95 && rename( $temporary, $copy ) ) {
			return $bytes;
		}
		foreach ( [ $temporary, $copy ] as $leftover ) {
			if ( is_file( $leftover ) ) {
				unlink( $leftover );
			}
		}
		return 0;
	}

	public static function engine() {
		if ( extension_loaded( 'imagick' ) && class_exists( 'Imagick' ) && \Imagick::queryFormats( 'WEBP' ) ) {
			return 'imagick';
		}
		return function_exists( 'imagewebp' ) && ( imagetypes() & IMG_WEBP ) ? 'gd' : '';
	}

	/** Both the encoder and WordPress's own editor, which makes the thumbnails, must support WebP. */
	public static function can_convert() {
		return self::engine() && wp_image_editor_supports( [ 'mime_type' => 'image/webp' ] );
	}

	/** Leave files alone when conversion would change how they look. */
	private static function is_convertible( $file ) {
		$info = getimagesize( $file );
		if ( ! $info || ! self::engine() || max( $info[0], $info[1] ) > 16383 ) {
			return false;
		}
		$head = (string) file_get_contents( $file, false, null, 0, 65536 );
		if ( IMAGETYPE_PNG === $info[2] ) {
			// Animated PNG.
			return false === strpos( $head, 'acTL' );
		}
		if ( IMAGETYPE_JPEG !== $info[2] || 3 < ( $info['channels'] ?? 3 ) ) {
			return false;
		}
		if ( function_exists( 'exif_read_data' ) ) {
			$exif = @exif_read_data( $file ); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- Warns on harmless malformed tags.
			if ( ! empty( $exif['Orientation'] ) && 1 !== (int) $exif['Orientation'] ) {
				return false;
			}
		}
		// GD drops color profiles, which would shift wide-gamut colors.
		return 'imagick' === self::engine() || false === strpos( $head, 'ICC_PROFILE' ) || false !== strpos( $head, 'sRGB' );
	}

	private static function encode( $file, $target ) {
		$quality = Settings::webp_quality();
		if ( ! preg_match( '/\.png$/i', $file ) ) {
			return self::write( $file, $target, $quality, false );
		}
		// Logos and screenshots stay pixel-perfect. Photos saved as PNG compress far better lossy.
		$info = getimagesize( $file );
		if ( self::write( $file, $target, 100, true ) ) {
			clearstatcache( true, $target );
			if ( filesize( $target ) <= max( 20480, $info[0] * $info[1] * .5 ) ) {
				return true;
			}
		}
		return self::write( $file, $target, max( 90, $quality ), false );
	}

	private static function write( $file, $target, $quality, $lossless ) {
		if ( 'imagick' === self::engine() ) {
			$image = new \Imagick( $file );
			$profiles = $image->getImageProfiles( 'icc', true );
			$image->stripImage();
			if ( ! empty( $profiles['icc'] ) ) {
				$image->profileImage( 'icc', $profiles['icc'] );
			}
			$image->setImageFormat( 'webp' );
			$image->setImageCompressionQuality( $quality );
			$image->setOption( 'webp:method', '4' );
			$image->setOption( 'webp:lossless', $lossless ? 'true' : 'false' );
			$written = $image->writeImage( 'webp:' . $target );
			$image->clear();
			return $written;
		}

		if ( $lossless && ! defined( 'IMG_WEBP_LOSSLESS' ) ) {
			return false;
		}
		$image = preg_match( '/\.png$/i', $file ) ? imagecreatefrompng( $file ) : imagecreatefromjpeg( $file );
		if ( ! $image ) {
			return false;
		}
		if ( ! imageistruecolor( $image ) ) {
			imagepalettetotruecolor( $image );
		}
		imagealphablending( $image, false );
		imagesavealpha( $image, true );
		return imagewebp( $image, $target, $lossless ? IMG_WEBP_LOSSLESS : $quality );
	}
}
