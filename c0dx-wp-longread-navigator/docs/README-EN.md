# c0dx: WP Longread Navigator

Current version: **1.1.0**.

**c0dx: WP Longread Navigator** is a WordPress plugin for controlled navigation in long articles, longreads, guides, case studies and commercial expert content.

The plugin **does not automatically collect every `h2/h3/h4` heading**. It builds the navigation panel only from elements explicitly marked by the author through HTML, Gutenberg, TinyMCE or shortcode. This is intentional: the article navigation structure should be controlled by the editor, not by automatic heading parsing.

## Compatibility

- WordPress: officially 6.0+
- PHP: 7.4+
- MySQL: follows the installed WordPress requirements; the plugin creates no custom database tables
- JavaScript: vanilla JS, no jQuery
- External dependencies: none
- Composer/npm: not used

## Technical prefix

The plugin uses a fixed prefix derived from **c0dx: WP Longread Navigator**:

- PHP/functions/options/meta: `c0dx_wln`
- CSS/HTML/JS classes: `c0dx-wln`
- Navigation point class: `c0dx-wln-point`
- Shortcodes: `[c0dx_wln_nav]`, `[c0dx_wln_point]`

The prefix is not configurable. This avoids broken CSS, JS, documentation and anchor links.

## Installation

1. In WordPress admin, open **Plugins → Add New → Upload Plugin**.
2. Upload `c0dx-wp-longread-navigator.zip`.
3. Activate the plugin.
4. Open **c0dx Longread Nav** in the main admin menu, or use the **Settings** action link on the Plugins screen.
5. Configure post types, display mode, mobile mode and appearance.
6. Enable navigation in the target post/page metabox.

## Basic HTML markup

Minimum example:

```html
<h2 id="geo-aeo-basics" class="c0dx-wln-point">
  What is GEO/AEO
</h2>
```

Recommended example with a short navigation label:

```html
<h2 id="geo-aeo-basics" class="c0dx-wln-point" data-nav-title="What is GEO/AEO">
  What is GEO/AEO and how it differs from ordinary SEO
</h2>
```

`id` is used as the anchor. `class="c0dx-wln-point"` tells the plugin to include the element in the navigation. `data-nav-title` lets you set a shorter label for the panel when the actual heading is too long.

## Auto-generated IDs

If a marked element has no `id`, the plugin generates one.

Example:

```html
<h2 class="c0dx-wln-point">What is GEO/AEO</h2>
```

May become:

```html
<h2 class="c0dx-wln-point" id="c0dx-wln-what-is-geo-aeo">What is GEO/AEO</h2>
```

For Russian headings, the plugin uses Latin transliteration and does not create Cyrillic IDs. If a slug cannot be generated, it falls back to:

```text
c0dx-wln-section-1
c0dx-wln-section-2
```

For published content, manual IDs are recommended because anchor links remain stable. Repeated automatically generated slugs receive `-2`, `-3` and further suffixes.

## Experimental nested levels

Nested levels are disabled by default. Enable **Experimental levels / Enable data-nav-level support** in settings.

Example:

```html
<h2 id="main" class="c0dx-wln-point" data-nav-title="Main section" data-nav-level="1">
  Main section
</h2>

<h3 id="sub" class="c0dx-wln-point" data-nav-title="Subsection" data-nav-level="2">
  Subsection
</h3>
```

The plugin does not infer levels from `h2/h3/h4`. The level is manual via `data-nav-level`. The default CSS adds a small left indent for levels 2–6. Advanced hierarchy styling should be handled in custom CSS.

## Gutenberg

The plugin extends the standard **Heading** block only for post types enabled in the global settings.

A new **Longread navigation** section appears in block settings:

- Add this heading to longread navigation
- Anchor ID
- Short title in navigation
- Navigation level — only when experimental levels are enabled

When enabled, the block receives `c0dx-wln-point`, `id`, and optionally `data-nav-title` and `data-nav-level`.

## Classic Editor / TinyMCE

The Classic Editor visual mode receives a **Nav point** button.

It can:

- add the selected block to navigation;
- set an Anchor ID;
- set a short navigation title;
- set a navigation level.

The button is loaded only for users who can edit posts/pages and use the visual editor.

## Shortcodes

### Navigation point

```text
[c0dx_wln_point id="geo-aeo-basics" title="What is GEO/AEO" level="1" tag="h2"]What is GEO/AEO and how it differs from SEO[/c0dx_wln_point]
```

Parameters:

- `id` — anchor, optional but recommended;
- `title` — short navigation label;
- `level` — level, used only when experimental levels are enabled;
- `tag` — HTML tag: `h1`–`h6`, `div`, `section`, `span`.

### Manual panel output

```text
[c0dx_wln_nav]
```

Additional parameters:

```text
[c0dx_wln_nav title="Contents" mode="manual" context="desktop"]
```

