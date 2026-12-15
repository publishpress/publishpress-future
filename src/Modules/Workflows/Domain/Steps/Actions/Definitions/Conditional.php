<?php

/**
 * Conditional workflow step definition.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions;

use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\FieldCompiler;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\WorkflowLanguageStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\WorkflowLanguageExportInterface;
use PublishPress\Future\Modules\Workflows\Domain\Language\DecompilationContext;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class Conditional implements StepTypeInterface, WorkflowLanguageStepInterface, WorkflowLanguageExportInterface
{
    public static function getNodeTypeName(): string
    {
        return "advanced/core.conditional-split";
    }

    public function getElementaryType(): string
    {
        return StepTypesModel::STEP_TYPE_ADVANCED;
    }

    public function getReactFlowNodeType(): string
    {
        return "generic";
    }

    public function getBaseSlug(): string
    {
        return "conditional";
    }

    public function getLabel(): string
    {
        return __("Conditional", "post-expirator");
    }

    public function getDescription(): string
    {
        return __("This step allows you to continue the workflow only if certain conditions are met. It is not required to have both a True and a False option.", "post-expirator");
    }

    public function getIcon(): string
    {
        return "route";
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
        return "flow";
    }

    public function getSettingsSchema(): array
    {
        return [
            [
                "label" => __("Condition", "post-expirator"),
                "description" => __(
                    "", // phpcs:ignore Generic.Files.LineLength.TooLong
                    "post-expirator"
                ),
                "fields" => [
                    [
                        "name" => "conditions",
                        "type" => "conditional",
                        "label" => __("Conditions", "post-expirator"),
                        "description" => __("The conditions that must be met for deciding which branch to take.", "post-expirator"),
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
                        "rule" => "hasIncomingConnection",
                    ],
                    [
                        "rule" => "hasOutgoingConnection",
                    ],
                ],
            ],
            "settings" => [
                "rules" => [
                    [
                        "rule" => "validExpression",
                        "field" => "conditions.natural",
                        "label" => __("Conditions", "post-expirator"),
                        "fieldLabel" => __("Conditions", "post-expirator"),
                    ],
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
            [
                "name" => "branch",
                "type" => "string",
                "label" => __("Branch", "post-expirator"),
                "description" => __("Shows which path was taken: 'true' if conditions were met, or 'false' if they weren't.", "post-expirator"),
                "priority" => 20,
            ],
        ];
    }

    public function getCSSClass(): string
    {
        return "react-flow__node-genericAdvanced";
    }

    public function getHandleSchema(): array
    {
        return [
            "target" => [
                [
                    "id" => "input",
                ],
            ],
            "source" => [
                [
                    "id" => "true",
                    "label" => __("True", "post-expirator"),
                ],
                [
                    "id" => "false",
                    "label" => __("False", "post-expirator"),
                ],
            ],
        ];
    }

    public function isProFeature(): bool
    {
        return true;
    }

    /** @since 4.13.0 */
    public function getLanguageDefinition(): array
    {
        return [
            'name' => 'if',
            'syntax' => '{if: {left: {ref: name}, op: eq, right: value}, then: [...], else: [...]}',
            'parameters' => [
                'condition' => ['type' => 'condition', 'required' => true,
                    'description' => 'Typed scalar comparison: left reference, op (eq/neq/gt/gte/lt/lte), right value.'],
            ],
            'examples' => [[
                'if' => ['left' => ['ref' => 'event.post.type'], 'op' => 'eq', 'right' => 'post'],
                'then' => [], 'else' => [],
            ]],
        ];
    }

    /** @since 4.13.0 */
    public function compileLanguageSettings(array $parameters, CompilationContext $context): array
    {
        FieldCompiler::validate($parameters, $this->getLanguageDefinition()['parameters'], $context);
        return ['conditions' => FieldCompiler::condition($parameters['condition'], $context)];
    }
    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     * @since 4.13.0
     */
    public function decompileLanguageSettings(array $settings, DecompilationContext $context): array
    {
        return ['condition' => $context->condition($settings['conditions']['json'] ?? [])];
    }
}
