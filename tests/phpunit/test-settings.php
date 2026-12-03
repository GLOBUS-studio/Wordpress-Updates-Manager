<?php
/**
 * Tests for Complete_Updates_Manager_Settings class.
 */

use Brain\Monkey\Functions;

/**
 * Class Test_Settings
 */
class Test_Settings extends WUM_TestCase {

    /** @var Complete_Updates_Manager_Settings */
    private $settings;

    protected function setUp(): void {
        parent::setUp();

        $this->stub_settings();

        $this->settings = new Complete_Updates_Manager_Settings();
    }

    /**
     * Stub plugin options.
     *
     * @param array $overrides Settings overrides.
     * @param array $freeze    Version freeze values.
     */
    private function stub_settings( array $overrides = [], array $freeze = [] ) {
        $values = array_merge(wum_get_default_settings(), $overrides);

        Functions\when('get_option')->alias(function ($name, $default = []) use ($values, $freeze) {
            if ('wum_settings' === $name) {
                return $values;
            }
            if ('wum_version_freeze' === $name) {
                return $freeze;
            }
            return $default;
        });
    }

    public function test_get_settings_returns_array() {
        $result = $this->settings->get_settings();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('disable_core_updates', $result);
    }

    public function test_get_settings_returns_all_expected_keys() {
        $result   = $this->settings->get_settings();
        $expected = [
            'disable_core_updates',
            'disable_plugin_updates',
            'disable_theme_updates',
            'monitor_security_updates',
            'security_check_interval',
        ];

        foreach ($expected as $key) {
            $this->assertArrayHasKey($key, $result, "Missing key: $key");
        }

        $this->assertArrayNotHasKey('disable_plugins_api_filter', $result);
    }

    public function test_get_settings_handles_non_array_option() {
        Functions\when('get_option')->justReturn('broken');

        $result = $this->settings->get_settings();

        $this->assertSame(wum_get_default_settings(), $result);
    }

    public function test_is_security_monitoring_enabled() {
        $this->assertFalse($this->settings->is_security_monitoring_enabled());
    }

    public function test_is_security_monitoring_enabled_when_enabled() {
        $this->stub_settings(['monitor_security_updates' => 1]);

        $this->assertTrue($this->settings->is_security_monitoring_enabled());
    }

    public function test_sanitize_settings_sets_checkboxes_to_1_or_0() {
        $input = [
            'disable_core_updates'  => '1',
            'disable_theme_updates' => 'foo',
        ];

        $result = $this->settings->sanitize_settings($input);

        $this->assertSame(1, $result['disable_core_updates']);
        $this->assertSame(0, $result['disable_plugin_updates']);
        $this->assertSame(1, $result['disable_theme_updates']);
        $this->assertSame(0, $result['monitor_security_updates']);
    }

    public function test_sanitize_settings_security_form_preserves_update_type_controls() {
        $result = $this->settings->sanitize_settings([
            'form'                    => 'security',
            'monitor_security_updates' => '1',
            'security_check_interval'  => 'weekly',
        ]);

        $this->assertSame(1, $result['monitor_security_updates']);
        $this->assertSame('weekly', $result['security_check_interval']);
        $this->assertSame(1, $result['disable_core_updates']);
        $this->assertSame(1, $result['disable_plugin_updates']);
        $this->assertSame(1, $result['disable_theme_updates']);
    }

    public function test_sanitize_settings_general_form_preserves_monitoring_options() {
        $this->stub_settings([
            'monitor_security_updates' => 1,
            'security_check_interval'  => 'weekly',
        ]);

        $result = $this->settings->sanitize_settings([
            'form'                   => 'general',
            'disable_core_updates'   => '1',
            'disable_plugin_updates' => '0',
            'disable_theme_updates'  => '1',
        ]);

        $this->assertSame(1, $result['monitor_security_updates']);
        $this->assertSame('weekly', $result['security_check_interval']);
        $this->assertSame(0, $result['disable_plugin_updates']);
    }

    public function test_sanitize_settings_treats_zero_checkbox_as_disabled() {
        $result = $this->settings->sanitize_settings([
            'disable_core_updates' => '0',
        ]);

        $this->assertSame(0, $result['disable_core_updates']);
    }

