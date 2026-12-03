<?php
/**
 * Tests for Complete_Updates_Manager class.
 */

use Brain\Monkey\Functions;

/**
 * Class Test_Updates_Manager
 */
class Test_Updates_Manager extends WUM_TestCase {

    /** @var Complete_Updates_Manager */
    private $manager;

    protected function setUp(): void {
        parent::setUp();

        $this->manager = new Complete_Updates_Manager();
    }

    /**
     * Configure wum_settings and wum_version_freeze for the manager.
     *
     * @param array $settings Settings overrides.
     * @param array $freeze   Version freeze option.
     */
    private function configure( array $settings = [], array $freeze = [] ) {
        $settings = array_merge(wum_get_default_settings(), $settings);

        Functions\when('get_option')->alias(function ($name, $default = []) use ($settings, $freeze) {
            if ('wum_settings' === $name) {
                return $settings;
            }
            if ('wum_version_freeze' === $name) {
                return $freeze;
            }
            return $default;
        });
    }

    public function test_class_exists() {
        $this->assertInstanceOf(Complete_Updates_Manager::class, $this->manager);
    }

    public function test_block_update_requests_blocks_disabled_core_api() {
        $this->configure();
        $this->manager->initialize();

        $result = $this->manager->block_update_requests(false, [], 'https://api.wordpress.org/core/version-check/1.7/');

        $this->assertIsArray($result);
        $this->assertSame(403, $result['response']['code']);
    }

    public function test_block_update_requests_blocks_disabled_plugin_api() {
        $this->configure();
        $this->manager->initialize();

        $result = $this->manager->block_update_requests(false, [], 'https://api.wordpress.org/plugins/update-check/1.1/');

        $this->assertIsArray($result);
    }

    public function test_block_update_requests_blocks_disabled_theme_api() {
        $this->configure();
        $this->manager->initialize();

        $result = $this->manager->block_update_requests(false, [], 'https://api.wordpress.org/themes/update-check/1.1/');

        $this->assertIsArray($result);
    }

    public function test_block_update_requests_allows_enabled_plugin_api() {
        $this->configure(['disable_plugin_updates' => 0]);
        $this->manager->initialize();

        $result = $this->manager->block_update_requests(false, [], 'https://api.wordpress.org/plugins/update-check/1.1/');

        $this->assertFalse($result);
    }

    public function test_block_update_requests_allows_enabled_theme_api() {
        $this->configure(['disable_theme_updates' => 0]);
        $this->manager->initialize();

        $result = $this->manager->block_update_requests(false, [], 'https://api.wordpress.org/themes/update-check/1.1/');

        $this->assertFalse($result);
    }

    public function test_block_update_requests_allows_core_check_when_monitoring_enabled() {
        $this->configure(['monitor_security_updates' => 1]);
        $this->manager->initialize();

        $result = $this->manager->block_update_requests(false, [], 'https://api.wordpress.org/core/version-check/1.7/');

        $this->assertFalse($result);
    }

    public function test_block_update_requests_allows_requests_during_monitoring_check() {
        $this->configure();
        $this->manager->initialize();
        Complete_Updates_Manager::set_security_check_in_progress(true);

        $result = $this->manager->block_update_requests(false, [], 'https://api.wordpress.org/plugins/update-check/1.1/');

        $this->assertFalse($result);
    }

    public function test_block_update_requests_preserves_previous_response() {
        $this->configure();
        $this->manager->initialize();

        $previous = ['body' => 'previous'];

        $this->assertSame(
            $previous,
            $this->manager->block_update_requests($previous, [], 'https://api.wordpress.org/core/version-check/1.7/')
        );
    }

    public function test_block_update_requests_does_not_block_plugin_information_api() {
        $this->configure();
        $this->manager->initialize();

        $result = $this->manager->block_update_requests(false, [], 'https://api.wordpress.org/plugins/info/1.2/?action=plugin_information');

        $this->assertFalse($result);
    }

