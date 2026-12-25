<?php

use Podlove\Model\Episode;
use Podlove\Model\Job;
use Podlove\Modules\Contributors\Model\Contributor;
use Podlove\Modules\Contributors\Model\EpisodeContribution;
use Podlove\Modules\Notifications\MailerJob;
use Podlove\Modules\Notifications\Notifications;
use Podlove\Modules\Notifications\SettingsTab;

/**
 * @internal
 *
 * @coversNothing
 */
class NotificationTestAccessTest extends WP_UnitTestCase
{
    public function testOnlyAuthorizedFormQueuesTestMail(): void
    {
        podlove_setup_database_tables();
        Contributor::build();
        EpisodeContribution::build();
        $post = self::factory()->post->create(['post_status' => 'draft', 'post_author' => 1]);
        $episode = Episode::find_or_create_by_post_id($post);
        $person = new Contributor();
        $person->realname = 'Recipient';
        $person->save();
        $credit = new EpisodeContribution();
        $credit->contributor_id = $person->id;
        $credit->episode_id = $episode->id;
        $credit->save();
        $module = Notifications::instance();
        $user = wp_set_current_user(self::factory()->user->create(['role' => 'subscriber']));
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            'option_page' => SettingsTab::debug_hook(),
            '_wpnonce' => wp_create_nonce(SettingsTab::debug_hook().'-options'),
            'podlove_notifications_test' => ['episode' => (string) $episode->id, 'receiver' => 'test@example.org'],
        ];
        $_REQUEST = $_POST;
        $module->send_test_notifications();
        $this->assertEmpty(Job::find_one_recent_job(MailerJob::class));
        $user->add_cap('podlove_manage_contributors');
        $module->send_test_notifications();
        $this->assertEmpty(Job::find_one_recent_job(MailerJob::class));
        $user->add_cap('edit_others_posts');
        $user->add_cap('edit_posts');
        $_POST['_wpnonce'] = '';
        $module->send_test_notifications();
        $this->assertEmpty(Job::find_one_recent_job(MailerJob::class));
        $_POST = $_REQUEST;
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $module->send_test_notifications();
        $this->assertEmpty(Job::find_one_recent_job(MailerJob::class));
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $module->send_test_notifications();
        $this->assertNotEmpty(Job::find_one_recent_job(MailerJob::class));
    }
}
