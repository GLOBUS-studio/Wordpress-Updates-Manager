<?php
/**
 * Tests for Complete_Updates_Manager_Admin class.
 */

use Brain\Monkey\Functions;

/**
 * Minimal admin bar test double.
 */
class WUM_Test_Admin_Bar {
    /** @var array|null */
    public $menu = null;

    /**
     * Capture a menu item.
     *
     * @param array $args Menu arguments.
     */
    public function add_menu( $args ) {
        $this->menu = $args;
    }
}

/**
 * Class Test_Admin_Interface
 */
class Test_Admin_Interface extends WUM_TestCase {

    /** @var Complete_Updates_Manager_Admin */
    private $admin;

    protected function setUp(): void {
        parent::setUp();

        $this->stub_settings();
        $this->admin = new Complete_Updates_Manager_Admin();
    }

    /**
     * Stub plugin options.
     *
     * @param array $overrides Settings overrides.
     */
    private function stub_settings( array $overrides = [] ) {
        $settings = array_merge(wum_get_default_settings(), $overrides);

        Functions\when('get_option')->alias(function ($name, $default = false) use ($settings) {
            if ('wum_settings' === $name) {
                return $settings;
            }
            return $default;
        });
    }

    public function test_add_admin_bar_notice_adds_menu_when_updates_disabled() {
        $bar = new WUM_Test_Admin_Bar();

        $this->admin->add_admin_bar_notice($bar);

        $this->assertIsArray($bar->menu);
        $this->assertSame('wum-notice', $bar->menu['id']);
        $this->assertStringContainsString('Updates Disabled', $bar->menu['title']);
    }

    public function test_add_admin_bar_notice_skips_when_nothing_disabled() {
        $this->stub_settings([
            'disable_core_updates'   => 0,
            'disable_plugin_updates' => 0,
            'disable_theme_updates'  => 0,
        ]);
        $bar = new WUM_Test_Admin_Bar();

        $this->admin->add_admin_bar_notice($bar);

        $this->assertNull($bar->menu);
    }

    public function test_add_admin_bar_notice_skips_users_without_capability() {
        Functions\when('current_user_can')->justReturn(false);
        $bar = new WUM_Test_Admin_Bar();

        $this->admin->add_admin_bar_notice($bar);

        $this->assertNull($bar->menu);
    }

    public function test_add_plugin_action_links_contains_expected_links() {
        $links = $this->admin->add_plugin_action_links([]);

        $html = implode('', $links);

        $this->assertStringContainsString('Settings', $html);
        $this->assertStringContainsString('Documentation', $html);
        $this->assertStringContainsString('Updates disabled', $html);
        $this->assertStringContainsString('rel="noopener noreferrer"', $html);
    }

    public function test_enqueue_admin_styles_adds_inline_style_and_script_on_settings_page() {
        $this->capture_calls('wp_add_inline_style');
        $this->capture_calls('wp_enqueue_script');

        $this->admin->enqueue_admin_styles('settings_page_complete-updates-manager');

        $inline = $this->get_captured_calls('wp_add_inline_style');
        $script = $this->get_captured_calls('wp_enqueue_script');

        $this->assertCount(1, $inline);
        $this->assertCount(1, $script);
        $this->assertSame('wum-admin', $script[0][0]);
        $this->assertSame(WUM_PLUGIN_URL . 'assets/admin.js', $script[0][1]);
        $this->assertSame(['jquery'], $script[0][2]);
        $this->assertSame(WUM_VERSION, $script[0][3]);
        $this->assertTrue($script[0][4]);
    }

    public function test_enqueue_admin_styles_skips_script_on_other_pages() {
        $this->capture_calls('wp_add_inline_style');
        $this->capture_calls('wp_enqueue_script');

        $this->admin->enqueue_admin_styles('edit.php');

        $this->assertCount(1, $this->get_captured_calls('wp_add_inline_style'));
        $this->assertCount(0, $this->get_captured_calls('wp_enqueue_script'));
    }

    public function test_enqueue_admin_styles_skips_inline_style_when_admin_bar_missing() {
        Functions\when('wp_style_is')->justReturn(false);
        $this->capture_calls('wp_add_inline_style');

        $this->admin->enqueue_admin_styles('edit.php');

        $this->assertCount(0, $this->get_captured_calls('wp_add_inline_style'));
    }

    public function test_show_first_activation_notice_renders_when_enabled() {
        Functions\when('get_option')->alias(function ($name, $default = false) {
            if ('wum_show_activation_notice' === $name) {
                return true;
            }
            return $default;
        });

        ob_start();
        $this->admin->show_first_activation_notice();
        $output = ob_get_clean();

        $this->assertStringContainsString('Complete Updates Manager - Important Security Notice', $output);
        $this->assertStringContainsString('I Understand, Dismiss', $output);
    }

    public function test_show_first_activation_notice_does_nothing_when_disabled() {
        Functions\when('get_option')->justReturn(false);

        ob_start();
        $this->admin->show_first_activation_notice();
        $output = ob_get_clean();

        $this->assertSame('', $output);
    }

    public function test_show_first_activation_notice_skips_users_without_capability() {
        Functions\when('get_option')->alias(function ($name, $default = false) {
            return 'wum_show_activation_notice' === $name ? true : $default;
        });
        Functions\when('current_user_can')->justReturn(false);

        ob_start();
        $this->admin->show_first_activation_notice();
        $output = ob_get_clean();

        $this->assertSame('', $output);
    }

    public function test_show_first_activation_notice_dismisses_with_valid_nonce() {
        Functions\when('get_option')->alias(function ($name, $default = false) {
            return 'wum_show_activation_notice' === $name ? true : $default;
        });
        $_GET = [
            'wum_dismiss_notice' => '1',
            '_wpnonce'           => 'valid-nonce',
        ];

        $this->capture_calls('delete_option');

        ob_start();
        $this->admin->show_first_activation_notice();
        $output = ob_get_clean();

        $this->assertSame('', $output);
        $this->assertCount(1, $this->get_captured_calls('delete_option'));
        $this->assertSame(['wum_show_activation_notice'], $this->get_captured_calls('delete_option')[0]);
    }

    public function test_show_first_activation_notice_does_not_dismiss_without_nonce() {
        Functions\when('get_option')->alias(function ($name, $default = false) {
            return 'wum_show_activation_notice' === $name ? true : $default;
        });
        $_GET = ['wum_dismiss_notice' => '1'];
        $this->capture_calls('delete_option');

        ob_start();
        $this->admin->show_first_activation_notice();
        $output = ob_get_clean();

        $this->assertStringContainsString('Important Security Notice', $output);
        $this->assertCount(0, $this->get_captured_calls('delete_option'));
    }
}
