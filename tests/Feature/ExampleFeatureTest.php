<?php
/**
 * WP Admin Bar Tools Tests: Example Feature Test
 *
 * @package wp-admin-bar-tools
 */

namespace Alley\WP\Admin_Bar_Tools\Tests\Feature;

use Alley\WP\Admin_Bar_Tools\Tests\TestCase;

/**
 * A test suite for an example feature.
 *
 * @link https://mantle.alley.com/testing/test-framework.html
 */
class ExampleFeatureTest extends TestCase {
	/**
	 * An example test for the example feature. In practice, this should be updated to test an aspect of the feature.
	 */
	public function test_example(): void {
		$this->assertTrue( true );
		$this->assertNotEmpty( home_url() );
	}
}
