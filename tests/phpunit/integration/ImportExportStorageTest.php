<?php

use Podlove\Jobs\CronJobRunner;
use Podlove\Model\Job;
use Podlove\Modules\ImportExport\Export\PodcastExporter;
use Podlove\Modules\ImportExport\Import\PodcastImportEpisodesJob;
use Podlove\Modules\ImportExport\Import\TrackingImporterJob;
use Podlove\Modules\ImportExport\PrivateFiles;

/**
 * @internal
 *
 * @coversNothing
 */
class ImportExportStorageTest extends WP_UnitTestCase
{
    public function testWorkerSkipsExpiredAndMissingImportsAndContinues()
    {
        $start = CronJobRunner::$requestTime;
        CronJobRunner::$requestTime = microtime(true);
        delete_option('podlove_import_file');
        update_option('podlove_import_tracking_file', sys_get_temp_dir().'/'.wp_generate_uuid4());

        try {
            // The expired record must be discarded before trying to construct its class.
            $expired = $this->queueJob('UnavailableImportJob', 5 * HOUR_IN_SECONDS);
            $podcast = $this->queueJob(PodcastImportEpisodesJob::class, 60);
            $tracking = $this->queueJob(TrackingImporterJob::class, 30);
            $next = $this->queueJob(ImportQueueTestJob::class, 0);

            CronJobRunner::work_jobs();

            foreach ([$expired, $podcast, $tracking] as $id) {
                $this->assertEmpty(Job::find_by_id($id));
            }
            $this->assertTrue(Job::find_by_id($next)->is_finished());
            $this->assertFalse(get_transient('podlove_process_lock'));
        } finally {
            CronJobRunner::$requestTime = $start;
        }
    }

    public function testPodcastJobReadsPlainAndCompressedPrivateFiles()
    {
        $xml = '<podlove xmlns:wpe="'.PodcastExporter::XML_NAMESPACE.'"><wpe:episode/></podlove>';
        foreach ([$xml, gzencode($xml)] as $contents) {
            $path = PrivateFiles::create();

            try {
                file_put_contents($path, $contents);
                update_option('podlove_import_file', $path);
                $this->assertSame(1, (new PodcastImportEpisodesJob())->get_total_steps());
            } finally {
                PrivateFiles::remove($path);
            }
        }
    }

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

    private function queueJob($class, $age)
    {
        $job = new Job();
        $job->class = wp_slash($class);
        $job->created_at = gmdate('Y-m-d H:i:s', time() - $age);
        $job->steps_total = 1;
        $job->steps_progress = 0;
        $job->save();

        return $job->id;
    }
}

class ImportQueueTestJob
{
    use \Podlove\Jobs\JobTrait;

    public function get_total_steps()
    {
        return 1;
    }

    protected function do_step()
    {
        return 1;
    }
}
