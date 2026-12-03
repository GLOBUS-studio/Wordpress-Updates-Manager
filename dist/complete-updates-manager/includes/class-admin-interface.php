<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Complete_Updates_Manager_Admin Class
 *
 * Handles all admin interface related functionality
 *
 * @since 1.0.1
 */
class Complete_Updates_Manager_Admin {
	/**
	 * Initialize the admin functionality
	 *
	 * @since  1.0.1
	 * @return void
	 */
	public function initialize() {
		// Add notice to admin bar when plugin is active
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_notice' ), 100 );

		// Add admin CSS styles
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_styles' ) );

		// Add plugin action links
		add_filter( 'plugin_action_links_' . WUM_PLUGIN_BASENAME, array( $this, 'add_plugin_action_links' ) );

		// Add first activation notice
		add_action( 'admin_notices', array( $this, 'show_first_activation_notice' ) );
	}

	/**
	 * Add notice to admin bar when plugin is active
	 *
	 * @param  WP_Admin_Bar $admin_bar The admin bar object
	 * @return void
	 */
	public function add_admin_bar_notice( $admin_bar ) {
		if ( ! current_user_can( 'manage_options' ) || ! wum_is_any_update_disabled() ) {
			return;
		}

		$admin_bar->add_menu(
			array(
				'id'    => 'wum-notice',
				'title' => '<span class="dashicons dashicons-shield" aria-hidden="true"></span> ' .
						esc_html__( 'Updates Disabled', 'complete-updates-manager' ),
				'href'  => esc_url( wum_get_settings_url() ),
				'meta'  => array(
					'class' => 'wp-admin-bar-wum-notice',
					'title' => esc_attr__( 'Complete Updates Manager is active - some update checks are disabled', 'complete-updates-manager' ),
				),
			)
		);
	}

	/**
	 * Enqueue admin CSS and JS assets.
	 *
	 * @param string $hook_suffix Current admin page hook suffix.
	 * @return void
	 */
	public function enqueue_admin_styles( $hook_suffix = '' ) {
		if ( wp_style_is( 'admin-bar', 'enqueued' ) ) {
			wp_add_inline_style(
				'admin-bar',
				'.wp-admin-bar-wum-notice { background-color: rgba(255, 37, 37, 0.4) !important; } ' .
				'.wp-admin-bar-wum-notice .dashicons { font-family: dashicons !important; padding-top: 7px; } ' .
				'.plugins .wum-settings { color: #8b0d0d; font-weight: bold; }'
			);
		}

		if ( 'settings_page_complete-updates-manager' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_script(
			'wum-admin',
			WUM_PLUGIN_URL . 'assets/admin.js',
			array( 'jquery' ),
			WUM_VERSION,
			true
		);
	}

	/**
	 * Add plugin action links on plugin page
	 *
	 * @param  array $links Plugin action links array
	 * @return array        Modified links array
	 */
	public function add_plugin_action_links( $links ) {
		// Add settings link
		$settings_link = '<a href="' . esc_url( wum_get_settings_url() ) . '">' .
							esc_html__( 'Settings', 'complete-updates-manager' ) . '</a>';

		// Add status link
		$status_link = '<span class="wum-settings">' .
						esc_html__( 'Updates disabled', 'complete-updates-manager' ) . '</span>';

		// Add documentation link
		$docs_link = '<a href="https://globus.studio/wp-update-manager-disable-all-wordpress-updates-with-full-control/" target="_blank" rel="noopener noreferrer">' .
					esc_html__( 'Documentation', 'complete-updates-manager' ) . '</a>';

		// Make our links appear first
		array_unshift( $links, $status_link, $settings_link, $docs_link );

		return $links;
	}

	/**
	 * Show first activation notice
	 *
	 * @return void
	 */
	public function show_first_activation_notice() {
		if ( ! get_option( 'wum_show_activation_notice' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Check if the user dismissed the notice.
		if ( isset( $_GET['wum_dismiss_notice'], $_GET['_wpnonce'] ) && is_string( $_GET['_wpnonce'] ) ) {
			$nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) );

			if ( wum_verify_nonce( $nonce, 'wum_dismiss_notice' ) ) {
				delete_option( 'wum_show_activation_notice' );
				return;
			}
		}

		$dismiss_url = wp_nonce_url(
			add_query_arg( 'wum_dismiss_notice', '1' ),
			'wum_dismiss_notice'
		);
		?>
		<div class="notice notice-warning is-dismissible">
			<h3><?php esc_html_e( 'Complete Updates Manager - Important Security Notice', 'complete-updates-manager' ); ?></h3>
			<p>
				<strong><?php esc_html_e( 'All WordPress updates have been disabled!', 'complete-updates-manager' ); ?></strong>
				<?php esc_html_e( 'This includes core, plugin, and theme updates. Your site may become vulnerable to security issues if updates are not applied.', 'complete-updates-manager' ); ?>
			</p>
			<p>
				<?php esc_html_e( 'We strongly recommend:', 'complete-updates-manager' ); ?>
			</p>
			<ul style="list-style: disc; margin-left: 20px;">
				<li><?php esc_html_e( 'Enable security monitoring in plugin settings', 'complete-updates-manager' ); ?></li>
				<li><?php esc_html_e( 'Regularly check for critical security updates', 'complete-updates-manager' ); ?></li>
				<li><?php esc_html_e( 'Consider selective disabling instead of blocking all updates', 'complete-updates-manager' ); ?></li>
			</ul>
			<p>
				<a href="<?php echo esc_url( wum_get_settings_url() ); ?>" class="button button-primary">
					<?php esc_html_e( 'Configure Settings', 'complete-updates-manager' ); ?>
				</a>
				<a href="<?php echo esc_url( $dismiss_url ); ?>" class="button">
					<?php esc_html_e( 'I Understand, Dismiss', 'complete-updates-manager' ); ?>
				</a>
			</p>
		</div>
		<?php
	}
}
