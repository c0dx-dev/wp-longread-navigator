<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<button type="button" class="button" id="c0dx-wln-guide" aria-haspopup="dialog" aria-controls="c0dx-wln-dialog"><?php esc_html_e('Description and examples', 'c0dx-wp-longread-navigator'); ?></button>
<dialog class="c0dx-wln-help" id="c0dx-wln-dialog" aria-labelledby="c0dx-wln-guide-title">
    <div class="c0dx-wln-modal-head">
        <h2 id="c0dx-wln-guide-title"><?php esc_html_e('Description and examples', 'c0dx-wp-longread-navigator'); ?></h2>
        <button type="button" class="button-link" aria-label="<?php esc_attr_e('Close', 'c0dx-wp-longread-navigator'); ?>">×</button>
    </div>
    <div class="c0dx-wln-modal-body" tabindex="0">
        <h2><?php esc_html_e('How navigation works', 'c0dx-wp-longread-navigator'); ?></h2>
        <p><?php esc_html_e('Select the supported post types and enable navigation globally or for an individual publication. Only explicitly marked elements inside the current publication are collected, in their actual page order. Ordinary headings are ignored. If no valid points are found, the panel stays hidden.', 'c0dx-wp-longread-navigator'); ?></p>
        <h3><?php esc_html_e('HTML markup', 'c0dx-wp-longread-navigator'); ?></h3>
        <p><?php esc_html_e('Add the navigation class to a heading or another element. Use a unique explicit ID for permanent links; if the ID is omitted, the script generates one when building the panel. A short label and a level are optional.', 'c0dx-wp-longread-navigator'); ?></p>
        <pre><code><?php echo esc_html('<h2 class="c0dx-wln-point" id="overview">' . __('Overview', 'c0dx-wp-longread-navigator') . '</h2>' . "\n" . '<h3 class="c0dx-wln-point" id="details" data-nav-title="' . __('Details', 'c0dx-wp-longread-navigator') . '" data-nav-level="2">' . __('Detailed description', 'c0dx-wp-longread-navigator') . '</h3>'); ?></code></pre>
        <p><?php esc_html_e('Manual IDs are never renamed. If IDs are duplicated, only the first valid DOM target can be included. Automatically generated IDs avoid existing IDs. Heading tags do not automatically set the navigation hierarchy; enable levels and mark them explicitly.', 'c0dx-wp-longread-navigator'); ?></p>
        <h3><?php esc_html_e('Shortcodes', 'c0dx-wp-longread-navigator'); ?></h3>
        <p><?php esc_html_e('Mark a point without writing HTML:', 'c0dx-wp-longread-navigator'); ?></p>
        <pre><code><?php echo esc_html('[c0dx_wln_point id="overview" tag="h2" title="' . __('Overview', 'c0dx-wp-longread-navigator') . '"]' . __('Section heading', 'c0dx-wp-longread-navigator') . '[/c0dx_wln_point]'); ?></code></pre>
        <p><?php esc_html_e('Place the panel manually. For explicit mobile placement, use the context parameter. Points are still collected only from the current publication. Manual placement does not override an explicitly disabled publication.', 'c0dx-wp-longread-navigator'); ?></p>
        <pre><code><?php echo esc_html("[c0dx_wln_nav]\n[c0dx_wln_nav context=\"mobile\" mode=\"dropdown\"]"); ?></code></pre>
        <h3><?php esc_html_e('Editors', 'c0dx-wp-longread-navigator'); ?></h3>
        <p><?php esc_html_e('In the block editor, select a Heading block and open the Longread navigation controls. In the classic editor, use the Nav point button on the toolbar. You may also add the markup directly in an HTML editor.', 'c0dx-wp-longread-navigator'); ?></p>
        <h3><?php esc_html_e('Individual publication settings', 'c0dx-wp-longread-navigator'); ?></h3>
        <p><?php esc_html_e('The publication settings can inherit the global defaults or override the state, desktop and mobile display, and panel title. Explicitly disabling navigation prevents both automatic and manual panel output; the publication markup is retained.', 'c0dx-wp-longread-navigator'); ?></p>
        <h3><?php esc_html_e('Appearance designer', 'c0dx-wp-longread-navigator'); ?></h3>
        <p><?php esc_html_e('Under Appearance, choose a style from the gallery and preview it on desktop and mobile. Enter colors as HEX or RGBA. Backgrounds and borders also support gradients.', 'c0dx-wp-longread-navigator'); ?></p>
        <p><?php esc_html_e('For a floating button or slide-out panel, choose an icon, a label or both. Set the position separately for desktop and mobile.', 'c0dx-wp-longread-navigator'); ?></p>
        <p><?php esc_html_e('Use Save as style to add a design to My styles. Click Save settings to apply changes to the site and save the library. Resetting global settings clears the library.', 'c0dx-wp-longread-navigator'); ?></p>

        <h3><?php esc_html_e('Diagnostics', 'c0dx-wp-longread-navigator'); ?></h3>
        <p><?php esc_html_e('The editor diagnostics inspect saved HTML and point shortcodes without executing them. Counts are estimates: dynamic content, other page elements and the final DOM may change the result. Inspect the published page to verify the actual panel and links.', 'c0dx-wp-longread-navigator'); ?></p>
    </div>
    <div class="c0dx-wln-modal-foot"><button type="button" class="button"><?php esc_html_e('Close', 'c0dx-wp-longread-navigator'); ?></button></div>
</dialog>
