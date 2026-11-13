<?php
/**
 * Tests for Node_Order.
 *
 * @package wp-admin-bar-tools
 */

declare(strict_types=1);

namespace Alley\WP\Admin_Bar_Tools\Tests\Unit;

use Alley\WP\Admin_Bar_Tools\Node_Order;
use PHPUnit\Framework\TestCase;

/**
 * Node_Order tests.
 */
#[\PHPUnit\Framework\Attributes\CoversClass( \Alley\WP\Admin_Bar_Tools\Node_Order::class )]
final class NodeOrderTest extends TestCase {
	public function test_saved_order_wins(): void {
		$this->assertSame( [ 'c', 'a', 'b' ], Node_Order::apply( [ 'a', 'b', 'c' ], [ 'c', 'a', 'b' ] ) );
	}

	public function test_unknown_items_follow_in_default_order(): void {
		$this->assertSame( [ 'b', 'a', 'c', 'd' ], Node_Order::apply( [ 'a', 'b', 'c', 'd' ], [ 'b', 'a' ] ) );
	}

	public function test_stale_saved_ids_are_ignored(): void {
		$this->assertSame( [ 'b', 'a' ], Node_Order::apply( [ 'a', 'b' ], [ 'gone', 'b', 'a' ] ) );
	}

	public function test_no_saved_order_keeps_default(): void {
		$this->assertSame( [ 'a', 'b' ], Node_Order::apply( [ 'a', 'b' ], [] ) );
	}
}
