<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Prevents direct access to file
}

/**
 * Complete_Updates_Manager Class
 *
 * Main class that manages complete disabling of WordPress updates.
 * Disables all core, plugin, theme updates and update notifications.
 *
 * @since 1.0.1
 */
class Complete_Updates_Manager {

	/**
	 * Plugin settings
	 *
	 * @since  1.0.1
	 * @var array
	 */
	private $settings;

	/**
	 * Whether a security/update monitoring check is currently running.
	 *
	 * When true, HTTP requests to WordPress.org update endpoints are allowed
	 * so the monitoring feature can fetch fresh data.
	 *
	 * @since 1.1.0
	 * @var bool
	 */
	private static $security_check_in_progress = false;

	/**
	 * Mark the start or end of an update monitoring check.
	 *
	 * @since 1.1.0
	 * @param bool $in_progress Whether a monitoring check is running.
	 * @return void
	 */
	public static function set_security_check_in_progress( $in_progress ) {
		self::$security_check_in_progress = (bool) $in_progress;
	}

	/**
	 * Check whether an update monitoring check is running.
	 *
	 * @since 1.1.0
	 * @return bool
	 */
	public static function is_security_check_in_progress() {
		return self::$security_check_in_progress;
	}

	/**
	 * Initialize the class and set up hooks
	 *
	 * Registers all necessary hooks and filters to disable updates
	 * in different parts of WordPress.
	 *
	 * @since  1.0.1
	 * @return void
	 */
	public function initialize() {
		// Load settings
		$this->settings = $this->get_settings();

		// Disable updates in admin panel
		add_action( 'admin_init', array( $this, 'disable_updates_admin_init' ) );

		// Filter transients before they are set
		// to prevent update checks
		add_filter( 'pre_transient_update_themes', array( $this, 'override_version_check' ) );
		add_filter( 'pre_site_transient_update_themes', array( $this, 'override_version_check' ) );
		add_filter( 'pre_transient_update_plugins', array( $this, 'override_version_check' ) );
		add_filter( 'pre_site_transient_update_plugins', array( $this, 'override_version_check' ) );
		add_filter( 'pre_transient_update_core', array( $this, 'override_version_check' ) );
		add_filter( 'pre_site_transient_update_core', array( $this, 'override_version_check' ) );

		// Priority 21 ensures our filter runs after standard WordPress checks
		add_action( 'pre_set_site_transient_update_plugins', array( $this, 'override_version_check' ), 21 );
		add_action( 'pre_set_site_transient_update_themes', array( $this, 'override_version_check' ), 21 );

		// Filter cron events and block HTTP requests to update API
		add_action( 'schedule_event', array( $this, 'filter_cron_events' ) );
		add_filter( 'pre_http_request', array( $this, 'block_update_requests' ), 10, 3 );

		// Disable all automatic updates
		$this->disable_automatic_updates();

		// Hide update UI elements
		$this->hide_update_ui();
	}

	/**
	 * Get plugin settings
	 *
	 * @since  1.0.1
	 * @return array Plugin settings
	 */
	private function get_settings() {
		$settings = get_option( 'wum_settings', array() );

		// Validate the retrieved data.
		if ( empty( $settings ) || ! is_array( $settings ) ) {
			$settings = array();
		}

		return wp_parse_args( $settings, wum_get_default_settings() );
	}

	/**
	 * Disable various update checks and notifications in the admin area
	 *
	 * Disables various update checks and notifications in the admin panel,
	 * including maintenance notifications, checks in the Site Health tool, etc.
	 *
	 * @since  1.0.1
	 * @return void
	 */
	public function disable_updates_admin_init() {
		// Check function availability for security
		if ( ! function_exists( 'remove_action' ) ) {
			return;
		}

		// Hide maintenance and update notifications
		add_filter( 'site_status_tests', array( $this, 'remove_update_health_checks' ) );

		// Remove update notifications in admin panel
		remove_action( 'admin_notices', 'update_nag', 3 );
		remove_action( 'network_admin_notices', 'update_nag', 3 );
		remove_action( 'admin_notices', 'maintenance_nag' );
		remove_action( 'network_admin_notices', 'maintenance_nag' );

		// Remove ability to update plugins
		$this->remove_update_capabilities();

		// Comprehensive disabling of updates for various WordPress components
		if ( ! empty( $this->settings['disable_theme_updates'] ) ) {
			$this->disable_theme_updates();    // Disable theme updates
		}

		if ( ! empty( $this->settings['disable_plugin_updates'] ) ) {
			$this->disable_plugin_updates();   // Disable plugin updates
		}

		if ( ! empty( $this->settings['disable_core_updates'] ) ) {
			$this->disable_core_updates();     // Disable core updates
		}
	}

