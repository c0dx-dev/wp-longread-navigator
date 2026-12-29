<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<input type="hidden" id="c0dx-wln-design-data" name="<?php echo esc_attr(c0dx_wln_field_name('design')); ?>" value="<?php echo esc_attr($options['design']); ?>">
<div class="c0dx-wln-grid">
    <div>
        <section class="card c0dx-wln-card">
            <h2><?php esc_html_e('Placement', 'c0dx-wp-longread-navigator'); ?></h2>
            <?php c0dx_wln_select_row('desktop_display', __('Desktop display', 'c0dx-wp-longread-navigator'), $options, c0dx_wln_display_labels(false),
                __('For a fixed side panel, make sure the theme leaves enough space beside the article.', 'c0dx-wp-longread-navigator')); ?>
            <?php c0dx_wln_select_row('mobile_display', __('Mobile display', 'c0dx-wp-longread-navigator'), $options, c0dx_wln_mobile_labels(false),
                __('Choose how the panel appears on narrow screens. Placement can also be overridden for a publication.', 'c0dx-wp-longread-navigator')); ?>
        </section>
        <section class="card c0dx-wln-card">
            <h2><?php esc_html_e('Panel title and item labels', 'c0dx-wp-longread-navigator'); ?></h2>
            <div class="c0dx-wln-field">
                <label for="c0dx-wln-nav_title"><?php esc_html_e('Navigation title', 'c0dx-wp-longread-navigator'); ?></label>
                <input id="c0dx-wln-nav_title" type="text" class="regular-text" name="<?php echo esc_attr(c0dx_wln_field_name('nav_title')); ?>" value="<?php echo esc_attr($options['nav_title']); ?>">
                <p class="description"><?php esc_html_e('The title can be overridden in individual publications.', 'c0dx-wp-longread-navigator'); ?></p>
            </div>
            <hr>
            <?php c0dx_wln_checkbox_row('truncate_items', __('Truncate long item titles', 'c0dx-wp-longread-navigator'), $options); ?>
            <?php c0dx_wln_number_row('max_title_length', __('Max item title length', 'c0dx-wp-longread-navigator'), $options, 20, 200, __('characters', 'c0dx-wp-longread-navigator'),
                __('Applies when truncation is enabled. Diagnostics also use this limit.', 'c0dx-wp-longread-navigator')); ?>
        </section>
        <section class="card c0dx-wln-card">
            <h2><?php esc_html_e('Size and spacing', 'c0dx-wp-longread-navigator'); ?></h2>
            <?php c0dx_wln_number_row('width', __('Panel width', 'c0dx-wp-longread-navigator'), $options, 180, 520, 'px'); ?>
            <?php c0dx_wln_number_row('padding', __('Padding', 'c0dx-wp-longread-navigator'), $options, 0, 80, 'px'); ?>
            <?php c0dx_wln_number_row('radius', __('Border radius', 'c0dx-wp-longread-navigator'), $options, 0, 60, 'px'); ?>
            <?php c0dx_wln_number_row('font_size', __('Font size', 'c0dx-wp-longread-navigator'), $options, 10, 24, 'px'); ?>
            <?php c0dx_wln_number_row('z_index', __('Stacking order (z-index)', 'c0dx-wp-longread-navigator'), $options, 1, 999999, '',
                __('Adjust only if the panel appears behind or above other site elements incorrectly.', 'c0dx-wp-longread-navigator')); ?>
        </section>
    </div>
    <div>
        <section class="card c0dx-wln-card">
            <h2><?php esc_html_e('Colors', 'c0dx-wp-longread-navigator'); ?></h2>
            <?php foreach (array(
                'bg_color' => __('Background', 'c0dx-wp-longread-navigator'),
                'text_color' => __('Text', 'c0dx-wp-longread-navigator'),
                'muted_color' => __('Muted text', 'c0dx-wp-longread-navigator'),
                'active_color' => __('Active item', 'c0dx-wp-longread-navigator'),
                'border_color' => __('Border', 'c0dx-wp-longread-navigator'),
            ) as $key => $label) : ?>
                <div class="c0dx-wln-field c0dx-wln-color">
                    <label for="<?php echo esc_attr(c0dx_wln_field_id($key)); ?>"><?php echo esc_html($label); ?></label>
                    <input id="<?php echo esc_attr(c0dx_wln_field_id($key)); ?>" type="color" name="<?php echo esc_attr(c0dx_wln_field_name($key)); ?>" value="<?php echo esc_attr($options[$key]); ?>">
                </div>
            <?php endforeach; ?>
        </section>
        <section class="card c0dx-wln-card">
            <h2><?php esc_html_e('Stylesheet', 'c0dx-wp-longread-navigator'); ?></h2>
            <?php c0dx_wln_checkbox_row('load_css', __('Load plugin CSS', 'c0dx-wp-longread-navigator'), $options,
                __('Disable only when supplying your own styles. The navigation script still runs.', 'c0dx-wp-longread-navigator')); ?>
        </section>
    </div>
</div>