    public function test_block_update_requests_does_not_block_unrelated_urls() {
        $this->configure();
        $this->manager->initialize();

        $result = $this->manager->block_update_requests(false, [], 'https://example.com/some-api/');

        $this->assertFalse($result);
    }

    public function test_block_update_requests_does_not_block_spoofed_host() {
        $this->configure();
        $this->manager->initialize();

        $result = $this->manager->block_update_requests(false, [], 'https://api.wordpress.org.evil.example/core/version-check/1.7/');

        $this->assertFalse($result);
    }

    public function test_block_update_requests_returns_pre_for_empty_url() {
        $this->configure();
        $this->manager->initialize();

        $this->assertSame('default_pre', $this->manager->block_update_requests('default_pre', [], ''));
    }

    public function test_block_update_requests_returns_pre_for_invalid_url() {
        $this->configure();
        $this->manager->initialize();

        $this->assertFalse($this->manager->block_update_requests(false, [], '/relative/path'));
    }

    public function test_filter_cron_events_core() {
        $this->configure();
        $this->manager->initialize();

        $event = (object) ['hook' => 'wp_version_check'];

        $this->assertFalse($this->manager->filter_cron_events($event));
    }

    public function test_filter_cron_events_keeps_core_when_monitoring_enabled() {
        $this->configure(['monitor_security_updates' => 1]);
        $this->manager->initialize();

        $event = (object) ['hook' => 'wp_version_check'];

        $this->assertSame($event, $this->manager->filter_cron_events($event));
    }

    public function test_filter_cron_events_keeps_core_when_enabled() {
        $this->configure(['disable_core_updates' => 0]);
        $this->manager->initialize();

        $event = (object) ['hook' => 'wp_version_check'];

        $this->assertSame($event, $this->manager->filter_cron_events($event));
    }

    public function test_filter_cron_events_plugin_and_theme() {
        $this->configure();
        $this->manager->initialize();

        $this->assertFalse($this->manager->filter_cron_events((object) ['hook' => 'wp_update_plugins']));
        $this->assertFalse($this->manager->filter_cron_events((object) ['hook' => 'wp_update_themes']));
    }

    public function test_filter_cron_events_keeps_enabled_plugin_and_theme() {
        $this->configure([
            'disable_plugin_updates' => 0,
            'disable_theme_updates'  => 0,
        ]);
        $this->manager->initialize();

        $plugin = (object) ['hook' => 'wp_update_plugins'];
        $theme  = (object) ['hook' => 'wp_update_themes'];

        $this->assertSame($plugin, $this->manager->filter_cron_events($plugin));
        $this->assertSame($theme, $this->manager->filter_cron_events($theme));
    }

    public function test_filter_cron_events_removes_auto_update_event() {
        $this->configure();
        $this->manager->initialize();

        $event = (object) ['hook' => 'wp_maybe_auto_update'];

        $this->assertFalse($this->manager->filter_cron_events($event));
    }

    public function test_filter_cron_events_keeps_unknown_hook() {
        $this->configure();
        $this->manager->initialize();

        $event = (object) ['hook' => 'some_other_hook'];

        $this->assertSame($event, $this->manager->filter_cron_events($event));
    }

    public function test_filter_cron_events_handles_invalid_event() {
        $this->configure();
        $this->manager->initialize();

        $this->assertFalse($this->manager->filter_cron_events(false));
        $this->assertSame([], $this->manager->filter_cron_events([]));
    }

    public function test_remove_update_health_checks_removes_update_tests() {
        $this->configure();
        $this->manager->initialize();

        $tests = [
            'async' => [
                'background_updates' => 'test',
                'other_test'         => 'keep_me',
            ],
            'direct' => [
                'plugin_theme_auto_updates' => 'test',
                'other_test'                => 'keep_me',
            ],
        ];

        $result = $this->manager->remove_update_health_checks($tests);

        $this->assertArrayNotHasKey('background_updates', $result['async']);
        $this->assertArrayNotHasKey('plugin_theme_auto_updates', $result['direct']);
        $this->assertArrayHasKey('other_test', $result['async']);
        $this->assertArrayHasKey('other_test', $result['direct']);
    }

