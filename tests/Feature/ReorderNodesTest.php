<?php
/**
 * Tests for Reorder_Nodes.
 *
 * @package wp-admin-bar-tools
 */

namespace Alley\WP\Admin_Bar_Tools\Tests\Feature;

use Alley\WP\Admin_Bar_Tools\Features\Reorder_Nodes;
use Alley\WP\Admin_Bar_Tools\Preferences;
use Alley\WP\Admin_Bar_Tools\Tests\TestCase;
use WP_Admin_Bar;

/**
 * Reorder_Nodes tests.
 */
#[\PHPUnit\Framework\Attributes\CoversClass( \Alley\WP\Admin_Bar_Tools\Features\Reorder_Nodes::class )]
final class ReorderNodesTest extends TestCase {
	private int $user_id;

	protected function setUp(): void {
		parent::setUp();

		// WordPress only loads this on admin bar requests.
		require_once ABSPATH . WPINC . '/class-wp-admin-bar.php'; // phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.UsingCustomConstant

		$this->user_id = self::factory()->user->create();
		wp_set_current_user( $this->user_id );

		global $wp_admin_bar;

		$wp_admin_bar = new WP_Admin_Bar(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$wp_admin_bar->initialize();

		foreach ( [ 'a', 'b', 'c' ] as $id ) {
			$wp_admin_bar->add_node( [
				'id'    => $id,
				'title' => strtoupper( $id ),
			] );
		}

		// Core adds this group on `admin_bar_menu`, which these tests don't fire.
		$wp_admin_bar->add_group(
			[
				'id'   => 'top-secondary',
				'meta' => [ 'class' => 'ab-top-secondary' ],
			]
		);

		$wp_admin_bar->add_node( [
			'id'     => 'x',
			'title'  => 'X',
			'parent' => 'top-secondary',
		] );
		$wp_admin_bar->add_node( [
			'id'     => 'y',
			'title'  => 'Y',
			'parent' => 'top-secondary',
		] );
		$wp_admin_bar->add_node( [
			'id'     => 'a-child',
			'title'  => 'Child',
			'parent' => 'a',
		] );
	}

	/**
	 * Render the bar and return the order of its node IDs.
	 *
	 * @return string[]
	 */
	private function rendered_ids(): array {
		global $wp_admin_bar;

		ob_start();
		$wp_admin_bar->render();
		$html = (string) ob_get_clean();

		// Core's quote style for IDs varies by version.
		preg_match_all( '/id=["\']wp-admin-bar-([a-z-]+)["\']/', $html, $matches );

		return $matches[1];
	}

	public function test_does_nothing_without_saved_preferences(): void {
		( new Reorder_Nodes() )->apply();

		$ids = $this->rendered_ids();

		$this->assertLessThan( array_search( 'b', $ids, true ), array_search( 'a', $ids, true ) );
		$this->assertLessThan( array_search( 'c', $ids, true ), array_search( 'b', $ids, true ) );
	}

	public function test_applies_saved_order_per_group(): void {
		( new Preferences( $this->user_id ) )->save(
			[
				'order' => [
					'left'  => [ 'c', 'a', 'b' ],
					'right' => [ 'y', 'x' ],
				],
			]
		);

		( new Reorder_Nodes() )->apply();
		$ids = $this->rendered_ids();

		$this->assertLessThan( array_search( 'a', $ids, true ), array_search( 'c', $ids, true ) );
		$this->assertLessThan( array_search( 'b', $ids, true ), array_search( 'a', $ids, true ) );
		$this->assertLessThan( array_search( 'x', $ids, true ), array_search( 'y', $ids, true ) );
	}

	public function test_hiding_an_item_removes_it_and_its_children(): void {
		( new Preferences( $this->user_id ) )->save( [ 'hidden' => [ 'a' ] ] );

		( new Reorder_Nodes() )->apply();
		$ids = $this->rendered_ids();

		$this->assertNotContains( 'a', $ids );
		$this->assertNotContains( 'a-child', $ids );
		$this->assertContains( 'b', $ids );
	}

	public function test_new_items_land_after_saved_ones(): void {
		( new Preferences( $this->user_id ) )->save( [ 'order' => [ 'left' => [ 'c' ] ] ] );

		( new Reorder_Nodes() )->apply();
		$ids = $this->rendered_ids();

		$this->assertLessThan( array_search( 'a', $ids, true ), array_search( 'c', $ids, true ) );
		$this->assertLessThan( array_search( 'b', $ids, true ), array_search( 'a', $ids, true ) );
	}
}
