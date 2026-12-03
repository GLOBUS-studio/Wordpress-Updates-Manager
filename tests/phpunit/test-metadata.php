<?php
/**
 * Tests for plugin metadata consistency.
 */

/**
 * Class Test_Metadata
 */
class Test_Metadata extends \PHPUnit\Framework\TestCase {

    /** @var string */
    private $plugin_file;

    /** @var string */
    private $readme_file;

    protected function setUp(): void {
        parent::setUp();

        $this->plugin_file = dirname(__DIR__, 2) . '/dist/complete-updates-manager/complete-updates-manager.php';
        $this->readme_file = dirname(__DIR__, 2) . '/dist/complete-updates-manager/readme.txt';
    }

    /**
     * Read the plugin header value.
     *
     * @param string $field Header field.
     * @return string
     */
    private function header( $field ) {
        $content = file_get_contents($this->plugin_file);
        preg_match('/^[ \t\/*#@]*' . preg_quote($field, '/') . ':\s*(.+)$/mi', $content, $matches);

        return isset($matches[1]) ? trim($matches[1]) : '';
    }

    /**
     * Read a readme header value.
     *
     * @param string $field Header field.
     * @return string
     */
    private function readme_header( $field ) {
        $content = file_get_contents($this->readme_file);
        preg_match('/^' . preg_quote($field, '/') . ':\s*(.+)$/mi', $content, $matches);

        return isset($matches[1]) ? trim($matches[1]) : '';
    }

    /**
     * Read the readme plugin title.
     *
     * @return string
     */
    private function readme_title() {
        $content = file_get_contents($this->readme_file);
        preg_match('/^===\s*(.+?)\s*===$/m', $content, $matches);

        return isset($matches[1]) ? trim($matches[1]) : '';
    }

    public function test_plugin_name_matches_readme_title() {
        $this->assertSame('Complete Updates Manager', $this->header('Plugin Name'));
        $this->assertSame($this->header('Plugin Name'), $this->readme_title());
    }

    public function test_version_matches_readme_stable_tag() {
        $this->assertSame($this->header('Version'), $this->readme_header('Stable tag'));
    }

    public function test_requires_headers_match_readme() {
        $this->assertSame('5.8', $this->header('Requires at least'));
        $this->assertSame($this->readme_header('Requires at least'), $this->header('Requires at least'));
        $this->assertSame('7.4', $this->header('Requires PHP'));
        $this->assertSame($this->readme_header('Requires PHP'), $this->header('Requires PHP'));
    }

    public function test_license_is_consistent() {
        $expected = 'GPLv2 or later';

        $this->assertSame($expected, $this->header('License'));
        $this->assertSame($expected, $this->readme_header('License'));

        $license = file_get_contents(dirname(__DIR__, 2) . '/LICENSE');
        $this->assertStringContainsString('GNU GENERAL PUBLIC LICENSE', $license);
        $this->assertStringContainsString('Version 2, June 1991', $license);
    }

    public function test_text_domain_is_declared() {
        $this->assertSame('complete-updates-manager', $this->header('Text Domain'));
        $this->assertSame('/languages', $this->header('Domain Path'));
    }

    public function test_readme_has_contributors() {
        $this->assertSame('globusstudio', $this->readme_header('Contributors'));
    }

    public function test_readme_has_current_test_and_php_versions() {
        $this->assertSame('7.2', $this->readme_header('Tested up to'));
        $this->assertSame('7.4', $this->readme_header('Requires PHP'));
    }

    public function test_plugin_does_not_use_destructive_plugins_api_removal() {
        $content = file_get_contents($this->plugin_file);

        $this->assertStringNotContainsString('remove_all_filters', $content);
    }
}
