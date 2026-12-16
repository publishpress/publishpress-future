<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions;

use PublishPress\Future\Modules\Workflows\Domain\Language\ConvertsBlueprintFields;
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class OnWooMembershipStatusChanged implements StepTypeInterface, BlueprintStepInterface
{
    use ConvertsBlueprintFields;

    public static function getNodeTypeName(): string
    {
        return "trigger/core.woo-membership-status-changed";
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
        return "onWooMembershipStatusChanged";
    }

    public function getLabel(): string
    {
        return __("Membership status is changed", "post-expirator");
    }

    public function getDescription(): string
    {
        return __(
            "This trigger activates when a WooCommerce Memberships membership changes status "
            . "(for example active, paused, expired, cancelled).",
            "post-expirator"
        );
    }

    public function getIcon(): string
    {
        return "cart";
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
        return "woocommerce";
    }

    public function getSettingsSchema(): array
    {
        return [];
    }

    public function getValidationSchema(): array
    {
        return [
            "connections" => [
                "rules" => [
                    ["rule" => "hasOutgoingConnection"],
                ],
            ],
        ];
    }

    public function getStepScopedVariablesSchema(): array
    {
        return [
            [
                "name" => "membershipId",
                "type" => "integer",
                "label" => __("Membership ID", "post-expirator"),
                "description" => __("The ID of the user membership.", "post-expirator"),
            ],
            [
                "name" => "userId",
                "type" => "integer",
                "label" => __("User ID", "post-expirator"),
                "description" => __("The ID of the member.", "post-expirator"),
            ],
            [
                "name" => "oldStatus",
                "type" => "string",
                "label" => __("Previous status", "post-expirator"),
                "description" => __("The membership's previous status.", "post-expirator"),
            ],
            [
                "name" => "newStatus",
                "type" => "string",
                "label" => __("New status", "post-expirator"),
                "description" => __("The membership's new status.", "post-expirator"),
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
                ["id" => "output", "label" => __("Next", "post-expirator")],
            ],
        ];
    }

    public function isProFeature(): bool
    {
        return true;
    }
    public function getBlueprintDefinition(): array
    {
        return [
            'name' => 'woo.membership_status_changed',
            'parameters' => [],
            'references' => [
                'event.membership_id' => ['type' => 'integer', 'path' => 'membershipId'],
                'event.user_id' => ['type' => 'integer', 'path' => 'userId'],
                'event.old_status' => ['type' => 'string', 'path' => 'oldStatus'],
                'event.new_status' => ['type' => 'string', 'path' => 'newStatus'],
            ],
            'examples' => [[]],
        ];
    }

}
