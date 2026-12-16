<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions;

use PublishPress\Future\Modules\Workflows\Domain\Language\ConvertsCartTriggerFilters;
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class OnCartSubscriptionStatusChanged implements StepTypeInterface, BlueprintStepInterface
{
    use ConvertsCartTriggerFilters;

    public static function getNodeTypeName(): string
    {
        return "trigger/core.ppcart-subscription-status-changed";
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
        return "onCartSubscriptionStatusChanged";
    }

    public function getLabel(): string
    {
        return __("Cart subscription status changes", "post-expirator");
    }

    public function getDescription(): string
    {
        return __(
            "This trigger activates when a PublishPress Cart subscription is created or its status changes "
            . "(for example active, paused, canceled, past due).",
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
        return "publishpress-cart";
    }

    public function getSettingsSchema(): array
    {
        return array_merge(
            CartTriggerFieldFilterSchema::subscriptionStatusChangedSettingsSchema(),
            CartTriggerPostFilterSchema::subscriptionFilterSettingsSchema()
        );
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
        return array_merge(
            [
                [
                    "name" => "post",
                    "type" => "post",
                    "label" => __("Subscription post", "post-expirator"),
                    "description" => __("The subscription post.", "post-expirator"),
                ],
                [
                    "name" => "subscriptionId",
                    "type" => "integer",
                    "label" => __("Subscription ID", "post-expirator"),
                    "description" => __("The ID of the subscription.", "post-expirator"),
                ],
                [
                    "name" => "status",
                    "type" => "string",
                    "label" => __("Subscription status", "post-expirator"),
                    "description" => __(
                        "The current status of the subscription (same as new status).",
                        "post-expirator"
                    ),
                ],
            ],
            CartSubscriptionTriggerOutputSchema::sharedOutputVariablesSchema()
        );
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
        return false;
    }
    public function getBlueprintDefinition(): array
    {
        return [
            'name' => 'cart.subscription_status_changed',
            'parameters' => [
                'product_ids' => ['type' => 'post_ids'],
                'customer' => ['type' => 'customer_filter'],
                'date_range' => ['type' => 'date_range'],
                'post_types' => ['type' => 'post_types'],
                'post_statuses' => ['type' => 'post_statuses'],
                'post_ids' => ['type' => 'post_ids'],
                'post_authors' => ['type' => 'post_authors'],
                'post_terms' => ['type' => 'post_terms'],
                'where' => ['type' => 'condition'],
                'new_statuses' => ['type' => 'choice_list', 'choices' => array_column(CartTriggerStatusOptions::subscriptionStatusOptions(), 'value')],
                'old_statuses' => ['type' => 'choice_list', 'choices' => array_column(CartTriggerStatusOptions::subscriptionStatusOptions(), 'value')],
            ],
            'references' => [
                'event.subscription' => ['type' => 'post', 'path' => 'post'],
                'event.subscription.id' => ['type' => 'integer', 'path' => 'subscriptionId'],
                'event.subscription.status' => ['type' => 'string', 'path' => 'status'],
                'event.old_status' => ['type' => 'string', 'path' => 'oldStatus'],
                'event.new_status' => ['type' => 'string', 'path' => 'newStatus'],
            ],
            'examples' => [[]],
        ];
    }

}
