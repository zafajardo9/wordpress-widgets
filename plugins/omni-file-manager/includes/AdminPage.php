<?php
namespace OmniFileManager;

defined( 'ABSPATH' ) || exit;

final class AdminPage {
    private const SLUG = 'ofm';
    private const ACTIONS = [ 'download', 'image', 'export', 'initialize', 'folder', 'file', 'edit', 'rename' ];
    private const PAGE_SIZE = 25;
    private const TREE_LIMIT = 20;

    public static function register(): void {
        add_action( 'admin_menu', [ self::class, 'menu' ] );
        add_action( 'network_admin_menu', [ self::class, 'menu' ] );
        foreach ( self::ACTIONS as $action ) {
            add_action( 'admin_post_ofm_' . $action, static function () use ( $action ): void {
                self::handle( $action );
            } );
        }
    }

    private static function allowed(): bool {
        if ( is_multisite() && ! is_super_admin() ) {
            return false;
        }
        return current_user_can( apply_filters( 'ofm_capability', 'manage_options' ) );
    }

    public static function menu(): void {
        if ( ! self::allowed() ) {
            return;
        }
        $title = __( 'File Manager', 'omni-file-manager' );
        $capability = apply_filters( 'ofm_capability', 'manage_options' );
        $screen = is_network_admin()
            ? add_submenu_page( 'settings.php', $title, $title, $capability, self::SLUG, [ self::class, 'render' ] )
            : add_menu_page( $title, $title, $capability, self::SLUG, [ self::class, 'render' ], 'dashicons-portfolio', 11 );
        add_action( 'admin_enqueue_scripts', static function ( string $hook ) use ( $screen ): void {
            if ( $hook === $screen ) {
                wp_enqueue_style( 'omni-file-manager', plugins_url( 'assets/admin.css', dirname( __DIR__ ) . '/omni-file-manager.php' ), [], OFM_VERSION );
            }
        } );
    }

    private static function request( array $source, string $key, string $default = '' ): string {
        if ( ! isset( $source[ $key ] ) ) {
            return $default;
        }
        if ( ! is_string( $source[ $key ] ) ) {
            Paths::unavailable();
        }
        return wp_unslash( $source[ $key ] );
    }

    private static function url( string $path, array $query = [], ?bool $network = null ): string {
        $network = $network ?? is_network_admin();
        $base = $network ? network_admin_url( 'settings.php' ) : admin_url( 'admin.php' );
        return $base . '?' . http_build_query( [ 'page' => self::SLUG, 'path' => $path ] + $query, '', '&', PHP_QUERY_RFC3986 );
    }

    private static function actionUrl( string $action, string $path ): string {
        return admin_url( 'admin-post.php' ) . '?' . http_build_query( [
            'action' => 'ofm_' . $action,
            'path' => $path,
            '_wpnonce' => wp_create_nonce( 'ofm_' . $action . ':' . $path ),
        ], '', '&', PHP_QUERY_RFC3986 );
    }

    public static function handle( string $action ): void {
        if ( ! self::allowed() ) {
            self::denied();
        }

        $write = ! in_array( $action, [ 'download', 'image', 'export' ], true );
        $method = $write ? 'POST' : 'GET';
        if ( ( $_SERVER['REQUEST_METHOD'] ?? '' ) !== $method || ( $write && ! FileOperations::allowed() ) ) {
            self::denied();
        }

        try {
            $input = $write ? $_POST : $_GET;
            $path = self::request( $input, 'path' );
            $nonce = self::request( $input, '_wpnonce' );
            if ( ! wp_verify_nonce( $nonce, 'ofm_' . $action . ':' . $path ) ) {
                self::denied();
            }
            if ( $write ) {
                $destination = FileOperations::run(
                    $action,
                    $path,
                    self::request( $input, 'name' ),
                    self::request( $input, 'content' ),
                    self::request( $input, 'revision' )
                );
                wp_safe_redirect( self::url( $destination, [ 'saved' => '1' ], '1' === self::request( $input, 'network' ) ) );
                exit;
            }

            $resolved = Paths::resolve( $path );
            if ( 'export' === $action ) {
                if ( ! Paths::canServe( $path ) ) {
                    Paths::unavailable();
                }
                Export::send( $resolved );
            }
            if ( ! Paths::canServe( $path ) || ! Paths::downloadable( $resolved ) ) {
                Paths::unavailable();
            }
            $name = basename( $resolved );
            if ( 'image' === $action ) {
                Download::send( $resolved, $name, Preview::imageMime( $resolved ), true );
            }
            $type = wp_check_filetype( $name );
            Download::send( $resolved, $name, $type['type'] ?: 'application/octet-stream' );
        } catch ( OperationError $exception ) {
            wp_die( esc_html( $exception->getMessage() ), '', [ 'response' => 400, 'back_link' => true ] );
        } catch ( \RuntimeException $exception ) {
            wp_die( esc_html__( 'The requested item could not be accessed.', 'omni-file-manager' ), '', [ 'response' => 400, 'back_link' => true ] );
        }
    }

