<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Only files with this plugin's own suffix are removed.
$oiq_uploads = wp_get_upload_dir();
if ( is_dir( $oiq_uploads['basedir'] ) ) {
	$oiq_files = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator( $oiq_uploads['basedir'], FilesystemIterator::SKIP_DOTS ),
		RecursiveIteratorIterator::LEAVES_ONLY,
		RecursiveIteratorIterator::CATCH_GET_CHILD
	);
	foreach ( $oiq_files as $oiq_file ) {
		if ( $oiq_file->isFile() && preg_match( '/\.oiq\.webp(?:\.tmp)?$/', $oiq_file->getFilename() ) ) {
			unlink( $oiq_file->getPathname() );
		}
	}
}

wp_unschedule_hook( 'oiq_convert_upload' );
wp_unschedule_hook( 'oiq_prepare_hero' );
delete_option( 'oiq_settings' );
foreach ( array( '_oiq_hero_auto_compression', '_oiq_signature', '_oiq_stats', '_oiq_backup', '_oiq_source_id', '_oiq_source_fingerprint' ) as $oiq_key ) {
	delete_post_meta_by_key( $oiq_key );
}
