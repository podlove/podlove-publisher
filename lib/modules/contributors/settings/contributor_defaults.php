<?php

namespace Podlove\Modules\Contributors\Settings;

use Podlove\Modules\Contributors\Model\ContributorGroup;
use Podlove\Modules\Contributors\Model\ContributorRole;
use Podlove\Modules\Contributors\Model\DefaultContribution;

class ContributorDefaults
{
    private const NONCE_ACTION = 'update_podlove_contributor_defaults';

    public function process_form()
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
            || ($_POST['action'] ?? '') !== 'save'
            || !isset($_POST['podlove_contributor_defaults'])
            || !current_user_can('podlove_manage_contributors')) {
            return;
        }

        $nonce = $_POST['_podlove_nonce'] ?? '';
        if (!is_string($nonce) || !wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            return;
        }

        $rows = ContributorRows::sanitize($_POST['podlove_contributor_defaults']['contributor'] ?? null);
        if (!$rows) {
            return;
        }

        $defaults = [];
        foreach ($rows as $row) {
            $fields = current($row);
            $default = new DefaultContribution();
            $default->contributor_id = key($row);
            $default->position = count($defaults);
            if (isset($fields['role'])) {
                $default->role_id = ContributorRole::find_one_by_slug($fields['role'])->id;
            }
            if (isset($fields['group'])) {
                $default->group_id = ContributorGroup::find_one_by_slug($fields['group'])->id;
            }
            if (isset($fields['comment'])) {
                $default->comment = $fields['comment'];
            }
            $defaults[] = $default;
        }

        foreach (DefaultContribution::all() as $contribution) {
            $contribution->delete();
        }

        foreach ($defaults as $default) {
            $default->save();
        }
    }

    public function page()
    {
        ?>
		<div class="wrap">
			<p>
				<?php _e('Default Contributors will be automatically added to the list of contributors for new episodes.', 'podlove-podcasting-plugin-for-wordpress'); ?>
			</p>
			<form method="post" action="admin.php?page=podlove_contributor_settings" id="contributor_default_form">
			<input type="hidden" name="action" value="save" />
			<?php wp_nonce_field(self::NONCE_ACTION, '_podlove_nonce'); ?>
			<?php $this->default_contrib_form(); ?>
			<p>
				<input type="submit" name="submit" id="submit" class="button button-primary" value="<?php _e('Save Changes', 'podlove-podcasting-plugin-for-wordpress'); ?>"  />
			</p>
			</form>
		</div>	
		<?php
    }

    private function default_contrib_form()
    {
        $contributions = DefaultContribution::all();

        // map indices to IDs
        $map = [];
        foreach ($contributions as $c) {
            $map[$c->id] = $c;
        }

        \Podlove\Modules\Contributors\Contributors::contributors_form_table($map, 'podlove_contributor_defaults[contributor]');
    }
}
