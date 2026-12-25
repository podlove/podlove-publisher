<?php

namespace Podlove\Modules\Contributors\Settings;

use Podlove\Modules\Contributors\Model\Contributor;
use Podlove\Modules\Contributors\Model\ContributorGroup;
use Podlove\Modules\Contributors\Model\ContributorRole;

class ContributorRows
{
    public static function sanitize($rows): array
    {
        if (!is_array($rows)) {
            return [];
        }

        $result = [];
        foreach ($rows as $row) {
            if (!is_array($row) || count($row) !== 1) {
                return [];
            }

            $id = key($row);
            if ($id === 'undefined') {
                continue;
            }
            $fields = current($row);
            if (!is_int($id) || $id < 1 || !is_array($fields)
                || ($fields['id'] ?? null) !== (string) $id || !Contributor::find_by_id($id)) {
                return [];
            }

            $clean = ['id' => $id];
            foreach (['role' => ContributorRole::class, 'group' => ContributorGroup::class] as $field => $model) {
                $slug = $fields[$field] ?? '';
                if ($slug === '') {
                    continue;
                }

                if (!is_string($slug) || !($entity = $model::find_one_by_slug(wp_unslash($slug)))) {
                    return [];
                }

                $clean[$field] = $entity->slug;
            }

            if (isset($fields['comment'])) {
                if (!is_string($fields['comment'])) {
                    return [];
                }
                $clean['comment'] = sanitize_textarea_field(wp_unslash($fields['comment']));
            }

            $result[] = [$id => $clean];
        }

        return $result;
    }
}
