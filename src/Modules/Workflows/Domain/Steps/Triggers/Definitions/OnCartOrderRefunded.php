<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions;

use PublishPress\Future\Modules\Workflows\Domain\Language\ConvertsCartTriggerFilters;
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class OnCartOrderRefunded implements StepTypeInterface, BlueprintStepInterface
{
    use ConvertsCartTriggerFilters;

    public static function getNodeTypeName(): string
    {
        return "trigger/core.ppcart-order-refunded";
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
        return "onCartOrderRefunded";
    }

    public function getLabel(): string
    {
        return __("Cart order is refunded", "post-expirator");
    }

    public function getDescription(): string
    {
        return __("This trigger activates when a PublishPress Cart order is refunded.", "post-expirator");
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
            CartTriggerFieldFilterSchema::orderProductSettingsSchema(),
            CartTriggerPostFilterSchema::orderFilterSettingsSchema()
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
        return array_merge([
            [
                "name" => "post",
                "type" => "post",
                "label" => __("Order post", "post-expirator"),
                "description" => __("The order post that was refunded.", "post-expirator"),
            ],
            [
                "name" => "orderId",
                "type" => "integer",
                "label" => __("Order ID", "post-expirator"),
                "description" => __("The ID of the refunded order.", "post-expirator"),
            ],
            [
                "name" => "status",
                "type" => "string",
                "label" => __("Order status", "post-expirator"),
                "description" => __("The status of the refunded order.", "post-expirator"),
            ],
            [
                "name" => "refundAmount",
                "type" => "string",
                "label" => __("Refund amount", "post-expirator"),
                "description" => __("The amount that was refunded.", "post-expirator"),
            ],
        ], CartOrderTriggerOutputSchema::additionalOutputVariablesSchema());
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
            'name' => 'cart.order_refunded',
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
            ],
            'references' => [
                'event.order' => ['type' => 'post', 'path' => 'post'],
                'event.order.id' => ['type' => 'integer', 'path' => 'orderId'],
                'event.refund_amount' => ['type' => 'string', 'path' => 'refundAmount'],
            ],
            'examples' => [[]],
        ];
    }

}
