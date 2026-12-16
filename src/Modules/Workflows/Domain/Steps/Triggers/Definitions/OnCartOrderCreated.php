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
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;
use PublishPress\Future\Modules\Workflows\Domain\Language\DecompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\FieldCompiler;
use PublishPress\Future\Modules\Workflows\Domain\Language\ConvertsPostTriggerFilter;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class OnCartOrderCreated implements StepTypeInterface, BlueprintStepInterface
{
    use ConvertsPostTriggerFilter {
        convertBlueprintToSettings as private convertPostFilterToSettings;
        convertSettingsToBlueprint as private convertPostFilterToBlueprint;
    }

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
    public function getBlueprintDefinition(): array
    {
        return [
            'name' => 'cart.order_created',
            'description' => 'When a PublishPress Cart order is created. Use this for Cart orders, not post.published.',
            'note' => 'Order amount is a decimal string; compare it with a quoted decimal string.',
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
                'event.order.status' => ['type' => 'string', 'path' => 'status'],
                'event.order.amount' => ['type' => 'string', 'path' => 'orderAmount',
                    'description' => 'Total as a decimal string. Compare with a quoted decimal string, e.g. right: "100".'],
            ],
            'examples' => [[]],
        ];
    }

    /** @since 4.14.0 */
    public function convertBlueprintToSettings(array $parameters, CompilationContext $context): array
    {
        FieldCompiler::validate($parameters, $this->getBlueprintDefinition()['parameters'], $context);
        $settings = [];
        foreach (['product_ids' => 'productIds', 'customer' => 'customerFilter', 'date_range' => 'eventDateRange'] as $name => $key) {
            if (array_key_exists($name, $parameters)) {
                if ($name === 'product_ids') {
                    foreach ($parameters[$name] as $id) {
                        if (! is_int($id) || $id < 1) {
                            $context->fail($name, 'expected positive product IDs');
                        }
                    }
                }
                $settings[$key] = $parameters[$name];
            }
        }
        $filter = array_intersect_key($parameters, array_flip(['post_types', 'post_statuses', 'post_ids', 'post_authors', 'post_terms', 'where']));
        if ($filter !== []) {
            $settings += $this->convertPostFilterToSettings($filter, $context);
        }
        return $settings;
    }

    /** @since 4.14.0 */
    public function convertSettingsToBlueprint(array $settings, DecompilationContext $context): array
    {
        $parameters = [];
        foreach (['product_ids' => 'productIds', 'customer' => 'customerFilter', 'date_range' => 'eventDateRange'] as $name => $key) {
            if (array_key_exists($key, $settings)) {
                $parameters[$name] = $settings[$key];
            }
        }
        if (array_key_exists('postQuery', $settings)) {
            $parameters += $this->convertPostFilterToBlueprint($settings, $context);
        }
        return $parameters;
    }
}
