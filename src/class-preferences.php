<?php
/**
 * Class file for Preferences
 *
 * @package wp-admin-bar-tools
 */

declare(strict_types=1);

namespace Alley\WP\Admin_Bar_Tools;

/**
 * A user's saved admin bar preferences.
 *
 * Stored as a user option, so each user has their own copy on each site.
 *
 * @phpstan-type Prefs array{order: array{left: string[], right: string[]}, hidden: string[], overflow: bool}
 */
final readonly class Preferences {
	/**
	 * User option name.
	 */
	public const string OPTION = 'wp_admin_bar_tools';

	/**
	 * Items that can be moved but never hidden: the user's own logout link and the mobile admin menu button.
	 */
	public const array LOCKED = [ 'my-account', 'menu-toggle' ];

	/**
	 * Constructor.
	 *
	 * @param int $user_id User ID.
	 */
	public function __construct( private int $user_id ) {}

	/**
	 * Saved order for a group.
	 *
	 * @param string $group Group name, 'left' or 'right'.
	 * @return string[]
	 */
	public function order( string $group ): array {
		return $this->all()['order'][ $group ] ?? [];
	}

	/**
	 * IDs of hidden items.
	 *
	 * @return string[]
	 */
	public function hidden(): array {
		return $this->all()['hidden'];
	}

	/**
	 * Whether the user wants overflowing items folded into "More".
	 */
	public function overflow_enabled(): bool {
		return $this->all()['overflow'];
	}

	/**
	 * Whether the user has saved any order.
	 */
	public function has_order(): bool {
		$order = $this->all()['order'];

		return [] !== $order['left'] || [] !== $order['right'];
	}

	/**
	 * Save preferences.
	 *
	 * @param array<mixed> $prefs Raw preferences; normalized before saving.
	 */
	public function save( array $prefs ): void {
		update_user_option( $this->user_id, self::OPTION, self::normalize( $prefs ) );
	}

	/**
	 * Discard all saved preferences.
	 */
	public function reset(): void {
		delete_user_option( $this->user_id, self::OPTION );
	}

	/**
	 * Everything saved, with defaults filled in.
	 *
	 * @return Prefs
	 */
	private function all(): array {
		$stored = get_user_option( self::OPTION, $this->user_id );

		return self::normalize( is_array( $stored ) ? $stored : [] );
	}

	/**
	 * Coerce raw input into the stored shape.
	 *
	 * @param array<mixed> $raw Raw preferences.
	 * @return Prefs
	 */
	public static function normalize( array $raw ): array {
		$order = is_array( $raw['order'] ?? null ) ? $raw['order'] : [];

		return [
			'order'    => [
				'left'  => self::ids( $order['left'] ?? [] ),
				'right' => self::ids( $order['right'] ?? [] ),
			],
			'hidden'   => array_values( array_diff( self::ids( $raw['hidden'] ?? [] ), self::LOCKED ) ),
			'overflow' => (bool) ( $raw['overflow'] ?? true ),
		];
	}

	/**
	 * A de-duplicated list of string IDs.
	 *
	 * @param mixed $value Raw value.
	 * @return string[]
	 */
	private static function ids( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return [];
		}

		return array_values( array_unique( array_filter( $value, is_string( ... ) ) ) );
	}
}
