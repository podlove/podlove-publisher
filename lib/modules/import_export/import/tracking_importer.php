<?php

namespace Podlove\Modules\ImportExport\Import;

use Podlove\Jobs\CronJobRunner;
use Podlove\Modules\ImportExport\PrivateFiles;

class TrackingImporter
{
    // path to import file
    private $file;

    public function __construct($file)
    {
        $this->file = $file;
    }

    public static function init()
    {
        if (!is_admin()) {
            return;
        }

        if (!isset($_FILES['podlove_import_tracking'])) {
            return;
        }

        if (!current_user_can('administrator')) {
            return;
        }

        if (!wp_verify_nonce($_REQUEST['_podlove_nonce'], 'podlove_import_tracking')) {
            return;
        }

        set_time_limit(10 * MINUTE_IN_SECONDS);

        if (\Podlove\Model\Job::find_one_recent_unfinished_job(TrackingImporterJob::class)
            || !PrivateFiles::upload($_FILES['podlove_import_tracking'], 'podlove_import_tracking_file', ['gz'])) {
            wp_die(__('Tracking import is busy or cannot be stored privately.', 'podlove-podcasting-plugin-for-wordpress'));
        }

        CronJobRunner::create_job(TrackingImporterJob::class);

        add_action('admin_notices', [__CLASS__, 'print_notice']);
    }

    public static function print_notice()
    {
        ?>
		<div class="updated">
			<p>
				<strong>
					<?php echo __('Tracking Import Started', 'podlove-podcasting-plugin-for-wordpress'); ?>
				</strong>
			</p>
			<p>
				<?php echo __('See "Background Jobs" section below for progress.', 'podlove-podcasting-plugin-for-wordpress'); ?>
			</p>
		</div>
		<?php
    }
}
