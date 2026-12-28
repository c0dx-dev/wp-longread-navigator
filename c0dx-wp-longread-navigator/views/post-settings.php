<?php

if (!defined('ABSPATH')) {
    exit;
}

    ?>
    <p><label for="c0dx_wln_state"><strong><?php echo esc_html__('State', 'c0dx-wp-longread-navigator'); ?></strong></label></p>
    <?php c0dx_wln_select('c0dx_wln_state', $state, array(
        'inherit' => __('Use global default', 'c0dx-wp-longread-navigator'),
        'enabled' => __('Enabled', 'c0dx-wp-longread-navigator'),
        'disabled' => __('Disabled', 'c0dx-wp-longread-navigator'),
    )); ?>

    <p><label for="c0dx_wln_display"><strong><?php echo esc_html__('Desktop display', 'c0dx-wp-longread-navigator'); ?></strong></label></p>
    <?php c0dx_wln_select('c0dx_wln_display', $display, c0dx_wln_display_labels(true)); ?>

    <p><label for="c0dx_wln_mobile"><strong><?php echo esc_html__('Mobile display', 'c0dx-wp-longread-navigator'); ?></strong></label></p>
    <?php c0dx_wln_select('c0dx_wln_mobile', $mobile, c0dx_wln_mobile_labels(true)); ?>

    <p><label for="c0dx_wln_source"><strong><?php echo esc_html__('Source mode', 'c0dx-wp-longread-navigator'); ?></strong></label></p>
    <?php c0dx_wln_select('c0dx_wln_source', $source, array(
        'inherit' => __('Use global setting', 'c0dx-wp-longread-navigator'),
        'auto' => __('Auto', 'c0dx-wp-longread-navigator'),
        'php' => __('PHP only', 'c0dx-wp-longread-navigator'),
        'js' => __('JS only', 'c0dx-wp-longread-navigator'),
    )); ?>

    <p><label for="c0dx_wln_title"><strong><?php echo esc_html__('Panel title override', 'c0dx-wp-longread-navigator'); ?></strong></label></p>
    <input type="text" class="widefat" name="c0dx_wln_title" id="c0dx_wln_title" value="<?php echo esc_attr($title); ?>" placeholder="<?php echo esc_attr($options['nav_title']); ?>">

    <hr>
    <p><strong><?php echo esc_html__('Diagnostics based on saved content', 'c0dx-wp-longread-navigator'); ?></strong></p>
    <ul class="c0dx-wln-diagnostics">
        <li><?php echo esc_html__('Navigation points:', 'c0dx-wp-longread-navigator'); ?> <strong><?php echo esc_html(count($diagnostics['points'])); ?></strong></li>
        <li><?php echo esc_html__('Without ID:', 'c0dx-wp-longread-navigator'); ?> <strong><?php echo esc_html($diagnostics['diagnostics']['missing_id']); ?></strong></li>
        <li><?php echo esc_html__('Auto-generated ID:', 'c0dx-wp-longread-navigator'); ?> <strong><?php echo esc_html($diagnostics['diagnostics']['generated_id']); ?></strong></li>
        <li>
            <?php echo esc_html__('Duplicate manual IDs excluded from navigation:', 'c0dx-wp-longread-navigator'); ?>
            <strong><?php echo esc_html($diagnostics['diagnostics']['duplicate_id']); ?></strong>
            <?php if (!empty($diagnostics['diagnostics']['duplicate_ids'])) : ?>
                <ul>
                    <?php foreach ($diagnostics['diagnostics']['duplicate_ids'] as $duplicate_id) : ?>
                        <li><code><?php echo esc_html($duplicate_id); ?></code></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </li>
        <li><?php echo esc_html__('Empty titles:', 'c0dx-wp-longread-navigator'); ?> <strong><?php echo esc_html($diagnostics['diagnostics']['empty_title']); ?></strong></li>
        <li><?php echo esc_html__('Long titles:', 'c0dx-wp-longread-navigator'); ?> <strong><?php echo esc_html($diagnostics['diagnostics']['long_title']); ?></strong></li>
    </ul>
    <p class="description"><code>class="c0dx-wln-point"</code>, <code>id="..."</code>, <code>data-nav-title="..."</code></p>
    <?php
