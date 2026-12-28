<?php
namespace OmniFileManager;

defined( 'ABSPATH' ) || exit;

final class FileOperations {
    private const EXTENSIONS = [ 'txt', 'md', 'json', 'csv', 'yml', 'yaml' ];

    public static function allowed(): bool {
        return current_user_can( 'manage_options' )
            && wp_is_file_mod_allowed( 'omni_file_manager' )
            && ( ! defined( 'DISALLOW_FILE_EDIT' ) || ! DISALLOW_FILE_EDIT );
    }

    public static function inWorkspace( string $relative ): bool {
        return Paths::WORKSPACE === $relative || 0 === strpos( $relative, Paths::WORKSPACE . '/' );
    }

    public static function editable( string $path ): bool {
        return Paths::downloadable( $path )
            && in_array( strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ), self::EXTENSIONS, true );
    }

    public static function run( string $action, string $relative, string $name, string $content, string $revision ): string {
        if ( ! self::allowed() || ! self::inWorkspace( $relative ) ) {
            Paths::unavailable();
        }
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $candidate = Paths::root() . DIRECTORY_SEPARATOR . Paths::WORKSPACE;
        $context = is_dir( $candidate ) ? Paths::resolve( Paths::WORKSPACE ) : Paths::root();
        if ( 'direct' !== get_filesystem_method( [], $context ) || ! WP_Filesystem( false, $context ) ) {
            throw new OperationError( __( 'Writing files requires direct filesystem access on this host.', 'omni-file-manager' ) );
        }

        if ( ! is_dir( $candidate ) && ! @mkdir( $candidate, FS_CHMOD_DIR ) && ! is_dir( $candidate ) ) {
            Paths::unavailable();
        }
        $workspace = Paths::resolve( Paths::WORKSPACE );
        if ( $workspace !== $candidate ) {
            Paths::unavailable();
        }
        if ( 'initialize' === $action && Paths::WORKSPACE === $relative ) {
            return Paths::WORKSPACE;
        }
        $lockPath = $workspace . DIRECTORY_SEPARATOR . Paths::LOCK;
        if ( is_link( $lockPath ) || ( file_exists( $lockPath ) && ! is_file( $lockPath ) ) ) {
            Paths::unavailable();
        }
        $lock = @fopen( $lockPath, 'c' );
        if ( false === $lock ) {
            Paths::unavailable();
        }

        try {
            if ( ! flock( $lock, LOCK_EX ) ) {
                Paths::unavailable();
            }
            return self::apply( $workspace, $action, $relative, $name, $content, $revision );
        } finally {
            fclose( $lock );
        }
    }

    private static function apply( string $workspace, string $action, string $relative, string $name, string $content, string $revision ): string {
        $path = Paths::resolve( $relative );
        if ( ! Paths::contains( $workspace, $path ) ) {
            Paths::unavailable();
        }
        if ( 'edit' === $action ) {
            if ( ! self::editable( $path ) || ! is_file( $path ) || ! is_writable( $path ) ) {
                Paths::unavailable();
            }
            $previous = Preview::text( $path, Preview::LIMIT + 1 );
            if ( strlen( $previous ) > Preview::LIMIT || ! hash_equals( hash( 'sha256', $previous ), $revision ) ) {
                throw new OperationError( __( 'The file changed after you opened it. Reopen it and try again.', 'omni-file-manager' ) );
            }
            self::write( $path, $content, true );
            return self::parent( $relative );
        }
        if ( ! is_dir( $path ) ) {
            Paths::unavailable();
        }

        $parent = $relative;
        if ( 'rename' === $action ) {
            if ( Paths::WORKSPACE === $relative ) {
                Paths::unavailable();
            }
            $parent = self::parent( $relative );
        }
        $target = Paths::resolve( $parent ) . DIRECTORY_SEPARATOR . Paths::newName( $name );
        if ( file_exists( $target ) || is_link( $target ) ) {
            throw new OperationError( __( 'An item with that name already exists.', 'omni-file-manager' ) );
        }

        switch ( $action ) {
            case 'folder':
                if ( ! @mkdir( $target, FS_CHMOD_DIR ) ) {
                    Paths::unavailable();
                }
                break;
            case 'file':
                if ( ! self::editable( $target ) ) {
                    throw new OperationError( __( 'Use a supported text file extension.', 'omni-file-manager' ) );
                }
                self::write( $target, $content, false );
                break;
            case 'rename':
                if ( ! @rename( $path, $target ) ) {
                    Paths::unavailable();
                }
                break;
            default:
                Paths::unavailable();
        }
        return $parent;
    }

    private static function write( string $target, string $content, bool $replace ): void {
        if ( strlen( $content ) > Preview::LIMIT || ! self::validText( $content ) ) {
            throw new OperationError( __( 'Use UTF-8 text up to 128 KB.', 'omni-file-manager' ) );
        }
        $directory = dirname( $target );
        $temporary = @tempnam( $directory, '.ofm-' );
        if ( false === $temporary ) {
            Paths::unavailable();
        }
        try {
            $mode = $replace ? @fileperms( $target ) : FS_CHMOD_FILE;
            if ( realpath( dirname( $temporary ) ) !== $directory
                || @file_put_contents( $temporary, $content ) !== strlen( $content )
                || false === $mode || ! @chmod( $temporary, $mode & 0777 ) ) {
                Paths::unavailable();
            }
            // A hard link publishes a complete new file without overwriting another writer's file.
            $saved = $replace ? @rename( $temporary, $target ) : @link( $temporary, $target );
            if ( ! $saved ) {
                Paths::unavailable();
            }
        } finally {
            if ( is_file( $temporary ) ) {
                @unlink( $temporary );
            }
        }
    }

    public static function validText( string $content ): bool {
        return 1 === preg_match( '//u', $content ) && false === strpos( $content, "\0" );
    }

    public static function parent( string $path ): string {
        $position = strrpos( $path, '/' );
        return false === $position ? '' : substr( $path, 0, $position );
    }
}
