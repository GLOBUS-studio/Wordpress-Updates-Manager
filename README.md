# Complete Updates Manager

[![License: GPL-2.0](https://img.shields.io/badge/license-GPL--2.0-blue.svg)](LICENSE)
[![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-blue.svg)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP-%3E%3D7.4-777BB4.svg)](https://www.php.net/)

![Complete Updates Manager — control WordPress core, plugin and theme updates](docs/og-image.png)

Control WordPress core, plugin and theme update checks, cron jobs and admin notifications from one settings screen.

Complete Updates Manager is intended for controlled environments: staging sites, locked legacy installations, client sites with a separate patch process, and projects where an unexpected update could break custom code. It is not a replacement for a maintenance process.

## Why Use This Plugin

Some projects need a fixed, predictable environment. This plugin gives administrators a UI for update controls that would otherwise require constants or custom filters, and it adds per-item version freeze and optional update monitoring.

It does not make an outdated site safe. Disabling updates blocks security fixes too. Use it only when another process reviews and applies updates.

## Key Features

* Independently disable WordPress core, plugin and theme update checks
* Remove update-related cron events and automatic update emails
* Hide update counters and notices in the admin area
* Remove update-related Site Health checks
* Block WordPress.org update requests for the update types you disable
* Show an admin bar indicator while update checks are disabled
* Optional update monitoring that reports available updates while normal checks are disabled
* Version Freeze: hide updates above a chosen core, plugin or theme version

## Version Freeze Scope

Version Freeze hides newer versions from the WordPress update screens. It does not block direct ZIP uploads, WP-CLI updates, or file replacement through hosting tools.

## Multisite

The plugin is designed for single-site installations. It can be activated on individual sites in a multisite network, but it does not provide network-wide settings or network activation support.

## Installation & Usage

1. Install and activate the plugin.
2. Navigate to **Settings > Updates Manager**.
3. Choose which update checks to disable (core, plugins, themes).
4. Optionally enable update monitoring.
5. To use the normal WordPress update screens, temporarily deactivate the plugin.

## Development

### Requirements

* PHP 7.4+
* Composer
* Node.js & npm (for asset building)

### Setup

```
composer install
npm install
```

### Commands

| Command | Description |
|---------|-------------|
| `composer phpcs` | Run WordPress Coding Standards checks |
| `composer phpcs:fix` | Auto-fix coding standards issues |
| `composer phpstan` | Run static analysis |
| `composer test` | Run unit tests |
| `composer lint` | Run both phpcs and phpstan |
| `composer check` | Run lint + tests |
| `npm run build` | Minify CSS and JS assets |
| `npm run screenshots` | Generate screenshots and `docs/og-image.png` |
| `npm run og-image` | Regenerate only `docs/og-image.png` |

### Screenshots & OG image

Screenshots and the social preview are rendered from standalone HTML mocks in `tools/screenshots/`. See [tools/screenshots/README.md](tools/screenshots/README.md) for details.

### Plugin Source

The plugin source lives in `dist/complete-updates-manager/`. Files are edited directly in that directory.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
