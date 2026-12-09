<?php

namespace Podlove;

use Podlove\Model\Episode;

/**
 * Custom Post Type: "podcast".
 */
class Podcast_Post_Type
{
    public const SETTINGS_PAGE_HANDLE = 'podlove_settings_handle';
    public const NETWORK_SETTINGS_PAGE_HANDLE = 'podlove_network_settings_handle';

    public function __construct()
    {
        $labels = [
            'name' => __('Episodes', 'podlove-podcasting-plugin-for-wordpress'),
            'singular_name' => __('Episode', 'podlove-podcasting-plugin-for-wordpress'),
            'add_new' => __('Add New', 'podlove-podcasting-plugin-for-wordpress'),
            'add_new_item' => __('Add New Episode', 'podlove-podcasting-plugin-for-wordpress'),
            'edit_item' => __('Edit Episode', 'podlove-podcasting-plugin-for-wordpress'),
            'new_item' => __('New Episode', 'podlove-podcasting-plugin-for-wordpress'),
            'all_items' => __('All Episodes', 'podlove-podcasting-plugin-for-wordpress'),
            'view_item' => __('View Episode', 'podlove-podcasting-plugin-for-wordpress'),
            'search_items' => __('Search Episodes', 'podlove-podcasting-plugin-for-wordpress'),
            'not_found' => __('No episodes found', 'podlove-podcasting-plugin-for-wordpress'),
            'not_found_in_trash' => __('No episodes found in Trash', 'podlove-podcasting-plugin-for-wordpress'),
            'parent_item_colon' => '',
            'menu_name' => __('Episodes', 'podlove-podcasting-plugin-for-wordpress'),
        ];

        $args = [
            'labels' => $labels,
            'public' => true,
            'publicly_queryable' => true,
            'show_ui' => true,
            'show_in_menu' => true,
            'menu_position' => 5, // below "Posts"
            'query_var' => true,
            'rewrite' => [
                'slug' => trim(\Podlove\get_setting('website', 'episode_archive_slug'), '/'),
            ],
            'has_archive' => 'on' == \Podlove\get_setting('website', 'episode_archive'),
            'capability_type' => 'post',
            'supports' => ['title', 'editor', 'author', 'thumbnail', 'comments', 'revisions', 'custom-fields', 'trackbacks'],
            'register_meta_box_cb' => '\Podlove\Podcast_Post_Meta_Box::add_meta_box',
            'menu_icon' => 'data:image/svg+xml;base64,PHN2ZyB2ZXJzaW9uPSIxLjEiIGlkPSJFYmVuZV8xIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHg9IjBweCIgeT0iMHB4IiB3aWR0aD0iMTI4cHgiIGhlaWdodD0iMTI4cHgiIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBlbmFibGUtYmFja2dyb3VuZD0ibmV3IDAgMCAxMjggMTI4IiB4bWw6c3BhY2U9InByZXNlcnZlIj48cGF0aCBmaWxsPSIjRkZGRkZGIiBkPSJNMzQuNzM3LDU1LjczN2MwLTEuNTUzLTAuMjI0LTMuMDUxLTAuNjA3LTQuNDg0bDkwLjA0Ni0yNC4xMjlMMTE3LjQ0NSwyTDEwLjY2NSwzMC42MTNsMi4yNDgsOC4zOQ0KCQkJYy03LjQsMS45NzktMTIuODU3LDguNzExLTEyLjg1NywxNi43MzRjMCw5LjU3OCw3Ljc2NCwxNy4zNDEsMTcuMzQxLDE3LjM0MVYxMjUuMWgxMTAuNTQ4VjU1LjczN0gzNC43Mzd6IE0xNy4zOTYsNjIuNjc0DQoJCQljLTMuODMyLDAtNi45MzctMy4xMDYtNi45MzctNi45MzdjMC0zLjgzMiwzLjEwNS02LjkzNyw2LjkzNy02LjkzN3M2LjkzNywzLjEwNSw2LjkzNyw2LjkzNw0KCQkJQzI0LjMzMyw1OS41NjgsMjEuMjI4LDYyLjY3NCwxNy4zOTYsNjIuNjc0eiBNMjguMjM0LDc3LjQxNGwxNy4zMTgtMTcuMzQySDU2LjM5TDM5LjA3Myw3Ny40MTRIMjguMjM0eiBNNDkuOTExLDc3LjQxNA0KCQkJbDE3LjMxNy0xNy4zNDJoMTAuODM4TDYwLjc0OSw3Ny40MTRINDkuOTExeiBNNzEuNTg3LDc3LjQxNGwxNy4zMTctMTcuMzQyaDEwLjgzOEw4Mi40MjUsNzcuNDE0SDcxLjU4N3ogTTEwNC4xMDIsNzcuNDE0SDkzLjI2NA0KCQkJbDE3LjMxNi0xNy4zNDJoMTAuODM4TDEwNC4xMDIsNzcuNDE0eiIvPjwvc3ZnPg==',
            'taxonomies' => ['post_tag'],
            'show_in_rest' => true,
            'rest_base' => 'episodes',
            // 'rest_controller_class' => ...
        ];

        new \Podlove\Podcast_Post_Meta_Box();

        $args = apply_filters('podlove_post_type_args', $args);

        register_post_type('podcast', $args);

        add_action('admin_menu', [$this, 'create_menu']);

        add_action('admin_menu', [$this, 'create_modules_menu_entry'], 100);
        add_action('admin_menu', [$this, 'create_expert_settings_menu_entry'], 200);
        add_action('admin_menu', [$this, 'create_tools_menu_entry'], 250);
        add_action('admin_menu', [$this, 'create_support_menu_entry'], 300);

        add_action('after_delete_post', [$this, 'delete_trashed_episodes']);
        add_filter('pre_get_posts', [$this, 'enable_tag_and_category_search']);
        add_filter('post_class', [$this, 'add_post_class']);
        add_filter('close_comments_for_post_types', [$this, 'compatibility_with_auto_comment_closing']);

        add_filter('get_the_excerpt', [$this, 'default_excerpt_to_episode_summary'], 10, 2);

        add_filter('save_post_podcast', [$this, 'save_post_podcast'], 10, 3);
    }

