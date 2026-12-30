<?php
/**
 * Sharp, right-sized image output shared by every widget.
 *
 * @package OmniWidgetPack
 */

namespace Omni\WidgetPack;

defined( 'ABSPATH' ) || exit;

final class Images {

	/** Marks images whose sizes attribute describes the real layout. */
	const MARKER = 'data-owp-sizes';

	/**
	 * Build an image tag that offers every generated size of an upload.
	 *
	 * Each slot is array( width, unit, box ratio, media query ). The box ratio is
	 * width / height of the space the image fills; use 0 when height is automatic.
	 *
	 * @param array $image Elementor media value.
	 * @param array $args  Optional class, alt, loading, fit (contain or cover) and slots.
	 * @return string
	 */
	public static function html( $image, array $args = array() ) {
		$args += array( 'class' => '', 'alt' => null, 'loading' => '', 'fit' => 'contain', 'slots' => array() );
		$id = absint( $image['id'] ?? 0 );
		if ( $id ) {
			$attributes = array( 'class' => $args['class'] );
			if ( null !== $args['alt'] ) {
				$attributes['alt'] = $args['alt'];
			}
			if ( $args['loading'] ) {
				$attributes['loading'] = $args['loading'];
			}
			$source = $args['slots'] ? wp_get_attachment_image_src( $id, 'full' ) : false;
			if ( $source && $source[1] > 1 && $source[2] > 1 ) {
				$attributes['sizes'] = self::sizes( $args['slots'], $source[1] / $source[2], $args['fit'] );
				$attributes[ self::MARKER ] = '';
			}
			// Full keeps every same-shape size in srcset; the browser downloads only the one it needs.
			$html = wp_get_attachment_image( $id, 'full', false, $attributes );
			if ( $html ) {
				return self::keep_sizes( $html );
			}
		}

		$url = esc_url( self::bundled( $image['url'] ?? '' ) );
		if ( ! $url ) {
			return '';
		}
		return sprintf(
			'<img class="%s" src="%s" alt="%s"%s decoding="async">',
			esc_attr( $args['class'] ),
			$url,
			esc_attr( $args['alt'] ?? ( $image['alt'] ?? '' ) ),
			$args['loading'] ? ' loading="' . esc_attr( $args['loading'] ) . '"' : ''
		);
	}

	/**
	 * A cropped image needs more pixels than its box is wide; a contained one needs fewer.
	 */
	private static function sizes( array $slots, $ratio, $fit ) {
		$sizes = array();
		foreach ( $slots as $slot ) {
			list( $width, $unit, $box ) = $slot;
			$factor = 1;
			if ( $box > 0 ) {
				$factor = 'cover' === $fit ? max( 1, $ratio / $box ) : min( 1, $ratio / $box );
			}
			$value = max( 1, (int) ceil( $width * $factor ) ) . $unit;
			$sizes[] = empty( $slot[3] ) ? $value : $slot[3] . ' ' . $value;
		}
		return implode( ', ', $sizes );
	}

	/**
	 * WordPress prefixes lazy images with sizes="auto", which ignores cropping and
	 * can distort logos with an automatic width. These sizes are already exact.
	 *
	 * @param string $html Image tag.
	 * @return string
	 */
	public static function keep_sizes( $html ) {
		return false === strpos( $html, self::MARKER ) ? $html : str_replace( 'sizes="auto, ', 'sizes="', $html );
	}

	/**
	 * Use the lighter WebP copy of a bundled image when the pack ships one.
	 */
	public static function bundled( $url ) {
		$url = (string) $url;
		$base = preg_replace( '#^https?:#', '', OWP_URL );
		$start = strpos( $url, $base );
		if ( false === $start || ! preg_match( '/\.(?:jpe?g|png)$/i', $url ) ) {
			return $url;
		}
		$relative = preg_replace( '/\.\w+$/', '.webp', substr( $url, $start + strlen( $base ) ) );
		if ( false !== strpos( $relative, '..' ) || ! is_file( OWP_PATH . $relative ) ) {
			return $url;
		}
		return substr( $url, 0, $start ) . $base . $relative;
	}
}
