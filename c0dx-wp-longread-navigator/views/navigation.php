<?php

if (!defined('ABSPATH')) {
    exit;
}

function c0dx_wln_render_nav($context, $mode, $title) {
    $classes = array('c0dx-wln-nav', 'c0dx-wln-nav--' . sanitize_html_class($context), 'c0dx-wln-nav--' . sanitize_html_class($mode));
    if ($context === 'mobile') {
        $classes[] = 'c0dx-wln-nav--mobile-mode-' . sanitize_html_class($mode);
    }
    $label = $title ?: __('Content', 'c0dx-wp-longread-navigator');
    ob_start();
    ?>
    <nav style="display:none" class="<?php echo esc_attr(implode(' ', $classes)); ?>" data-c0dx-wln-nav data-c0dx-wln-context="<?php echo esc_attr($context); ?>" data-c0dx-wln-mode="<?php echo esc_attr($mode); ?>" aria-label="<?php echo esc_attr($label); ?>">
        <button class="c0dx-wln-nav__toggle" type="button" aria-expanded="false">
            <span class="c0dx-wln-nav__toggle-text"><?php echo esc_html($label); ?></span>
            <span class="c0dx-wln-nav__toggle-icon" aria-hidden="true"></span>
        </button>
        <div class="c0dx-wln-nav__inner">
            <div class="c0dx-wln-nav__title"><?php echo esc_html($label); ?></div>
            <ol class="c0dx-wln-nav__list" data-c0dx-wln-list>
            </ol>
        </div>
    </nav>
    <?php
    return ob_get_clean();
}
