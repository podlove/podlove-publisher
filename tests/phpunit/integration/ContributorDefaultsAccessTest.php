<?php

use Podlove\Modules\Contributors\Contributors;
use Podlove\Modules\Contributors\Model\Contributor;
use Podlove\Modules\Contributors\Model\ContributorGroup;
use Podlove\Modules\Contributors\Model\ContributorRole;
use Podlove\Modules\Contributors\Model\DefaultContribution;
use Podlove\Modules\Contributors\Model\EpisodeContribution;
use Podlove\Modules\Contributors\Model\ShowContribution;
use Podlove\Modules\Contributors\Settings\ContributorDefaults;

/**
 * @internal
 *
 * @coversNothing
 */
class ContributorDefaultsAccessTest extends WP_UnitTestCase
{
    public function testTeamRequiresPermissionAndSanitizesRows(): void
    {
        podlove_setup_database_tables();
        Contributor::build();
        ContributorGroup::build();
        ContributorRole::build();
        ShowContribution::build();
        EpisodeContribution::build();
        $person = new Contributor();
        $person->realname = 'Team member';
        $person->save();
        $id = (int) $person->id;
        $tab = new \Podlove\Modules\Contributors\Settings\PodcastContributorsSettingsTab('team', 'Team');
        $before = get_option('podlove_podcast');
        $user = wp_set_current_user(self::factory()->user->create(['role' => 'subscriber']));
        $_REQUEST['podlove_tab'] = 'team';
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = [
            '_podlove_nonce' => wp_create_nonce('update_podcast_contributors_team'),
            'podlove_podcast' => ['contributor' => [
                ['undefined' => []],
                [$id => ['id' => (string) $id, 'comment' => '<b>Hello</b>', 'extra' => 'discard']],
            ]],
        ];
        $tab->process_form();
        $this->assertSame($before, get_option('podlove_podcast'));
        add_filter('wp_redirect', '__return_false');
        $user->add_cap('administrator');
        $user->add_cap('podlove_manage_contributors');
        $tab->process_form();
        $this->assertSame([[$id => ['id' => $id, 'comment' => 'Hello']]], get_option('podlove_podcast')['contributor']);
    }

    public function testFeedOptionLabelsArePlainText(): void
    {
        ContributorGroup::build();
        ContributorRole::build();
        foreach ([new ContributorGroup(), new ContributorRole()] as $entity) {
            $entity->title = '<em>Team</em>';
            $entity->save();
        }
        $_REQUEST['feed'] = '123';
        $wrapper = new class {
            public $html;

            public function subheader($title) {}

            public function callback($name, $args)
            {
                ob_start();
                $args['callback']();
                $this->html = ob_get_clean();
            }
        };
        Contributors::instance()->feed_settings($wrapper);
        $this->assertSame(2, substr_count($wrapper->html, '&lt;em&gt;Team&lt;/em&gt;'));
        $this->assertStringNotContainsString('<em>Team</em>', $wrapper->html);
    }

    public function testFeedFiltersRequireFeedManagementAndStoreIntegerIds(): void
    {
        $post = $_POST;
        $option = 'podlove_feed_123_contributor_filter';
        $user = wp_set_current_user($this->factory->user->create(['role' => 'subscriber']));

        try {
            $_POST = ['podlove_feed' => ['contributor_filter' => ['group' => '42', 'role' => '']]];
            Contributors::instance()->feed_process(123, 'save');
            $this->assertFalse(get_option($option));

            $user->add_cap('manage_options');
            Contributors::instance()->feed_process(123, 'save');
            $this->assertSame(['group' => 42, 'role' => 0], get_option($option));
        } finally {
            delete_option($option);
            $_POST = $post;
            wp_set_current_user(0);
        }
    }

    public function testOnlyAuthorizedCompletePostCanReplaceDefaults(): void
    {
        podlove_setup_database_tables();
        Contributor::build();
        ContributorGroup::build();
        ContributorRole::build();
        DefaultContribution::build();
        EpisodeContribution::build();
        ShowContribution::build();
        DefaultContribution::delete_all();

        $original = new Contributor();
        $original->realname = 'Original';
        $original->save();
        $replacement = new Contributor();
        $replacement->realname = 'Replacement';
        $replacement->save();
        $default = new DefaultContribution();
        $default->contributor_id = $original->id;
        $default->save();

        $handler = new ContributorDefaults();
        $user = wp_set_current_user($this->factory->user->create(['role' => 'subscriber']));
        $post = $_POST;
        $request = $_REQUEST;
        $server = $_SERVER;

        try {
            $_SERVER['REQUEST_METHOD'] = 'POST';
            $row = [$replacement->id => ['id' => (string) $replacement->id]];
            $_POST = [
                'action' => 'save',
                '_podlove_nonce' => wp_create_nonce('update_podlove_contributor_defaults'),
                'podlove_contributor_defaults' => ['contributor' => [$row]],
            ];
            $_REQUEST = $_POST;
            $handler->process_form();
            $this->assertNotEmpty(DefaultContribution::find_by_id($default->id));

            $user->add_cap('podlove_manage_contributors');
            unset($_POST['_podlove_nonce']);
            $handler->process_form();
            $this->assertNotEmpty(DefaultContribution::find_by_id($default->id));

            $_POST = $_REQUEST;
            $_SERVER['REQUEST_METHOD'] = 'GET';
            $handler->process_form();
            $this->assertNotEmpty(DefaultContribution::find_by_id($default->id));

            $_SERVER['REQUEST_METHOD'] = 'POST';
            foreach ([['group' => 'unknown-group'], ['role' => 'unknown-role'], ['id' => '0']] as $invalid) {
                $_POST['podlove_contributor_defaults']['contributor'] = [
                    $row,
                    [$replacement->id => $invalid + ['id' => (string) $replacement->id]],
                ];
                $handler->process_form();
                $this->assertNotEmpty(DefaultContribution::find_by_id($default->id));
            }

            $_POST = $_REQUEST;
            $_POST['podlove_contributor_defaults']['contributor'][] = ['undefined' => ['id' => 'undefined']];
            $handler->process_form();
            $defaults = DefaultContribution::all();
            $this->assertCount(1, $defaults);
            $this->assertEquals($replacement->id, reset($defaults)->contributor_id);
        } finally {
            $_SERVER = $server;
            $_POST = $post;
            $_REQUEST = $request;
            wp_set_current_user(0);
            DefaultContribution::delete_all();
            $original->delete();
            $replacement->delete();
        }
    }
}
