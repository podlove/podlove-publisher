<?php

use Podlove\Modules\Auphonic\Auphonic;

/**
 * @internal
 *
 * @coversNothing
 */
class AuphonicConnectionTest extends WP_UnitTestCase
{
    private $module;
    private $original_get;
    private $original_cookies;

    public function setUp(): void
    {
        parent::setUp();
        $this->original_cookies = $_COOKIE;
        $this->original_get = $_GET;
        $_GET = ['page' => 'podlove_settings_modules_handle'];
        $this->module = Auphonic::instance();
        $this->module->update_module_option('auphonic_api_key', 'original');
        add_filter('wp_redirect', '__return_false');
    }

    public function tearDown(): void
    {
        $_COOKIE = $this->original_cookies;
        $_GET = $this->original_get;
        wp_set_current_user(0);
        remove_filter('wp_redirect', '__return_false');
        parent::tearDown();
    }

    public function testOnlyAdministratorsCanResetTheConnection(): void
    {
        $_GET['reset_auphonic_auth_code'] = '1';
        foreach ([null, 'subscriber', 'editor', 'administrator'] as $role) {
            wp_set_current_user($role ? $this->factory->user->create(['role' => $role]) : 0);
            if ($role === 'editor') {
                wp_get_current_user()->add_cap('podlove_use_auphonic');
            }
            $_GET['_wpnonce'] = wp_create_nonce('podlove_reset_auphonic_connection');
            $this->module->check_code();
            $expected = $role === 'administrator' ? '' : 'original';
            $this->assertSame($expected, $this->module->get_module_option('auphonic_api_key'));
        }
    }

    public function testResetRequiresAnActionSpecificNonceForTheCurrentUser(): void
    {
        wp_set_current_user($this->factory->user->create(['role' => 'administrator']));
        $other_nonce = wp_create_nonce('podlove_reset_auphonic_connection');
        wp_set_current_user($this->factory->user->create(['role' => 'administrator']));
        $_GET['reset_auphonic_auth_code'] = '1';

        foreach ([null, 'invalid', [], wp_create_nonce('another_action'), $other_nonce] as $nonce) {
            $_GET['_wpnonce'] = $nonce;
            $this->module->check_code();
            $this->assertSame('original', $this->module->get_module_option('auphonic_api_key'));
        }
    }

    public function testOAuthUsesADirectAuthorizationLink(): void
    {
        $admin = $this->factory->user->create(['role' => 'administrator']);
        wp_set_current_user($admin);
        $_COOKIE[LOGGED_IN_COOKIE] = wp_generate_auth_cookie($admin, time() + HOUR_IN_SECONDS, 'logged_in');
        $html = $this->oauthModule()->get_authorization_description();

        $this->assertSame(1, preg_match('~<a [^>]*href="(https://auphonic\.com/oauth2/authorize/\?[^"]+)"~', $html, $links));
        parse_str(wp_parse_url(html_entity_decode($links[1]), PHP_URL_QUERY), $query);
        $this->assertSame('code', $query['response_type']);
        $this->assertNotEmpty($query['client_id']);
        $this->assertSame(admin_url('admin.php?page=podlove_settings_modules_handle'), $query['redirect_uri']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/D', $query['state']);
    }

    public function testOAuthStateIsBoundToTheAdministratorSessionAndUsedOnce(): void
    {
        $admin = $this->factory->user->create(['role' => 'administrator']);
        wp_set_current_user($admin);
        $cookie = wp_generate_auth_cookie($admin, time() + HOUR_IN_SECONDS, 'logged_in');
        $_COOKIE[LOGGED_IN_COOKIE] = $cookie;
        $module = $this->oauthModule();
        $state = $module->startAuthorization();
        $this->assertNotEmpty($state);
        $this->assertNotSame($state, $module->startAuthorization());

        $_GET['code'] = 'test-code';
        foreach ([null, [], 'invalid', str_repeat('a', 64)] as $invalid) {
            $_GET['state'] = $invalid;
            $module->check_code();
        }

        $_GET['state'] = $state;
        $_COOKIE[LOGGED_IN_COOKIE] = wp_generate_auth_cookie($admin, time() + HOUR_IN_SECONDS, 'logged_in');
        $module->check_code();
        $_COOKIE[LOGGED_IN_COOKIE] = $cookie;
        wp_set_current_user($this->factory->user->create(['role' => 'administrator']));
        $module->check_code();
        wp_set_current_user(0);
        $module->check_code();
        $this->assertSame([], $module->exchanges);
        $this->assertSame('original', $module->get_module_option('auphonic_api_key'));

        wp_set_current_user($admin);
        $module->check_code();
        $this->assertSame('connected', $module->get_module_option('auphonic_api_key'));
        $_GET['code'] = 'replay';
        $module->check_code();
        $this->assertSame(['test-code'], $module->exchanges);
    }

    public function testExpiredOAuthStateIsRejected(): void
    {
        $admin = $this->factory->user->create(['role' => 'administrator']);
        wp_set_current_user($admin);
        $_COOKIE[LOGGED_IN_COOKIE] = wp_generate_auth_cookie($admin, time() + HOUR_IN_SECONDS, 'logged_in');
        $module = $this->oauthModule();
        $expire = static function ($name) {
            if (str_starts_with($name, '_transient_timeout_podlove_auphonic_state_')) {
                update_option($name, time() - 1);
            }
        };
        add_action('added_option', $expire);
        $_GET['state'] = $module->startAuthorization();
        remove_action('added_option', $expire);
        $_GET['code'] = 'expired';
        $module->check_code();
        $this->assertSame([], $module->exchanges);
        $this->assertSame('original', $module->get_module_option('auphonic_api_key'));
    }

    public function testResetLinkWorksEvenWhenOAuthCannotStart(): void
    {
        wp_set_current_user($this->factory->user->create(['role' => 'administrator']));
        unset($_COOKIE[LOGGED_IN_COOKIE]);
        $module = $this->oauthModule();
        $html = $module->get_authorization_description();
        $this->assertStringNotContainsString('auphonic.com/oauth2/authorize', $html);
        $this->assertSame(1, preg_match('/href="([^"]+reset_auphonic_auth_code[^"]+)"/', $html, $matches));
        parse_str(wp_parse_url(html_entity_decode($matches[1]), PHP_URL_QUERY), $_GET);
        $module->check_code();
        $this->assertSame('', $module->get_module_option('auphonic_api_key'));
    }

    private function oauthModule(): Auphonic
    {
        set_transient('podlove_auphonic_user', (object) ['data' => (object) ['username' => 'tester']]);
        $module = new class extends Auphonic {
            public $exchanges = [];

            public function __construct() {}

            public function get_module_options_name()
            {
                return Auphonic::instance()->get_module_options_name();
            }

            public function get_authorization_description()
            {
                return parent::get_authorization_description();
            }

            public function startAuthorization(): string
            {
                $html = html_entity_decode($this->get_authorization_description());
                preg_match('/&state=([a-f0-9]{64})/', $html, $matches);

                return $matches[1];
            }

            protected function exchange_oauth_code(string $code): ?string
            {
                $this->exchanges[] = $code;

                return 'connected';
            }
        };
        $module->load();

        return $module;
    }
}
