<?php

namespace Podlove\Modules\Contributors\Settings;

use Podlove\Modules\Contributors\Model\ShowContribution;
use Podlove\Settings\Podcast\Tab;

class PodcastContributorsSettingsTab extends Tab
{
    private static $nonce = 'update_podcast_contributors_team';

    public function init()
    {
        add_action($this->page_hook, [$this, 'register_page']);
        add_action('admin_init', [$this, 'process_form']);
    }

    public function process_form()
    {
        $nonce = $_POST['_podlove_nonce'] ?? '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !$this->is_active()
            || !current_user_can('administrator') || !current_user_can('podlove_manage_contributors')
            || !is_string($nonce) || !wp_verify_nonce($nonce, self::$nonce)) {
            return;
        }

        $rows = ContributorRows::sanitize($_POST['podlove_podcast']['contributor'] ?? null);
        if (!$rows) {
            return;
        }

        $settings = get_option('podlove_podcast', []);
        $settings['contributor'] = $rows;
        update_option('podlove_podcast', $settings);
        wp_safe_redirect($this->get_url());
    }

    public function register_page()
    {
        $podcast = \Podlove\Model\Podcast::get();

        $form_attributes = [
            'context' => 'podlove_podcast',
            'action' => $this->get_url(),
            'is_table' => false,
            'nonce' => self::$nonce
        ]; ?>
		<p>
			<?php echo sprintf(
			    __('This is the current team of your podcast. Display this list using the shortcode %s', 'podlove-podcasting-plugin-for-wordpress'),
			    '<code>[podlove-podcast-contributor-list]</code>'
			); ?>
		</p>
		<?php

			    \Podlove\Form\build_for($podcast, $form_attributes, function ($form) {
			        $wrapper = new \Podlove\Form\Input\DivWrapper($form);
			        $podcast = $form->object;

			        $wrapper->callback('contributors', [
			            // 'label'    => __( 'Contributors', 'podlove-podcasting-plugin-for-wordpress' ),
			            'callback' => [__CLASS__, 'podcast_form_extension_form'],
			        ]);
			    });
    }

    public static function podcast_form_extension_form()
    {
        $contributions = ShowContribution::all();

        // map indices to IDs
        $map = [];
        foreach ($contributions as $c) {
            $map[$c->id] = $c;
        }

        \Podlove\Modules\Contributors\Contributors::contributors_form_table($map, 'podlove_podcast[contributor]');
    }
}