	/**
	 * Block HTTP requests to WordPress update API
	 *
	 * Blocks HTTP requests to WordPress update API to prevent
	 * background update checks.
	 *
	 * @param  mixed  $pre  Default return value
	 * @param  array  $args HTTP request arguments
	 * @param  string $url  The URL to check
	 * @return mixed        True to block request, default value otherwise
	 */
	public function block_update_requests( $pre, $args, $url ) {
		// Respect a response already produced by an earlier filter.
		if ( false !== $pre ) {
			return $pre;
		}

		if ( empty( $url ) || ! is_string( $url ) ) {
			return $pre;
		}

		$host = wp_parse_url( $url, PHP_URL_HOST );

		if ( empty( $host ) || 'api.wordpress.org' !== strtolower( $host ) ) {
			return $pre;
		}

		$path = wp_parse_url( $url, PHP_URL_PATH );

		if ( empty( $path ) || ! is_string( $path ) ) {
			return $pre;
		}

		$path = strtolower( $path );

		// A monitoring check needs fresh update data from WordPress.org.
		if ( self::is_security_check_in_progress() ) {
			return $pre;
		}

		$type = $this->get_update_type_from_path( $path );

		if ( '' === $type || ! $this->is_type_disabled( $type ) ) {
			return $pre;
		}

		// Core version checks may run when monitoring is enabled.
		if ( 'core' === $type && ! empty( $this->settings['monitor_security_updates'] ) ) {
			return $pre;
		}

		return $this->get_blocked_http_response();
	}

	/**
	 * Resolve an update type from a WordPress.org API path.
	 *
	 * @since 1.1.0
	 * @param string $path Request path.
	 * @return string core|plugin|theme or an empty string.
	 */
	private function get_update_type_from_path( $path ) {
		if ( false !== strpos( $path, 'core/' )
			|| false !== strpos( $path, 'version-check' )
			|| false !== strpos( $path, 'browse-happy' )
			|| false !== strpos( $path, 'serve-happy' ) ) {
			return 'core';
		}

		if ( false !== strpos( $path, 'plugins/update-check' ) || false !== strpos( $path, 'plugin-update-check' ) ) {
			return 'plugin';
		}

		if ( false !== strpos( $path, 'themes/update-check' ) || false !== strpos( $path, 'theme-update-check' ) ) {
			return 'theme';
		}

		return '';
	}

	/**
	 * Check whether a specific update type is disabled in settings.
	 *
	 * @since 1.1.0
	 * @param string $type core|plugin|theme.
	 * @return bool
	 */
	private function is_type_disabled( $type ) {
		$setting_key = 'disable_' . $type . '_updates';

		return isset( $this->settings[ $setting_key ] ) && ! empty( $this->settings[ $setting_key ] );
	}

	/**
	 * Build a minimal blocked HTTP response.
	 *
	 * Returning an array keeps the WordPress HTTP API contract intact and
	 * avoids type errors in callers that expect a response array.
	 *
	 * @since 1.1.0
	 * @return array
	 */
	private function get_blocked_http_response() {
		return array(
			'headers'  => array(),
			'body'     => '',
			'response' => array(
				'code'    => 403,
				'message' => 'Forbidden',
			),
			'cookies'  => array(),
			'filename' => null,
		);
	}

