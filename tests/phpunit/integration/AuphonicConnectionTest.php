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

    public function setUp(): void
    {
        parent::setUp();
        $this->original_get = $_GET;
        $_GET = ['page' => 'podlove_settings_modules_handle'];
        $this->module = Auphonic::instance();
        $this->module->update_module_option('auphonic_api_key', 'original');
        add_filter('wp_redirect', '__return_false');
    }

    public function tearDown(): void
    {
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
}
