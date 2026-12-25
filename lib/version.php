<?php

/**
 * Version management for database migrations.
 *
 * Database changes require special care:
 * - the model has to be adjusted for users installing the plugin
 * - the current setup has to be migrated for current users
 *
 * These migrations are a way to handle current users. They do *not*
 * run on plugin activation.
 *
 * Pattern:
 *
 * - increment \Podlove\DATABASE_VERSION constant by 1, e.g.
 *         ```php
 *         define( __NAMESPACE__ . '\DATABASE_VERSION', 2 );
 *         ```
 *
 * - add a case in `\Podlove\run_migrations_for_version`, e.g.
 *         ```php
 *         function run_migrations_for_version( $version ) {
 *            global $wpdb;
 *            switch ( $version ) {
 *                case 2:
 *                    $wbdb-> // run sql or whatever
 *                    break;
 *            }
 *        }
 *        ```
 *
 *        Feel free to move the migration code into a separate function if it's
 *        rather complex.
 *
 * - adjust the main model / setup process so new users installing the plugin
 *   will have these changes too
 *
 * - Test the migrations! :)
 */

namespace Podlove;

use Podlove\Jobs\CronJobRunner;

define('Podlove\DATABASE_VERSION', 172);
define('Podlove\DATABASE_MIGRATION_NONCE_ACTION', 'podlove_database_migration');

add_action('admin_init', '\Podlove\maybe_run_database_migrations');
add_action('admin_init', '\Podlove\run_database_migrations', 5);

function maybe_run_database_migrations()
{
    $database_version = get_option('podlove_database_version');

    if ($database_version === false) {
        // plugin has just been installed
        update_option('podlove_database_version', DATABASE_VERSION);
    } elseif ($database_version < DATABASE_VERSION && current_user_can('update_plugins')) {
        $request_uri = isset($_SERVER['REQUEST_URI']) ? wp_unslash($_SERVER['REQUEST_URI']) : admin_url();
        wp_safe_redirect(database_migration_url($request_uri));

        exit;
    }
}

function database_migration_url($request_uri)
{
    $url = add_query_arg([
        'podlove_page' => 'podlove_upgrade',
        '_wp_http_referer' => $request_uri,
    ], admin_url('index.php'));

    return add_query_arg('_wpnonce', wp_create_nonce(DATABASE_MIGRATION_NONCE_ACTION), $url);
}

function database_migration_request_is_authorized()
{
    if (!current_user_can('update_plugins') || !isset($_REQUEST['_wpnonce'])) {
        return false;
    }

    $nonce = sanitize_text_field(wp_unslash($_REQUEST['_wpnonce']));

    return (bool) wp_verify_nonce($nonce, DATABASE_MIGRATION_NONCE_ACTION);
}

function run_database_migrations()
{
    if (!isset($_REQUEST['podlove_page']) || $_REQUEST['podlove_page'] != 'podlove_upgrade') {
        return;
    }

    if (get_option('podlove_database_version') >= DATABASE_VERSION) {
        return;
    }

    if (!database_migration_request_is_authorized()) {
        return;
    }

    if (is_multisite()) {
        set_time_limit(0); // may take a while, depending on network size
        \Podlove\for_every_podcast_blog(function () {
            migrate_for_current_blog();
        });
    } else {
        migrate_for_current_blog();
    }

    if (isset($_REQUEST['_wp_http_referer']) && $_REQUEST['_wp_http_referer']) {
        wp_safe_redirect($_REQUEST['_wp_http_referer']);

        exit;
    }
}

function migrate_for_current_blog()
{
    $database_version = get_option('podlove_database_version');

    for ($i = $database_version + 1; $i <= DATABASE_VERSION; ++$i) {
        Log::get()->addInfo(sprintf('Migrate blog %d to version %d', get_current_blog_id(), $i));
        \Podlove\run_migrations_for_version($i);
        update_option('podlove_database_version', $i);
    }

    // flush rewrite rules after migrations
    set_transient('podlove_needs_to_flush_rewrite_rules', true);

    // purge cache after migrations
    $cache = Cache\TemplateCache::get_instance();
    $cache->setup_purge();
}

/**
 * Find and run migration for given version number.
 *
 * @todo  move migrations into separate files
 *
 * @param int $version
 */
