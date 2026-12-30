# c0dx: WP Longread Navigator

[По-русски](README-RU.md)

## Add a table of contents to one article

1. Install `c0dx-wp-longread-navigator.zip` via **Plugins → Add New → Upload Plugin** and activate it. Requirements are WordPress 6.0+, PHP 7.4+ and a browser with JavaScript enabled.
2. Open **Longread Navigator** in the admin menu or **Settings** in the plugin list. Under **General**, select the post type and choose manual activation. Posts and pages are selected on a fresh install.
3. Under **Appearance**, choose placement before the content on desktop and a dropdown on mobile. Click **Save settings** once for both tabs.
4. Enable navigation in the article’s settings. Paste this example into a Custom HTML block and save the article.

```html
<h2 class="c0dx-wln-point" id="route">Route</h2>
<p>Start at the station.</p>
<h3>At the station</h3>
<p>Take the north exit.</p>
<h3 class="c0dx-wln-point" id="museum" data-nav-title="Museum" data-nav-level="2">How to reach the museum</h3>
```

Open the article on the site. The panel should contain **Route** and **Museum**. The unmarked heading stays in the text. Enable experimental levels under **General** to indent the second item.

## Mark a section

- **Block editor** — select a standard Heading block. Open **Longread navigation** in the block settings, include the heading and optionally set an anchor, a short label and a level.
- **Classic Editor** — place the cursor in a heading and use **Nav point** in the TinyMCE toolbar.
- **HTML or page builder** — add `c0dx-wln-point` to the element’s existing classes. In a CSS class field enter it without a leading dot. In an ID field omit the `#`. An ID alone does not include an element.
- **Shortcode** — use the following in a Shortcode block as an alternative to the museum heading above.

```text
[c0dx_wln_point id="museum" title="Museum" level="2" tag="h3"]How to reach the museum[/c0dx_wln_point]
```

`tag` defaults to `h2` and accepts `h1`–`h6`, `div`, `section` and `span`. The body supplies the visible text. `title` or `data-nav-title` overrides only the panel label. For a container with a lot of text, give it a short label.

With levels enabled, `level` or `data-nav-level` sets the level from 1 to 6. The default is 1. Heading tags do not determine the level. With levels off, all items appear at the same depth.

## Anchors and permanent links

Use a unique ID such as `museum` for links you share. A URL ending in `#museum` keeps working when the heading changes. If several elements have the same ID, only the first element in the entire document can be a target. If that element is outside the article, the marked duplicate is skipped. Fix duplicates in the markup.

Without an ID, the browser generates one from the label, for example `c0dx-wln-museum`, and adds `-2`, `-3` and so on to avoid collisions. Generated IDs exist on the rendered page only and may change when you edit or reorder sections.

## Activation and placement

| Setting | Result |
| --- | --- |
| Post type excluded or article explicitly disabled | No panel, even with a shortcode. |
| Manual activation, article inherits the default | Enable the article individually or place a panel with a shortcode. |
| Automatic activation or article explicitly enabled | The selected display modes apply when there are marked sections. |
| Per-article overrides | Desktop and mobile placement inherit independently. An empty article panel title uses the global title. |

**Desktop** offers placement before the content, after the first paragraph, after the content, fixed on the left or right, manual placement or no automatic panel. If there is no paragraph, the inside option inserts the panel at the start. **Mobile** offers a sticky dropdown or no automatic panel. Both devices also support a floating button and a slide-out panel. The panel opens over the page.

To place both panels yourself, set desktop placement to manual and disable automatic mobile output. Insert these shortcodes where you want the panels.

```text
[c0dx_wln_nav title="Walking route"]
[c0dx_wln_nav context="mobile" mode="dropdown"]
```

`[c0dx_wln_nav]` uses the desktop context and the article’s resolved title. For a floating mobile panel, use `mode="floating"` with `context="mobile"`. A panel shortcode in the article suppresses automatic desktop insertion. Automatic mobile output is independent and can otherwise produce a second mobile panel. The optional `post_id` must match the current publication.

## Saving and styling

