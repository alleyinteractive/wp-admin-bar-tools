<?php
/**
 * Class file for Assets
 *
 * @package wp-admin-bar-tools
 */

namespace Alley\WP\Admin_Bar_Tools;

/**
 * Enqueues a built entry point from `build/`.
 */
final class Assets {
	/**
	 * Enqueue an entry's script and, if it has one, its stylesheet.
	 *
	 * @param string $entry Entry name, matching a directory in `entries/`.
	 */
	public static function enqueue( string $entry ): void {
		$dir   = WP_ADMIN_BAR_TOOLS_DIR . "/build/{$entry}";
		$asset = "{$dir}/index.asset.php";

		// Not built yet; fail quietly rather than break the page.
		if ( ! file_exists( $asset ) ) {
			return;
		}

		// phpcs:ignore Generic.Commenting.DocComment.MissingShort
		/** @var array{dependencies?: non-empty-string[], version?: string} $meta */
		$meta   = require $asset; // phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.UsingVariable, WordPressVIPMinimum.Files.IncludingFile.UsingCustomConstant
		$handle = "wp-admin-bar-tools-{$entry}";
		$url    = plugins_url( "build/{$entry}", __DIR__ );

		wp_enqueue_script( $handle, "{$url}/index.js", $meta['dependencies'] ?? [], $meta['version'] ?? false, true );

		if ( file_exists( "{$dir}/index.css" ) ) {
			wp_enqueue_style( $handle, "{$url}/index.css", [], $meta['version'] ?? false );
		}
	}
}
