# Changelog

All notable changes to this project are documented in this file.

## 2.1.0

- Preview eight table of contents styles in light and dark schemes. Customize list markers, spacing, colors, opacity and gradients for backgrounds and borders.
- Save and reuse named styles, including button appearance, without changing panel placement or title.
- Open navigation with a floating button or a slide-out panel on desktop and mobile. Choose an icon from the built-in set or the WordPress media library and add a horizontal or vertical label.
- Keep the existing appearance on upgrade. With a designer style applied, fixed side panels appear before the article at viewport widths from 992 to 1300 px.

## 2.0.0

- Build navigation in JavaScript from marked elements within the current publication. Retire the PHP, JS and Auto source selector.
- Keep explicit IDs intact, skip conflicting anchors and generate missing IDs against the entire document.
- Resolve activation, placement and title overrides per article. Load frontend assets only when a panel and possible navigation points are present.
- Add General and Appearance tabs with shared AJAX saving, unsaved change indicators and a documentation dialog. Update the English and Russian interface.
- Keep settings and per-post metadata on uninstall by default. Allow each site to opt into removal.
- Add WordPress update checks for stable GitHub Releases and verify downloaded packages.
- Switch WP Longread Navigator to GPL-3.0-only. The package retains MIT notices for previously licensed code in `THIRD-PARTY.txt`.

### Upgrading from 1.1.1

Update in place to keep your settings and article markup. JavaScript is now required to build the table of contents. The old source mode setting is ignored. If you placed navigation points outside the article, move them into its main content.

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
