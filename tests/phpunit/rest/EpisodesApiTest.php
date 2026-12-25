<?php

use Podlove\Model\Episode;

/**
 * @internal
 *
 * @coversNothing
 */
class EpisodesApiTest extends WP_UnitTestCase
{
    private $server;
    private $admin_user_id;

    public function setUp(): void
    {
        parent::setUp();

        $this->server = rest_get_server();

        podlove_setup_database_tables();
        \Podlove\Modules\Base::deactivate('seasons');
        podlove_test_reset_podcast_episodes();

        $this->admin_user_id = $this->factory->user->create(['role' => 'administrator']);
        wp_set_current_user($this->admin_user_id);
    }

    public function tearDown(): void
    {
        podlove_test_reset_podcast_episodes();
        parent::tearDown();
    }

    public function testCreateEpisode()
    {
        $create_request = new WP_REST_Request('POST', '/podlove/v2/episodes');
        $create_response = $this->server->dispatch($create_request);

        $this->assertEquals(201, $create_response->get_status());
        $create_data = $create_response->get_data();
        $this->assertArrayHasKey('id', $create_data);

        $episode_id = (int) $create_data['id'];
        $episode = Episode::find_by_id($episode_id);
        $this->assertNotNull($episode);
    }

    public function testUpdateEpisode()
    {
        $episode = $this->create_episode();

        $update_request = new WP_REST_Request('PUT', '/podlove/v2/episodes/'.$episode->id);
        $update_request->set_param('title', 'Updated Episode Title');
        $update_request->set_param('subtitle', 'Updated Episode Subtitle');
        $update_request->set_param('summary', 'Updated Episode Summary');
        $update_request->set_param('number', 42);
        $update_request->set_param('explicit', true);
        $update_request->set_param('soundbite_title', 'Intro');
        $update_request->set_param('soundbite_start', '00:00:10');
        $update_request->set_param('soundbite_duration', '00:00:30');

        $update_response = $this->server->dispatch($update_request);
        $this->assertEquals(200, $update_response->get_status());

        $episode = Episode::find_by_id($episode->id);
        $this->assertEquals('Updated Episode Title', $episode->title);
        $this->assertEquals('Updated Episode Subtitle', $episode->subtitle);
        $this->assertEquals('Updated Episode Summary', $episode->summary);
        $this->assertEquals(42, $episode->number);
        $this->assertEquals(1, $episode->explicit);
        $this->assertEquals('Intro', $episode->soundbite_title);
        $this->assertEquals('00:00:10', $episode->soundbite_start);
        $this->assertEquals('00:00:30', $episode->soundbite_duration);

        $post = get_post($episode->post_id);
        $this->assertEquals('Updated Episode Title', $post->post_title);
    }

    public function testDeleteEpisode()
    {
        $episode = $this->create_episode();

        $delete_request = new WP_REST_Request('DELETE', '/podlove/v2/episodes/'.$episode->id);
        $delete_response = $this->server->dispatch($delete_request);
        $this->assertEquals(200, $delete_response->get_status());

        $post = get_post($episode->post_id);
        $this->assertEquals('trash', $post->post_status);
    }

    public function testCreateEpisodeRequiresPermissions()
    {
        wp_set_current_user(0);

        $request = new WP_REST_Request('POST', '/podlove/v2/episodes');
        $response = $this->server->dispatch($request);

        $this->assertEquals(401, $response->get_status());
    }

    public function testUpdateEpisodeRequiresPermissions()
    {
        $episode = $this->create_episode();
        wp_set_current_user(0);

        $request = new WP_REST_Request('PUT', '/podlove/v2/episodes/'.$episode->id);
        $request->set_param('title', 'Unauthorized Update');
        $response = $this->server->dispatch($request);

        $this->assertEquals(401, $response->get_status());
    }

    public function testDeleteEpisodeRequiresPermissions()
    {
        $episode = $this->create_episode();
        wp_set_current_user(0);

        $request = new WP_REST_Request('DELETE', '/podlove/v2/episodes/'.$episode->id);
        $response = $this->server->dispatch($request);

        $this->assertEquals(401, $response->get_status());
    }

