<?php
/**
 * Class file for Node_Order
 *
 * @package wp-admin-bar-tools
 */

declare(strict_types=1);

namespace Alley\WP\Admin_Bar_Tools;

/**
 * Applies a saved order to the items currently in the bar.
 */
final class Node_Order {
	/**
	 * Saved IDs that still exist come first, in saved order.
	 *
	 * Items with no saved position follow in their default order, so a newly
	 * added item can't push a pinned one out of view.
	 *
	 * @param string[] $current IDs in the bar, in default order.
	 * @param string[] $saved   Saved IDs.
	 * @return string[]
	 */
	public static function apply( array $current, array $saved ): array {
		$known = array_values( array_intersect( $saved, $current ) );

		return [ ...$known, ...array_values( array_diff( $current, $known ) ) ];
	}
}
