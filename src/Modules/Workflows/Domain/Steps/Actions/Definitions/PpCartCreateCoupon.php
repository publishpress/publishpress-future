<?php

/**
 * Action that creates or updates a PublishPress Cart coupon.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions;

use PublishPress\Future\Modules\Workflows\Domain\Language\ConvertsBlueprintFields;
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class PpCartCreateCoupon implements StepTypeInterface, BlueprintStepInterface
{
    use ConvertsBlueprintFields;

    public static function getNodeTypeName(): string
    {
        return "action/core.ppcart-coupon-create";
    }

    public function getElementaryType(): string
    {
        return StepTypesModel::STEP_TYPE_ACTION;
    }

    public function getReactFlowNodeType(): string
    {
        return "generic";
    }

    public function getBaseSlug(): string
    {
        return "ppcartCreateCoupon";
    }

    public function getLabel(): string
    {
        return __("Create a Cart coupon", "post-expirator");
    }

    public function getDescription(): string
    {
        return __("This step creates or updates a PublishPress Cart coupon.", "post-expirator");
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
        return [
            [
                "label" => __("Coupon", "post-expirator"),
                "description" => __("The PublishPress Cart coupon to create.", "post-expirator"),
                "fields" => [
                    [
                        "name" => "code",
                        "type" => "expression",
                        "label" => __("Coupon code", "post-expirator"),
                        "description" => __("The code customers will enter.", "post-expirator"),
                    ],
                    [
                        "name" => "discountType",
                        "type" => "select",
                        "label" => __("Discount type", "post-expirator"),
                        "settings" => [
                            "options" => [
                                ["value" => "percent", "label" => __("Percentage discount", "post-expirator")],
                                ["value" => "fixed", "label" => __("Fixed discount", "post-expirator")],
                            ],
                        ],
                        "default" => "percent",
                    ],
                    [
                        "name" => "amount",
                        "type" => "expression",
                        "label" => __("Amount", "post-expirator"),
                        "description" => __("The discount amount.", "post-expirator"),
                    ],
                    [
                        "name" => "expiryDate",
                        "type" => "expression",
                        "label" => __("Expiry date (optional)", "post-expirator"),
                        "description" => __(
                            "A date (YYYY-MM-DD) when the coupon expires. Leave empty to clear the expiry.",
                            "post-expirator"
                        ),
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
                    ["rule" => "hasIncomingConnection"],
                ],
            ],
            "settings" => [
                "rules" => [
                    ["rule" => "required", "field" => "code.expression"],
                    ["rule" => "required", "field" => "amount.expression"],
                ],
            ],
        ];
    }

    public function getStepScopedVariablesSchema(): array
    {
        return [];
    }

    public function getOutputSchema(): array
    {
        return [
            [
                "name" => "input",
                "type" => "input",
                "label" => __("Step input", "post-expirator"),
                "description" => __("The input data for this step.", "post-expirator"),
            ],
        ];
    }

    public function getCSSClass(): string
    {
        return "react-flow__node-genericAction";
    }

    public function getHandleSchema(): array
    {
        return [
            "target" => [["id" => "input"]],
            "source" => [["id" => "output", "label" => __("Next", "post-expirator")]],
        ];
    }

    public function isProFeature(): bool
    {
        return false;
    }
    public function getBlueprintDefinition(): array
    {
        return [
            'name' => 'cart.create_coupon',
            'parameters' => [
                'code' => ['type' => 'expression', 'setting' => 'code', 'required' => true],
                'discount_type' => ['type' => 'choice', 'setting' => 'discountType', 'choices' => ['percent', 'fixed'], 'required' => true],
                'amount' => ['type' => 'expression', 'setting' => 'amount', 'required' => true],
                'expiry_date' => ['type' => 'expression', 'setting' => 'expiryDate', 'allow_empty' => true],
            ],
            'examples' => [['code' => 'SAVE10', 'discount_type' => 'percent', 'amount' => '10']],
        ];
    }

}
