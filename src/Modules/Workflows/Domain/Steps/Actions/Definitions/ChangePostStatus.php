<?php

/**
 * ChangePostStatus workflow step definition.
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

class ChangePostStatus implements StepTypeInterface, WorkflowLanguageStepInterface, WorkflowLanguageExportInterface
{
    public static function getNodeTypeName(): string
    {
        return "action/core.post-change-status";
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
        return "movePostToStatus";
    }

    public function getLabel(): string
    {
        return __("Move post to status", "post-expirator");
    }

    public function getDescription(): string
    {
        return __("This step transitions a post to a different status.", "post-expirator");
    }

    public function getIcon(): string
    {
        return "media-document";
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
        return "post";
    }

    public function getSettingsSchema(): array
    {
        return [
            [
                "label" => __("Target Post", "post-expirator"),
                "description" => __("Select which post will be moved to a different status.", "post-expirator"),
                "fields" => [
                    [
                        "name" => "post",
                        "type" => "postInput",
                        "label" => __("Post to Change Status", "post-expirator"),
                        "description" => __(
                            "Choose the post that will be moved to a different status.",
                            "post-expirator"
                        ),
                        "default" => [
                            "variable" => [
                                "rule" => "first",
                                "dataType" => "post",
                            ],
                        ],
                    ],
                ],
            ],
            [
                "label" => __("New status", "post-expirator"),
                "description" => __("The new status that the post will be moved to.", "post-expirator"),
                "fields" => [
                    [
                        "name" => "newStatus",
                        "type" => "postStatus",
                        "label" => __("New status", "post-expirator"),
                        "description" => __(
                            "The new status that the post will be moved to.",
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
                    [
                        "rule" => "hasIncomingConnection",
                    ],
                ],
            ],
            "settings" => [
                "rules" => [
                    [
                        "rule" => "required",
                        "field" => "post.variable",
                    ],
                    [
                        "rule" => "validVariable",
                        "field" => "post.variable",
                        "fieldLabel" => __("Post", "post-expirator"),
                        "dataType" => ["post", "array:integer"],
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
        ];
    }

    public function getCSSClass(): string
    {
        return "react-flow__node-genericAction";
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

    /** @since 4.13.0 */
    public function getLanguageDefinition(): array
    {
        return [
            'name' => 'post.set_status',
            'parameters' => [
                'post' => ['type' => 'post', 'required' => true, 'description' => 'A typed post reference.'],
                'status' => ['type' => 'status', 'required' => true, 'description' => 'A registered post status slug.'],
            ],
            'examples' => [['post' => ['ref' => 'event.post'], 'status' => 'draft']],
        ];
    }

    /** @since 4.13.0 */
    public function compileLanguageSettings(array $parameters, CompilationContext $context): array
    {
        FieldCompiler::validate($parameters, $this->getLanguageDefinition()['parameters'], $context);
        return [
            'post' => ['variable' => $context->resolve($parameters['post'], 'post', 'post')],
            'newStatus' => ['status' => $context->status($parameters['status'])],
        ];
    }
    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     * @since 4.13.0
     */
    public function decompileLanguageSettings(array $settings, DecompilationContext $context): array
    {
        return ['post' => $context->reference($settings['post']['variable'] ?? null),
            'status' => $settings['newStatus']['status'] ?? null];
    }
}
