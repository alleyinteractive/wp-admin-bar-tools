<?php
/**
 * Removes the plugin's per-user options from every site on uninstall.
 *
 * @package wp-admin-bar-tools
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

$wp_admin_bar_tools_blog_ids = is_multisite()
	? get_sites(
		[
			'fields' => 'ids',
			'number' => 0,
		]
	)
	: [ get_current_blog_id() ];

foreach ( $wp_admin_bar_tools_blog_ids as $wp_admin_bar_tools_blog_id ) {
	$wp_admin_bar_tools_prefix = $wpdb->get_blog_prefix( (int) $wp_admin_bar_tools_blog_id );

	// User options are user meta keyed with the site's table prefix.
	foreach ( [ 'wp_admin_bar_tools', 'wp_admin_bar_tools_seen' ] as $wp_admin_bar_tools_key ) {
		delete_metadata( 'user', 0, $wp_admin_bar_tools_prefix . $wp_admin_bar_tools_key, '', true );
	}
}