Switch tabs without reloading. The save bar tracks changes across both tabs. If a request fails, keep the page open and retry. **Description and examples** opens the built-in guide. Resetting global settings restores both tabs, including the default retention policy. Individual article settings stay intact.

Under **General**, set smooth scrolling, active section highlighting, URL updates on click or scroll and automatic closing of the mobile panel after a jump. Under **Appearance**, adjust width, padding, corner radius, font size, stacking order, colors, panel title and label length. Shortening labels leaves the original headings intact.

### Appearance designer

1. Under **Appearance**, open **Style gallery**. Compare the light and dark schemes, then select a style card. All eight examples highlight the same section.
2. Switch between desktop and mobile in **Preview**. Click **Scroll** or choose a section in the table of contents. The sample uses two levels. To use them in an article, enable navigation levels under **General** and assign levels to the marked sections.
3. Choose list markers. Continuous numbering counts all items in order. Numbering by level labels subsections as 3.1, 3.2 and 3.3, for example.
4. Enter a HEX or RGBA color such as `#156ac0` or `rgba(21, 106, 192, 0.6)`. Click the swatch to open the palette and adjust opacity. Backgrounds and borders also support linear gradients with two or three colors and a custom angle.
5. Click **Save settings** to apply the changes to the site.

### Open button

Under **Placement**, choose **Floating button** or **Slide-out panel**. Set the side and vertical position independently for desktop and mobile. Use 0% for the top, 50% for the middle and 100% for the bottom. The floating button also supports corner shortcuts and an edge offset.

Under **Open button**, choose one of eight icons or an image from the media library. Show an icon, a label or both. An empty label uses the panel title. Choose horizontal or vertical text.

### Style library

Click **Save as style**, enter a name and click **Save**. Use **My styles** to apply, update, rename or delete a style. Click **Save settings** to persist library changes.

Styles include the list and button appearance. Applying a style preserves placement and the panel title. The style applies across the site. Resetting global settings also clears the style library.

### Theme styles

For small changes, add a rule to the theme. This example italicizes the active item.

```css
.c0dx-wln-nav .c0dx-wln-nav__item.is-active > .c0dx-wln-nav__link .wln-label { font-style: italic; }
```

Turning off plugin CSS also removes its inline style variables, responsive rules and scroll margins. Supply your own styles for desktop, mobile and the open state. JavaScript still builds the links.

## Troubleshooting

**No panel.** Check activation, the current device’s display mode and the marker class. Open the individual article, rather than an archive or feed. JavaScript reads marked elements in document order when the page initializes. The main article must pass through WordPress’s `the_content` filter. A builder that replaces this output, a filter that removes the boundary templates or content added after initialization can leave the list empty. Headers, footers and sidebars outside the article are excluded.

**The panel disappears or covers text.** Mobile settings apply up to 991 px. From 992 to 1300 px, the original 2.0.0 layout hides fixed side panels. Select a designer style and save settings to show the panel before the article at these widths. On wider screens, leave space for the panel and its 24 px inset or use the slide-out panel.

**A fixed header covers the target.** Adjust desktop and mobile offsets separately under **General**. Defaults are 120 and 80 px. The WordPress admin bar can be counted separately.

**The editor count differs from the page.** Diagnostics inspect saved HTML and shortcodes without running them. They flag missing and duplicate IDs, empty labels and long titles. Check the rendered article for dynamic content and ID conflicts elsewhere on the page.

## Updates and data

Use **Check for updates** under **General** or in the plugin list. WordPress contacts the [GitHub Releases API](https://api.github.com/repos/c0dx-dev/wp-longread-navigator/releases/latest) from the server. The updater checks the latest stable release for compatibility and the expected ZIP and verifies its SHA-256 digest during installation. Drafts and prereleases are skipped. The check does not send article text or plugin settings. If no suitable release is available, you can still upload the plugin ZIP and replace the installed copy.

**Deactivation keeps your data.** Deletion also retains global and per-article settings by default. To erase them, enable and save the deletion option under **General** before deleting the plugin through WordPress. In Multisite, each site’s choice applies separately. Article text, anchors and shortcodes remain. Remove or replace shortcodes before permanent removal to avoid showing their raw text.
