var PODLOVE = PODLOVE || {};

/**
 * Handles all logic in Create/Edit Episode screen.
 * 
 * @todo investigate: looks like there is trouble when a second UARJob is started while the first is still running.
 */
(function($){

    const jobTimeUnits = [
        ['year', 365 * 24 * 60 * 60],
        ['month', 30 * 24 * 60 * 60],
        ['day', 24 * 60 * 60],
        ['hour', 60 * 60],
        ['minute', 60],
    ];
    let relativeTimeFormatter;

    function updateJobTime(time) {
        const finishedAt = new Date(time.dateTime);

        if (!relativeTimeFormatter) {
            time.textContent = finishedAt.toLocaleString();
            return;
        }

        const elapsedSeconds = Math.max(0, (Date.now() - finishedAt.getTime()) / 1000);
        const [unit, secondsPerUnit] = jobTimeUnits.find(([, seconds]) => elapsedSeconds >= seconds) || ['second', 1];
        time.textContent = relativeTimeFormatter.format(-Math.floor(elapsedSeconds / secondsPerUnit), unit);
    }

    PODLOVE.Jobs = function() {};

    PODLOVE.Jobs.create = function(name, args, callback) {
        $.post(ajaxurl, {
            action: 'podlove-job-create',
            name: name,
            args: args,
            nonce: podlove_admin_global.nonce_ajax
        }, 'json').done(function(job) {
            // console.log("create job done", job);

            if (callback) {
                callback(job);
            }
        });
    };

    PODLOVE.Jobs.getStatus = function(job_id, callback) {
        $.getJSON(ajaxurl, {
            action: 'podlove-job-get',
            job_id: job_id
        }).done(function(status) {
            // console.log("job status", job);

            if (callback) {
                callback(status);
            }
        });
    }

    PODLOVE.Jobs.Tools = function() {};

    PODLOVE.Jobs.Tools.init = function() {
        var wrapper = $(this)
        var job_name = wrapper.data('job')
        var button_text = wrapper.data('button-text')
        var job_id = null;
        var recent_job_id = wrapper.data('recent-job-id')
        var job_args = wrapper.data('args') || {}
        var timer = null;

        var spinner = $("<i class=\"podlove-icon-spinner rotate\"></i>");
        var button = $("<button>")
            .addClass('button')
            .html(button_text)
        
        var renderStatus = function(status) {

            if (status.error) {
                wrapper.html(status.error);
                return;
            }

            var percent = 100 * (status.steps_progress / status.steps_total);

            percent = Math.round(percent * 10) / 10;

            if (!percent && status.steps_total > 0) {
                wrapper
                    .html(wp.i18n.__('starting…', 'podlove-podcasting-plugin-for-wordpress'))
                    .prepend(spinner.clone());
            } else if (percent < 100 && status.steps_total > 0) {
                wrapper
                    .html(" " + percent + "%")
                    .prepend(spinner.clone());
            } else {
                const duration = Math.round(status.active_run_time);
                const message = wp.i18n._n(
                    'Finished in %d second',
                    'Finished in %d seconds',
                    duration,
                    'podlove-podcasting-plugin-for-wordpress'
                );
                const info = $('<small>', { class: 'podlove-recent-job-info' }).text(wp.i18n.sprintf(message, duration));

                // Job timestamps are stored in UTC.
                const finishedAt = new Date(String(status.updated_at || '').replace(' ', 'T') + 'Z');
                if (!Number.isNaN(finishedAt.getTime())) {
                    const time = document.createElement('time');
                    time.dateTime = finishedAt.toISOString();
                    updateJobTime(time);
                    info.append(' ', time);
                }

                wrapper.empty().append(info.append('.'));
                renderButton();
            }
        };

        var renderButton = function () {
            var button_clone = button.clone();
            wrapper.prepend(button_clone);
            button_clone.on('click', btnClickHandler);
        }

        var update = function() {
            PODLOVE.Jobs.getStatus(job_id, function(status) {
                renderStatus(status);

                if (status.error) {
                    console.error("job error", job_id, status.error);
                    return;
                }

                // stop when done
                if (parseInt(status.steps_progress, 10) >= parseInt(status.steps_total, 10))
                    return;

                timer = window.setTimeout(update, 3500);
            });
        };

        var btnClickHandler = function(e) {
            var job_spinner = spinner.clone();

            PODLOVE.Jobs.create(job_name.split("-").join("\\"), job_args, function(job) {
                job_id = job.job_id;
                update();
            });

            wrapper
                .empty()
                .append(spinner.clone());
        };

        if (recent_job_id) {
            job_id = recent_job_id;
            update();
        } else {
            renderButton();
        }
    }

    $(document).ready(function() {
        const tools = $('.podlove-job');
        if (!tools.length) {
            return;
        }

        if (typeof Intl !== 'undefined' && typeof Intl.RelativeTimeFormat === 'function') {
            const options = { numeric: 'auto' };
            try {
                relativeTimeFormatter = new Intl.RelativeTimeFormat(document.documentElement.lang || undefined, options);
            } catch (error) {
                relativeTimeFormatter = new Intl.RelativeTimeFormat(undefined, options);
            }

            window.setInterval(function () {
                tools.find('.podlove-recent-job-info time').each(function () {
                    updateJobTime(this);
                });
            }, 60000);
        }

        tools.each(PODLOVE.Jobs.Tools.init);
    })

}(jQuery));

