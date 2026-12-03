<?php
/**
 * Tests for uninstall.php.
 */

use Brain\Monkey\Functions;

/**
 * Class Test_Uninstall
 *
 * @coversNothing
 */
class Test_Uninstall extends WUM_TestCase {

    /** @var string */
    private $uninstall_file;

    protected function setUp(): void {
        parent::setUp();

        $this->uninstall_file = dirname(__DIR__, 2) . '/dist/complete-updates-manager/uninstall.php';
    }

    public function test_uninstall_not_called_directly_is_defined() {
        $this->assertTrue(defined('WP_UNINSTALL_PLUGIN'));
    }

    public function test_uninstall_file_exists() {
        $this->assertFileExists($this->uninstall_file);
    }

    public function test_uninstall_file_is_valid_php() {
        $content = file_get_contents($this->uninstall_file);

        $this->assertStringContainsString('WP_UNINSTALL_PLUGIN', $content);
        $this->assertStringContainsString('delete_option', $content);
        $this->assertStringContainsString('delete_transient', $content);
    }

    public function test_uninstall_removes_all_plugin_options() {
        $content          = file_get_contents($this->uninstall_file);
        $expected_options = [
            'wum_settings',
            'wum_version_freeze',
            'wum_security_issues',
            'wum_first_activation_done',
            'wum_show_activation_notice',
        ];

        foreach ($expected_options as $option) {
            $this->assertStringContainsString($option, $content, "Uninstall file should remove $option");
        }
    }

    public function test_uninstall_clears_update_transients() {
        $content            = file_get_contents($this->uninstall_file);
        $expected_transients = ['update_core', 'update_plugins', 'update_themes'];

        foreach ($expected_transients as $transient) {
            $this->assertStringContainsString($transient, $content);
        }
    }

    public function test_uninstall_executes_cleanup() {
        $this->capture_calls('delete_option');
        $this->capture_calls('delete_transient');
        $this->capture_calls('delete_site_transient');

        require $this->uninstall_file;

        $this->assertCount(5, $this->get_captured_calls('delete_option'));
        $this->assertSame([['wum_security_check']], $this->get_captured_calls('delete_transient'));
        $this->assertCount(4, $this->get_captured_calls('delete_site_transient'));
    }
}
