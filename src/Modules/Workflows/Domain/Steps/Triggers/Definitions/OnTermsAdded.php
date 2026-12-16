<?php

namespace PublishPress\Future\Modules\Workflows\Domain\Steps\Triggers\Definitions;

use PublishPress\Future\Modules\Workflows\Domain\Language\ConvertsPostTriggerFilter;
use PublishPress\Future\Modules\Workflows\Domain\Language\CompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\DecompilationContext;
use PublishPress\Future\Modules\Workflows\Domain\Language\FieldCompiler;
use PublishPress\Future\Modules\Workflows\Domain\Language\ReferenceSets;
use PublishPress\Future\Modules\Workflows\Interfaces\BlueprintStepInterface;
use PublishPress\Future\Modules\Workflows\Interfaces\StepTypeInterface;
use PublishPress\Future\Modules\Workflows\Models\StepTypesModel;

\defined('ABSPATH') || exit;

class OnTermsAdded implements StepTypeInterface, BlueprintStepInterface
{
    use ConvertsPostTriggerFilter {
        convertBlueprintToSettings as private compileFilter;
        convertSettingsToBlueprint as private decompileFilter;
    }

    public static function getNodeTypeName(): string
    {
        return "trigger/core.terms-added";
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
        return "onTermsAdded";
    }

    public function getLabel(): string
    {
        return __("Terms are added to post", "post-expirator");
    }

    public function getDescription(): string
    {
        return __("This trigger activates when taxonomy terms are added to a post.", "post-expirator");
    }

    public function getIcon(): string
    {
        return "tag";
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
            [
                "label" => __("Terms Filter", "post-expirator"),
                "description" => __(
                    "Specify which terms should trigger the workflow.",
                    "post-expirator"
                ),
                "fields" => [
                    [
                        "name" => "termsQuery",
                        "type" => "taxonomyTerms",
                        "label" => __("Terms filter", "post-expirator"),
                        "description" => __(
                            "Select the specific terms that will trigger this workflow.",
                            "post-expirator"
                        ),
                        "settings" => [
                            "optionToSelectAll" => false,
                        ],
                        "default" => [
                            "taxonomy" => "",
                            "terms" => [],
                        ],
                    ],
                ],
            ],
        ];
    }

    public function getValidationSchema(): array
    {
        return [
            "settings" => [
                "rules" => [
                    [
                        "rule" => "required",
                        "field" => "termsQuery.terms",
                        "label" => __("Terms", "post-expirator"),
                    ],
                ],
            ],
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
                "name" => "postBefore",
                "type" => "post",
                "label" => __("Post Before Update", "post-expirator"),
                "description" => __("The post before terms were added.", "post-expirator"),
            ],
            [
                "name" => "postAfter",
                "type" => "post",
                "label" => __("Post After Update", "post-expirator"),
                "description" => __("The post after terms were added.", "post-expirator"),
            ],
            [
                "name" => "postId",
                "type" => "integer",
                "label" => __("Post ID", "post-expirator"),
                "description" => __("The ID of the post that had terms added.", "post-expirator"),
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
    public function getBlueprintDefinition(): array
    {
        return [
            'name' => 'post.terms_added',
            'parameters' => [
                'post_types' => ['type' => 'post_types'],
                'post_statuses' => ['type' => 'post_statuses'],
                'post_ids' => ['type' => 'post_ids'],
                'post_authors' => ['type' => 'post_authors'],
                'post_terms' => ['type' => 'post_terms'],
                'where' => ['type' => 'condition'],
                'terms' => ['type' => 'terms', 'required' => true],
            ],
            'references' => ReferenceSets::post('postAfter') + ReferenceSets::post('postBefore', 'event.previous_post', null),
            'examples' => [['post_types' => ['post'], 'terms' => ['taxonomy' => 'category', 'terms' => [1]]]],
        ];
    }

    public function convertBlueprintToSettings(array $parameters, CompilationContext $context): array
    {
        FieldCompiler::validate($parameters, $this->getBlueprintDefinition()['parameters'], $context);
        $filter = array_intersect_key($parameters, array_flip(['post_types', 'post_statuses', 'post_ids', 'post_authors', 'post_terms', 'where']));
        $settings = $this->compileFilter($filter, $context);
        if (array_key_exists('terms', $parameters)) {
            $settings['termsQuery'] = FieldCompiler::terms($parameters['terms'], $context, 'terms', false);
        }
        return $settings;
    }

    public function convertSettingsToBlueprint(array $settings, DecompilationContext $context): array
    {
        $parameters = $this->decompileFilter($settings, $context);
        if (array_key_exists('termsQuery', $settings)) {
            $parameters['terms'] = $context->terms($settings['termsQuery']);
        }
        return $parameters;
    }

}
