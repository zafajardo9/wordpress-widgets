<?php
namespace Omni\ImageQuality;

defined( 'ABSPATH' ) || exit;

final class Settings {
	const OPTION = 'oiq_settings';

	/** Quality level => [ WebP, JPEG ]. */
	const LEVELS = [
		'balanced' => [ 80, 85 ],
		'high'     => [ 86, 90 ],
		'maximum'  => [ 92, 95 ],
	];

	const LIMITS = [ 2560, 3840 ];

	public static function all() {
		$saved = get_option( self::OPTION, [] );
		return self::sanitize( ( is_array( $saved ) ? $saved : [] ) + [
			'level'  => 'high',
			'limit'  => 2560,
			'webp'   => 1,
			'sharpen_layout' => 1,
			'library' => 0,
		] );
	}

	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : [];
		$level = $input['level'] ?? '';
		$limit = (int) ( $input['limit'] ?? 0 );
		return [
			'level'  => is_string( $level ) && isset( self::LEVELS[ $level ] ) ? $level : 'high',
			'limit'  => in_array( $limit, self::LIMITS, true ) ? $limit : 2560,
			'webp'   => empty( $input['webp'] ) ? 0 : 1,
			'sharpen_layout' => empty( $input['sharpen_layout'] ) ? 0 : 1,
			'library' => empty( $input['library'] ) ? 0 : 1,
		];
	}

	public static function webp_quality() {
		return self::LEVELS[ self::all()['level'] ][0];
	}

	public static function jpeg_quality() {
		return self::LEVELS[ self::all()['level'] ][1];
	}

	/** Identifies the settings an image was built with. */
	public static function signature() {
		$settings = self::all();
		return '1-' . $settings['level'] . '-' . $settings['limit'];
	}
}
