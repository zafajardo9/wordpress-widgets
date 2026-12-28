<?php
namespace OmniFileManager;

defined( 'ABSPATH' ) || exit;

final class Export {
    private const MAX_ENTRIES = 5000;
    private const MAX_BYTES = 268435456;

    public static function available(): bool {
        return class_exists( '\ZipArchive' );
    }

    public static function send( string $directory ): void {
        if ( ! self::available() || ! is_dir( $directory ) ) {
            Paths::unavailable();
        }
        $tempRoot = realpath( sys_get_temp_dir() );
        $documentRoot = empty( $_SERVER['DOCUMENT_ROOT'] ) ? false : realpath( $_SERVER['DOCUMENT_ROOT'] );
        $wpRoot = realpath( ABSPATH );
        if ( ! $tempRoot || ! $wpRoot || Paths::contains( $wpRoot, $tempRoot )
            || Paths::contains( Paths::root(), $tempRoot )
            || ( $documentRoot && Paths::contains( $documentRoot, $tempRoot ) ) ) {
            Paths::unavailable();
        }

        $temporary = @tempnam( $tempRoot, 'ofm-' );
        if ( false === $temporary ) {
            Paths::unavailable();
        }
        register_shutdown_function( static function () use ( $temporary ): void {
            if ( is_file( $temporary ) ) {
                @unlink( $temporary );
            }
        } );
        if ( realpath( dirname( $temporary ) ) !== $tempRoot || ! @chmod( $temporary, 0600 ) ) {
            Paths::unavailable();
        }

        $archive = new \ZipArchive();
        if ( true !== @$archive->open( $temporary, \ZipArchive::OVERWRITE ) ) {
            Paths::unavailable();
        }

        try {
            $folder = basename( $directory );
            Paths::name( $folder );
            if ( ! $archive->addEmptyDir( $folder ) ) {
                Paths::unavailable();
            }
            self::addEntries( $archive, $directory, $folder );
            if ( ! @$archive->close() ) {
                Paths::unavailable();
            }
            Download::send( $temporary, $folder . '.zip', 'application/zip', false, true );
        } catch ( \RuntimeException $exception ) {
            unset( $archive );
            @unlink( $temporary );
            throw $exception;
        }
    }

    private static function addEntries( \ZipArchive $archive, string $directory, string $folder ): void {
        $pending = [ [ $directory, $folder ] ];
        $visited = 0;
        $total = 0;
        $omitted = 0;

        while ( $pending ) {
            [ $path, $prefix ] = array_pop( $pending );
            foreach ( new \FilesystemIterator( $path ) as $entry ) {
                if ( ++$visited > self::MAX_ENTRIES ) {
                    self::tooLarge();
                }
                $name = $entry->getFilename();
                if ( $entry->isLink() || ! Paths::downloadable( $name ) || ! $entry->isReadable()
                    || ! self::validEntryName( $name ) ) {
                    ++$omitted;
                    continue;
                }
                $source = $entry->getRealPath();
                if ( false === $source || ! Paths::contains( $directory, $source ) ) {
                    ++$omitted;
                    continue;
                }
                $target = $prefix . '/' . $name;
                if ( $entry->isDir() ) {
                    if ( ! $archive->addEmptyDir( $target ) ) {
                        Paths::unavailable();
                    }
                    $pending[] = [ $source, $target ];
                } elseif ( $entry->isFile() ) {
                    $total += $entry->getSize();
                    if ( $total > self::MAX_BYTES ) {
                        self::tooLarge();
                    }
                    if ( ! $archive->addFile( $source, $target ) ) {
                        Paths::unavailable();
                    }
                } else {
                    ++$omitted;
                }
            }
        }
        if ( ! $archive->setArchiveComment( sprintf( 'Omni File Manager: %d entries omitted by export policy.', $omitted ) ) ) {
            Paths::unavailable();
        }
    }

    private static function validEntryName( string $name ): bool {
        try {
            Paths::newName( $name );
            return true;
        } catch ( \RuntimeException $exception ) {
            return false;
        }
    }

    private static function tooLarge(): void {
        throw new OperationError( __( 'This folder exceeds the export limit. Download a smaller subfolder.', 'omni-file-manager' ) );
    }
}