    public function test_sanitize_settings_accepts_known_interval() {
        $result = $this->settings->sanitize_settings([
            'form'                    => 'security',
            'security_check_interval' => 'weekly',
        ]);

        $this->assertSame('weekly', $result['security_check_interval']);
    }

    public function test_sanitize_settings_rejects_unknown_interval() {
        $result = $this->settings->sanitize_settings([
            'form'                    => 'security',
            'security_check_interval' => 'hourly',
        ]);

        $this->assertSame('daily', $result['security_check_interval']);
    }

    public function test_sanitize_settings_handles_non_scalar_interval() {
        $result = $this->settings->sanitize_settings([
            'form'                    => 'security',
            'security_check_interval' => ['weekly'],
        ]);

        $this->assertSame('daily', $result['security_check_interval']);
    }

    public function test_sanitize_settings_handles_empty_input() {
        $result = $this->settings->sanitize_settings([]);
        $keys   = [
            'disable_core_updates',
            'disable_plugin_updates',
            'disable_theme_updates',
            'monitor_security_updates',
            'security_check_interval',
        ];

        foreach ($keys as $key) {
            $this->assertArrayHasKey($key, $result);
        }

        $this->assertSame('daily', $result['security_check_interval']);
    }

    public function test_sanitize_settings_handles_non_array_input() {
        $result = $this->settings->sanitize_settings('broken');

        $this->assertSame(0, $result['disable_core_updates']);
        $this->assertSame('daily', $result['security_check_interval']);
    }

    public function test_security_tab_content_is_rendered() {
        ob_start();
        $this->settings->render_security_section();
        $output = ob_get_clean();

        $this->assertStringContainsString('update monitoring', strtolower($output));
    }

    public function test_render_settings_tabs_outputs_nav_tabs() {
        ob_start();
        $this->settings->render_settings_tabs('general');
        $output = ob_get_clean();

        $this->assertStringContainsString('nav-tab-wrapper', $output);
        $this->assertStringContainsString('Version Freeze', $output);
        $this->assertStringContainsString('Update Monitoring', $output);
    }

    public function test_render_general_tab_uses_general_settings_page() {
        $this->capture_calls('do_settings_sections');

        ob_start();
        $this->settings->render_settings_page();
        ob_get_clean();

        $this->assertSame([['complete-updates-manager']], $this->get_captured_calls('do_settings_sections'));
    }

    public function test_render_security_tab_uses_security_settings_page() {
        $_GET['tab'] = 'security';
        $this->capture_calls('do_settings_sections');

        ob_start();
        $this->settings->render_settings_page();
        ob_get_clean();

        $this->assertSame([['complete-updates-manager-security']], $this->get_captured_calls('do_settings_sections'));
    }

    public function test_render_invalid_tab_falls_back_to_general() {
        $_GET['tab'] = 'unknown';
        $this->capture_calls('do_settings_sections');

        ob_start();
        $this->settings->render_settings_page();
        ob_get_clean();

        $this->assertSame([['complete-updates-manager']], $this->get_captured_calls('do_settings_sections'));
    }

    public function test_render_general_form_contains_form_marker() {
        ob_start();
        $this->settings->render_settings_page();
        $output = ob_get_clean();

        $this->assertStringContainsString('name="wum_settings[form]" value="general"', $output);
    }

    public function test_render_security_form_contains_form_marker() {
        $_GET['tab'] = 'security';

        ob_start();
        $this->settings->render_settings_page();
        $output = ob_get_clean();

        $this->assertStringContainsString('name="wum_settings[form]" value="security"', $output);
    }

    public function test_render_freeze_tab_outputs_form() {
        $_GET['tab'] = 'freeze';

        ob_start();
        $this->settings->render_settings_page();
        $output = ob_get_clean();

        $this->assertStringContainsString('wum_version_freeze_nonce', $output);
        $this->assertStringContainsString('Version Freeze', $output);
    }

