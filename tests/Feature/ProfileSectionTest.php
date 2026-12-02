<?php
/**
 * Tests for Profile_Section.
 *
 * @package wp-admin-bar-tools
 */

namespace Alley\WP\Admin_Bar_Tools\Tests\Feature;

use Alley\WP\Admin_Bar_Tools\Features\Profile_Section;
use Alley\WP\Admin_Bar_Tools\Preferences;
use Alley\WP\Admin_Bar_Tools\Seen_Nodes;
use Alley\WP\Admin_Bar_Tools\Tests\TestCase;

/**
 * Profile_Section tests.
 */
#[\PHPUnit\Framework\Attributes\CoversClass( \Alley\WP\Admin_Bar_Tools\Features\Profile_Section::class )]
final class ProfileSectionTest extends TestCase {
	private const string NONCE = 'wp_admin_bar_tools_save';

	private int $user_id;

	protected function setUp(): void {
		parent::setUp();

		$this->user_id = self::factory()->user->create( [ 'role' => 'editor' ] );
		wp_set_current_user( $this->user_id );

		( new Seen_Nodes( $this->user_id ) )->record(
			[
				'edit'        => [
					'group' => 'left',
					'label' => 'Edit',
				],
				'new-content' => [
					'group' => 'left',
					'label' => 'New',
				],
				'search'      => [
					'group' => 'right',
					'label' => 'Search',
				],
				'my-account'  => [
					'group' => 'right',
					'label' => 'Howdy',
				],
			]
		);
	}

	protected function tearDown(): void {
		$_POST = [];

		parent::tearDown();
	}

	/**
	 * Populate $_POST as the profile form would, with a valid nonce.
	 *
	 * @param array<mixed> $input Value of the form field.
	 */
	private function submit( array $input, bool $with_nonce = true ): void {
		$_POST = [ 'wp_admin_bar_tools' => wp_slash( $input ) ];

		if ( $with_nonce ) {
			$_POST[ self::NONCE ] = wp_create_nonce( self::NONCE );
		}
	}

	private function save( ?int $user_id = null ): void {
		( new Profile_Section() )->save( $user_id ?? $this->user_id );
	}

	public function test_saves_order_hidden_and_overflow(): void {
		$this->submit(
			[
				'order'    => [
					'left'  => [ 'new-content', 'edit' ],
					'right' => [ 'my-account', 'search' ],
				],
				'hidden'   => [ 'search' ],
				'overflow' => '0',
			]
		);

		$this->save();

		$prefs = new Preferences( $this->user_id );

		$this->assertSame( [ 'new-content', 'edit' ], $prefs->order( 'left' ) );
		$this->assertSame( [ 'my-account', 'search' ], $prefs->order( 'right' ) );
		$this->assertSame( [ 'search' ], $prefs->hidden() );
		$this->assertFalse( $prefs->overflow_enabled() );
	}

	public function test_overflow_defaults_to_enabled_when_omitted(): void {
		$this->submit( [ 'order' => [ 'left' => [ 'edit' ] ] ] );

		$this->save();

		$this->assertTrue( ( new Preferences( $this->user_id ) )->overflow_enabled() );
	}

	public function test_ignores_submission_without_a_nonce(): void {
		$this->submit( [ 'hidden' => [ 'search' ] ], false );

		$this->save();

		$this->assertSame( [], ( new Preferences( $this->user_id ) )->hidden() );
	}

	public function test_ignores_submission_with_an_invalid_nonce(): void {
		$this->submit( [ 'hidden' => [ 'search' ] ] );
		$_POST[ self::NONCE ] = 'invalid';

		$this->save();

		$this->assertSame( [], ( new Preferences( $this->user_id ) )->hidden() );
	}

	public function test_ignores_a_non_string_nonce(): void {
		$this->submit( [ 'hidden' => [ 'search' ] ] );
		$_POST[ self::NONCE ] = [ 'array' ];

		$this->save();

		$this->assertSame( [], ( new Preferences( $this->user_id ) )->hidden() );
	}

	public function test_cannot_save_for_another_user(): void {
		$other_id = self::factory()->user->create( [ 'role' => 'editor' ] );
		( new Seen_Nodes( $other_id ) )->record(
			[
				'search' => [
					'group' => 'right',
					'label' => 'Search',
				],
			]
		);

		$this->submit( [ 'hidden' => [ 'search' ] ] );

		$this->save( $other_id );

		$this->assertSame( [], ( new Preferences( $other_id ) )->hidden() );
		$this->assertSame( [], ( new Preferences( $this->user_id ) )->hidden() );
	}

	public function test_ignores_submission_without_the_edit_user_capability(): void {
		$this->submit( [ 'hidden' => [ 'search' ] ] );

		// Same user, but with the capability denied.
		add_filter(
			'map_meta_cap',
			static fn ( $caps, $cap ) => 'edit_user' === $cap ? [ 'do_not_allow' ] : $caps,
			10,
			2
		);

		$this->save();

		$this->assertSame( [], ( new Preferences( $this->user_id ) )->hidden() );
	}

	public function test_discards_ids_the_bar_has_not_shown(): void {
		$this->submit(
			[
				'order'  => [
					'left'  => [ 'edit', 'made-up', 'new-content' ],
					'right' => [ 'also-made-up' ],
				],
				'hidden' => [ 'made-up', 'search' ],
			]
		);

		$this->save();

		$prefs = new Preferences( $this->user_id );

		$this->assertSame( [ 'edit', 'new-content' ], $prefs->order( 'left' ) );
		$this->assertSame( [], $prefs->order( 'right' ) );
		$this->assertSame( [ 'search' ], $prefs->hidden() );
	}

	public function test_locked_items_cannot_be_hidden(): void {
		$this->submit( [ 'hidden' => [ 'my-account', 'search' ] ] );

		$this->save();

		$this->assertSame( [ 'search' ], ( new Preferences( $this->user_id ) )->hidden() );
	}

	public function test_tolerates_malformed_input(): void {
		$this->submit(
			[
				'order'  => [
					'left'  => 'edit',
					'right' => [ [ 'search' ], 5, 'search' ],
				],
				'hidden' => 'search',
			]
		);

		$this->save();

		$prefs = new Preferences( $this->user_id );

		$this->assertSame( [], $prefs->order( 'left' ) );
		$this->assertSame( [ 'search' ], $prefs->order( 'right' ) );
		$this->assertSame( [], $prefs->hidden() );
	}

	public function test_tolerates_a_non_array_field(): void {
		$_POST = [
			'wp_admin_bar_tools' => 'nope',
			self::NONCE          => wp_create_nonce( self::NONCE ),
		];

		$this->save();

		$prefs = new Preferences( $this->user_id );

		$this->assertFalse( $prefs->has_order() );
		$this->assertSame( [], $prefs->hidden() );
	}

	public function test_reset_discards_saved_preferences(): void {
		( new Preferences( $this->user_id ) )->save(
			[
				'order'  => [ 'left' => [ 'edit' ] ],
				'hidden' => [ 'search' ],
			]
		);

		$this->submit(
			[
				'reset'  => '1',
				'hidden' => [ 'edit' ],
			]
		);

		$this->save();

		$prefs = new Preferences( $this->user_id );

		$this->assertFalse( $prefs->has_order() );
		$this->assertSame( [], $prefs->hidden() );
		$this->assertTrue( $prefs->overflow_enabled() );
	}
}