```text
[c0dx_wln_nav post_id="123" title="Navigation" mode="manual"]
```

Parameters:

- `post_id` — post ID, defaults to the current post;
- `title` — panel title;
- `mode` — CSS mode modifier;
- `context` — `desktop` or `mobile`.

## Global settings

The settings page is available as the top-level **c0dx Longread Nav** admin menu item and through the **Settings** action link on the Plugins screen.

Main options:

- supported post types;
- default state: manual or automatic;
- source mode: Auto, PHP, JS;
- panel title;
- desktop display;
- mobile display;
- experimental levels;
- smooth scroll;
- active section highlighting;
- URL hash update on click;
- URL hash update on scroll;
- close mobile panel after click;
- fixed/sticky header offset;
- colors, width, padding, radius, font size and z-index;
- disable plugin CSS/JS.

## Source modes

### PHP

The plugin analyzes the post content before page output. This is best for normal posts and pages.

### JS

The plugin collects `.c0dx-wln-point` elements from the final rendered DOM on the frontend. This is useful for Elementor, Codevz, WPBakery and other visual builders.

### Auto

The plugin tries PHP first. If no points are found or a visual builder outputs the points later, JS can populate the panel on the frontend. This is the recommended default.

## Panel display modes

Desktop:

- before content;
- inside content, after first paragraph;
- after content;
- fixed left;
- fixed right;
- manual / shortcode only;
- disabled.

Mobile:

- dropdown block;
- floating button;
- disabled.

A page can have desktop and mobile presentations of the same list. These are not two different navigation structures.

## Post metabox

Each supported post/page has a **c0dx: WP Longread Navigator** metabox.

It allows you to:

- enable or disable navigation for the current post;
- override desktop display;
- override mobile display;
- override source mode;
- set a custom panel title;
- view diagnostics.

Permissions:

- global settings require `manage_options`;
- the post metabox requires `edit_post` for the current post.

## Diagnostics

The metabox shows diagnostics based on saved content:

- found navigation points;
- points without `id`;
- auto-generated IDs;
- duplicate IDs;
- empty titles;
- long titles.

If you have changed the editor content but have not saved the post yet, diagnostics may show the previous saved state.

## What the plugin does not do

- It does not automatically collect every `h2/h3/h4`.
- It does not add Schema.org markup for the navigation panel.
- It does not create custom database tables.
- It does not use jQuery.
- It does not require external libraries.
- It does not provide drag-and-drop sorting.
- It is not a visual design builder.

## Troubleshooting

### The panel does not appear

Check:

1. Is navigation enabled in the post metabox?
2. Are there elements with `class="c0dx-wln-point"`?
3. Is the current post type enabled in global settings?
4. Is the display mode set to `manual / shortcode only`?
5. Is JS disabled while using JS source mode?

### The panel appears but is empty

In PHP mode, the plugin did not find points in `post_content`. For visual builders, use **Auto** or **JS** mode.

### Anchors are hidden under a fixed header

Increase:

- Desktop scroll offset;
- Mobile scroll offset.

### Navigation item titles are too long

Use `data-nav-title` or adjust Max item title length.

## Minimal working example

1. Enable navigation in the post metabox.
2. Add this HTML to the article:

```html
<h2 id="intro" class="c0dx-wln-point" data-nav-title="Intro">Introduction</h2>
<p>Text...</p>

<h2 id="main-part" class="c0dx-wln-point" data-nav-title="Main part">Main part of the long article</h2>
<p>Text...</p>

<h2 id="conclusion" class="c0dx-wln-point" data-nav-title="Conclusion">Conclusion</h2>
<p>Text...</p>
```

3. Open the frontend page.

## Custom CSS

Main classes:

```css
.c0dx-wln-nav {}
.c0dx-wln-nav__inner {}
.c0dx-wln-nav__title {}
.c0dx-wln-nav__list {}
.c0dx-wln-nav__item {}
.c0dx-wln-nav__item.is-active {}
.c0dx-wln-nav__link {}
.c0dx-wln-point {}
```

Level classes:

```css
.c0dx-wln-nav__item--level-1 {}
.c0dx-wln-nav__item--level-2 {}
.c0dx-wln-nav__item--level-3 {}
```

If you want full custom styling, disable plugin CSS in settings.

## Accessibility

When active-section highlighting is enabled, the current navigation link receives `aria-current="location"`. The mobile toggle keeps its `aria-expanded` state synchronized.

## Uninstall

Deleting the plugin through the WordPress **Plugins** screen runs `uninstall.php`, which removes the global option and post metadata created by the plugin. Deactivation alone preserves all data.

## Security and localization

The plugin uses nonces for metabox saving and settings reset, checks capabilities, sanitizes settings and escapes output using standard WordPress functions. PHP, Gutenberg and TinyMCE strings are prepared for translation through the `c0dx-wp-longread-navigator` text domain.