	/**
	 * Filter WordPress cron events to remove update checks
	 *
	 * Filters WordPress scheduler events to remove tasks
	 * related to update checking.
	 *
	 * @param  object $event The scheduled event
	 * @return mixed         False to remove event, event object otherwise
	 */
	public function filter_cron_events( $event ) {
		if ( ! is_object( $event ) || empty( $event->hook ) ) {
			return $event;
		}

		// Skip if security monitoring is enabled and this is a core version check.
		if ( ! empty( $this->settings['monitor_security_updates'] ) &&
			'wp_version_check' === $event->hook ) {
			return $event;
		}

		// Remove update check events from scheduler
		switch ( $event->hook ) {
			case 'wp_version_check':       // Core update check
				if ( $this->settings['disable_core_updates'] ) {
					$event = false;
				}
				break;
			case 'wp_update_plugins':      // Plugin update check
				if ( $this->settings['disable_plugin_updates'] ) {
					$event = false;
				}
				break;
			case 'wp_update_themes':       // Theme update check
				if ( $this->settings['disable_theme_updates'] ) {
					$event = false;
				}
				break;
			case 'wp_maybe_auto_update':   // Automatic updates
				$event = false;
				break;
		}
		return $event;
	}

	/**
	 * Override version check information with empty data
	 *
	 * Overrides version check data, replacing it with empty data,
	 * so WordPress thinks all components are updated to the latest version.
	 *
	 * @param  object $transient The transient value containing the update data
	 * @return object            Modified transient value
	 */
	public function override_version_check( $transient ) {
		// Monitoring needs real update data to report available updates.
		if ( self::is_security_check_in_progress() ) {
			return $transient;
		}

		$type = $this->get_update_type_from_filter( current_filter() );

		if ( '' === $type ) {
			return $transient;
		}

		if ( is_object( $transient ) ) {
			$this->apply_version_freeze( $type, $transient );
		}

		// Core update data is kept available when monitoring is enabled.
		if ( 'core' === $type && ! empty( $this->settings['monitor_security_updates'] ) ) {
			return $transient;
		}

		if ( ! $this->is_type_disabled( $type ) ) {
			return $transient;
		}

		return $this->get_empty_transient( $type );
	}

	/**
	 * Resolve an update type from a WordPress filter name.
	 *
	 * @since 1.1.0
	 * @param string $filter_name Current filter name.
	 * @return string core|plugin|theme or an empty string.
	 */
	private function get_update_type_from_filter( $filter_name ) {
		if ( ! is_string( $filter_name ) || '' === $filter_name ) {
			return '';
		}

		if ( false !== strpos( $filter_name, 'update_core' ) ) {
			return 'core';
		}

		if ( false !== strpos( $filter_name, 'update_plugins' ) ) {
			return 'plugin';
		}

		if ( false !== strpos( $filter_name, 'update_themes' ) ) {
			return 'theme';
		}

		return '';
	}

	/**
	 * Remove updates newer than a frozen version from a transient.
	 *
	 * @since 1.1.0
	 * @param string   $type      core|plugin|theme.
	 * @param stdClass $transient Update transient object.
	 * @return void
	 */
	private function apply_version_freeze( $type, $transient ) {
		if ( 'core' === $type && isset( $transient->updates ) && is_array( $transient->updates ) ) {
			$frozen_version = wum_get_frozen_version( 'core' );

			if ( $frozen_version ) {
				foreach ( $transient->updates as $key => $update ) {
					if ( ! is_object( $update ) ) {
						continue;
					}

					$new_version = isset( $update->version ) ? $update->version : '';

					if ( $new_version && version_compare( $new_version, $frozen_version, '>' ) ) {
						unset( $transient->updates[ $key ] );
					}
				}
			}

			return;
		}

		if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
			return;
		}

		$slug_key = 'plugin' === $type ? 'plugin' : 'theme';

