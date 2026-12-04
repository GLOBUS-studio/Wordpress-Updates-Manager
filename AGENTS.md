# AGENTS.md

allways use caveman skill in ultra mode!!!!

## Repo overview

WordPress plugin -- **Complete Updates Manager**. Disables core/plugin/theme update checks, cronjobs, and notifications in WordPress.

## Source layout (non-obvious)

- **Plugin source lives in `dist/complete-updates-manager/`** -- not at the repo root. The repo root contains README, LICENSE, `.github/`, and dev config files.
- Main entrypoint: `dist/complete-updates-manager/complete-updates-manager.php`
- Classes: `dist/complete-updates-manager/includes/class-*.php`
- Helpers/freeze functions: `dist/complete-updates-manager/includes/helpers.php`
- Assets: `dist/complete-updates-manager/assets/admin.css` and `admin.js`
- Uninstall: `dist/complete-updates-manager/uninstall.php`
- Translations: `dist/complete-updates-manager/languages/` (POT + .po/.mo files for 5 languages)
- Test stubs: `.wordpress/wp-includes/version.php`
- Screenshot/OG generator: `tools/screenshots/` (Playwright, outputs to `docs/`)

## Conventions

- PHP **7.4+** minimum, WordPress **5.8+** minimum
- Function prefix: `wum_` | Constant prefix: `WUM_` | Text domain: `complete-updates-manager`
- Classes follow WordPress naming: `Complete_Updates_Manager`, `Complete_Updates_Manager_Admin`, `Complete_Updates_Manager_Settings`
- GPL-2.0-or-later license (plugin header, readme, and repo LICENSE)
- POT file generated via [Loco Translate](https://localise.biz/) 2.7.2
- WordPress Coding Standards (WPCS) via `phpcs.xml.dist`
- Static analysis via `phpstan.neon` (level 5)

## Settings & options

- Plugin settings: `wum_settings` option (array)
- Version Freeze data: `wum_version_freeze` option (array with `core`, `plugin`, `theme` sub-keys)
- Security issues cache: `wum_security_issues` option, `wum_security_check` transient
- First activation: `wum_first_activation_done`, `wum_show_activation_notice`
- Settings page at **Settings > Updates Manager** (`options-general.php?page=complete-updates-manager`), with three tabs: General, Update Monitoring, Version Freeze

## Build / test / lint

```
composer install     # Install PHP dependencies (PHPCS, PHPStan, PHPUnit, Brain Monkey)
npm install          # Install Node dependencies (CSS/JS minification)
```

| Command | What it does |
|---------|-------------|
| `composer phpcs` | WordPress Coding Standards check |
| `composer phpcs:fix` | Auto-fix WPCS issues |
| `composer phpstan` | Static analysis (level 5, optional) |
| `composer test` | PHPUnit tests (137 tests, brain/monkey) |
| `composer lint` | Run phpcs + phpstan |
| `npm run build` | Minify CSS + JS to `dist/.../assets/` |
| `npm run screenshots` | Generate screenshots + `docs/og-image.png` |

CI runs on push/PR via `.github/workflows/ci.yml` -- one job on PHP 8.3 running `composer check` (PHPCS + PHPStan + PHPUnit).
