<?php

/**
 * Action that generates a PublishPress Cart coupon code.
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

class PpCartGenerateCoupon implements StepTypeInterface, BlueprintStepInterface
{
    use ConvertsBlueprintFields;

    public static function getNodeTypeName(): string
    {
        return "action/core.ppcart-coupon-generate";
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
        return "ppcartGenerateCoupon";
    }

    public function getLabel(): string
    {
        return __("Generate a Cart coupon code", "post-expirator");
    }

    public function getDescription(): string
    {
        return __(
            "This step generates a PublishPress Cart coupon code, stores the coupon, and can email the code.",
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
        return [
            [
                "label" => __("Coupon settings", "post-expirator"),
                "description" => __("The generated PublishPress Cart coupon.", "post-expirator"),
                "fields" => [
                    [
                        "name" => "codePrefix",
                        "type" => "expression",
                        "label" => __("Code prefix (optional)", "post-expirator"),
                        "description" => __("Prepended to the randomly generated code.", "post-expirator"),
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
            [
                "label" => __("Email (optional)", "post-expirator"),
                "description" => __("Optionally email the generated code to a recipient.", "post-expirator"),
                "fields" => [
                    [
                        "name" => "emailTo",
                        "type" => "expression",
                        "label" => __("Send code to", "post-expirator"),
                        "description" => __(
                            "An email address to send the generated coupon code to. Leave empty to skip.",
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
            'name' => 'cart.generate_coupon',
            'parameters' => [
                'prefix' => ['type' => 'expression', 'setting' => 'codePrefix', 'allow_empty' => true],
                'discount_type' => ['type' => 'choice', 'setting' => 'discountType', 'choices' => ['percent', 'fixed'], 'required' => true],
                'amount' => ['type' => 'expression', 'setting' => 'amount', 'required' => true],
                'expiry_date' => ['type' => 'expression', 'setting' => 'expiryDate', 'allow_empty' => true],
                'email_to' => ['type' => 'email', 'setting' => 'emailTo'],
            ],
            'examples' => [['discount_type' => 'percent', 'amount' => '10']],
        ];
    }

}
