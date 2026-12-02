<?php
/**
 * Tests for Seen_Nodes.
 *
 * @package wp-admin-bar-tools
 */

namespace Alley\WP\Admin_Bar_Tools\Tests\Feature;

use Alley\WP\Admin_Bar_Tools\Seen_Nodes;
use Alley\WP\Admin_Bar_Tools\Tests\TestCase;

/**
 * Seen_Nodes tests.
 */
#[\PHPUnit\Framework\Attributes\CoversClass( \Alley\WP\Admin_Bar_Tools\Seen_Nodes::class )]
final class SeenNodesTest extends TestCase {
	private int $user_id;

	protected function setUp(): void {
		parent::setUp();

		$this->user_id = self::factory()->user->create();
	}

	public function test_records_items(): void {
		$seen = new Seen_Nodes( $this->user_id );
		$seen->record( [
			'edit' => [
				'group' => 'left',
				'label' => 'Edit Page',
			],
		], 1000 );

		$this->assertSame(
			[
				'edit' => [
					'group' => 'left',
					'label' => 'Edit Page',
					'seen'  => 1000,
				],
			],
			$seen->all()
		);
	}

	public function test_ignores_malformed_stored_entries(): void {
		update_user_option(
			$this->user_id,
			Seen_Nodes::OPTION,
			[
				'good'         => [
					'group' => 'left',
					'label' => 'Good',
					'seen'  => 1000,
				],
				'not-an-array' => 'oops',
				'missing-seen' => [
					'group' => 'left',
					'label' => 'Missing',
				],
				'wrong-type'   => [
					'group' => 'left',
					'label' => 'Wrong',
					'seen'  => '1000',
				],
			]
		);

		$seen = new Seen_Nodes( $this->user_id );

		$this->assertSame( [ 'good' ], array_keys( $seen->all() ) );

		// Recording over malformed data must not fatal.
		$seen->record( [], 1000 );
		$this->assertSame( [ 'good' ], array_keys( $seen->all() ) );
	}

	public function test_forgets_items_not_seen_within_the_ttl(): void {
		$seen = new Seen_Nodes( $this->user_id );
		$seen->record( [
			'old' => [
				'group' => 'left',
				'label' => 'Old',
			],
		], 1000 );
		$seen->record( [
			'new' => [
				'group' => 'left',
				'label' => 'New',
			],
		], 1000 + Seen_Nodes::TTL + 1 );

		$this->assertSame( [ 'new' ], array_keys( $seen->all() ) );
	}

	public function test_keeps_recent_items_that_are_absent_this_render(): void {
		$seen = new Seen_Nodes( $this->user_id );
		$seen->record( [
			'edit' => [
				'group' => 'left',
				'label' => 'Edit',
			],
		], 1000 );
		$seen->record( [
			'new' => [
				'group' => 'left',
				'label' => 'New',
			],
		], 2000 );

		$this->assertEqualsCanonicalizing( [ 'edit', 'new' ], array_keys( $seen->all() ) );
	}

	public function test_does_not_rewrite_when_nothing_changed(): void {
		$seen    = new Seen_Nodes( $this->user_id );
		$current = [
			'edit' => [
				'group' => 'left',
				'label' => 'Edit',
			],
		];
		$seen->record( $current, 1000 );

		// Within the refresh window, so the stored timestamp is untouched.
		$seen->record( $current, 1500 );

		$this->assertSame( 1000, $seen->all()['edit']['seen'] );
	}

	public function test_does_not_rewrite_when_only_the_label_changed(): void {
		$seen = new Seen_Nodes( $this->user_id );
		$seen->record( [
			'updates' => [
				'group' => 'left',
				'label' => '3',
			],
		], 1000 );
		$seen->record( [
			'updates' => [
				'group' => 'left',
				'label' => '4',
			],
		], 1500 );

		$this->assertSame( '3', $seen->all()['updates']['label'] );
	}
}
