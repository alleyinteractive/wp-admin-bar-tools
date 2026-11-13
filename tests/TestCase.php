<?php
/**
 * WP Admin Bar Tools Tests: Base Test Class
 *
 * @package wp-admin-bar-tools
 */

declare(strict_types=1);

namespace Alley\WP\Admin_Bar_Tools\Tests;

use Mantle\Testing\Concerns\Prevent_Remote_Requests;
use Mantle\Testkit\Test_Case as TestkitTest_Case;

/**
 * WP Admin Bar Tools Base Test Case
 */
abstract class TestCase extends TestkitTest_Case {
	use Prevent_Remote_Requests;
}
