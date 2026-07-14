# Changelog

All notable changes to this project are documented in this file.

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
