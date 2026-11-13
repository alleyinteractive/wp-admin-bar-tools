<?php
/**
 * Class file for Record_Seen_Nodes
 *
 * @package wp-admin-bar-tools
 */

namespace Alley\WP\Admin_Bar_Tools\Features;

use Alley\WP\Admin_Bar_Tools\Seen_Nodes;
use Alley\WP\Admin_Bar_Tools\Top_Level_Nodes;
use Alley\WP\Types\Feature;
use WP_Admin_Bar;

/**
 * Records which items each bar shows, for the profile screen's list.
 */
final class Record_Seen_Nodes implements Feature {
	/**
	 * Runs after other plugins have removed items, but before this plugin hides
	 * any, so hidden items stay in the list and can be un-hidden. Items added
	 * after this priority are neither recorded, reordered nor hideable.
	 */
	public const int PRIORITY = 10000;

	/**
	 * Boot the feature.
	 */
	public function boot(): void {
		add_action( 'wp_before_admin_bar_render', $this->record( ... ), self::PRIORITY );
	}

	/**
	 * Record the current bar's top-level items.
	 */
	public function record(): void {
		global $wp_admin_bar;

		$user_id = get_current_user_id();

		if ( ! $wp_admin_bar instanceof WP_Admin_Bar || 0 === $user_id ) {
			return;
		}

		( new Seen_Nodes( $user_id ) )->record( Top_Level_Nodes::collect( $wp_admin_bar ) );
	}
}
