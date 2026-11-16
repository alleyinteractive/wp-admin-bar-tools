<?php
/**
 * Class file for Top_Level_Nodes
 *
 * @package wp-admin-bar-tools
 */

declare(strict_types=1);

namespace Alley\WP\Admin_Bar_Tools;

use WP_Admin_Bar;

/**
 * Finds the items sitting directly in the bar, split into its two groups.
 *
 * @phpstan-type Entry array{group: string, label: string}
 */
final class Top_Level_Nodes {
	/**
	 * Top-level items in the order they were added.
	 *
	 * Parentless items are wrapped into the left group when the bar renders;
	 * the right group is the core `top-secondary` group.
	 *
	 * @param WP_Admin_Bar $bar Admin bar before it renders.
	 * @return array<string, Entry> Keyed by node ID.
	 */
	public static function collect( WP_Admin_Bar $bar ): array {
		$found = [];

		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		/** @var array<string, object{group?: mixed, parent?: mixed, title?: mixed}> $nodes */
		$nodes = (array) $bar->get_nodes();

		foreach ( $nodes as $id => $node ) {
			if ( ! empty( $node->group ) || 'root' === $id ) {
				continue;
			}

			$parent = is_string( $node->parent ?? null ) ? $node->parent : '';

			if ( 'top-secondary' === $parent ) {
				$group = 'right';
			} elseif ( in_array( $parent, [ '', 'root', 'root-default' ], true ) ) {
				$group = 'left';
			} else {
				continue;
			}

			$found[ (string) $id ] = [
				'group' => $group,
				'label' => self::label( (string) $id, $node->title ?? '' ),
			];
		}

		return $found;
	}

	/**
	 * Plain-text label for a node, falling back to its ID for icon-only items.
	 *
	 * @param string $id    Node ID.
	 * @param mixed  $title Node title, which may contain markup.
	 */
	private static function label( string $id, mixed $title ): string {
		$text = trim( wp_strip_all_tags( is_string( $title ) ? $title : '' ) );

		return '' === $text ? $id : mb_substr( $text, 0, 60 );
	}
}
