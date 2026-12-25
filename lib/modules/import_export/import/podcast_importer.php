<?php

namespace Podlove\Modules\ImportExport\Import;

use Podlove\Jobs\CronJobRunner;
use Podlove\Model;
use Podlove\Model\Job;
use Podlove\Modules\ImportExport\PrivateFiles;

class PodcastImporter
{
    // path to import file
    private $file;

    // SimpleXML document of import file
    private $xml;

    public static function init()
    {
        add_action('wp_ajax_podlove-import-status', [__CLASS__, 'ajax_render_status']);

        if (!is_admin()) {
            return;
        }

        if (isset($_REQUEST['page']) && $_REQUEST['page'] == 'podlove_tools_settings_handle') {
            add_action('admin_notices', [__CLASS__, 'render_import_progress']);
        }

        if (!isset($_FILES['podlove_import'])) {
            return;
        }

        if (!current_user_can('administrator')) {
            return;
        }

        if (!wp_verify_nonce($_REQUEST['_podlove_nonce'], 'podlove_import')) {
            return;
        }

        if (!PrivateFiles::upload($_FILES['podlove_import'], 'podlove_import_file', ['xml', 'gz'])) {
            wp_die(__('Cannot store podcast import privately.', 'podlove-podcasting-plugin-for-wordpress'));
        }

        // delete all jobs before starting import
        Model\Job::delete_all();

        foreach (self::get_import_job_classes() as $job) {
            CronJobRunner::create_job($job);
        }

        $redirect_url = 'admin.php?page=podlove_tools_settings_handle';
        wp_redirect(admin_url($redirect_url));
        exit;
    }

    public static function get_import_job_classes()
    {
        $jobs = [
            '\Podlove\Modules\ImportExport\Import\PodcastImportEpisodesJob',
            '\Podlove\Modules\ImportExport\Import\PodcastImportOptionsJob',
            '\Podlove\Modules\ImportExport\Import\PodcastImportAssetsJob',
            '\Podlove\Modules\ImportExport\Import\PodcastImportFeedsJob',
            '\Podlove\Modules\ImportExport\Import\PodcastImportFiletypesJob',
            '\Podlove\Modules\ImportExport\Import\PodcastImportMediafilesJob',
            '\Podlove\Modules\ImportExport\Import\PodcastImportTrackingAreaJob',
            '\Podlove\Modules\ImportExport\Import\PodcastImportTrackingAreaNameJob',
            '\Podlove\Modules\ImportExport\Import\PodcastImportUserAgentsJob',
            '\Podlove\Modules\ImportExport\Import\PodcastImportTemplatesJob',
        ];

        return apply_filters('podlove_import_jobs', $jobs);
    }

    public static function ajax_render_status()
    {
        self::render_import_progress_jobs();
        exit;
    }

    public static function render_import_progress()
    {
        $jobs = self::get_import_job_classes();

        $unfinished = array_reduce($jobs, function ($jobs, $job) {
            if (Job::find_one_recent_unfinished_job($job)) {
                $jobs[] = $job;
            }

            return $jobs;
        }, []);

        if (count($unfinished) < 1) {
            return;
        } ?>
		<div class="updated" id="podlove-import-status">
			<p>
				<strong><?php echo __('Podcast Import', 'podlove-podcasting-plugin-for-wordpress'); ?></strong>
			</p>
			<?php self::render_import_progress_jobs(); ?>
		</div>
		<?php
    }

    public static function render_import_progress_jobs()
    {
        $jobs = self::get_import_job_classes();

        $finished = array_reduce($jobs, function ($jobs, $job) {
            if (Job::find_one_recent_finished_job($job)) {
                $jobs[] = $job;
            }

            return $jobs;
        }, []);

        $all_count = count($jobs);
        $finished_count = count($finished); ?>
		<div class="podlove-import-status-progress">
		<?php if ($all_count == $finished_count) { ?>
			<p>
				<em><?php echo __('Import finished!', 'podlove-podcasting-plugin-for-wordpress'); ?></em>
			</p>
		<?php } else { ?>
			<p>
				<?php echo sprintf(
				    __('Total import progress: %d/%d', 'podlove-podcasting-plugin-for-wordpress'),
				    $finished_count,
				    $all_count
				); ?>
			</p>
			<?php foreach ($jobs as $jobClass) { ?>
				<?php $job = Job::find_one_recent_unfinished_job($jobClass); ?>
					<?php if ($job && $job->steps_progress > 0) { ?>
						<p>
						<?php echo sprintf(
						    __('Currently working on: %s', 'podlove-podcasting-plugin-for-wordpress'),
						    $jobClass::title()
						); ?>
						<?php if ($job->steps_progress > 0) { ?>
							<i class="clickable podlove-icon-spinner rotate"></i>
						<?php } ?>
						</p>
					<?php } ?>
			<?php } ?>
		<?php } ?>
		</div>
		<?php
    }
}
