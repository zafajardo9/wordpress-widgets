<?php
namespace OmniFileManager;

defined( 'ABSPATH' ) || exit;

final class Listing {
    public static function folders( string $directory, bool $hidden ): array {
        $folders = [];
        foreach ( new \FilesystemIterator( $directory ) as $entry ) {
            $name = $entry->getFilename();
            if ( ! self::visible( $entry, $name, $hidden ) || ! $entry->isDir() ) {
                continue;
            }
            try {
                $folders[] = Paths::name( $name );
            } catch ( OperationError $exception ) {
                continue;
            }
        }
        natcasesort( $folders );
        return $folders;
    }

    public static function entries( string $directory, bool $hidden, string $sort, string $order ): array {
        if ( ! is_dir( $directory ) || ! is_readable( $directory ) ) {
            Paths::unavailable();
        }
        $entries = [];
        foreach ( new \FilesystemIterator( $directory ) as $entry ) {
            $name = $entry->getFilename();
            if ( ! self::visible( $entry, $name, $hidden ) ) {
                continue;
            }
            try {
                Paths::name( $name );
                $folder = $entry->isDir();
                if ( ! $folder && ! $entry->isFile() ) {
                    continue;
                }
                $entries[] = [
                    'name' => $name,
                    'folder' => $folder,
                    'size' => $folder ? 0 : $entry->getSize(),
                    'modified' => $entry->getMTime(),
                ];
            } catch ( \RuntimeException $exception ) {
                continue;
            }
        }

        usort( $entries, static function ( array $a, array $b ) use ( $sort, $order ): int {
            if ( $a['folder'] !== $b['folder'] ) {
                return $b['folder'] <=> $a['folder'];
            }
            $name = strnatcasecmp( $a['name'], $b['name'] ) ?: strcmp( $a['name'], $b['name'] );
            $comparison = 'name' === $sort ? $name : ( ( $a[ $sort ] <=> $b[ $sort ] ) ?: $name );
            return 'desc' === $order ? -$comparison : $comparison;
        } );
        return $entries;
    }

    private static function visible( \SplFileInfo $entry, string $name, bool $hidden ): bool {
        return Paths::LOCK !== $name && ( $hidden || '.' !== $name[0] ) && ! $entry->isLink();
    }
}
