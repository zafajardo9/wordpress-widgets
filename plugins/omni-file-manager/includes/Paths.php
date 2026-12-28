<?php
namespace OmniFileManager;

defined( 'ABSPATH' ) || exit;

final class OperationError extends \RuntimeException {}

final class Paths {
    public const WORKSPACE = 'omni-file-manager-files';
    public const LOCK = '.ofm-write.lock';

    public static function root(): string {
        $root = realpath( WP_CONTENT_DIR );
        if ( false === $root || ! is_dir( $root ) ) {
            self::unavailable();
        }
        return $root;
    }

    public static function contains( string $root, string $path ): bool {
        $prefix = rtrim( $root, DIRECTORY_SEPARATOR ) . DIRECTORY_SEPARATOR;
        if ( '\\' === DIRECTORY_SEPARATOR ) {
            return 0 === strcasecmp( $root, $path ) || 0 === strncasecmp( $path, $prefix, strlen( $prefix ) );
        }
        return $path === $root || 0 === strpos( $path, $prefix );
    }

    public static function name( string $name ): string {
        if ( '' === $name || strlen( $name ) > 255 || 1 !== preg_match( '//u', $name )
            || preg_match( '~[\x00-\x1f\x7f/\\\\:]~', $name ) || '.' === $name || '..' === $name ) {
            self::unavailable();
        }
        return $name;
    }

    public static function newName( string $name ): string {
        self::name( $name );
        if ( '.' === $name[0] ) {
            self::unavailable();
        }
        self::windowsName( $name );
        return $name;
    }

    private static function windowsName( string $name ): void {
        if ( rtrim( $name, '. ' ) !== $name
            || strpbrk( $name, '<>"|?*' ) !== false
            || preg_match( '/^(?:con|prn|aux|nul|com[0-9¹²³]|lpt[0-9¹²³])(?:\.|$)/iu', $name ) ) {
            self::unavailable();
        }
    }

    public static function resolve( string $relative ): string {
        $path = self::root();
        if ( '' !== $relative ) {
            foreach ( explode( '/', $relative ) as $part ) {
                self::name( $part );
                if ( '\\' === DIRECTORY_SEPARATOR ) {
                    self::windowsName( $part );
                }
                $path .= DIRECTORY_SEPARATOR . $part;
                clearstatcache( true, $path );
                if ( is_link( $path ) ) {
                    self::unavailable();
                }
            }
        }
        $resolved = realpath( $path );
        if ( false === $resolved || ! self::contains( self::root(), $resolved ) ) {
            self::unavailable();
        }
        return $resolved;
    }

    public static function child( string $parent, string $name ): string {
        return '' === $parent ? $name : $parent . '/' . $name;
    }

    public static function canServe( string $relative ): bool {
        if ( '' === $relative ) {
            return true;
        }
        foreach ( explode( '/', $relative ) as $segment ) {
            if ( ! self::downloadable( $segment ) ) {
                return false;
            }
        }
        return true;
    }

    public static function downloadable( string $path ): bool {
        $name = basename( $path );
        return '' !== $name && '.' !== $name[0]
            && ! preg_match( '/(?:^wp-config(?:\.|$)|\.(?:php\d*|phtml|phar|phps|cgi|pl|pht|inc)(?:\.|$))/i', $name );
    }

    public static function unavailable(): void {
        throw new OperationError( __( 'The requested item is unavailable or access is restricted.', 'omni-file-manager' ) );
    }
}
