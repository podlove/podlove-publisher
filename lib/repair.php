<?php

namespace Podlove;

class Repair
{
    public const REPAIR_LOG_KEY = 'podlove_repair_log';

    /**
     * Register hooks.
     */
    public static function init()
    {
        self::maybe_repair();

        add_action('admin_notices', function () {
            self::print_and_clear_repair_log();
        });
    }

    public static function maybe_repair()
    {
        if (isset($_GET['repair']) && $_GET['repair']) {
            self::do_repair();
        }
    }

    public static function do_repair()
    {
        if (!current_user_can('administrator')) {
            exit;
        }

        if (!wp_verify_nonce($_REQUEST['nonce'], 'podlove_tools')) {
            http_response_code(401);
            exit;
        }

        self::clear_repair_log();

        self::clear_podlove_cache();
        self::clear_podlove_image_cache();
        self::flush_rewrite_rules();
        self::remove_duplicate_episodes();
        self::repair_missing_columns();

        // hook for modules to add their repair methods
        do_action('podlove_repair_do_repair');

        wp_redirect(admin_url('admin.php?page='.htmlspecialchars($_REQUEST['page'] ?? '')));
        exit;
    }

    public static function add_to_repair_log($message, $status = 'updated')
    {
        $log = get_option(self::REPAIR_LOG_KEY, []);

        if (!isset($log[$status])) {
            $log[$status] = [];
        }

        $log[$status][] = $message;
        update_option(self::REPAIR_LOG_KEY, $log);
    }

    public static function clear_podlove_cache()
    {
        $cache = \Podlove\Cache\TemplateCache::get_instance();
        $cache->purge();
        self::add_to_repair_log(__('Podlove cache cleared', 'podlove-podcasting-plugin-for-wordpress'));
        self::add_to_repair_log('<strong>'.__('If you are using a caching plugin like "WP Super Cache", "W3 Total Cache" or "Comet Cache", you need to wipe their caches.', 'podlove-podcasting-plugin-for-wordpress').'</strong>', 'notice');
    }

    public static function clear_podlove_image_cache()
    {
        \Podlove\Model\Image::flush_cache();
        self::add_to_repair_log(__('Podlove image cache cleared', 'podlove-podcasting-plugin-for-wordpress'));
    }

    // this should create a conflict with user aided resolution
    public static function remove_duplicate_episodes()
    {
        global $wpdb;

        // find duplicate episodes
        $sql = 'SELECT post_id, COUNT(*) cnt FROM '.Model\Episode::table_name().' GROUP BY post_id HAVING cnt > 1';
        $duplicate_post_ids = $wpdb->get_col($sql, 0);

        if ($duplicate_post_ids && count($duplicate_post_ids)) {
            foreach ($duplicate_post_ids as $post_id) {
                // only keep first created episode entry
                $sql = $wpdb->prepare(
                    'DELETE FROM
						'.Model\Episode::table_name().'
					WHERE post_id = %d AND id != (SELECT id FROM (
						SELECT
							id
						FROM
							'.Model\Episode::table_name().'
						WHERE
							post_id = %d
						ORDER BY
							id ASC
						LIMIT 1
					) x)',
                    $post_id,
                    $post_id
                );
                $wpdb->query($sql);
            }
            self::add_to_repair_log(
                sprintf(
                    __('Removed duplicate episode datasets (%s) You should verify that they are correct.', 'podlove-podcasting-plugin-for-wordpress'),
                    implode(', ', array_map(function ($post_id) {
                        $link = \get_edit_post_link($post_id);
                        $title = \get_the_title($post_id);

                        return sprintf('<a href="%s" target="_blank">%s</a>', $link, $title);
                    }, $duplicate_post_ids))
                )
            );
        }
    }

