=== Complete Updates Manager ===
Contributors: globusstudio
Tags: disable updates, update control, wordpress updates, plugins updates, themes updates
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Control WordPress core, plugin and theme update checks, cron jobs and admin notifications from one settings screen.

== Description ==

Complete Updates Manager gives site owners and agencies a single screen for deciding whether WordPress may check for core, plugin and theme updates. It also removes update counters, notices and update-related Site Health checks from the admin experience.

The plugin is intended for controlled environments: staging sites, locked legacy installations, client sites with a separate patch process, and projects where an unexpected update could break custom code.

**Key Features:**

* Disable WordPress core, plugin and theme update checks independently
* Remove update-related cron events and automatic update emails
* Hide update counters and notices in the admin area
* Remove update-related Site Health checks
* Block WordPress.org update requests for the update types you disable
* Show an admin bar indicator while update checks are disabled
* Optional update monitoring that reports available updates while normal checks are disabled
* Version Freeze: hide updates above a chosen core, plugin or theme version

**Important Security Notice:**

Keeping WordPress, plugins and themes updated is essential. Disabling updates can leave a site exposed to known vulnerabilities. Use this plugin only when another process is responsible for reviewing and applying security fixes. Update monitoring helps you see available updates, but it does not install them.

**Version Freeze Scope:**

Version Freeze hides newer versions from the WordPress update screens. It does not block direct ZIP uploads, WP-CLI updates, or file replacement through hosting tools.

== Frequently Asked Questions ==

= How can I check for updates when using this plugin? =

Enable update monitoring in the plugin settings. It checks WordPress.org for available core, plugin and theme updates and displays a notice in the admin area. You can also temporarily deactivate the plugin when you want to use the normal WordPress update screens.

= Is this plugin compatible with multisite installations? =

The plugin is designed for single-site installations. It can be activated on individual sites in a multisite network, but it does not provide network-wide settings or network activation support.

= Will this plugin block security updates? =

Yes, when update checks are disabled, WordPress does not offer core, plugin or theme updates through the dashboard. Update monitoring can warn you about available updates and about core versions marked as insecure by WordPress.org. It does not install security fixes automatically.

= How can I access the plugin settings? =

Go to Settings > Updates Manager in your WordPress admin panel.

= Does the plugin send data to external services? =

The plugin uses the WordPress.org API to check for available updates when update monitoring is enabled. It does not send site data to the plugin author or to any third-party service.

== Installation ==

1. Upload the complete-updates-manager folder to /wp-content/plugins/.
2. Activate the plugin from the Plugins screen.
3. Go to Settings > Updates Manager to choose which update checks to disable.
4. Optional: enable update monitoring to see available updates while checks are disabled.

== Changelog ==

= 1.1.0 =
* Added `Requires at least` and `Requires PHP` plugin headers
* Aligned plugin name, readme title and license metadata
* Added input sanitization for settings and Version Freeze values
* Added strict interval validation for the monitoring schedule
* Fixed the Settings > Update Monitoring tab so its form is rendered and can be saved
* Fixed update monitoring for plugins and themes by allowing WordPress.org requests during monitoring checks
* Made update request blocking respect each individual update type
* Replaced invalid `pre_http_request` boolean response with a valid HTTP response array
* Removed the destructive `remove_all_filters( 'plugins_api' )` option
* Removed conflicting legacy update filters
* Fixed multisite claim in the readme
* Expanded the PHPUnit suite

= 1.0.2 =
* Added uninstall.php cleanup handler
* Extracted CSS/JS to external files (admin.css, admin.js)
* Added PHPUnit tests with Brain Monkey
* Added dev tooling: composer.json, phpcs.xml.dist, phpstan.neon, package.json
* Added CI pipeline via GitHub Actions (PHPCS + PHPUnit, PHP 7.4-8.3)
* Full WPCS formatting reformat across all PHP files
* Refactored render_freeze_version_field() to global helper
* Refactored hide_update_ui() to enqueue external CSS
* Added plugin action link for Documentation
* Added .gitignore, AGENTS.md, README.md overhaul

= 1.0.1 =
* Added settings page under Settings menu
* Added configurable options for disabling specific update types
* Added security monitoring for critical updates
* Improved admin interface with settings link
* Added proper localization for all text strings
* Added first activation warning notice with security recommendations
* Enhanced security monitoring with detailed plugin and theme version checks
* Improved security notices with more comprehensive update information

= 1.0.0 =
* Initial release
* Complete code refactoring for better performance and maintainability
* Added admin bar notification
* Added helper functions
* PSR compliant code structure
