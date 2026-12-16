<?php

use Podlove\Modules\ImportExport\Export\PodcastExporter;
use Podlove\Modules\ImportExport\PrivateFiles;

/**
 * @internal
 *
 * @coversNothing
 */
class ImportExportStorageTest extends WP_UnitTestCase
{
    public function testCleanupWaitsForAllPodcastJobs()
    {
        $path = PrivateFiles::create();
        update_option('podlove_import_file', $path);
        add_filter('podlove_import_jobs', static function () {
            return ['FirstImportJob', 'SecondImportJob'];
        }, 999);

        try {
            foreach (['FirstImportJob', 'SecondImportJob'] as $class) {
                $job = new \Podlove\Model\Job();
                $job->class = $class;
                $job->steps_total = 1;
                $job->steps_progress = $class === 'FirstImportJob' ? 1 : 0;
                $job->save();
            }
            PrivateFiles::cleanupImports();
            $this->assertFileExists($path);
            $job->steps_progress = 1;
            $job->save();
            PrivateFiles::cleanupImports();
            $this->assertFileDoesNotExist($path);
            $this->assertFalse(get_option('podlove_import_file'));
        } finally {
            PrivateFiles::remove($path);
        }
    }

    public function testPrivateFilesAreUniqueAndExpireIndependently()
    {
        $first = PrivateFiles::create();
        $second = PrivateFiles::create();

        try {
            $this->assertFileExists($first);
            $this->assertFileExists($second);
            $this->assertNotSame($first, $second);
            $this->assertStringNotContainsString(wp_upload_dir()['basedir'], $first);
            $this->assertNotFalse(wp_next_scheduled('podlove_expire_private_file', [$first]));
            update_option('podlove_import_file', $second);
            PrivateFiles::remove($first);
            $this->assertFileDoesNotExist($first);
            $this->assertSame($second, get_option('podlove_import_file'));
            $this->assertFalse(wp_next_scheduled('podlove_expire_private_file', [$first]));
            PrivateFiles::remove($second);
            $this->assertFileDoesNotExist($second);
            $this->assertFalse(get_option('podlove_import_file'));
        } finally {
            PrivateFiles::remove($first);
            PrivateFiles::remove($second);
        }
    }

    public function testCleanupDoesNotTouchUnmanagedFiles()
    {
        $path = tempnam(sys_get_temp_dir(), 'test');

        try {
            PrivateFiles::remove($path);
            $this->assertFileExists($path);
            $this->assertFalse(PrivateFiles::owns(true));
        } finally {
            unlink($path);
        }
    }

    public function testExportOmitsModuleCredentialsAndImportPaths()
    {
        update_option('podlove_module_plus', ['plus_api_token' => 'secret-placeholder', 'name' => 'public-placeholder']);
        update_option('podlove_import_file', '/private/import-placeholder');
        $xml = new SimpleXMLElement('<podlove xmlns:wpe="'.PodcastExporter::XML_NAMESPACE.'"/>');
        (new PodcastExporter())->exportOptions($xml);
        $this->assertStringContainsString('public-placeholder', $xml->asXML());
        $this->assertStringNotContainsString('secret-placeholder', $xml->asXML());
        $this->assertStringNotContainsString('import-placeholder', $xml->asXML());
    }
}
