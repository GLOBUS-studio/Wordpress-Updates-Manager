<?php
/**
 * Tests for helper functions (helpers.php).
 */

use Brain\Monkey\Functions;

/**
 * Class Test_Helpers
 */
class Test_Helpers extends WUM_TestCase {

    public function test_wum_get_settings_url_returns_escaped_url() {
        Functions\when('admin_url')->justReturn('https://example.com/wp-admin/options-general.php?page=complete-updates-manager');

        $result = wum_get_settings_url();
        $this->assertStringContainsString('options-general.php?page=complete-updates-manager', $result);
    }

    public function test_wum_get_version_returns_wum_version_constant() {
        $this->assertSame('1.1.0-test', wum_get_version());
    }

    public function test_wum_get_default_settings_returns_expected_values() {
        $this->assertSame(
            [
                'disable_core_updates'     => 1,
                'disable_plugin_updates'   => 1,
                'disable_theme_updates'    => 1,
                'monitor_security_updates' => 0,
                'security_check_interval'  => 'daily',
            ],
            wum_get_default_settings()
        );
    }

    public function test_wum_current_user_can_manage_uses_manage_options() {
        $this->capture_calls('current_user_can', true);

        $this->assertTrue(wum_current_user_can_manage());
        $this->assertSame([['manage_options']], $this->get_captured_calls('current_user_can'));
    }

    public function test_wum_is_update_disabled_returns_false_for_invalid_type() {
        $this->assertFalse(wum_is_update_disabled('invalid_type'));
    }

    public function test_wum_is_update_disabled_uses_defaults_when_settings_empty() {
        Functions\when('get_option')->justReturn(false);

        $this->assertTrue(wum_is_update_disabled('core'));
        $this->assertTrue(wum_is_update_disabled('plugin'));
        $this->assertTrue(wum_is_update_disabled('theme'));
    }

    public function test_wum_is_update_disabled_returns_true_when_core_disabled() {
        Functions\when('get_option')->justReturn(['disable_core_updates' => 1]);

        $this->assertTrue(wum_is_update_disabled('core'));
    }

    public function test_wum_is_update_disabled_returns_false_when_type_enabled() {
        Functions\when('get_option')->justReturn([
            'disable_core_updates'   => 1,
            'disable_plugin_updates' => 0,
            'disable_theme_updates'  => 0,
        ]);

        $this->assertTrue(wum_is_update_disabled('core'));
        $this->assertFalse(wum_is_update_disabled('plugin'));
        $this->assertFalse(wum_is_update_disabled('theme'));
    }

    public function test_wum_is_any_update_disabled_returns_false_when_all_enabled() {
        Functions\when('get_option')->justReturn([
            'disable_core_updates'   => 0,
            'disable_plugin_updates' => 0,
            'disable_theme_updates'  => 0,
        ]);

        $this->assertFalse(wum_is_any_update_disabled());
    }

    public function test_wum_is_any_update_disabled_returns_true_when_one_enabled() {
        Functions\when('get_option')->justReturn([
            'disable_core_updates'   => 0,
            'disable_plugin_updates' => 1,
            'disable_theme_updates'  => 0,
        ]);

        $this->assertTrue(wum_is_any_update_disabled());
    }

    public function test_wum_is_security_monitoring_enabled_returns_false_by_default() {
        Functions\when('get_option')->justReturn(false);

        $this->assertFalse(wum_is_security_monitoring_enabled());
    }

    public function test_wum_is_security_monitoring_enabled_returns_true_when_enabled() {
        Functions\when('get_option')->justReturn(['monitor_security_updates' => 1]);

        $this->assertTrue(wum_is_security_monitoring_enabled());
    }

    public function test_wum_verify_nonce_returns_false_for_empty_nonce() {
        $this->assertFalse(wum_verify_nonce('', 'action'));
    }

    public function test_wum_verify_nonce_returns_false_for_empty_action() {
        $this->assertFalse(wum_verify_nonce('nonce', ''));
    }

    public function test_wum_verify_nonce_returns_boolean() {
        Functions\when('wp_verify_nonce')->justReturn(1);

        $this->assertTrue(wum_verify_nonce('valid_nonce', 'valid_action'));
    }

    public function test_wum_sanitize_version_accepts_numeric_versions() {
        $this->assertSame('6', wum_sanitize_version('6'));
        $this->assertSame('6.5', wum_sanitize_version('6.5'));
        $this->assertSame('6.5.2', wum_sanitize_version('6.5.2'));
    }

    public function test_wum_sanitize_version_rejects_invalid_values() {
        $this->assertSame('', wum_sanitize_version(''));
        $this->assertSame('', wum_sanitize_version('6.5-beta'));
        $this->assertSame('', wum_sanitize_version('6..5'));
        $this->assertSame('6.5', wum_sanitize_version('<script>6.5</script>'));
        $this->assertSame('', wum_sanitize_version('6.5/../'));
        $this->assertSame('', wum_sanitize_version(['6.5']));
    }

