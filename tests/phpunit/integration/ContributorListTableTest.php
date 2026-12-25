<?php

use Podlove\Modules\Contributors\Contributor_List_Table;
use Podlove\Modules\Contributors\Model\Contributor;

/**
 * @internal
 *
 * @coversNothing
 */
class ContributorListTableTest extends WP_UnitTestCase
{
    private $originalPost;
    private $originalGet;

    public function setUp(): void
    {
        parent::setUp();
        $this->originalPost = $_POST;
        $this->originalGet = $_GET;
        $_GET = $_POST = [];
        Contributor::build();
        wp_set_current_user(self::factory()->user->create(['role' => 'administrator']));
        set_current_screen('podlove_contributor_settings');
        $_POST['_podlove_search_nonce'] = wp_create_nonce('podlove_search_contributors');
    }

    public function tearDown(): void
    {
        $_POST = $this->originalPost;
        $_GET = $this->originalGet;
        set_current_screen('front');
        wp_set_current_user(0);
        parent::tearDown();
    }

    public function testSearchTreatsPunctuationAndWildcardsLiterally(): void
    {
        $name = "O'Brien 50%_A\\B";
        $this->insert(['realname' => $name]);
        $this->insert(['realname' => 'Other 50xxA']);
        foreach (["O'Brien", '50%', '_A', 'A\B'] as $term) {
            $_POST['s'] = wp_slash($term);
            $this->assertSame([$name], $this->names(), $term);
        }
    }

    public function testSearchUsesOnlySelectedContributorColumns(): void
    {
        $this->insert(['realname' => 'One', 'nickname' => 'Match']);
        $this->insert(['realname' => 'Match']);
        $_POST['s'] = 'Match';
        add_filter('podlove_contributor_list_table_search_db_columns', static fn () => ['nickname', 'unknown']);
        $this->assertSame(['One'], $this->names());
        add_filter('podlove_contributor_list_table_search_db_columns', '__return_empty_array', 20);
        $this->assertSame([], $this->names());
    }

    public function testSearchFormIncludesDedicatedNonce(): void
    {
        ob_start();
        (new Contributor_List_Table())->search_form();
        $html = ob_get_clean();
        $this->assertStringContainsString('name="_podlove_search_nonce"', $html);
        $this->assertStringContainsString('value="'.$_POST['_podlove_search_nonce'].'"', $html);
    }

    public function testMissingOrInvalidNonceLeavesListUnfiltered(): void
    {
        $this->insert(['realname' => 'One']);
        $_POST['s'] = 'Other';
        unset($_POST['_podlove_search_nonce']);
        $this->assertSame(['One'], $this->names());
        $_POST['_podlove_search_nonce'] = wp_create_nonce('update_podcast_generic_settings');
        $this->assertSame(['One'], $this->names());
        $_POST['_podlove_search_nonce'] = ['invalid'];
        $this->assertSame(['One'], $this->names());
    }

    private function insert(array $values): void
    {
        global $wpdb;
        $this->assertSame(1, $wpdb->insert(Contributor::table_name(), $values));
    }

    private function names(): array
    {
        $table = new Contributor_List_Table();
        ob_start();

        try {
            $table->prepare_items();
        } finally {
            ob_end_clean();
        }

        return array_map(static fn ($item) => $item->realname, $table->items);
    }
}
