<?php
namespace OmniFileManager;

defined( 'ABSPATH' ) || exit;

final class Preview {
    public const LIMIT = 131072;
    public const TEXT = [ 'txt', 'md', 'json', 'css', 'js', 'log', 'csv', 'xml', 'html', 'yml', 'yaml', 'ini' ];
    public const IMAGES = [ 'jpg', 'jpeg', 'png', 'gif', 'webp' ];

    public static function type( string $path ): string {
        if ( ! Paths::downloadable( $path ) ) {
            return '';
        }
        $ext = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
        if ( in_array( $ext, self::TEXT, true ) ) {
            return 'text';
        }
        return in_array( $ext, self::IMAGES, true ) ? 'image' : '';
    }

    public static function text( string $path, int $limit = self::LIMIT ): string {
        if ( ! is_file( $path ) || ! is_readable( $path ) ) {
            Paths::unavailable();
        }
        $content = @file_get_contents( $path, false, null, 0, $limit );
        if ( false === $content ) {
            Paths::unavailable();
        }
        return $content;
    }

    public static function imageMime( string $path ): string {
        if ( 'image' !== self::type( $path ) || ! is_file( $path ) ) {
            Paths::unavailable();
        }
        $info = @getimagesize( $path );
        $mime = $info['mime'] ?? '';
        if ( ! in_array( $mime, [ 'image/jpeg', 'image/png', 'image/gif', 'image/webp' ], true ) ) {
            Paths::unavailable();
        }
        return $mime;
    }
}
