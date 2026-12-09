<?php

namespace Podlove\Modules\Networks;

use Podlove\Model\Template;
use Podlove\Modules\Networks\Model\PodcastList;

class Networks extends \Podlove\Modules\Base
{
    protected $module_group = 'system';

    public function get_module_name()
    {
        return __('Podcast Network', 'podlove-podcasting-plugin-for-wordpress');
    }

    public function get_module_description()
    {
        return __('Support for Podcast Networks using <a href="http://codex.wordpress.org/Create_A_Network">WordPress Multisite</a> environments.', 'podlove-podcasting-plugin-for-wordpress');
    }

    public static function is_core()
    {
        return true;
    }

    public function load()
    {
        // skip module outsite multisite environments
        if (!function_exists('is_plugin_active_for_network')) {
            require_once ABSPATH.'/wp-admin/includes/plugin.php';
        }

        if (is_multisite()) {
            // Actions after activation
            add_action('podlove_module_was_activated_networks', [$this, 'was_activated']);
        }

        // filter allows force-enabling network module
        // @see https://github.com/podlove/podlove-publisher/issues/995
        $active = is_plugin_active_for_network(basename(\Podlove\PLUGIN_DIR).'/'.\Podlove\PLUGIN_FILE_NAME);
        if (!apply_filters('podlove_network_module_activate', $active)) {
            return;
        }

        // Adding Network Admin Menu
        add_action('network_admin_menu', [$this, 'create_network_menu']);

        // Twig template filter
        add_filter('podlove_templates_global_context', [$this, 'twig_template_filter']);

        add_filter('podlove_system_report_fields', [$this, 'add_system_report_validations']);

        // Styles
        add_action('admin_print_styles', [$this, 'scripts_and_styles']);

        AdminBarMenu::init();
    }

    public function add_system_report_validations($fields)
    {
        $fields['multisite'] = [
            'callback' => function () {
                if (self::is_active_in_main_blog()) {
                    return 'ok';
                }

                return [
                    'message' => __('Podlove Publisher is not activated in main blog!', 'podlove-podcasting-plugin-for-wordpress'),
                    'notice' => __('If you want to use Podcast network functionality you have to activate the Podlove Plugin in your main WordPress blog to work properly', 'podlove-podcasting-plugin-for-wordpress'),
                ];
            },
        ];

        return $fields;
    }

    public function twig_template_filter($context)
    {
        return array_merge(
            $context,
            ['network' => new \Podlove\Modules\Networks\Template\Network()]
        );
    }

    // Was activated
    public function was_activated($module_name = 'networks')
    {
        PodcastList::with_network_scope(function () {
            PodcastList::build();
        });

        Template::with_network_scope(function () {
            Template::build();
        });
    }

    /**
     * Network podcast lists are shared across all sites of the network.
     * They are only removed when the plugin is uninstalled network-wide,
     * never when a single site is deleted or the plugin is uninstalled for one site.
     */
    public function uninstall_network()
    {
        PodcastList::with_network_scope(function () {
            PodcastList::destroy();
        });
    }

