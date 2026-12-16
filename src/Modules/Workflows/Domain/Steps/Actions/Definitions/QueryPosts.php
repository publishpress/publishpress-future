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

class QueryPosts implements StepTypeInterface, BlueprintStepInterface
{
    use ConvertsPostTriggerFilter {
        convertBlueprintToSettings as private compileFilter;
        convertSettingsToBlueprint as private decompileFilter;
    }

    public static function getNodeTypeName(): string
    {
        return "advanced/core.query-post";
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
        return "queryPosts";
    }

    public function getLabel(): string
    {
        return __("Query posts", "post-expirator");
    }

    public function getDescription(): string
    {
        return __(
            "This step defines the posts that will be passed to the next step in the workflow.",
            "post-expirator"
        );
    }

    public function getIcon(): string
    {
        return "db-query";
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
        return "db-query";
    }

    public function getSettingsSchema(): array
    {
        return [
            [
                "label" => __("Post Query", "post-expirator"),
                "fields" => [
                    [
                        "name" => "postQuery",
                        "type" => "postQuery",
                        "label" => __("Post query", "post-expirator"),
                        "description" => __(
                            "The query defines the posts that will be retrieved by this action.",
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
        ];
    }

    public function getStepScopedVariablesSchema(): array
    {
        return [
            [
                "name" => "posts",
                "type" => "array",
                "itemsType" => "integer",
                "label" => __("Posts from the Query posts step", "post-expirator"),
                "description" => __("The posts found following the criteria of the query.", "post-expirator"),
            ],
        ];
    }

    public function getOutputSchema(): array
    {
        return [
            [
                "name" => "posts",
                "type" => "array",
                "itemsType" => "integer",
                "label" => __("Posts from the Query posts step", "post-expirator"),
                "description" => __("The posts found following the criteria of the query.", "post-expirator"),
            ],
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
        return "react-flow__node-queryAction";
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
        return true;
    }
    public function getBlueprintDefinition(): array
    {
        return [
            'name' => 'post.query',
            'parameters' => [
                'post_types' => ['type' => 'post_types'],
                'post_statuses' => ['type' => 'post_statuses'],
                'post_ids' => ['type' => 'post_ids'],
                'post_authors' => ['type' => 'post_authors'],
                'post_terms' => ['type' => 'post_terms'],
                'where' => ['type' => 'condition'],
            ],
            'examples' => [['post_types' => ['post'], 'post_statuses' => ['draft']]],
        ];
    }

    public function convertBlueprintToSettings(array $parameters, CompilationContext $context): array
    {
        FieldCompiler::validate($parameters, $this->getBlueprintDefinition()['parameters'], $context);
        if (isset($parameters['where'])) {
            if (array_intersect(array_keys($parameters), ['post_types', 'post_statuses', 'post_ids', 'post_authors', 'post_terms'])) {
                $context->fail('where', 'use either filter lists or where');
            }
            $scope = $context->at($context->path);
            foreach (self::queryFields() as $name => $field) {
                $scope->register('query.' . $name, $field['type'], $field['path']);
            }
            return ['postQuery' => FieldCompiler::condition($parameters['where'], $scope)];
        }
        $filter = array_intersect_key($parameters, array_flip(['post_types', 'post_statuses', 'post_ids', 'post_authors', 'post_terms']));
        $settings = $this->compileFilter($filter, $context);
        return $settings;
    }

    public function convertSettingsToBlueprint(array $settings, DecompilationContext $context): array
    {
        if (isset($settings['postQuery']['json'])) {
            $references = [];
            foreach (self::queryFields() as $name => $field) {
                $references[$field['path']] = 'query.' . $name;
                $references['p.' . $field['path']] = 'query.' . $name;
            }
            return ['where' => $context->withReferences($references)->condition($settings['postQuery']['json'])];
        }
        $parameters = $this->decompileFilter($settings, $context);
        return $parameters;
    }

    private static function queryFields(): array
    {
        return [
            'id' => ['type' => 'integer', 'path' => 'ID'],
            'author' => ['type' => 'integer', 'path' => 'post_author'],
            'type' => ['type' => 'string', 'path' => 'post_type'],
            'status' => ['type' => 'string', 'path' => 'post_status'],
            'title' => ['type' => 'string', 'path' => 'post_title'],
            'content' => ['type' => 'string', 'path' => 'post_content'],
            'name' => ['type' => 'string', 'path' => 'post_name'],
            'parent' => ['type' => 'integer', 'path' => 'post_parent'],
            'date' => ['type' => 'string', 'path' => 'post_date'],
        ];
    }
    protected function postFilterRequiresType(): bool
    {
        return false;
    }
}
