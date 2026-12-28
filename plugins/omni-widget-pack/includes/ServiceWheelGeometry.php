<?php
namespace Omni\WidgetPack;

defined( 'ABSPATH' ) || exit;

/**
 * Shared boundaries keep adjacent pieces joined when the number of services changes.
 * Coordinates are normalized to the 619 × 624 canvas of the original wheel.
 */
final class ServiceWheelGeometry {
	private const WIDTH = 619;
	private const HEIGHT = 624;
	private const OUTER = 290;
	private const INNER = 142;

	public static function piece_position( $index, $count ) {
		$angle = -M_PI / 2 + $index * 2 * M_PI / $count;
		$label_radius = 222;
		$lift = 1 === $count ? 0 : 2.4;
		return array(
			round( 50 + 100 * cos( $angle ) * $label_radius / self::WIDTH, 3 ),
			round( 50 + 100 * sin( $angle ) * $label_radius / self::HEIGHT, 3 ),
			round( $lift * cos( $angle ), 3 ),
			round( $lift * sin( $angle ), 3 ),
		);
	}

	private static function point( $angle, $radius, $offset = 0 ) {
		$x = .5 + ( cos( $angle ) * $radius - sin( $angle ) * $offset ) / self::WIDTH;
		$y = .5 + ( sin( $angle ) * $radius + cos( $angle ) * $offset ) / self::HEIGHT;
		return sprintf( '%.5F %.5F', $x, $y );
	}

	private static function arc( $radius, $angle, $clockwise ) {
		return sprintf( ' A %.5F %.5F 0 0 %d %s', $radius / self::WIDTH, $radius / self::HEIGHT, $clockwise ? 1 : 0, self::point( $angle, $radius ) );
	}

	private static function edge( $angle, $size, $reverse = false ) {
		$center = 219;
		$points = array(
			self::point( $angle, self::INNER ),
			self::point( $angle, $center - .55 * $size ),
			self::point( $angle, $center - .20 * $size ),
			self::point( $angle, $center - .95 * $size, .24 * $size ),
			self::point( $angle, $center - .88 * $size, .62 * $size ),
			self::point( $angle, $center - .76 * $size, 1.16 * $size ),
			self::point( $angle, $center + .76 * $size, 1.16 * $size ),
			self::point( $angle, $center + .88 * $size, .62 * $size ),
			self::point( $angle, $center + .95 * $size, .24 * $size ),
			self::point( $angle, $center + .20 * $size ),
			self::point( $angle, $center + .55 * $size ),
			self::point( $angle, self::OUTER ),
		);
		if ( $reverse ) {
			$points = array_reverse( $points );
		}
		return ' L ' . $points[1] . ' C ' . implode( ' ', array_slice( $points, 2, 9 ) ) . ' L ' . $points[11];
	}

	public static function piece( $index, $count ) {
		if ( 1 === $count ) {
			return 'M ' . self::point( 0, self::OUTER ) . self::arc( self::OUTER, M_PI, true ) . self::arc( self::OUTER, 0, true )
				. ' Z M ' . self::point( 0, self::INNER ) . self::arc( self::INNER, M_PI, false ) . self::arc( self::INNER, 0, false ) . ' Z';
		}
		$step = 2 * M_PI / $count;
		$start = -M_PI / 2 + ( $index - .5 ) * $step;
		$end = $start + $step;
		$tab = min( 24, 39 * $step );
		return 'M ' . self::point( $start, self::INNER ) . self::edge( $start, $tab ) . self::arc( self::OUTER, $end, true )
			. self::edge( $end, $tab, true ) . self::arc( self::INNER, $start, false ) . ' Z';
	}
}
