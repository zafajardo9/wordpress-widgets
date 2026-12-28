<?php
namespace Omni\Fonts;

defined( 'ABSPATH' ) || exit;

final class Fonts {
	private const SIGNATURES = [
		'woff2' => 'wOF2',
		'woff'  => 'wOFF',
		'ttf'   => "\x00\x01\x00\x00",
		'otf'   => 'OTTO',
	];

	public static function mime_types( $types ) {
		if ( current_user_can( 'manage_options' ) && current_user_can( 'upload_files' ) ) {
			$types = array_merge( $types, \WP_Font_Utils::get_allowed_font_mime_types() );
		}
		return $types;
	}

	private static function valid_file( $path, $ext ) {
		if ( ! isset( self::SIGNATURES[ $ext ] ) || ! is_file( $path ) || ! is_readable( $path ) ) {
			return false;
		}
		$header = file_get_contents( $path, false, null, 0, 12 );
		if ( ! $header || strlen( $header ) < 12 || substr( $header, 0, 4 ) !== self::SIGNATURES[ $ext ] ) {
			return false;
		}
		$size = filesize( $path );
		if ( 'woff' === $ext || 'woff2' === $ext ) {
			return $size >= 48 && unpack( 'N', substr( $header, 8, 4 ) )[1] === $size;
		}
		$tables = unpack( 'n', substr( $header, 4, 2 ) )[1];
		return $tables > 0 && $size >= 12 + 16 * $tables;
	}

	public static function validate_upload( $file ) {
		$ext = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
		if ( empty( $file['error'] ) && isset( self::SIGNATURES[ $ext ] ) && ! self::valid_file( $file['tmp_name'], $ext ) ) {
			$file['error'] = __( 'This file does not match its font format.', 'omni-fonts' );
		}
		return $file;
	}

