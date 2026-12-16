<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions;

use PublishPress\Future\Modules\Workflows\Domain\Language\ConvertsPostTriggerFilter;
use PublishPress\Future\Modules\Workflows\Domain\Language\ReferenceSets;
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class OnPostSave implements StepTypeInterface, BlueprintStepInterface
{
    use ConvertsPostTriggerFilter;

    public static function getNodeTypeName(): string
    {
        return "trigger/core.save-post";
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
        return "onPostSave";
    }

    public function getLabel(): string
    {
        return __("Post is saved", "post-expirator");
    }

    public function getDescription(): string
    {
        return __(
            "This trigger activates whenever a post is saved, regardless of whether it's newly created, imported, or updated.", // phpcs:ignore Generic.Files.LineLength.TooLong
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
        return 2;
    }

    public function getCategory(): string
    {
        return "post";
    }

    public function getSettingsSchema(): array
    {
        return [
            [
                "label" => __("Post Filter", "post-expirator"),
                "description" => __(
                    "Specify the criteria for posts that will trigger this action.",
                    "post-expirator"
                ),
                "fields" => [
                    [
                        "name" => "postQuery",
                        "type" => "postFilter",
                        "label" => __("Post filter", "post-expirator"),
                        "description" => __(
                            "The filter defines the posts that will trigger this action.",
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
                "name" => "post",
                "type" => "post",
                "label" => __("Saved post", "post-expirator"),
                "description" => __("The post that was saved, with the new properties.", "post-expirator"),
            ],
            [
                "name" => "update",
                "type" => "boolean",
                "label" => __("Is update", "post-expirator"),
                "description" => __("Whether the action happened to an existing post or a new post. Enter True for an existing post, or False for a new post.", "post-expirator"),
                "priority" => 15,
            ],
            [
                "name" => "postId",
                "type" => "integer",
                "label" => __("Saved post ID", "post-expirator"),
                "description" => __("The ID of the post that was saved.", "post-expirator"),
                "priority" => 20,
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
    /** @since 4.14.0 */
    public function getBlueprintDefinition(): array
    {
        return [
            'name' => 'post.saved',
            'parameters' => [
                'post_types' => ['type' => 'post_types'],
                'post_statuses' => ['type' => 'post_statuses'],
                'post_ids' => ['type' => 'post_ids'],
                'post_authors' => ['type' => 'post_authors'],
                'post_terms' => ['type' => 'post_terms'],
                'where' => ['type' => 'condition'],
            ],
            'references' => ReferenceSets::post('post'),
            'examples' => [['post_types' => ['post']]],
        ];
    }
}
