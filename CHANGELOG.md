# Changelog

All notable changes to the Dixlase Menus plugin are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this plugin follows Semantic Versioning.

## [0.1.15] — 2026-12-31

Version 0.1.15 is named by the maintainer; it collects every change since 0.1.14 (#89, #92, #93).

### Changed

- The menu list, create and edit screens work under the strict (CSP) Alpine build: the logic of the add
  item modal and the list moves into registered components, so the screens keep working when core
  switches to that build (#89).

### Fixed

- Leaving the menu edit screen with unsaved item changes now asks first, as every other screen does (#92).
- The "Add to menu" buttons in the add item modal stay disabled until there is something to add (#93).

## [0.1.14] — 2026-12-18

Version 0.1.14 is named by the maintainer; it collects every change since 0.1.13 (#78, #79, #80, #81, #82, #85).

### Changed

- The plugin is licensed under the GNU General Public License version 3, without "or later". The
  source headers and the license fields in the manifests now say `GPL-3.0-only`; the text of
  `LICENSE` is unchanged (#85).

### Development

- Vite is updated to 8.3.7 for CVE-2026-140097, which concerns a development server exposed to the
  network (#82).
- The deploy workflow deploys a released tag rather than a merge, and reconciles the recorded versions
  afterwards (#80, #81).
- CI tests the newest LTS and the supported floor of MySQL and MariaDB (#78), and `.phpunit.result.cache`
  is no longer tracked (#79).

## [0.1.13] — 2026-11-09

### Development

- The tests run on every PHP version from 8.3 up: 8.3, 8.4, 8.5, and 8.6 while it is a
  development build (#74, part of Dixlase/dixlase-core#977).
- The tests run on MariaDB as well as SQLite, so a value SQLite accepts but MariaDB refuses is
  caught before release (#75, part of Dixlase/dixlase-core#978).

No change to the plugin itself.

## [0.1.12] — 2026-11-08

### Fixed

- A refused link is reported as an input error on the field, instead of failing in a way that
  does not say what was wrong (#71, fixes #70).

## [0.1.11] — 2026-11-06

### Changed

- The front-end assets are built once, when the plugin is released, and ship with it in
  `resources/assets`. A site no longer builds them itself (#67).

## [0.1.10] — 2026-11-05

### Fixed

- Saving a menu item with a parent selected no longer fails with a server error, so nested menus can
  be created and edited again (#63, fixes #62).

## [0.1.9] — 2026-11-01

### Changed

- Both READMEs open with the social preview image (#58, fixes #57).

### Development

- A test that named an extension not available to readers of this repository is removed; the
  fixture-based tests cover the same filter (#61, fixes #60).

## [0.1.8] — 2026-10-30

### Fixed

- Saving a menu item with the empty "default" link target, and clearing the link-source search, keep
  working when an empty form value arrives as `null` rather than `''` (#53, fixes #52). The target
  falls back to `_self`, and an empty search lists every item. This works on today's core and on one
  that converts empty strings to null.

### Changed

- `requires.dixlase` states the oldest core this works on as a floor (`>=0.1.0`) rather than a
  caret, so a core 0.2 release does not refuse to install or update it (#59;
  Dixlase/dixlase-core#790).
- The plugin thumbnail is replaced with a version with an adjusted layout and colours (#55, fixes
  #54).

### Development

- Pull requests against `next`, the development branch, run the checks (#50, fixes #49).
- The release build compares the files with the signature manifest at the tag and stops before
  building the ZIP on a mismatch (#51; part of Dixlase/dixlase-core#520).
- The deploy workflow recognises a checkout of this repository by its identity rather than by the
  text of its URL, and a site it refuses no longer holds the update back from the others (#56; fixes
  Dixlase/dixlase-core#518 and #519).

## [0.1.7] — 2026-10-24

### Development

- Bump `vite` from 8.3.1 to 8.3.3, a build-time dependency that is not shipped to sites (#48).
  No runtime code changed.

## [0.1.6] — 2026-10-18

### Changed

- Comments, docblocks and the documentation no longer name plugins that are not distributed publicly. Each integration is
  described by the core mechanism it goes through (#47, fixes #46). No behaviour changed.

## [0.1.5] — 2026-10-17

### Fixed

- The icon picker on the menu edit screen shows its icons in a grid again, instead of one
  column of full-width cells. `plugin.json` now declares `tailwind_content`, so the site's
  Tailwind build scans the plugin's views and keeps the grid classes they use (#44, fixes #43).
  The classes reach a site's CSS at the next core Tailwind build after the plugin sources are
  regenerated (`dls:tailwind:regenerate-plugin-sources`).

## [0.1.4] — 2026-10-16

### Development

- A self-audit test replays the admin plugin audit's own checks: it fails when a
  permission declared in `plugin.json` does not match the code, or when a view breaks
  the CSP strict mode (#42, fixes #41). No runtime code changed.

## [0.1.3] — 2026-10-13

### Fixed

- Opening the screen to add or edit a menu item no longer fails with a server error. The
  screen called methods that do not exist on the link-source manager and the link
  sources; it now uses the real ones, and offers only the link sources that are
  available (#39, fixes #38).

### Development

- A smoke test opens every admin GET route of the plugin as the admin and the editor
  role and checks that none returns a server error (#40, fixes #37).

## [0.1.2] — 2026-10-12

### Development

- The built front-end assets (`resources/assets/`) are no longer tracked in git (#33,
  fixes #32). Run `npm run build` in a local checkout; deployments and the release ZIP
  build the assets as before. The assets were never part of the signature.
- The test workflow no longer sets the unused `COMPOSER_AUTH` value (#35, fixes #34), and
  checks out core with its default token instead of `CORE_REPO_TOKEN`, so Dependabot pull
  requests can run their tests (#36, fixes Dixlase/dixlase-core#505).

## [0.1.1] — 2026-10-01

### Changed

- Build tooling: `vite` 5 → 8.3.1, with `esbuild` and `postcss` 8.5.28 updated
  alongside (#30). This clears the Dependabot advisories for those packages,
  all of which affect only the development server and the asset build — nothing in
  them is shipped to sites. The prebuilt assets in the release ZIP are produced by
  the same build as before; only their hashed file names change.

## [0.1.0] — 2026-10-01
Initial release. Requires Dixlase `^0.1.0` (Plugin API `^0.1`), PHP `>= 8.3`.

### Added

- Menu management with an admin UI — build and order navigation menus.
- Menu items can link to any registered link source (pages, legal pages, custom
  URLs) via the core `Linkable` provider mechanism.
- Publishes the `MenuRepositoryInterface`, `MenuItemRepositoryInterface`,
  `MenuSettingRepositoryInterface`, and `MenuLinkSource` contracts for other
  plugins and themes to consume.
