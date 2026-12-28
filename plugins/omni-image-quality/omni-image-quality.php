<?php
/**
 * Plugin Name: Omni Image Quality
 * Description: Keeps uploaded images sharp and fast: better resizing, WebP delivery, correct image sizes and a one-click rebuild of your Media Library.
 * Version: 1.1.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Text Domain: omni-image-quality
 * License: GPL-2.0-or-later
 */

namespace Omni\ImageQuality;

defined( 'ABSPATH' ) || exit;

define( 'OIQ_VERSION', '1.1.0' );
define( 'OIQ_FILE', __FILE__ );

require_once __DIR__ . '/includes/Settings.php';
require_once __DIR__ . '/includes/Converter.php';
require_once __DIR__ . '/includes/Library.php';
require_once __DIR__ . '/includes/Frontend.php';

Converter::hooks();
Library::hooks();
Frontend::hooks();

if ( is_admin() ) {
	require_once __DIR__ . '/includes/Admin.php';
	Admin::hooks();
}

// Elementor stores image addresses in CSS files, so rebuild those when delivery changes.
register_activation_hook( __FILE__, [ Frontend::class, 'refresh_caches' ] );
register_deactivation_hook( __FILE__, [ Frontend::class, 'refresh_caches' ] );
