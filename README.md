# c0dx: WP Longread Navigator

[Русская версия](README.ru.md)

A WordPress plugin for controlled navigation in long articles, longreads, guides, case studies and other long-form content.

Current plugin version: **1.1.1**.

The plugin does **not** automatically collect every `h2/h3/h4` heading. Navigation is built only from elements explicitly marked by the author through HTML, Gutenberg, TinyMCE or shortcode.

## Features

- Manual navigation points through `class="c0dx-wln-point"`.
- Optional short labels through `data-nav-title`.
- Stable generated anchor IDs with duplicate suffixes.
- Repeated manual IDs are reported and excluded after their first occurrence.
- Gutenberg integration limited to enabled post types.
- TinyMCE integration for the Classic Editor.
- Shortcodes for navigation points and manual panel output.
- PHP, JS and Auto source modes.
- Desktop and mobile display modes.
- Active-section highlighting, smooth scrolling and `aria-current="location"`.
- Fixed-header scroll offsets.
- Per-post settings and diagnostics.
- Top-level admin menu and Plugins-screen **Settings** link.
- Admin CSS loaded only on the plugin settings and supported editor screens.
- Clean uninstall of the plugin option and post metadata.
- No jQuery, Composer, npm packages, external services or custom database tables.

## Compatibility

- WordPress 6.0+
- PHP 7.4+
- MySQL according to the installed WordPress requirements
- Vanilla JavaScript

## Installation

1. Upload the `c0dx-wp-longread-navigator` directory to `/wp-content/plugins/`, or install a prepared release ZIP.
2. Activate **c0dx: WP Longread Navigator**.
3. Open **c0dx Longread Nav** in the main admin menu, or use **Settings** on the Plugins screen.
4. Configure post types, source mode, display mode and appearance.
5. Enable navigation in the target post or page metabox.
6. Mark the required navigation points.

## Basic markup

```html
<h2 id="geo-aeo-basics" class="c0dx-wln-point" data-nav-title="What is GEO/AEO">
  What is GEO/AEO and how it differs from ordinary SEO
</h2>
```

If `id` is omitted, the plugin creates one automatically. Repeated generated slugs receive `-2`, `-3` and further suffixes.

## Shortcodes

```text
[c0dx_wln_point id="geo-aeo-basics" title="What is GEO/AEO" level="1" tag="h2"]What is GEO/AEO and how it differs from SEO[/c0dx_wln_point]
```

```text
[c0dx_wln_nav]
```

## Documentation

- [English documentation](c0dx-wp-longread-navigator/docs/README-EN.md)
- [Russian documentation](c0dx-wp-longread-navigator/docs/README-RU.md)

## Repository layout

```text
README.md
README.ru.md
LICENSE
CHANGELOG.md
.gitignore
c0dx-wp-longread-navigator/
  c0dx-wp-longread-navigator.php
  uninstall.php
  readme.txt
  assets/
  docs/
```

Installable ZIP archives are release artifacts and are not stored in the source tree.

## License

MIT. See [LICENSE](LICENSE).
