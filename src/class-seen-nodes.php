<?php
/**
 * Class file for Seen_Nodes
 *
 * @package wp-admin-bar-tools
 */

declare(strict_types=1);

namespace Alley\WP\Admin_Bar_Tools;

/**
 * A user's record of the items their admin bars have shown.
 *
 * The profile screen can't see front-end items while in wp-admin, so every
 * render records what it showed.
 *
 * @phpstan-type Seen array{group: string, label: string, seen: int}
 */
final readonly class Seen_Nodes {
	/**
	 * User option name.
	 */
	public const string OPTION = 'wp_admin_bar_tools_seen';

	/**
	 * Items not seen for this long are forgotten, so removed plugins don't linger.
	 */
	public const TTL = 30 * DAY_IN_SECONDS;

	/**
	 * Timestamps are refreshed at most this often, to avoid a write on every page load.
	 */
	private const REFRESH = DAY_IN_SECONDS;

	/**
	 * Constructor.
	 *
	 * @param int $user_id User ID.
	 */
	public function __construct( private int $user_id ) {}

	/**
	 * Everything recorded.
	 *
	 * @return array<string, Seen>
	 */
	public function all(): array {
		$stored = get_user_option( self::OPTION, $this->user_id );

		if ( ! is_array( $stored ) ) {
			return [];
		}

		// Drop malformed entries so callers can rely on the Seen shape.
		$valid = array_filter(
			$stored,
			static fn ( mixed $entry ): bool => is_array( $entry )
				&& is_string( $entry['group'] ?? null )
				&& is_string( $entry['label'] ?? null )
				&& is_int( $entry['seen'] ?? null ),
		);

		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		/** @var array<string, Seen> $valid */
		return $valid;
	}

	/**
	 * Record the items a bar just showed.
	 *
	 * @param array<string, array{group: string, label: string}> $current Items in the bar.
	 * @param int|null                                           $now     Current time; defaults to now.
	 */
	public function record( array $current, ?int $now = null ): void {
		$now   ??= time();
		$stored  = $this->all();
		$updated = array_filter(
			$stored,
			fn ( array $entry, string $id ): bool => isset( $current[ $id ] ) || $entry['seen'] > $now - self::TTL,
			ARRAY_FILTER_USE_BOTH
		);

		foreach ( $current as $id => $entry ) {
			$previous = $updated[ $id ] ?? null;

			if (
				null === $previous
				|| $previous['group'] !== $entry['group']
				// Labels that carry live values (update counts, timings) change per request, so they refresh with the timestamp.
				|| $previous['seen'] < $now - self::REFRESH
			) {
				$updated[ $id ] = [
					'group' => $entry['group'],
					'label' => $entry['label'],
					'seen'  => $now,
				];
			}
		}

		if ( $updated !== $stored ) {
			update_user_option( $this->user_id, self::OPTION, $updated );
		}
	}
}
