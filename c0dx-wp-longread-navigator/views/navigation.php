<?php

if (!defined('ABSPATH')) {
    exit;
}

function c0dx_wln_render_nav($points, $context, $mode, $title, $allow_empty, $config) {
    if (empty($points) && !$allow_empty) {
        return '';
    }
    $classes = array('c0dx-wln-nav', 'c0dx-wln-nav--' . sanitize_html_class($context), 'c0dx-wln-nav--' . sanitize_html_class($mode));
    if ($context === 'mobile') {
        $classes[] = 'c0dx-wln-nav--mobile-mode-' . sanitize_html_class($mode);
    }
    $label = $title ?: __('Content', 'c0dx-wp-longread-navigator');
    ob_start();
    ?>
    <nav class="<?php echo esc_attr(implode(' ', $classes)); ?>" data-c0dx-wln-nav data-c0dx-wln-context="<?php echo esc_attr($context); ?>" data-c0dx-wln-mode="<?php echo esc_attr($mode); ?>" aria-label="<?php echo esc_attr($label); ?>">
        <button class="c0dx-wln-nav__toggle" type="button" aria-expanded="false">
            <span class="c0dx-wln-nav__toggle-text"><?php echo esc_html($label); ?></span>
            <span class="c0dx-wln-nav__toggle-icon" aria-hidden="true"></span>
        </button>
        <div class="c0dx-wln-nav__inner">
            <div class="c0dx-wln-nav__title"><?php echo esc_html($label); ?></div>
            <ol class="c0dx-wln-nav__list" data-c0dx-wln-list>
                <?php foreach ($points as $point) : ?>
                    <?php c0dx_wln_render_nav_item($point, $config); ?>
                <?php endforeach; ?>
            </ol>
        </div>
    </nav>
    <?php
    return ob_get_clean();
}

function c0dx_wln_render_nav_item($point, $config) {
    $level = max(1, min(6, absint($point['level'] ?? 1)));
    $title = (string) ($point['title'] ?? '');
    $display_title = c0dx_wln_maybe_truncate_title($title, $config);
    ?>
    <li class="c0dx-wln-nav__item c0dx-wln-nav__item--level-<?php echo esc_attr($level); ?>" data-c0dx-wln-target="<?php echo esc_attr($point['id']); ?>">
        <a class="c0dx-wln-nav__link" href="#<?php echo esc_attr($point['id']); ?>" title="<?php echo esc_attr($title); ?>"><?php echo esc_html($display_title); ?></a>
    </li>
    <?php
}

function c0dx_wln_maybe_truncate_title($title, $config) {
    if (empty($config['truncate_items'])) {
        return $title;
    }
    $max = absint($config['max_title_length'] ?? 70);
    if ($max <= 0) {
        return $title;
    }
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        return mb_strlen($title) > $max ? mb_substr($title, 0, $max - 1) . '…' : $title;
    }
    return strlen($title) > $max ? substr($title, 0, $max - 1) . '…' : $title;
}
