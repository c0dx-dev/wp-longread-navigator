#!/usr/bin/env bash
# Destructive operations are confined to the isolated CI WordPress installation.
set -euo pipefail
candidate=${1:?candidate ZIP required}
wp_version=${2:?WordPress version required}
fixture="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)/lifecycle.php"
slug=c0dx-wp-longread-navigator
[[ "${CI:-}" == true && "$(wp config get DB_NAME)" == wln_test && "$(wp option get siteurl)" == http://localhost ]] || {
    echo 'Refusing lifecycle test outside isolated CI site' >&2
    exit 1
}
for mode in legacy off invalid on; do
    wp eval-file "$fixture" seed "$mode"
    wp plugin deactivate "$slug"
    wp eval-file "$fixture" verify "$mode" preserve
    wp plugin uninstall "$slug"
    if wp plugin is-installed "$slug"; then
        echo 'Plugin files still installed after uninstall' >&2
        exit 1
    fi
    expected=preserve
    if [[ "$mode" == on ]]; then expected=purge; fi
    wp eval-file "$fixture" verify "$mode" "$expected"
    wp plugin install "$candidate" --activate
    wp eval-file "$fixture" reinstalled "$mode" "$expected"
    wp eval-file "$fixture" cleanup "$mode"
done

# One real multisite scenario on the current WP version, not another test matrix.
if [[ "$wp_version" == latest ]]; then
    wp plugin deactivate "$slug"
    wp core multisite-convert --title='Lifecycle network'
    wp site create --slug=wln-retain --title='Retain fixture' --email=admin@example.org
    wp plugin activate "$slug" --network
    wp --url=http://localhost eval-file "$fixture" seed on
    wp --url=http://localhost/wln-retain eval-file "$fixture" seed off
    wp plugin deactivate "$slug" --network
    wp --url=http://localhost eval-file "$fixture" verify on preserve
    wp --url=http://localhost/wln-retain eval-file "$fixture" verify off preserve
    wp plugin uninstall "$slug"
    wp --url=http://localhost eval-file "$fixture" verify on purge
    wp --url=http://localhost/wln-retain eval-file "$fixture" verify off preserve
    echo 'OK multisite applies the opt-in independently to each site'
fi