    public function test_remove_update_health_checks_keeps_tests_when_nothing_disabled() {
        $this->configure([
            'disable_core_updates'   => 0,
            'disable_plugin_updates' => 0,
            'disable_theme_updates'  => 0,
        ]);
        $this->manager->initialize();

        $tests = [
            'async'  => ['background_updates' => 'test'],
            'direct' => ['plugin_theme_auto_updates' => 'test'],
        ];

        $this->assertSame($tests, $this->manager->remove_update_health_checks($tests));
    }

    public function test_remove_update_health_checks_handles_non_array() {
        $this->configure();
        $this->manager->initialize();

        $this->assertSame('not-an-array', $this->manager->remove_update_health_checks('not-an-array'));
    }

    public function test_override_version_check_allows_data_during_monitoring_check() {
        Functions\when('current_filter')->justReturn('pre_set_site_transient_update_plugins');
        $this->configure();
        $this->manager->initialize();
        Complete_Updates_Manager::set_security_check_in_progress(true);

        $transient = (object) ['response' => ['a/a.php' => (object) ['new_version' => '2.0']]];

        $this->assertSame($transient, $this->manager->override_version_check($transient));
    }

    public function test_override_version_check_returns_empty_for_disabled_core_updates() {
        Functions\when('current_filter')->justReturn('pre_transient_update_core');
        $this->configure();
        $this->manager->initialize();

        $transient = (object) ['updates' => []];
        $result    = $this->manager->override_version_check($transient);

        $this->assertInstanceOf('stdClass', $result);
        $this->assertTrue(property_exists($result, 'last_checked'));
        $this->assertSame('latest', $result->response);
        $this->assertSame('6.5', $result->version_checked);
    }

    public function test_override_version_check_keeps_core_when_monitoring_enabled() {
        Functions\when('current_filter')->justReturn('pre_transient_update_core');
        $this->configure(['monitor_security_updates' => 1]);
        $this->manager->initialize();

        $transient = (object) ['updates' => [(object) ['version' => '6.6']]];

        $this->assertSame($transient, $this->manager->override_version_check($transient));
    }

    public function test_override_version_check_keeps_core_when_core_updates_enabled() {
        Functions\when('current_filter')->justReturn('pre_site_transient_update_core');
        $this->configure(['disable_core_updates' => 0]);
        $this->manager->initialize();

        $transient = (object) ['updates' => []];

        $this->assertSame($transient, $this->manager->override_version_check($transient));
    }

    public function test_override_version_check_returns_empty_plugin_transient() {
        Functions\when('current_filter')->justReturn('pre_site_transient_update_plugins');
        $this->configure();
        $this->manager->initialize();

        $result = $this->manager->override_version_check((object) ['response' => ['a/a.php' => (object) []]]);

        $this->assertInstanceOf('stdClass', $result);
        $this->assertSame([], $result->response);
        $this->assertSame([], $result->translations);
    }

    public function test_override_version_check_returns_empty_theme_transient() {
        Functions\when('current_filter')->justReturn('pre_site_transient_update_themes');
        $this->configure();
        $this->manager->initialize();

        $result = $this->manager->override_version_check((object) ['response' => []]);

        $this->assertInstanceOf('stdClass', $result);
        $this->assertSame([], $result->response);
    }

    public function test_override_version_check_keeps_enabled_plugin_transient() {
        Functions\when('current_filter')->justReturn('pre_site_transient_update_plugins');
        $this->configure(['disable_plugin_updates' => 0]);
        $this->manager->initialize();

        $transient = (object) ['response' => []];

        $this->assertSame($transient, $this->manager->override_version_check($transient));
    }

    public function test_override_version_check_handles_non_object_transient() {
        Functions\when('current_filter')->justReturn('pre_site_transient_update_plugins');
        $this->configure();
        $this->manager->initialize();

        $this->assertInstanceOf('stdClass', $this->manager->override_version_check(false));
    }

