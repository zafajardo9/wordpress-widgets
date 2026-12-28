<?php
/**
 * Plugin Name: Omni File Manager
 * Description: Browse, export, and manage approved files from the WordPress dashboard.
 * Version: 0.1.2
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Text Domain: omni-file-manager
 */

defined( 'ABSPATH' ) || exit;
define( 'OFM_VERSION', '0.1.2' );

foreach ( [ 'Paths', 'Listing', 'Preview', 'Download', 'Export', 'FileOperations', 'AdminPage' ] as $class ) {
    require_once __DIR__ . '/includes/' . $class . '.php';
}

OmniFileManager\AdminPage::register();
