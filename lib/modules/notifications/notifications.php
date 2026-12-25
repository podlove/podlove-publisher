<?php

namespace Podlove\Modules\Notifications;

use Podlove\Jobs\CronJobRunner;
use Podlove\Log;
use Podlove\Model\Episode;
use Podlove\Modules\Contributors\Model\Contributor;
use Podlove\Modules\Contributors\Model\EpisodeContribution;

class Notifications extends \Podlove\Modules\Base
{
    protected $module_group = 'system';

    public function get_module_name()
    {
        return __('E-Mail Notifications', 'podlove-podcasting-plugin-for-wordpress');
    }

    public function get_module_description()
    {
        return __('Notify contributors via E-Mail when episodes get published.', 'podlove-podcasting-plugin-for-wordpress');
    }

    public function load()
    {
        add_action('publish_podcast', [$this, 'maybe_send_notifications'], 10, 2);
        add_action('podlove_module_was_activated_notifications', [$this, 'mark_existing_episodes_as_sent']);

        add_filter('podlove_contributor_settings_tabs', function ($tabs) {
            $tabs->addTab(new \Podlove\Modules\Notifications\SettingsTab(__('E-Mail Notifications', 'podlove-podcasting-plugin-for-wordpress')));

            return $tabs;
        });

        add_action('podlove_notifications_start_mailer', [$this, 'start_mailer']);

        add_action('admin_init', [$this, 'send_test_notifications']);
    }

    public function send_test_notifications()
    {
        $test = $_POST['podlove_notifications_test'] ?? null;
        $nonce = $_POST['_wpnonce'] ?? '';
        if (!is_array($test) || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || !current_user_can('podlove_manage_contributors')
            || ($_POST['option_page'] ?? '') !== SettingsTab::debug_hook()
            || !is_string($nonce) || !wp_verify_nonce($nonce, SettingsTab::debug_hook().'-options')) {
            return;
        }

        $id = $test['episode'] ?? null;
        $receiver = $test['receiver'] ?? null;
        if (!is_string($id) || !ctype_digit($id) || !is_string($receiver) || !is_email(trim($receiver))) {
            return;
        }

        $receiver = trim($receiver);
        $episode = Episode::find_by_id((int) $id);
        if (!$episode || !$episode->post_id || !current_user_can('read_post', $episode->post_id)) {
            return;
        }

        $contributors = $this->get_contributors_to_be_notified($episode);

        // stop if there is no one to be notified
        if (!count($contributors)) {
            return;
        }

        $contributor_ids = array_map(function ($c) {
            return $c->id;
        }, $contributors);

        $args = [
            'contributors' => $contributor_ids,
            'episode' => $episode->id,
            'debug' => true,
            'debug_receiver' => $receiver,
        ];

        CronJobRunner::create_job('\Podlove\Modules\Notifications\MailerJob', $args);
    }

    public function maybe_send_notifications($post_id, $post)
    {
        if ($this->notifications_sent($post_id)) {
            Log::get()->addDebug("Did not send emails for post {$post_id} (".get_the_title($post_id).') because they were already sent.', [
                'module' => 'E-Mail Notifications',
            ]);

            return;
        }

        $this->mark_notifications_sent($post_id);

        $episode = Episode::find_one_by_property('post_id', (int) $post_id);

        if (!$episode) {
            return;
        }

        $contributors = $this->get_contributors_to_be_notified($episode);

        // stop if there is no one to be notified
        if (!count($contributors)) {
            Log::get()->addDebug("Did not send emails for post {$post_id} (".get_the_title($post_id).') because no contributors exist or match the criteria.', [
                'module' => 'E-Mail Notifications',
            ]);

            return;
        }

        $contributor_ids = array_map(function ($c) {
            return $c->id;
        }, $contributors);

        $delay = (int) \Podlove\get_setting('notifications', 'delay');
        $delay = $delay * MINUTE_IN_SECONDS;

        $job_args = [
            'contributors' => $contributor_ids,
            'episode' => $episode->id,
        ];

        wp_schedule_single_event(time() + $delay, 'podlove_notifications_start_mailer', [$job_args]);
    }

    public function start_mailer($args)
    {
        Log::get()->addDebug('Start Mailer Job', [
            'module' => 'E-Mail Notifications',
        ]);
        CronJobRunner::create_job('\Podlove\Modules\Notifications\MailerJob', $args);
    }

    /**
     * Add "sent" token to all existing published episodes.
     */
    public function mark_existing_episodes_as_sent()
    {
        $args = [
            'post_type' => 'podcast',
            'post_status' => ['publish', 'private'],
            'posts_per_page' => -1,
            'fields' => 'ids',
        ];

        $post_ids = get_posts($args);

        foreach ($post_ids as $post_id) {
            $this->mark_notifications_sent($post_id);
        }
    }

    /**
     * Were notifications for this episode sent already?
     *
     * @param int $post_id
     *
     * @return bool true if notifications were sent, otherwise false
     */
    public function notifications_sent($post_id)
    {
        return (bool) get_post_meta($post_id, '_podlove_notifications_sent', true);
    }

    /**
     * Remember that notifications have been sent.
     *
     * @param int $post_id
     */
    public function mark_notifications_sent($post_id)
    {
        update_post_meta($post_id, '_podlove_notifications_sent', true);
    }

    private function get_contributors_to_be_notified(Episode $episode)
    {
        $role_filter = (int) \Podlove\get_setting('notifications', 'role');
        $group_filter = (int) \Podlove\get_setting('notifications', 'group');
        $always_send_to = (array) \Podlove\get_setting('notifications', 'always_send_to');
        $always_send_to = array_filter($always_send_to);

        $contributions = EpisodeContribution::find_all_by_episode_id($episode->id);

        // filter by role
        if ($role_filter) {
            $contributions = array_filter($contributions, function ($c) use ($role_filter) {
                return $c->role_id == $role_filter;
            });
        }

        // filter by group
        if ($group_filter) {
            $contributions = array_filter($contributions, function ($c) use ($group_filter) {
                return $c->group_id == $group_filter;
            });
        }

        // map contributions to contributor ids
        $contributor_ids = array_map(function ($c) {
            return $c->contributor_id;
        }, $contributions);

        // add permanent contributor ids
        foreach ($always_send_to as $always_contributor_id) {
            if (!in_array($always_contributor_id, $contributor_ids)) {
                $contributor_ids[] = $always_contributor_id;
            }
        }

        // map contributor ids to contributors
        return array_map(function ($id) {
            return Contributor::find_by_id($id);
        }, $contributor_ids);
    }
}