		foreach ( $transient->response as $slug => $update ) {
			if ( ! is_object( $update ) || empty( $update->new_version ) ) {
				continue;
			}

			$frozen_version = wum_get_frozen_version( $slug_key, $slug );

			if ( $frozen_version && version_compare( $update->new_version, $frozen_version, '>' ) ) {
				unset( $transient->response[ $slug ] );
			}
		}
	}

	/**
	 * Build an empty update transient for a disabled update type.
	 *
	 * @since 1.1.0
	 * @param string $type core|plugin|theme.
	 * @return stdClass
	 */
	private function get_empty_transient( $type ) {
		global $wp_version;

		$transient               = new stdClass();
		$transient->last_checked = time();

		if ( 'core' === $type ) {
			if ( empty( $wp_version ) ) {
				include_once ABSPATH . WPINC . '/version.php';
			}

			$transient->version_checked = isset( $wp_version ) ? $wp_version : '';
			$transient->updates         = array();
			$transient->response        = 'latest';
		} else {
			$transient->response     = array();
			$transient->translations = array();
		}

		return $transient;
	}

	/**
	 * Remove update health checks from Site Health
	 *
	 * Removes update checks from Site Health tool,
	 * to prevent warnings about disabled updates.
	 *
	 * @param  array $tests Site health tests array
	 * @return array        Modified tests array
	 */
	public function remove_update_health_checks( $tests ) {
		if ( ! is_array( $tests ) || ! wum_is_any_update_disabled() ) {
			return $tests;
		}

		// Remove tests related to updates.
		unset( $tests['async']['background_updates'] );
		unset( $tests['direct']['plugin_theme_auto_updates'] );

		return $tests;
	}

	/**
	 * Remove update capabilities from users
	 *
	 * Uses the user_has_cap filter to remove update capabilities
	 * for additional protection against updates.
	 *
	 * @return void
	 */
	private function remove_update_capabilities() {
		add_filter( 'user_has_cap', array( $this, 'filter_user_update_capabilities' ), 10, 4 );
	}

	/**
	 * Filter user capabilities to remove update-related caps
	 *
	 * @param array   $allcaps All capabilities for the user.
	 * @param array   $caps    Required capabilities.
	 * @param array   $args    Full argument list.
	 * @param WP_User $user    The user object.
	 * @return array  Modified capabilities array.
	 */
	public function filter_user_update_capabilities( $allcaps, $caps, $args, $user ) {
		if ( empty( $allcaps['manage_options'] ) ) {
			return $allcaps;
		}

		if ( $this->is_type_disabled( 'plugin' ) ) {
			$allcaps['update_plugins'] = false;
		}

		if ( $this->is_type_disabled( 'theme' ) ) {
			$allcaps['update_themes'] = false;
		}

		if ( $this->is_type_disabled( 'core' ) ) {
			$allcaps['update_core'] = false;
		}

		return $allcaps;
	}

	/**
	 * Disable all automatic updates
	 *
	 * Disables all automatic updates via filters
	 * and removes corresponding actions.
	 *
	 * @return void
	 */
	private function disable_automatic_updates() {
		// Disable all types of automatic updates via filters

		// Disable automatic translation updates
		add_filter( 'auto_update_translation', '__return_false' );

		// Completely disable the automatic updater system
		add_filter( 'automatic_updater_disabled', '__return_true' );

		// Disable minor core updates (security/maintenance releases)
		add_filter( 'allow_minor_auto_core_updates', '__return_false' );

		// Disable major core updates (feature releases)
		add_filter( 'allow_major_auto_core_updates', '__return_false' );

		// Disable development core updates (nightly/beta/RC)
		add_filter( 'allow_dev_auto_core_updates', '__return_false' );

		// Disable all core auto-updates
		add_filter( 'auto_update_core', '__return_false' );

		// Disable core auto-updates (alternative filter)
		add_filter( 'wp_auto_update_core', '__return_false' );

		// Disable email notifications about core updates
		add_filter( 'auto_core_update_send_email', '__return_false' );

		// Disable email notifications about available core updates
		add_filter( 'send_core_update_notification_email', '__return_false' );

		// Disable auto-updates for plugins
		add_filter( 'auto_update_plugin', '__return_false' );

		// Disable auto-updates for themes
		add_filter( 'auto_update_theme', '__return_false' );

		// Disable debug email messages for automatic updates
		add_filter( 'automatic_updates_send_debug_email', '__return_false' );

		// Always treat the install as being under version control (disables auto-updates)
		add_filter( 'automatic_updates_is_vcs_checkout', '__return_true' );

		// Remove scheduled update check actions
		remove_action( 'init', 'wp_schedule_update_checks' );
	}

	/**
	 * Disable theme updates
	 *
	 * Disables WordPress theme update mechanisms for different versions.
	 *
	 * @return void
	 */
	private function disable_theme_updates() {
		// Remove theme update check when loading the themes page (WP 2.8 - 3.0)
		remove_action( 'load-themes.php', 'wp_update_themes' );
		// Remove theme update check when loading the update page (WP 2.8 - 3.0)
		remove_action( 'load-update.php', 'wp_update_themes' );
		// Remove maybe update themes action on admin init (WP 2.8 - 3.0)
		remove_action( 'admin_init', '_maybe_update_themes' );
		// Remove scheduled theme update check (WP 2.8 - 3.0)
		remove_action( 'wp_update_themes', 'wp_update_themes' );
		// Clear scheduled theme update hook (WP 2.8 - 3.0)
		wp_clear_scheduled_hook( 'wp_update_themes' );

		// Remove theme update check when loading update-core.php.
		remove_action( 'load-update-core.php', 'wp_update_themes' );
	}

	/**
	 * Disable plugin updates
	 *
	 * Disables WordPress plugin update mechanisms for different versions.
	 *
	 * @return void
	 */
	private function disable_plugin_updates() {
		// Remove plugin update check when loading the plugins page (WP 2.8 - 3.0)
		remove_action( 'load-plugins.php', 'wp_update_plugins' );
		// Remove plugin update check when loading the update page (WP 2.8 - 3.0)
		remove_action( 'load-update.php', 'wp_update_plugins' );
		// Remove maybe update plugins action on admin init (WP 2.8 - 3.0)
		remove_action( 'admin_init', '_maybe_update_plugins' );
		// Remove scheduled plugin update check (WP 2.8 - 3.0)
		remove_action( 'wp_update_plugins', 'wp_update_plugins' );
		// Clear scheduled plugin update hook (WP 2.8 - 3.0)
		wp_clear_scheduled_hook( 'wp_update_plugins' );

		// Remove plugin update check when loading update-core.php.
		remove_action( 'load-update-core.php', 'wp_update_plugins' );
	}

	/**
	 * Disable core updates
	 *
	 * Disables WordPress core update mechanisms for different system versions.
	 *
	 * @return void
	 */
	private function disable_core_updates() {
		// Remove scheduled core version check (WP 2.8 - 3.0).
		remove_action( 'wp_version_check', 'wp_version_check' );
		// Remove maybe update core action on admin init (WP 2.8 - 3.0).
		remove_action( 'admin_init', '_maybe_update_core' );
		// Clear scheduled core version check hook.
		wp_clear_scheduled_hook( 'wp_version_check' );

		// Remove automatic update actions (WP 3.7+).
		remove_action( 'wp_maybe_auto_update', 'wp_maybe_auto_update' );
		remove_action( 'admin_init', 'wp_maybe_auto_update' );
		remove_action( 'admin_init', 'wp_auto_update_core' );
		wp_clear_scheduled_hook( 'wp_maybe_auto_update' );
	}

	/**
	 * Hide UI elements related to updates
	 *
	 * Removes or hides menu items and interface elements related to updates
	 *
	 * @since 1.0.1
	 * @return void
	 */
	public function hide_update_ui() {
		// Hide updates from admin panel menu
		add_action(
			'admin_menu',
			function () {
				remove_submenu_page( 'index.php', 'update-core.php' );
			},
			999
		);

		// Enqueue CSS to hide update counters
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	/**
	 * Enqueue admin CSS to hide update UI elements
	 *
	 * @since  1.0.2
	 * @return void
	 */
	public function enqueue_admin_assets() {
		wp_enqueue_style(
			'wum-admin',
			WUM_PLUGIN_URL . 'assets/admin.css',
			array(),
			WUM_VERSION
		);
	}
}
