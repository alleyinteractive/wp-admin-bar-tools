# CLAUDE.md

A WordPress plugin: each user reorders and hides admin bar items, and overflowing items fold into a "More" menu. Behavior and the `wp_admin_bar_tools_overflow_enabled` filter live in [README.md](README.md).

## Done means

- PHP changes: `composer lint` and `composer phpunit` pass. PHPUnit needs the Mantle test install and runs on SQLite.
- JS or SCSS changes: `npm test` passes.

## PHP

- Every behavior is a feature in `src/features/`, registered in alphabetical order in `src/main.php`. Hooks live only in features.
- A feature with hooks extends `Mantle\Types\Hookable_Feature` (`mantle-framework/types`) and puts `#[Action( 'hook_name', $priority )]` on a public method, one attribute per hook. Its `boot()` registers them. A feature with no hooks implements `Alley\WP\Types\Feature`.
- PHP 8.3+, `strict_types=1` in every file, PHPStan level max, `alleyinteractive/alley-coding-standards`.
- File names are `class-{slug}.php`; the wordpress-autoloader maps `Alley\WP\Admin_Bar_Tools\` to `src/`.
- Reach for Mantle first. Check [`https://mantle.alley.com/llms.txt`](https://mantle.alley.com/llms.txt) for the helper before writing custom code.
- Comments are short and say why. American English spellings.

## Tests

- Extend `tests/TestCase.php` (Mantle Testkit). Feature tests go in `tests/Feature/`, pure logic in `tests/Unit/`.
- Admin bar tests build a `WP_Admin_Bar` by hand and add the `top-secondary` group themselves, because core adds it on `admin_bar_menu`.
- Assert on structure, because core's admin bar markup varies by version.

## UI

- When visible text repeats across rows, add `screen-reader-text` with the row's label so each control has a unique accessible name.
- SCSS uses logical properties (`margin-block`, `padding-inline`, `max-inline-size`) and `rem`. Colors come from WordPress admin CSS variables such as `--wp-admin-theme-color`, each with a fallback, so they follow the user's color scheme.
