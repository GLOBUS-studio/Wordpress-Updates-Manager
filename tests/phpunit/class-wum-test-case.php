<?php
/**
 * Base test case for Complete Updates Manager tests.
 *
 * Uses Brain\Monkey to stub WordPress functions. Plugin files are loaded
 * ONCE after Brain\Monkey is initialized so that function redefinitions work.
 */

use Brain\Monkey;
use Brain\Monkey\Functions;

abstract class WUM_TestCase extends \PHPUnit\Framework\TestCase {

    /** @var bool */
    private static $plugin_loaded = false;

    /** @var array<string, array<int, array<int, mixed>>> */
    protected $captured_calls = [];

    /**
     * Load plugin files once, after Brain\Monkey stubs are in place.
     */
    private static function load_plugin_files(): void {
        if (self::$plugin_loaded) {
            return;
        }

        require_once WUM_PLUGIN_DIR . 'includes/helpers.php';
        require_once WUM_PLUGIN_DIR . 'includes/class-updates-manager.php';
        require_once WUM_PLUGIN_DIR . 'includes/class-admin-interface.php';
        require_once WUM_PLUGIN_DIR . 'includes/class-settings.php';

        self::$plugin_loaded = true;
    }

    protected function setUp(): void {
        parent::setUp();
        Monkey\setUp();

        // Register all WordPress function stubs via Brain\Monkey BEFORE loading plugin files.
        $this->register_wordpress_stubs();

        // Now load plugin files - Brain\Monkey's Patchwork can intercept all WP functions.
        self::load_plugin_files();

        if (class_exists('Complete_Updates_Manager')) {
            Complete_Updates_Manager::set_security_check_in_progress(false);
        }

        $_GET  = [];
        $_POST = [];
    }

    protected function tearDown(): void {
        if (class_exists('Complete_Updates_Manager')) {
            Complete_Updates_Manager::set_security_check_in_progress(false);
        }

        $_GET  = [];
        $_POST = [];

        Monkey\tearDown();
        parent::tearDown();
    }

    /**
     * Register WordPress function stubs that helpers.php and classes need to parse.
     * These are default stubs; individual tests can override them with Functions\expect().
     */
    private function register_wordpress_stubs(): void {
        Functions\stubEscapeFunctions();
        Functions\stubTranslationFunctions();

        Functions\when('current_user_can')->justReturn(true);
        Functions\when('admin_url')->justReturn('https://example.com/wp-admin/');
        Functions\when('get_option')->justReturn([]);
        Functions\when('add_option')->justReturn(true);
        Functions\when('update_option')->justReturn(true);
        Functions\when('delete_option')->justReturn(true);
        Functions\when('delete_transient')->justReturn(true);
        Functions\when('delete_site_transient')->justReturn(true);
        Functions\when('get_transient')->justReturn(false);
        Functions\when('set_transient')->justReturn(true);
        Functions\when('get_site_transient')->justReturn(false);
        Functions\when('set_site_transient')->justReturn(true);
        Functions\when('wp_parse_args')->alias(function ($args, $defaults) {
            return array_merge((array) $defaults, (array) $args);
        });
        Functions\when('wp_verify_nonce')->justReturn(true);
        Functions\when('wp_nonce_field')->alias(function ($action, $name = '_wpnonce') {
            echo '<input type="hidden" name="' . $name . '" value="test-nonce" />';
        });
        Functions\when('wp_nonce_url')->alias(function ($url, $action) { return $url; });
        Functions\when('add_query_arg')->alias(function ($args, $url = '') {
            return $url . '?' . http_build_query((array) $args);
        });
        Functions\when('sanitize_text_field')->alias(function ($str) { return strip_tags((string) $str); });
        Functions\when('sanitize_html_class')->alias(function ($class) { return preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $class); });
        Functions\when('sanitize_key')->alias(function ($key) { return strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $key)); });
        Functions\when('wp_json_encode')->alias('json_encode');
        Functions\when('wp_unslash')->alias(function ($value) {
            if (is_array($value)) {
                return array_map('wp_unslash', $value);
            }
            return is_string($value) ? stripslashes($value) : $value;
        });
        Functions\when('wp_parse_url')->alias('parse_url');
        Functions\when('plugin_basename')->alias(function ($file) {
            return basename(dirname($file)) . '/' . basename($file);
        });
        Functions\when('trailingslashit')->alias(function ($string) {
            return rtrim((string) $string, '/\\') . '/';
        });
        Functions\when('add_action')->justReturn(true);
        Functions\when('add_filter')->justReturn(true);
        Functions\when('remove_action')->justReturn(true);
        Functions\when('remove_all_filters')->justReturn(true);
        Functions\when('wp_clear_scheduled_hook')->justReturn(true);
        Functions\when('wp_schedule_single_event')->justReturn(true);
        Functions\when('wp_get_themes')->justReturn([]);
        Functions\when('get_plugins')->justReturn([]);
        Functions\when('get_bloginfo')->justReturn('6.5');
        Functions\when('get_plugin_data')->justReturn([
            'Name'    => 'Complete Updates Manager',
            'Version' => '1.1.0',
        ]);
        Functions\when('is_admin')->justReturn(true);
        Functions\when('load_plugin_textdomain')->justReturn(true);
        Functions\when('current_filter')->justReturn('');
        Functions\when('checked')->justReturn('');
        Functions\when('selected')->justReturn('');
        Functions\when('get_admin_page_title')->justReturn('Updates Manager');
        Functions\when('wp_style_is')->justReturn(true);
        Functions\when('wp_enqueue_style')->justReturn(true);
        Functions\when('wp_enqueue_script')->justReturn(true);
        Functions\when('wp_add_inline_style')->justReturn(true);
        Functions\when('settings_fields')->justReturn('');
        Functions\when('do_settings_sections')->justReturn('');
        Functions\when('submit_button')->justReturn('');
        Functions\when('add_settings_section')->justReturn('');
        Functions\when('add_settings_field')->justReturn('');
        Functions\when('register_setting')->justReturn('');
        Functions\when('add_options_page')->justReturn('');
        Functions\when('check_admin_referer')->justReturn(true);
        Functions\when('wp_remote_get')->justReturn([
            'headers'  => [],
            'body'     => '{}',
            'response' => ['code' => 200, 'message' => 'OK'],
        ]);
        Functions\when('is_wp_error')->justReturn(false);
        Functions\when('wp_remote_retrieve_body')->alias(function ($response) {
            return is_array($response) && isset($response['body']) ? $response['body'] : '';
        });
        Functions\when('wp_update_plugins')->justReturn(true);
        Functions\when('wp_update_themes')->justReturn(true);
        Functions\when('wp_get_theme')->justReturn(new class {
            public function exists() {
                return true;
            }
            public function get($key) {
                return 'Theme ' . $key;
            }
        });
    }

    /**
     * Capture calls to a WordPress function.
     *
     * @param string $name   Function name.
     * @param mixed  $return Return value.
     */
    protected function capture_calls( $name, $return = true ) {
        $this->captured_calls[ $name ] = [];

        Functions\when( $name )->alias(
            function () use ( $name, $return ) {
                $this->captured_calls[ $name ][] = func_get_args();
                return $return;
            }
        );
    }

    /**
     * Return captured calls for a function.
     *
     * @param string $name Function name.
     * @return array
     */
    protected function get_captured_calls( $name ) {
        return isset( $this->captured_calls[ $name ] ) ? $this->captured_calls[ $name ] : [];
    }
}
