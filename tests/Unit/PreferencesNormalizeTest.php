<?php
/**
 * Tests for Preferences::normalize().
 *
 * @package wp-admin-bar-tools
 */

declare(strict_types=1);

namespace Alley\WP\Admin_Bar_Tools\Tests\Unit;

use Alley\WP\Admin_Bar_Tools\Preferences;
use PHPUnit\Framework\TestCase;

/**
 * Preferences normalization tests.
 */
#[\PHPUnit\Framework\Attributes\CoversMethod( \Alley\WP\Admin_Bar_Tools\Preferences::class, 'normalize' )]
final class PreferencesNormalizeTest extends TestCase {
	public function test_defaults(): void {
		$this->assertSame(
			[
				'order'    => [
					'left'  => [],
					'right' => [],
				],
				'hidden'   => [],
				'overflow' => true,
			],
			Preferences::normalize( [] )
		);
	}

	public function test_locked_items_cannot_be_hidden(): void {
		$prefs = Preferences::normalize( [ 'hidden' => [ 'my-account', 'comments' ] ] );

		$this->assertSame( [ 'comments' ], $prefs['hidden'] );
	}

	public function test_drops_non_strings_and_duplicates(): void {
		$prefs = Preferences::normalize( [ 'order' => [ 'left' => [ 'a', 'a', 5, [ 'x' ], 'b' ] ] ] );

		$this->assertSame( [ 'a', 'b' ], $prefs['order']['left'] );
	}

	public function test_overflow_can_be_turned_off(): void {
		$this->assertFalse( Preferences::normalize( [ 'overflow' => false ] )['overflow'] );
	}
}