    public function testUpdateEpisodeNotFound()
    {
        $request = new WP_REST_Request('PUT', '/podlove/v2/episodes/999999');
        $request->set_param('title', 'Missing Episode');
        $response = $this->server->dispatch($request);

        $this->assertEquals(404, $response->get_status());
    }

    public function testDeleteEpisodeNotFound()
    {
        $request = new WP_REST_Request('DELETE', '/podlove/v2/episodes/999999');
        $response = $this->server->dispatch($request);

        $this->assertEquals(404, $response->get_status());
    }

    public function testUpdateEpisodeRejectsInvalidDuration()
    {
        $episode = $this->create_episode();

        $request = new WP_REST_Request('PUT', '/podlove/v2/episodes/'.$episode->id);
        $request->set_param('duration', 'invalid');
        $response = $this->server->dispatch($request);

        $this->assertEquals(400, $response->get_status());
    }

    public function testEpisodeReturnsEmptyAuphonicChapterTimingMapsByDefault()
    {
        $episode = $this->create_episode();

        $request = new WP_REST_Request('GET', '/podlove/v2/episodes/'.$episode->id);
        $response = $this->server->dispatch($request);

        $this->assertEquals(200, $response->get_status());
        $this->assertEquals(new stdClass(), $response->get_data()['auphonic_chapter_timing_maps']);
    }

    public function testUpdateEpisodePersistsAuphonicChapterTimingMaps()
    {
        $episode = $this->create_episode();
        $timing_maps = [
            'production-uuid' => [
                'source_starts_ms' => [0, 5000, 10000],
                'output_starts_ms' => [0, 4000, 8000],
            ],
        ];

        $update_request = new WP_REST_Request('PUT', '/podlove/v2/episodes/'.$episode->id);
        $update_request->set_param('auphonic_chapter_timing_maps', $timing_maps);
        $update_response = $this->server->dispatch($update_request);

        $this->assertEquals(200, $update_response->get_status());
        $this->assertEquals($timing_maps, get_post_meta($episode->post_id, 'auphonic_chapter_timing_maps', true));

        $get_request = new WP_REST_Request('GET', '/podlove/v2/episodes/'.$episode->id);
        $get_response = $this->server->dispatch($get_request);

        $this->assertEquals($timing_maps, $get_response->get_data()['auphonic_chapter_timing_maps']);
    }

    public function testUpdateEpisodeReportsFailedSave()
    {
        global $wpdb;

        $episode = $this->create_episode();
        $table = Episode::table_name();
        $suppress = $wpdb->suppress_errors(true);
        $log = new \PodlovePublisher_Vendor\Monolog\Handler\TestHandler();
        \Podlove\Log::get()->pushHandler($log);

        // Simulate a migration that did not run: the model writes a column the table lacks.
        $wpdb->query("ALTER TABLE `{$table}` DROP COLUMN `slug_frozen`");

        try {
            $request = new WP_REST_Request('PUT', '/podlove/v2/episodes/'.$episode->id);
            $request->set_param('subtitle', 'Not saved');
            $response = $this->server->dispatch($request);

            $this->assertEquals(500, $response->get_status());
            $this->assertEquals('podlove_not_saved', $response->as_error()->get_error_code());

            // The database error is logged, not sent to the client.
            $errors = array_values(array_filter($log->getRecords(), function ($record) {
                return strpos($record['message'], 'Could not save') === 0;
            }));
            $this->assertCount(1, $errors);
            $this->assertStringContainsString('slug_frozen', $errors[0]['context']['error']);
            $this->assertStringNotContainsString('slug_frozen', $response->as_error()->get_error_message());
        } finally {
            \Podlove\Log::get()->popHandler();
            $wpdb->query("ALTER TABLE `{$table}` ADD COLUMN `slug_frozen` TINYINT DEFAULT 0");
            $wpdb->suppress_errors($suppress);
        }
    }

    private function create_episode(): Episode
    {
        $post_id = wp_insert_post([
            'post_title' => 'API Test Episode',
            'post_type' => 'podcast',
            'post_status' => 'draft',
        ]);

        return Episode::find_or_create_by_post_id($post_id);
    }
}
