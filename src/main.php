<?php
/**
 * Instantiates the plugin.
 *
 * @package wp-admin-bar-tools
 */

declare(strict_types=1);

namespace Alley\WP\Admin_Bar_Tools;

use Alley\WP\Features\Group;

/**
 * Boot the plugin's features.
 */
function main(): void {
	$plugin = new Group(
		new Features\Overflow_Menu(),
		new Features\Profile_Section(),
		new Features\Record_Seen_Nodes(),
		new Features\Reorder_Nodes(),
	);

	$plugin->boot();
}
