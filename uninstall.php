<?php
/**
 * Runs only when the plugin is deleted in wp-admin (not on deactivation):
 * removes every page's links and the settings (unless "keep" is ticked in Settings). Deactivation already removed the role.
 */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$homl_data = get_option( 'hom_links_data' );
if ( is_array( $homl_data ) && ! empty( $homl_data['options']['keep_data'] ) ) {
	return; // Settings › "Keep the links and settings if the plugin is deleted".
}

$homl_pages = get_option( 'homl_pages' );
if ( is_array( $homl_pages ) ) {
	foreach ( $homl_pages as $homl_page ) {
		if ( is_array( $homl_page ) && ! empty( $homl_page['opt'] ) && 0 === strpos( $homl_page['opt'], 'hom_links_data' ) ) {
			delete_option( $homl_page['opt'] );
		}
	}
}
foreach ( array( 'hom_links_data', 'homl_pages', 'homl_db', 'homl_bangkok_seed', 'homl_flush', 'homl_setup', 'homl_img_sizes' ) as $opt ) {
	delete_option( $opt );
}
delete_metadata( 'user', 0, 'homl_pages', '', true );
foreach ( get_users( array( 'fields' => 'all' ) ) as $homl_user ) {
	if ( ! empty( $homl_user->caps['hom_manage_link_pages'] ) ) {
		$homl_user->remove_cap( 'hom_manage_link_pages' );
	}
}
remove_role( 'hom_link_manager' );
$admin = get_role( 'administrator' );
if ( $admin ) {
	$admin->remove_cap( 'hom_manage_links' );
	$admin->remove_cap( 'hom_manage_link_pages' );
}
