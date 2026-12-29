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
wln_tabs_assert($saved['nav_title'] === 'Saved navigation' && $saved['purge_on_uninstall'] === 0 &&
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
$appearance['nav_title'] = 'New title';
unset($appearance['truncate_items']);
update_option(C0DX_WLN_OPTION, $appearance);
$next = get_option(C0DX_WLN_OPTION);
wln_tabs_assert($next['nav_title'] === 'New title' && $next['width'] === 360 && $next['bg_color'] === '#abcdef' && $next['padding'] === 0 &&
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

// A partial combined payload must never silently reset another tab.
$payload = array_map(static function ($value) {
    return is_array($value) ? $value : (string) $value;
}, $original);
wln_tabs_assert(c0dx_wln_admin_payload($payload) === $original, 'complete AJAX payload including zero and opt-in');
$payload['purge_on_uninstall'] = '0';
$payload['enabled_post_types'] = array();
$payload['width'] = '365';
$payload['nav_title'] = 'Test';
$combined = c0dx_wln_admin_payload($payload);
wln_tabs_assert($combined['purge_on_uninstall'] === 0 && $combined['enabled_post_types'] === array()
    && $combined['width'] === 365 && $combined['nav_title'] === 'Test', 'AJAX spans both panels');
wln_tabs_assert(false === c0dx_wln_admin_payload($payload + array('_section' => 'general')), 'unexpected AJAX field rejected');
$style = array('preset'=>'soft','scheme'=>'dark','marker'=>'roman','gap'=>0,'frame'=>false);
$style += array('button_layout'=>'both','button_icon'=>'book','button_label'=>'Разделы',
    'button_direction'=>'vertical','button_media'=>0,'button_symbol'=>24,
    'button_bg'=>'linear-gradient(90deg,#ffcc007f,#22aa77,#3891ff)',
    'button_text'=>'#33445588', 'bg_color'=>'linear-gradient(120deg,#f4f4f4,#facdee)');
$pos = array('side'=>'left','offset'=>12,'position'=>50);
$draft = array('style'=>$style, 'desktop'=>$pos, 'mobile'=>$pos,
    'library'=>array(array('name'=>'Тёмный стиль', 'style'=>$style)));
$payload['design'] = wp_json_encode($draft);
$payload['desktop_display'] = 'drawer';
$payload['mobile_display'] = 'floating';
$clean = c0dx_wln_admin_payload($payload);
wln_tabs_assert($clean && $clean['desktop_display'] === 'drawer' && $clean['mobile_display'] === 'floating',
    'drawer and floating button supported independently');
update_option(C0DX_WLN_OPTION, $clean);
$stored = c0dx_wln_get_options();
$public = c0dx_wln_public_design($stored);
wln_tabs_assert(json_decode($stored['design'],true) == $draft && !isset($public['library']) &&
    $public['style']['gap'] === 0 && $public['style']['width'] === 365, 'style round trip without disclosing library');
wln_tabs_assert($public['style']['bg_color'] === $style['bg_color'] && $public['style']['button_text'] === '#33445588',
    'keep alpha, background gradients and launcher fields across saves');
// Use a private test-install upload to verify the attachment round-trip and deleted-image fallback.
$icon_file = wp_upload_bits('wln-icon.gif', null, base64_decode('R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw=='));
wln_tabs_assert(empty($icon_file['error']), 'test attachment written');
$icon_id = wp_insert_attachment(array('post_mime_type'=>'image/gif', 'post_status'=>'inherit',
    'post_title'=>'Navigation icon'), $icon_file['file']);
wln_tabs_assert(is_int($icon_id) && $icon_id > 0, 'test image registered in the WordPress library');
try {
    $with_media = $draft;
    $with_media['style']['button_icon'] = 'custom';
    $with_media['style']['button_media'] = $icon_id;
    $media_payload = array_replace($payload, array('design'=>wp_json_encode($with_media)));
    $with_icon = c0dx_wln_admin_payload($media_payload);
    $front_icon = c0dx_wln_public_design($with_icon);
    wln_tabs_assert($front_icon['style']['button_src'] === $icon_file['url'] &&
        strpos($with_icon['design'], $icon_file['url']) === false, 'resolve image from ID, never store its URL in settings');
} finally {
    wp_delete_attachment($icon_id, true);
}
wln_tabs_assert(c0dx_wln_icon_src($icon_id) === '', 'fall back after icon deletion');
foreach (array(array('button_text'=>$style['button_bg']), array('button_ink'=>$style['button_bg']),
    array('button_bg'=>'linear-gradient(400deg,#000000,#ffffff)'), array('button_media'=>'https://example.org'),
    array('button_label'=>'<script>test</script>'), array('button_symbol'=>100),array('preset'=>'other'),array('gap'=>-1),array('hover'=>'url(x)'),array('script'=>'bad')) as $bad) {
    $payload['design'] = wp_json_encode(array_replace_recursive($draft, array('style'=>$bad)));
    wln_tabs_assert(false === c0dx_wln_admin_payload($payload), 'reject invalid style');
}
$draft['mobile']['position'] = 101;
$payload['design'] = wp_json_encode($draft);
wln_tabs_assert(false === c0dx_wln_admin_payload($payload), 'reject invalid button position');
update_option(C0DX_WLN_OPTION, $next);
unset($payload['width']);
wln_tabs_assert(false === c0dx_wln_admin_payload($payload), 'incomplete AJAX submission rejected');

// Both panels share one form regardless of the initial URL.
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
    $nonce = $xpath->query('.//input[@name="_wpnonce"]', $form)->item(0);
    $active = $xpath->query('//nav/a[@aria-current="page"]')->item(0);
    wln_tabs_assert($active && $active->getAttribute('aria-controls') === 'c0dx-wln-' . $expected &&
        $nonce && wp_verify_nonce($nonce->getAttribute('value'), 'c0dx_wln_settings-options'), 'initial tab and fallback nonce');
    foreach ($sections as $section => $owned) {
        $fields = array();
        foreach ($xpath->query('.//div[@data-panel="' . $section . '"]//*[@name]', $form) as $node) {
            if (preg_match('/^c0dx_wln_options\[([^\]]+)\]/', $node->getAttribute('name'), $match)) {
                $fields[$match[1]] = true;
            }
        }
        wln_tabs_assert(!array_diff(array_keys($fields), $owned) && !array_diff($owned, array_keys($fields)),
            $section . ': correct field ownership');
    }
    wln_tabs_assert($xpath->query('//dialog[@id="c0dx-wln-dialog"]')->length === 1 &&
        strpos($markup, '[c0dx_wln_point') !== false && strpos($markup, '[c0dx_wln_nav]') !== false,
        'documentation in one dialog');
    wln_tabs_assert($xpath->query('//form[input[@name="action" and @value="c0dx_wln_reset"]]')->length === 1
        && $xpath->query('//button[@form="c0dx-wln-reset"]')->length === 1, 'separate reset submission');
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
