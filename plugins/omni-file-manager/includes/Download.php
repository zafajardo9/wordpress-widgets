<?php
namespace OmniFileManager;

defined( 'ABSPATH' ) || exit;

final class Download {
    public static function send( string $path, string $name, string $type, bool $inline = false, bool $temporary = false ): void {
        if ( ! is_file( $path ) || ! is_readable( $path ) ) {
            Paths::unavailable();
        }
        $stream = @fopen( $path, 'rb' );
        if ( false === $stream ) {
            Paths::unavailable();
        }
        $stat = fstat( $stream );
        if ( false === $stat || headers_sent() ) {
            fclose( $stream );
            Paths::unavailable();
        }

        while ( ob_get_level() && @ob_end_clean() ) {
            // Discard admin output before sending binary data.
        }
        @ini_set( 'zlib.output_compression', '0' );
        $fallback = preg_replace( '/[^a-zA-Z0-9._-]/', '_', $name );
        header( 'Content-Type: ' . $type );
        header( 'Content-Disposition: ' . ( $inline ? 'inline' : 'attachment' ) . '; filename="' . $fallback
            . '"; filename*=UTF-8\'\'' . rawurlencode( $name ) );
        header( 'Content-Length: ' . $stat['size'] );
        header( 'X-Content-Type-Options: nosniff' );
        header( 'Cache-Control: private, no-store' );

        if ( $temporary ) {
            ignore_user_abort( true );
        }
        try {
            while ( ! feof( $stream ) && ! connection_aborted() ) {
                $chunk = @fread( $stream, 8192 );
                if ( false === $chunk || '' === $chunk ) {
                    break;
                }
                echo $chunk;
            }
        } finally {
            fclose( $stream );
            if ( $temporary ) {
                @unlink( $path );
            }
        }
        exit;
    }
}
