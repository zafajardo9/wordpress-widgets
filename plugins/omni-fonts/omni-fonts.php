<?php
/**
 * Plugin Name: Omni Fonts
 * Description: Use Media Library fonts in Elementor, the block editor and your site's typography.
 * Version: 1.0.2
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Text Domain: omni-fonts
 * License: GPL-2.0-or-later
 */

namespace Omni\Fonts;

defined( 'ABSPATH' ) || exit;

define( 'OMF_VERSION', '1.0.2' );
require_once __DIR__ . '/includes/Fonts.php';

add_filter( 'wp_theme_json_data_theme', [ Fonts::class, 'theme_data' ] );
add_filter( 'elementor/fonts/groups', [ Fonts::class, 'groups' ] );
add_filter( 'elementor/fonts/additional_fonts', [ Fonts::class, 'elementor_fonts' ] );
add_action( 'elementor/editor/after_enqueue_styles', [ Fonts::class, 'enqueue_faces' ] );
add_action( 'elementor/preview/enqueue_styles', [ Fonts::class, 'enqueue_faces' ] );
add_action( 'wp_enqueue_scripts', [ Fonts::class, 'enqueue_faces' ], 5 );
add_action( 'elementor/frontend/widget/before_render', [ Fonts::class, 'heading_family' ] );
add_action( 'elementor/preview/enqueue_scripts', [ Fonts::class, 'preview_script' ] );
add_action( 'enqueue_block_assets', [ Fonts::class, 'defaults' ] );
add_action( 'delete_attachment', [ Fonts::class, 'forget' ] );
add_filter( 'upload_mimes', [ Fonts::class, 'mime_types' ] );
add_filter( 'wp_handle_upload_prefilter', [ Fonts::class, 'validate_upload' ] );

if ( is_admin() ) {
	require_once __DIR__ . '/includes/Admin.php';
	add_action( 'admin_menu', [ Admin::class, 'menu' ] );
	add_action( 'admin_post_omf_save', [ Admin::class, 'save' ] );
}
