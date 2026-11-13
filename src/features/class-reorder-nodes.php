<?php
/**
 * Class file for Reorder_Nodes
 *
 * @package wp-admin-bar-tools
 */

namespace Alley\WP\Admin_Bar_Tools\Features;

use Alley\WP\Admin_Bar_Tools\Node_Order;
use Alley\WP\Admin_Bar_Tools\Preferences;
use Alley\WP\Admin_Bar_Tools\Top_Level_Nodes;
use Alley\WP\Types\Feature;
use WP_Admin_Bar;

/**
 * Applies the user's saved order and hidden items to the bar.
 */
final class Reorder_Nodes implements Feature {
	/**
	 * Boot the feature.
	 */
	public function boot(): void {
		add_action( 'wp_before_admin_bar_render', $this->apply( ... ), Record_Seen_Nodes::PRIORITY + 1 );
	}

	/**
	 * Hide and reorder the current user's top-level items.
	 */
	public function apply(): void {
		global $wp_admin_bar;

		$user_id = get_current_user_id();

		if ( ! $wp_admin_bar instanceof WP_Admin_Bar || 0 === $user_id ) {
			return;
		}

		$prefs = new Preferences( $user_id );
		$nodes = Top_Level_Nodes::collect( $wp_admin_bar );

		// Removing a node orphans its children, which the bar then skips.
		foreach ( $prefs->hidden() as $id ) {
			if ( isset( $nodes[ $id ] ) ) {
				$wp_admin_bar->remove_node( $id );
				unset( $nodes[ $id ] );
			}
		}

		foreach ( [ 'left', 'right' ] as $group ) {
			$current = array_keys( array_filter( $nodes, fn ( array $entry ): bool => $group === $entry['group'] ) );
			$sorted  = Node_Order::apply( $current, $prefs->order( $group ) );

			if ( $sorted === $current ) {
				continue;
			}

			// The bar renders in insertion order, so re-add each node in the new order.
			foreach ( $sorted as $id ) {
				$node = $wp_admin_bar->get_node( (string) $id );

				if ( $node ) {
					$wp_admin_bar->remove_node( (string) $id );
					$wp_admin_bar->add_node( get_object_vars( $node ) ); // @phpstan-ignore argument.type (Node round-trips unchanged.)
				}
			}
		}
	}
}