    public function save_post_podcast($post_id, $post, $update)
    {
        // NOTE: not checking for $update and instead always calling this might
        // fix an issue where the episode is not writable for some people.

        // if ($update === false) {
        $this->handle_episode_created($post_id, $post);
        // }
    }

    /**
     * Add .post CSS class to post-classes to work around themes using the
     * .post class to style articles.
     *
     * @param array $classes
     *
     * @return array
     */
    public function add_post_class($classes)
    {
        if (get_post_type() == 'podcast') {
            $classes[] = 'post';
        }

        return $classes;
    }

    /**
     * Add compatibility for automatic comment closing.
     *
     * WordPress has an option to automatically close commenting after some time.
     * By default, it only works for "post" post types. But there is a hook to
     * add post types.
     *
     * @param array $post_types
     *
     * @return array
     */
    public function compatibility_with_auto_comment_closing($post_types)
    {
        $post_types[] = 'podcast';

        return $post_types;
    }

    /**
     * Enable tag and category search results for all post types.
     *
     * @param mixed $query
     *
     * @return mixed
     */
    public function enable_tag_and_category_search($query)
    {
        // @see https://github.com/podlove/podlove-publisher/issues/1017
        if (defined('PODLOVE_DISABLE_TAG_AND_CATEGORY_SEARCH') && constant('PODLOVE_DISABLE_TAG_AND_CATEGORY_SEARCH')) {
            return $query;
        }

        // Only modify main queries on the frontend
        if (!$query->is_main_query() || is_admin()) {
            return $query;
        }

        if ((is_category() || is_tag()) && empty($query->query_vars['suppress_filters'])) {
            $post_type = $query->get('post_type');

            // Ensure post_type is an array with 'podcast' included
            $post_type = empty($post_type) ? ['post'] : (array) $post_type;

            if (!in_array('podcast', $post_type)) {
                $post_type[] = 'podcast';
            }

            $query->set('post_type', $post_type);
        }

        return $query;
    }

    public function default_excerpt_to_episode_summary($excerpt, $post)
    {
        if (get_post_type($post) !== 'podcast') {
            return $excerpt;
        }

        $episode = \Podlove\Model\Episode::find_or_create_by_post_id($post->ID);
        $excerpt = strlen($episode->summary || '') > 0 ? $episode->summary : $excerpt;

        return apply_filters('wp_trim_excerpt', $excerpt);
    }

