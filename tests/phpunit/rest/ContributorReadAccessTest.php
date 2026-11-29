<?php

use Podlove\Model\Episode;
use Podlove\Modules\Contributors\Contributors;
use Podlove\Modules\Contributors\Model\Contributor;
use Podlove\Modules\Contributors\Model\DefaultContribution;
use Podlove\Modules\Contributors\Model\EpisodeContribution;

/**
 * @internal
 *
 * @coversNothing
 */
class ContributorReadAccessTest extends WP_UnitTestCase
{
    public function setUp(): void
    {
        parent::setUp();

        podlove_setup_database_tables();
        Contributor::build();
        Contributor::delete_all();
        EpisodeContribution::build();
        DefaultContribution::build();
        EpisodeContribution::delete_all();
        podlove_test_reset_podcast_episodes();
        Contributors::instance()->load();

        global $wp_rest_server;
        $wp_rest_server = null;
        rest_get_server();
        wp_set_current_user(0);
    }

    public function tearDown(): void
    {
        Contributor::delete_all();
        EpisodeContribution::delete_all();
        wp_set_current_user(0);

        global $wp_rest_server;
        $wp_rest_server = null;

        parent::tearDown();
    }

    public function testPrivateContributorLooksMissingWithoutEditPostsCapability(): void
    {
        $private = $this->createContributor(0, 'private-avatar@example.org');
        $missing = rest_do_request('/podlove/v1/contributors/0');
        $this->assertSame(404, $missing->get_status());

        $route = '/podlove/v1/contributors/'.$private->id;
        $unfiltered = rest_do_request($route);
        $this->assertSame(404, $unfiltered->get_status());
        $this->assertSame($missing->get_data(), $unfiltered->get_data());

        $request = new WP_REST_Request('GET', $route);
        $request->set_query_params(['filter' => 'all']);
        $subscriber_id = $this->factory->user->create(['role' => 'subscriber']);

        foreach ([0, $subscriber_id] as $user_id) {
            wp_set_current_user($user_id);
            $response = rest_do_request($request);

            $this->assertSame(404, $response->get_status());
            $this->assertSame($missing->get_data(), $response->get_data());
            $this->assertSame([], rest_do_request('/podlove/v1/contributors')->get_data());
        }
    }

    public function testUserWithEditPostsCapabilityCanReadPrivateContributor(): void
    {
        $private = $this->createContributor(0, 'private-avatar@example.org');
        wp_set_current_user($this->factory->user->create(['role' => 'editor']));

        $response = rest_do_request('/podlove/v1/contributors/'.$private->id);

        $this->assertSame(200, $response->get_status());
        $this->assertSame($private->realname, $response->get_data()['name']);
        $this->assertSame($private->avatar()->source_url(), $response->get_data()['avatar']);
    }

    public function testPublicContributorsExposeAvatarUrlsInBothRoutes(): void
    {
        $email = 'Public.Avatar+podcast@Example.org';
        $gravatar = $this->createContributor(1, ' '.$email.' ');
        $image_url = 'https://example.org/avatar.png';
        $image = $this->createContributor(1, $image_url);
        $no_avatar = $this->createContributor(1, '');

        $list = rest_do_request('/podlove/v1/contributors');
        $this->assertSame(200, $list->get_status());
        $listed = array_column($list->get_data(), null, 'id');

        $expected_avatars = [
            $gravatar->id => 'https://0.gravatar.com/avatar/'.hash('sha256', strtolower($email)).'?s=512&d=mp&r=g',
            $image->id => $image_url,
            $no_avatar->id => null,
        ];
        foreach ($expected_avatars as $id => $expected_avatar) {
            $single = rest_do_request('/podlove/v1/contributors/'.$id);

            $this->assertSame(200, $single->get_status());
            $this->assertSame($expected_avatar, $single->get_data()['avatar']);
            $this->assertSame($single->get_data(), $listed[$id]);
        }
    }

    public function testEpisodeContributionsHidePrivateContributorsFromPublicClients(): void
    {
        $episode = $this->createEpisode('publish');
        $public = $this->createContributor(1, '');
        $private = $this->createContributor(0, '');
        $this->contribute($episode, $public);
        $this->contribute($episode, $private);

        $route = '/podlove/v1/contributors/episode/'.$episode->id;

        $response = rest_do_request($route);
        $this->assertSame(200, $response->get_status());
        $this->assertSame([(int) $public->id], $this->contributorIds($response));

        wp_set_current_user($this->factory->user->create(['role' => 'editor']));
        $response = rest_do_request($route);
        $this->assertSame(200, $response->get_status());
        $this->assertEqualsCanonicalizing([(int) $public->id, (int) $private->id], $this->contributorIds($response));
    }

    public function testEpisodeContributionsAreNotReadableForUnreadableEpisodes(): void
    {
        $contributor = $this->createContributor(1, '');
        $missing = rest_do_request('/podlove/v1/contributors/episode/999999');
        $this->assertSame(404, $missing->get_status());

        foreach (['draft', 'private'] as $status) {
            $episode = $this->createEpisode($status);
            $this->contribute($episode, $contributor);

            wp_set_current_user(0);
            $response = rest_do_request('/podlove/v1/contributors/episode/'.$episode->id);
            $this->assertSame(404, $response->get_status(), $status);

            wp_set_current_user($this->factory->user->create(['role' => 'editor']));
            $response = rest_do_request('/podlove/v1/contributors/episode/'.$episode->id);
            $this->assertSame(200, $response->get_status(), $status);
        }

        $protected = $this->createEpisode('publish', 'secret');
        $this->contribute($protected, $contributor);
        wp_set_current_user(0);
        $response = rest_do_request('/podlove/v1/contributors/episode/'.$protected->id);
        $this->assertSame(404, $response->get_status());
    }

    private function contributorIds(WP_REST_Response $response): array
    {
        return array_map('intval', array_column($response->get_data(), 'id'));
    }

    private function createEpisode(string $status, string $password = ''): Episode
    {
        $post_id = wp_insert_post([
            'post_title' => 'Contributor Episode',
            'post_type' => 'podcast',
            'post_status' => $status,
            'post_password' => $password,
        ]);

        return Episode::find_or_create_by_post_id($post_id);
    }

    private function contribute(Episode $episode, Contributor $contributor): void
    {
        $contribution = new EpisodeContribution();
        $contribution->episode_id = $episode->id;
        $contribution->contributor_id = $contributor->id;
        $contribution->save();
    }

    private function createContributor(int $visibility, string $avatar): Contributor
    {
        $contributor = new Contributor();
        $contributor->visibility = $visibility;
        $contributor->realname = 'Test Contributor';
        $contributor->avatar = $avatar;
        $contributor->save();

        return $contributor;
    }
}