    public static function page()
    {
        ?>
		<p>
			<a href="<?php echo esc_url(admin_url('admin.php?page='.$_REQUEST['page'].'&repair=1&nonce='.wp_create_nonce('podlove_tools'))); ?>" class="button">
				<?php echo __('Attempt Repair', 'podlove-podcasting-plugin-for-wordpress'); ?>
			</a>
		</p>
		<p>
			<?php echo __('There are a few occasional issues that are hard to avoid but easy to fix.
			To make resolving those issues easier, instead of giving you an instruction on what to do,
			pressing this button will attempt to fix it for you.
			This is what happens:', 'podlove-podcasting-plugin-for-wordpress'); ?>
			<ul class="ul-disc">
				<li>
					<strong><?php echo __('clears Podlove cache', 'podlove-podcasting-plugin-for-wordpress'); ?></strong>
					<?php echo __('Sometimes an issue is already fixed but you still see the faulty output. Clearing the cache avoids this. However, if you use a third party caching plugin, you should clear that cache, too.', 'podlove-podcasting-plugin-for-wordpress'); ?>
				</li>
				<li>
					<strong><?php echo __('clears Podlove image cache', 'podlove-podcasting-plugin-for-wordpress'); ?></strong>
					<?php echo __('Podlove should notice automatically when an image changes and replace it after a while. If you want to enforce the refresh, this will do it.', 'podlove-podcasting-plugin-for-wordpress'); ?>
				</li>
				<li>
					<strong><?php echo __('flushes WordPress rewrite rules', 'podlove-podcasting-plugin-for-wordpress'); ?></strong>
					<?php echo __('If you have strange behaviour in some sites or pages are not found which should exist, this might solve it.', 'podlove-podcasting-plugin-for-wordpress'); ?>
				</li>
				<li>
					<strong><?php echo __('repairs missing database columns', 'podlove-podcasting-plugin-for-wordpress'); ?></strong>
					<?php echo __('Adds newer Podlove columns if they are missing. This is safe and only affects Podlove tables.', 'podlove-podcasting-plugin-for-wordpress'); ?>
				</li>
				<?php // hook for modules to add their repair method descriptions?>
				<?php foreach (apply_filters('podlove_repair_descriptions', []) as $entry) { ?>
					<li><?php echo $entry; ?></li>
				<?php } ?>
			</ul>
			<?php echo __('Feel free to press this button as often as you like. Worst case scenario: nothing happens.', 'podlove-podcasting-plugin-for-wordpress'); ?>
		</p>
		<?php
    }

    private static function clear_repair_log()
    {
        update_option(self::REPAIR_LOG_KEY, []);
    }

    private static function flush_rewrite_rules()
    {
        flush_rewrite_rules();
        self::add_to_repair_log(__('Rewrite rules flushed', 'podlove-podcasting-plugin-for-wordpress'));
    }

    private static function print_and_clear_repair_log()
    {
        $log = get_option(self::REPAIR_LOG_KEY, []);

        if (empty($log)) {
            return;
        } ?>
		<?php foreach ($log as $status => $messages) { ?>
			<div class="<?php echo $status; ?>" <?php echo ($status == 'notice') ? 'style="border-left: 4px solid #ffba00;"' : ''; ?>>
				<?php if (count($messages) > 1) { ?>
					<ul class="ul-disc">
						<?php foreach ($messages as $entry) { ?>
							<li>
								<?php echo $entry; ?>
							</li>
						<?php } ?>
					</ul>
				<?php } else { ?>
					<?php foreach ($messages as $entry) { ?>
						<p><?php echo $entry; ?></p>
					<?php } ?>
				<?php } ?>
			</div>
		<?php } ?>

		<?php
        self::clear_repair_log();
    }

    private static function repair_missing_columns()
    {
        global $wpdb;

        $columns = [
            Model\Episode::table_name() => [
                'title' => 'TEXT',
                'number' => 'INT UNSIGNED',
                'type' => 'VARCHAR(10)',
                'soundbite_start' => 'VARCHAR(255)',
                'soundbite_duration' => 'VARCHAR(255)',
                'soundbite_title' => 'VARCHAR(255)',
                'slug_frozen' => 'TINYINT DEFAULT 0'
            ],
            Model\MediaFile::table_name() => [
                'active' => 'TINYINT',
            ],
        ];

        if (Modules\Shownotes\Model\Entry::table_exists()) {
            $columns[Modules\Shownotes\Model\Entry::table_name()] = [
                'affiliate_url' => 'TEXT',
                'hidden' => 'INT',
                'image' => 'TEXT',
            ];
        }

        $added = [];
        $errors = [];

        foreach ($columns as $table => $table_columns) {
            foreach ($table_columns as $column => $definition) {
                if (self::column_exists($table, $column)) {
                    continue;
                }

                $sql = sprintf(
                    'ALTER TABLE `%s` ADD COLUMN `%s` %s',
                    esc_sql($table),
                    esc_sql($column),
                    $definition
                );

                $result = \podlove_query_with_row_format_retry($sql);
                if ($result !== false) {
                    $added[] = "{$table}.{$column}";
                } else {
                    $errors[] = [
                        'table' => $table,
                        'column' => $column,
                        'error' => $wpdb->last_error,
                    ];
                }
            }
        }

        if (!empty($added)) {
            self::add_to_repair_log(
                sprintf(
                    __('Added missing database columns: %s', 'podlove-podcasting-plugin-for-wordpress'),
                    implode(', ', $added)
                )
            );
        } else {
            self::add_to_repair_log(
                __('No missing Podlove columns found.', 'podlove-podcasting-plugin-for-wordpress')
            );
        }

        if (!empty($errors)) {
            $has_permission_error = false;
            foreach ($errors as $error) {
                if (stripos($error['error'], 'ALTER command denied') !== false
                    || stripos($error['error'], 'access denied') !== false
                    || stripos($error['error'], 'permission') !== false
                ) {
                    $has_permission_error = true;

                    break;
                }
            }

            $details = implode(', ', array_map(function ($error) {
                return "{$error['table']}.{$error['column']}";
            }, $errors));

            if ($has_permission_error) {
                self::add_to_repair_log(
                    sprintf(
                        __('Could not add some columns due to database permissions (ALTER denied). Ask your host to grant ALTER privileges or run the ALTER statements manually. Missing: %s', 'podlove-podcasting-plugin-for-wordpress'),
                        $details
                    ),
                    'notice'
                );
            } else {
                self::add_to_repair_log(
                    sprintf(
                        __('Could not add some columns due to database errors. Missing: %s', 'podlove-podcasting-plugin-for-wordpress'),
                        $details
                    ),
                    'notice'
                );
            }
        }
    }

    private static function column_exists($table, $column)
    {
        global $wpdb;

        $sql = $wpdb->prepare(
            'SHOW COLUMNS FROM `'.$table.'` LIKE %s',
            $column
        );

        return (bool) $wpdb->get_var($sql);
    }
}
