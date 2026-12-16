<?php

/**
 * Workflow trigger that starts when a user is deleted.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 * @since       4.13.0
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions;

use PublishPress\Future\Modules\Workflows\Domain\Language\ConvertsUserFilter;
use PublishPress\Future\Modules\Workflows\Domain\Language\ReferenceSets;
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class OnUserDelete implements StepTypeInterface, BlueprintStepInterface
{
    use ConvertsUserFilter;

    /**
     * @since 4.13.0
     */
    public static function getNodeTypeName(): string
    {
        return "trigger/core.user-delete";
    }

    /**
     * @since 4.13.0
     */
    public function getElementaryType(): string
    {
        return StepTypesModel::STEP_TYPE_TRIGGER;
    }

    /**
     * @since 4.13.0
     */
    public function getReactFlowNodeType(): string
    {
        return "trigger";
    }

    /**
     * @since 4.13.0
     */
    public function getBaseSlug(): string
    {
        return "onUserDelete";
    }

    /**
     * @since 4.13.0
     */
    public function getLabel(): string
    {
        return __("User is deleted", "post-expirator");
    }

    /**
     * @since 4.13.0
     */
    public function getDescription(): string
    {
        return __(
            "This trigger activates when a user is deleted, or when a user is removed from a site.",
            "post-expirator"
        );
    }

    /**
     * @since 4.13.0
     */
    public function getIcon(): string
    {
        return "admin-users";
    }

    /**
     * @since 4.13.0
     */
    public function getFrecency(): int
    {
        return 1;
    }

    /**
     * @since 4.13.0
     */
    public function getVersion(): int
    {
        return 1;
    }

    /**
     * @since 4.13.0
     */
    public function getCategory(): string
    {
        return "user";
    }

    /**
     * @since 4.13.0
     */
    public function getSettingsSchema(): array
    {
        return [
            [
                "label" => __("User filter", "post-expirator"),
                "description" => __(
                    "Both controls are filters. An empty list matches any user.",
                    "post-expirator"
                ),
                "fields" => [
                    [
                        "name" => "userQuery",
                        "type" => "userQuery",
                        "label" => __("User filter", "post-expirator"),
                        "description" => __(
                            "Both controls are filters. An empty list matches any user.",
                            "post-expirator"
                        ),
                        "settings" => [
                            "labels" => [
                                "userRole" => __(
                                    "Role filter",
                                    "post-expirator"
                                ),
                            ],
                            "userRoleDescription" => __(
                                "Filter by role. An empty list matches any role.",
                                "post-expirator"
                            ),
                            "userIdDescription" => __(
                                "Filter by user ID. An empty list matches any user.",
                                "post-expirator"
                            ),
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @since 4.13.0
     */
    public function getValidationSchema(): array
    {
        return [
            "connections" => [
                "rules" => [
                    [
                        "rule" => "hasOutgoingConnection",
                    ],
                ],
            ],
        ];
    }

    /**
     * @since 4.13.0
     */
    public function getStepScopedVariablesSchema(): array
    {
        return $this->getOutputSchema();
    }

    /**
     * @since 4.13.0
     */
    public function getOutputSchema(): array
    {
        return [
            [
                'name' => 'user',
                'type' => 'user',
                'label' => __("Deleted user", "post-expirator"),
                'description' => __("The user that was deleted or removed from the site.", "post-expirator"),
            ],
            [
                'name' => 'userId',
                'type' => 'integer',
                'label' => __("User ID", "post-expirator"),
                'description' => __("The ID of the user that was deleted or removed from the site.", "post-expirator"),
            ],
            [
                'name' => 'roles',
                'type' => 'array',
                'label' => __("Roles", "post-expirator"),
                'description' => __("The roles of the user that was deleted or removed from the site.", "post-expirator"),
            ],
        ];
    }

    /**
     * @since 4.13.0
     */
    public function getCSSClass(): string
    {
        return "react-flow__node-genericTrigger";
    }

    /**
     * @since 4.13.0
     */
    public function getHandleSchema(): array
    {
        return [
            "target" => [],
            "source" => [
                [
                    "id" => "output",
                    "label" => __("Next", "post-expirator"),
                ],
            ],
        ];
    }

    /**
     * @since 4.13.0
     */
    public function isProFeature(): bool
    {
        return false;
    }

    /** @since 4.14.0 */
    public function getBlueprintDefinition(): array
    {
        return [
            'name' => 'user.deleted',
            'parameters' => [
                'roles' => ['type' => 'roles', 'key' => 'userRole'],
                'user_ids' => ['type' => 'user_ids', 'key' => 'userId'],
            ],
            'references' => ReferenceSets::deletedUser(),
            'examples' => [[]],
        ];
    }
}
