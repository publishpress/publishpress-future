<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions;

use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\DecompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\FieldCompiler;
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class OnUserCreate implements StepTypeInterface, BlueprintStepInterface
{
    public static function getNodeTypeName(): string
    {
        return "trigger/core.user-create";
    }

    public function getElementaryType(): string
    {
        return StepTypesModel::STEP_TYPE_TRIGGER;
    }

    public function getReactFlowNodeType(): string
    {
        return "trigger";
    }

    public function getBaseSlug(): string
    {
        return "onUserCreate";
    }

    public function getLabel(): string
    {
        return __("New user is created", "post-expirator");
    }

    public function getDescription(): string
    {
        return __("This trigger activates when a new user is created.", "post-expirator");
    }

    public function getIcon(): string
    {
        return "admin-users";
    }

    public function getFrecency(): int
    {
        return 1;
    }

    public function getVersion(): int
    {
        return 1;
    }

    public function getCategory(): string
    {
        return "user";
    }

    public function getSettingsSchema(): array
    {
        return [
            [
                "label" => __("User Filter", "post-expirator"),
                "description" => __(
                    "Specify the roles for users that will trigger this action.",
                    "post-expirator"
                ),
                "fields" => [
                    [
                        "name" => "userQuery",
                        "type" => "userQuery",
                        "label" => __("User query", "post-expirator"),
                        "description" => __(
                            "This trigger runs only for the selected roles. An empty list runs for any role.",
                            "post-expirator"
                        ),
                        "settings" => [
                            "showUserId" => false,
                            "labels" => [
                                "userRole" => __(
                                    "User roles",
                                    "post-expirator"
                                ),
                            ],
                            "userRoleDescription" => __(
                                "This trigger runs only for the selected roles. An empty list runs for any role.",
                                "post-expirator"
                            ),
                        ],
                        "default" => [
                            "userSource" => "custom",
                            "userRole" => [],
                            "userId" => [],
                        ],
                    ],
                ],
            ],
        ];
    }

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

    public function getStepScopedVariablesSchema(): array
    {
        return [
            [
                "name" => "user",
                "type" => "user",
                "label" => __("Created user", "post-expirator"),
                "description" => __("The user that was created.", "post-expirator"),
            ],
            [
                "name" => "userId",
                "type" => "integer",
                "label" => __("Created user's ID", "post-expirator"),
                "description" => __("The ID of the user that was created.", "post-expirator"),
            ],
            [
                "name" => "roles",
                "type" => "array",
                "label" => __("Roles", "post-expirator"),
                "description" => __("The roles assigned to the created user.", "post-expirator"),
            ],
        ];
    }

    public function getOutputSchema(): array
    {
        return $this->getStepScopedVariablesSchema();
    }

    public function getCSSClass(): string
    {
        return "react-flow__node-genericTrigger";
    }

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

    public function isProFeature(): bool
    {
        return false;
    }

    /** @since 4.14.0 */
    public function getBlueprintDefinition(): array
    {
        return [
            'name' => 'user.created',
            'parameters' => ['roles' => ['type' => 'roles', 'description' => 'Trigger only for these user roles.']],
            'references' => [
                'event.user' => ['type' => 'user', 'path' => 'user'],
                'event.user.id' => ['type' => 'integer', 'path' => 'user.id'],
                'event.user.email' => ['type' => 'email', 'path' => 'user.email'],
                'event.user.login' => ['type' => 'string', 'path' => 'user.login'],
                'event.user.display_name' => ['type' => 'string', 'path' => 'user.display_name'],
            ],
            'examples' => [[]],
        ];
    }

    /** @since 4.14.0 */
    public function convertBlueprintToSettings(array $parameters, CompilationContext $context): array
    {
        FieldCompiler::validate($parameters, $this->getBlueprintDefinition()['parameters'], $context);
        if (! array_key_exists('roles', $parameters)) {
            return [];
        }
        if (! array_is_list($parameters['roles'])) {
            $context->fail('roles', 'expected a list of roles');
        }
        $roles = array_map(fn($role) => $context->role($role, 'roles'), $parameters['roles']);
        return ['userQuery' => ['userSource' => 'custom', 'userRole' => $roles, 'userId' => []]];
    }

    /** @since 4.14.0 */
    public function convertSettingsToBlueprint(array $settings, DecompilationContext $context): array
    {
        if (! array_key_exists('userQuery', $settings)) {
            return [];
        }
        $roles = $settings['userQuery']['userRole'] ?? [];
        if (! is_array($roles) || ! array_is_list($roles)) {
            throw new \InvalidArgumentException('workflow: user roles cannot be represented');
        }
        return ['roles' => $roles];
    }
}
