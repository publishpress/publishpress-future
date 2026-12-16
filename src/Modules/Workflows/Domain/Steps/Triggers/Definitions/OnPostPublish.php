<?php

/**
 * OnPostPublish workflow step definition.
 *
 * @package     PublishPress\Future
 * @author      PublishPress
 * @copyright   Copyright (c) 2026, PublishPress
 * @license     GPLv2 or later
 */

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions;

use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\FieldCompiler;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;
use PublishPress\Future\Modules\Workflows\Domain\Language\DecompilationContext;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class OnPostPublish implements StepTypeInterface, BlueprintStepInterface
{
    public static function getNodeTypeName(): string
    {
        return "trigger/core.post-published";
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
        return "onPostPublish";
    }

    public function getLabel(): string
    {
        return __("Post is published", "post-expirator");
    }

    public function getDescription(): string
    {
        return __("This trigger activates when a post is published.", "post-expirator");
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
                'name' => 'postBefore',
                'type' => 'post',
                'label' => __("Post Before Update", "post-expirator"),
                'description' => __("The post that was published, with the old properties.", "post-expirator"),
            ],
            [
                'name' => 'postAfter',
                'type' => 'post',
                'label' => __("Post After Update", "post-expirator"),
                'description' => __("The post that was published, with the new properties.", "post-expirator"),
            ],
            [
                "name" => "postId",
                "type" => "integer",
                "label" => __("Post ID", "post-expirator"),
                "description" => __("The ID of the post that was updated.", "post-expirator"),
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

    /** @since 4.13.0 */
    public function getBlueprintDefinition(): array
    {
        return [
            'references' => [
                'event.post' => ['type' => 'post', 'path' => 'postAfter'],
                'event.post.type' => ['type' => 'string', 'path' => 'postAfter.type'],
                'event.post.status' => ['type' => 'string', 'path' => 'postAfter.status'],
                'event.post.id' => ['type' => 'integer', 'path' => 'postId'],
                'event.post.title' => ['type' => 'string', 'path' => 'postAfter.title'],
                'event.post.author.name' => ['type' => 'string', 'path' => 'postAfter.author.display_name'],
                'event.post.author.email' => ['type' => 'email', 'path' => 'postAfter.author.email'],
                'event.post.tags' => ['type' => 'string', 'path' => 'postAfter.terms.post_tag.name'],
                'event.post.categories' => ['type' => 'string', 'path' => 'postAfter.terms.category.name'],
            ],
            'name' => 'post.published',
            'parameters' => [
                'post_types' => ['type' => 'post_types', 'description' => 'Registered post type slugs.'],
                'where' => ['type' => 'condition', 'description' => 'Post filter rules.'],
            ],
            'examples' => [['post_types' => ['post', 'page']]],
        ];
    }

    /** @since 4.13.0 */
    public function convertBlueprintToSettings(array $parameters, CompilationContext $context): array
    {
        FieldCompiler::validate($parameters, $this->getBlueprintDefinition()['parameters'], $context);
        if (isset($parameters['where'])) {
            if (isset($parameters['post_types'])) {
                $context->fail('where', 'use either post_types or where');
            }
            return ['postQuery' => FieldCompiler::condition($parameters['where'], $context)];
        }
        if (! isset($parameters['post_types'])) {
            $context->fail('post_types', 'required when where is omitted');
        }
        return ['postQuery' => [
            'postSource' => 'custom',
            'postType' => $context->postTypes($parameters['post_types']),
            'postId' => [],
            'postStatus' => [],
        ]];
    }
    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     * @since 4.13.0
     */
    public function convertSettingsToBlueprint(array $settings, DecompilationContext $context): array
    {
        if (isset($settings['postQuery']['json'])) {
            return ['where' => $context->condition($settings['postQuery']['json'])];
        }
        return ['post_types' => $settings['postQuery']['postType'] ?? []];
    }
}