function run_migrations_for_version($version)
{
    global $wpdb;

    switch ($version) {
        case 10:
            $sql = sprintf(
                'ALTER TABLE `%s` ADD COLUMN `summary` TEXT',
                Model\Episode::table_name()
            );
            $wpdb->query($sql);

            break;
        case 11:
            $sql = sprintf(
                'ALTER TABLE `%s` ADD COLUMN `downloadable` INT',
                Model\EpisodeAsset::table_name()
            );
            $wpdb->query($sql);

            break;
        case 12:
            $sql = sprintf(
                'UPDATE `%s` SET `downloadable` = 1',
                Model\EpisodeAsset::table_name()
            );
            $wpdb->query($sql);

            break;
        case 13:
            $opus = ['name' => 'Opus Audio', 'type' => 'audio', 'mime_type' => 'audio/opus', 'extension' => 'opus'];
            $f = new \Podlove\Model\FileType();
            foreach ($opus as $key => $value) {
                $f->{$key} = $value;
            }
            $f->save();

            break;
        case 14:
            $sql = sprintf(
                'ALTER TABLE `%s` RENAME TO `%s`',
                $wpdb->prefix.'podlove_medialocation',
                Model\EpisodeAsset::table_name()
            );
            $wpdb->query($sql);

            break;
        case 15:
            $sql = sprintf(
                'ALTER TABLE `%s` CHANGE `media_location_id` `episode_asset_id` INT',
                Model\MediaFile::table_name()
            );
            $wpdb->query($sql);

            break;
        case 16:
            $sql = sprintf(
                'ALTER TABLE `%s` CHANGE `media_location_id` `episode_asset_id` INT',
                Model\Feed::table_name()
            );
            $wpdb->query($sql);

            break;
        case 17:
            $sql = sprintf(
                'ALTER TABLE `%s` RENAME TO `%s`',
                $wpdb->prefix.'podlove_mediaformat',
                Model\FileType::table_name()
            );
            $wpdb->query($sql);

            break;
        case 18:
            $sql = sprintf(
                'ALTER TABLE `%s` CHANGE `media_format_id` `file_type_id` INT',
                Model\EpisodeAsset::table_name()
            );
            $wpdb->query($sql);

            break;
        case 19:
            Model\Template::build();

            break;
        case 20:
            $sql = sprintf(
                'ALTER TABLE `%s` ADD COLUMN `suffix` VARCHAR(255)',
                Model\EpisodeAsset::table_name()
            );
            $wpdb->query($sql);
            $sql = sprintf(
                'ALTER TABLE `%s` DROP COLUMN `url_template`',
                Model\EpisodeAsset::table_name()
            );
            $wpdb->query($sql);

            break;
        case 21:
            $podcast = Model\Podcast::get();
            $podcast->url_template = '%media_file_base_url%%episode_slug%%suffix%.%format_extension%';
            $podcast->save();

            break;
        case 22:
            $sql = sprintf(
                'ALTER TABLE `%s` ADD COLUMN `redirect_http_status` INT AFTER `redirect_url`',
                Model\Feed::table_name()
            );
            $wpdb->query($sql);

            break;
        case 23:
            $sql = sprintf(
                'ALTER TABLE `%s` DROP COLUMN `show_description`',
                Model\Feed::table_name()
            );
            $wpdb->query($sql);

            break;
        case 24:
            $podcast = Model\Podcast::get();
            update_option('podlove_asset_assignment', [
                'image' => $podcast->supports_cover_art,
                'chapters' => $podcast->chapter_file,
            ]);

            break;
        case 25:
            // rename meta podlove_guid to _podlove_guid
            $episodes = Model\Episode::all();
            foreach ($episodes as $episode) {
                $post = get_post($episode->post_id);

                // skip revisions
                if ($post->post_status == 'inherit') {
                    continue;
                }

                $guid = get_post_meta($episode->post_id, 'podlove_guid', true);

                if (!$guid) {
                    $guid = $post->guid;
                }

                delete_post_meta($episode->post_id, 'podlove_guid');
                update_post_meta($episode->post_id, '_podlove_guid', $guid);
            }

            break;
        case 26:
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` MODIFY COLUMN `subtitle` TEXT',
                Model\Episode::table_name()
            ));

            break;
        case 27:
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `record_date` DATETIME AFTER `chapters`',
                Model\Episode::table_name()
            ));
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `publication_date` DATETIME AFTER `record_date`',
                Model\Episode::table_name()
            ));

            break;
        case 28:
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `position` FLOAT AFTER `downloadable`',
                Model\EpisodeAsset::table_name()
            ));
            $wpdb->query(sprintf(
                'UPDATE `%s` SET position = id',
                Model\EpisodeAsset::table_name()
            ));

            break;
        case 29:
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `embed_content_encoded` INT AFTER `limit_items`',
                Model\Feed::table_name()
            ));

            break;
        case 30:
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` MODIFY `autoinsert` VARCHAR(255)',
                Model\Template::table_name()
            ));

            break;
        case 32:
            flush_rewrite_rules();

            break;
        case 33:
            $apd = ['name' => 'Auphonic Production Description', 'type' => 'metadata', 'mime_type' => 'application/json', 'extension' => 'json'];
            $f = new \Podlove\Model\FileType();
            foreach ($apd as $key => $value) {
                $f->{$key} = $value;
            }
            $f->save();

            break;
        case 34:
            $options = get_option('podlove', []);
            if (!array_key_exists('episode_archive', $options)) {
                $options['episode_archive'] = 'on';
            }

            if (!array_key_exists('episode_archive_slug', $options)) {
                $options['episode_archive_slug'] = '/podcast/';
            }

            if (!array_key_exists('use_post_permastruct', $options)) {
                $options['use_post_permastruct'] = 'off';
            }

            if (!array_key_exists('custom_episode_slug', $options)) {
                $options['custom_episode_slug'] = '/podcast/%podcast%/';
            } else {
                $options['custom_episode_slug'] = preg_replace('#/+#', '/', '/'.str_replace('#', '', $options['custom_episode_slug']));
            }

            update_option('podlove', $options);

            break;
        case 35:
            Model\Feed::build_indices();
            Model\FileType::build_indices();
            Model\EpisodeAsset::build_indices();
            Model\MediaFile::build_indices();
            Model\Episode::build_indices();
            Model\Template::build_indices();

            break;
        case 36:
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `etag` VARCHAR(255)',
                Model\MediaFile::table_name()
            ));

            break;
        case 37:
            Modules\Base::activate('asset_validation');

            break;
        case 38:
            Modules\Base::activate('logging');

            break;
        case 39:
            // migrate previous template autoinsert settings
            $assignments = Model\TemplateAssignment::get_instance();
            $results = $wpdb->get_results(
                sprintf('SELECT * FROM `%s`', Model\Template::table_name())
            );

            foreach ($results as $template) {
                if ($template->autoinsert == 'beginning') {
                    $assignments->top = $template->id;
                } elseif ($template->autoinsert == 'end') {
                    $assignments->bottom = $template->id;
                }
            }

            $assignments->save();

            // remove template autoinsert column
            $sql = sprintf(
                'ALTER TABLE `%s` DROP COLUMN `autoinsert`',
                Model\Template::table_name()
            );
            $wpdb->query($sql);

            break;
        case 40:
            $wpdb->query(sprintf(
                'UPDATE `%s` SET position = id WHERE position IS NULL',
                Model\EpisodeAsset::table_name()
            ));

            break;
        case 41:
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `position` FLOAT AFTER `slug`',
                Model\Feed::table_name()
            ));
            $wpdb->query(sprintf(
                'UPDATE `%s` SET position = id',
                Model\Feed::table_name()
            ));

            break;
        case 42:
            $wpdb->query(
                'DELETE FROM `'.$wpdb->options.'` WHERE option_name LIKE "%podlove_chapters_string_%"'
            );

            break;
        case 43:
            $podlove_options = get_option('podlove', []);

            $podlove_website = [
                'merge_episodes' => isset($podlove_options['merge_episodes']) ? $podlove_options['merge_episodes'] : false,
                'hide_wp_feed_discovery' => isset($podlove_options['hide_wp_feed_discovery']) ? $podlove_options['hide_wp_feed_discovery'] : false,
                'use_post_permastruct' => isset($podlove_options['use_post_permastruct']) ? $podlove_options['use_post_permastruct'] : false,
                'custom_episode_slug' => isset($podlove_options['custom_episode_slug']) ? $podlove_options['custom_episode_slug'] : '/episode/%podcast%',
                'episode_archive' => isset($podlove_options['episode_archive']) ? $podlove_options['episode_archive'] : false,
                'episode_archive_slug' => isset($podlove_options['episode_archive_slug']) ? $podlove_options['episode_archive_slug'] : '/podcast/',
                'url_template' => isset($podlove_options['url_template']) ? $podlove_options['url_template'] : '%media_file_base_url%%episode_slug%%suffix%.%format_extension%',
            ];
            $podlove_metadata = [
                'enable_episode_record_date' => isset($podlove_options['enable_episode_record_date']) ? $podlove_options['enable_episode_record_date'] : false,
                'enable_episode_publication_date' => isset($podlove_options['enable_episode_publication_date']) ? $podlove_options['enable_episode_publication_date'] : false,
            ];
            $podlove_redirects = [
                'podlove_setting_redirect' => isset($podlove_options['podlove_setting_redirect']) ? $podlove_options['podlove_setting_redirect'] : [],
            ];

            add_option('podlove_website', $podlove_website);
            add_option('podlove_metadata', $podlove_metadata);
            add_option('podlove_redirects', $podlove_redirects);

            break;
        case 44:
            $wpdb->query(
                'DELETE FROM `'.$wpdb->postmeta.'` WHERE meta_key = "last_validated_at"'
            );

            break;
        case 45:
            delete_transient('podlove_auphonic_user');
            delete_transient('podlove_auphonic_presets');

            break;
        case 46:
            if (Modules\Base::is_active('contributors')) {
                // manually trigger activation if the old module was active
                $module = Modules\Contributors\Contributors::instance();
                $module->was_activated('contributors');

                // then, migrate existing contributors
                // register old taxonomy so it can be queried
                $args = [
                    'hierarchical' => false,
                    'labels' => [],
                    'show_ui' => true,
                    'show_tagcloud' => true,
                    'query_var' => true,
                    'rewrite' => ['slug' => 'contributor'],
                ];

                register_taxonomy('podlove-contributors', 'podcast', $args);
                $contributor_settings = get_option('podlove_contributors', []);

                $contributors = get_terms('podlove-contributors', ['hide_empty' => 0]);

                if ($contributors && !is_wp_error($contributors) && Modules\Contributors\Model\Contributor::count() == 0) {
                    foreach ($contributors as $contributor) {
                        // create new contributor
                        $new = new \Podlove\Modules\Contributors\Model\Contributor();
                        $new->publicname = $contributor->name;
                        $new->realname = $contributor->name;
                        $new->slug = $contributor->slug;
                        $new->showpublic = true;

                        if (isset($contributor_settings[$contributor->term_id]['contributor_email'])) {
                            $email = $contributor_settings[$contributor->term_id]['contributor_email'];
                            if ($email) {
                                $new->privateemail = $email;
                                $new->avatar = $email;
                            }
                        }
                        $new->save();

                        // create contributions
                        $query = new \WP_Query([
                            'posts_per_page' => -1,
                            'post_type' => 'podcast',
                            'tax_query' => [
                                [
                                    'taxonomy' => 'podlove-contributors',
                                    'field' => 'slug',
                                    'terms' => $contributor->slug,
                                ],
                            ],
                        ]);
                        while ($query->have_posts()) {
                            $post = $query->next_post();
                            $contribution = new \Podlove\Modules\Contributors\Model\EpisodeContribution();
                            $contribution->contributor_id = $new->id;
                            $contribution->episode_id = Model\Episode::find_one_by_post_id($post->ID)->id;
                            $contribution->save();
                        }
                    }
                }
            }

            break;
        case 47:
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `protected` TINYINT(1) NULL',
                Model\Feed::table_name()
            ));
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `protection_type` TINYINT(1)',
                Model\Feed::table_name()
            ));
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `protection_user` VARCHAR(60)',
                Model\Feed::table_name()
            ));
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `protection_password` VARCHAR(64)',
                Model\Feed::table_name()
            ));

            break;
        case 48:
            $podcast = Model\Podcast::get();
            $podcast->limit_items = '-1';
            $podcast->save();

            break;
        case 49:
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `explicit` TINYINT',
                Model\Episode::table_name()
            ));

            break;
        case 50:
            $podcast = Model\Podcast::get();
            $podcast->license_type = 'other';
            $podcast->save();

            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `license_type` VARCHAR(255) AFTER `publication_date`',
                Model\Episode::table_name()
            ));
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `license_name` TEXT AFTER `license_type`',
                Model\Episode::table_name()
            ));
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `license_url` TEXT AFTER `license_name`',
                Model\Episode::table_name()
            ));
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `license_cc_allow_modifications` TEXT AFTER `license_url`',
                Model\Episode::table_name()
            ));
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `license_cc_allow_commercial_use` TEXT AFTER `license_cc_allow_modifications`',
                Model\Episode::table_name()
            ));
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `license_cc_license_jurisdiction` TEXT AFTER `license_cc_allow_commercial_use`',
                Model\Episode::table_name()
            ));

            break;
        case 51:
            if (Modules\Base::is_active('contributors')) {
                Modules\Contributors\Model\ContributorGroup::build();

                $wpdb->query(sprintf(
                    'ALTER TABLE `%s` ADD COLUMN `group_id` VARCHAR(255) AFTER `role_id`',
                    Modules\Contributors\Model\EpisodeContribution::table_name()
                ));
                $wpdb->query(sprintf(
                    'ALTER TABLE `%s` ADD COLUMN `group_id` VARCHAR(255) AFTER `role_id`',
                    Modules\Contributors\Model\ShowContribution::table_name()
                ));
                $wpdb->query(sprintf(
                    'ALTER TABLE `%s` ADD COLUMN `paypal` VARCHAR(255) AFTER `flattr`',
                    Modules\Contributors\Model\Contributor::table_name()
                ));
                $wpdb->query(sprintf(
                    'ALTER TABLE `%s` ADD COLUMN `bitcoin` VARCHAR(255) AFTER `paypal`',
                    Modules\Contributors\Model\Contributor::table_name()
                ));
                $wpdb->query(sprintf(
                    'ALTER TABLE `%s` ADD COLUMN `litecoin` VARCHAR(255) AFTER `bitcoin`',
                    Modules\Contributors\Model\Contributor::table_name()
                ));
                $wpdb->query(sprintf(
                    'ALTER TABLE `%s` DROP COLUMN `permanentcontributor`',
                    Modules\Contributors\Model\Contributor::table_name()
                ));
                $wpdb->query(sprintf(
                    'ALTER TABLE `%s` DROP COLUMN `role`',
                    Modules\Contributors\Model\Contributor::table_name()
                ));
            }

            break;
        case 52:
            if (Modules\Base::is_active('contributors')) {
                $wpdb->query(sprintf(
                    'ALTER TABLE `%s` ADD COLUMN `jobtitle` VARCHAR(255) AFTER `department`',
                    Modules\Contributors\Model\Contributor::table_name()
                ));
            }

            break;
        case 53:
            // set all Episode as published (fix for ADN Module)
            $episodes = Model\Episode::all();
            foreach ($episodes as $episode) {
                $post = get_post($episode->post_id);
                if ($post->post_status == 'publish') {
                    update_post_meta($episode->post_id, '_podlove_episode_was_published', true);
                }
            }

            break;
        case 54:
            if (Modules\Base::is_active('contributors')) {
                $wpdb->query(sprintf(
                    'ALTER TABLE `%s` ADD COLUMN `googleplus` TEXT AFTER `ADN`',
                    Modules\Contributors\Model\Contributor::table_name()
                ));
                $wpdb->query(sprintf(
                    'ALTER TABLE `%s` CHANGE COLUMN `showpublic` `visibility` TINYINT(1)',
                    Modules\Contributors\Model\Contributor::table_name()
                ));
            }

            break;
        case 55:
            if (Modules\Base::is_active('contributors')) {
                Modules\Contributors\Model\DefaultContribution::build();

                $wpdb->query(sprintf(
                    'ALTER TABLE `%s` ADD COLUMN `comment` TEXT AFTER `position`',
                    Modules\Contributors\Model\EpisodeContribution::table_name()
                ));
                $wpdb->query(sprintf(
                    'ALTER TABLE `%s` ADD COLUMN `comment` TEXT AFTER `position`',
                    Modules\Contributors\Model\ShowContribution::table_name()
                ));
            }

            break;
        case 56:
            // migrate Podcast Contributors to Default Contributors
            if (Modules\Base::is_active('contributors')) {
                $podcast_contributors = Modules\Contributors\Model\ShowContribution::all();
                foreach ($podcast_contributors as $podcast_contributor_key => $podcast_contributor) {
                    $new = new \Podlove\Modules\Contributors\Model\DefaultContribution();
                    $new->contributor_id = $podcast_contributor->contributor_id;
                    $new->group_id = $podcast_contributor->group_id;
                    $new->role_id = $podcast_contributor->role_id;
                    $new->position = $podcast_contributor->positon;
                    $new->save();
                }
            }

            break;
        case 57:
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `append_name_to_podcast_title` TINYINT(1) NULL AFTER `embed_content_encoded`',
                Model\Feed::table_name()
            ));

            break;
        case 58:
            // if contributors module is active, activate social module
            if (Modules\Base::is_active('contributors')) {
                Modules\Base::activate('social');
            }

            break;
        case 59:
            if (Modules\Base::is_active('bitlove')) {
                $wpdb->query(sprintf(
                    "ALTER TABLE `%s` ADD COLUMN `bitlove` TINYINT(1) DEFAULT '0'",
                    Model\Feed::table_name()
                ));
            }

            break;
        case 60:
            Modules\Base::activate('oembed');
            Modules\Base::activate('feed_validation');

            break;
        case 61:
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` DROP COLUMN `publication_date`',
                Model\Episode::table_name()
            ));

            break;
        case 62:
            // rename column
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` CHANGE COLUMN `record_date` `recording_date` DATETIME',
                Model\Episode::table_name()
            ));

            // update settings
            $meta = get_option('podlove_metadata');

            if (isset($meta['enable_episode_publication_date'])) {
                unset($meta['enable_episode_publication_date']);
            }

            if (isset($meta['enable_episode_record_date'])) {
                $meta['enable_episode_recording_date'] = $meta['enable_episode_record_date'];
                unset($meta['enable_episode_record_date']);
            }

            update_option('podlove_metadata', $meta);

            break;
        case 63:
            if (Modules\Base::is_active('social')) {
                $tumblr_service = Modules\Social\Model\Service::find_one_by_property('title', 'Tumblr');
                $tumblr_service->url_scheme = 'http://%account-placeholder%.tumblr.com/';
                $tumblr_service->save();
            }

            break;
        case 64:
            if (Modules\Base::is_active('social')) {
                $services = [
                    [
                        'title' => '500px',
                        'type' => 'social',
                        'description' => '500px Account',
                        'logo' => '500px-128.png',
                        'url_scheme' => 'https://500px.com/%account-placeholder%',
                    ],
                    [
                        'title' => 'Last.fm',
                        'type' => 'social',
                        'description' => 'Last.fm Account',
                        'logo' => 'lastfm-128.png',
                        'url_scheme' => 'https://www.lastfm.de/user/%account-placeholder%',
                    ],
                    [
                        'title' => 'OpenStreetMap',
                        'type' => 'social',
                        'description' => 'OpenStreetMap Account',
                        'logo' => 'openstreetmap-128.png',
                        'url_scheme' => 'https://www.openstreetmap.org/user/%account-placeholder%',
                    ],
                    [
                        'title' => 'Soup',
                        'type' => 'social',
                        'description' => 'Soup Account',
                        'logo' => 'soup-128.png',
                        'url_scheme' => 'http://%account-placeholder%.soup.io',
                    ],
                ];

                foreach ($services as $service_key => $service) {
                    $c = new \Podlove\Modules\Social\Model\Service();
                    $c->title = $service['title'];
                    $c->type = $service['type'];
                    $c->description = $service['description'];
                    $c->logo = $service['logo'];
                    $c->url_scheme = $service['url_scheme'];
                    $c->save();
                }
            }

            break;
        case 65:
            if (Modules\Base::is_active('social')) {
                $flattr_service = Modules\Social\Model\Service::find_one_by_where("`title` = 'Flattr' AND `type` = 'donation'");
                if ($flattr_service) {
                    $contributor_flattr_donations_accounts = Modules\Social\Model\ContributorService::find_all_by_property('service_id', $flattr_service->id);

                    foreach ($contributor_flattr_donations_accounts as $contributor_flattr_donations_account) {
                        $contributor = Modules\Contributors\Model\Contributor::find_by_id($contributor_flattr_donations_account->contributor_id);

                        if ($contributor && is_null($contributor->flattr)) {
                            $contributor->flattr = $contributor_flattr_donations_account->value;
                            $contributor->save();
                        }

                        $contributor_flattr_donations_account->delete();
                    }

                    $flattr_service->delete();
                }
            }

            break;
        case 66:
            // Temporary add license_type and CC license fields to episode model
            Model\Episode::property('license_type', 'VARCHAR(255)');
            Model\Episode::property('license_cc_allow_modifications', 'VARCHAR(255)');
            Model\Episode::property('license_cc_allow_commercial_use', 'VARCHAR(255)');
            Model\Episode::property('license_cc_license_jurisdiction', 'VARCHAR(255)');

            $podcast = Model\Podcast::get();
            $episodes = Model\Episode::all();

            // Migration for Podcast
            if (
                $podcast->license_type == 'cc' && $podcast->license_cc_allow_commercial_use !== ''
                && $podcast->license_cc_allow_modifications !== '' && $podcast->license_cc_license_jurisdiction !== ''
            ) {
                $license = [
                    'version' => '3.0',
                    'commercial_use' => $podcast->license_cc_allow_commercial_use,
                    'modification' => $podcast->license_cc_allow_modifications,
                    'jurisdiction' => $podcast->license_cc_license_jurisdiction,
                ];

                $podcast->license_url = Model\License::get_url_from_license($license);
                $podcast->license_name = Model\License::get_name_from_license($license);

                $podcast->save();
            }

            // Migration for Episodes
            foreach ($episodes as $episode) {
                if (
                    $episode->license_type == 'other' || $episode->license_cc_allow_commercial_use == ''
                    || $episode->license_cc_allow_modifications == '' || $episode->license_cc_license_jurisdiction == ''
                ) {
                    continue;
                }

                $license = [
                    'version' => '3.0',
                    'commercial_use' => $episode->license_cc_allow_commercial_use,
                    'modification' => $episode->license_cc_allow_modifications,
                    'jurisdiction' => $episode->license_cc_license_jurisdiction,
                ];

                $episode->license_url = Model\License::get_url_from_license($license);
                $episode->license_name = Model\License::get_name_from_license($license);

                $episode->save();
            }

            break;
        case 67:
            if (Modules\Base::is_active('social')) {
                $instagram_service = Modules\Social\Model\Service::find_one_by_where("`title` = 'Instagram' AND `type` = 'social'");
                if ($instagram_service) {
                    $instagram_service->url_scheme = 'https://instagram.com/%account-placeholder%';
                    $instagram_service->save();
                }
            }

            break;
        case 68: // Do that ADN module fix again, as we forgot to mark all episodes as published if the ADN module is activated
            $episodes = Model\Episode::all();
            foreach ($episodes as $episode) {
                $post = get_post($episode->post_id);
                if ($post->post_status == 'publish' && !get_post_meta($episode->post_id, '_podlove_episode_was_published', true)) {
                    update_post_meta($episode->post_id, '_podlove_episode_was_published', true);
                }
            }

            break;
        case 69:
            if (Modules\Base::is_active('app_dot_net')) {
                $adn = Modules\AppDotNet\App_Dot_Net::instance();
                if ($adn->get_module_option('adn_auth_key')) {
                    $adn->update_module_option('adn_automatic_announcement', 'on');
                }
            }

            break;
        case 70:
            Model\DownloadIntent::build();
            Model\UserAgent::build();

            break;
        case 71:
            // update for everyone, so even those with inactive service tables get updated
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` CHANGE COLUMN `type` `category` VARCHAR(255)',
                Modules\Social\Model\Service::table_name()
            ));

            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `type` VARCHAR(255) AFTER `category`',
                Modules\Social\Model\Service::table_name()
            ));

            $services = Modules\Social\Model\Service::all();
            foreach ($services as $service) {
                $service->type = strtolower($service->title);
                $service->save();
            }

            break;
        case 72:
            if (Modules\Base::is_active('social')) {
                $services = [
                    [
                        'title' => 'Vimeo',
                        'type' => 'vimeo',
                        'category' => 'social',
                        'description' => 'Vimeo Account',
                        'logo' => 'vimeo-128.png',
                        'url_scheme' => 'http://vimeo.com/%account-placeholder%',
                    ],
                    [
                        'title' => 'about.me',
                        'type' => 'about.me',
                        'category' => 'social',
                        'description' => 'about.me Account',
                        'logo' => 'aboutme-128.png',
                        'url_scheme' => 'http://about.me/%account-placeholder%',
                    ],
                    [
                        'title' => 'Gittip',
                        'type' => 'gittip',
                        'category' => 'donation',
                        'description' => 'Gittip Account',
                        'logo' => 'gittip-128.png',
                        'url_scheme' => 'https://www.gittip.com/%account-placeholder%',
                    ],
                ];

                foreach ($services as $service_key => $service) {
                    $c = new \Podlove\Modules\Social\Model\Service();
                    $c->title = $service['title'];
                    $c->type = $service['type'];
                    $c->category = $service['category'];
                    $c->description = $service['description'];
                    $c->logo = $service['logo'];
                    $c->url_scheme = $service['url_scheme'];
                    $c->save();
                }
            }

            break;
        case 73:
            if (Modules\Base::is_active('social')) {
                $jabber_service = Modules\Social\Model\Service::find_one_by_where("`type` = 'jabber' AND `category` = 'social'");
                if ($jabber_service) {
                    $jabber_service->url_scheme = 'jabber:%account-placeholder%';
                    $jabber_service->save();
                }
            }

            break;
        case 74:
            Model\GeoArea::build();
            Model\GeoAreaName::build();
            Geo_Ip::register_updater_cron();

            break;
        case 75:
            $tracking = get_option('podlove_tracking');
            $tracking['mode'] = 0;
            update_option('podlove_tracking', $tracking);

            break;
        case 76:
            set_transient('podlove_needs_to_flush_rewrite_rules', true);

            break;
        case 77:
            // delete empty user agents
            $userAgentTable = Model\UserAgent::table_name();
            $downloadIntentTable = Model\DownloadIntent::table_name();

            $sql = "SELECT
				di.id
			FROM
				{$downloadIntentTable} di
				JOIN {$userAgentTable} ua ON ua.id = di.user_agent_id
			WHERE
				ua.user_agent IS NULL";
            $ids = $wpdb->get_col($sql);

            if (is_array($ids) && count($ids)) {
                $sql = "UPDATE {$downloadIntentTable} SET user_agent_id = NULL WHERE id IN (".implode(',', $ids).')';
                $wpdb->query($sql);

                $sql = "DELETE FROM {$userAgentTable} WHERE user_agent IS NULL";
                $wpdb->query($sql);
            }

            break;
        case 78:
            if (Modules\Base::is_active('social')) {
                $c = new \Podlove\Modules\Social\Model\Service();
                $c->title = 'Auphonic Credits';
                $c->category = 'donation';
                $c->type = 'auphonic credits';
                $c->description = 'Auphonic Account';
                $c->logo = 'auphonic-128.png';
                $c->url_scheme = 'https://auphonic.com/donate_credits?user=%account-placeholder%';
                $c->save();
            }

            break;
        case 79:
            set_transient('podlove_needs_to_flush_rewrite_rules', true);
            $cache = Cache\TemplateCache::get_instance();
            $cache->setup_purge();

            break;
        case 80:
            $sql = sprintf(
                'ALTER TABLE `%s` ADD COLUMN `httprange` VARCHAR(255)',
                Model\DownloadIntent::table_name()
            );
            $wpdb->query($sql);

            break;
        case 81:
            // remove all caches with old namespace
            $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE \"_transient_podlove_cache%\"");

            break;
        case 82:
            // set all redirect entries to active
            $redirect_settings = \Podlove\get_setting('redirects', 'podlove_setting_redirect');
            foreach ($redirect_settings as $index => $data) {
                $redirect_settings[$index]['active'] = 'active';
            }
            update_option('podlove_redirects', ['podlove_setting_redirect' => $redirect_settings]);

            break;
        case 83:
            Model\DownloadIntentClean::build();

            $alterations = [
                'ALTER TABLE `%s` ADD COLUMN `bot` TINYINT',
                'ALTER TABLE `%s` ADD COLUMN `client_name` VARCHAR(255)',
                'ALTER TABLE `%s` ADD COLUMN `client_version` VARCHAR(255)',
                'ALTER TABLE `%s` ADD COLUMN `client_type` VARCHAR(255)',
                'ALTER TABLE `%s` ADD COLUMN `os_name` VARCHAR(255)',
                'ALTER TABLE `%s` ADD COLUMN `os_version` VARCHAR(255)',
                'ALTER TABLE `%s` ADD COLUMN `device_brand` VARCHAR(255)',
                'ALTER TABLE `%s` ADD COLUMN `device_model` VARCHAR(255)',
            ];

            foreach ($alterations as $sql) {
                $wpdb->query(sprintf($sql, Model\UserAgent::table_name()));
            }

            Model\UserAgent::reparse_all();

            break;
        case 84:
            delete_option('podlove_tpl_cache_keys');

            break;
        case 85:
            // Retired: the interactive tracking cleanup was removed in migration 168.

            break;
        case 86:
            if (Modules\Base::is_active('social')) {
                $c = new \Podlove\Modules\Social\Model\Service();
                $c->title = 'Foursquare';
                $c->category = 'social';
                $c->type = 'foursquare';
                $c->description = 'Foursquare Account';
                $c->logo = 'foursquare-128.png';
                $c->url_scheme = 'https://foursquare.com/%account-placeholder%';
                $c->save();

                $services = [
                    [
                        'title' => 'ResearchGate',
                        'name' => 'researchgate',
                        'category' => 'social',
                        'description' => 'ResearchGate URL',
                        'logo' => 'researchgate-128.png',
                        'url_scheme' => '%account-placeholder%',
                    ],
                    [
                        'title' => 'ORCiD',
                        'name' => 'orcid',
                        'category' => 'social',
                        'description' => 'ORCiD',
                        'logo' => 'orcid-128.png',
                        'url_scheme' => 'https://orcid.org/%account-placeholder%',
                    ],
                    [
                        'title' => 'Scopus',
                        'name' => 'scous',
                        'category' => 'social',
                        'description' => 'Scopus Author ID',
                        'logo' => 'scopus-128.png',
                        'url_scheme' => 'https://www.scopus.com/authid/detail.url?authorId=%account-placeholder%',
                    ],
                ];

                foreach ($services as $service_key => $service) {
                    $c = new \Podlove\Modules\Social\Model\Service();
                    $c->title = $service['title'];
                    $c->category = $service['category'];
                    $c->type = $service['name'];
                    $c->description = $service['description'];
                    $c->logo = $service['logo'];
                    $c->url_scheme = $service['url_scheme'];
                    $c->save();
                }
            }

            break;
        case 87:
            if (Modules\Base::is_active('app_dot_net')) {
                $adn = Modules\AppDotNet\App_Dot_Net::instance();
                if ($adn->get_module_option('adn_auth_key')) {
                    $adn->update_module_option('adn_poster_image_fallback', 'on');
                }
            }

            break;
        case 88:
            $service = new \Podlove\Modules\Social\Model\Service();
            $service->title = 'Email';
            $service->category = 'social';
            $service->type = 'email';
            $service->description = 'Email';
            $service->logo = 'email-128.png';
            $service->url_scheme = 'mailto:%account-placeholder%';
            $service->save();

            break;
        case 89:
            $email_service = Modules\Social\Model\Service::find_one_by_type('email');

            foreach (Modules\Contributors\Model\Contributor::all() as $contributor) {
                if (!$contributor->publicemail) {
                    continue;
                }

                $contributor_service = new \Podlove\Modules\Social\Model\ContributorService();
                $contributor_service->contributor_id = $contributor->id;
                $contributor_service->service_id = $email_service->id;
                $contributor_service->value = $contributor->publicemail;
                $contributor_service->save();
            }

            break;
        case 90:
            Modules\Base::activate('subscribe_button');

            break;
        case 91:
            $c = new \Podlove\Modules\Social\Model\Service();
            $c->title = 'Miiverse';
            $c->category = 'social';
            $c->type = 'miiverse';
            $c->description = 'Miiverse Account';
            $c->logo = 'miiverse-128.png';
            $c->url_scheme = 'https://miiverse.nintendo.net/users/%account-placeholder%';
            $c->save();

            break;
        case 92:
            $c = new \Podlove\Modules\Social\Model\Service();
            $c->title = 'Prezi';
            $c->category = 'social';
            $c->type = 'prezi';
            $c->description = 'Prezis';
            $c->logo = 'prezi-128.png';
            $c->url_scheme = 'http://prezi.com/user/%account-placeholder%';
            $c->save();

            break;
        case 93:
            // podlove_init_user_agent_refresh();
            // do nothing instead, because see 94 below
            break;
        case 94:
            // this is a duplicate of migration 83 but it looks like that didn't work.
            Model\DownloadIntentClean::build();

            $alterations = [
                'ALTER TABLE `%s` ADD COLUMN `bot` TINYINT',
                'ALTER TABLE `%s` ADD COLUMN `client_name` VARCHAR(255)',
                'ALTER TABLE `%s` ADD COLUMN `client_version` VARCHAR(255)',
                'ALTER TABLE `%s` ADD COLUMN `client_type` VARCHAR(255)',
                'ALTER TABLE `%s` ADD COLUMN `os_name` VARCHAR(255)',
                'ALTER TABLE `%s` ADD COLUMN `os_version` VARCHAR(255)',
                'ALTER TABLE `%s` ADD COLUMN `device_brand` VARCHAR(255)',
                'ALTER TABLE `%s` ADD COLUMN `device_model` VARCHAR(255)',
            ];

            foreach ($alterations as $sql) {
                $wpdb->query(sprintf($sql, Model\UserAgent::table_name()));
            }

            // podlove_init_user_agent_refresh();

            // manually trigger intent cron after user agents are parsed
            // parameter to make sure WP does not skip it due to 10 minute rule
            wp_schedule_single_event(time() + 120, 'podlove_cleanup_download_intents', ['really' => true]);
            // manually trigger average cron after intents are calculated
            wp_schedule_single_event(time() + 240, 'recalculate_episode_download_average', ['really' => true]);

            break;
        case 95:
            // add missing flattr column
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `flattr` VARCHAR(255) AFTER `avatar`',
                Modules\Contributors\Model\Contributor::table_name()
            ));

            break;
        case 96:
            // Retired: the interactive tracking cleanup was removed in migration 168.

            break;
        case 97:
            // recalculate all downloads average data
            $wpdb->query(sprintf(
                'DELETE FROM `%s` WHERE `meta_key` LIKE "_podlove_eda%%"',
                $wpdb->postmeta
            ));

            break;
        case 98:
            delete_transient('podlove_dashboard_stats_contributors');

            break;
        case 99:
            // Activate network module for migrating users.
            // Core modules are automatically activated for _new_ setups and
            // whenever modules change. Since this can't be guaranteed for
            // existing setups, it must be triggered manually.
            Modules\Networks\Networks::instance()->was_activated();

            break;
        case 101:
            // add patreon
            if (Modules\Social\Model\Service::table_exists()) {
                Modules\Social\RepairSocial::fix_missing_services();
            }

            break;
        case 102:
            // update logos
            if (Modules\Social\Model\Service::table_exists()) {
                Modules\Social\Social::update_existing_services();
            }

            break;
        case 103:
            $assignment = get_option('podlove_template_assignment', []);

            if ($assignment['top'] && is_numeric($assignment['top'])) {
                $assignment['top'] = Model\Template::find_by_id($assignment['top'])->title;
            }

            if ($assignment['bottom'] && is_numeric($assignment['bottom'])) {
                $assignment['bottom'] = Model\Template::find_by_id($assignment['bottom'])->title;
            }

            update_option('podlove_template_assignment', $assignment);

            break;
        case 104:
            \Podlove\unschedule_events(Cache\TemplateCache::CRON_PURGE_HOOK);

            break;
        case 105:
            // activate flattr plugin
            Modules\Base::activate('flattr');

            // migrate flattr data
            $podcast = Model\Podcast::get();
            $settings = get_option('podlove_flattr', []);
            $settings['account'] = $podcast->flattr;
            $settings['contributor_shortcode_default'] = 'yes';
            update_option('podlove_flattr', $settings);

            break;
        case 106:
            // podlove_init_user_agent_refresh();
            break;
        case 107:
            // skipped
            break;
        case 108:
            // podlove_init_user_agent_refresh();
            break;
        case 109:
            \podlove_init_capabilities();

            break;
        case 110:
            if (Modules\Social\Model\Service::table_exists()) {
                Modules\Social\Social::update_existing_services();
                Modules\Social\Social::build_missing_services();
            }

            break;
        case 111:
            if (Modules\Social\Model\Service::table_exists()) {
                Modules\Social\Social::update_existing_services();
                Modules\Social\Social::build_missing_services();
            }

            break;
        case 112:
            // if any feed is protected, activate protection module
            $should_activate_protection_module = false;
            foreach (Model\Feed::all() as $feed) {
                if ($feed->protected) {
                    $should_activate_protection_module = true;
                }
            }

            if ($should_activate_protection_module) {
                Modules\Base::activate('protected_feed');
            }

            break;
        case 113:
            delete_option('podlove_jobs');
            Model\Job::build();

            break;
        case 114:
            $alterations = [
                'ALTER TABLE `%s` ADD COLUMN `wakeups` INT',
                'ALTER TABLE `%s` ADD COLUMN `sleeps` INT',
            ];

            foreach ($alterations as $sql) {
                $wpdb->query(sprintf($sql, Model\Job::table_name()));
            }

            break;
        case 115:
            Model\Job::delete_all();

            break;
        case 116:
            // "clean slate" analytics calculation

            // first, ensure no jobs with wrong parameters are already setup
            Model\Job::delete_all();

            // then queue all analytics jobs
            $jobs = [
                '\Podlove\Jobs\UserAgentRefreshJob' => [],
                '\Podlove\Jobs\DownloadIntentCleanupJob' => ['delete_all' => true],
                '\Podlove\Jobs\DownloadTimedAggregatorJob' => ['force' => true],
            ];

            foreach ($jobs as $job => $args) {
                CronJobRunner::create_job($job, $args);
            }

            break;
        case 117:
            $sql = 'DELETE FROM `'.Model\Job::table_name().'` WHERE `class` LIKE "%DownloadTotalsAggregatorJob"';
            $wpdb->query($sql);

            break;
        case 118:
            // unschedule podlove_calc_download_sums cron because the interval changed from twicedaily to hourly
            if (wp_next_scheduled('podlove_calc_download_sums')) {
                wp_unschedule_event(wp_next_scheduled('podlove_calc_download_sums'), 'podlove_calc_download_sums');
            }

            break;
        case 119:
            if (Modules\Social\Model\Service::table_exists()) {
                Modules\Social\Social::update_existing_services();
            }

            break;
        case 120:
            // "clean slate" analytics calculation

            // first, ensure no jobs with wrong parameters are already setup
            Model\Job::delete_all();

            // then queue all analytics jobs
            $jobs = [
                '\Podlove\Jobs\UserAgentRefreshJob' => [],
                '\Podlove\Jobs\DownloadIntentCleanupJob' => ['delete_all' => true],
                '\Podlove\Jobs\DownloadTimedAggregatorJob' => ['force' => true],
            ];

            foreach ($jobs as $job => $args) {
                CronJobRunner::create_job($job, $args);
            }

            break;
        case 121:
            set_transient('podlove_needs_to_flush_rewrite_rules', true);

            break;
        case 122:
            Cache\TemplateCache::get_instance()->delete_cache_for('podlove_downloads_last_month');

            break;
        case 123:
            Cache\TemplateCache::get_instance()->purge();
            Model\Image::flush_cache();

            break;
        case 124:
            if (Modules\Social\Model\Service::table_exists()) {
                Modules\Social\Social::update_existing_services();
                Modules\Social\Social::build_missing_services();
            }

            break;
        case 125:
            $sql = sprintf(
                'ALTER TABLE `%s` ADD COLUMN `name` VARCHAR(255)',
                Model\EpisodeAsset::table_name()
            );
            $wpdb->query($sql);

            break;
        case 126:
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` CHANGE COLUMN `name` `identifier` VARCHAR(255)',
                Model\EpisodeAsset::table_name()
            ));

            break;
        case 127:
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` CHANGE COLUMN `slug` `identifier` VARCHAR(255)',
                Modules\Contributors\Model\Contributor::table_name()
            ));

            break;
        case 132:
            $sql1 = sprintf(
                'ALTER TABLE `%s` ADD COLUMN `title` TEXT',
                Model\Episode::table_name()
            );
            $sql2 = sprintf(
                'ALTER TABLE `%s` ADD COLUMN `number` INT UNSIGNED',
                Model\Episode::table_name()
            );
            $sql3 = sprintf(
                'ALTER TABLE `%s` ADD COLUMN `type` VARCHAR(10)',
                Model\Episode::table_name()
            );
            $wpdb->query($sql1);
            $wpdb->query($sql2);
            $wpdb->query($sql3);

            break;
        case 133:
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` ADD COLUMN `mnemonic` VARCHAR(8)',
                Modules\Seasons\Model\Season::table_name()
            ));

            break;
        case 134:
            $file_type = ['name' => 'Podigee Transcript', 'type' => 'transcript', 'mime_type' => 'plain/text', 'extension' => 'txt'];

            if (!Model\FileType::find_one_by_name($file_type['name'])) {
                $f = new Model\FileType();
                foreach ($file_type as $key => $value) {
                    $f->{$key} = $value;
                }
                $f->save();
            }

            break;
        case 135:
            delete_option(Modules\TitleMigration\State::OPTION);
            Modules\Base::activate('title_migration');

            break;
        case 136:
            if (Modules\Social\Model\Service::table_exists()) {
                Modules\Social\Social::update_existing_services();
                Modules\Social\Social::build_missing_services();
            }

            break;
        case 137:
            $wpdb->query(sprintf(
                'ALTER TABLE `%s` DROP COLUMN `mnemonic`',
                Modules\Seasons\Model\Season::table_name()
            ));

            break;
        case 138:
            if (Modules\Social\Model\Service::table_exists()) {
                Modules\Social\Social::update_existing_services();
                Modules\Social\Social::build_missing_services();
            }

            break;
        case 139:
            Modules\PodloveWebPlayer\Podlove_Web_Player::instance()->update_module_option('use_cdn', false);

            break;
        case 140:
            if (Modules\Social\Model\Service::table_exists()) {
                Modules\Social\Social::update_existing_services();
                Modules\Social\Social::build_missing_services();
            }

            break;
        case 141:
            $table = Model\DownloadIntentClean::table_name();
            $index_exists = (bool) $wpdb->get_var(
                $wpdb->prepare(
                    "SHOW INDEX FROM `{$table}` WHERE Key_name = %s",
                    'accessed_at'
                )
            );

            if (!$index_exists) {
                $sql = 'CREATE INDEX accessed_at ON `%s` (accessed_at)';
                $wpdb->query(sprintf($sql, $table));
            }

            break;
        case 142:
            Modules\Affiliate\Affiliate::instance()->was_activated();

            break;
        case 143:
            if (Modules\Shownotes\Model\Entry::table_exists()) {
                $sql = sprintf(
                    'ALTER TABLE `%s` ADD COLUMN `affiliate_url` TEXT',
                    Modules\Shownotes\Model\Entry::table_name()
                );
                $wpdb->query($sql);
            }

            break;
        case 144:
            if (Modules\Shownotes\Model\Entry::table_exists()) {
                $sql = sprintf(
                    'ALTER TABLE `%s` ADD COLUMN `hidden` INT',
                    Modules\Shownotes\Model\Entry::table_name()
                );
                $wpdb->query($sql);
            }

            break;
        case 145:
            // add steady
            if (Modules\Social\Model\Service::table_exists()) {
                Modules\Social\RepairSocial::fix_missing_services();
            }

            break;
        case 146:
            // add untappd
            if (Modules\Social\Model\Service::table_exists()) {
                Modules\Social\RepairSocial::fix_missing_services();
            }

            break;
        case 150:
            if (Modules\Shownotes\Model\Entry::table_exists()) {
                $sql = sprintf(
                    'ALTER TABLE `%s` ADD COLUMN `image` TEXT',
                    Modules\Shownotes\Model\Entry::table_name()
                );
                \podlove_do_migration_query($sql);
            }

            break;
        case 151:
            set_transient('podlove_needs_to_flush_rewrite_rules', true);

            break;
        case 152:
            // Avoids `Row size too large.` errors.
            // see https://community.podlove.org/t/media-validation-doesnt-work-upon-new-episode-and-storing-data-in-draft-in-general/3211/16?u=ericteubert
            $wpdb->query(sprintf(
                'OPTIMIZE TABLE `%s`',
                Model\Episode::table_name()
            ));

            $sql1 = sprintf(
                'ALTER TABLE `%s` ADD COLUMN `soundbite_start` VARCHAR(255)',
                Model\Episode::table_name()
            );
            $sql2 = sprintf(
                'ALTER TABLE `%s` ADD COLUMN `soundbite_duration` VARCHAR(255)',
                Model\Episode::table_name()
            );

            \podlove_do_migration_query($sql1);
            \podlove_do_migration_query($sql2);

            break;
        case 153:
            // FIXME: inform user when a migration fails
            // see https://github.com/podlove/podlove-publisher/issues/1274

            // Avoids `Row size too large.` errors.
            // see https://community.podlove.org/t/media-validation-doesnt-work-upon-new-episode-and-storing-data-in-draft-in-general/3211/16?u=ericteubert
            $wpdb->query(sprintf(
                'OPTIMIZE TABLE `%s`',
                Model\Episode::table_name()
            ));

            $sql = sprintf(
                'ALTER TABLE `%s` ADD COLUMN `soundbite_title` VARCHAR(255)',
                Model\Episode::table_name()
            );

            \podlove_do_migration_query($sql);

            break;
        case 154:
            $wpdb->query(sprintf(
                'OPTIMIZE TABLE `%s`',
                Model\MediaFile::table_name()
            ));

            $sql = sprintf(
                'ALTER TABLE `%s` ADD COLUMN `active` TINYINT',
                Model\MediaFile::table_name()
            );

            if (\podlove_do_migration_query($sql)) {
                $sql = sprintf(
                    'UPDATE `%s` SET `active` = CASE
                    WHEN size IS NOT NULL THEN 1
                    ELSE 0
                END',
                    Model\MediaFile::table_name()
                );

                \podlove_do_migration_query($sql);
            }

            break;
        case 155:
            \podlove_init_capabilities();

            break;
        case 156:
            $podcast = Model\Podcast::get();
            $podcast->feed_transcripts = 'generated';
            $podcast->save();

            break;
        case 157:
            $podcast = Model\Podcast::get();

            // update deprecated "clean" value to "false"
            if ($podcast->explicit == 2) {
                $podcast->explicit = 0;
                $podcast->save();
            }

            break;
        case 159:
            if (Modules\Social\Model\Service::table_exists()) {
                Modules\Social\Social::update_existing_services();
                Modules\Social\Social::build_missing_services();
            }

            $podcast = Model\Podcast::get();

            if (!$podcast->guid) {
                $podcast->guid = \Ramsey\Uuid\Uuid::uuid4();
                $podcast->save();
            }

            break;
        case 160:
            // Generate GUIDs for all shows that don't have one
            $shows = \Podlove\Modules\Shows\Model\Show::all();
            foreach ($shows as $show) {
                \Podlove\Modules\Shows\Model\Show::generate_guid($show->id);
            }

            break;
        case 161:
            // Add slug_frozen column to episodes table
            $sql = sprintf(
                'ALTER TABLE `%s` ADD COLUMN `slug_frozen` TINYINT DEFAULT 0',
                Model\Episode::table_name()
            );
            \podlove_do_migration_query($sql);

            break;
        case 162:
            \Podlove\SlugFreeze::apply_slug_freeze_to_existing_episodes();

            break;
        case 163:
            // Activate PLUS module by default for existing installations.
            \Podlove\Modules\Base::activate('plus');

            break;
        case 164:
            $sql = sprintf(
                'ALTER TABLE `%s` ADD COLUMN `optimize_content_encoded_html` TINYINT(1) DEFAULT 0 AFTER `embed_content_encoded`',
                Model\Feed::table_name()
            );
            \podlove_do_migration_query($sql);

            break;
        case 165:
            $file_type = ['name' => 'WebVTT Captions', 'type' => 'transcript', 'mime_type' => 'text/vtt', 'extension' => 'vtt'];

            if (!Model\FileType::find_one_by_where("`type` = 'transcript' AND `mime_type` = 'text/vtt'")) {
                $f = new Model\FileType();
                foreach ($file_type as $key => $value) {
                    $f->{$key} = $value;
                }
                $f->save();
            }

            break;
        case 166:
            Model\Image::flush_cache();

            break;
        case 167:
            // The signed image-cache route needs fresh rewrite rules. The
            // migration runner schedules that flush and purges template caches.
            break;
        case 168:
            delete_option('podlove_migration_validation_cache');
            delete_option('_podlove_hide_teaser');
            delete_option('podlove_tracking_delete_head_requests');

            break;
        case 169:
            Cache\TemplateCache::get_instance()->purge();

            break;
        case 170:
            \podlove_add_capability_to_roles('podlove_use_auphonic', ['administrator', 'editor']);

            break;
        case 171:
            // Apple Podcasts IDs have ten digits by now and do not fit into a signed INT
            // (they were silently capped at 2147483647).
            $sql = sprintf(
                'ALTER TABLE `%s` MODIFY `itunes_feed_id` BIGINT',
                Model\Feed::table_name()
            );
            $wpdb->query($sql);

            break;
        case 172:
            // add services that were added to services.yml since the last sync (Codeberg, Nano)
            if (Modules\Social\Model\Service::table_exists()) {
                Modules\Social\Social::update_existing_services();
                Modules\Social\Social::build_missing_services();
            }

            break;
    }
}
