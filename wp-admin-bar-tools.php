<?php
/**
 * Plugin Name: WP Admin Bar Tools
 * Plugin URI: https://github.com/alleyinteractive/wp-admin-bar-tools
 * Description: Reorder and hide admin bar items per user, and fold overflowing items into a More menu.
 * Version: 0.0.0
 * Author: Alley Interactive
 * Author URI: https://github.com/alleyinteractive/wp-admin-bar-tools
 * Requires at least: 7.1
 * Requires PHP: 8.4
 * Tested up to: 7.1
 *
 * Text Domain: wp-admin-bar-tools
 * Domain Path: /languages/
 *
 * @package wp-admin-bar-tools
 */

namespace Alley\WP\Admin_Bar_Tools;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Root directory to this plugin.
 */
define( 'WP_ADMIN_BAR_TOOLS_DIR', __DIR__ );

// Check if Composer is installed (remove if Composer is not required for your plugin).
if ( ! file_exists( __DIR__ . '/vendor/wordpress-autoload.php' ) ) {
	// Will also check for the presence of an already loaded Composer autoloader
	// to see if the Composer dependencies have been installed in a parent
	// folder. This is useful for when the plugin is loaded as a Composer
	// dependency in a larger project.
	if ( ! class_exists( \Composer\InstalledVersions::class ) ) {
		\add_action(
			'admin_notices',
			function () {
				?>
				<div class="notice notice-error">
					<p><?php esc_html_e( 'Composer is not installed and wp-admin-bar-tools cannot load. Try using a `*-built` branch if the plugin is being loaded as a submodule.', 'wp-admin-bar-tools' ); ?></p>
				</div>
				<?php
			}
		);

		return;
	}
} else {
	// Load Composer dependencies.
	require_once __DIR__ . '/vendor/wordpress-autoload.php';
}

// Load the plugin's main files.
require_once __DIR__ . '/src/assets.php';
require_once __DIR__ . '/src/meta.php';
require_once __DIR__ . '/src/main.php';

register_post_meta_from_defs();
register_term_meta_from_defs();
main();