    // Register Network Admin Menu
    public function create_network_menu()
    {
        // create new top-level menu
        $hook = add_menu_page(
            // $page_title
            __('Podlove Plugin Settings', 'podlove-podcasting-plugin-for-wordpress'),
            // $menu_title
            'Podlove',
            // $capability
            'administrator',
            // $menu_slug
            \Podlove\Podcast_Post_Type::NETWORK_SETTINGS_PAGE_HANDLE,
            // $function
            function () { // see \Podlove\Settings\Dashboard
            },
            // $icon_url
            'data:image/svg+xml;base64,PHN2ZyB2ZXJzaW9uPSIxLjEiIGlkPSJFYmVuZV8xIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHg9IjBweCIgeT0iMHB4IiB3aWR0aD0iMTI4cHgiIGhlaWdodD0iMTI4cHgiIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBlbmFibGUtYmFja2dyb3VuZD0ibmV3IDAgMCAxMjggMTI4IiB4bWw6c3BhY2U9InByZXNlcnZlIj48cGF0aCBmaWxsPSIjRkZGRkZGIiBkPSJNOTIuMjczLDEyNy45OTVIMzUuOTQzYy00LjQ0NCwwLTguMDQ3LTMuNTgxLTguMDQ3LTcuOTk5VjguMDExYzAtNC40MTcsMy42MDMtNy45OTksOC4wNDctNy45OTloNTYuMzMxDQoJYzQuNDQzLDAsOC4wNDcsMy41ODIsOC4wNDcsNy45OTl2MTExLjk4NUMxMDAuMzIsMTI0LjQxNCw5Ni43MTgsMTI3Ljk5NSw5Mi4yNzMsMTI3Ljk5NXogTTYzLjYwNSwxMTEuOTk2DQoJYzEzLjMzMywwLDI0LjE0MS0xMC43NDMsMjQuMTQxLTIzLjk5N2MwLTEzLjI1MS0xMC44MDktMjMuOTk1LTI0LjE0MS0yMy45OTVjLTEzLjMzMywwLTI0LjE0MSwxMC43NDQtMjQuMTQxLDIzLjk5NQ0KCUMzOS40NjQsMTAxLjI1Myw1MC4yNzMsMTExLjk5Niw2My42MDUsMTExLjk5NnogTTkyLjI3Myw4LjAxMUgzNS45NDN2NDcuOTkzaDU2LjMzMVY4LjAxMUw5Mi4yNzMsOC4wMTF6IE02My42MDUsNzkuMjQ2DQoJYzQuODY0LDAsOC44MDYsMy45Miw4LjgwNiw4Ljc1M2MwLDQuODM2LTMuOTQsOC43NTUtOC44MDYsOC43NTVjLTQuODY0LDAtOC44MDctMy45MTktOC44MDctOC43NTUNCglDNTQuNzk5LDgzLjE2Niw1OC43NDIsNzkuMjQ2LDYzLjYwNSw3OS4yNDZ6Ii8+PHBhdGggZmlsbD0iI0ZGRkZGRiIgZD0iTTYzLjk5MiwyMi45NzJjNS4wMzMtMTEuMjUsMjAuMjk5LTkuMDk4LDIwLjM5OCw0LjUzNGMwLjA1Nyw3LjgwOS0yMC4zNjksMjEuODcxLTIwLjM2OSwyMS44NzENCglzLTIwLjQ3LTEzLjkyOS0yMC40MTMtMjEuNzg5QzQzLjcwOCwxMy45ODgsNTguNzEyLDExLjI1Myw2My45OTIsMjIuOTcyeiIvPjwvc3ZnPg=='
            // $position
        );

        new \Podlove\Modules\Networks\Settings\Dashboard(\Podlove\Podcast_Post_Type::NETWORK_SETTINGS_PAGE_HANDLE);
        new \Podlove\Modules\Networks\Settings\PodcastLists(\Podlove\Podcast_Post_Type::NETWORK_SETTINGS_PAGE_HANDLE);
        new \Podlove\Modules\Networks\Settings\Templates(\Podlove\Podcast_Post_Type::NETWORK_SETTINGS_PAGE_HANDLE);

        do_action('podlove_register_settings_pages', \Podlove\Podcast_Post_Type::NETWORK_SETTINGS_PAGE_HANDLE);
    }

    public function scripts_and_styles()
    {
        wp_register_style(
            'podlove_network_admin_style',
            \Podlove\PLUGIN_URL.'/lib/modules/networks/css/admin.css',
            false,
            \Podlove\get_plugin_header('Version')
        );
        wp_enqueue_style('podlove_network_admin_style');
    }

    private static function is_active_in_main_blog()
    {
        global $current_site;

        return \Podlove\with_blog_scope($current_site->blog_id, function () {
            return is_plugin_active(plugin_basename(\Podlove\PLUGIN_FILE));
        });
    }
}
