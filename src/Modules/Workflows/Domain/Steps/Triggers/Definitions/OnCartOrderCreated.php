<?php

/**
 * PublishPress Cart order creation trigger and blueprint contract.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions;

use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\WorkflowLanguageStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\WorkflowLanguageExportInterface;
use PublishPress\Future\Modules\Workflows\Domain\Language\DecompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\FieldCompiler;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class OnCartOrderCreated implements StepTypeInterface, WorkflowLanguageStepInterface, WorkflowLanguageExportInterface
{
    public static function getNodeTypeName(): string
    {
        return "trigger/core.ppcart-order-created";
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
        return "onCartOrderCreated";
    }

    public function getLabel(): string
    {
        return __("Cart order is created", "post-expirator");
    }

    public function getDescription(): string
    {
        return __("This trigger activates when a PublishPress Cart order is created.", "post-expirator");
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

    /** @return array<mixed> */
    public function getSettingsSchema(): array
    {
        return array_merge(
            CartTriggerFieldFilterSchema::orderProductSettingsSchema(),
            CartTriggerPostFilterSchema::orderFilterSettingsSchema()
        );
    }

    /** @return array<string, mixed> */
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

    /** @return array<array<string, mixed>> */
    public function getStepScopedVariablesSchema(): array
    {
        return array_merge([
            [
                "name" => "post",
                "type" => "post",
                "label" => __("Order post", "post-expirator"),
                "description" => __("The order post that was created.", "post-expirator"),
            ],
            [
                "name" => "orderId",
                "type" => "integer",
                "label" => __("Order ID", "post-expirator"),
                "description" => __("The ID of the order that was created.", "post-expirator"),
            ],
            [
                "name" => "status",
                "type" => "string",
                "label" => __("Order status", "post-expirator"),
                "description" => __("The status of the created order.", "post-expirator"),
            ],
        ], CartOrderTriggerOutputSchema::additionalOutputVariablesSchema());
    }

    /** @return array<array<string, mixed>> */
    public function getOutputSchema(): array
    {
        return $this->getStepScopedVariablesSchema();
    }

    public function getCSSClass(): string
    {
        return "react-flow__node-genericTrigger";
    }

    /** @return array<string, array<array<string, mixed>>> */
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

    /** @since 4.13.0 */
    public function getLanguageDefinition(): array
    {
        return [
            'name' => 'cart.order_created',
            'description' => 'When a PublishPress Cart order is created. Use this for Cart orders, not post.published.',
            'parameters' => [],
            'references' => [
                'event.order' => ['type' => 'post', 'path' => 'post'],
                'event.order.id' => ['type' => 'integer', 'path' => 'orderId'],
                'event.order.status' => ['type' => 'string', 'path' => 'status'],
                'event.order.amount' => ['type' => 'string', 'path' => 'orderAmount',
                    'description' => 'Total as a decimal string. Compare with a quoted decimal string, e.g. right: "100".'],
            ],
            'examples' => [[]],
        ];
    }

    /** @since 4.13.0 */
    public function compileLanguageSettings(array $parameters, CompilationContext $context): array
    {
        FieldCompiler::validate($parameters, $this->getLanguageDefinition()['parameters'], $context);
        return [];
    }
    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     * @since 4.13.0
     */
    public function decompileLanguageSettings(array $settings, DecompilationContext $context): array
    {
        return [];
    }
}