    public function test_override_version_check_ignores_unknown_filter() {
        Functions\when('current_filter')->justReturn('some_other_filter');
        $this->configure();
        $this->manager->initialize();

        $value = (object) ['response' => []];

        $this->assertSame($value, $this->manager->override_version_check($value));
    }

    public function test_override_version_check_freezes_core_updates() {
        Functions\when('current_filter')->justReturn('pre_site_transient_update_core');
        $this->configure(['disable_core_updates' => 0], ['core' => '6.5.0']);
        $this->manager->initialize();

        $transient = (object) [
            'updates' => [
                (object) ['version' => '6.6.0'],
                (object) ['version' => '6.5.1'],
                (object) ['version' => '6.5.0'],
            ],
        ];

        $result = $this->manager->override_version_check($transient);

        $this->assertCount(1, $result->updates);
        $this->assertSame('6.5.0', $result->updates[2]->version);
    }

    public function test_override_version_check_freezes_plugin_updates() {
        Functions\when('current_filter')->justReturn('pre_site_transient_update_plugins');
        $this->configure(['disable_plugin_updates' => 0], ['plugin' => ['a/a.php' => '2.0.0']]);
        $this->manager->initialize();

        $transient = (object) [
            'response' => [
                'a/a.php' => (object) ['new_version' => '2.1.0'],
                'b/b.php' => (object) ['new_version' => '3.0.0'],
            ],
        ];

        $result = $this->manager->override_version_check($transient);

        $this->assertArrayNotHasKey('a/a.php', $result->response);
        $this->assertArrayHasKey('b/b.php', $result->response);
    }

    public function test_override_version_check_freezes_theme_updates() {
        Functions\when('current_filter')->justReturn('pre_site_transient_update_themes');
        $this->configure(['disable_theme_updates' => 0], ['theme' => ['twentytwenty' => '1.5']]);
        $this->manager->initialize();

        $transient = (object) [
            'response' => [
                'twentytwenty' => (object) ['new_version' => '1.6'],
                'twentytwentyone' => (object) ['new_version' => '1.0'],
            ],
        ];

        $result = $this->manager->override_version_check($transient);

        $this->assertArrayNotHasKey('twentytwenty', $result->response);
        $this->assertArrayHasKey('twentytwentyone', $result->response);
    }

    public function test_filter_user_update_capabilities_removes_disabled_caps() {
        $this->configure();
        $this->manager->initialize();

        $caps = [
            'manage_options' => true,
            'update_core'    => true,
            'update_plugins' => true,
            'update_themes'  => true,
        ];

        $result = $this->manager->filter_user_update_capabilities($caps, [], [], null);

        $this->assertFalse($result['update_core']);
        $this->assertFalse($result['update_plugins']);
        $this->assertFalse($result['update_themes']);
    }

    public function test_filter_user_update_capabilities_is_selective() {
        $this->configure([
            'disable_core_updates'   => 0,
            'disable_plugin_updates' => 1,
            'disable_theme_updates'  => 0,
        ]);
        $this->manager->initialize();

        $caps   = [
            'manage_options' => true,
            'update_core'    => true,
            'update_plugins' => true,
            'update_themes'  => true,
        ];
        $result = $this->manager->filter_user_update_capabilities($caps, [], [], null);

        $this->assertTrue($result['update_core']);
        $this->assertFalse($result['update_plugins']);
        $this->assertTrue($result['update_themes']);
    }

    public function test_filter_user_update_capabilities_skips_non_admins() {
        $this->configure();
        $this->manager->initialize();

        $caps = ['update_core' => true];

        $this->assertSame($caps, $this->manager->filter_user_update_capabilities($caps, [], [], null));
    }

    public function test_enqueue_admin_assets_enqueues_stylesheet() {
        $this->configure();
        $this->manager->initialize();

        $this->capture_calls('wp_enqueue_style');

        $this->manager->enqueue_admin_assets();

        $this->assertSame(
            [['wum-admin', WUM_PLUGIN_URL . 'assets/admin.css', [], WUM_VERSION]],
            $this->get_captured_calls('wp_enqueue_style')
        );
    }
}
