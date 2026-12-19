<?php

/**
 * @internal
 *
 * @coversNothing
 */
class DatabaseMigrationQueryTest extends WP_UnitTestCase
{
    private $table;
    private $suppress_errors;

    public function setUp(): void
    {
        parent::setUp();

        global $wpdb;

        $this->table = $wpdb->prefix.'podlove_migration_helper_test';
        $this->suppress_errors = $wpdb->suppress_errors(true);

        delete_option('podlove_db_migration_error');
        $wpdb->query('DROP TABLE IF EXISTS '.podlove_quote_migration_identifier($this->table));
    }

    public function tearDown(): void
    {
        global $wpdb;

        $wpdb->query('DROP TABLE IF EXISTS '.podlove_quote_migration_identifier($this->table));
        delete_option('podlove_db_migration_error');
        $wpdb->suppress_errors($this->suppress_errors);

        parent::tearDown();
    }

    public function testQueryWithNoAffectedRowsIsSuccessful()
    {
        global $wpdb;

        $wpdb->query('CREATE TABLE '.podlove_quote_migration_identifier($this->table).' (`id` BIGINT, `name` VARCHAR(255))');

        $result = podlove_do_migration_query(
            'UPDATE '.podlove_quote_migration_identifier($this->table)." SET `name` = 'test' WHERE `id` = -1"
        );

        $this->assertTrue($result);
        $this->assertFalse(get_option('podlove_db_migration_error'));
    }

    public function testDuplicateColumnIsIgnoredWhenColumnExists()
    {
        global $wpdb;

        $wpdb->query('CREATE TABLE '.podlove_quote_migration_identifier($this->table).' (`existing_column` TINYINT)');

        $result = podlove_do_migration_query(
            'ALTER TABLE '.podlove_quote_migration_identifier($this->table).' ADD COLUMN `existing_column` TINYINT'
        );

        $this->assertTrue($result);
        $this->assertFalse(get_option('podlove_db_migration_error'));
    }

    public function testDuplicateIndexIsIgnoredWhenIndexExists()
    {
        global $wpdb;

        $wpdb->query('CREATE TABLE '.podlove_quote_migration_identifier($this->table).' (`id` BIGINT)');
        $wpdb->query('CREATE INDEX `existing_index` ON '.podlove_quote_migration_identifier($this->table).' (`id`)');

        $result = podlove_do_migration_query(
            'CREATE INDEX `existing_index` ON '.podlove_quote_migration_identifier($this->table).' (`id`)'
        );

        $this->assertTrue($result);
        $this->assertFalse(get_option('podlove_db_migration_error'));
    }

    public function testRealMigrationErrorIsStoredWithCategory()
    {
        $result = podlove_do_migration_query(
            'ALTER TABLE '.podlove_quote_migration_identifier($this->table).' ADD COLUMN `missing` TINYINT'
        );

        $this->assertFalse($result);

        $error = get_option('podlove_db_migration_error');

        $this->assertSame('missing_table', $error['category']);
        $this->assertStringContainsString('ALTER TABLE', $error['query']);
    }

    public function testAddColumnConvertsLegacyRowFormatWhenRowIsTooLarge()
    {
        global $wpdb;

        $table = podlove_quote_migration_identifier($this->table);

        // The episode table as old installations have it: created as COMPACT back when servers did not
        // enforce the row size limit at CREATE time (strict mode off). Today adding a column fails.
        $wpdb->query('SET SESSION innodb_strict_mode = OFF');
        $wpdb->query(
            "CREATE TABLE {$table} (
                `id` INT NOT NULL AUTO_INCREMENT, `post_id` INT, `subtitle` TEXT, `summary` TEXT, `enable` INT,
                `slug` VARCHAR(255), `duration` VARCHAR(255), `cover_art` VARCHAR(255), `chapters` TEXT,
                `recording_date` DATETIME, `explicit` TINYINT, `license_name` TEXT, `license_url` TEXT, `title` TEXT,
                `number` INT UNSIGNED, `type` VARCHAR(10), `soundbite_start` VARCHAR(255),
                `soundbite_duration` VARCHAR(255), PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 ROW_FORMAT=COMPACT"
        );
        $wpdb->query('SET SESSION innodb_strict_mode = ON');

        $this->assertTrue(podlove_migration_table_has_legacy_row_format($this->table));

        $result = podlove_do_migration_query("ALTER TABLE {$table} ADD COLUMN `soundbite_title` VARCHAR(255)");

        $this->assertTrue($result);
        $this->assertFalse(get_option('podlove_db_migration_error'));
        $this->assertTrue(podlove_migration_column_exists($this->table, 'soundbite_title'));
        $this->assertFalse(podlove_migration_table_has_legacy_row_format($this->table));
    }

    public function testDynamicTableIsNotTreatedAsLegacyRowFormat()
    {
        global $wpdb;

        $table = podlove_quote_migration_identifier($this->table);
        $wpdb->query("CREATE TABLE {$table} (`id` BIGINT) ENGINE=InnoDB ROW_FORMAT=DYNAMIC");

        $this->assertFalse(podlove_migration_table_has_legacy_row_format($this->table));
    }
}
