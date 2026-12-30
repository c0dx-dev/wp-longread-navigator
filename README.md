# c0dx: WP Longread Navigator

[Русская версия](README.ru.md)

WP Longread Navigator adds an interactive table of contents to WordPress articles so readers can jump between sections.

[User guide](c0dx-wp-longread-navigator/docs/README-EN.md) · [Changelog](CHANGELOG.md)

Version **2.1.0** · [Releases](https://github.com/c0dx-dev/wp-longread-navigator/releases)

## How it works

The table of contents lists the sections selected by the author. As readers scroll, the panel highlights the current section.

Each section can have a shorter label in the panel. For example, the table of contents for an email setup guide might list only the main steps. A heading such as “How to check that the form sends email” can appear as “Test the form” in the panel.

The headings in the article stay intact. The table of contents follows the order of the sections in the article.

## Features

- Navigation can be enabled for individual articles or automatically for selected post types.
- Authors can mark sections in the WordPress block editor, the Classic Editor, HTML or shortcodes. They can also assign levels to distinguish sections from subsections.
- The panel can highlight the current section, scroll smoothly to a heading and update the URL when a reader follows a link or scrolls through the article. Scroll offsets account for fixed headers.
- Desktop and mobile placement are independent. The panel title and placement can be overridden for individual articles.
- Choose from eight styles in light and dark color schemes. Adjust markers, font size, colors and spacing, preview the result on a sample article and save your own styles in the library.
- A floating button or a slide-out panel lets readers open the table of contents on demand. The button can display an icon, a label or both.
- Editor diagnostics flag missing or duplicate anchor IDs, empty labels and long titles.
- The settings and built-in guide are available in English and Russian.

## System requirements

WP Longread Navigator requires WordPress 6.0 or later and PHP 7.4 or later. The reader’s browser must have JavaScript enabled. The plugin uses WordPress options and post metadata and creates no additional database tables.

## Installation and setup

The installable package is `c0dx-wp-longread-navigator.zip` under **Assets** in the [release](https://github.com/c0dx-dev/wp-longread-navigator/releases). GitHub’s automatically generated **Source code** archives contain the entire repository and are unsuitable for installation through WordPress.

1. In WordPress, open **Plugins → Add New Plugin → Upload Plugin**, select the ZIP file, install the plugin and activate it.
2. Open **c0dx Longread Nav → General**. Select the post types that should support navigation. Posts and pages are selected by default.
3. To enable navigation for individual articles, keep **Default state** set to **Manual: enable per post**.
4. Choose desktop and mobile placement under **Appearance**. Click **Save settings** to save changes on both tabs.
5. In the article editor, find **c0dx: WP Longread Navigator** and set **State** to **Enabled**. Mark the sections, save the article and check the links on the site.

## Selecting sections

In the block editor, select a **Heading** block, open **Longread navigation** and check **Add this heading to longread navigation**. In the Classic Editor, use **Nav point** on the toolbar.

In HTML, the class `c0dx-wln-point` includes an element in the table of contents. The optional `data-nav-title` attribute supplies a shorter label.

```html
<h2 class="c0dx-wln-point" id="mail-test" data-nav-title="Test the form">
  How to check that the form sends email
</h2>
```

For a permanent link such as `#mail-test`, assign a unique ID. If the ID is missing, the browser generates one from the label. An automatically generated ID may change when the label changes.

**Description and examples** in the settings header opens the built-in guide with HTML and shortcode examples.

## Placement and limitations

On desktop the panel can appear before the article, after the first paragraph, after the article or fixed on either side. The shortcode `[c0dx_wln_nav]` places it manually. Mobile layouts support a dropdown. The floating button and slide-out panel are available on both desktop and mobile.

Mobile settings apply at viewport widths up to 991 px. A fixed side panel needs room beside the article. From 992 to 1300 px, the designer styles move a fixed panel to the start of the article. Upgrading from 2.0.0 retains the previous appearance until you select or edit a style.

The plugin looks for sections only in the current publication’s main content. Themes and page builders must preserve the output of the WordPress `the_content` filter. Sections added after the navigation script initializes may be missing from the list.

## Updates and privacy

WordPress checks [GitHub Releases](https://github.com/c0dx-dev/wp-longread-navigator/releases) for stable updates. **Check for updates** is available in the plugin settings and on the Plugins screen. WordPress installs compatible updates after the plugin verifies the package checksum. Manual updates replace the installed copy using the new ZIP file.

The table of contents is built in the reader’s browser. Update checks require outbound HTTPS access to GitHub and do not send article text or plugin settings.

## Uninstalling

Deactivation preserves all settings. Uninstalling also keeps global and per-article settings by default. To remove them, enable **Delete plugin data when uninstalling the plugin** under **General** and save before uninstalling. Article content, anchors and shortcodes remain. Remove unused shortcodes from the articles manually.

## Feedback

Bug reports and suggestions are welcome in [GitHub Issues](https://github.com/c0dx-dev/wp-longread-navigator/issues). See [Contributing](CONTRIBUTING.md) for reporting guidelines and the [security policy](https://github.com/c0dx-dev/wp-longread-navigator/blob/main/SECURITY.md) for reporting vulnerabilities.

## License

WP Longread Navigator is distributed under the [GNU General Public License, version 3 only (GPL-3.0-only)](https://github.com/c0dx-dev/wp-longread-navigator/blob/main/LICENSE) without warranty to the extent permitted by law.

The updater and parts of the administration interface use code adapted from TGNotify. Original MIT notices are included in [THIRD-PARTY.txt](c0dx-wp-longread-navigator/THIRD-PARTY.txt).

Developed by [c0dx](https://c0dx.ru/).
