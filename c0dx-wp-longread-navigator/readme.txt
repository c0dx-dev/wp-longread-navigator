=== c0dx: WP Longread Navigator ===
Contributors: c0dx-dev
Tags: longread, navigation, anchors, table of contents, gutenberg
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.1
License: MIT
License URI: https://opensource.org/licenses/MIT

Controlled navigation panel for long WordPress articles based on manually marked anchors.

== Description ==

c0dx: WP Longread Navigator creates a navigation panel for long articles and pages. It does not automatically collect all headings. Instead, it builds navigation only from elements explicitly marked by the author.

Basic marker:

<h2 id="geo-aeo-basics" class="c0dx-wln-point" data-nav-title="What is GEO/AEO">
  What is GEO/AEO and how it differs from SEO
</h2>

The plugin supports:

* Manual HTML markers.
* Shortcode markers.
* Gutenberg integration for the core Heading block.
* TinyMCE button for the Classic Editor.
* PHP, JS and Auto source modes.
* Desktop and mobile navigation views.
* Active section highlighting.
* Fixed header offset.
* Basic appearance settings.
* Per-post metabox.
* Diagnostics in the editor.

Full documentation is included in docs/README-RU.md and docs/README-EN.md.

== Installation ==

1. Upload the plugin ZIP via Plugins → Add New → Upload Plugin.
2. Activate the plugin.
3. Open Settings → c0dx Longread Nav.
4. Configure post types, display mode and appearance.
5. Enable navigation in the post/page metabox.
6. Mark navigation points in HTML, Gutenberg, TinyMCE or shortcode.

== Frequently Asked Questions ==

= Does it automatically collect h2/h3 headings? =

No. This is intentional. The plugin only uses explicitly marked navigation points.

= Does it require jQuery? =

No. Frontend scripts use vanilla JavaScript.

= Does it create database tables? =

No. Settings are stored via WordPress options and post meta.

= Can it work with Elementor or other builders? =

Use Source mode: Auto or JS. JS mode collects points from the final rendered DOM.

== Changelog ==

= 1.0.1 =

* Fixed generated IDs for repeated shortcode navigation points.
* Updated project metadata and licensing.
* Added synchronized public documentation.

= 1.0.0 =

Initial working release.
