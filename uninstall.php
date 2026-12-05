<?php
/**
 * Runs only when the plugin is deleted in wp-admin (not on deactivation):
 * removes the saved links and settings (unless "keep" is ticked in Settings). Deactivation already removed the role.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$homl_data = get_option( 'hom_links_data' );
if ( is_array( $homl_data ) && ! empty( $homl_data['options']['keep_data'] ) ) {
	return; // Settings › "Keep the links and settings if the plugin is deleted".
}

foreach ( array( 'hom_links_data', 'homl_flush', 'homl_setup', 'homl_img_sizes' ) as $opt ) {
	delete_option( $opt );
}
remove_role( 'hom_link_manager' );
$admin = get_role( 'administrator' );
if ( $admin ) {
	$admin->remove_cap( 'hom_manage_links' );
}
