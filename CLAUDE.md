# CLAUDE.md

Guidance for Claude Code (claude.ai/code) when working in this repository.

## What this repo is

A WordPress plugin that lets each user reorder and hide admin bar items and
folds overflowing items into a "More" menu. It started from Alley's
`create-wordpress-plugin` skeleton and is configured; there are no placeholder
tokens left to preserve.

See [README.md](README.md) for behavior and the `wp_admin_bar_tools_overflow_enabled` filter.

## Rules

- Add behavior as a `Feature` class in `src/features/` and register it in `src/main.php`. Don't add hooks in procedural files.
- PHP 8.3+, strict types, PHPStan level max, `alleyinteractive/alley-coding-standards`.
- Class files use WordPress `class-{slug}.php` names. The wordpress-autoloader maps `Alley\WP\Admin_Bar_Tools\` to `src/`.
- Tests extend `tests/TestCase.php` (Mantle Testkit). Feature tests go in `tests/Feature/`, pure-logic tests in `tests/Unit/`.
- Before finishing, run `composer lint` and `composer phpunit` for PHP changes, and `npm test` for JS/SCSS changes.
- Comments are short and explain why, not what. American English spellings.
- Never commit `build/`; it's gitignored and the release workflow builds it.

## Commands

```sh
nvm use && npm install && composer install

npm test              # tsc, eslint, stylelint, jest
npm run build         # entries/ -> build/
npm run start         # watch
composer lint         # phpcs, phpstan, rector (dry run)
composer lint:fix     # rector:fix + phpcbf
composer phpunit      # needs the Mantle test install; uses SQLite
composer dev          # wp-env + webpack watch
composer release      # bumps the version; built-release.yml tags it
```

Single PHPUnit test: `vendor/bin/phpunit --filter ReorderNodesTest`.
Single jest file: `npx jest entries/overflow`.

## Architecture

### Bootstrap
`wp-admin-bar-tools.php` defines `WP_ADMIN_BAR_TOOLS_DIR`, loads
`vendor/wordpress-autoload.php`, and hooks `main()` on `plugins_loaded`. If
`vendor/` is missing and no parent Composer autoloader exists, it shows an
admin notice and stops.

`main()` in `src/main.php` boots a `Group` (from `alleyinteractive/wp-type-extensions`) of features.

### Features (`src/features/`)
- `Record_Seen_Nodes` records the top-level items a user's bar has shown. Items unseen for 30 days drop off.
- `Reorder_Nodes` applies the user's saved order and hidden items on `wp_before_admin_bar_render`, right after `Record_Seen_Nodes`.
- `Profile_Section` renders and saves the "Admin bar" section on the user's profile screen and enqueues the `profile` entry.
- `Overflow_Menu` enqueues the `overflow` entry when the bar shows, unless the user's preference or the filter turns it off.

### Supporting classes (`src/`)
- `Preferences` reads, normalizes and saves a user's order, hidden items and overflow setting.
- `Seen_Nodes`, `Top_Level_Nodes` and `Node_Order` hold the seen-item bookkeeping, node collection and ordering logic.
- `enqueue_entry( $entry )` (procedural, in `src/assets.php`) enqueues `build/<entry>/index.js` and `index.css` with the `index.asset.php` dependencies. It does nothing if the entry isn't built.

### Data
Preferences and seen items are per-user, per-site user meta, keyed with the
site's table prefix (`wp_admin_bar_tools`, `wp_admin_bar_tools_seen`).
`uninstall.php` deletes both on every site.

### Front-end entries (`entries/`)
- `overflow/` builds the "More" dropdown. It's skipped at 782px and below, and always leaves the first two items in the bar.
- `profile/` makes the profile screen's lists sortable.

Each directory builds to `build/<name>/` with an `index.asset.php` map.
`entries/*/*.test.ts` run in jsdom, set per file with `@jest-environment jsdom`.

## Tests

- `tests/bootstrap.php` uses `Mantle\Testing\manager()` with `maybe_rsync_plugin()`, which rsyncs the plugin into a WordPress install before booting.
- Admin bar tests build a `WP_Admin_Bar` by hand. Core adds `top-secondary` on `admin_bar_menu`, so tests add that group themselves.
- Core's admin bar markup varies by version, so don't assert on exact HTML quoting.

## Mantle

This plugin uses [Mantle](https://mantle.alley.com/) for testing and support
helpers. Prefer Mantle APIs over hand-rolled equivalents, and check
[`https://mantle.alley.com/llms.txt`](https://mantle.alley.com/llms.txt) for the right helper before writing custom code.
