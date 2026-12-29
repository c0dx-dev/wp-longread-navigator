# Changelog

All notable changes to this project are documented in this file.

## Unreleased

- Switch WP Longread Navigator to GPL-3.0-only. The package retains MIT notices for previously licensed code in `THIRD-PARTY.txt`.
- Build navigation in JavaScript from marked elements within the current publication. Retire the PHP, JS and Auto source selector.
- Keep explicit IDs intact, skip conflicting anchors and generate missing IDs against the entire document.
- Resolve activation, placement and title overrides per article. Load frontend assets only when a panel and possible navigation points are present.
- Add General and Appearance tabs with shared AJAX saving, unsaved change indicators and a documentation dialog. Update the English and Russian interface.
- Keep settings and per-post metadata on uninstall by default. Allow each site to opt into removal.
- Add WordPress update checks for stable GitHub Releases and verify downloaded packages.

## 1.1.1

- Kept the first manually assigned ID and excluded later points with the same ID from navigation.
- Added the concrete repeated IDs to the post diagnostics.
- Applied the same behavior in PHP and JavaScript source modes.
- Left generated IDs unchanged: the plugin continues to add `-2`, `-3` and further suffixes automatically.

## 1.1.0

- Loaded admin CSS only on the plugin settings screen and supported post editors.
- Loaded Gutenberg integration only for post types enabled in the plugin settings.
- Added a top-level WordPress admin menu and a Settings link on the Plugins screen.
- Added `uninstall.php` cleanup for the plugin option and post metadata, including multisite installations.
- Standardized localizable strings across PHP, Gutenberg, TinyMCE and the frontend fallback label.
- Added `aria-current="location"` to the active navigation link.

## 1.0.1

- Fixed generated IDs for repeated `[c0dx_wln_point]` shortcodes so navigation links and rendered anchors stay synchronized.
- Updated plugin metadata for the c0dx-dev GitHub organization.
- Standardized the project license as MIT.
- Added synchronized English and Russian repository documentation.

## 1.0.0

- Initial working release used on WEB-161.RU.
