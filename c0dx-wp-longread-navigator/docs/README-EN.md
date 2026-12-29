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

**Desktop** offers placement before the content, after the first paragraph, after the content, fixed on the left or right, manual placement or no automatic panel. If there is no paragraph, the inside option inserts the panel at the start. **Mobile** offers a sticky dropdown, a floating panel or no automatic panel.

To place both panels yourself, set desktop placement to manual and disable automatic mobile output. Insert these shortcodes where you want the panels.

```text
[c0dx_wln_nav title="Walking route"]
[c0dx_wln_nav context="mobile" mode="dropdown"]
```

`[c0dx_wln_nav]` uses the desktop context and the article’s resolved title. For a floating mobile panel, use `mode="floating"` with `context="mobile"`. A panel shortcode in the article suppresses automatic desktop insertion. Automatic mobile output is independent and can otherwise produce a second mobile panel. The optional `post_id` must match the current publication.

## Saving and styling

Switch tabs without reloading. The save bar tracks changes across both tabs. If a request fails, keep the page open and retry. **Description and examples** opens the built-in guide. Resetting global settings restores both tabs, including the default retention policy. Individual article settings stay intact.

Under **General**, set smooth scrolling, active section highlighting, URL updates on click or scroll and automatic closing of the mobile panel after a jump. Under **Appearance**, adjust width, padding, corner radius, font size, stacking order, colors, panel title and label length. Shortening labels leaves the original headings intact.

For a small adjustment, keep the plugin stylesheet enabled and add a rule to the theme. The built-in styles use the same indentation for levels 4–6. This example separates the last two levels.

```css
.c0dx-wln-nav .c0dx-wln-nav__item--level-5 { padding-left: 56px; }
.c0dx-wln-nav .c0dx-wln-nav__item--level-6 { padding-left: 70px; }
```

Turning off plugin CSS also removes its inline style variables, responsive rules and scroll margins. Supply your own styles for desktop, mobile and the open state. JavaScript still builds the links.

## Troubleshooting

**No panel.** Check activation, the current device’s display mode and the marker class. Open the individual article, rather than an archive or feed. JavaScript reads marked elements in document order when the page initializes. The main article must pass through WordPress’s `the_content` filter. A builder that replaces this output, a filter that removes the boundary templates or content added after initialization can leave the list empty. Headers, footers and sidebars outside the article are excluded.

**The panel disappears or covers text.** With the bundled CSS, fixed side panels appear above 1300 px. Mobile panels appear at 991 px and below. Between 992 and 1300 px, a fixed desktop panel and its mobile counterpart are both hidden. Choose placement before, inside or after the article for continuous desktop coverage. On wide screens, check that the side margin fits the panel plus its 24 px inset.

**A fixed header covers the target.** Adjust desktop and mobile offsets separately under **General**. Defaults are 120 and 80 px. The WordPress admin bar can be counted separately.

**The editor count differs from the page.** Diagnostics inspect saved HTML and shortcodes without running them. They flag missing and duplicate IDs, empty labels and long titles. Check the rendered article for dynamic content and ID conflicts elsewhere on the page.

## Updates and data

Use **Check for updates** under **General** or in the plugin list. WordPress contacts the [GitHub Releases API](https://api.github.com/repos/c0dx-dev/wp-longread-navigator/releases/latest) from the server. The updater checks the latest stable release for compatibility and the expected ZIP and verifies its SHA-256 digest during installation. Drafts and prereleases are skipped. The check does not send article text or plugin settings. If no suitable release is available, you can still upload the plugin ZIP and replace the installed copy.

**Deactivation keeps your data.** Deletion also retains global and per-article settings by default. To erase them, enable and save the deletion option under **General** before deleting the plugin through WordPress. In Multisite, each site’s choice applies separately. Article text, anchors and shortcodes remain. Remove or replace shortcodes before permanent removal to avoid showing their raw text.