    private static function denied(): void {
        wp_die( esc_html__( 'You do not have permission to perform this action.', 'omni-file-manager' ), '', [ 'response' => 403 ] );
    }

    public static function render(): void {
        if ( ! self::allowed() ) {
            self::denied();
        }
        echo '<div class="wrap ofm"><header class="ofm-heading"><span class="ofm-brand">'
            . self::icon( 'portfolio' ) . '</span><h1>' . esc_html__( 'File Manager', 'omni-file-manager' ) . '</h1></header>';
        try {
            self::renderDirectory();
        } catch ( OperationError $exception ) {
            echo '<div class="notice notice-error"><p>' . esc_html( $exception->getMessage() ) . '</p></div>';
        } catch ( \RuntimeException $exception ) {
            echo '<div class="notice notice-error"><p>' . esc_html__( 'The requested item could not be accessed.', 'omni-file-manager' ) . '</p></div>';
        }
        echo '</div>';
    }

    private static function renderDirectory(): void {
        $path = self::request( $_GET, 'path' );
        $hidden = '1' === self::request( $_GET, 'hidden' );
        $sort = self::request( $_GET, 'orderby', 'name' );
        $sort = in_array( $sort, [ 'name', 'size', 'modified' ], true ) ? $sort : 'name';
        $order = 'desc' === self::request( $_GET, 'order' ) ? 'desc' : 'asc';
        $size = max( 1, min( 1000, (int) apply_filters( 'ofm_page_size', self::PAGE_SIZE ) ) );
        $settings = [ 'hidden' => (int) $hidden, 'orderby' => $sort, 'order' => $order ];
        $directory = Paths::resolve( $path );
        $entries = Listing::entries( $directory, $hidden, $sort, $order );
        $pages = max( 1, (int) ceil( count( $entries ) / $size ) );
        $page = max( 1, min( $pages, (int) self::request( $_GET, 'paged', '1' ) ) );
        $view = [ 'paged' => $page ] + $settings;

        if ( '1' === self::request( $_GET, 'saved' ) ) {
            echo '<div class="notice notice-success"><p>' . esc_html__( 'Changes saved.', 'omni-file-manager' ) . '</p></div>';
        }

        echo '<div class="ofm-layout">';
        self::directoryTree( $path, $entries, $settings );
        echo '<section class="ofm-browser" aria-label="' . esc_attr__( 'File browser', 'omni-file-manager' ) . '">';
        try {
            echo '<div class="ofm-location">';
            self::breadcrumbs( $path, $settings );
            echo '<h2>' . self::escape( '' === $path ? 'wp-content' : basename( $path ) ) . '</h2></div>';
            echo '<div class="ofm-toolbar">';
            $visibility = $hidden ? __( 'Hide hidden files', 'omni-file-manager' ) : __( 'Show hidden files', 'omni-file-manager' );
            self::link( self::url( $path, [ 'hidden' => (int) ! $hidden ] + $settings ), $visibility, 'ofm-btn', $hidden ? 'hidden' : 'visibility' );
            if ( Export::available() && Paths::canServe( $path ) ) {
                self::link( self::actionUrl( 'export', $path ), __( 'Download ZIP', 'omni-file-manager' ), 'ofm-btn ofm-btn-primary', 'download' );
            } elseif ( ! Export::available() ) {
                echo '<span class="ofm-muted">' . esc_html__( 'Folder export requires the PHP ZIP extension.', 'omni-file-manager' ) . '</span>';
            }
            echo '</div>';

            self::writeForms( $path );
            try {
                self::previewPanel( $path, $view );
            } catch ( OperationError $exception ) {
                echo '<div class="notice notice-error"><p>' . esc_html( $exception->getMessage() ) . '</p></div>';
            }

            $offset = ( $page - 1 ) * $size;
            self::table( $path, array_slice( $entries, $offset, $size ), $settings, $view );
            self::pagination( $path, $settings, $page, $pages, $offset, $size, count( $entries ) );
        } finally {
            echo '</section></div>';
        }
    }