    public function test_wum_get_frozen_version_returns_null_when_no_data() {
        Functions\when('get_option')->justReturn([]);

        $this->assertNull(wum_get_frozen_version('core'));
        $this->assertNull(wum_get_frozen_version('plugin', 'test/plugin.php'));
        $this->assertNull(wum_get_frozen_version('theme', 'twentytwenty'));
    }

    public function test_wum_get_frozen_version_handles_non_array_option() {
        Functions\when('get_option')->justReturn('broken');

        $this->assertNull(wum_get_frozen_version('core'));
    }

    public function test_wum_get_frozen_version_returns_core_version() {
        Functions\when('get_option')->justReturn(['core' => '6.5.0']);

        $this->assertSame('6.5.0', wum_get_frozen_version('core'));
    }

    public function test_wum_get_frozen_version_returns_plugin_version() {
        Functions\when('get_option')->justReturn(['plugin' => ['test/plugin.php' => '2.0.0']]);

        $this->assertSame('2.0.0', wum_get_frozen_version('plugin', 'test/plugin.php'));
    }

    public function test_wum_get_frozen_version_returns_theme_version() {
        Functions\when('get_option')->justReturn(['theme' => ['twentytwenty' => '1.5']]);

        $this->assertSame('1.5', wum_get_frozen_version('theme', 'twentytwenty'));
    }

    public function test_wum_get_frozen_version_returns_null_for_invalid_type() {
        Functions\when('get_option')->justReturn(['core' => '6.5.0']);

        $this->assertNull(wum_get_frozen_version('database'));
    }

    public function test_wum_is_update_allowed_returns_false_when_version_greater_than_frozen() {
        Functions\when('get_option')->justReturn(['core' => '6.5.0']);

        $this->assertFalse(wum_is_update_allowed('core', '', '6.5.1'));
    }

    public function test_wum_is_update_allowed_returns_true_when_version_equal_to_frozen() {
        Functions\when('get_option')->justReturn(['core' => '6.5.0']);

        $this->assertTrue(wum_is_update_allowed('core', '', '6.5.0'));
    }

    public function test_wum_is_update_allowed_returns_true_when_no_frozen_version() {
        Functions\when('get_option')->justReturn([]);

        $this->assertTrue(wum_is_update_allowed('core', '', '6.6.0'));
    }

    public function test_wum_validate_args_returns_false_for_non_array() {
        $this->assertFalse(wum_validate_args('not_an_array'));
        $this->assertFalse(wum_validate_args(null));
        $this->assertFalse(wum_validate_args(123));
    }

    public function test_wum_validate_args_returns_false_when_arg_is_empty() {
        $this->assertFalse(wum_validate_args(['foo', '', 'bar']));
    }

    public function test_wum_validate_args_returns_true_for_valid_args() {
        $this->assertTrue(wum_validate_args(['foo', 'bar', 'baz']));
        $this->assertTrue(wum_validate_args([]));
    }

    public function test_wum_render_freeze_version_field_outputs_input() {
        ob_start();
        wum_render_freeze_version_field('plugin', 'test/plugin.php', '1.2.3', '1.2.0');
        $output = ob_get_clean();

        $this->assertStringContainsString('wum_freeze_testpluginphp', $output);
        $this->assertStringContainsString('wum_version_freeze[plugin][test/plugin.php]', $output);
        $this->assertStringContainsString('value="1.2.0"', $output);
    }

    public function test_activation_sets_defaults_and_first_activation_flags() {
        Functions\when('get_option')->justReturn(false);
        $this->capture_calls('add_option');
        $this->capture_calls('delete_site_transient');
        $this->capture_calls('delete_transient');
        $this->capture_calls('delete_option');

        wum_plugin_activation();

        $add_option = $this->get_captured_calls('add_option');

        $this->assertCount(3, $add_option);
        $this->assertSame(['wum_settings', wum_get_default_settings()], $add_option[0]);
        $this->assertSame(['wum_first_activation_done', true], $add_option[1]);
        $this->assertSame(['wum_show_activation_notice', true], $add_option[2]);
        $this->assertCount(3, $this->get_captured_calls('delete_site_transient'));
        $this->assertSame([['wum_security_check']], $this->get_captured_calls('delete_transient'));
        $this->assertSame([['wum_security_issues']], $this->get_captured_calls('delete_option'));
    }

    public function test_activation_does_not_reset_existing_settings() {
        Functions\when('get_option')->alias(function ($name, $default = false) {
            if ('wum_settings' === $name) {
                return ['disable_core_updates' => 0];
            }
            if ('wum_first_activation_done' === $name) {
                return true;
            }
            return $default;
        });
        $this->capture_calls('add_option');

        wum_plugin_activation();

        $this->assertCount(0, $this->get_captured_calls('add_option'));
    }

    public function test_deactivation_clears_transients_and_schedules_update_checks() {
        $this->capture_calls('delete_site_transient');
        $this->capture_calls('delete_transient');
        $this->capture_calls('wp_schedule_single_event');

        wum_plugin_deactivation();

        $this->assertCount(3, $this->get_captured_calls('delete_site_transient'));
        $this->assertSame([['wum_security_check']], $this->get_captured_calls('delete_transient'));
        $this->assertCount(3, $this->get_captured_calls('wp_schedule_single_event'));
    }
}
