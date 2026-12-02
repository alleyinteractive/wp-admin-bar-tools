<?php
/**
 * WP Admin Bar Tools Tests: Bootstrap
 *
 * @package wp-admin-bar-tools
 */

declare(strict_types=1);

/**
 * Visit {@see https://mantle.alley.com/testing/test-framework.html} to learn more.
 */
\Mantle\Testing\manager()
	// Rsync the plugin to plugins/wp-admin-bar-tools when testing.
	->maybe_rsync_plugin()
	// Load the main file of the plugin.
	->loaded( fn () => require_once __DIR__ . '/../wp-admin-bar-tools.php' )
	->install();
