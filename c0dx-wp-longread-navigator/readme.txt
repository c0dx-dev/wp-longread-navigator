=== c0dx: WP Longread Navigator ===
Contributors: c0dx-dev
Tags: longread, navigation, anchors, table of contents, gutenberg
Requires at least: 6.0
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 2.1.0
License: GPL-3.0-only
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Controlled navigation panel for long WordPress articles based on manually marked anchors.

== Description ==

Choose which sections appear in the table of contents for each article. Add the c0dx-wln-point class to a heading or another element, mark a Heading block in the block editor, use the Classic Editor toolbar or insert a shortcode.

Example:

[c0dx_wln_point id="route" title="Route" tag="h2"]Walking route through the city[/c0dx_wln_point]

JavaScript builds the list from marked elements in the current article. Set a unique ID for a permanent link. Missing IDs are generated in the browser. The plugin skips a marked element if another element already owns its ID earlier in the document.

* Choose desktop and mobile placement independently.
* Preview eight styles, save custom designs and configure a floating button or slide-out panel.
* Adjust colors, spacing, labels and scroll offsets.
* Highlight the active section and control URL updates.
* Override global settings per article and check saved markup in the editor.

See docs/README-EN.md and docs/README-RU.md for examples and troubleshooting.

== Installation ==

1. Upload c0dx-wp-longread-navigator.zip via Plugins → Add New → Upload Plugin and activate it.
2. Open Longread Navigator → General and choose the supported post types and activation policy.
3. Choose panel placement under Appearance. Save settings once for both tabs.
4. In manual activation mode, enable navigation for the article or place [c0dx_wln_nav] in its content.
5. Mark sections, save the article and open it on the site.

== Frequently Asked Questions ==

= Why is a heading missing? =

Only marked elements in the main article are included. Check the marker class and look for duplicate IDs on the rendered page.

= Can I use a page builder? =

The builder must preserve the main WordPress content boundaries and render marked elements before the navigation script initializes.

= Can I use my own styles? =

Yes. Disable plugin CSS under Appearance if your theme supplies all layout and responsive styles. JavaScript is still required.

= What happens when I delete the plugin? =

Deactivation preserves data. Deletion retains global and individual settings by default. To remove them, save the cleanup option under General before uninstalling. Each site in a network has its own choice. Post content and shortcodes remain.

== External services ==

WordPress requests stable update information from https://api.github.com/repos/c0dx-dev/wp-longread-navigator/releases/latest and downloads the ZIP from GitHub Releases when installing an update. Update checks do not send article text or plugin settings. The frontend builds navigation in the browser without contacting GitHub.

GitHub terms: https://docs.github.com/en/site-policy/github-terms/github-terms-of-service
GitHub privacy: https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement

== Changelog ==

= 2.1.0 =

* Preview eight table of contents styles in light and dark schemes. Customize list markers, spacing, colors, opacity and gradients for backgrounds and borders.
* Save and reuse named styles, including button appearance, without changing panel placement or title.
* Open navigation with a floating button or a slide-out panel on desktop and mobile. Choose an icon from the built-in set or the WordPress media library and add a horizontal or vertical label.
* Keep the existing appearance on upgrade. With a designer style applied, fixed side panels appear before the article at viewport widths from 992 to 1300 px.

= 2.0.0 =

* Build the table of contents from marked elements in the current article and skip conflicting anchors.
* Replace the source selector with a single JavaScript implementation.
* Save both settings tabs together and open documentation from the settings header.
* Retain global and per-article settings on uninstall unless cleanup is explicitly enabled.
* Support stable updates through WordPress using verified GitHub release packages.
* Distribute the plugin under GPL-3.0-only with the original MIT notices.

= 1.1.1 =

* Excluded repeated manual IDs from navigation after the first occurrence.
* Added the concrete repeated IDs to post diagnostics.
* Applied the same duplicate handling in PHP and JavaScript source modes.

= 1.1.0 =

* Scoped admin CSS and Gutenberg assets to relevant screens and enabled post types.
* Added a top-level admin menu and Plugins-screen Settings link.
* Added uninstall cleanup for options and post metadata.
* Standardized localizable PHP, Gutenberg, TinyMCE and frontend fallback strings.
* Added aria-current="location" to the active navigation link.

= 1.0.1 =

* Fixed generated IDs for repeated shortcode navigation points.
* Updated project metadata and licensing.
* Added synchronized public documentation.

= 1.0.0 =

Initial working release.
