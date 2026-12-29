# Contributing

Contributions, reproducible bug reports and focused improvement proposals are welcome.

The project is maintained as a practical WordPress plugin with minimal dependencies. Changes should preserve that scope.

## Before opening an issue

Please check the current documentation and existing issues first. Include enough information to reproduce the problem:

- WordPress version;
- PHP version;
- editor or page builder;
- global activation policy and per-article override;
- selected desktop and mobile display modes;
- minimal HTML or shortcode example;
- expected and actual behavior;
- relevant console or PHP log output with credentials and private data removed.

Issues may be written in English or Russian.

## Pull requests

Keep pull requests focused on one problem or improvement. Large refactors should be discussed in an issue before implementation.

Please follow these constraints:

- PHP 7.4 compatibility must be preserved.
- WordPress 6.0+ compatibility must be preserved.
- Use the existing `c0dx_wln` and `c0dx-wln` prefixes.
- Do not add jQuery, Composer packages, npm dependencies or external services without prior discussion.
- Do not add custom database tables unless there is a demonstrated need.
- Sanitize input, escape output, check capabilities and use nonces for state-changing admin actions.
- Keep frontend JavaScript framework-free.
- Preserve accessibility behavior, including keyboard controls and `aria-*` attributes.
- Update English and Russian documentation when behavior changes.

Do not change the plugin version or prepare release archives in a pull request unless explicitly requested. Release versioning and packaging are handled by the maintainers.

## Testing

At minimum, check:

1. PHP syntax with `php -l`.
2. JavaScript syntax with `node --check` when Node.js is available.
3. Activation on a clean WordPress installation.
4. Saving global settings and per-post settings.
5. Manual HTML navigation points.
6. Generated and repeated anchor IDs.
7. Article boundaries and manual panel placement when affected.
8. Desktop and mobile output affected by the change.
9. No PHP warnings or browser-console errors.

## License

By contributing, you agree that your contribution may be distributed under the [GNU General Public License, version 3 only](LICENSE) (GPL-3.0-only).
