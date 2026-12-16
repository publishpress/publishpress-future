<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Actions\Definitions;

use PublishPress\Future\Modules\Workflows\Domain\Language\ConvertsPostTriggerFilter;
use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\DecompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\FieldCompiler;
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class BulkChangePostStatus implements StepTypeInterface, BlueprintStepInterface
{
    use ConvertsPostTriggerFilter {
        convertBlueprintToSettings as private compileFilter;
        convertSettingsToBlueprint as private decompileFilter;
    }

    public static function getNodeTypeName(): string
    {
        return "action/core.bulk-post-change-status";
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
        return "bulkChangePostStatus";
    }

    public function getLabel(): string
    {
        return __("Change status of multiple posts", "post-expirator");
    }

    public function getDescription(): string
    {
        return __(
            "This step moves every post matching the query to a different status.",
            "post-expirator"
        );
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
                "label" => __("Post Query", "post-expirator"),
                "description" => __(
                    "The query defines which posts will be moved to a different status.",
                    "post-expirator"
                ),
                "fields" => [
                    [
                        "name" => "postQuery",
                        "type" => "postQuery",
                        "label" => __("Post query", "post-expirator"),
                        "description" => __(
                            "Every post that matches the type, status, and any author, term, or ID filter is updated. Post type and status are required.",
                            "post-expirator"
                        ),
                        "default" => [
                            "postSource" => "custom",
                            "postType" => ["post"],
                            "postId" => [],
                            "postStatus" => [],
                        ],
                    ],
                ],
            ],
            [
                "label" => __("New status", "post-expirator"),
                "description" => __("The new status the matching posts will be moved to.", "post-expirator"),
                "fields" => [
                    [
                        "name" => "newStatus",
                        "type" => "postStatus",
                        "label" => __("New status", "post-expirator"),
                        "description" => __(
                            "The new status the matching posts will be moved to.",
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
                        "field" => "postQuery.postType",
                    ],
                    [
                        "rule" => "required",
                        "field" => "postQuery.postStatus",
                    ],
                    [
                        "rule" => "required",
                        "field" => "newStatus.status",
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
                ]
            ],
            "source" => [
                [
                    "id" => "output",
                    "label" => __("Next", "post-expirator"),
                ]
            ]
        ];
    }

    public function isProFeature(): bool
    {
        return false;
    }
    public function getBlueprintDefinition(): array
    {
        return [
            'name' => 'post.bulk_set_status',
            'risk' => __('This step changes the status of every matching post.', 'post-expirator'),
            'parameters' => [
                'post_types' => ['type' => 'post_types', 'required' => true],
                'post_statuses' => ['type' => 'post_statuses', 'required' => true],
                'post_ids' => ['type' => 'post_ids'],
                'post_authors' => ['type' => 'post_authors'],
                'post_terms' => ['type' => 'post_terms'],
                'status' => ['type' => 'status', 'required' => true],
            ],
            'examples' => [['post_types' => ['post'], 'post_statuses' => ['draft'], 'status' => 'publish']],
        ];
    }

    public function convertBlueprintToSettings(array $parameters, CompilationContext $context): array
    {
        FieldCompiler::validate($parameters, $this->getBlueprintDefinition()['parameters'], $context);
        if (empty($parameters['post_types']) || empty($parameters['post_statuses'])) {
            $context->fail('post_types', 'bulk actions require post types and statuses');
        }
        $filter = array_intersect_key($parameters, array_flip(['post_types', 'post_statuses', 'post_ids', 'post_authors', 'post_terms']));
        $settings = $this->compileFilter($filter, $context);
        $settings['newStatus'] = ['status' => $context->status($parameters['status'])];
        return $settings;
    }

    public function convertSettingsToBlueprint(array $settings, DecompilationContext $context): array
    {
        $parameters = $this->decompileFilter($settings, $context);
        $parameters['status'] = $settings['newStatus']['status'] ?? null;
        return $parameters;
    }

}
