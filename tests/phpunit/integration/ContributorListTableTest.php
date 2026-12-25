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

    public function testContributorNamesAreEscapedInLinksAndText(): void
    {
        $person = new Contributor();
        $person->id = 42;
        $person->publicname = '<b>100%</b>';
        $person->realname = '<i>Real</i>';
        $person->nickname = '<u>Nick</u>';
        $html = (new Contributor_List_Table())->column_realname($person);
        $this->assertStringContainsString('>&lt;b&gt;100%&lt;/b&gt;</a>', $html);
        $this->assertStringContainsString('&lt;i&gt;Real&lt;/i&gt;', $html);
        $this->assertStringContainsString('(&lt;u&gt;Nick&lt;/u&gt;)', $html);
        $this->assertStringContainsString('class="contributor_id" value="42"', $html);
    }

    public function testColumnValuesAreEscapedWithoutRemovingListMarkup(): void
    {
        $table = new Contributor_List_Table();
        $person = new Contributor();
        foreach (['identifier', 'gender', 'organisation', 'department', 'jobtitle', 'privateemail', 'contributioncount'] as $field) {
            $person->{$field} = '<b>Text</b>';
        }
        $escaped = '&lt;b&gt;Text&lt;/b&gt;';
        $this->assertSame($escaped, $table->column_identifier($person));
        $this->assertSame($escaped, $table->column_gender($person));
        $this->assertSame($escaped, $table->column_privateemail($person));
        $this->assertStringContainsString('>'.$escaped.'</a>', $table->column_episodes($person));
        $this->assertSame(
            '<strong>'.$escaped.'</strong><br />'.$escaped.'<br /><em>'.$escaped.'</em><br />',
            $table->column_affiliation($person)
        );
        $person->privateemail = 'team+podcast@example.org';
        $this->assertSame(
            '<a href="mailto:team+podcast@example.org">team+podcast@example.org</a>',
            $table->column_privateemail($person)
        );
    }

    public function testSortingMapsListKeysAndWordPressSortValuesToKnownColumns(): void
    {
        $this->insert(['realname' => 'One', 'organisation' => 'Zulu', 'contributioncount' => 1]);
        $this->insert(['realname' => 'Two', 'organisation' => 'Alpha', 'contributioncount' => 2]);
        foreach (['affiliation', 'organisation'] as $key) {
            $_GET['orderby'] = $key;
            $this->assertSame(['One', 'Two'], $this->names());
        }
        foreach (['episodes', 'contributioncount', 'organisation ASC', ['organisation']] as $key) {
            $_GET['orderby'] = $key;
            $this->assertSame(['Two', 'One'], $this->names());
        }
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
