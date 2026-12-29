<?php
/**
 * Uninstall cleanup for c0dx: WP Longread Navigator.
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

function c0dx_wln_uninstall_site_data() {
    // Read the site's recorded choice directly; an absent or malformed option
    // must never trigger deletion, including on upgrade from older versions.
    $options = get_option('c0dx_wln_options', false);
    if (!is_array($options) || !in_array($options['purge_on_uninstall'] ?? null, array(1, '1'), true)) {
        return;
    }

    delete_option('c0dx_wln_options');
    delete_site_transient('c0dx_wln_update_stable_v2');

    foreach (array(
        '_c0dx_wln_state',
        '_c0dx_wln_display',
        '_c0dx_wln_mobile',
        '_c0dx_wln_source',
        '_c0dx_wln_title',
    ) as $meta_key) {
        delete_post_meta_by_key($meta_key);
    }
}

if (is_multisite()) {
    $site_ids = get_sites(array(
        'fields' => 'ids',
        'number' => 0,
    ));

    foreach ($site_ids as $site_id) {
        switch_to_blog((int) $site_id);
        c0dx_wln_uninstall_site_data();
        restore_current_blog();
    }
} else {
    c0dx_wln_uninstall_site_data();
}
