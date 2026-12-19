<?php

namespace Podlove\Modules\ImportExport;

use Podlove\Jobs\JobAborted;
use Podlove\Model\Job;
use Podlove\Modules\ImportExport\Import\PodcastImporter;
use Podlove\Modules\ImportExport\Import\TrackingImporterJob;

class PrivateFiles
{
    private const IMPORTS = ['podlove_import_file', 'podlove_import_tracking_file'];

    public static function directory()
    {
        $temp = realpath(sys_get_temp_dir());
        if (!$temp) {
            return false;
        }

        $uploads = wp_upload_dir(null, false);
        foreach ([ABSPATH, WP_CONTENT_DIR, $uploads['basedir'], $_SERVER['DOCUMENT_ROOT'] ?? ''] as $root) {
            if ($root && ($path = realpath($root)) && str_starts_with(trailingslashit($temp), trailingslashit($path))) {
                return false;
            }
        }

        $dir = $temp.'/podlove-'.wp_hash(ABSPATH.get_current_blog_id());
        if (!is_dir($dir) && !@mkdir($dir, 0700) && !is_dir($dir)) {
            return false;
        }

        return !is_link($dir) && is_writable($dir) ? $dir : false;
    }

    public static function create()
    {
        $dir = self::directory();
        if (!$dir) {
            return false;
        }

        $path = $dir.'/'.bin2hex(random_bytes(16));
        $handle = fopen($path, 'x');
        if (!$handle) {
            return false;
        }
        fclose($handle);

        // Import workers time out after four hours. Allow a day for abandoned files.
        if (!wp_schedule_single_event(time() + DAY_IN_SECONDS, 'podlove_expire_private_file', [$path])) {
            unlink($path);

            return false;
        }

        return $path;
    }

    public static function upload($upload, $option, $extensions)
    {
        if (($upload['error'] ?? null) !== UPLOAD_ERR_OK || empty($upload['size'])
            || !in_array(strtolower(pathinfo($upload['name'], PATHINFO_EXTENSION)), $extensions, true)
            || !is_uploaded_file($upload['tmp_name']) || !($path = self::create())) {
            return false;
        }

        if (!move_uploaded_file($upload['tmp_name'], $path) || !update_option($option, $path, false)) {
            self::remove($path);

            return false;
        }

        return true;
    }

    public static function openImport($option)
    {
        $path = get_option($option);
        if (!is_string($path) || !is_file($path) || !($handle = @gzopen($path, 'r'))) {
            throw new JobAborted('Import file is missing or unreadable.');
        }

        return $handle;
    }

    public static function owns($path)
    {
        return is_string($path) && preg_match('/^[a-f0-9]{32}$/D', basename($path))
            && dirname($path) === self::directory() && !is_link($path);
    }

    public static function remove($path)
    {
        if (!self::owns($path)) {
            return;
        }

        if (is_file($path) && !unlink($path)) {
            return;
        }
        foreach (self::IMPORTS as $option) {
            if (get_option($option) === $path) {
                delete_option($option);
            }
        }
        wp_clear_scheduled_hook('podlove_expire_private_file', [$path]);
    }

    public static function cleanupImports()
    {
        foreach (self::IMPORTS as $option) {
            $path = get_option($option);
            if (!self::owns($path)) {
                continue;
            }

            $jobs = $option === 'podlove_import_file' ? PodcastImporter::get_import_job_classes() : [TrackingImporterJob::class];
            foreach ($jobs as $class) {
                $job = Job::find_one_recent_job($class);
                if (!$job || !$job->is_finished()) {
                    continue 2;
                }
            }
            self::remove($path);
        }
    }
}