    public function create_menu()
    {
        // create new top-level menu
        $hook = add_menu_page(
            // $page_title
            __('Podlove Plugin Settings', 'podlove-podcasting-plugin-for-wordpress'),
            // $menu_title
            'Podlove',
            // $capability
            'podlove_read_dashboard',
            // $menu_slug
            self::SETTINGS_PAGE_HANDLE,
            // $function
            function () { // see \Podlove\Settings\Dashboard
            },
            // $icon_url
            'data:image/svg+xml;base64,PHN2ZyB2ZXJzaW9uPSIxLjEiIGlkPSJFYmVuZV8xIiB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHg9IjBweCIgeT0iMHB4IiB3aWR0aD0iMTI4cHgiIGhlaWdodD0iMTI4cHgiIHZpZXdCb3g9IjAgMCAxMjggMTI4IiBlbmFibGUtYmFja2dyb3VuZD0ibmV3IDAgMCAxMjggMTI4IiB4bWw6c3BhY2U9InByZXNlcnZlIj48cGF0aCBmaWxsPSIjRkZGRkZGIiBkPSJNOTIuMjczLDEyNy45OTVIMzUuOTQzYy00LjQ0NCwwLTguMDQ3LTMuNTgxLTguMDQ3LTcuOTk5VjguMDExYzAtNC40MTcsMy42MDMtNy45OTksOC4wNDctNy45OTloNTYuMzMxDQoJYzQuNDQzLDAsOC4wNDcsMy41ODIsOC4wNDcsNy45OTl2MTExLjk4NUMxMDAuMzIsMTI0LjQxNCw5Ni43MTgsMTI3Ljk5NSw5Mi4yNzMsMTI3Ljk5NXogTTYzLjYwNSwxMTEuOTk2DQoJYzEzLjMzMywwLDI0LjE0MS0xMC43NDMsMjQuMTQxLTIzLjk5N2MwLTEzLjI1MS0xMC44MDktMjMuOTk1LTI0LjE0MS0yMy45OTVjLTEzLjMzMywwLTI0LjE0MSwxMC43NDQtMjQuMTQxLDIzLjk5NQ0KCUMzOS40NjQsMTAxLjI1Myw1MC4yNzMsMTExLjk5Niw2My42MDUsMTExLjk5NnogTTkyLjI3Myw4LjAxMUgzNS45NDN2NDcuOTkzaDU2LjMzMVY4LjAxMUw5Mi4yNzMsOC4wMTF6IE02My42MDUsNzkuMjQ2DQoJYzQuODY0LDAsOC44MDYsMy45Miw4LjgwNiw4Ljc1M2MwLDQuODM2LTMuOTQsOC43NTUtOC44MDYsOC43NTVjLTQuODY0LDAtOC44MDctMy45MTktOC44MDctOC43NTUNCglDNTQuNzk5LDgzLjE2Niw1OC43NDIsNzkuMjQ2LDYzLjYwNSw3OS4yNDZ6Ii8+PHBhdGggZmlsbD0iI0ZGRkZGRiIgZD0iTTYzLjk5MiwyMi45NzJjNS4wMzMtMTEuMjUsMjAuMjk5LTkuMDk4LDIwLjM5OCw0LjUzNGMwLjA1Nyw3LjgwOS0yMC4zNjksMjEuODcxLTIwLjM2OSwyMS44NzENCglzLTIwLjQ3LTEzLjkyOS0yMC40MTMtMjEuNzg5QzQzLjcwOCwxMy45ODgsNTguNzEyLDExLjI1Myw2My45OTIsMjIuOTcyeiIvPjwvc3ZnPg=='
            // $position
        );

        new \Podlove\Settings\Dashboard(self::SETTINGS_PAGE_HANDLE);
        new \Podlove\Settings\Analytics(self::SETTINGS_PAGE_HANDLE);
        new \Podlove\Settings\Podcast(self::SETTINGS_PAGE_HANDLE);
        new \Podlove\Settings\EpisodeAsset(self::SETTINGS_PAGE_HANDLE);
        new \Podlove\Settings\Feed(self::SETTINGS_PAGE_HANDLE);
        new \Podlove\Settings\Templates(self::SETTINGS_PAGE_HANDLE);
        new \Podlove\Settings\FileType(self::SETTINGS_PAGE_HANDLE);

        do_action('podlove_register_settings_pages', self::SETTINGS_PAGE_HANDLE);
    }

    public function create_modules_menu_entry()
    {
        new \Podlove\Settings\Modules(self::SETTINGS_PAGE_HANDLE);
    }

    public function create_expert_settings_menu_entry()
    {
        new \Podlove\Settings\Settings(self::SETTINGS_PAGE_HANDLE);
    }

    public function create_tools_menu_entry()
    {
        new \Podlove\Settings\Tools(self::SETTINGS_PAGE_HANDLE);
    }

    public function create_support_menu_entry()
    {
        new \Podlove\Settings\Support(self::SETTINGS_PAGE_HANDLE);
    }

    /**
     * Hook into post deletion and remove associated episode.
     *
     * @param int $post_id
     */
    public function delete_trashed_episodes($post_id)
    {
        $episode = Model\Episode::find_one_by_post_id($post_id);

        if (!$episode) {
            return;
        }

        if ($media_files = Model\MediaFile::find_all_by_episode_id($episode->id)) {
            foreach ($media_files as $media_file) {
                $media_file->delete();
            }
        }

        do_action('podlove_delete_episode', $episode);

        $episode->delete();
    }

    private function handle_episode_created($post_id, $post)
    {
        $episode = Episode::find_one_by_property('post_id', $post_id);

        // bail if episode already exists
        if ($episode) {
            return;
        }

        // otherwise create new episode
        $episode = new Episode();
        $episode->post_id = $post_id;
        $episode->type = 'full';
        $episode->save();

        do_action('podlove_episode_created', $episode);
    }
}
