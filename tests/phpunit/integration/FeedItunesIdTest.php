<?php

use Podlove\Model\Feed;

/**
 * @internal
 *
 * @coversNothing
 */
class FeedItunesIdTest extends WP_UnitTestCase
{
    public function tearDown(): void
    {
        Feed::delete_all();

        parent::tearDown();
    }

    public function testTenDigitAppleIdIsStoredCompletely()
    {
        // The shared test database may predate this change; bring the table up to date like an update does.
        \Podlove\run_migrations_for_version(171);

        $feed = new Feed();
        $feed->slug = 'apple-id-test';
        $feed->itunes_feed_id = '6840950108';
        $feed->save();

        $stored = Feed::find_by_id($feed->id);

        $this->assertSame('6840950108', (string) $stored->itunes_feed_id);
    }

    public function testMigrationWidensAnExistingIntColumn()
    {
        global $wpdb;

        $table = Feed::table_name();
        $wpdb->query(sprintf('ALTER TABLE `%s` MODIFY `itunes_feed_id` INT', $table));

        \Podlove\run_migrations_for_version(171);

        $column = $wpdb->get_row(sprintf("SHOW COLUMNS FROM `%s` LIKE 'itunes_feed_id'", $table));
        $this->assertStringStartsWith('bigint', strtolower($column->Type));
    }
}
