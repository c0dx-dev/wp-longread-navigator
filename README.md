# c0dx: WP Longread Navigator

[Русская версия](README.ru.md)

A WordPress plugin for controlled navigation in long articles, longreads, guides, case studies and other long-form content.

Current plugin version: **1.0.1**.

The plugin does **not** automatically collect every `h2/h3/h4` heading. Navigation is built only from elements explicitly marked by the author through HTML, Gutenberg, TinyMCE or shortcode. This keeps the navigation structure under editorial control.

## Features

- Manual navigation points through `class="c0dx-wln-point"`.
- Optional short labels through `data-nav-title`.
- Stable anchor IDs with Latin transliteration and duplicate suffixes.
- Gutenberg integration for the core Heading block.
- TinyMCE button for the Classic Editor.
- Shortcodes for navigation points and manual panel output.
- PHP, JS and Auto source modes.
- Desktop and mobile display modes.
- Active-section highlighting and smooth scrolling.
- Fixed-header scroll offsets.
- Per-post settings and diagnostics.
- No jQuery, Composer, npm packages or external services.
- No custom database tables.

## Compatibility

- WordPress 6.0+
- PHP 7.4+
- MySQL according to the installed WordPress requirements
- Vanilla JavaScript

## Installation

1. Upload the `c0dx-wp-longread-navigator` directory to `/wp-content/plugins/`, or install a prepared release ZIP.
2. Activate **c0dx: WP Longread Navigator**.
3. Open **Settings → c0dx Longread Nav**.
4. Configure post types, source mode, display mode and appearance.
5. Enable navigation in the target post or page metabox.
6. Mark the required navigation points.

## Basic markup

```html
<h2 id="geo-aeo-basics" class="c0dx-wln-point" data-nav-title="What is GEO/AEO">
  What is GEO/AEO and how it differs from ordinary SEO
</h2>
```

If `id` is omitted, the plugin creates one automatically:

```html
<h2 class="c0dx-wln-point">What is GEO/AEO</h2>
```

```html
<h2 class="c0dx-wln-point" id="c0dx-wln-what-is-geo-aeo">What is GEO/AEO</h2>
```

Repeated generated slugs receive `-2`, `-3` and further suffixes so the navigation links match the rendered anchors.

## Shortcodes

Navigation point:

```text
[c0dx_wln_point id="geo-aeo-basics" title="What is GEO/AEO" level="1" tag="h2"]What is GEO/AEO and how it differs from SEO[/c0dx_wln_point]
```

Manual panel output:

```text
[c0dx_wln_nav]
```

```text
[c0dx_wln_nav post_id="123" title="Navigation" mode="manual" context="desktop"]
```

## Source modes

- **PHP** analyzes the stored post content before output.
- **JS** collects `.c0dx-wln-point` elements from the final DOM and is useful for visual builders.
- **Auto** tries PHP first and allows the frontend JavaScript fallback.

## Documentation

Full documentation is available in:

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
  readme.txt
  assets/
  docs/
```

Installable ZIP archives are release artifacts and are not stored in the source tree.

## License

MIT. See [LICENSE](LICENSE).
