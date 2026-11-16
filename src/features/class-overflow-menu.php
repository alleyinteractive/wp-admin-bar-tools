<?php
/**
 * Class file for Overflow_Menu
 *
 * @package wp-admin-bar-tools
 */

namespace Alley\WP\Admin_Bar_Tools\Features;

use Alley\WP\Admin_Bar_Tools\Preferences;
use Alley\WP\Types\Feature;

use function Alley\WP\Admin_Bar_Tools\enqueue_entry;

/**
 * Loads the script that folds items that don't fit into a "More" menu.
 */
final class Overflow_Menu implements Feature {
	/**
	 * Boot the feature.
	 */
	public function boot(): void {
		add_action( 'wp_enqueue_scripts', $this->enqueue( ... ) );
		add_action( 'admin_enqueue_scripts', $this->enqueue( ... ) );
	}

	/**
	 * Enqueue wherever the bar shows, unless it's turned off.
	 */
	public function enqueue(): void {
		if ( ! is_admin_bar_showing() ) {
			return;
		}

		$user_id = get_current_user_id();
		$enabled = ( new Preferences( $user_id ) )->overflow_enabled();

		/**
		 * Filters whether the overflow menu runs for a user.
		 *
		 * @param bool $enabled Whether it runs; defaults to the user's preference.
		 * @param int  $user_id Current user ID.
		 */
		if ( ! apply_filters( 'wp_admin_bar_tools_overflow_enabled', $enabled, $user_id ) ) {
			return;
		}

		enqueue_entry( 'overflow' );
	}
}
