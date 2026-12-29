<?php
/** WordPress Settings API and rendered admin markup, using the installed package. */
if (!defined('ABSPATH') || !class_exists('WP_CLI') || DB_NAME !== 'wln_test') {
    exit(1);
}
require_once ABSPATH . 'wp-admin/includes/admin.php';

function wln_tabs_assert($ok, $case) {
    if (!$ok) {
        WP_CLI::error($case);
    }
    WP_CLI::log('OK admin tabs: ' . $case);
}

$admin = get_user_by('login', 'admin');
wp_set_current_user($admin->ID);
$sections = c0dx_wln_setting_sections();
$defaults = c0dx_wln_defaults();
$keys = array_merge($sections['general'], $sections['appearance']);
wln_tabs_assert(count($keys) === count(array_unique($keys)) && !array_diff(array_keys($defaults), $keys) &&
    !array_diff($keys, array_keys($defaults)), 'every existing setting belongs to exactly one tab');

$original = array_replace($defaults, array(
    'nav_title' => 'Saved navigation',
    'width' => 413,
    'bg_color' => '#123456',
    'desktop_display' => 'fixed_right',
    'load_css' => 0,
    'purge_on_uninstall' => 1,
    'scroll_offset' => 0,
));
update_option(C0DX_WLN_OPTION, $original);
c0dx_wln_register_settings();

// Simulate the option payload accepted by options.php after its capability and nonce checks.
$general = array_intersect_key($original, array_flip($sections['general']));
$general['_section'] = 'general';
$general['nav_title'] = 'New title';
$general['width'] = 180; // Deliberately tamper with a field from the other tab.
unset($general['purge_on_uninstall'], $general['smooth_scroll'], $general['enabled_post_types']);
update_option(C0DX_WLN_OPTION, $general);
$saved = get_option(C0DX_WLN_OPTION);
wln_tabs_assert($saved['nav_title'] === 'New title' && $saved['purge_on_uninstall'] === 0 &&
    $saved['smooth_scroll'] === 0 && $saved['enabled_post_types'] === array() && $saved['scroll_offset'] === 0,
    'general tab handles unchecked fields and zero numbers');
wln_tabs_assert(array_intersect_key($saved, array_flip($sections['appearance'])) === array_intersect_key($original, array_flip($sections['appearance'])),
    'general save preserves all appearance settings and ignores foreign fields');

$appearance = array_intersect_key($saved, array_flip($sections['appearance']));
$appearance['_section'] = 'appearance';
$appearance['width'] = '360';
$appearance['bg_color'] = '#abcdef';
$appearance['padding'] = '0';
$appearance['purge_on_uninstall'] = 1;
$appearance['nav_title'] = 'Tampered';
unset($appearance['truncate_items']);
update_option(C0DX_WLN_OPTION, $appearance);
$next = get_option(C0DX_WLN_OPTION);
wln_tabs_assert($next['width'] === 360 && $next['bg_color'] === '#abcdef' && $next['padding'] === 0 &&
    $next['truncate_items'] === 0 && $next['load_css'] === 0, 'appearance save sanitizes values and unchecked styling switches');
wln_tabs_assert(array_intersect_key($next, array_flip($sections['general'])) === array_intersect_key($saved, array_flip($sections['general'])),
    'appearance save cannot change general settings or destructive choice');
wln_tabs_assert(!array_key_exists('_section', $next), 'tab marker is not persisted');
foreach (array('help', array('general')) as $bad) {
    update_option(C0DX_WLN_OPTION, array('_section' => $bad, 'purge_on_uninstall' => 1));
    wln_tabs_assert(get_option(C0DX_WLN_OPTION) === $next, 'unknown or malformed tab does not change saved settings');
}
global $wp_settings_errors;
$wp_settings_errors = array();

// Render both real views and check field ownership, labels, nonce and accessible current tab.
foreach (array('general', 'appearance', 'unknown') as $requested) {
    $_GET['tab'] = $requested;
    $_SERVER['REQUEST_URI'] = '/wp-admin/admin.php?page=c0dx-wp-longread-navigator&tab=' . $requested;
    ob_start();
    c0dx_wln_settings_page();
    $markup = ob_get_clean();
    $dom = new DOMDocument();
    $dom->loadHTML('<!doctype html><html><head><meta charset="UTF-8"></head><body>' . $markup . '</body></html>', LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($dom);
    $expected = $requested === 'appearance' ? 'appearance' : 'general';
    $tabs = $xpath->query('//nav[contains(@class,"c0dx-wln-tabs")]/a');
    wln_tabs_assert($tabs->length === 2 && $xpath->query('//nav[contains(@class,"c0dx-wln-tabs")]/a[@aria-current="page"]')->length === 1,
        $requested . ': exactly two tabs; one current');
    $form = $dom->getElementById('c0dx-wln-settings');
    $marker = $xpath->query('.//input[@name="c0dx_wln_options[_section]"]', $form)->item(0);
    $nonce = $xpath->query('.//input[@name="_wpnonce"]', $form)->item(0);
    wln_tabs_assert($marker && $marker->getAttribute('value') === $expected && $nonce &&
        wp_verify_nonce($nonce->getAttribute('value'), 'c0dx_wln_settings-options'), $requested . ': correct tab and WordPress Settings API nonce');
    $fields = array();
    foreach ($xpath->query('.//*[@name]', $form) as $node) {
        if (preg_match('/^c0dx_wln_options\[([^\]]+)\]/', $node->getAttribute('name'), $match) && $match[1] !== '_section') {
            $fields[$match[1]] = true;
        }
    }
    wln_tabs_assert(!array_diff(array_keys($fields), $sections[$expected]) && !array_diff($sections[$expected], array_keys($fields)),
        $requested . ': only the settings for this tab are rendered');
    wln_tabs_assert($xpath->query('//details[contains(@class,"c0dx-wln-help")]')->length === 1 &&
        strpos($markup, '[c0dx_wln_point') !== false && strpos($markup, '[c0dx_wln_nav]') !== false,
        $requested . ': built-in help outside tab navigation');
    wln_tabs_assert(($xpath->query('//form[input[@name="action" and @value="c0dx_wln_reset"]]')->length === 1) === ($expected === 'general'),
        $requested . ': reset is a separate form on general tab');
    foreach ($xpath->query('.//label[@for]', $form) as $label) {
        wln_tabs_assert($dom->getElementById($label->getAttribute('for')) instanceof DOMElement, $requested . ': field label matches input');
    }
}
unset($_GET['tab']);
$subscriber = get_user_by('login', 'update_fixture_subscriber');
wp_set_current_user($subscriber->ID);
ob_start();
c0dx_wln_settings_page();
wln_tabs_assert(ob_get_clean() === '', 'subscriber cannot render admin settings');
wp_set_current_user($admin->ID);
update_option(C0DX_WLN_OPTION, $defaults);
wln_tabs_assert(get_option(C0DX_WLN_OPTION) === $defaults, 'full reset restores all settings including safe retention');
unregister_setting('c0dx_wln_settings', C0DX_WLN_OPTION);
delete_option(C0DX_WLN_OPTION);
