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

class BulkDeletePosts implements StepTypeInterface, BlueprintStepInterface
{
    use ConvertsPostTriggerFilter {
        convertBlueprintToSettings as private compileFilter;
        convertSettingsToBlueprint as private decompileFilter;
    }

    public static function getNodeTypeName(): string
    {
        return "action/core.bulk-post-delete";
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
        return "bulkDeletePosts";
    }

    public function getLabel(): string
    {
        return __("Delete multiple posts", "post-expirator");
    }

    public function getDescription(): string
    {
        return __("This step trashes or deletes every post matching the query.", "post-expirator");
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
                    "The query defines which posts will be trashed or deleted.",
                    "post-expirator"
                ),
                "fields" => [
                    [
                        "name" => "postQuery",
                        "type" => "postQuery",
                        "label" => __("Post query", "post-expirator"),
                        "description" => __(
                            "Every post that matches the type, status, and any author, term, or ID filter is trashed or deleted. Post type and status are required.",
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
                "label" => __("Deletion", "post-expirator"),
                "description" => __("Choose whether to trash or permanently delete the posts.", "post-expirator"),
                "fields" => [
                    [
                        "name" => "mode",
                        "type" => "select",
                        "label" => __("Deletion mode", "post-expirator"),
                        "description" => __(
                            "\"Move to trash\" can be undone. \"Delete permanently\" cannot.",
                            "post-expirator"
                        ),
                        "settings" => [
                            "options" => [
                                [
                                    "value" => "trash",
                                    "label" => __("Move to trash", "post-expirator"),
                                ],
                                [
                                    "value" => "delete",
                                    "label" => __("Delete permanently", "post-expirator"),
                                ],
                            ],
                        ],
                        "default" => "trash",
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
            'name' => 'post.bulk_delete',
            'risk' => __('This step trashes or permanently deletes every matching post.', 'post-expirator'),
            'parameters' => [
                'post_types' => ['type' => 'post_types', 'required' => true],
                'post_statuses' => ['type' => 'post_statuses', 'required' => true],
                'post_ids' => ['type' => 'post_ids'],
                'post_authors' => ['type' => 'post_authors'],
                'post_terms' => ['type' => 'post_terms'],
                'mode' => ['type' => 'choice', 'choices' => ['trash', 'delete'], 'required' => true],
            ],
            'examples' => [['post_types' => ['post'], 'post_statuses' => ['draft'], 'mode' => 'trash']],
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
        $settings['mode'] = $parameters['mode'];
        return $settings;
    }

    public function convertSettingsToBlueprint(array $settings, DecompilationContext $context): array
    {
        $parameters = $this->decompileFilter($settings, $context);
        $parameters['mode'] = $settings['mode'] ?? 'trash';
        return $parameters;
    }

}
