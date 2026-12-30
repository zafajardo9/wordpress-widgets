<?php
namespace Omni\ImageQuality;

defined( 'ABSPATH' ) || exit;

/**
 * Swaps image addresses for their WebP copies on public pages. Nothing saved in posts changes.
 */
final class Frontend {
	private static $known = [];

	public static function hooks() {
		add_action( 'template_redirect', [ self::class, 'start' ], 1 );
		add_action( 'wp_enqueue_scripts', [ self::class, 'script' ] );
		add_filter( 'max_srcset_image_width', [ self::class, 'srcset_limit' ] );
		add_filter( 'elementor/files/css/property', [ self::class, 'elementor_background' ], 20, 3 );
	}

	/** WordPress stops at 2048 pixels, which is too small for full-width images on sharp screens. */
	public static function srcset_limit( $width ) {
		return max( (int) $width, Settings::all()['limit'] );
	}

	public static function start() {
		if ( ! Settings::all()['webp'] || is_feed() || is_embed() || isset( $_GET['elementor-preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		ob_start( [ self::class, 'rewrite' ] );
	}

	public static function script() {
		if ( ! Settings::all()['sharpen_layout'] ) {
			return;
		}
		wp_enqueue_script( 'oiq-sharp', plugins_url( 'assets/sharp.js', OIQ_FILE ), [], OIQ_VERSION, true );
		wp_script_add_data( 'oiq-sharp', 'strategy', 'defer' );
	}

	/**
	 * Only displayed images change. Links, downloads and social sharing tags keep the original.
	 */
	public static function rewrite( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<html' ) ) {
			return $html;
		}
		$result = preg_replace_callback(
			'#<img\b[^>]*>|<source\b(?![^>]*\stype=)[^>]*>|<link\b(?=[^>]*\sas=["\']?image)[^>]*>|<style\b[^>]*>.*?</style>|\sstyle=(?:"[^"]*"|\'[^\']*\')#is',
			static function ( $match ) {
				return self::replace_urls( $match[0] );
			},
			$html
		);
		return null === $result ? $html : $result;
	}

	private static function replace_urls( $text ) {
		$result = preg_replace_callback(
			'~(?:(?:https?:)?//[^\s"\'()<>,&?\#\\\\]+|/[^\s"\'()<>,&?\#\\\\]+)\.(?:jpe?g|png)(?![\w.%-])~i',
			static function ( $match ) {
				return self::webp_url( $match[0] );
			},
			$text
		);
		return null === $result ? $text : $result;
	}

	/** @return string The WebP address, or the same address when no current copy exists. */
	public static function webp_url( $url ) {
		if ( isset( self::$known[ $url ] ) ) {
			return self::$known[ $url ];
		}
		self::$known[ $url ] = $url;

		$uploads = wp_get_upload_dir();
		$base = preg_replace( '#^https?:#i', '', $uploads['baseurl'] );
		$address = preg_replace( '#^https?:#i', '', $url );
		if ( 0 !== strpos( $address, '//' ) ) {
			$base = (string) wp_parse_url( $uploads['baseurl'], PHP_URL_PATH );
		}
		if ( '' === $base || 0 !== strpos( $address, $base . '/' ) ) {
			return $url;
		}
		$relative = rawurldecode( substr( $address, strlen( $base ) ) );
		if ( false !== strpos( $relative, '..' ) || false !== strpos( $relative, "\0" ) ) {
			return $url;
		}
		$file = $uploads['basedir'] . $relative;
		$copy = $file . Converter::SUFFIX;
		// An older copy means the image was replaced after it was optimized.
		if ( Converter::has_lossless( $file ) ) {
			self::$known[ $url ] = $url . Converter::LOSSLESS;
		} elseif ( is_file( $copy ) && is_file( $file ) && filemtime( $copy ) >= filemtime( $file ) ) {
			self::$known[ $url ] = $url . Converter::SUFFIX;
		}
		return self::$known[ $url ];
	}

	/** Background images live in Elementor's CSS files, outside the page HTML. */
	public static function elementor_background( $value, $property, $matches ) {
		if ( ! is_array( $value ) || 'URL' !== ( $matches[2] ?? '' ) || ! empty( $matches[1] ) || empty( $value['url'] ) || ! Settings::all()['webp'] ) {
			return $value;
		}
		$url = empty( $value['id'] ) ? $value['url'] : wp_get_attachment_image_url( $value['id'], empty( $value['size'] ) ? 'full' : $value['size'] );
		$webp = $url ? self::webp_url( $url ) : $url;
		if ( $webp && $webp !== $url ) {
			$value['url'] = $webp;
			$value['id'] = '';
		}
		return $value;
	}

	public static function refresh_caches() {
		if ( class_exists( '\Elementor\Plugin' ) && ! empty( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
		// Does nothing unless LiteSpeed Cache is active.
		do_action( 'litespeed_purge_all' );
	}
}
