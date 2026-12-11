# WP Admin Bar Tools

Contributors: alleyinteractive

Tags: alleyinteractive, admin bar, toolbar

Stable tag: 0.1.1

Requires at least: 7.1

Tested up to: 7.1

Requires PHP: 8.3

License: GPL v2 or later

[![Testing Suite](https://github.com/alleyinteractive/wp-admin-bar-tools/actions/workflows/all-pr-tests.yml/badge.svg?branch=develop)](https://github.com/alleyinteractive/wp-admin-bar-tools/actions/workflows/all-pr-tests.yml)

Reorder and hide admin bar items per user, and fold overflowing items into a "More" menu.

## Installation

```bash
composer require alleyinteractive/wp-admin-bar-tools
```

Activate the plugin. There is nothing to configure site-wide; each user manages
their own bar.

## What it does

- **Overflow menu.** When the left-hand items don't fit, trailing items move
  into a "…" dropdown. The first two items always stay in the bar. Runs wherever
  the admin bar shows (front end and wp-admin), on screens wider than 782px.
  WordPress core switches to its own mobile admin bar at 782px and below, which
  already collapses the bar into its own menu, so the plugin matches core's
  breakpoint instead of the common 768px.
- **Reorder and hide.** Each user gets an "Admin bar" section on their own
  profile screen with a list per side, reordered with Move up and Move down
  buttons. Order and hidden items are saved per user, per site. The account menu
  can be moved but never hidden. Items the user hasn't saved a position for land
  at the end of their side.
- **Seen items.** The profile list is built from the items the user's bar has
  shown. Items not seen for 30 days drop off.

## Filters

- `wp_admin_bar_tools_overflow_enabled` (`bool $enabled, int $user_id`): turn
  the overflow menu off for a user or for everyone. `$enabled` defaults to the
  user's profile preference.

## Development

Requires Node 26 / npm 11 and PHP 8.3+.

```sh
nvm use && npm install && composer install
composer dev         # wp-env plus the webpack watcher
npm run build        # builds entries/ into build/
npm test             # types, eslint, stylelint, jest
composer test        # phpcs, phpstan, rector, phpunit
```

Front-end entries live in `entries/` and compile to `build/`, which is not
committed; the built release workflow compiles it for tagged releases.

On uninstall the plugin deletes its per-user options on every site.

## Releasing

Run `composer release` (or `npm run release`) to bump the version. The [built
release workflow](./.github/workflows/built-release.yml) then builds the plugin
and tags a release when it sees a new version in `wp-admin-bar-tools.php` or
`composer.json`.

## Changelog

See [CHANGELOG](CHANGELOG.md).

## Credits

Maintained by [Alley Interactive](https://github.com/alleyinteractive). Like what
you see? [Come work with us](https://alley.com/careers/).

- [Alley Interactive](https://github.com/alleyinteractive)
- [All Contributors](../../contributors)

## License

The GNU General Public License (GPL) license. See [LICENSE](LICENSE) for more
information.
