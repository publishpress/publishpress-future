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
     * @param array<string, mixed>|null $debugCollector Filled when AI debug is requested.
     *
     * @return array{title: string, nodes: list<array<string, mixed>>, edges: list<array<string, mixed>>}|\WP_Error
     */
    public function generate(
        string $description,
        array $catalog,
        ?array $existingFlow = null,
        ?array &$debugCollector = null
    ) {
        $catalogByName = $this->indexCatalogByName($catalog);

        $compactExisting = self::compactFlowForPrompt($existingFlow);
        $isRevision = $compactExisting !== null;

        $schema = self::getClientResponseSchema();
        $systemInstruction = self::buildSystemInstruction($isRevision);
        $userPrompt = self::buildUserPrompt($description, $catalog, $compactExisting);

        if ($debugCollector !== null) {
            $debugCollector = WorkflowAiDraftDebug::createReport(
                $description,
                $systemInstruction,
                $userPrompt,
                $catalog
            );
        }

        $builder = wp_ai_client_prompt($userPrompt)
            ->using_system_instruction($systemInstruction)
            ->as_json_response($schema);

        if (! $builder->is_supported_for_text_generation()) {
            $error = new WP_Error(
                self::ERROR_AI_UNAVAILABLE,
                __(
                    'No configured AI model supports structured workflow generation. Check Settings → Connectors.',
                    'post-expirator'
                ),
                ['status' => 503]
            );

            if ($debugCollector !== null) {
                $debugCollector['error'] = $error->get_error_message();
            }

            return $error;
        }

        $jsonResponse = $builder->generate_text();

        if (is_wp_error($jsonResponse)) {
            $error = new WP_Error(
                self::ERROR_AI_UNAVAILABLE,
                $jsonResponse->get_error_message(),
                ['status' => 502]
            );

            if ($debugCollector !== null) {
                $debugCollector['error'] = $jsonResponse->get_error_message();
            }

            return $error;
        }

        if ($debugCollector !== null) {
            $debugCollector['rawModelResponse'] = $jsonResponse;
        }

        $decoded = json_decode($jsonResponse, true);

        if (! is_array($decoded)) {
            $error = new WP_Error(
                WorkflowAiDraftValidator::ERROR_INVALID_DRAFT,
                __('The AI response could not be parsed as JSON.', 'post-expirator'),
                ['status' => 422]
            );

            if ($debugCollector !== null) {
                $debugCollector['error'] = $error->get_error_message();
            }

            return $error;
        }

        $normalized = $this->validator->validateAndNormalize($decoded, $catalogByName);

        if ($debugCollector !== null) {
            if (is_wp_error($normalized)) {
                $debugCollector['error'] = $normalized->get_error_message();
            } else {
                $debugCollector['normalizedFlow'] = $normalized;
            }
        }

        return $normalized;
    }

    /**
     * @param array{nodes: list<array<string, mixed>>, edges: list<array<string, mixed>>}|null $flow
     *
     * @return array{nodes: list<array<string, mixed>>, edges: list<array<string, mixed>>}|null
     */
    public static function compactFlowForPrompt(?array $flow): ?array
    {
        if ($flow === null) {
            return null;
        }

        $rawNodes = $flow['nodes'] ?? null;
        $rawEdges = $flow['edges'] ?? null;

        if (! is_array($rawNodes) || $rawNodes === []) {
            return null;
        }

        $compactNodes = [];

        foreach ($rawNodes as $node) {
            if (! is_array($node) || empty($node['id'])) {
                continue;
            }

            $data = is_array($node['data'] ?? null) ? $node['data'] : [];
            $name = isset($data['name']) ? (string) $data['name'] : '';
            $slug = isset($data['slug']) ? (string) $data['slug'] : '';
            $settings = $data['settings'] ?? [];

            if (! is_array($settings)) {
                $settings = [];
            }

            $compactNodes[] = [
                'id' => (string) $node['id'],
                'name' => $name,
                'slug' => $slug,
                'position' => is_array($node['position'] ?? null) ? $node['position'] : ['x' => 0, 'y' => 0],
                'settings' => wp_json_encode($settings, JSON_UNESCAPED_UNICODE),
            ];
        }

        if ($compactNodes === []) {
            return null;
        }

        $compactEdges = [];

        if (is_array($rawEdges)) {
            foreach ($rawEdges as $edge) {
                if (! is_array($edge) || empty($edge['source']) || empty($edge['target'])) {
                    continue;
                }

                $compactEdges[] = [
                    'id' => isset($edge['id']) ? (string) $edge['id'] : '',
                    'source' => (string) $edge['source'],
                    'target' => (string) $edge['target'],
                    'sourceHandle' => isset($edge['sourceHandle']) ? (string) $edge['sourceHandle'] : 'output',
                    'targetHandle' => isset($edge['targetHandle']) ? (string) $edge['targetHandle'] : 'input',
                ];
            }
        }

        return [
            'nodes' => $compactNodes,
            'edges' => $compactEdges,
        ];
    }

    private static function buildSystemInstruction(bool $isRevision = false): string
    {
        $sections = [];

        if ($isRevision) {
            $sections[] = __(
                'Revise the existing PublishPress Future workflow graph from the user request, the current workflow JSON in the user message, and the step catalog.',
                'post-expirator'
            );
            $sections[] = __(
                'REVISION: Apply adds, removals, and setting fixes the user asks for. Keep existing node ids and slugs when the step stays the same. '
                . 'Return the full updated graph (all nodes and edges), not a partial patch. '
                . 'When fixing bugs (wrong handles, missing dateSource, broken links), correct only what is needed.',
                'post-expirator'
            );
        } else {
            $sections[] = __(
                'Generate a PublishPress Future workflow graph from the user request and the step catalog in the user message.',
                'post-expirator'
            );
        }

        return implode(
            "\n\n",
            array_merge($sections, [
                __(
                    'NODES: Use only catalog "name" values (exact match). Include at least one trigger and one action. '
                    . 'Prefer a single primary trigger unless the request clearly needs more. '
                    . 'Each node needs a unique "id", catalog "name", "slug" (baseSlug plus a number, e.g. onPostPublish1), '
                    . 'and "position" with x and y about 120px apart vertically. '
                    . '"settings" must be a JSON string (not an object) encoding a settings object. '
                    . 'Only use keys listed in that step settingFields. Apply catalog defaults when a field is optional.',
                    'post-expirator'
                ),
                __(
                    'SETTING SHAPES: postStatus fields → {"status":"draft"} or {"newStatus":"publish","status":"draft"}. '
                    . 'expression fields → {"expression":"..."}. postInput → {"variable":"{{stepSlug.postAfter}}"}. '
                    . 'Schedule delay after a trigger → advanced/core.schedule with settings.schedule including whenToRun "offset" (or "date"), '
                    . 'dateSource "event", and dateOffset such as "+5 days" (anchor the delay to the triggering event, not wall-clock only).',
                    'post-expirator'
                ),
                __(
                    'EDGES: source and target are node ids. sourceHandle and targetHandle must match handleSchema on those steps (commonly output → input). '
                    . 'If handleSchema uses __dynamic__:options, define settings.options as [{"name":"…","label":"…"}] and use each name as sourceHandle.',
                    'post-expirator'
                ),
                __(
                    'MAPPINGS: Post published → trigger/core.post-published. Post type filter on that trigger → postQuery with '
                    . '{"postSource":"custom","postType":["page"],"postId":[],"postStatus":[]} (adjust postType). '
                    . 'Delay then act (e.g. unpublish after N days) → chain trigger → advanced/core.schedule (whenToRun "offset", dateSource "event", dateOffset) '
                    . '→ action step; wire postInput to {{triggerSlug.postAfter}}. '
                    . 'Email site admin → action/core.send-email with recipient {"expression":"{{global.site.admin_email}}"}. '
                    . 'Change status on the post from the trigger → action/core.post-change-status with post variable pointing at the trigger slug postAfter.',
                    'post-expirator'
                ),
                __(
                    'TITLE: Include a short "title" summarizing the workflow (roughly 3–12 words, under 80 characters, plain text, no markdown). '
                    . 'Suitable for the WordPress post title of the workflow.',
                    'post-expirator'
                ),
                __(
                    'Return only JSON that matches the response schema. Do not wrap in markdown.',
                    'post-expirator'
                ),
            ])
        );
    }

    /**
     * @param list<array<string, mixed>> $catalog
     * @param array{nodes: list<array<string, mixed>>, edges: list<array<string, mixed>>}|null $existingFlow
     */
    private static function buildUserPrompt(string $description, array $catalog, ?array $existingFlow = null): string
    {
        $checklist = __(
            'Checklist: include a short title summarizing the workflow; every node.name exists in the catalog; '
            . 'at least one trigger and one action; every edge references existing node ids and valid handles; '
            . 'each settings string decodes to an object with allowed field names.',
            'post-expirator'
        );

        $prompt = "# Request\n"
            . $description;

        if ($existingFlow !== null) {
            $prompt .= "\n\n# Current workflow\n"
                . wp_json_encode($existingFlow, JSON_UNESCAPED_UNICODE);
        }

        $prompt .= "\n\n# Step catalog (authoritative)\n"
            . wp_json_encode($catalog, JSON_UNESCAPED_UNICODE)
            . "\n\n# "
            . $checklist;

        return $prompt;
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
     * Schema for wp_ai_client_prompt()->as_json_response().
     *
     * OpenAI structured output (used by several Connectors providers) requires:
     * - root type object with additionalProperties false;
     * - every object nested the same way;
     * - required lists every key in properties;
     * - no oneOf / anyOf in array items (provider rejects them).
     *
     * Step settings use a JSON string because arbitrary setting objects cannot be expressed in strict mode.
     *
     * @see https://make.wordpress.org/core/2026/03/24/introducing-the-ai-client-in-wordpress-7-0/
     * @see https://github.com/WordPress/php-ai-client/issues/229
     *
     * @return array<string, mixed>
     */
    public static function getClientResponseSchema(): array
    {
        $positionSchema = self::strictObject(
            [
                'x' => ['type' => 'number'],
                'y' => ['type' => 'number'],
            ],
            ['x', 'y']
        );

        $nodeItemSchema = self::strictObject(
            [
                'id' => ['type' => 'string'],
                'name' => ['type' => 'string'],
                'slug' => ['type' => 'string'],
                'position' => $positionSchema,
                'settings' => [
                    'type' => 'string',
                    'description' => 'JSON-encoded object of step settings for settingFields in the catalog.',
                ],
            ],
            ['id', 'name', 'slug', 'position', 'settings']
        );

        $edgeSchema = self::strictObject(
            [
                'id' => ['type' => 'string'],
                'source' => ['type' => 'string'],
                'target' => ['type' => 'string'],
                'sourceHandle' => ['type' => 'string'],
                'targetHandle' => ['type' => 'string'],
            ],
            ['id', 'source', 'target', 'sourceHandle', 'targetHandle']
        );

        return self::strictObject(
            [
                'title' => [
                    'type' => 'string',
                    'description' => 'Short name suitable for post_title (roughly 3–12 words, under 80 chars, no markdown).',
                ],
                'nodes' => [
                    'type' => 'array',
                    'items' => $nodeItemSchema,
                ],
                'edges' => [
                    'type' => 'array',
                    'items' => $edgeSchema,
                ],
            ],
            ['title', 'nodes', 'edges']
        );
    }

    /**
     * @param array<string, mixed> $properties
     * @param list<string> $required
     *
     * @return array<string, mixed>
     */
    private static function strictObject(array $properties, array $required = []): array
    {
        $schema = [
            'type' => 'object',
            'additionalProperties' => false,
        ];

        if ($properties !== []) {
            $schema['properties'] = $properties;
        }

        if ($required !== []) {
            $schema['required'] = $required;
        }

        return $schema;
    }
}