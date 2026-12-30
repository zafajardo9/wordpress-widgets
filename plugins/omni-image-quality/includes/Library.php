<?php
namespace Omni\ImageQuality;

defined( 'ABSPATH' ) || exit;

/**
 * Saves chosen images as separate WebP items that editors can pick in WordPress and Elementor.
 */
final class Library {
	/** On the WebP item: the image it came from, and that image's fingerprint. */
	const SOURCE = '_oiq_source_id';
	const FINGERPRINT = '_oiq_source_fingerprint';
	const EVENT = 'oiq_convert_upload';
	const TYPES = [ 'image/jpeg', 'image/png' ];

	public static function hooks() {
		add_action( 'add_attachment', [ self::class, 'queue' ] );
		add_action( self::EVENT, [ self::class, 'convert_upload' ] );
	}

	/** Runs after the upload has finished, so a failed conversion can never break an upload. */
	public static function queue( $id ) {
		if ( Settings::all()['library'] && in_array( get_post_mime_type( $id ), self::TYPES, true ) ) {
			wp_schedule_single_event( time() + 30, self::EVENT, [ (int) $id ] );
		}
	}

	public static function convert_upload( $id ) {
		if ( Settings::all()['library'] ) {
			self::convert( (int) $id );
		}
	}

	public static function user_can( $id ) {
		return current_user_can( 'upload_files' ) && current_user_can( 'edit_post', $id );
	}

	/** @return int The current WebP item made from this image, or 0. */
	public static function existing( $id ) {
		$file = (string) get_attached_file( $id );
		if ( ! is_file( $file ) ) {
			return 0;
		}
		$items = get_posts( [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'post_mime_type' => 'image/webp',
			'fields'         => 'ids',
			'numberposts'    => -1,
			'meta_key'       => self::SOURCE, // phpcs:ignore WordPress.DB.SlowDBQuery
			'meta_value'     => $id, // phpcs:ignore WordPress.DB.SlowDBQuery
		] );
		foreach ( $items as $item ) {
			// An edited or replaced source gets a new item; pages may still use the old one.
			if ( get_post_meta( $item, self::FINGERPRINT, true ) === self::fingerprint( $file ) && is_file( (string) get_attached_file( $item ) ) ) {
				return (int) $item;
			}
		}
		return 0;
	}

	private static function fingerprint( $file ) {
		return md5_file( $file );
	}

	/**
	 * @return array status (converted, exists, skipped or failed), message, item, before and after bytes.
	 */
	public static function convert( $id ) {
		$result = [ 'status' => 'failed', 'message' => '', 'item' => 0, 'before' => 0, 'after' => 0 ];
		$source = get_post( $id );
		if ( ! $source || 'attachment' !== $source->post_type || ! in_array( $source->post_mime_type, self::TYPES, true ) ) {
			return [ 'status' => 'skipped', 'message' => __( 'Only JPEG and PNG images can be converted.', 'omni-image-quality' ) ] + $result;
		}
		$file = (string) get_attached_file( $id );
		if ( ! is_file( $file ) ) {
			return [ 'message' => __( 'The image file is not on this server.', 'omni-image-quality' ) ] + $result;
		}
		$result['before'] = (int) filesize( $file );
		$existing = self::existing( $id );
		if ( $existing ) {
			return [ 'status' => 'exists', 'item' => $existing, 'after' => (int) filesize( get_attached_file( $existing ) ) ] + $result;
		}
		if ( ! Converter::can_convert() ) {
			return [ 'message' => __( 'This server cannot create WebP images.', 'omni-image-quality' ) ] + $result;
		}

		wp_raise_memory_limit( 'image' );
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$folder = dirname( $file );
		$target = $folder . '/' . wp_unique_filename( $folder, pathinfo( $file, PATHINFO_FILENAME ) . '.webp' );
		$bytes = Converter::create( $file, $target );
		if ( ! $bytes ) {
			return [ 'status' => 'skipped', 'message' => __( 'The image is damaged, animated or CMYK, or WebP would not make it smaller.', 'omni-image-quality' ) ] + $result;
		}

		$item = wp_insert_attachment( wp_slash( [
			'post_mime_type' => 'image/webp',
			/* translators: %s: image title. */
			'post_title'     => sprintf( __( '%s (WebP)', 'omni-image-quality' ), $source->post_title ),
			'post_excerpt'   => $source->post_excerpt,
			'post_content'   => $source->post_content,
			'post_status'    => 'inherit',
			'post_author'    => get_current_user_id() ?: $source->post_author,
		] ), $target, 0, true );
		if ( is_wp_error( $item ) ) {
			wp_delete_file( $target );
			return [ 'message' => $item->get_error_message() ] + $result;
		}
		// Link first: if the server stops while making thumbnails, a retry finds this item.
		update_post_meta( $item, self::SOURCE, $id );
		update_post_meta( $item, self::FINGERPRINT, self::fingerprint( $file ) );
		$alt = get_post_meta( $id, '_wp_attachment_image_alt', true );
		if ( $alt ) {
			update_post_meta( $item, '_wp_attachment_image_alt', wp_slash( $alt ) );
		}
		wp_update_attachment_metadata( $item, wp_generate_attachment_metadata( $item, $target ) );
		return [ 'status' => 'converted', 'item' => $item, 'after' => $bytes ] + $result;
	}
}
