<?php
/** Real package catalogs and locale switch; no external language downloads. */
if (PHP_SAPI !== 'cli' || getenv('CI') !== 'true' || empty($argv[1])) {
    exit(1);
}
$root = $argv[1];
(static function($root) {
    $dir = $root . '/wp-content/languages';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('Cannot create core locale fixture directory');
    }
    $header = "Content-Type: text/plain; charset=UTF-8\n";
    $fixture = pack('V7', 0x950412de, 0, 1, 28, 36, 0, 44) .
        pack('V4', 0, 44, strlen($header), 45) . "\0" . $header . "\0";
    $created = array();
    foreach (array('ru_RU', 'de_DE') as $locale) {
        $file = $dir . '/' . $locale . '.mo';
        if (!file_exists($file)) {
            if (file_put_contents($file, $fixture) === false) {
                throw new RuntimeException('Could not write core language fixture');
            }
            $created[] = $file;
        }
    }
    register_shutdown_function(static function() use ($created) {
        foreach ($created as $file) {
            unlink($file);
        }
    });
})($root);
require $root . '/wp-load.php';
if (DB_NAME !== 'wln_test' || get_option('siteurl') !== 'http://localhost') {
    exit(1);
}
require_once ABSPATH . 'wp-admin/includes/admin.php';
require_once ABSPATH . WPINC . '/class-wp-editor.php';
function wln_i18n_assert($ok, $case) {
    if (!$ok) {
        throw new RuntimeException($case);
    }
    echo 'OK localization: ' . $case . PHP_EOL;
}
$domain = 'c0dx-wp-longread-navigator';
wp_set_current_user(get_user_by('login', 'admin')->ID);
$render = static function($tab) {
    $_GET['tab'] = $tab;
    $_SERVER['REQUEST_URI'] = '/wp-admin/admin.php?page=c0dx-wp-longread-navigator&tab=' . $tab;
    ob_start();
    c0dx_wln_settings_page();
    return ob_get_clean();
};
$initial = get_option(C0DX_WLN_OPTION, false);
update_option(C0DX_WLN_OPTION, array('nav_title' => 'Custom title'));
try {
    wln_i18n_assert(__('General', $domain) === 'General' &&
        strpos($render('general'), 'Description and examples') !== false, 'English interface and help');
    wln_i18n_assert(switch_to_locale('ru_RU'), 'core switches to Russian locale');
    c0dx_wln_load_textdomain();
    wln_i18n_assert(__('General', $domain) === 'Основные' && __('Appearance', $domain) === 'Внешний вид' &&
        __('Section', $domain) === 'Раздел' && c0dx_wln_defaults()['nav_title'] === 'Содержание',
        'Russian standard gettext catalog and frontend fallback labels');
    $general = $render('general');
    $appearance = $render('appearance');
    wln_i18n_assert(strpos($general, 'Описание и примеры') !== false && strpos($general, 'Проверить обновления') !== false &&
        strpos($general, 'Сохранить настройки') !== false && strpos($general, 'Custom title') !== false,
        'actual general view, help, updater and saved title');
    wln_i18n_assert(strpos($appearance, 'Внешний вид') !== false && strpos($appearance, 'Размеры и отступы') !== false &&
        strpos($appearance, 'Подключать CSS плагина') !== false, 'actual appearance view in Russian');
    if (getenv('WP_VERSION') === 'latest' && getenv('GITHUB_ACTIONS')) {
        // Use the packaged plugin and the actual WordPress form, without a network or login session.
        $fixture = wp_tempnam('wln-ui');
        file_put_contents($fixture, wp_json_encode(array(
            'markup' => $appearance, 'labels' => require C0DX_WLN_DIR . 'includes/studio-labels.php',
            'plugin' => C0DX_WLN_DIR, 'wp' => ABSPATH,
        )));
        passthru('node ' . escapeshellarg(getenv('GITHUB_WORKSPACE') . '/tests/studio.cjs') . ' ' . escapeshellarg($fixture), $result);
        unlink($fixture);
        wln_i18n_assert($result === 0, 'designer in desktop and mobile browsers');
    }
    $tiny = c0dx_wln_tinymce_init(array())['c0dx_wln_i18n'];
    $data = json_decode($tiny, true);
    wln_i18n_assert($data['buttonText'] === 'Точка навигации' && $data['anchorId'] === 'ID якоря', 'TinyMCE translation object');
    $parse = new ReflectionMethod('_WP_Editors', '_parse_init');
    if (PHP_VERSION_ID < 80100) {
        $parse->setAccessible(true);
    }
    $init = $parse->invoke(null, array('c0dx_wln_i18n' => $tiny));
    wln_i18n_assert(strpos($init, 'c0dx_wln_i18n:{') !== false && strpos($init, '"buttonText"') !== false &&
        strpos($init, 'Array') === false, 'real core serializes TinyMCE setting as an object');
    set_current_screen('post');
    c0dx_wln_enqueue_block_editor_assets();
    $json = load_script_textdomain('c0dx-wln-editor', $domain, C0DX_WLN_DIR . 'languages');
    $translation = json_decode($json ?: '', true)['locale_data']['messages'] ?? array();
    wln_i18n_assert(($translation['Longread navigation'][0] ?? '') === 'Навигация по статье' &&
        ($translation['Add this heading to longread navigation'][0] ?? '') === 'Добавить этот заголовок в навигацию',
        'core loads actual Gutenberg handle JSON (synthetic editor test)');
    wp_set_current_user(get_user_by('login', 'admin')->ID);
    $post = wp_insert_post(array('post_title' => 'Locale fixture', 'post_status' => 'draft', 'post_content' => '<h2 id="x" class="c0dx-wln-point">X</h2>'));
    ob_start();
    c0dx_wln_meta_box(get_post($post));
    $meta = ob_get_clean();
    wp_delete_post($post, true);
    wln_i18n_assert(strpos($meta, 'Диагностика сохранённого содержимого') !== false && strpos($meta, 'итоговый DOM') !== false,
        'editor diagnostics and scope explanation localized');
    wln_i18n_assert(restore_previous_locale() === 'en_US' && __('General', $domain) === 'General', 'restoring English locale');
    wln_i18n_assert(switch_to_locale('de_DE'), 'core switches to untranslated locale');
    c0dx_wln_load_textdomain();
    wln_i18n_assert(__('General', $domain) === 'General' && strpos($render('general'), 'Description and examples') !== false,
        'untranslated locale falls back to English');
    wln_i18n_assert(get_option(C0DX_WLN_OPTION) === array('nav_title' => 'Custom title'), 'locale switches leave stored title unchanged');
} finally {
    restore_current_locale();
    if ($initial === false) {
        delete_option(C0DX_WLN_OPTION);
    } else {
        update_option(C0DX_WLN_OPTION, $initial);
    }
}