    private static function directoryTree( string $path, array $entries, array $settings ): void {
        echo '<aside class="ofm-sidebar"><details open><summary>' . self::icon( 'networking' )
            . esc_html__( 'Folders', 'omni-file-manager' ) . '</summary>';
        echo '<nav aria-label="' . esc_attr__( 'Folder tree', 'omni-file-manager' ) . '">';
        echo '<ul class="ofm-tree"><li>';
        self::treeLink( '', 'wp-content', '' === $path, true, $settings );
        self::treeBranch( '', '' === $path ? [] : explode( '/', $path ), $entries, $settings );
        echo '</li></ul></nav></details></aside>';
    }

    private static function treeBranch( string $parent, array $branch, array $entries, array $settings ): void {
        $active = array_shift( $branch );
        if ( null === $active ) {
            $folders = [];
            foreach ( $entries as $entry ) {
                if ( $entry['folder'] ) {
                    $folders[] = $entry['name'];
                }
            }
            natcasesort( $folders );
        } else {
            try {
                $folders = Listing::folders( Paths::resolve( $parent ), (bool) $settings['hidden'] );
            } catch ( \RuntimeException $exception ) {
                $folders = [];
            }
        }
        $total = count( $folders );
        $folders = array_slice( $folders, 0, self::TREE_LIMIT );
        if ( null !== $active && ! in_array( $active, $folders, true ) ) {
            $folders[] = $active;
        }
        if ( ! $folders ) {
            return;
        }

        echo '<ul>';
        foreach ( $folders as $name ) {
            $child = Paths::child( $parent, $name );
            $expanded = $name === $active;
            echo '<li>';
            self::treeLink( $child, $name, $expanded && ! $branch, $expanded, $settings );
            if ( $expanded ) {
                self::treeBranch( $child, $branch, $entries, $settings );
            }
            echo '</li>';
        }
        if ( $total > self::TREE_LIMIT ) {
            echo '<li class="ofm-tree-more">';
            self::link( self::url( $parent, $settings ), __( 'View all in folder', 'omni-file-manager' ), '', 'ellipsis' );
            echo '</li>';
        }
        echo '</ul>';
    }

    private static function treeLink( string $path, string $name, bool $current, bool $expanded, array $settings ): void {
        echo '<a class="ofm-tree-link" href="' . esc_url( self::url( $path, $settings ) ) . '"'
            . ( $current ? ' aria-current="page"' : '' ) . '>'
            . self::icon( $expanded ? 'open-folder' : 'category' ) . '<span>' . self::escape( $name ) . '</span></a>';
    }