    public function test_maybe_save_version_freeze_saves_sanitized_values() {
        $_POST = [
            'wum_version_freeze_nonce' => 'valid-nonce',
            'wum_version_freeze'       => [
                'core'   => '6.5.2',
                'plugin' => [
                    'test/plugin.php' => '2.0.1',
                    'bad/plugin.php'  => '2.0-beta',
                ],
                'theme'  => [
                    'twentytwenty' => '1.5',
                ],
            ],
        ];

        $this->capture_calls('update_option');

        $this->settings->maybe_save_version_freeze();

        $this->assertSame(
            [['wum_version_freeze', [
                'core'   => '6.5.2',
                'plugin' => ['test/plugin.php' => '2.0.1'],
                'theme'  => ['twentytwenty' => '1.5'],
            ]]],
            $this->get_captured_calls('update_option')
        );
    }

    public function test_maybe_save_version_freeze_requires_nonce() {
        $_POST = [
            'wum_version_freeze' => ['core' => '6.5.2'],
        ];

        $this->capture_calls('update_option');

        $this->settings->maybe_save_version_freeze();

        $this->assertCount(0, $this->get_captured_calls('update_option'));
    }

    public function test_maybe_save_version_freeze_requires_valid_nonce() {
        $_POST = [
            'wum_version_freeze_nonce' => 'bad',
            'wum_version_freeze'       => ['core' => '6.5.2'],
        ];
        Functions\when('wp_verify_nonce')->justReturn(false);
        $this->capture_calls('update_option');

        $this->settings->maybe_save_version_freeze();

        $this->assertCount(0, $this->get_captured_calls('update_option'));
    }

    public function test_maybe_save_version_freeze_requires_capability() {
        $_POST = [
            'wum_version_freeze_nonce' => 'valid-nonce',
            'wum_version_freeze'       => ['core' => '6.5.2'],
        ];
        Functions\when('current_user_can')->justReturn(false);
        $this->capture_calls('update_option');

        $this->settings->maybe_save_version_freeze();

        $this->assertCount(0, $this->get_captured_calls('update_option'));
    }

    public function test_maybe_save_version_freeze_allows_unfreezing() {
        $_POST = [
            'wum_version_freeze_nonce' => 'valid-nonce',
            'wum_version_freeze'       => ['core' => ''],
        ];
        $this->capture_calls('update_option');

        $this->settings->maybe_save_version_freeze();

        $this->assertSame([['wum_version_freeze', []]], $this->get_captured_calls('update_option'));
    }

    public function test_check_security_updates_does_nothing_when_disabled() {
        $this->capture_calls('get_transient');

        $this->settings->check_security_updates();

        $this->assertCount(0, $this->get_captured_calls('get_transient'));
    }

    public function test_check_security_updates_respects_existing_transient() {
        $this->stub_settings(['monitor_security_updates' => 1]);
        Functions\when('get_transient')->justReturn(1);
        $this->capture_calls('wp_remote_get');

        $this->settings->check_security_updates();

        $this->assertCount(0, $this->get_captured_calls('wp_remote_get'));
    }

    public function test_check_security_updates_detects_insecure_core() {
        $this->stub_settings(['monitor_security_updates' => 1]);
        Functions\when('get_transient')->justReturn(false);
        Functions\when('wp_remote_get')->justReturn([
            'headers'  => [],
            'body'     => '{"6.5":"insecure"}',
            'response' => ['code' => 200, 'message' => 'OK'],
        ]);
        Functions\when('get_site_transient')->justReturn(false);

        $captured = null;
        Functions\when('update_option')->alias(function ($name, $value) use (&$captured) {
            if ('wum_security_issues' === $name) {
                $captured = $value;
            }
            return true;
        });

        $interval = null;
        Functions\when('set_transient')->alias(function ($name, $value, $expiration) use (&$interval) {
            if ('wum_security_check' === $name) {
                $interval = $expiration;
            }
            return true;
        });

        $this->settings->check_security_updates();

        $this->assertIsArray($captured);
        $this->assertSame('core', $captured[0]['type']);
        $this->assertSame(DAY_IN_SECONDS, $interval);
    }

    public function test_check_security_updates_uses_weekly_interval() {
        $this->stub_settings([
            'monitor_security_updates'  => 1,
            'security_check_interval'   => 'weekly',
        ]);
        Functions\when('get_transient')->justReturn(false);
        Functions\when('get_site_transient')->justReturn(false);

        $interval = null;
        Functions\when('set_transient')->alias(function ($name, $value, $expiration) use (&$interval) {
            if ('wum_security_check' === $name) {
                $interval = $expiration;
            }
            return true;
        });

        $this->settings->check_security_updates();

        $this->assertSame(WEEK_IN_SECONDS, $interval);
    }

