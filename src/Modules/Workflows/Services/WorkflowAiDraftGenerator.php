<?php

namespace PublishPress\Future\Modules\Workflows\Services;

use WP_Error;

\defined('ABSPATH') || exit;

class WorkflowAiDraftGenerator
{
    public const ERROR_AI_UNAVAILABLE = 'publishpressfuture_workflow_ai_unavailable';

    private WorkflowAiDraftValidator $validator;

    public function __construct(?WorkflowAiDraftValidator $validator = null)
    {
        $this->validator = $validator ?? new WorkflowAiDraftValidator();
    }

    /**
     * @param list<array<string, mixed>> $catalog
     *
     * @return array{nodes: list<array<string, mixed>>, edges: list<array<string, mixed>>}|\WP_Error
     */
    public function generate(string $description, array $catalog)
    {
        if (! WorkflowAiAvailability::isTextGenerationAvailable()) {
            return new WP_Error(
                self::ERROR_AI_UNAVAILABLE,
                __(
                    'AI text generation is not available. Configure an AI connector under Settings → Connectors.',
                    'post-expirator'
                ),
                ['status' => 503]
            );
        }

        $catalogByName = $this->indexCatalogByName($catalog);

        $schema = $this->getResponseSchema();
        $systemInstruction = __(
            'You are an expert PublishPress Future workflow designer. Build a valid workflow graph using only step names from the provided catalog. '
            . 'Include exactly one primary trigger unless the user clearly needs more. Connect steps with edges from source to target handles. '
            . 'Use each step settingFields entry: respect its type (for example postStatus values as {"status":"draft"}, expression as {"expression":"..."}). '
            . 'When handleSchema uses __dynamic__:options, set settings.options to an array of {name, label} and connect edges using those names as sourceHandle. '
            . 'Use realistic positions so nodes do not overlap. Return only JSON matching the schema.',
            'post-expirator'
        );

        $userPrompt = "Workflow request:\n"
            . $description
            . "\n\nStep catalog (JSON):\n"
            . wp_json_encode($catalog);

        $jsonResponse = wp_ai_client_prompt($userPrompt)
            ->using_system_instruction($systemInstruction)
            ->using_temperature(0.2)
            ->as_json_response($schema)
            ->generate_text();

        if (is_wp_error($jsonResponse)) {
            return new WP_Error(
                self::ERROR_AI_UNAVAILABLE,
                $jsonResponse->get_error_message(),
                ['status' => 502]
            );
        }

        $decoded = json_decode($jsonResponse, true);

        if (! is_array($decoded)) {
            return new WP_Error(
                WorkflowAiDraftValidator::ERROR_INVALID_DRAFT,
                __('The AI response could not be parsed as JSON.', 'post-expirator'),
                ['status' => 422]
            );
        }

        return $this->validator->validateAndNormalize($decoded, $catalogByName);
    }

    /**
     * @param list<array<string, mixed>> $catalog
     *
     * @return array<string, array<string, mixed>>
     */
    private function indexCatalogByName(array $catalog): array
    {
        $indexed = [];

        foreach ($catalog as $entry) {
            if (! empty($entry['name']) && is_string($entry['name'])) {
                $indexed[$entry['name']] = $entry;
            }
        }

        return $indexed;
    }

    /**
     * @return array<string, mixed>
     */
    private function getResponseSchema(): array
    {
        $nodeSchema = [
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'string'],
                'name' => ['type' => 'string'],
                'slug' => ['type' => 'string'],
                'position' => [
                    'type' => 'object',
                    'properties' => [
                        'x' => ['type' => 'number'],
                        'y' => ['type' => 'number'],
                    ],
                    'required' => ['x', 'y'],
                ],
                'settings' => [
                    'type' => 'object',
                ],
            ],
            'required' => ['id', 'name', 'slug', 'position'],
        ];

        $edgeSchema = [
            'type' => 'object',
            'properties' => [
                'id' => ['type' => 'string'],
                'source' => ['type' => 'string'],
                'target' => ['type' => 'string'],
                'sourceHandle' => ['type' => 'string'],
                'targetHandle' => ['type' => 'string'],
            ],
            'required' => ['id', 'source', 'target'],
        ];

        return [
            'type' => 'object',
            'properties' => [
                'nodes' => [
                    'type' => 'array',
                    'items' => $nodeSchema,
                ],
                'edges' => [
                    'type' => 'array',
                    'items' => $edgeSchema,
                ],
            ],
            'required' => ['nodes', 'edges'],
        ];
    }
}