	public static function can_register( $id ) {
		if ( ! $id || 'attachment' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return false;
		}
		$path = get_attached_file( $id );
		return $path && wp_get_attachment_url( $id ) && self::valid_file( $path, strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) );
	}

	public static function faces() {
		return get_option( 'omf_faces', [] );
	}

	public static function forget( $id ) {
		$faces = self::faces();
		if ( ! isset( $faces[ $id ] ) ) {
			return;
		}
		unset( $faces[ $id ] );
		update_option( 'omf_faces', $faces );
		$defaults = get_option( 'omf_defaults', [] );
		update_option( 'omf_defaults', array_intersect( $defaults, array_column( $faces, 'family' ) ) );
	}

	private static function families() {
		$families = [];
		foreach ( self::faces() as $id => $face ) {
			$url = wp_get_attachment_url( $id );
			if ( ! $url || 'trash' === get_post_status( $id ) ) {
				continue;
			}
			$families[ $face['family'] ][] = [
				'fontFamily'  => $face['family'],
				'fontStyle'   => $face['style'],
				'fontWeight'  => $face['weight'],
				'fontDisplay' => 'swap',
				'src'         => [ esc_url_raw( $url ) ],
			];
		}
		return $families;
	}

	public static function groups( $groups ) {
		if ( self::faces() ) {
			$groups['omni-fonts'] = __( 'Omni Fonts', 'omni-fonts' );
		}
		return $groups;
	}

	public static function elementor_fonts( $fonts ) {
		foreach ( self::families() as $name => $faces ) {
			$fonts[ $name ] = 'omni-fonts';
		}
		return $fonts;
	}

	public static function heading_family( $widget ) {
		if ( 'heading' !== $widget->get_name() ) {
			return;
		}
		$settings = $widget->get_settings();
		if ( 'custom' === ( $settings['typography_typography'] ?? '' ) && empty( $settings['__globals__']['typography_typography'] ) && ! empty( $settings['typography_font_family'] ) ) {
			$widget->add_render_attribute( '_wrapper', 'data-omf-family', $settings['typography_font_family'] );
		}
	}

	public static function preview_script() {
		if ( self::faces() ) {
			wp_enqueue_script( 'omf-preview', plugins_url( 'assets/preview.js', dirname( __DIR__ ) . '/omni-fonts.php' ), [ 'jquery' ], OMF_VERSION, true );
		}
	}

	// Elementor's panel and preview are separate documents. A font dropdown
	// entry alone does not load a custom family into either document.
	public static function enqueue_faces() {
		if ( wp_style_is( 'omf-font-faces', 'enqueued' ) ) {
			return;
		}
		$css = '';
		$rules = '';
		foreach ( self::families() as $name => $faces ) {
			// Only uploaded families explicitly selected on a Heading override theme typography.
			$rules .= sprintf(
				'.elementor-widget-heading[data-omf-family="%1$s"] .elementor-heading-title{font-family:"%1$s",sans-serif!important;}' .
				'.elementor-widget-heading[data-omf-family="%1$s"] .elementor-heading-title :where(a,span,strong,em,b,u,mark):not([class*="icon"],[class*="fa-"],[aria-hidden="true"]){font-family:inherit!important;}',
				$name
			);
			foreach ( $faces as $face ) {
				$url = esc_url_raw( $face['src'][0], [ 'http', 'https' ] );
				if ( ! $url ) {
					continue;
				}
				// Keep URL query strings and quote CSS strings independently of HTML.
				$css .= sprintf(
					'@font-face{font-family:"%s";font-style:%s;font-weight:%s;font-display:swap;src:url("%s");}',
					$name,
					$face['fontStyle'],
					$face['fontWeight'],
					addcslashes( $url, "\\\"" )
				);
			}
		}
		if ( $css ) {
			wp_register_style( 'omf-font-faces', false, [], OMF_VERSION );
			wp_enqueue_style( 'omf-font-faces' );
			wp_add_inline_style( 'omf-font-faces', $css . '@layer owp-container-typography{' . $rules . '}' );
		}
	}

	// WordPress emits @font-face in the page and the block editor from these presets.
	public static function theme_data( $theme ) {
		$families = self::families();
		if ( ! $families ) {
			return $theme;
		}
		$data = $theme->get_data();
		$presets = $data['settings']['typography']['fontFamilies']['theme'] ?? [];
		foreach ( $families as $name => $faces ) {
			$presets[] = [
				'name'       => $name,
				'slug'       => 'omf-' . sanitize_title( $name ) . '-' . substr( md5( $name ), 0, 8 ),
				'fontFamily' => '"' . $name . '"',
				'fontFace'   => $faces,
			];
		}
		$changes = [
			'version'  => \WP_Theme_JSON::LATEST_SCHEMA,
			'settings' => [ 'typography' => [ 'fontFamilies' => $presets ] ],
		];
		$defaults = get_option( 'omf_defaults', [] );
		if ( isset( $defaults['body'], $families[ $defaults['body'] ] ) ) {
			$changes['styles']['typography']['fontFamily'] = '"' . $defaults['body'] . '", sans-serif';
		}
		if ( isset( $defaults['headings'], $families[ $defaults['headings'] ] ) ) {
			$changes['styles']['elements']['heading']['typography']['fontFamily'] = '"' . $defaults['headings'] . '", sans-serif';
		}
		return $theme->update_with( $changes );
	}

	public static function defaults() {
		$defaults = get_option( 'omf_defaults', [] );
		if ( ! $defaults ) {
			return;
		}
		$families = self::families();
		// Classic themes may not output global typography rules.
		$prefix = is_admin() ? '.editor-styles-wrapper' : 'body:not(.wp-admin)';
		$css = '';
		foreach ( [ 'body' => $prefix, 'headings' => $prefix . ' :is(h1,h2,h3,h4,h5,h6)' ] as $key => $selector ) {
			$name = $defaults[ $key ] ?? '';
			if ( isset( $families[ $name ] ) ) {
				$css .= $selector . '{font-family:"' . $name . '",sans-serif;}';
			}
		}
		if ( $css ) {
			wp_register_style( 'omf-defaults', false, [], OMF_VERSION );
			wp_enqueue_style( 'omf-defaults' );
			wp_add_inline_style( 'omf-defaults', $css );
		}
	}
}