    private static function table( string $path, array $entries, array $settings, array $view ): void {
        $headings = [
            'name' => __( 'Name', 'omni-file-manager' ),
            'type' => __( 'Type', 'omni-file-manager' ),
            'size' => __( 'Size', 'omni-file-manager' ),
            'modified' => __( 'Modified', 'omni-file-manager' ),
            'actions' => __( 'Actions', 'omni-file-manager' ),
        ];
        echo '<details class="ofm-mobile-sort"><summary class="ofm-btn">' . self::icon( 'sort' )
            . esc_html__( 'Sort files', 'omni-file-manager' ) . '</summary><div>';
        foreach ( [ 'name', 'size', 'modified' ] as $key ) {
            $active = $key === $settings['orderby'];
            $order = $active && 'asc' === $settings['order'] ? 'desc' : 'asc';
            self::link( self::url( $path, [ 'orderby' => $key, 'order' => $order ] + $settings ), $headings[ $key ], 'ofm-btn',
                $active ? ( 'asc' === $settings['order'] ? 'arrow-up-alt2' : 'arrow-down-alt2' ) : '' );
        }
        echo '</div></details>';
        echo '<div class="ofm-table"><table class="widefat"><caption class="screen-reader-text">'
            . esc_html__( 'Files and folders', 'omni-file-manager' ) . '</caption><thead><tr>';
        foreach ( $headings as $key => $label ) {
            $active = $key === $settings['orderby'];
            $direction = 'asc' === $settings['order'] ? 'ascending' : 'descending';
            echo '<th scope="col"' . ( $active ? ' aria-sort="' . esc_attr( $direction ) . '"' : '' ) . '>';
            if ( in_array( $key, [ 'name', 'size', 'modified' ], true ) ) {
                $order = $active && 'asc' === $settings['order'] ? 'desc' : 'asc';
                self::link( self::url( $path, [ 'orderby' => $key, 'order' => $order ] + $settings ), $label, 'ofm-sort', $active ? ( 'asc' === $settings['order'] ? 'arrow-up-alt2' : 'arrow-down-alt2' ) : '' );
            } else {
                echo esc_html( $label );
            }
            echo '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ( $entries as $entry ) {
            self::row( $path, $entry, $settings, $view );
        }
        if ( ! $entries ) {
            echo '<tr><td colspan="5" class="ofm-empty">' . self::icon( 'open-folder' )
                . esc_html__( 'This folder is empty.', 'omni-file-manager' ) . '</td></tr>';
        }
        echo '</tbody></table></div>';
    }

