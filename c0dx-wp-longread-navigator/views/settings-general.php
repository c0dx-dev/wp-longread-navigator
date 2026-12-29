<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="c0dx-wln-grid">
    <div>
        <section class="card c0dx-wln-card">
            <h2><?php esc_html_e('Activation', 'c0dx-wp-longread-navigator'); ?></h2>
            <?php c0dx_wln_select_row('default_state', __('Default state', 'c0dx-wp-longread-navigator'), $options, array(
                'manual' => __('Manual: enable per post', 'c0dx-wp-longread-navigator'),
                'auto' => __('Automatic: enabled for selected post types', 'c0dx-wp-longread-navigator'),
            ), __('A publication can override this setting. Manual mode also permits explicit placement using the navigation shortcode.', 'c0dx-wp-longread-navigator')); ?>
            <fieldset class="c0dx-wln-field">
                <legend><?php esc_html_e('Post types', 'c0dx-wp-longread-navigator'); ?></legend>
                <div class="c0dx-wln-types">
                <?php foreach ($post_types as $post_type) : ?>
                    <label class="c0dx-wln-check"><input type="checkbox" name="<?php echo esc_attr(C0DX_WLN_OPTION); ?>[enabled_post_types][]" value="<?php echo esc_attr($post_type->name); ?>" <?php checked(in_array($post_type->name, $options['enabled_post_types'], true)); ?>> <?php echo esc_html($post_type->labels->name); ?> <code><?php echo esc_html($post_type->name); ?></code></label>
                <?php endforeach; ?>
                </div>
                <p class="description"><?php esc_html_e('Navigation is available only for the selected public post types.', 'c0dx-wp-longread-navigator'); ?></p>
            </fieldset>
        </section>
        <section class="card c0dx-wln-card">
        <h2><?php esc_html_e('Behavior', 'c0dx-wp-longread-navigator'); ?></h2>
<?php c0dx_wln_checkbox_row('enable_levels', __('Navigation levels (experimental)', 'c0dx-wp-longread-navigator'), $options,
                __('Use explicitly marked levels from 1 to 6. Heading tags do not determine the navigation level.', 'c0dx-wp-longread-navigator')); ?>
        <hr>
        <?php c0dx_wln_checkbox_row('smooth_scroll', __('Smooth scrolling', 'c0dx-wp-longread-navigator'), $options); ?>
        <?php c0dx_wln_checkbox_row('highlight_active', __('Highlight active section', 'c0dx-wp-longread-navigator'), $options); ?>
        <?php c0dx_wln_checkbox_row('update_hash_click', __('Update URL hash on click', 'c0dx-wp-longread-navigator'), $options,
            __('Use the section anchor in the URL when a navigation link is clicked.', 'c0dx-wp-longread-navigator')); ?>
        <?php c0dx_wln_checkbox_row('update_hash_scroll', __('Update URL hash on scroll', 'c0dx-wp-longread-navigator'), $options,
            __('Update the URL fragment automatically while scrolling through sections.', 'c0dx-wp-longread-navigator')); ?>
        <?php c0dx_wln_checkbox_row('close_mobile_click', __('Close mobile panel after click', 'c0dx-wp-longread-navigator'), $options); ?>
        <?php c0dx_wln_checkbox_row('include_admin_bar', __('Add WordPress admin bar height to offset', 'c0dx-wp-longread-navigator'), $options); ?>
        <hr>
        <?php c0dx_wln_number_row('scroll_offset', __('Desktop scroll offset', 'c0dx-wp-longread-navigator'), $options, 0, 500, 'px',
            __('Distance from the top of the viewport when navigating to a section. Account for a fixed site header.', 'c0dx-wp-longread-navigator')); ?>
        <?php c0dx_wln_number_row('mobile_scroll_offset', __('Mobile scroll offset', 'c0dx-wp-longread-navigator'), $options, 0, 500, 'px'); ?>
    </section>
        <section class="card c0dx-wln-card">
            <h2><?php esc_html_e('Data retention', 'c0dx-wp-longread-navigator'); ?></h2>
            <?php c0dx_wln_checkbox_row('purge_on_uninstall', __('Delete plugin data when uninstalling the plugin', 'c0dx-wp-longread-navigator'), $options,
                __('By default, settings and per-post navigation settings are retained for reinstallation. Enabling this option permanently removes them on uninstall. Deactivation always retains data. Publication content, markup, anchors and shortcodes are never changed by uninstall.', 'c0dx-wp-longread-navigator')); ?>
        </section>
    </div>
    <div>
        <?php C0DX_WLN_Updater::render_status(); ?>
        <section class="card c0dx-wln-card">
                <h2><?php esc_html_e('Reset settings', 'c0dx-wp-longread-navigator'); ?></h2>
                <p><?php esc_html_e('Restores all global settings, including appearance and the data retention option. Individual publication settings and content are not changed.', 'c0dx-wp-longread-navigator'); ?></p>
                <div class="c0dx-wln-card-bottom">
                    <button class="button" type="submit" form="c0dx-wln-reset"><?php esc_html_e('Reset to defaults', 'c0dx-wp-longread-navigator'); ?></button>
                </div>
            </section>
    </div>
</div>