    public function test_check_security_updates_clears_old_issues_when_nothing_found() {
        $this->stub_settings(['monitor_security_updates' => 1]);
        Functions\when('get_transient')->justReturn(false);
        Functions\when('wp_remote_get')->justReturn([
            'headers'  => [],
            'body'     => '{"6.5":"latest"}',
            'response' => ['code' => 200, 'message' => 'OK'],
        ]);
        Functions\when('get_site_transient')->justReturn(false);
        $this->capture_calls('delete_option');

        $this->settings->check_security_updates();

        $this->assertSame([['wum_security_issues']], $this->get_captured_calls('delete_option'));
    }

    public function test_check_security_updates_handles_http_error() {
        $this->stub_settings(['monitor_security_updates' => 1]);
        Functions\when('get_transient')->justReturn(false);
        Functions\when('is_wp_error')->justReturn(true);
        $this->capture_calls('update_option');
        $this->capture_calls('delete_option');

        $this->settings->check_security_updates();

        $this->assertCount(0, $this->get_captured_calls('update_option'));
        $this->assertCount(0, $this->get_captured_calls('delete_option'));
    }

    public function test_check_security_updates_handles_invalid_json() {
        $this->stub_settings(['monitor_security_updates' => 1]);
        Functions\when('get_transient')->justReturn(false);
        Functions\when('wp_remote_get')->justReturn([
            'headers'  => [],
            'body'     => 'not-json',
            'response' => ['code' => 200, 'message' => 'OK'],
        ]);
        $this->capture_calls('update_option');
        $this->capture_calls('delete_option');

        $this->settings->check_security_updates();

        $this->assertCount(0, $this->get_captured_calls('update_option'));
        $this->assertCount(0, $this->get_captured_calls('delete_option'));
    }

    public function test_check_security_updates_detects_plugin_and_theme_updates() {
        $this->stub_settings(['monitor_security_updates' => 1]);
        Functions\when('get_transient')->justReturn(false);
        Functions\when('wp_remote_get')->justReturn([
            'headers'  => [],
            'body'     => '{"6.5":"latest"}',
            'response' => ['code' => 200, 'message' => 'OK'],
        ]);
        Functions\when('get_site_transient')->alias(function ($name) {
            if ('update_plugins' === $name) {
                return (object) [
                    'response' => [
                        'complete-updates-manager.php' => (object) ['new_version' => '2.0.0'],
                    ],
                ];
            }
            if ('update_themes' === $name) {
                return (object) [
                    'response' => [
                        'twentytwenty' => ['new_version' => '1.6'],
                    ],
                ];
            }
            return false;
        });

        $captured = null;
        Functions\when('update_option')->alias(function ($name, $value) use (&$captured) {
            if ('wum_security_issues' === $name) {
                $captured = $value;
            }
            return true;
        });

        $this->settings->check_security_updates();

        $this->assertCount(2, $captured);
        $this->assertSame('plugin', $captured[0]['type']);
        $this->assertSame('theme', $captured[1]['type']);
        $this->assertStringContainsString('2.0.0', $captured[0]['message']);
        $this->assertStringContainsString('1.6', $captured[1]['message']);
    }

    public function test_display_security_notices_renders_issues() {
        Functions\when('get_option')->justReturn([
            ['type' => 'core', 'message' => 'Core issue'],
            ['type' => 'plugin', 'message' => 'Plugin issue'],
        ]);

        ob_start();
        $this->settings->display_security_notices();
        $output = ob_get_clean();

        $this->assertStringContainsString('Core issue', $output);
        $this->assertStringContainsString('Plugin issue', $output);
        $this->assertStringContainsString('notice-error', $output);
    }

    public function test_display_security_notices_handles_empty_option() {
        Functions\when('get_option')->justReturn(false);

        ob_start();
        $this->settings->display_security_notices();
        $output = ob_get_clean();

        $this->assertSame('', $output);
    }
}
