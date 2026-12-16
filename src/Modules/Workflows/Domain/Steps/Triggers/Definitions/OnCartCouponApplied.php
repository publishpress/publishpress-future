<?php

/**
 * Trigger when a PublishPress Cart coupon is applied.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions;

use PublishPress\Future\Modules\Workflows\Domain\Language\ConvertsCartTriggerFilters;
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class OnCartCouponApplied implements StepTypeInterface, BlueprintStepInterface
{
    use ConvertsCartTriggerFilters;

    public static function getNodeTypeName(): string
    {
        return "trigger/core.ppcart-coupon-applied";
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
        return "ppcartCouponApplied";
    }

    public function getLabel(): string
    {
        return __("Cart coupon is applied", "post-expirator");
    }

    public function getDescription(): string
    {
        return __(
            "This trigger activates when a PublishPress Cart coupon is applied.",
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
            CartTriggerFieldFilterSchema::couponSettingsSchema(),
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
        return [
            [
                "name" => "post",
                "type" => "post",
                "label" => __("Order post", "post-expirator"),
                "description" => __(
                    "The Cart order when the coupon was applied. Available when checkout is tied to an order.",
                    "post-expirator"
                ),
            ],
            [
                "name" => "couponCode",
                "type" => "string",
                "label" => __("Coupon code", "post-expirator"),
                "description" => __("The code of the applied PublishPress Cart coupon.", "post-expirator"),
            ],
            [
                "name" => "couponId",
                "type" => "integer",
                "label" => __("Coupon ID", "post-expirator"),
                "description" => __("The ID of the applied PublishPress Cart coupon.", "post-expirator"),
            ],
            [
                "name" => "productId",
                "type" => "integer",
                "label" => __("Product ID", "post-expirator"),
                "description" => __("The product ID from the PublishPress Cart order.", "post-expirator"),
            ],
            [
                "name" => "orderId",
                "type" => "integer",
                "label" => __("Order ID", "post-expirator"),
                "description" => __("The ID of the PublishPress Cart order.", "post-expirator"),
            ],
            [
                "name" => "customerEmail",
                "type" => "string",
                "label" => __("Customer email", "post-expirator"),
                "description" => __(
                    "The customer email stored on the Cart order. A WordPress account is not required.",
                    "post-expirator"
                ),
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
        return false;
    }
    public function getBlueprintDefinition(): array
    {
        return [
            'name' => 'cart.coupon_applied',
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
                'coupon_codes' => ['type' => 'text'],
                'restrict_to_order' => ['type' => 'boolean'],
            ],
            'references' => [
                'event.order' => ['type' => 'post', 'path' => 'post'],
                'event.order.id' => ['type' => 'integer', 'path' => 'orderId'],
                'event.coupon_code' => ['type' => 'string', 'path' => 'couponCode'],
                'event.coupon_id' => ['type' => 'integer', 'path' => 'couponId'],
            ],
            'examples' => [[]],
        ];
    }

}
