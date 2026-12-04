<?php

namespace PublishPress\Future\Modules\Workflows\Models;

use PublishPress\Future\Modules\Workflows\Interfaces\UserRolesModelInterface;

\defined('ABSPATH') || exit;

class UserRolesModel implements UserRolesModelInterface
{
    public function getUserRoles($filtered = false): array
    {
        if ($filtered) {
            return get_editable_roles();
        }

        return wp_roles()->roles;
    }

    public function getUserRolesAsOptions($filtered = false): array
    {
        $userRoles = $this->getUserRoles($filtered);
        $options = [];

        foreach ($userRoles as $userRoleKey => $userRole) {
            $options[] = [
                'label' => $userRole['name'],
                'value' => $userRoleKey,
            ];
        }

        return $options;
    }

    /**
     * Role choices for a required select. The empty first option matches the
     * stored default so the control does not display another role.
     *
     * @return array<int, array{label: string, value: string}>
     *
     * @since 4.12.0
     */
    public function getSelectableRoleOptions(): array
    {
        return array_merge(
            [
                [
                    'label' => __('Select a role', 'post-expirator'),
                    'value' => '',
                ],
            ],
            $this->getUserRolesAsOptions()
        );
    }
}