    private static function row( string $path, array $entry, array $settings, array $view ): void {
        $name = $entry['name'];
        $relative = Paths::child( $path, $name );
        $type = $entry['folder'] ? __( 'Folder', 'omni-file-manager' ) : __( 'File', 'omni-file-manager' );
        $size = $entry['folder'] ? '—' : size_format( $entry['size'] );
        $modified = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $entry['modified'] );
        echo '<tr><td class="ofm-entry">';
        if ( $entry['folder'] ) {
            self::link( self::url( $relative, $settings ), $name, 'ofm-file-name ofm-folder-name', 'category' );
        } else {
            echo '<span class="ofm-file-name">' . self::icon( 'media-default' ) . self::escape( $name ) . '</span>';
        }
        echo '<span class="ofm-mobile-meta">' . esc_html( implode( ' · ', $entry['folder'] ? [ $type, $modified ] : [ $type, $size, $modified ] ) ) . '</span>'
            . '</td><td>' . esc_html( $type )
            . '</td><td>' . esc_html( $size )
            . '</td><td>' . esc_html( $modified )
            . '</td><td><div class="ofm-actions">';
        if ( $entry['folder'] && Export::available() && Paths::canServe( $relative ) ) {
            self::link( self::actionUrl( 'export', $relative ), __( 'Download ZIP', 'omni-file-manager' ), 'ofm-icon-btn', 'download' );
        } elseif ( ! $entry['folder'] && Paths::canServe( $relative ) ) {
            self::link( self::actionUrl( 'download', $relative ), __( 'Download', 'omni-file-manager' ), 'ofm-icon-btn', 'download' );
            if ( Preview::type( $name ) ) {
                self::link( self::url( $path, [ 'preview' => $name ] + $view ) . '#ofm-preview', __( 'Preview', 'omni-file-manager' ), 'ofm-icon-btn', 'visibility' );
            }
            if ( self::canWrite( $path ) && FileOperations::editable( $name ) && $entry['size'] <= Preview::LIMIT ) {
                self::link( self::url( $path, [ 'edit' => $name ] + $view ) . '#ofm-preview', __( 'Edit', 'omni-file-manager' ), 'ofm-icon-btn', 'edit' );
            }
        }
        echo '</div></td></tr>';
    }

    private static function canWrite( string $path ): bool {
        return FileOperations::allowed() && FileOperations::inWorkspace( $path );
    }

    private static function writeForms( string $path ): void {
        if ( '' === $path && FileOperations::allowed() && ! is_dir( Paths::root() . DIRECTORY_SEPARATOR . Paths::WORKSPACE ) ) {
            self::form( 'initialize', Paths::WORKSPACE, __( 'Set up writable folder', 'omni-file-manager' ) );
        }
        if ( ! self::canWrite( $path ) ) {
            return;
        }
        echo '<div class="ofm-forms">';
        self::formDisclosure( 'folder', $path, __( 'New folder', 'omni-file-manager' ), __( 'Create folder', 'omni-file-manager' ), 'category' );
        self::formDisclosure( 'file', $path, __( 'New file', 'omni-file-manager' ), __( 'Create file', 'omni-file-manager' ), 'media-default' );
        if ( Paths::WORKSPACE !== $path ) {
            self::formDisclosure( 'rename', $path, __( 'Rename folder', 'omni-file-manager' ), __( 'Rename folder', 'omni-file-manager' ), 'edit' );
        }
        echo '</div>';
    }

    private static function formDisclosure( string $action, string $path, string $title, string $label, string $icon ): void {
        echo '<details><summary class="ofm-btn">' . self::icon( $icon ) . esc_html( $title ) . '</summary>';
        self::form( $action, $path, $label );
        echo '</details>';
    }

    private static function previewPanel( string $path, array $view ): void {
        $edit = self::request( $_GET, 'edit' );
        $name = $edit ?: self::request( $_GET, 'preview' );
        if ( '' === $name ) {
            return;
        }
        $relative = Paths::child( $path, Paths::name( $name ) );
        $resolved = Paths::resolve( $relative );
        $type = Preview::type( $resolved );
        if ( ! $type || ! Paths::canServe( $relative ) || ! is_file( $resolved ) ) {
            Paths::unavailable();
        }

        echo '<section id="ofm-preview" aria-live="polite"><header><h3>' . self::escape( $name ) . '</h3>';
        self::link( self::url( $path, $view ), __( 'Close file panel', 'omni-file-manager' ), 'ofm-icon-btn', 'no-alt' );
        echo '</header>';
        try {
            if ( '' !== $edit ) {
                if ( ! self::canWrite( $path ) || ! FileOperations::editable( $resolved ) ) {
                    Paths::unavailable();
                }
                $content = Preview::text( $resolved, Preview::LIMIT + 1 );
                if ( strlen( $content ) > Preview::LIMIT || ! FileOperations::validText( $content ) ) {
                    Paths::unavailable();
                }
                self::form( 'edit', $relative, __( 'Save file', 'omni-file-manager' ), $content );
            } elseif ( 'image' === $type ) {
                echo '<img src="' . esc_url( self::actionUrl( 'image', $relative ) ) . '" alt="' . esc_attr( $name ) . '">';
            } else {
                $content = Preview::text( $resolved, Preview::LIMIT + 1 );
                $lines = explode( "\n", substr( $content, 0, Preview::LIMIT ), 501 );
                echo '<pre tabindex="0">' . self::escape( implode( "\n", array_slice( $lines, 0, 500 ) ) ) . '</pre>';
                if ( count( $lines ) > 500 || strlen( $content ) > Preview::LIMIT ) {
                    echo '<p>' . esc_html__( 'Preview truncated.', 'omni-file-manager' ) . '</p>';
                }
            }
        } finally {
            echo '</section>';
        }
    }

    private static function form( string $action, string $path, string $label, string $content = '' ): void {
        echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
        echo '<input type="hidden" name="action" value="ofm_' . esc_attr( $action ) . '">';
        echo '<input type="hidden" name="path" value="' . self::escape( $path ) . '">';
        echo '<input type="hidden" name="network" value="' . ( is_network_admin() ? '1' : '0' ) . '">';
        wp_nonce_field( 'ofm_' . $action . ':' . $path, '_wpnonce', false );
        if ( in_array( $action, [ 'folder', 'file', 'rename' ], true ) ) {
            echo '<label>' . esc_html( 'file' === $action ? __( 'File name', 'omni-file-manager' ) : __( 'Folder name', 'omni-file-manager' ) )
                . ' <input type="text" name="name" required></label>';
        }
        if ( 'file' === $action || 'edit' === $action ) {
            echo '<label class="ofm-content">' . esc_html__( 'File contents', 'omni-file-manager' )
                . '<textarea name="content" rows="' . ( 'edit' === $action ? '16' : '4' ) . '">'
                . "\n" . esc_textarea( $content ) . '</textarea></label>';
        }
        if ( 'file' === $action ) {
            echo '<p class="description">' . esc_html__( 'Supported formats: TXT, Markdown, JSON, CSV, and YAML.', 'omni-file-manager' ) . '</p>';
        }
        if ( 'edit' === $action ) {
            echo '<input type="hidden" name="revision" value="' . esc_attr( hash( 'sha256', $content ) ) . '">';
        }
        $icons = [ 'folder' => 'category', 'rename' => 'edit', 'edit' => 'saved', 'file' => 'plus-alt2', 'initialize' => 'category' ];
        echo '<button type="submit" class="ofm-btn ofm-btn-primary">' . self::icon( $icons[ $action ] ) . esc_html( $label ) . '</button>';
        echo '</form>';
    }

    private static function breadcrumbs( string $path, array $settings ): void {
        echo '<nav class="ofm-breadcrumbs" aria-label="' . esc_attr__( 'Folder breadcrumbs', 'omni-file-manager' ) . '">';
        self::link( self::url( '', $settings ), 'wp-content', '', 'admin-home' );
        $prefix = '';
        foreach ( '' === $path ? [] : explode( '/', $path ) as $name ) {
            $prefix = Paths::child( $prefix, $name );
            echo self::icon( 'arrow-right-alt2' );
            if ( $prefix === $path ) {
                echo '<span aria-current="page">' . self::escape( $name ) . '</span>';
            } else {
                self::link( self::url( $prefix, $settings ), $name );
            }
        }
        echo '</nav>';
    }

    private static function pagination( string $path, array $settings, int $page, int $pages, int $offset, int $size, int $total ): void {
        echo '<footer class="ofm-pagination">';
        if ( $total ) {
            /* translators: 1: first item, 2: last item, 3: total items. */
            echo '<span>' . esc_html( sprintf( __( '%1$s–%2$s of %3$s items', 'omni-file-manager' ),
                number_format_i18n( $offset + 1 ), number_format_i18n( min( $offset + $size, $total ) ), number_format_i18n( $total ) ) ) . '</span>';
        } else {
            echo '<span>' . esc_html__( '0 items', 'omni-file-manager' ) . '</span>';
        }

        if ( $pages > 1 ) {
            echo '<nav aria-label="' . esc_attr__( 'File list pages', 'omni-file-manager' ) . '">';
            /* translators: 1: current page, 2: total pages. */
            echo '<span class="screen-reader-text">' . esc_html( sprintf( __( 'Page %1$d of %2$d', 'omni-file-manager' ), $page, $pages ) ) . '</span>';
            if ( $page > 1 ) {
                self::link( self::url( $path, [ 'paged' => $page - 1 ] + $settings ), __( 'Previous page', 'omni-file-manager' ), 'ofm-icon-btn', 'arrow-left-alt2' );
            }

            $visible = array_unique( array_merge( [ 1 ], range( max( 1, $page - 1 ), min( $pages, $page + 1 ) ), [ $pages ] ) );
            $previous = 0;
            foreach ( $visible as $number ) {
                if ( $number - $previous > 1 ) {
                    echo '<span aria-hidden="true">…</span>';
                }
                $label = number_format_i18n( $number );
                if ( $number === $page ) {
                    echo '<span class="ofm-page-current" aria-current="page">' . esc_html( $label ) . '</span>';
                } else {
                    self::link( self::url( $path, [ 'paged' => $number ] + $settings ), $label, 'ofm-page-link' );
                }
                $previous = $number;
            }

            if ( $page < $pages ) {
                self::link( self::url( $path, [ 'paged' => $page + 1 ] + $settings ), __( 'Next page', 'omni-file-manager' ), 'ofm-icon-btn', 'arrow-right-alt2' );
            }
            echo '</nav>';
        }
        echo '</footer>';
    }

    private static function icon( string $name ): string {
        return '<span class="dashicons dashicons-' . esc_attr( $name ) . '" aria-hidden="true"></span>';
    }

    private static function escape( string $value ): string {
        return htmlspecialchars( $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
    }

    private static function link( string $url, string $label, string $class = '', string $icon = '' ): void {
        $iconOnly = 'ofm-icon-btn' === $class;
        echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"'
            . ( $iconOnly ? ' title="' . self::escape( $label ) . '"' : '' ) . '>'
            . ( $icon ? self::icon( $icon ) : '' )
            . ( $iconOnly ? '<span class="screen-reader-text">' . self::escape( $label ) . '</span>' : self::escape( $label ) ) . '</a>';
    }
}
